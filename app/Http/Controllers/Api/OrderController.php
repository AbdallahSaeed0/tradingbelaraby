<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\CourseEnrollment;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Support\CheckoutPricing;
use App\Services\Payment\AppleIapService;
use App\Services\Payment\GooglePlayService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /**
     * Create a new order
     */
    public function store(Request $request, AppleIapService $appleIapService, GooglePlayService $googlePlayService): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $request->validate([
            'course_ids'            => 'required|array|min:1',
            'course_ids.*'          => 'exists:courses,id',
            'payment_method'        => 'required|in:visa,free,cash_on_delivery,bank_transfer,apple_iap,google_play',
            'coupon_code'           => 'nullable|string|max:50',
            'transaction_reference' => 'nullable|string|max:255',
            'apple_receipt'         => 'required_if:payment_method,apple_iap|string',
            'apple_transaction_id'  => 'required_if:payment_method,apple_iap|string|max:255',
            'google_product_id'     => 'required_if:payment_method,google_play|string|max:255',
            'google_purchase_token' => 'required_if:payment_method,google_play|string',
        ]);

        $appleVerification = null;

        DB::beginTransaction();
        try {
            // Get courses
            $courses = Course::whereIn('id', $request->course_ids)->get();
            
            if ($courses->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No valid courses found',
                ], 400);
            }

            if ($request->payment_method === 'apple_iap') {
                if ($courses->count() !== 1) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'App Store purchases must be completed one course at a time.',
                    ], 422);
                }

                $course = $courses->first();
                if ($course->is_free || (float) $course->price <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'This course does not require App Store purchase.',
                    ], 422);
                }

                $existingOrder = Order::where('payment_gateway_id', $request->apple_transaction_id)->first();
                if ($existingOrder) {
                    DB::rollBack();
                    return response()->json([
                        'success' => true,
                        'message' => 'Order already processed.',
                        'data' => new OrderResource($existingOrder->load('items')),
                    ], 200);
                }

                try {
                    $appleVerification = $appleIapService->verifyPurchase(
                        (string) $request->apple_receipt,
                        (string) $request->apple_transaction_id,
                        $appleIapService->expectedProductIdForCourse($course->id),
                    );
                } catch (\Throwable $e) {
                    DB::rollBack();
                    Log::warning('Apple IAP verification failed: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => 'App Store purchase verification failed.',
                    ], 402);
                }
            }

            if ($request->payment_method === 'google_play') {
                if ($courses->count() !== 1) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Google Play purchases must be completed one course at a time.',
                    ], 422);
                }

                $course = $courses->first();
                if ($course->is_free || (float) $course->price <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'This course does not require Google Play purchase.',
                    ], 422);
                }

                $existingOrder = Order::where('payment_gateway_id', $request->google_purchase_token)->first();
                if ($existingOrder) {
                    DB::rollBack();
                    return response()->json([
                        'success' => true,
                        'message' => 'Order already processed.',
                        'data' => new OrderResource($existingOrder->load('items')),
                    ], 200);
                }

                try {
                    $googlePlayService->verifyPurchase(
                        (string) $request->google_product_id,
                        (string) $request->google_purchase_token,
                        $googlePlayService->expectedProductIdForCourse($course->id),
                    );
                } catch (\Throwable $e) {
                    DB::rollBack();
                    Log::warning('Google Play verification failed: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                    ], 402);
                }
            }

            // Calculate subtotal
            $subtotal = $courses->sum('price');
            $discountAmount = 0;
            $couponId = null;

            $coupon = null;

            // Apply coupon if provided (not for App Store / Google Play purchases, which have fixed catalog prices)
            if ($request->coupon_code && !in_array($request->payment_method, ['apple_iap', 'google_play'])) {
                $resolved = $this->resolveCoupon((string) $request->coupon_code, $user, $courses);
                if ($resolved['coupon']) {
                    $coupon = $resolved['coupon'];
                    $discountAmount = $resolved['discount'];
                    $couponId = $coupon->id;
                }
            }

            // A free App Store offer code: the student paid nothing, so record the order as fully discounted.
            $redeemedAppleOfferCode = $appleVerification
                && $appleVerification['offer_type'] === AppleIapService::OFFER_TYPE_OFFER_CODE;
            if ($redeemedAppleOfferCode && $appleVerification['price'] !== null && $appleVerification['price'] <= 0) {
                $discountAmount = (float) $subtotal;
            }

            $total = $subtotal - $discountAmount;

            // For free courses, total should be 0
            $allFree = $courses->every(fn($course) => $course->is_free || $course->price == 0);
            if ($allFree) {
                $total = 0;
                $subtotal = 0;
            }

            $initialStatus = match ($request->payment_method) {
                'cash_on_delivery' => 'pending',
                'apple_iap', 'google_play' => 'completed',
                default => $total == 0 ? 'completed' : 'pending',
            };

            $paymentGatewayId = match ($request->payment_method) {
                'apple_iap' => (string) $request->apple_transaction_id,
                'google_play' => (string) $request->google_purchase_token,
                default => null,
            };

            // Generate order number
            $orderNumber = 'ORD-' . strtoupper(Str::random(8)) . '-' . now()->format('Ymd');

            // Create order (billing from user profile for API/mobile checkout)
            $parts = explode(' ', $user->name, 2);
            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'total' => $total,
                'discount_amount' => $discountAmount,
                'coupon_id' => $couponId,
                'payment_method' => $request->payment_method,
                'payment_gateway_id' => $paymentGatewayId,
                'status' => $initialStatus,
                'billing_email' => $user->email,
                'billing_first_name' => $parts[0] ?? '',
                'billing_last_name' => $parts[1] ?? '',
                'billing_phone' => $user->phone ?? '',
                'billing_address' => $user->address ?? '',
                'billing_city' => $user->city ?? '',
                'billing_state' => $user->state ?? '',
                'billing_postal_code' => $user->postal_code ?? '',
                'billing_country' => $user->country ?? '',
            ]);

            $lineItems = $courses->map(fn ($course) => [
                'key' => 'course_' . $course->id,
                'price' => (float) $course->price,
            ])->all();

            $paidByCourse = CheckoutPricing::allocateLineTotals($lineItems, (float) $subtotal, (float) $discountAmount);

            // Create order items
            foreach ($courses as $course) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'course_id' => $course->id,
                    'price' => $paidByCourse['course_' . $course->id] ?? $course->price,
                ]);
            }

            // If cash-on-delivery, bank_transfer, apple_iap, google_play, or free, create enrollments
            if (in_array($request->payment_method, ['cash_on_delivery', 'bank_transfer', 'apple_iap', 'google_play']) || $total == 0) {
                foreach ($courses as $course) {
                    $existingEnrollment = CourseEnrollment::where('user_id', $user->id)
                        ->where('course_id', $course->id)
                        ->first();

                    if (!$existingEnrollment) {
                        CourseEnrollment::create([
                            'user_id'            => $user->id,
                            'course_id'          => $course->id,
                            'transaction_id'     => $request->payment_method === 'bank_transfer' && $request->transaction_reference
                                ? $request->transaction_reference
                                : ($request->payment_method === 'apple_iap'
                                    ? (string) $request->apple_transaction_id
                                    : ($request->payment_method === 'google_play'
                                        ? (string) $request->google_purchase_token
                                        : $order->order_number)),
                            'status'             => in_array($request->payment_method, ['apple_iap', 'google_play']) || $total == 0 ? 'active' : 'pending',
                            'enrolled_at'        => in_array($request->payment_method, ['apple_iap', 'google_play']) || $total == 0 ? now() : null,
                            'progress_percentage'=> 0,
                            'payment_method'     => $request->payment_method,
                            'amount_paid'        => $paidByCourse['course_' . $course->id] ?? $course->price,
                            'notes'              => $request->payment_method === 'bank_transfer'
                                ? 'Bank transfer reference: ' . ($request->transaction_reference ?? 'Not provided')
                                : ($request->payment_method === 'apple_iap'
                                    ? ($redeemedAppleOfferCode
                                        ? 'Verified App Store purchase (offer code redeemed'
                                            . ($appleVerification['offer_identifier'] ? ': ' . $appleVerification['offer_identifier'] : '')
                                            . ($appleVerification['price'] !== null
                                                ? ', paid ' . $appleVerification['price'] . ' ' . ($appleVerification['currency'] ?? '')
                                                : '')
                                            . ')'
                                        : 'Verified App Store purchase')
                                    : ($request->payment_method === 'google_play'
                                        ? 'Verified Google Play purchase'
                                        : null)),
                        ]);
                    }
                }
            }

            if ($total == 0 || in_array($request->payment_method, ['apple_iap', 'google_play'])) {
                $order->update(['status' => 'completed']);
            }

            if ($coupon) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'used_at' => now(),
                ]);
                $coupon->incrementUsage();
            }

            DB::commit();

            $response = [
                'success' => true,
                'message' => $total == 0
                    ? 'Order created and enrollment completed successfully'
                    : match ($request->payment_method) {
                        'apple_iap' => 'App Store purchase completed successfully.',
                        'google_play' => 'Google Play purchase completed successfully.',
                        'cash_on_delivery' => 'Order created. Enrollment will be activated after payment confirmation.',
                        'bank_transfer' => 'Your order has been received. Enrollment will be activated once your bank transfer is confirmed by the admin.',
                        default => 'Order created successfully',
                    },
                'data' => new OrderResource($order->load('items')),
            ];

            return response()->json($response, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create order: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check a coupon code against the courses being bought, before the order is placed.
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $user = Auth::user();

        $request->validate([
            'coupon_code'  => 'required|string|max:50',
            'course_ids'   => 'required|array|min:1',
            'course_ids.*' => 'exists:courses,id',
        ]);

        $courses = Course::whereIn('id', $request->course_ids)->get();
        $resolved = $this->resolveCoupon((string) $request->coupon_code, $user, $courses);

        if (!$resolved['coupon']) {
            return response()->json([
                'success' => false,
                'message' => $resolved['message'],
            ], 422);
        }

        $subtotal = (float) $courses->sum('price');
        $coupon = $resolved['coupon'];

        return response()->json([
            'success' => true,
            'message' => 'Coupon applied',
            'data' => [
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => (float) $coupon->discount_value,
                'subtotal' => $subtotal,
                'discount' => $resolved['discount'],
                'total' => max(0, $subtotal - $resolved['discount']),
            ],
        ]);
    }

    /**
     * Find a coupon the user may use on these courses and work out its discount.
     *
     * @return array{coupon: ?Coupon, discount: float, message: ?string}
     */
    private function resolveCoupon(string $code, $user, $courses): array
    {
        CouponUsage::pruneOrphanedUsages();

        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (!$coupon) {
            return ['coupon' => null, 'discount' => 0.0, 'message' => 'Invalid coupon code'];
        }

        if (!$coupon->isValidForUser($user)) {
            return ['coupon' => null, 'discount' => 0.0, 'message' => 'This coupon is not valid for you or has reached its usage limit'];
        }

        $eligible = $courses->filter(fn ($course) => $coupon->appliesToCourse($course));
        if ($eligible->isEmpty()) {
            return ['coupon' => null, 'discount' => 0.0, 'message' => 'This coupon does not apply to these courses'];
        }

        $discount = $coupon->calculateDiscount((float) $eligible->sum('price'));
        if ($discount <= 0) {
            return ['coupon' => null, 'discount' => 0.0, 'message' => 'This coupon does not apply to these courses'];
        }

        return ['coupon' => $coupon, 'discount' => (float) $discount, 'message' => null];
    }

    /**
     * Get user's orders
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $orders = $user->orders()
            ->with('items.course')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Get order details
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $order = $user->orders()
            ->with('items.course')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => new OrderResource($order),
        ]);
    }

    /**
     * Cancel order
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $order = $user->orders()->findOrFail($id);

        if ($order->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot cancel a completed order',
            ], 400);
        }

        $order->update(['status' => 'cancelled']);

        // Cancel related enrollments
        CourseEnrollment::where('transaction_id', $order->order_number)
            ->where('user_id', $user->id)
            ->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'data' => new OrderResource($order->load('items')),
        ]);
    }
}
