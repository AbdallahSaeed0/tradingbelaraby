<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Bundle;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\PaymentSettings;
use App\Notifications\CourseEnrollmentNotification;
use App\Services\Payment\TabbyService;
use App\Services\Payment\CyberSourceService;
use App\Services\VerificationSettingsService;
use App\Services\WhatsAppService;
use App\Support\CheckoutPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class CheckoutController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display the checkout page
     */
    public function index()
    {
        $user = Auth::user();
        $cartItems = $user->cartItems()->with('course.instructor', 'course.instructors', 'bundle.courses', 'subscriptionPlan')->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty');
        }

        $subtotal = $cartItems->sum(function($item) {
            return $item->getPrice();
        });

        $discount = 0;
        $coupon = null;

        // Check if coupon is stored in session
        if (session()->has('applied_coupon')) {
            $couponCode = session('applied_coupon');
            $coupon = Coupon::where('code', $couponCode)->first();

            if ($coupon && $coupon->isValidForUser($user) && $coupon->appliesToCart($cartItems)) {
                $discount = $coupon->calculateDiscountForCart($cartItems);
            } else {
                // Remove invalid coupon from session
                session()->forget('applied_coupon');
                $coupon = null;
            }
        }

        // Back from the WhatsApp code page: refill what was typed before it
        if ($typed = session()->pull('checkout_input')) {
            session()->now('_old_input', $typed);
        }

        $total = $subtotal - $discount;
        $paymentSettings = PaymentSettings::getSettings();

        return view('checkout.index', compact('cartItems', 'subtotal', 'total', 'discount', 'coupon', 'user', 'paymentSettings'));
    }

    /**
     * Apply coupon to checkout
     */
    public function applyCoupon(Request $request)
    {
        $request->validate([
            'coupon_code' => 'required|string|max:50'
        ]);

        $user = Auth::user();
        CouponUsage::pruneOrphanedUsages();
        $cartItems = $user->cartItems()->with('course', 'bundle')->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty'
            ]);
        }

        $couponCode = strtoupper($request->coupon_code);
        $coupon = Coupon::where('code', $couponCode)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid coupon code'
            ]);
        }

        if (!$coupon->isValidForUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'This coupon is not valid for you or has reached its usage limit'
            ]);
        }

        if (!$coupon->appliesToCart($cartItems)) {
            return response()->json([
                'success' => false,
                'message' => 'This coupon does not apply to items in your cart'
            ]);
        }

        $subtotal = $cartItems->sum(function($item) {
            return $item->getPrice();
        });

        $discount = $coupon->calculateDiscountForCart($cartItems);
        $total = $subtotal - $discount;

        // Store coupon in session
        session(['applied_coupon' => $couponCode]);

        return response()->json([
            'success' => true,
            'message' => 'Coupon applied successfully!',
            'discount' => number_format($discount, 2),
            'total' => number_format($total, 2)
        ]);
    }

    /**
     * Remove coupon from checkout
     */
    public function removeCoupon()
    {
        session()->forget('applied_coupon');

        return response()->json([
            'success' => true,
            'message' => 'Coupon removed successfully'
        ]);
    }

    /**
     * Save the number typed at checkout on the account and, when WhatsApp verification is on,
     * send the student to confirm it before any order is created. Null = go on with the order.
     */
    private function requireVerifiedWhatsapp(Request $request, \App\Models\User $user)
    {
        $user->update(['phone' => $request->phone]);

        if ($user->hasVerifiedPhone() || !app(VerificationSettingsService::class)->isWhatsappReady()) {
            return null;
        }

        $whatsapp = app(WhatsAppService::class);
        $result = $whatsapp->hasActiveOtp($user->phone)
            ? WhatsAppService::OTP_SENT
            : $whatsapp->requestOtp($user->phone);

        // A problem on our side or Meta's must not stop sales
        if ($result === WhatsAppService::OTP_UNAVAILABLE) {
            Log::warning('Checkout continued without WhatsApp verification: code could not be sent', ['user_id' => $user->id]);
            return null;
        }

        if ($result === WhatsAppService::OTP_INVALID) {
            return back()->withInput()->withErrors([
                'phone' => custom_trans('We could not send a code to this number. Check that it is correct and has WhatsApp.', 'front'),
            ]);
        }

        session(['checkout_input' => $request->except('_token')]);
        redirect()->setIntendedUrl(route('checkout.index'));

        return redirect()->route('whatsapp.verify')
            ->with('whatsapp_otp_result', $result)
            ->with('info', custom_trans('Confirm your WhatsApp number to complete your payment.', 'front'));
    }

    /**
     * Process the checkout
     */
    public function process(Request $request, TabbyService $tabbyService)
    {
        $request->validate([
            'first_name'            => 'required|string|max:255',
            'last_name'             => 'required|string|max:255',
            'email'                 => 'required|email',
            'phone'                 => ['required', 'string', 'max:20', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'address'               => 'nullable|string',
            'city'                  => 'nullable|string|max:255',
            'state'                 => 'nullable|string|max:255',
            'postal_code'           => 'nullable|string|max:20',
            'country'               => 'nullable|string|max:255',
            'payment_method'        => 'required|in:visa,stripe,free,bank_transfer',
            'transaction_reference' => 'nullable|string|max:255',
        ], [
            'phone.required' => custom_trans('Please enter your WhatsApp number.', 'front'),
            'phone.regex' => custom_trans('Please enter a valid phone number for the selected country.', 'front'),
        ]);

        $user = Auth::user();
        Order::expireStalePending($user->id);
        $cartItems = $user->cartItems()->with('course', 'bundle.courses', 'subscriptionPlan')->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty');
        }

        $subtotal = $cartItems->sum(function($item) {
            return $item->getPrice();
        });

        // Apply coupon if exists
        $discount = 0;
        $coupon = null;
        if (session()->has('applied_coupon')) {
            $couponCode = session('applied_coupon');
            $coupon = Coupon::where('code', $couponCode)->first();

            if ($coupon && $coupon->isValidForUser($user) && $coupon->appliesToCart($cartItems)) {
                $discount = $coupon->calculateDiscountForCart($cartItems);
            }
        }

        $total = $subtotal - $discount;

        // Check if all courses are free
        $allFree = $cartItems->every(function($item) {
            return $item->getPrice() == 0;
        });

        // Validate payment method
        if ($request->payment_method === 'free' && !$allFree) {
            return back()->withErrors(['payment_method' => 'Free enrollment is only available for free courses']);
        }

        if (in_array($request->payment_method, ['visa', 'stripe']) && $allFree) {
            return back()->withErrors(['payment_method' => 'Free courses do not require payment']);
        }

        if ($request->payment_method === 'stripe' && !config('stripe.enabled')) {
            return back()->withErrors(['payment_method' => 'This payment method is not available']);
        }

        if ($verify = $this->requireVerifiedWhatsapp($request, $user)) {
            return $verify;
        }

        try {
            DB::beginTransaction();

            // Create order
            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => 'ORD-' . strtoupper(uniqid()),
                'subtotal' => $subtotal,
                'total' => $total,
                'coupon_id' => $coupon ? $coupon->id : null,
                'discount_amount' => $discount,
                'payment_method' => $request->payment_method,
                'status' => $request->payment_method === 'free' ? 'completed' : 'pending',
                'payment_gateway_id' => $request->payment_method === 'bank_transfer' ? $request->transaction_reference : null,
                'billing_first_name' => $request->first_name,
                'billing_last_name' => $request->last_name,
                'billing_email' => $request->email,
                'billing_phone' => $request->phone,
                'billing_address' => $request->address ?? '',
                'billing_city' => $request->city ?? '',
                'billing_state' => $request->state ?? '',
                'billing_postal_code' => $request->postal_code ?? '',
                'billing_country' => $request->country ?? '',
            ]);

            $lineItems = $cartItems->map(function ($cartItem) {
                return [
                    'key' => $cartItem->isBundle()
                        ? 'bundle_' . $cartItem->bundle_id
                        : 'course_' . $cartItem->course_id,
                    'price' => $cartItem->getPrice(),
                ];
            })->all();

            $paidByLine = CheckoutPricing::allocateLineTotals($lineItems, $subtotal, $discount);

            // Create order items and enrollments
            foreach ($cartItems as $cartItem) {
                if ($cartItem->isBundle()) {
                    $bundlePaid = $paidByLine['bundle_' . $cartItem->bundle_id] ?? $cartItem->getPrice();
                    $coursePaidAmounts = CheckoutPricing::splitBundleAmountAmongCourses(
                        $cartItem->bundle->courses,
                        $bundlePaid
                    );

                    // Handle bundle
                    OrderItem::create([
                        'order_id' => $order->id,
                        'bundle_id' => $cartItem->bundle_id,
                        'price' => $bundlePaid,
                    ]);

                    // Enroll user in all courses in the bundle
                    $enrollmentStatus = 'active';
                    if (in_array($request->payment_method, ['bank_transfer', 'visa', 'stripe'])) {
                        $enrollmentStatus = 'pending';
                    }

                    foreach ($cartItem->bundle->courses as $course) {
                        // Keep existing enrollments (and their progress); lifetime is applied after payment
                        if ($user->enrollments()->where('course_id', $course->id)
                            ->whereIn('status', ['active', 'completed', 'expired', 'pending'])->exists()) {
                            continue;
                        }

                        $user->enrollments()->updateOrCreate(
                            ['course_id' => $course->id],
                            [
                                'status' => $enrollmentStatus,
                                'enrolled_at' => $enrollmentStatus === 'active' ? now() : null,
                                'progress_percentage' => 0,
                                'payment_method' => $request->payment_method,
                                'transaction_id' => $request->payment_method === 'bank_transfer' && $request->transaction_reference
                                    ? $request->transaction_reference
                                    : $order->order_number,
                                'notes' => $request->payment_method === 'bank_transfer'
                                    ? 'Bank transfer reference: ' . ($request->transaction_reference ?? 'Not provided')
                                    : null,
                                'amount_paid' => $coursePaidAmounts[$course->id] ?? 0,
                            ]
                        );

                        try {
                            $language = Session::get('frontend_locale', config('app.locale'));
                            $language = in_array($language, ['ar', 'en']) ? $language : 'en';
                            $user->notify(new CourseEnrollmentNotification($course, $order, $language));
                        } catch (\Exception $e) {
                            Log::error('Failed to send enrollment notification', [
                                'user_id' => $user->id,
                                'course_id' => $course->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                } else {
                    $coursePaid = $paidByLine['course_' . $cartItem->course_id] ?? $cartItem->getPrice();
                    $plan = $cartItem->isSubscription() ? $cartItem->subscriptionPlan : null;

                    // Handle individual course
                    OrderItem::create([
                        'order_id' => $order->id,
                        'course_id' => $cartItem->course_id,
                        'subscription_plan_id' => $plan?->id,
                        'duration_months' => $plan?->duration_months,
                        'is_renewal' => $cartItem->isRenewal(),
                        'price' => $coursePaid,
                    ]);

                    // Existing enrollment (extending a subscription or upgrading to lifetime): leave it and its
                    // progress untouched; the paid time/lifetime is applied once the payment is confirmed.
                    $existingEnrollment = $user->enrollments()->where('course_id', $cartItem->course_id)->first();
                    if ($existingEnrollment && in_array($existingEnrollment->status, ['active', 'completed', 'expired'], true)) {
                        continue;
                    }

                    $enrollmentStatus = 'active';
                    if (in_array($request->payment_method, ['bank_transfer', 'visa', 'stripe'])) {
                        $enrollmentStatus = 'pending';
                    }

                    $enrollment = $user->enrollments()->updateOrCreate(
                        ['course_id' => $cartItem->course_id],
                        [
                            'status'               => $enrollmentStatus,
                            'access_type'          => $plan ? 'subscription' : 'lifetime',
                            'subscription_plan_id' => $plan?->id,
                            'expires_at'           => null,
                            'enrolled_at'          => $enrollmentStatus === 'active' ? now() : null,
                            'progress_percentage'  => 0,
                            'payment_method'       => $request->payment_method,
                            'transaction_id'       => $request->payment_method === 'bank_transfer' && $request->transaction_reference
                                ? $request->transaction_reference
                                : $order->order_number,
                            'notes'                => $request->payment_method === 'bank_transfer'
                                ? 'Bank transfer reference: ' . ($request->transaction_reference ?? 'Not provided')
                                : null,
                            'amount_paid'          => $coursePaid,
                        ]
                    );

                    // Send enrollment notification email
                    try {
                        $course = Course::find($cartItem->course_id);
                        if ($course) {
                            $language = Session::get('frontend_locale', config('app.locale'));
                            $language = in_array($language, ['ar', 'en']) ? $language : 'en';
                            $user->notify(new CourseEnrollmentNotification($course, $order, $language));
                        }
                    } catch (\Exception $e) {
                        Log::error('Failed to send enrollment notification', [
                            'user_id' => $user->id,
                            'course_id' => $cartItem->course_id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            // Track coupon usage
            if ($coupon) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'used_at' => now(),
                ]);

                $coupon->incrementUsage();

                // Clear coupon from session
                session()->forget('applied_coupon');
            }

            if ($request->payment_method === 'free') {
                $order->applyEnrollmentAccess();
            }

            DB::commit();

            if ($request->payment_method === 'free') {
                // Clear cart for free enrollments
                $user->cartItems()->delete();

                return redirect()->route('checkout.success', $order->id)
                    ->with('success', 'Courses enrolled successfully!');
            } elseif ($request->payment_method === 'bank_transfer') {
                $user->cartItems()->delete();

                return redirect()->route('checkout.bank-transfer-pending', $order->id);
            }
            // Tabby payment commented out - not configured
            /* elseif ($request->payment_method === 'tabby') {
                // Prepare data for Tabby
                $items = $cartItems->map(function ($item) {
                     return [
                         'id' => $item->course_id,
                         'title' => $item->course->name,
                         'quantity' => 1,
                         'unit_price' => $item->course->price,
                     ];
                })->toArray();

                $customer = [
                    'name' => $request->first_name . ' ' . $request->last_name,
                    'phone' => $request->phone,
                    'email' => $request->email,
                ];

                $shippingAddress = [
                    'city' => $request->city,
                    'address' => $request->address,
                    'zip' => $request->postal_code,
                ];

                try {
                    $session = $tabbyService->createCheckoutSession($order, $items, $customer, $shippingAddress);

                    // Find web_url
                    $webUrl = $session['configuration']['available_products']['installments'][0]['web_url'] ?? null;
                    if (!$webUrl) {
                        // Try alternative path
                        $webUrl = $session['configuration']['available_products']['pay_later'][0]['web_url'] ?? null;
                    }

                    if ($webUrl) {
                         return redirect()->away($webUrl);
                    }

                    throw new \Exception('Tabby payment URL not found in response.');

                } catch (\Exception $e) {
                    // Log error and redirect back
                    Log::error('Tabby Checkout Error: ' . $e->getMessage());
                    return redirect()->route('checkout.index')->with('error', 'Unable to initiate Tabby payment: ' . $e->getMessage());
                }

            } */
            else {
                // Card payment: Stripe Checkout, or NBE Hosted Checkout when enabled, otherwise CyberSource.
                // Note: Cart will be cleared after successful payment confirmation
                $cardRoute = match (true) {
                    $request->payment_method === 'stripe' => 'stripe.pay',
                    config('nbe.enabled') => 'nbe.pay',
                    default => 'checkout.payment',
                };

                return redirect()->route($cardRoute, $order->id);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Checkout Process Error: ' . $e->getMessage());
            return back()->with('error', 'An error occurred during checkout. Please try again.');
        }
    }

    /**
     * Display success page
     */
    public function success(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        // Report the conversion to Google Analytics once per order
        // (every payment gateway redirects here after a successful payment)
        $sentOrders = session('ga_sent_orders', []);
        if ($order->status === 'completed' && !in_array($order->id, $sentOrders, true)) {
            $order->loadMissing('orderItems.course');
            $items = $order->orderItems->map(fn ($item) => [
                'item_id' => (string) $item->course_id,
                'item_name' => $item->course->name ?? '',
                'price' => (float) $item->price,
                'quantity' => 1,
            ])->values()->all();

            if ((float) $order->total > 0) {
                ga_event('purchase', [
                    'transaction_id' => (string) $order->order_number,
                    'value' => (float) $order->total,
                    'currency' => 'SAR',
                    'items' => $items,
                ]);
            }
            foreach ($items as $item) {
                ga_event('enroll', [
                    'course_id' => $item['item_id'],
                    'course_name' => $item['item_name'],
                    'value' => $item['price'],
                    'currency' => 'SAR',
                ]);
            }

            $sentOrders[] = $order->id;
            session(['ga_sent_orders' => array_slice($sentOrders, -20)]);
        }

        return view('checkout.success', compact('order'));
    }

    /**
     * Display the CyberSource Unified Checkout card payment page.
     */
    public function payment(Order $order, CyberSourceService $cyberSource)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        if ($order->status === 'failed') {
            return redirect()->route('cart.index')
                ->with('error', 'This payment session has expired. Please try again.');
        }

        if ($order->status !== 'pending') {
            return redirect()->route('checkout.success', $order->id);
        }

        try {
            $captureContext = $cyberSource->generateCaptureContext($order);
        } catch (\Exception $e) {
            Log::error('CyberSource Capture Context Error: ' . $e->getMessage(), ['order_id' => $order->id]);
            return redirect()->route('checkout.index')
                ->with('error', 'Unable to start the payment session. Please try again.');
        }

        return view('checkout.payment', compact('order', 'captureContext'));
    }

    /**
     * Confirm a Unified Checkout payment result and finalize the order.
     */
    public function completePayment(Request $request, Order $order, CyberSourceService $cyberSource)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'result' => 'required|string',
        ]);

        if (!$order->isAwaitingPayment()) {
            return response()->json(['success' => true, 'redirect' => route('checkout.success', $order->id)]);
        }

        try {
            $decoded = $cyberSource->decodeUnverifiedJwtPayload($request->input('result'));

            // TEMP: log the full decoded result payload so we can see its real
            // claim names instead of guessing.
            Log::info('CyberSource Result JWT Decoded Payload', [
                'order_id' => $order->id,
                'raw_result' => $request->input('result'),
                'decoded' => $decoded,
            ]);

            // getPaymentDetails() (/flex/v2/payment-details/{ttJti}) only ever
            // returns what was captured (masked card, billing) — it carries no
            // approval status field at all. So the outcome must come from the
            // signed result JWT's own "details.outcome"/"details.status" claim.
            // We fail CLOSED here: an explicit good outcome is required to
            // approve; anything missing or unrecognized is treated as a decline.
            $outcome = $decoded['details']['outcome'] ?? $decoded['details']['status'] ?? null;
            $goodOutcomes = ['AUTHORIZED', 'APPROVED', 'COMPLETED', 'COMPLETE', 'SUCCESS'];

            if ($outcome === null || !in_array($outcome, $goodOutcomes, true)) {
                Log::warning('CyberSource Payment Not Approved', [
                    'order_id' => $order->id,
                    'outcome' => $outcome,
                    'message' => $decoded['details']['message'] ?? null,
                    'reason' => $decoded['details']['errorInformation']['reason'] ?? null,
                ]);
                return response()->json([
                    'success' => false,
                    'message' => $decoded['details']['message'] ?? 'Payment was not approved.',
                ], 422);
            }

            // metadata.ttJti is the transient token's jti — the id the
            // Unified-Checkout-scoped lookup endpoint expects. Used here only
            // to corroborate the token is real and the amount matches; it is
            // never the source of the approval decision itself (see above).
            $ttJti = $decoded['metadata']['ttJti'] ?? null;

            if (!$ttJti) {
                throw new \Exception('ttJti claim missing from result payload.');
            }

            $payment = $cyberSource->getPaymentDetails($ttJti);

            Log::info('CyberSource Payment Details Raw Response', [
                'order_id' => $order->id,
                'tt_jti' => $ttJti,
                'payment' => $payment,
            ]);

            if (empty($payment)) {
                Log::error('CyberSource Payment Details Empty Response', [
                    'order_id' => $order->id,
                    'tt_jti' => $ttJti,
                ]);
                return response()->json(['success' => false, 'message' => 'Payment could not be confirmed.'], 422);
            }

            $paidAmount = $payment['orderInformation']['amountDetails']['totalAmount'] ?? null;
            $expectedAmount = $cyberSource->usdAmountForOrder($order);

            if ($paidAmount !== null && bccomp((string) $paidAmount, $expectedAmount, 2) !== 0) {
                Log::error('CyberSource Payment Amount Mismatch', [
                    'order_id' => $order->id,
                    'tt_jti' => $ttJti,
                    'paid' => $paidAmount,
                    'expected' => $expectedAmount,
                ]);
                return response()->json(['success' => false, 'message' => 'Payment amount mismatch.'], 422);
            }

            $paymentId = $decoded['details']['id'] ?? $ttJti;

            DB::beginTransaction();

            $order->update([
                'status' => 'completed',
                'payment_gateway_id' => $paymentId,
            ]);

            $courseIds = $order->getCourseIds();
            $order->user->enrollments()
                ->whereIn('course_id', $courseIds)
                ->where('status', 'pending')
                ->update([
                    'status' => 'active',
                    'enrolled_at' => now(),
                ]);

            $order->applyEnrollmentAccess();

            $order->user->cartItems()->delete();

            DB::commit();

            return response()->json(['success' => true, 'redirect' => route('checkout.success', $order->id)]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('CyberSource Complete Payment Error: ' . $e->getMessage(), ['order_id' => $order->id]);
            return response()->json(['success' => false, 'message' => 'Unable to confirm payment. Please try again.'], 500);
        }
    }

    /**
     * Display bank transfer pending confirmation page
     */
    public function bankTransferPending(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }

        return view('checkout.bank-transfer-pending', compact('order'));
    }
}
