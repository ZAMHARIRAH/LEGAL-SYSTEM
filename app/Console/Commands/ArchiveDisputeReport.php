<?php

namespace App\Console\Commands;

use App\Models\LegalRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ArchiveDisputeReport extends Command
{
    protected $signature = 'legal2u:archive-dispute-report {--year= : Year to archive. Default is current Malaysia year.}';

    protected $description = 'Archive Dispute yearly report and carry forward unfinished Dispute matters to the next year.';

    public function handle(): int
    {
        if (!Schema::hasColumn('legal_requests', 'dispute_report_year')) {
            $this->error('Missing dispute report archive columns. Run php artisan migrate first.');
            return self::FAILURE;
        }

        $now = Carbon::now('Asia/Kuala_Lumpur');
        $year = (int) ($this->option('year') ?: $now->year);
        $nextYear = $year + 1;
        $archiveAt = Carbon::create($year, 12, 31, 23, 59, 0, 'Asia/Kuala_Lumpur');

        LegalRequest::where('type', 'dispute')
            ->whereNull('dispute_report_year')
            ->chunkById(100, function ($matters): void {
                foreach ($matters as $matter) {
                    $date = $matter->dispute_date_received
                        ? $matter->dispute_date_received->copy()->timezone('Asia/Kuala_Lumpur')
                        : ($matter->created_at ? $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur') : Carbon::now('Asia/Kuala_Lumpur'));

                    $matter->forceFill([
                        'dispute_report_year' => (int) $date->format('Y'),
                        'dispute_report_month' => (int) $date->format('n'),
                    ])->save();
                }
            });

        $archivedCompleted = LegalRequest::where('type', 'dispute')
            ->where('dispute_report_year', '<=', $year)
            ->whereNotNull('closed_at')
            ->whereNull('dispute_archived_at')
            ->update(['dispute_archived_at' => $archiveAt]);

        $carriedForward = 0;
        LegalRequest::where('type', 'dispute')
            ->where('dispute_report_year', '<=', $year)
            ->whereNull('closed_at')
            ->chunkById(100, function ($matters) use (&$carriedForward, $nextYear): void {
                foreach ($matters as $matter) {
                    $fromYear = $matter->dispute_report_year
                        ?: ($matter->dispute_date_received
                            ? $matter->dispute_date_received->copy()->timezone('Asia/Kuala_Lumpur')->year
                            : $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur')->year);

                    $matter->forceFill([
                        'dispute_carried_forward_from_year' => (int) $fromYear,
                        'dispute_report_year' => $nextYear,
                        'dispute_report_month' => 1,
                        'dispute_archived_at' => null,
                    ])->save();
                    $carriedForward++;
                }
            });

        $this->info("Dispute report {$year} archived.");
        $this->line("Completed dispute matters locked in {$year}: {$archivedCompleted}");
        $this->line("Uncompleted dispute matters carried forward to {$nextYear}: {$carriedForward}");

        return self::SUCCESS;
    }
}
