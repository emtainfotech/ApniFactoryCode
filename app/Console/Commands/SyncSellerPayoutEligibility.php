<?php

namespace App\Console\Commands;

use App\Services\SellerPayoutService;
use Illuminate\Console\Command;

class SyncSellerPayoutEligibility extends Command
{
    protected $signature = 'payouts:sync-eligibility';

    protected $description = 'Backfill dispatch dates, refresh return holds, and promote 21-day matured seller settlements to eligible.';

    public function handle(SellerPayoutService $payoutService): int
    {
        $promoted = $payoutService->syncOverdueSettlements();
        $this->info("Seller payout eligibility sync complete. Promoted {$promoted} settlement(s) to eligible.");

        return self::SUCCESS;
    }
}
