<?php

namespace App\Http\Controllers;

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

        session([self::SESSION_PHONE => $phone]);

        return response()->json([
            'success' => true,
            'verified' => false,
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

    public function verify(Request $request): JsonResponse
    {
        $phone = $this->validatedPhone($request);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => custom_trans('Please enter the 6-digit code.', 'front'),
            'code.digits' => custom_trans('Please enter the 6-digit code.', 'front'),
        ]);

        if (!$this->whatsapp->verifyOtp($phone, $request->code)) {
            return $this->failure(custom_trans('The code is wrong or has expired. After 5 wrong tries you need a new code.', 'front'));
        }

        $request->user()->markWhatsappVerified($phone);

        return response()->json([
            'success' => true,
            'verified' => true,
            'message' => custom_trans('Your WhatsApp number has been verified.', 'front'),
        ]);
    }

    private function validatedPhone(Request $request): string
    {
        return $request->validate([
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+[1-9][0-9]{7,14}$/'],
        ], [
            'phone.required' => custom_trans('Please enter your WhatsApp number.', 'front'),
            'phone.regex' => custom_trans('Please enter a valid phone number for the selected country.', 'front'),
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
