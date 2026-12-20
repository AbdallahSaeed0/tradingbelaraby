<?php

namespace App\Console\Commands;

use App\Models\Coupon;
use App\Services\Payment\AppStoreConnectService;
use Illuminate\Console\Command;

class SyncAppStoreOfferCodes extends Command
{
    protected $signature = 'app-store:sync-offer-codes
        {--coupon= : Only sync this coupon ID}
        {--dry-run : Show what would change without writing anything to App Store Connect}';

    protected $description = 'Create (or turn off) the App Store offer codes that mirror coupons, so coupon codes work on iPhone';

    public function handle(AppStoreConnectService $appStoreConnectService): int
    {
        if (! $appStoreConnectService->isConfigured()) {
            $this->error('App Store Connect API is not configured (see APPLE_ASC_KEY_ID and the AuthKey .p8 file).');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $coupons = Coupon::query()
            ->when($this->option('coupon'), fn ($q, $id) => $q->whereKey($id))
            ->get();

        $this->info(($dryRun ? '[DRY RUN — nothing will be changed] ' : '') . "Syncing {$coupons->count()} coupon(s) to App Store Connect...");

        $failures = 0;
        foreach ($coupons as $coupon) {
            try {
                $steps = $appStoreConnectService->syncOfferCode($coupon, $dryRun);
                $this->line("  ✓ Coupon #{$coupon->id} {$coupon->code}");
                foreach ($steps as $step) {
                    $this->line("      - {$step}");
                }
            } catch (\Throwable $e) {
                $failures++;
                $this->error("  ✗ Coupon #{$coupon->id} {$coupon->code}: {$e->getMessage()}");
                if (! $dryRun) {
                    $coupon->forceFill(['apple_sync_status' => 'Error: ' . $e->getMessage()])->saveQuietly();
                }
            }
        }

        $this->info('Done.' . ($failures ? " {$failures} failure(s)." : ''));

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
