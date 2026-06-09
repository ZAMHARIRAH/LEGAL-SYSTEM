<?php
namespace App\Console\Commands;

use App\Models\Obligation;
use App\Services\NotifyService;
use Illuminate\Console\Command;

class SendObligationReminders extends Command
{
    protected $signature = 'legal2u:send-obligation-reminders';
    protected $description = 'Send 90/60/30/5 day contract expiry reminders and mark expired contracts.';

    public function handle(NotifyService $notify): int
    {
        $count = 0;
        $today = now('Asia/Kuala_Lumpur')->startOfDay();

        foreach (Obligation::with('legalRequest.client')->whereIn('status', ['active','expired'])->get() as $obligation) {
            $matter = $obligation->legalRequest;
            if (!$matter) continue;

            $days = $today->diffInDays($obligation->expiry_date->copy()->startOfDay(), false);

            if ($days < 0) {
                if ($obligation->status !== 'expired') {
                    $obligation->update(['status' => 'expired']);
                    $notify->notifyContractExpired($matter, $obligation);
                    $count++;
                }
                continue;
            }

            if (in_array($days, [90, 60, 30, 5], true) && (string) $obligation->last_reminded_days !== (string) $days) {
                $notify->notifyContractExpiryClient($matter, $obligation, $days);

                if ($days === 5) {
                    $notify->notifyContractExpiryAdmin($matter, $obligation, $days);
                }

                $obligation->update(['last_reminded_days' => $days]);
                $count++;
            }
        }

        $this->info("Processed reminders: {$count}");
        return self::SUCCESS;
    }
}
