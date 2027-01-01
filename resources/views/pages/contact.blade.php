@extends('layouts.app')

@section('title', custom_trans('contact_us', 'front') . ' - ' . (\App\Models\MainContentSettings::getActive()?->site_name ?? 'Site Name'))

@section('content')
    @php
        $contactSettings = \App\Models\ContactSettings::getActive();
    @endphp

    <!-- Contact Banner -->
    <section class="contact-banner position-relative d-flex align-items-center justify-content-center">
        <img src="{{ asset('images/breadcrumb-bg.png') }}" alt="Banner"
            class="contact-banner-bg position-absolute w-100 h-100 top-0 start-0" width="1920" height="400">
        <div class="contact-banner-overlay position-absolute w-100 h-100 top-0 start-0"></div>
        <div class="container position-relative z-3 text-center">
            <h1 class="display-4 fw-bold text-white mb-3">{{ custom_trans('contact_us', 'front') }}</h1>
            <div class="d-flex justify-content-center mb-2">
                <span class="contact-label px-4 py-2 rounded-pill bg-white text-dark fw-semibold shadow">
                    <a href="{{ route('home') }}" class="text-dark text-decoration-none hover-primary">{{ custom_trans('home', 'front') }}</a> &nbsp;|&nbsp;
                    {{ custom_trans('contact_us', 'front') }}
                </span>
            </div>
        </div>
    </section>

    <!-- Contact Info Section -->
    <section class="contact-info-section py-5 bg-white">
        <div class="container">
            <div class="text-center mb-4">
                <span class="text-orange small fw-bold"><i class="fa fa-paper-plane me-1"></i>{{ custom_trans('Keep in Touch', 'front') }}</span>
                <h2 class="fw-bold mt-2 mb-4">{{ custom_trans('Get In Touch', 'front') }}</h2>
            </div>
            <div class="row justify-content-center g-4">
                <div class="col-md-4">
                    <div class="contact-box text-center p-4 rounded-4 shadow-sm bg-light-blue h-100">
                        <div class="contact-icon-box mb-3 mx-auto bg-white text-orange"><i class="fa fa-phone fa-2x"></i>
                        </div>
                        <div class="fw-bold mb-1">{{ $contactSettings->phone ?? '9123456789' }}</div>
                        <div class="text-muted small">{{ custom_trans('Phone Support', 'front') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="contact-box text-center p-4 rounded-4 shadow-sm bg-light-peach h-100">
                        <div class="contact-icon-box mb-3 mx-auto bg-white text-orange"><i class="fa fa-envelope fa-2x"></i>
                        </div>
                        <div class="fw-bold mb-1">{{ $contactSettings->email ?? 'info@example.com' }}</div>
                        <div class="text-muted small">{{ custom_trans('Email Address', 'front') }}</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="contact-box text-center p-4 rounded-4 shadow-sm bg-light-blue h-100">
                        <div class="contact-icon-box mb-3 mx-auto bg-white text-orange"><i
                                class="fa fa-map-marker-alt fa-2x"></i></div>
                        <div class="fw-bold mb-1">
                            {{ $contactSettings->address ?? 'القاهرة، مصر / Cairo, Egypt' }}</div>
                        <div class="text-muted small">{{ custom_trans('Office Address', 'front') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="contact-map-section">
        <div class="container-fluid px-0">
            @if ($contactSettings && $contactSettings->map_embed_url)
                <iframe src="{{ $contactSettings->map_embed_url }}" allowfullscreen="" loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
            @else
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d110532.949279796!2d31.2000924!3d30.0444196!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14583fa60b21beeb%3A0x79dfb296e8643dd2!2sCairo%2C%20Egypt!5e0!3m2!1sen!2s!4v1611816611234!5m2!1sen!2s"
                    allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ custom_trans('Office Location', 'front') }}"></iframe>
            @endif
        </div>
    </section>

    <!-- Inquiry Form Section -->
    <section class="contact-form-section py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <h2 class="fw-bold text-center mb-4">{{ custom_trans('Student Inquiry Form', 'front') }}</h2>
                    <form id="contactForm" class="contact-form">
                        @csrf
                        {{-- Spam protection: render time + a honeypot field people never see --}}
                        <input type="hidden" name="form_token" value="{{ encrypt(now()->timestamp) }}">
                        <div style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); clip-path: inset(50%); white-space: nowrap;" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <div class="input-group">
                                    <input type="text" name="name" class="form-control rounded-3" aria-label="{{ custom_trans('name', 'front') }}" placeholder="{{ custom_trans('name', 'front') }}"
                                        required>
                                    <span class="input-group-text bg-white"><i class="fa fa-user"></i></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-group">
                                    <input type="email" name="email" class="form-control rounded-3" aria-label="{{ custom_trans('Email', 'front') }}" placeholder="{{ custom_trans('Email', 'front') }}"
                                        required>
                                    <span class="input-group-text bg-white"><i class="fa fa-envelope"></i></span>
                                </div>
                            </div>
                            @include('partials.intl-phone-input', [
                                'wrapperClass' => 'col-md-4',
                                'inputClass' => 'rounded-3',
                                'placeholder' => custom_trans('Phone', 'front'),
                                'required' => false,
                            ])
                            {{-- Subject and message in the same grid row as the fields above, so all edges line up --}}
                            <div class="col-12">
                                <div class="input-group">
                                    <input type="text" name="subject" class="form-control rounded-3" aria-label="{{ custom_trans('Subject', 'front') }}" placeholder="{{ custom_trans('Subject', 'front') }}"
                                        required>
                                    <span class="input-group-text bg-white"><i class="fa fa-tag"></i></span>
                                </div>
                            </div>
                            <div class="col-12 mb-2">
                                <textarea name="message" class="form-control rounded-3" rows="5" aria-label="{{ custom_trans('Your Message', 'front') }}" placeholder="{{ custom_trans('Your Message', 'front') }}" required></textarea>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-orange px-5 py-2 rounded-3 fw-bold" id="submitBtn">
                                <span class="btn-text">{{ custom_trans('Make An Request', 'front') }} <i class="fa {{ (\App\Helpers\TranslationHelper::getCurrentLanguage()->direction ?? 'ltr') === 'rtl' ? 'fa-arrow-left' : 'fa-arrow-right' }} ms-2"></i></span>
                                <span class="btn-loading d-none-initially">
                                    <i class="fas fa-spinner fa-spin me-2"></i>{{ custom_trans('Sending...', 'front') }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection

@if (\App\Helpers\TranslationHelper::getCurrentLanguage()->direction == 'rtl')
    @push('rtl-styles')
        <link rel="stylesheet" href="{{ versioned_asset('css/rtl/pages/contact.css') }}">
    @endpush
@else
    @push('styles')
        <link rel="stylesheet" href="{{ versioned_asset('css/pages/contact.css') }}">
    @endpush
@endif

@push('scripts')
    <script>
        $(document).ready(function() {
            // Contact form submission
            $('#contactForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const submitBtn = $('#submitBtn');
                const btnText = submitBtn.find('.btn-text');
                const btnLoading = submitBtn.find('.btn-loading');

                // Show loading state
                submitBtn.prop('disabled', true);
                btnText.hide();
                btnLoading.show();

                $.ajax({
                    url: '{{ route('contact.store') }}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        const successMessageDefault = @json(custom_trans('Your message has been sent successfully!', 'front'));
                        if (response.success) {
                            toastr.success(response.message || successMessageDefault);
                            $('#contactForm')[0].reset();
                        } else {
                            const errorMessageDefault = @json(custom_trans('An error occurred while sending your message.', 'front'));
                            toastr.error(response.message || errorMessageDefault);
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = @json(custom_trans('An error occurred while sending your message.', 'front'));
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                            const errors = Object.values(xhr.responseJSON.errors).flat();
                            errorMessage = errors.join('\n');
                        }
                        toastr.error(errorMessage);
                    },
                    complete: function() {
                        // Hide loading state
                        submitBtn.prop('disabled', false);
                        btnText.show();
                        btnLoading.hide();
                    }
                });
            });
        });
    </script>
@endpush
