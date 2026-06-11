<?php

namespace App\Console\Commands;

use App\Models\LegalRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ArchiveAdvisoryReport extends Command
{
    protected $signature = 'legal2u:archive-advisory-report {--year= : Year to archive. Default is current Malaysia year.}';

    protected $description = 'Archive Legal Advisory yearly report and carry forward unfinished Legal Advisory matters to the next year.';

    public function handle(): int
    {
        if (!Schema::hasColumn('legal_requests', 'advisory_report_year')) {
            $this->error('Missing advisory report archive columns. Run php artisan migrate first.');
            return self::FAILURE;
        }

        $now = Carbon::now('Asia/Kuala_Lumpur');
        $year = (int) ($this->option('year') ?: $now->year);
        $nextYear = $year + 1;
        $archiveAt = Carbon::create($year, 12, 31, 23, 59, 0, 'Asia/Kuala_Lumpur');

        LegalRequest::where('type', 'advisory')
            ->whereNull('advisory_report_year')
            ->chunkById(100, function ($matters): void {
                foreach ($matters as $matter) {
                    $created = $matter->created_at ? $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur') : Carbon::now('Asia/Kuala_Lumpur');
                    $matter->forceFill([
                        'advisory_report_year' => (int) $created->format('Y'),
                        'advisory_report_month' => (int) $created->format('n'),
                    ])->save();
                }
            });

        $archivedCompleted = LegalRequest::where('type', 'advisory')
            ->where('advisory_report_year', '<=', $year)
            ->whereNotNull('closed_at')
            ->whereNull('advisory_archived_at')
            ->update(['advisory_archived_at' => $archiveAt]);

        $carriedForward = 0;
        LegalRequest::where('type', 'advisory')
            ->where('advisory_report_year', '<=', $year)
            ->whereNull('closed_at')
            ->chunkById(100, function ($matters) use (&$carriedForward, $nextYear): void {
                foreach ($matters as $matter) {
                    $fromYear = $matter->advisory_report_year ?: $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur')->year;
                    $matter->forceFill([
                        'advisory_carried_forward_from_year' => (int) $fromYear,
                        'advisory_report_year' => $nextYear,
                        'advisory_report_month' => 1,
                        'advisory_archived_at' => null,
                    ])->save();
                    $carriedForward++;
                }
            });

        $this->info("Legal Advisory report {$year} archived.");
        $this->line("Completed advisory matters locked in {$year}: {$archivedCompleted}");
        $this->line("Uncompleted advisory matters carried forward to {$nextYear}: {$carriedForward}");

        return self::SUCCESS;
    }
}
