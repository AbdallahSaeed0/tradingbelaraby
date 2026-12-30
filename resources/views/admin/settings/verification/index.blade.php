@extends('admin.layout')

@section('title', custom_trans('Verification Settings', 'admin'))

@section('content')
    <div class="container-fluid admin-settings-subpage py-3 py-lg-4"
        data-settings-back-url="{{ route('admin.settings.index') }}"
        data-settings-back-label="{{ custom_trans('Settings', 'admin') }}">
        @include('admin.settings.partials.subpage-header', [
            'title' => custom_trans('User Verification Settings', 'admin'),
            'subtitle' => custom_trans('WhatsApp code before payment, and the WhatsApp API it uses.', 'admin'),
            'activeBreadcrumb' => custom_trans('Verification Settings', 'admin'),
        ])

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @include('admin.settings.partials.section-nav', [
            'sections' => [
                ['id' => 'settings-section-method', 'label' => 'Checkout', 'icon' => 'fa-shield-alt'],
                ['id' => 'settings-section-whatsapp', 'label' => 'WhatsApp', 'icon' => 'fa-whatsapp'],
            ],
        ])

        <form id="verificationSettingsForm" action="{{ route('admin.settings.verification.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row">

                {{-- WhatsApp code at checkout --}}
                <div class="col-12 col-lg-5 mb-4">
                    <div class="card h-100" id="settings-section-method" data-settings-section="Checkout">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-shield-alt me-2 text-primary"></i>
                                {{ custom_trans('WhatsApp code at checkout', 'admin') }}
                            </h5>
                        </div>
                        <div class="card-body">
                            <input type="hidden" name="checkout_whatsapp_otp" value="0">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="checkout_whatsapp_otp"
                                    name="checkout_whatsapp_otp" value="1" @checked($settings->checkout_whatsapp_otp)>
                                <label class="form-check-label fw-bold" for="checkout_whatsapp_otp">
                                    {{ custom_trans('Students confirm their WhatsApp number before paying', 'admin') }}
                                </label>
                            </div>
                            <p class="text-muted small mb-2">
                                The pay button stays locked until the code is entered. A number already confirmed on the same account is not asked again.
                            </p>
                            <p class="text-muted small mb-2">
                                Limits: 5 tries per code, 3 codes per hour for a number, 10 codes per day for an IP address.
                            </p>
                            <p class="text-muted small mb-0">
                                Sign-up never sends a WhatsApp code. New accounts are verified by the email link.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- WhatsApp API Config --}}
                <div class="col-12 col-lg-7 mb-4">
                    <div class="card h-100" id="settings-section-whatsapp" data-settings-section="WhatsApp">
                        <div class="card-header d-flex align-items-center gap-2">
                            <i class="fab fa-whatsapp fa-lg text-success"></i>
                            <h5 class="card-title mb-0">{{ custom_trans('WhatsApp API Configuration', 'admin') }}</h5>
                            <span class="badge bg-success ms-auto">Meta Cloud API</span>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">
                                Required for the code at checkout.
                                Values here override the <code>.env</code> file.
                                Leave blank to keep using what's in <code>.env</code>.
                            </p>

                            <div class="mb-3">
                                <label class="form-label" for="whatsapp_token">
                                    {{ custom_trans('Access Token', 'admin') }}
                                    <span class="text-muted small">(META_WHATSAPP_TOKEN)</span>
                                </label>
                                <input type="text" class="form-control font-monospace" id="whatsapp_token"
                                    name="whatsapp_token"
                                    value="{{ old('whatsapp_token') }}"
                                    placeholder="{{ $settings->whatsapp_token ? '••••••••••••  (currently set — leave blank to keep)' : 'Paste your permanent system-user access token' }}"
                                    autocomplete="off">
                                @if ($settings->whatsapp_token)
                                    <div class="form-text text-success"><i class="fas fa-check-circle"></i> Token is set. Leave blank to keep the current value.</div>
                                @else
                                    <div class="form-text">Get this from Meta Business Manager → System Users → Generate Token.</div>
                                @endif
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="whatsapp_phone_number_id">
                                    {{ custom_trans('Phone Number ID', 'admin') }}
                                    <span class="text-muted small">(META_WHATSAPP_PHONE_NUMBER_ID)</span>
                                </label>
                                <input type="text" class="form-control font-monospace" id="whatsapp_phone_number_id"
                                    name="whatsapp_phone_number_id"
                                    value="{{ old('whatsapp_phone_number_id', $settings->whatsapp_phone_number_id) }}"
                                    placeholder="e.g. 123456789012345">
                                <div class="form-text">Found in Meta Developer Console → WhatsApp → API Setup → From (phone number).</div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="whatsapp_otp_template">
                                        {{ custom_trans('OTP Template Name', 'admin') }}
                                    </label>
                                    <input type="text" class="form-control" id="whatsapp_otp_template"
                                        name="whatsapp_otp_template"
                                        value="{{ old('whatsapp_otp_template', $settings->whatsapp_otp_template) }}"
                                        placeholder="tba_verify_code">
                                    <div class="form-text">The approved Authentication template name in WhatsApp Manager.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="whatsapp_api_version">
                                        {{ custom_trans('API Version', 'admin') }}
                                    </label>
                                    <input type="text" class="form-control" id="whatsapp_api_version"
                                        name="whatsapp_api_version"
                                        value="{{ old('whatsapp_api_version', $settings->whatsapp_api_version) }}"
                                        placeholder="v26.0">
                                </div>
                            </div>

                            <div class="verification-setup-guide">
                                <strong class="verification-setup-guide__title">Quick setup guide</strong>
                                <ol class="verification-setup-guide__steps mb-0">
                                    <li>Go to <a href="https://developers.facebook.com" target="_blank" rel="noopener">developers.facebook.com</a> → your app → WhatsApp → API Setup</li>
                                    <li>Copy the <strong>Phone Number ID</strong></li>
                                    <li>In <a href="https://business.facebook.com" target="_blank" rel="noopener">business.facebook.com</a> → System Users → Generate Token (with <code>whatsapp_business_messaging</code> scope)</li>
                                    <li>In WhatsApp Manager → Message Templates → Create Authentication template → submit for approval</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <div class="d-flex gap-2 mb-4 admin-settings-inline-actions">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="fas fa-save me-2"></i>{{ custom_trans('Save Settings', 'admin') }}
                </button>
                <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-secondary">
                    {{ custom_trans('Cancel', 'admin') }}
                </a>
            </div>
        </form>
    </div>
@endsection
