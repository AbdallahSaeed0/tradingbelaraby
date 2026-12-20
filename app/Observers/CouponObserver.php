<?php

namespace App\Observers;

use App\Jobs\SyncAppleOfferCodeJob;
use App\Models\Coupon;

class CouponObserver
{
    /** Coupon fields an App Store offer code is built from. */
    private const APPLE_FIELDS = [
        'code', 'discount_type', 'discount_value', 'scope', 'course_id', 'user_scope',
        'start_date', 'end_date', 'usage_limit', 'is_active',
    ];

    public function created(Coupon $coupon): void
    {
        SyncAppleOfferCodeJob::dispatchAfterResponse($coupon->id);
    }

    public function updated(Coupon $coupon): void
    {
        if ($coupon->wasChanged(self::APPLE_FIELDS)) {
            SyncAppleOfferCodeJob::dispatchAfterResponse($coupon->id);
        }
    }

    public function deleted(Coupon $coupon): void
    {
        if ($coupon->apple_offer_code_id || $coupon->apple_custom_code_id) {
            SyncAppleOfferCodeJob::dispatchAfterResponse(
                $coupon->id,
                $coupon->apple_offer_code_id,
                $coupon->apple_custom_code_id,
            );
        }
    }
}
