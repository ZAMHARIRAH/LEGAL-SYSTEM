<?php
namespace App\Http\Controllers\Client;
use App\Http\Controllers\Controller;
use App\Models\LegalRequest;
use App\Models\Notification;

class ClientDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $type = request('type');
        $allowedTypes = ['contract_agreement', 'advisory'];
        if (! in_array($type, $allowedTypes, true)) {
            $type = null;
        }

        $activeQuery = LegalRequest::where('client_id', $user->id)->whereNull('closed_at');
        $completedQuery = LegalRequest::where('client_id', $user->id)->whereNotNull('closed_at');

        if ($type) {
            $activeQuery->where('type', $type);
            $completedQuery->where('type', $type);
        }

        $active = $activeQuery->latest()->get();
        $completed = $completedQuery->latest()->limit(10)->get();
        $notifications = Notification::where('user_id', $user->id)->latest()->limit(8)->get();
        $typeStats = [
            'contract_agreement' => LegalRequest::where('client_id', $user->id)->where('type', 'contract_agreement')->count(),
            'advisory' => LegalRequest::where('client_id', $user->id)->where('type', 'advisory')->count(),
        ];
        $allRequestCount = array_sum($typeStats);
        return view('client.dashboard', compact('active', 'completed', 'notifications', 'typeStats', 'type', 'allRequestCount'));
    }
}
