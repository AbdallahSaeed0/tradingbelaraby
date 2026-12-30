<?php

namespace App\Console\Commands;

use App\Services\VerificationSettingsService;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

/**
 * Sends a real verification code to one number. Works while WhatsApp verification is
 * still off for students, so the token and template can be checked before switching it on.
 */
class TestWhatsappOtp extends Command
{
    protected $signature = 'whatsapp:test-otp {phone : International number, e.g. +201001234567}';

    protected $description = 'Send a WhatsApp verification code to one number to check the setup';

    public function handle(WhatsAppService $whatsapp, VerificationSettingsService $settings): int
    {
        $config = $settings->getWhatsappConfig();
        $this->line('Token: ' . ($config['token'] ? 'set' : 'MISSING'));
        $this->line('Phone Number ID: ' . ($config['phone_number_id'] ?: 'MISSING'));
        $this->line("Template: {$config['otp_template']} | API: {$config['api_version']} | At checkout: " . ($settings->isCheckoutOtpOn() ? 'ON' : 'off'));

        $result = $whatsapp->requestOtp((string) $this->argument('phone'));

        if ($result === WhatsAppService::OTP_SENT) {
            $this->info('Accepted by WhatsApp. The code should arrive in a few seconds.');
            return self::SUCCESS;
        }

        $this->error("Not sent: {$result}. The reason from Meta is at the end of the Laravel log.");
        return self::FAILURE;
    }
}
