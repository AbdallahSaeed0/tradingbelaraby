<?php

namespace App\Services;

use App\Models\VerificationSettings;

/**
 * Reads the active verification settings and exposes helper methods.
 * Results are cached for the duration of the request.
 */
class VerificationSettingsService
{
    private ?VerificationSettings $settings = null;

    private function settings(): VerificationSettings
    {
        return $this->settings ??= VerificationSettings::getSettings();
    }

    /**
     * Accounts are verified by email only. WhatsApp codes cost money per message, so they are
     * used in one place: the checkout page (see isCheckoutOtpOn).
     */
    public function getMethod(): string
    {
        return VerificationSettings::METHOD_EMAIL;
    }

    public function isEmailEnabled(): bool
    {
        return true;
    }

    public function isWhatsappEnabled(): bool
    {
        return false;
    }

    /**
     * Students must confirm their WhatsApp number by code before paying: switched on in the
     * admin and set up well enough to send codes.
     */
    public function isCheckoutOtpOn(): bool
    {
        $config = $this->getWhatsappConfig();

        return $this->settings()->checkout_whatsapp_otp && $config['token'] && $config['phone_number_id'];
    }

    /**
     * Returns the WhatsApp API config, preferring DB values over .env fallbacks.
     */
    public function getWhatsappConfig(): array
    {
        $s = $this->settings();
        return [
            'token'           => $s->whatsapp_token           ?: config('services.meta_whatsapp.token'),
            'phone_number_id' => $s->whatsapp_phone_number_id ?: config('services.meta_whatsapp.phone_number_id'),
            'otp_template'    => $s->whatsapp_otp_template    ?: config('services.meta_whatsapp.otp_template', 'tba_verify_code'),
            'api_version'     => $s->whatsapp_api_version      ?: config('services.meta_whatsapp.api_version', 'v26.0'),
        ];
    }

    public function isUserVerified(\App\Models\User $user): bool
    {
        return $user->email_verified_at !== null;
    }
}
