@extends('layouts.app')

@section('title', 'Checkout - ' . (\App\Models\MainContentSettings::getActive()?->site_name ?? 'Site Name'))

@section('content')
    <!-- Hero Section -->
    <section class="checkout-hero-section py-5 position-relative overflow-hidden">
        <div class="checkout-hero-bg position-absolute w-100 h-100 top-0 start-0"></div>
        <div class="container position-relative">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <!-- Progress Steps -->
                    <div class="checkout-steps mb-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="step-item completed">
                                    <div class="step-icon">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                    <div class="step-label">{{ custom_trans('cart', 'front') }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="step-item active">
                                    <div class="step-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="step-label">{{ custom_trans('checkout', 'front') }}</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="step-item">
                                    <div class="step-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="step-label">{{ custom_trans('complete', 'front') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center text-white">
                        <h1 class="fw-bold mb-3 display-4">{{ custom_trans('checkout', 'front') }}</h1>
                        <p class="lead mb-0">{{ custom_trans('complete_your_purchase', 'front') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Checkout Content -->
    <section class="checkout-content py-5">
        <div class="container">
            <form action="{{ route('checkout.process') }}" method="POST" id="checkoutForm">
                @csrf

                <!-- Display Validation Errors -->
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <h5 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>{{ custom_trans('Please correct the following errors:', 'front') }}</h5>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Display Success Message -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Display Error Message -->
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <i class="fas fa-times-circle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <!-- Checkout Form -->
                    <div class="col-lg-8 mb-4 mb-lg-0">
                        <!-- Billing Information -->
                        <div class="checkout-section bg-white rounded-3 shadow-sm p-4 mb-4 border border-light">
                            <div class="section-header d-flex align-items-center mb-4 pb-3 border-bottom">
                                <div class="section-icon me-3">
                                    <i class="fas fa-user-circle fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h4 class="fw-bold mb-0">{{ custom_trans('billing_information', 'front') }}</h4>
                                    <small class="text-muted">{{ custom_trans('enter_billing_details', 'front') }}</small>
                                </div>
                            </div>
                            @php
                                // "Ahmed Ali Hassan" -> first: Ahmed, last: Ali Hassan (one-word names fill both)
                                $nameParts = preg_split('/\s+/u', trim((string) $user->name), 2);
                                $billingFirstName = $nameParts[0] ?? '';
                                $billingLastName = $nameParts[1] ?? $billingFirstName;
                            @endphp
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">{{ custom_trans('first_name', 'front') }}
                                        *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name"
                                        value="{{ old('first_name', $billingFirstName) }}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">{{ custom_trans('last_name', 'front') }}
                                        *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name"
                                        value="{{ old('last_name', $billingLastName) }}" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="email" class="form-label">{{ custom_trans('email', 'front') }} *</label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="{{ $user->email }}" required>
                                </div>
                                @include('partials.intl-phone-input', [
                                    'label' => custom_trans('WhatsApp number', 'front') . ' *',
                                    'value' => old('phone', $pendingOtp['phone'] ?? $user->phone),
                                    'wrapperClass' => 'col-md-6 mb-3',
                                ])
                                @if ($whatsappOtp)
                                    @include('checkout.partials.whatsapp-otp')
                                @endif
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label">{{ custom_trans('address', 'front') }}</label>
                                <textarea class="form-control" id="address" name="address" rows="3">{{ old('address') }}</textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="country_code" class="form-label">{{ custom_trans('country', 'front') }}</label>
                                    <select class="form-select" id="country_code" aria-describedby="countryHelp">
                                        <option value="">{{ custom_trans('Select Country', 'front') }}</option>
                                        @include('partials.countries', ['selected' => old('country_code')])
                                    </select>
                                    <input type="hidden" name="country" id="country" value="{{ old('country') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="state" class="form-label">{{ custom_trans('state', 'front') }}</label>
                                    <select class="form-select" id="state" name="state" disabled>
                                        <option value="">{{ custom_trans('Select State', 'front') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="city" class="form-label">{{ custom_trans('city', 'front') }}</label>
                                    <select class="form-select" id="city" name="city" disabled>
                                        <option value="">{{ custom_trans('Select City', 'front') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="postal_code"
                                        class="form-label">{{ custom_trans('postal_code', 'front') }}</label>
                                    <input type="text" class="form-control" id="postal_code" name="postal_code"
                                        value="{{ old('postal_code') }}">
                                </div>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="checkout-section bg-white rounded-3 shadow-sm p-4 border border-light">
                            <div class="section-header d-flex align-items-center mb-4 pb-3 border-bottom">
                                <div class="section-icon me-3">
                                    <i class="fas fa-credit-card fa-2x text-success"></i>
                                </div>
                                <div>
                                    <h4 class="fw-bold mb-0">{{ custom_trans('payment_method', 'front') }}</h4>
                                    <small class="text-muted">{{ custom_trans('select_payment_method', 'front') }}</small>
                                </div>
                            </div>

                            @php
                                $allFree = $cartItems->every(function ($item) {
                                    return $item->getPrice() == 0;
                                });
                                $hasPaid = $cartItems->some(function ($item) {
                                    return $item->getPrice() > 0;
                                });
                            @endphp

                            <div class="payment-options-grid">
                                @if ($allFree)
                                    <div class="payment-option-card selected p-4 border rounded-3 position-relative">
                                        <input type="radio" name="payment_method" value="free" id="free_payment"
                                            checked class="position-absolute top-0 end-0 m-3">
                                        <div class="payment-icon mb-3">
                                            <i class="fas fa-graduation-cap fa-3x text-success"></i>
                                        </div>
                                        <h5 class="fw-bold mb-2">{{ custom_trans('free_enrollment', 'front') }}</h5>
                                        <p class="text-muted mb-0 small">
                                            {{ custom_trans('free_enrollment_description', 'front') }}</p>
                                        <div class="selected-badge position-absolute top-0 start-0 m-2">
                                            <i class="fas fa-check-circle text-success"></i>
                                        </div>
                                    </div>
                                @elseif($hasPaid)
                                    {{-- Credit / Debit Card via NBE (only when NBE_ENABLED=true) --}}
                                    @if (config('nbe.enabled'))
                                        <div class="payment-option-card selected p-4 border rounded-3 position-relative"
                                            onclick="selectPayment(this, 'visa')">
                                            <input type="radio" name="payment_method" value="visa" id="visa_payment"
                                                checked class="position-absolute top-0 end-0 m-3">
                                            <div class="payment-icon mb-3">
                                                <i class="fas fa-credit-card fa-3x text-success"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">{{ custom_trans('Credit / Debit Card', 'front') }}</h5>
                                            <p class="text-muted mb-0 small">
                                                {{ custom_trans('Pay securely with Visa or Mastercard', 'front') }}</p>
                                            <div class="selected-badge position-absolute top-0 start-0 m-2">
                                                <i class="fas fa-check-circle text-success"></i>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Card via Stripe Checkout (only when STRIPE_ENABLED=true) --}}
                                    @if (config('stripe.enabled'))
                                        <div class="payment-option-card {{ config('nbe.enabled') ? '' : 'selected' }} p-4 border rounded-3 position-relative"
                                            onclick="selectPayment(this, 'stripe')">
                                            <input type="radio" name="payment_method" value="stripe" id="stripe_payment"
                                                {{ config('nbe.enabled') ? '' : 'checked' }} class="position-absolute top-0 end-0 m-3">
                                            <div class="payment-icon mb-3">
                                                <i class="fab fa-stripe fa-3x text-primary"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">{{ custom_trans('Pay with Stripe', 'front') }}</h5>
                                            <p class="text-muted mb-0 small">
                                                {{ custom_trans('Visa, Mastercard, Apple Pay and Google Pay', 'front') }}</p>
                                            <div class="selected-badge position-absolute top-0 start-0 m-2 {{ config('nbe.enabled') ? 'd-none' : '' }}">
                                                <i class="fas fa-check-circle text-success"></i>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Bank Transfer (only when enabled in admin) --}}
                                    @if ($paymentSettings->bank_transfer_enabled)
                                        <div class="payment-option-card p-4 border rounded-3 position-relative"
                                            onclick="selectPayment(this, 'bank_transfer')">
                                            <input type="radio" name="payment_method" value="bank_transfer"
                                                id="bank_transfer_payment" class="position-absolute top-0 end-0 m-3">
                                            <div class="payment-icon mb-3">
                                                <i class="fas fa-university fa-3x text-warning"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">{{ custom_trans('Bank Transfer', 'front') }}</h5>
                                            <p class="text-muted mb-0 small">
                                                {{ custom_trans('Transfer directly to our bank account', 'front') }}
                                            </p>
                                            <div class="selected-badge position-absolute top-0 start-0 m-2 d-none">
                                                <i class="fas fa-check-circle text-success"></i>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>

                            {{-- Bank transfer details panel (shown when bank_transfer is selected) --}}
                            @if ($paymentSettings->bank_transfer_enabled && $hasPaid)
                                <div id="bankTransferDetails" class="mt-4 d-none">
                                    <div class="card border-warning">
                                        <div class="card-header bg-warning bg-opacity-10 border-warning">
                                            <h6 class="mb-0 fw-bold text-warning-emphasis">
                                                <i class="fas fa-university me-2"></i>
                                                {{ custom_trans('Bank Transfer Details', 'front') }}
                                            </h6>
                                        </div>
                                        <div class="card-body">
                                            <table class="table table-sm table-borderless mb-3">
                                                @if ($paymentSettings->bank_transfer_bank_name)
                                                    <tr>
                                                        <td class="text-muted fw-semibold" style="width:160px">{{ custom_trans('Bank', 'front') }}</td>
                                                        <td class="fw-bold">{{ $paymentSettings->bank_transfer_bank_name }}</td>
                                                    </tr>
                                                @endif
                                                @if ($paymentSettings->bank_transfer_account_name)
                                                    <tr>
                                                        <td class="text-muted fw-semibold">{{ custom_trans('Account Name', 'front') }}</td>
                                                        <td class="fw-bold">{{ $paymentSettings->bank_transfer_account_name }}</td>
                                                    </tr>
                                                @endif
                                                @if ($paymentSettings->bank_transfer_account_number)
                                                    <tr>
                                                        <td class="text-muted fw-semibold">{{ custom_trans('Account Number', 'front') }}</td>
                                                        <td class="fw-bold text-primary fs-5">{{ $paymentSettings->bank_transfer_account_number }}</td>
                                                    </tr>
                                                @endif
                                                @if ($paymentSettings->bank_transfer_iban)
                                                    <tr>
                                                        <td class="text-muted fw-semibold">IBAN</td>
                                                        <td class="fw-bold text-primary">{{ $paymentSettings->bank_transfer_iban }}</td>
                                                    </tr>
                                                @endif
                                            </table>

                                            @if ($paymentSettings->bank_transfer_instructions)
                                                <div class="alert alert-info py-2 small mb-3">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    {{ $paymentSettings->bank_transfer_instructions }}
                                                </div>
                                            @endif

                                            <div class="mb-2">
                                                <label for="transaction_reference" class="form-label fw-semibold">
                                                    {{ custom_trans('Transaction Reference Number', 'front') }}
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" class="form-control" id="transaction_reference"
                                                    name="transaction_reference"
                                                    placeholder="{{ custom_trans('Enter the reference/receipt number from your transfer', 'front') }}">
                                                <div class="form-text">
                                                    {{ custom_trans('Enter the transaction ID or receipt number from your bank transfer.', 'front') }}
                                                </div>
                                            </div>

                                            <div class="alert alert-warning py-2 small mb-0">
                                                <i class="fas fa-clock me-1"></i>
                                                {{ custom_trans('Your enrollment will be pending until our team verifies your transfer.', 'front') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div class="col-lg-4">
                        <div class="order-summary-sticky">
                            <div class="order-summary bg-white rounded-3 shadow-sm p-4 border border-light">
                                <div class="summary-header text-center mb-4 pb-3 border-bottom">
                                    <i class="fas fa-file-invoice-dollar fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold mb-0">{{ custom_trans('order_summary', 'front') }}</h4>
                                </div>

                                <!-- Course Items -->
                                <div class="course-items-list mb-4">
                                    @foreach ($cartItems as $item)
                                        <div class="course-item-summary mb-3 p-3 bg-light rounded-3">
                                            <div class="d-flex gap-3">
                                                <div class="course-thumb">
                                                    @if ($item->isBundle())
                                                        @if ($item->bundle->image ?? null)
                                                            <img src="{{ optimized_image_url($item->bundle->image, 60, 60) }}"
                                                                alt="{{ $item->bundle->name }}" class="rounded"
                                                                style="width: 60px; height: 60px; object-fit: cover;" width="60" height="60">
                                                        @else
                                                            <img src="{{ $item->bundle->image_url }}"
                                                                alt="{{ $item->bundle->name }}" class="rounded"
                                                                style="width: 60px; height: 60px; object-fit: cover;" width="60" height="60">
                                                        @endif
                                                    @else
                                                        @if ($item->course->image ?? null)
                                                            <img src="{{ optimized_image_url($item->course->image, 60, 60) }}"
                                                                alt="{{ $item->course->localized_name }}" class="rounded"
                                                                style="width: 60px; height: 60px; object-fit: cover;" width="60" height="60">
                                                        @else
                                                            <img src="{{ $item->course->image_url }}"
                                                                alt="{{ $item->course->localized_name }}" class="rounded"
                                                                style="width: 60px; height: 60px; object-fit: cover;" width="60" height="60">
                                                        @endif
                                                    @endif
                                                </div>
                                                <div class="flex-grow-1">
                                                    @if ($item->isBundle())
                                                        <h6 class="fw-bold mb-1 small">
                                                            <i
                                                                class="fa fa-box me-1"></i>{{ Str::limit($item->bundle->name, 35) }}
                                                        </h6>
                                                        <small class="text-muted d-block mb-2">
                                                            <i class="fas fa-book me-1"></i>
                                                            {{ $item->bundle->courses->count() }}
                                                            {{ custom_trans('courses', 'front') }}
                                                        </small>
                                                    @else
                                                        <h6 class="fw-bold mb-1 small">
                                                            {{ Str::limit($item->course->localized_name, 40) }}</h6>
                                                        @include('partials.cart.plan-label', ['item' => $item])
                                                        <small class="text-muted d-block mb-2">
                                                            <i class="fas fa-user me-1"></i>
                                                            {{ $item->course->instructorNamesLabel() ?: custom_trans('Unknown Instructor', 'front') }}
                                                        </small>
                                                    @endif
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        @php
                                                            $price = $item->getPrice();
                                                        @endphp
                                                        @if ($price > 0)
                                                            <span class="fw-bold text-primary">SAR
                                                                {{ number_format($price, 2) }}</span>
                                                        @else
                                                            <span
                                                                class="badge bg-success">{{ custom_trans('free', 'front') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Coupon Section -->
                                <div class="coupon-section mb-4 p-3 bg-light rounded-3">
                                    @if ($coupon)
                                        <div class="alert alert-success mb-2" id="coupon-applied-alert">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <i class="fa fa-check-circle me-2"></i>
                                                    <strong>{{ $coupon->code }}</strong>
                                                    {{ custom_trans('applied', 'front') }}
                                                </div>
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger remove-coupon-btn">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    @else
                                        <div class="coupon-input-group">
                                            <label class="form-label small fw-bold mb-2">
                                                <i
                                                    class="fa fa-ticket-alt me-1"></i>{{ custom_trans('Have a coupon code?', 'front') }}
                                            </label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="coupon_code" aria-label="{{ custom_trans('Enter coupon code', 'front') }}"
                                                    placeholder="{{ custom_trans('Enter coupon code', 'front') }}"
                                                    style="text-transform: uppercase;">
                                                <button type="button" class="btn btn-primary apply-coupon-btn">
                                                    {{ custom_trans('Apply', 'front') }}
                                                </button>
                                            </div>
                                            <div id="coupon-message" class="mt-2 small"></div>
                                        </div>
                                    @endif
                                </div>

                                <hr class="my-3">

                                <!-- Totals -->
                                <div class="totals-section">
                                    <div class="d-flex justify-content-between mb-3">
                                        <span class="text-muted">{{ custom_trans('subtotal', 'front') }}</span>
                                        <span class="fw-bold subtotal-amount">SAR {{ number_format($subtotal, 2) }}</span>
                                    </div>

                                    @if ($discount > 0)
                                        <div
                                            class="d-flex justify-content-between mb-3 p-2 bg-success bg-opacity-10 rounded">
                                            <span class="text-success">
                                                <i class="fas fa-tag me-1"></i>{{ custom_trans('Discount', 'front') }}
                                                @if ($coupon)
                                                    ({{ $coupon->code }})
                                                @endif
                                            </span>
                                            <span class="fw-semibold text-success discount-amount">-SAR
                                                {{ number_format($discount, 2) }}</span>
                                        </div>
                                    @endif

                                    <div class="d-flex justify-content-between mb-3 p-2 bg-light rounded">
                                        <span class="text-muted">
                                            <i class="fas fa-tag me-1"></i>{{ custom_trans('tax', 'front') }}
                                        </span>
                                        <span class="fw-semibold">SAR 0.00</span>
                                    </div>

                                    <div class="d-flex justify-content-between mb-4 p-3 bg-primary bg-opacity-10 rounded">
                                        <span class="fw-bold fs-5">{{ custom_trans('total', 'front') }}</span>
                                        <span class="fw-bold fs-4 text-primary total-amount">SAR
                                            {{ number_format($total, 2) }}</span>
                                    </div>
                                </div>

                                <!-- Checkout Button -->
                                <button type="submit"
                                    class="btn btn-success btn-lg w-100 mb-3 shadow-sm complete-purchase-btn">
                                    <i class="fas fa-lock me-2"></i>
                                    {{ custom_trans('complete_purchase', 'front') }}
                                </button>

                                @if ($whatsappOtp)
                                    <a href="#waOtp" id="waPayHint" class="d-block text-center small mb-3">
                                        {{ custom_trans('Confirm your WhatsApp number with a code before you pay.', 'front') }}
                                    </a>
                                @endif

                                <div class="text-center mb-3">
                                    <small class="text-muted">
                                        <i class="fas fa-shield-alt me-1 text-success"></i>
                                        {{ custom_trans('secure_checkout', 'front') }}
                                    </small>
                                </div>

                                <!-- Money Back Guarantee -->
                                <div class="guarantee-badge text-center p-3 bg-warning bg-opacity-10 rounded-3">
                                    <i class="fas fa-medal text-warning fa-2x mb-2"></i>
                                    <div class="fw-bold small">{{ custom_trans('30_day_money_back', 'front') }}</div>
                                    <small
                                        class="text-muted">{{ custom_trans('satisfaction_guaranteed', 'front') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        /* Checkout Hero Section */
        .checkout-hero-section {
            background: linear-gradient(135deg, #1c6a8a 0%, #0f4257 100%);
            min-height: 350px;
        }

        .checkout-hero-bg {
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            opacity: 0.3;
        }

        /* Progress Steps */
        .checkout-steps {
            position: relative;
        }

        .checkout-steps::before {
            content: '';
            position: absolute;
            top: 30px;
            left: 25%;
            right: 25%;
            height: 3px;
            background: rgba(255, 255, 255, 0.3);
            z-index: 0;
        }

        .step-item {
            position: relative;
            z-index: 1;
        }

        .step-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 10px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            transition: all 0.3s ease;
        }

        .step-item.completed .step-icon {
            background: #28a745;
            box-shadow: 0 0 20px rgba(40, 167, 69, 0.5);
        }

        .step-item.active .step-icon {
            background: white;
            color: #1c6a8a;
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .step-label {
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Checkout Sections */
        .checkout-section {
            animation: fadeInUp 0.6s ease;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .section-icon {
            animation: iconFloat 3s ease-in-out infinite;
        }

        @keyframes iconFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        /* Payment Options */
        .payment-options-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .payment-option-card {
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-option-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
        }

        .payment-option-card.selected {
            border-color: #28a745 !important;
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.05) 0%, rgba(40, 167, 69, 0.1) 100%);
        }

        .payment-option-card.selected .selected-badge {
            display: block !important;
        }

        .payment-option-card input[type="radio"] {
            cursor: pointer;
        }

        /* Order Summary */
        .order-summary-sticky {
            position: sticky;
            top: 100px;
        }

        .course-item-summary {
            transition: all 0.3s ease;
        }

        .course-item-summary:hover {
            transform: translateX(5px);
            background: #e9ecef !important;
        }

        .complete-purchase-btn {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .complete-purchase-btn:before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .complete-purchase-btn:hover:before {
            width: 300px;
            height: 300px;
        }

        .complete-purchase-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3) !important;
        }

        .guarantee-badge {
            animation: badgeShine 3s ease-in-out infinite;
        }

        @keyframes badgeShine {

            0%,
            100% {
                box-shadow: 0 0 0 rgba(255, 193, 7, 0);
            }

            50% {
                box-shadow: 0 0 20px rgba(255, 193, 7, 0.3);
            }
        }

        /* Form Inputs */
        .form-control:focus {
            border-color: #1c6a8a;
            box-shadow: 0 0 0 0.2rem rgba(23, 80, 107, 0.25);
        }

        /* Responsive */
        @media (max-width: 991px) {
            .order-summary-sticky {
                position: relative;
                top: 0;
            }
        }

        /* Background */
        .checkout-content {
            background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);
        }

        /* Coupon placeholder – don't uppercase the hint text */
        #coupon_code::placeholder {
            text-transform: none;
        }

        /* ── RTL Overrides ───────────────────────────────────────────────── */
        [dir="rtl"] .course-item-summary:hover {
            transform: translateX(-5px);
        }

        /* Coupon label icon: flip spacing so it sits correctly before the text */
        [dir="rtl"] .coupon-input-group .fa-ticket-alt {
            margin-right: 0;
            margin-left: 0.25rem;
        }

        /* Payment option card – align text to the right in RTL */
        [dir="rtl"] .payment-option-card {
            text-align: right;
        }

        /* Bank-transfer details table – label column stays on the start side */
        [dir="rtl"] #bankTransferDetails .table td {
            text-align: right;
        }

        /* Order summary totals row – keep label/value pair readable */
        [dir="rtl"] .totals-section .d-flex {
            flex-direction: row-reverse;
        }

        /* Section icons in hero area should float without LTR bias */
        [dir="rtl"] .section-icon {
            margin-right: 0;
        }

        /* Complete-purchase ripple effect originates from the correct side */
        [dir="rtl"] .complete-purchase-btn:before {
            left: auto;
            right: 50%;
            transform: translate(50%, -50%);
        }
    </style>
@endpush

@push('scripts')
    <script type="module">
        document.addEventListener('DOMContentLoaded', async () => {
            const countrySelect = document.getElementById('country_code');
            const countryHidden = document.getElementById('country');
            const stateSelect = document.getElementById('state');
            const citySelect = document.getElementById('city');

            if (!countrySelect || !stateSelect || !citySelect) {
                return;
            }

            const labels = {
                selectState: @json(custom_trans('Select State', 'front')),
                selectCity: @json(custom_trans('Select City', 'front')),
            };

            const oldState = @json(old('state', ''));
            const oldCity = @json(old('city', ''));
            const savedCountry = @json(old('country', $user->country ?? ''));

            let StateApi;
            let CityApi;

            try {
                const csc = await import('https://cdn.jsdelivr.net/npm/country-state-city@3.1.0/+esm');
                StateApi = csc.State;
                CityApi = csc.City;
            } catch (error) {
                console.error('Failed to load location data:', error);
                return;
            }

            function resetSelect(select, placeholder) {
                select.innerHTML = '';
                const option = document.createElement('option');
                option.value = '';
                option.textContent = placeholder;
                select.appendChild(option);
            }

            function populateCities(cities) {
                resetSelect(citySelect, labels.selectCity);

                cities.forEach((city) => {
                    const option = document.createElement('option');
                    option.value = city.name;
                    option.textContent = city.name;
                    if (city.name === oldCity) {
                        option.selected = true;
                    }
                    citySelect.appendChild(option);
                });

                citySelect.disabled = cities.length === 0;
            }

            function loadCities(countryCode, stateCode) {
                const cities = stateCode
                    ? CityApi.getCitiesOfState(countryCode, stateCode)
                    : CityApi.getCitiesOfCountry(countryCode);

                populateCities(cities);
            }

            function loadStates(countryCode) {
                resetSelect(stateSelect, labels.selectState);
                resetSelect(citySelect, labels.selectCity);
                stateSelect.disabled = true;
                citySelect.disabled = true;

                if (!countryCode) {
                    return;
                }

                const states = StateApi.getStatesOfCountry(countryCode);

                if (states.length === 0) {
                    loadCities(countryCode, null);
                    return;
                }

                states.forEach((state) => {
                    const option = document.createElement('option');
                    option.value = state.name;
                    option.textContent = state.name;
                    option.dataset.isoCode = state.isoCode;
                    if (state.name === oldState) {
                        option.selected = true;
                    }
                    stateSelect.appendChild(option);
                });

                stateSelect.disabled = false;

                const selectedState = states.find((state) => state.name === oldState)
                    || states.find((state) => state.name === stateSelect.value);

                if (selectedState) {
                    loadCities(countryCode, selectedState.isoCode);
                } else if (stateSelect.selectedOptions[0]?.dataset?.isoCode) {
                    loadCities(countryCode, stateSelect.selectedOptions[0].dataset.isoCode);
                }
            }

            function syncCountryHidden() {
                const selected = countrySelect.selectedOptions[0];
                countryHidden.value = selected && selected.value ? selected.textContent.trim() : '';
            }

            function resolveCountrySelection() {
                if (!savedCountry) {
                    return;
                }

                for (const option of countrySelect.options) {
                    if (option.value === savedCountry || option.textContent.trim() === savedCountry) {
                        countrySelect.value = option.value;
                        break;
                    }
                }
            }

            countrySelect.addEventListener('change', () => {
                syncCountryHidden();
                loadStates(countrySelect.value);
            });

            stateSelect.addEventListener('change', () => {
                const stateCode = stateSelect.selectedOptions[0]?.dataset?.isoCode;

                if (!countrySelect.value || !stateCode) {
                    resetSelect(citySelect, labels.selectCity);
                    citySelect.disabled = true;
                    return;
                }

                loadCities(countrySelect.value, stateCode);
            });

            resolveCountrySelection();
            syncCountryHidden();
            if (countrySelect.value) {
                loadStates(countrySelect.value);
            }
        });
    </script>
    <script>
        function selectPayment(card, method) {
            // Remove selected class from all cards
            document.querySelectorAll('.payment-option-card').forEach(c => {
                c.classList.remove('selected');
                const badge = c.querySelector('.selected-badge');
                if (badge) badge.classList.add('d-none');
            });

            // Select this card
            card.classList.add('selected');
            const badge = card.querySelector('.selected-badge');
            if (badge) badge.classList.remove('d-none');

            // Check radio
            const radio = card.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;

            // Show / hide bank transfer details
            const bankDetails = document.getElementById('bankTransferDetails');
            const txRef = document.getElementById('transaction_reference');
            if (bankDetails) {
                if (method === 'bank_transfer') {
                    bankDetails.classList.remove('d-none');
                    if (txRef) txRef.required = true;
                } else {
                    bankDetails.classList.add('d-none');
                    if (txRef) { txRef.required = false; txRef.value = ''; }
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Payment option selection (fallback click handler)
            document.querySelectorAll('.payment-option-card').forEach(card => {
                card.addEventListener('click', function() {
                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) selectPayment(this, radio.value);
                });
            });

            // Form validation with loading state
            const checkoutForm = document.getElementById('checkoutForm');
            const submitBtn = checkoutForm.querySelector('button[type="submit"]');

            checkoutForm.addEventListener('submit', function(e) {
                const paymentMethod = document.querySelector('input[name="payment_method"]:checked');

                if (!paymentMethod) {
                    e.preventDefault();
                    toastr.error('{{ custom_trans('please_select_payment_method', 'front') }}');
                    return;
                }

                // Validate bank transfer reference
                if (paymentMethod.value === 'bank_transfer') {
                    const txRef = document.getElementById('transaction_reference');
                    if (!txRef || !txRef.value.trim()) {
                        e.preventDefault();
                        txRef.classList.add('is-invalid');
                        txRef.focus();
                        return;
                    }
                }

                // Show loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML =
                    '<i class="fas fa-spinner fa-spin me-2"></i>{{ custom_trans('processing', 'front') }}';
            });

            // Form field animations
            const formInputs = document.querySelectorAll('.form-control');
            formInputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });

                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
            });

            // Coupon functionality
            const applyCouponBtn = document.querySelector('.apply-coupon-btn');
            const removeCouponBtn = document.querySelector('.remove-coupon-btn');
            const couponCodeInput = document.getElementById('coupon_code');
            const couponMessage = document.getElementById('coupon-message');

            if (applyCouponBtn) {
                applyCouponBtn.addEventListener('click', async function() {
                    const code = couponCodeInput.value.trim().toUpperCase();

                    if (!code) {
                        couponMessage.innerHTML =
                            '<span class="text-danger">{{ custom_trans('please_enter_coupon_code', 'front') }}</span>';
                        return;
                    }

                    applyCouponBtn.disabled = true;
                    applyCouponBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                    try {
                        const response = await fetch('{{ route('checkout.apply-coupon') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({
                                coupon_code: code
                            }),
                        });

                        const data = await response.json();

                        if (data.success) {
                            couponMessage.innerHTML = '<span class="text-success">' + data.message +
                                '</span>';
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        } else {
                            couponMessage.innerHTML = '<span class="text-danger">' + data.message +
                                '</span>';
                            applyCouponBtn.disabled = false;
                            applyCouponBtn.innerHTML = '{{ custom_trans('Apply', 'front') }}';
                        }
                    } catch (error) {
                        console.error('Coupon error:', error);
                        couponMessage.innerHTML =
                            '<span class="text-danger">{{ custom_trans('an_error_occurred', 'front') }}</span>';
                        applyCouponBtn.disabled = false;
                        applyCouponBtn.innerHTML = '{{ custom_trans('Apply', 'front') }}';
                    }
                });

                // Allow Enter key to apply coupon
                if (couponCodeInput) {
                    couponCodeInput.addEventListener('keypress', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            applyCouponBtn.click();
                        }
                    });
                }
            }

            if (removeCouponBtn) {
                removeCouponBtn.addEventListener('click', async function() {
                    try {
                        const response = await fetch('{{ route('checkout.remove-coupon') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                        });

                        const data = await response.json();

                        if (data.success) {
                            window.location.reload();
                        }
                    } catch (error) {
                        console.error('Remove coupon error:', error);
                        toastr.error('{{ custom_trans('an_error_occurred', 'front') }}');
                    }
                });
            }
        });
    </script>
@endpush
