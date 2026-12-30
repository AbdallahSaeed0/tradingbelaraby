<?php

namespace App\Http\Controllers;

use App\Rules\InternationalPhone;
use App\Services\VerificationSettingsService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Confirms the student's WhatsApp number on the checkout page, before the pay button opens.
 * The only place on the site that sends (paid) WhatsApp codes.
 */
class CheckoutWhatsappController extends Controller
{
    private const SESSION_PHONE = 'checkout_otp_phone';
    private const SESSION_SENT_AT = 'checkout_otp_sent_at';
    private const RESEND_SECONDS = 60;

    public function __construct(private WhatsAppService $whatsapp)
    {
        $this->middleware('auth');
    }

    public function send(Request $request, VerificationSettingsService $settings): JsonResponse
    {
        $phone = $this->validatedPhone($request);
        $user = $request->user();

        // Nothing to confirm: never pay for a code that is not needed
        if (!$settings->isCheckoutOtpOn() || $user->hasVerifiedWhatsapp($phone)) {
            return response()->json(['success' => true, 'verified' => true]);
        }
        if (!$user->cartItems()->exists()) {
            return $this->failure(custom_trans('Your cart is empty', 'front'));
        }

        $result = $this->whatsapp->requestOtp($phone);

        if ($result !== WhatsAppService::OTP_SENT) {
            Log::warning('Checkout WhatsApp code not sent', ['user_id' => $user->id, 'result' => $result]);
            return $this->failure(self::message($result));
        }

        session([self::SESSION_PHONE => $phone, self::SESSION_SENT_AT => now()->timestamp]);

        return response()->json([
            'success' => true,
            'verified' => false,
            'wait' => self::RESEND_SECONDS,
            'message' => custom_trans('We sent a 6-digit code to your WhatsApp. It is valid for 10 minutes.', 'front'),
        ]);
    }

    /**
     * WhatsApp often accepts a message first and reports a number without WhatsApp a moment later
     * (through the webhook), so the page asks here after sending.
     */
    public function status(): JsonResponse
    {
        $phone = session(self::SESSION_PHONE);
        $failure = $phone ? $this->whatsapp->deliveryFailure($phone) : null;

        return response()->json(['failed' => $failure !== null, 'message' => $failure ? self::message($failure) : null]);
    }

    /**
     * The code sent in this session that can still be used, if any.
     *
     * @return array{phone: string, wait: int}|null
     */
    public static function pendingCode(): ?array
    {
        $phone = session(self::SESSION_PHONE);
        if (!$phone || !app(WhatsAppService::class)->hasActiveOtp($phone)) {
            return null;
        }

        return [
            'phone' => $phone,
            'wait' => max(0, self::RESEND_SECONDS - (now()->timestamp - (int) session(self::SESSION_SENT_AT))),
        ];
    }

    public function verify(Request $request): JsonResponse
    {
        $phone = $this->validatedPhone($request);
        // Accept Arabic digits and a code pasted with spaces
        $request->merge(['code' => preg_replace('/\D/', '', WhatsAppService::latinDigits((string) $request->input('code')))]);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => custom_trans('Please enter the 6-digit code.', 'front'),
            'code.digits' => custom_trans('Please enter the 6-digit code.', 'front'),
        ]);

        if (!$this->whatsapp->verifyOtp($phone, $request->code)) {
            return $this->failure(custom_trans('The code is wrong or has expired. After 5 wrong tries you need a new code.', 'front'));
        }

        $request->user()->markWhatsappVerified($phone);
        session()->forget([self::SESSION_PHONE, self::SESSION_SENT_AT]);

        return response()->json([
            'success' => true,
            'verified' => true,
            'message' => custom_trans('Your WhatsApp number has been verified.', 'front'),
        ]);
    }

    private function validatedPhone(Request $request): string
    {
        $request->merge(['phone' => WhatsAppService::latinDigits((string) $request->input('phone'))]);

        return $request->validate([
            'phone' => ['required', 'string', 'max:20', new InternationalPhone],
        ], [
            'phone.required' => custom_trans('Please enter your WhatsApp number.', 'front'),
        ])['phone'];
    }

    private function failure(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], 422);
    }

    private static function message(string $result): string
    {
        return match ($result) {
            WhatsAppService::OTP_LIMITED => custom_trans('Too many codes were requested. Use the last code you received, try again later, or contact us on 201027254087.', 'front'),
            WhatsAppService::OTP_INVALID => custom_trans('This number is not on WhatsApp. Enter another number or contact us on 201027254087.', 'front'),
            default => custom_trans('We could not send the code right now. Try again in a few minutes or contact us on 201027254087.', 'front'),
        };
    }
}
