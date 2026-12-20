<?php

namespace App\Jobs;

use App\Models\Coupon;
use App\Services\Payment\AppStoreConnectService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Mirrors a coupon as an App Store offer code (or turns the old one off), so the same code
 * works on iPhone. The coupon's IDs are passed in so a deleted coupon's code can still be disabled.
 */
class SyncAppleOfferCodeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly int $couponId,
        public readonly ?string $offerCodeId = null,
        public readonly ?string $customCodeId = null,
    ) {
    }

    public function handle(AppStoreConnectService $appStoreConnectService): void
    {
        if (! $appStoreConnectService->isConfigured()) {
            return;
        }

        $coupon = Coupon::find($this->couponId);

        try {
            if (! $coupon) {
                $appStoreConnectService->deactivateOfferCode($this->offerCodeId, $this->customCodeId);

                return;
            }

            $appStoreConnectService->syncOfferCode($coupon);
        } catch (\Throwable $e) {
            // Never break saving a coupon; `php artisan app-store:sync-offer-codes` can retry.
            Log::error('SyncAppleOfferCodeJob failed: ' . $e->getMessage(), ['coupon_id' => $this->couponId]);
            $coupon?->forceFill(['apple_sync_status' => 'Error: ' . $e->getMessage()])->saveQuietly();
        }
    }
}
