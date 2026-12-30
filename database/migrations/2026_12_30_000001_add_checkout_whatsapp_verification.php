<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The number confirmed with a WhatsApp code at checkout (digits only). Kept apart from
            // phone_verified_at, which social sign-ins in the app fill without any code.
            $table->string('whatsapp_verified_phone', 20)->nullable();
            $table->timestamp('whatsapp_verified_at')->nullable();
        });

        Schema::table('verification_settings', function (Blueprint $table) {
            $table->boolean('checkout_whatsapp_otp')->default(false);
        });

        // Move rows still on the old placeholder defaults to the approved template
        DB::table('verification_settings')->where('whatsapp_otp_template', 'otp_verification')
            ->update(['whatsapp_otp_template' => 'tba_verify_code']);
        DB::table('verification_settings')->where('whatsapp_api_version', 'v21.0')
            ->update(['whatsapp_api_version' => 'v26.0']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_verified_phone', 'whatsapp_verified_at']);
        });
        Schema::table('verification_settings', function (Blueprint $table) {
            $table->dropColumn('checkout_whatsapp_otp');
        });
    }
};
