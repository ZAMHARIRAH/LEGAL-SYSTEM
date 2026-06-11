<?php
namespace App\Services;

use App\Models\LegalRequest;
use App\Models\PublicHoliday;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class MatterService
{
    public function generateMatterId(string $type = 'contract_agreement'): string
    {
        if ($this->shouldUseTestMatterId()) {
            return $this->generateTestMatterId();
        }

        $year = now('Asia/Kuala_Lumpur')->format('Y');
        $prefix = match ($type) {
            'contract_agreement' => "LCISB/LEGAL/CA",
            'advisory' => "LCISB/LEGAL/LA",
            'dispute' => "LCISB/LEGAL/DP",
            default => "LCISB/LEGAL/RQ",
        };

        $last = LegalRequest::where('matter_id', 'like', $prefix.'%/'.$year)
            ->orderByDesc('id')
            ->first();

        $num = 1;
        if ($last && preg_match('/'.preg_quote($prefix, '/').'(\d{4})\/'.$year.'$/', $last->matter_id, $m)) {
            $num = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $num, 4, '0', STR_PAD_LEFT).'/'.$year;
    }

    private function shouldUseTestMatterId(): bool
    {
        $dummyClientEmail = 'ayamgorengsos93@gmail.com';

        $authUser = auth()->user();
        $authEmail = strtolower((string) $authUser?->email);
        if ($authUser?->role === 'client' && $authEmail === $dummyClientEmail) {
            return true;
        }

        $clientId = request()->input('client_id');
        if ($clientId) {
            $client = \App\Models\User::whereKey($clientId)->first();
            if ($client && $client->role === 'client' && strtolower((string) $client->email) === $dummyClientEmail) {
                return true;
            }
        }

        $pendingEmail = strtolower((string) request()->input('pending_client_email'));
        return $pendingEmail === $dummyClientEmail;
    }

    private function generateTestMatterId(): string
    {
        $last = LegalRequest::where('matter_id', 'like', 'test%')
            ->orderByDesc('id')
            ->first();

        $num = 1;
        if ($last && preg_match('/^test(\d+)$/', $last->matter_id, $m)) {
            $num = ((int) $m[1]) + 1;
        }

        return 'test'.$num;
    }

    public function startSla(LegalRequest $matter): void
    {
        if (!$matter->isContract() || $matter->closed_at || $matter->sla_running_started_at) {
            return;
        }
        $matter->update(['sla_running_started_at' => now('Asia/Kuala_Lumpur')]);
    }

    public function stopSla(LegalRequest $matter): int
    {
        if (!$matter->isContract() || !$matter->sla_running_started_at) {
            return 0;
        }

        $started = $matter->sla_running_started_at instanceof Carbon
            ? $matter->sla_running_started_at
            : Carbon::parse($matter->sla_running_started_at);

        $days = $this->businessDaysBetween($started, now('Asia/Kuala_Lumpur'));

        $matter->update([
            'sla_total_business_days' => (int) $matter->sla_total_business_days + $days,
            'sla_running_started_at' => null,
        ]);

        return $days;
    }

    public function businessDaysBetween(Carbon $start, Carbon $end): int
    {
        $startDate = $start->copy()->startOfDay()->addDay();
        $endDate = $end->copy()->startOfDay();

        if ($endDate->lt($startDate)) {
            return 0;
        }

        $holidays = PublicHoliday::whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('holiday_date')
            ->map(fn($date) => Carbon::parse($date)->toDateString())
            ->all();

        $count = 0;
        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            if ($date->isWeekend()) continue;
            if (in_array($date->toDateString(), $holidays, true)) continue;
            $count++;
        }
        return $count;
    }


    public function addBusinessDays(Carbon $start, int $days): Carbon
    {
        $date = $start->copy()->startOfDay();
        $added = 0;
        while ($added < $days) {
            $date->addDay();
            $holiday = PublicHoliday::whereDate('holiday_date', $date->toDateString())->exists();
            if ($date->isWeekend() || $holiday) continue;
            $added++;
        }
        return $date;
    }

    public function currentSlaBusinessDays(LegalRequest $matter): int
    {
        if (!$matter->sla_running_started_at) return 0;
        $started = $matter->sla_running_started_at instanceof Carbon
            ? $matter->sla_running_started_at->copy()->timezone('Asia/Kuala_Lumpur')
            : Carbon::parse($matter->sla_running_started_at, 'Asia/Kuala_Lumpur');
        return $this->businessDaysBetween($started, now('Asia/Kuala_Lumpur'));
    }

    public function slaSnapshot(LegalRequest $matter): array
    {
        $currentCycle = $this->currentSlaBusinessDays($matter);
        $totalUsed = (int) $matter->sla_total_business_days + $currentCycle;
        $target = (int) ($matter->sla_target_business_days ?: 14);

        return [
            'running' => (bool) $matter->sla_running_started_at,
            'target' => $target,
            'current_cycle' => (int) $currentCycle,
            'total_used' => (int) $totalUsed,
            'remaining' => max(0, $target - $totalUsed),
            'cycle' => (int) ($matter->sla_cycle ?: 1),
            'malaysia_time' => now('Asia/Kuala_Lumpur')->format('d/m/Y H:i:s'),
        ];
    }
}

