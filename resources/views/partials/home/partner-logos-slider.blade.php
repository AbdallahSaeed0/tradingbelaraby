<!-- Partner Logos -->
@php
    $partnerLogos = \App\Models\PartnerLogo::active()->ordered()->get();
    // The slider shows up to 6 at once; fewer logos stand still, centred
    $partnerLogosSlide = $partnerLogos->count() > 6;
@endphp

@if ($partnerLogos->count() > 0)
    @push('bundle-css')
        css/components/partner-logos.css
    @endpush
    <section class="partner-logos-section py-5 bg-light">
        <div class="container">
            <!-- Section Header -->
            <div class="text-center mb-5">
                <span class="text-primary fw-bold mb-2 d-block fs-11">
                    <i class="fas fa-handshake"></i> {{ custom_trans('Our Partners', 'front') }}
                </span>
                <h2 class="partner-logos-title fw-bold mb-0 fs-25">
                    {{ custom_trans('We partner with industry leaders to provide you with the best learning experience', 'front') }}</h2>
            </div>

            <div class="{{ $partnerLogosSlide ? 'swiper partnerLogosSwiper' : '' }}">
                <div class="{{ $partnerLogosSlide ? 'swiper-wrapper align-items-center' : 'partner-logos-row' }}">
                    @foreach ($partnerLogos as $logo)
                        <div class="partner-logo-card {{ $partnerLogosSlide ? 'swiper-slide' : '' }}">
                            @if ($logo->link)
                                <a href="{{ $logo->link }}" target="_blank" rel="noopener" class="partner-logo-link">
                                    <img src="{{ optimized_image_or($logo->logo, $logo->logo_url, 400) }}" alt="{{ $logo->name }}" loading="lazy" decoding="async"
                                        class="partner-logo-img">
                                </a>
                            @else
                                <div class="partner-logo-link">
                                    <img src="{{ optimized_image_or($logo->logo, $logo->logo_url, 400) }}" alt="{{ $logo->name }}" loading="lazy" decoding="async"
                                        class="partner-logo-img">
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @if ($partnerLogosSlide)
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                new Swiper('.partnerLogosSwiper', {
                    slidesPerView: 2,
                    spaceBetween: 30,
                    loop: true,
                    autoplay: {
                        delay: 3000,
                        disableOnInteraction: false,
                    },
                    breakpoints: {
                        640: {
                            slidesPerView: 3,
                        },
                        768: {
                            slidesPerView: 4,
                        },
                        1024: {
                            slidesPerView: 5,
                        },
                        1200: {
                            slidesPerView: 6,
                        }
                    }
                });
            });
        </script>
    @endif
@endif
