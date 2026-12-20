<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            // The App Store offer code mirroring this coupon for iPhone (App Store Connect IDs).
            $table->string('apple_offer_code_id')->nullable()->after('is_active');
            $table->string('apple_custom_code_id')->nullable()->after('apple_offer_code_id');
            // Fingerprint of the coupon fields the Apple offer was built from; a change means rebuild it.
            $table->string('apple_offer_signature', 64)->nullable()->after('apple_custom_code_id');
            $table->text('apple_sync_status')->nullable()->after('apple_offer_signature');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['apple_offer_code_id', 'apple_custom_code_id', 'apple_offer_signature', 'apple_sync_status']);
        });
    }
};
