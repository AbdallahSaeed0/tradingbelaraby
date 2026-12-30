<?php

namespace App\Services;

use App\Services\VerificationSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends WhatsApp OTP messages via Meta Cloud API.
 *
 * Required .env:
 *   META_WHATSAPP_TOKEN         – permanent system-user access token
 *   META_WHATSAPP_PHONE_NUMBER_ID – your WhatsApp Business phone number ID
 *   META_WHATSAPP_OTP_TEMPLATE  – approved template name (default: tba_verify_code)
 *   META_WHATSAPP_API_VERSION   – Graph API version (default: v26.0)
 */
class WhatsAppService
{
    /** Results of requestOtp() */
    public const OTP_SENT        = 'sent';
    public const OTP_LIMITED     = 'limited';     // too many codes for this number (hour) or IP (day)
    public const OTP_INVALID     = 'invalid';     // WhatsApp cannot deliver to this number
    public const OTP_UNAVAILABLE = 'unavailable'; // not configured, bad token, template problem, Meta down

    private const OTP_CACHE_PREFIX     = 'whatsapp_otp:';
    private const OTP_MESSAGE_PREFIX   = 'whatsapp_otp_msg:';
    private const OTP_FAILURE_PREFIX   = 'whatsapp_otp_failed:';
    private const OTP_EXPIRY_MINUTES   = 10;
    private const OTP_MAX_ATTEMPTS     = 5;
    private const OTP_PER_PHONE_HOURLY = 3;
    private const OTP_PER_IP_DAILY     = 10;

    /** Meta error codes that are about the recipient's number, not about our account */
    private const RECIPIENT_ERROR_CODES = [131021, 131026, 131030];

    private ?string $lastMessageId = null;

    /** Arabic and Persian digits as 0-9 */
    public static function latinDigits(string $text): string
    {
        return strtr($text, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            [...range('0', '9'), ...range('0', '9')]
        ));
    }

    /**
     * International number, digits only (what the Cloud API expects). Local Egyptian and
     * Saudi mobile numbers saved without a country code get theirs.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }
        if (preg_match('/^01[0125]\d{8}$/', $digits)) {
            return '2' . $digits;
        }
        if (preg_match('/^05\d{8}$/', $digits)) {
            return '966' . substr($digits, 1);
        }

        return $digits;
    }

    /** Code for account verification (mobile app API). Off: codes are only sent at checkout. */
    public function sendOtp(string $phone, string $language = 'en'): bool
    {
        if (!app(VerificationSettingsService::class)->isWhatsappEnabled()) {
            return false;
        }

        return $this->requestOtp($phone) === self::OTP_SENT;
    }

    /**
     * Generate a code, send it and remember it. A code sent earlier keeps working
     * when the new one could not be sent.
     *
     * @return string one of the OTP_* results
     */
    public function requestOtp(string $phone): string
    {
        $phone = self::normalizePhone($phone);
        if (strlen($phone) < 8) {
            return self::OTP_INVALID;
        }

        $limits = [
            'whatsapp_otp_count:phone:' . $phone => [self::OTP_PER_PHONE_HOURLY, now()->addHour()],
            'whatsapp_otp_count:ip:' . sha1((string) request()->ip()) => [self::OTP_PER_IP_DAILY, now()->addDay()],
        ];

        // Count first, so parallel requests cannot slip past the limit
        $counted = [];
        foreach ($limits as $key => [$max, $resetAt]) {
            Cache::add($key, 0, $resetAt);
            $counted[] = $key;
            if (Cache::increment($key) > $max) {
                $this->uncount($counted);
                return self::OTP_LIMITED;
            }
        }

        $otp    = (string) random_int(100000, 999999);
        $result = $this->sendOtpMessage($phone, $otp);

        if ($result !== self::OTP_SENT) {
            $this->uncount($counted);
            return $result;
        }

        $expiresAt = now()->addMinutes(self::OTP_EXPIRY_MINUTES);
        Cache::put(self::OTP_CACHE_PREFIX . $phone, [
            'hash'       => $this->hashOtp($phone, $otp),
            'attempts'   => 0,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        // Lets the webhook tell us when WhatsApp could not deliver this message
        Cache::forget(self::OTP_FAILURE_PREFIX . $phone);
        if ($this->lastMessageId) {
            Cache::put(self::OTP_MESSAGE_PREFIX . $this->lastMessageId, $phone, now()->addDay());
        }

        return self::OTP_SENT;
    }

    public function verifyOtp(string $phone, string $otp): bool
    {
        $phone = self::normalizePhone($phone);
        $key   = self::OTP_CACHE_PREFIX . $phone;

        try {
            // One check at a time per number, so parallel guesses all count
            return Cache::lock($key . ':lock', 5)->block(3, function () use ($key, $phone, $otp) {
                $stored = Cache::get($key);

                if (!is_array($stored) || $stored['expires_at'] <= now()->timestamp) {
                    return false;
                }

                if (hash_equals($stored['hash'], $this->hashOtp($phone, $otp))) {
                    Cache::forget($key);
                    return true;
                }

                $stored['attempts']++;
                if ($stored['attempts'] >= self::OTP_MAX_ATTEMPTS) {
                    Cache::forget($key);
                } else {
                    Cache::put($key, $stored, \Illuminate\Support\Carbon::createFromTimestamp($stored['expires_at']));
                }

                return false;
            });
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return false;
        }
    }

    public function hasActiveOtp(string $phone): bool
    {
        return is_array(Cache::get(self::OTP_CACHE_PREFIX . self::normalizePhone($phone)));
    }

    /**
     * A "failed" status from Meta's webhook. Ignored unless the message is one of our codes.
     */
    public function recordDeliveryFailure(string $messageId, ?int $errorCode, ?string $errorTitle = null): void
    {
        $phone = Cache::get(self::OTP_MESSAGE_PREFIX . $messageId);
        if (!$phone) {
            return;
        }

        Log::error('WhatsApp OTP not delivered', [
            'phone' => substr($phone, 0, -4) . '****',
            'code' => $errorCode,
            'title' => $errorTitle,
        ]);

        Cache::put(
            self::OTP_FAILURE_PREFIX . $phone,
            in_array($errorCode, self::RECIPIENT_ERROR_CODES, true) ? self::OTP_INVALID : self::OTP_UNAVAILABLE,
            now()->addMinutes(self::OTP_EXPIRY_MINUTES)
        );
    }

    /** Why the last code did not reach this number (OTP_INVALID / OTP_UNAVAILABLE), or null */
    public function deliveryFailure(string $phone): ?string
    {
        return Cache::get(self::OTP_FAILURE_PREFIX . self::normalizePhone($phone));
    }

    private function hashOtp(string $phone, string $otp): string
    {
        return hash_hmac('sha256', $phone . '|' . $otp, (string) config('app.key'));
    }

    private function uncount(array $keys): void
    {
        foreach ($keys as $key) {
            Cache::decrement($key);
        }
    }

    /**
     * Send an approved template message with plain text body parameters.
     * WhatsApp only allows business-initiated messages through approved templates.
     */
    public function sendTemplate(string $phone, string $templateName, string $langCode, array $bodyParams): bool
    {
        $config = app(VerificationSettingsService::class)->getWhatsappConfig();

        if (!$config['token'] || !$config['phone_number_id']) {
            Log::warning('WhatsApp template not sent: service is not configured');
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => self::normalizePhone($phone),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $langCode],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(
                        fn ($value) => ['type' => 'text', 'text' => (string) $value],
                        array_values($bodyParams)
                    ),
                ]],
            ],
        ];

        try {
            $response = Http::withToken($config['token'])
                ->post("https://graph.facebook.com/{$config['api_version']}/{$config['phone_number_id']}/messages", $payload);

            if ($response->successful()) {
                return true;
            }

            Log::warning('WhatsApp template failed', [
                'template' => $templateName,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('WhatsApp template exception', ['template' => $templateName, 'message' => $e->getMessage()]);
        }

        return false;
    }

    private function sendOtpMessage(string $phone, string $otp): string
    {
        $config        = app(VerificationSettingsService::class)->getWhatsappConfig();
        $token         = $config['token'];
        $phoneNumberId = $config['phone_number_id'];
        $templateName  = $config['otp_template'];
        $apiVersion    = $config['api_version'];

        if (!$token || !$phoneNumberId) {
            Log::error('WhatsApp service is not configured (missing META_WHATSAPP_TOKEN or META_WHATSAPP_PHONE_NUMBER_ID)');
            return self::OTP_UNAVAILABLE;
        }

        // The language the template was approved in; asking for any other one fails
        $langCode = config('services.meta_whatsapp.otp_template_lang', 'ar');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $phone,
            'type'              => 'template',
            'template'          => [
                'name'       => $templateName,
                'language'   => ['code' => $langCode],
                'components' => [
                    [
                        'type'       => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otp],
                        ],
                    ],
                    [
                        'type'       => 'button',
                        'sub_type'   => 'url',
                        'index'      => '0',
                        'parameters' => [
                            ['type' => 'text', 'text' => $otp],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->post("https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages", $payload);

            if ($response->successful()) {
                $this->lastMessageId = $response->json('messages.0.id');
                Log::info('WhatsApp OTP sent', ['phone' => substr($phone, 0, -4) . '****']);
                return self::OTP_SENT;
            }

            Log::warning('WhatsApp OTP failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return $response->status() === 400 && in_array((int) $response->json('error.code'), self::RECIPIENT_ERROR_CODES, true)
                ? self::OTP_INVALID
                : self::OTP_UNAVAILABLE;
        } catch (\Throwable $e) {
            Log::error('WhatsApp OTP exception', [
                'message' => $e->getMessage(),
            ]);
            return self::OTP_UNAVAILABLE;
        }
    }
}
