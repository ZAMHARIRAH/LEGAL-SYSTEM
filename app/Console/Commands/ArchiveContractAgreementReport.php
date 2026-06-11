<?php

namespace App\Console\Commands;

use App\Models\LegalRequest;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ArchiveContractAgreementReport extends Command
{
    protected $signature = 'legal2u:archive-contract-report {--year= : Year to archive. Default is current Malaysia year.}';

    protected $description = 'Archive Contract Agreement yearly report and carry forward unfinished Contract Agreement matters to the next year.';

    public function handle(): int
    {
        if (!Schema::hasColumn('legal_requests', 'contract_report_year')) {
            $this->error('Missing contract report archive columns. Run php artisan migrate first.');
            return self::FAILURE;
        }

        $now = Carbon::now('Asia/Kuala_Lumpur');
        $year = (int) ($this->option('year') ?: $now->year);
        $nextYear = $year + 1;
        $archiveAt = Carbon::create($year, 12, 31, 23, 59, 0, 'Asia/Kuala_Lumpur');

        LegalRequest::where('type', 'contract_agreement')
            ->whereNull('contract_report_year')
            ->chunkById(100, function ($matters): void {
                foreach ($matters as $matter) {
                    $created = $matter->created_at ? $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur') : Carbon::now('Asia/Kuala_Lumpur');
                    $matter->forceFill([
                        'contract_report_year' => (int) $created->format('Y'),
                        'contract_report_month' => (int) $created->format('n'),
                    ])->save();
                }
            });

        $archivedCompleted = LegalRequest::where('type', 'contract_agreement')
            ->where('contract_report_year', '<=', $year)
            ->whereNotNull('closed_at')
            ->whereNull('contract_archived_at')
            ->update(['contract_archived_at' => $archiveAt]);

        $carriedForward = 0;
        LegalRequest::where('type', 'contract_agreement')
            ->where('contract_report_year', '<=', $year)
            ->whereNull('closed_at')
            ->chunkById(100, function ($matters) use (&$carriedForward, $nextYear): void {
                foreach ($matters as $matter) {
                    $fromYear = $matter->contract_report_year ?: $matter->created_at->copy()->timezone('Asia/Kuala_Lumpur')->year;
                    $matter->forceFill([
                        'contract_carried_forward_from_year' => (int) $fromYear,
                        'contract_report_year' => $nextYear,
                        'contract_report_month' => 1,
                        'contract_archived_at' => null,
                    ])->save();
                    $carriedForward++;
                }
            });

        $this->info("Contract Agreement report {$year} archived.");
        $this->line("Completed matters locked in {$year}: {$archivedCompleted}");
        $this->line("Uncompleted matters carried forward to {$nextYear}: {$carriedForward}");

        return self::SUCCESS;
    }
}
