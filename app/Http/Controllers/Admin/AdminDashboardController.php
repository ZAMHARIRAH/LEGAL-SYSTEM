<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalRequest;
use App\Models\Obligation;
use App\Services\MatterService;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request, MatterService $matterService)
    {
        $type = $request->query('type');

        $this->syncExpiredContracts();

        $openQuery = LegalRequest::whereNull('closed_at')->with('client')->latest();
        if (in_array($type, ['contract_agreement','advisory','dispute'], true)) {
            $openQuery->where('type', $type);
        }

        $open = $openQuery->limit(20)->get();
        $open->each(function ($matter) use ($matterService) {
            $matter->sla_snapshot = $matter->isContract() ? $matterService->slaSnapshot($matter) : null;
        });

        $stats = [
            'open'=>LegalRequest::whereNull('closed_at')->count(),
            'management_pending'=>LegalRequest::whereNull('closed_at')->where('type','contract_agreement')->where('coo_status','pending')->count(),
            'contract_pending'=>LegalRequest::whereNull('closed_at')->where('type','contract_agreement')->count(),
            'advisory_pending'=>LegalRequest::whereNull('closed_at')->where('type','advisory')->count(),
            'dispute_pending'=>LegalRequest::whereNull('closed_at')->where('type','dispute')->count(),
        ];

        $expiryAlerts = Obligation::with('legalRequest.client')
            ->whereDate('expiry_date', '>=', now('Asia/Kuala_Lumpur')->copy()->subDays(5)->toDateString())
            ->whereDate('expiry_date', '<=', now('Asia/Kuala_Lumpur')->copy()->addDays(5)->toDateString())
            ->orderBy('expiry_date')
            ->get();

        return view('admin.dashboard', compact('open','stats','type','expiryAlerts'));
    }

    private function syncExpiredContracts(): void
    {
        $today = now('Asia/Kuala_Lumpur')->toDateString();
        $expired = Obligation::with('legalRequest')
            ->whereDate('expiry_date', '<=', $today)
            ->where('status', '!=', 'expired')
            ->get();

        foreach ($expired as $obligation) {
            $obligation->update(['status' => 'expired']);
            // Keep the main request status as completed for admin/client.
            // Expiry status is tracked in obligations only and shown in admin obligation/alert views.
        }
    }
}
