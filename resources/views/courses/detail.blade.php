@extends('layouts.app')

@section('title', ($course->localized_name ?? custom_trans('Course', 'front')) . ' - ' .
    (\App\Models\MainContentSettings::getActive()?->site_name ?? custom_trans('Site Name', 'front')))

    @push('styles')
        <link rel="stylesheet" href="{{ versioned_asset('css/pages/course-detail.css') }}">
        <link rel="stylesheet" href="{{ versioned_asset('css/rtl/components/home-courses-slider.css') }}">
    @endpush

    @push('rtl-styles')
        <link rel="stylesheet" href="{{ versioned_asset('css/rtl/pages/course-detail.css') }}">
        <link rel="stylesheet" href="{{ versioned_asset('css/rtl/components/home-courses-slider.css') }}">
    @endpush

@section('content')
    <!-- Banner Section -->
    <section class="course-banner position-relative d-flex align-items-center justify-content-center">
        <img src="{{ asset('images/breadcrumb-bg.png') }}" alt="Banner"
            class="course-banner-bg position-absolute w-100 h-100 top-0 start-0" width="1920" height="400">
        <div class="course-banner-overlay position-absolute w-100 h-100 top-0 start-0"></div>
        <div class="container position-relative py-5 z-3 text-center">
            <h1 class="display-4 fw-bold text-white mb-3">{{ custom_trans('Course detail', 'front') }}</h1>
            <div class="d-flex justify-content-center mb-2">
                <span class="course-label px-4 py-2 rounded-pill bg-white text-dark fw-semibold shadow">
                    <a href="{{ route('home', 'front') }}"
                        class="text-dark text-decoration-none hover-primary">{{ custom_trans('home', 'front') }}</a>
                    &nbsp;|&nbsp;
                    {{ custom_trans('Course details', 'front') }}
                </span>
            </div>
        </div>
    </section>

    <!-- Course Detail Section -->
    <section class="course-detail-section py-5 bg-white">
        <div class="container">
            {{-- Messages from shared lecture / live session links ("sign up to watch", "enroll to join") --}}
            @foreach (['info' => 'info', 'success' => 'success', 'error' => 'danger'] as $flashKey => $flashType)
                @if (session($flashKey))
                    <div class="alert alert-{{ $flashType }} alert-dismissible fade show" role="alert">
                        {{ session($flashKey) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ custom_trans('Close', 'front') }}"></button>
                    </div>
                @endif
            @endforeach
            <div class="row justify-content-center">
                <!-- Left Side -->
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <h2 class="fw-bold mb-4">
                        {{ $course->localized_name }}</h2>
                    @if ($course->image)
                        <img src="{{ optimized_image_url($course->image, 800, 450) }}" class="img-fluid rounded-4 mb-4"
                            alt="{{ $course->localized_name }}" width="800" height="450" srcset="{{ optimized_image_url($course->image, 400, 225) }} 400w, {{ optimized_image_url($course->image, 800, 450) }} 800w" sizes="(max-width: 768px) 100vw, 800px" fetchpriority="high">
                    @else
                        <img src="{{ $course->image_url }}" class="img-fluid rounded-4 mb-4"
                            alt="{{ $course->localized_name }}" width="800" height="450">
                    @endif

                    <!-- Course Features Box - after image (mobile only: quick access without long scroll) -->
                    <div class="course-features-box course-features-box-after-image rounded-4 shadow-sm bg-white mb-4 d-lg-none">
                        <div class="course-features-header p-3 rounded-top-4 text-white fw-bold">
                            {{ custom_trans('Course Features', 'front') }}
                        </div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex align-items-center justify-content-between">
                                <span class="fs-5 text-orange fw-bold">
                                    @if ($course->is_free)
                                        {{ custom_trans('free', 'front') }}
                                    @elseif (!$course->offersLifetime())
                                        <bdi class="text-nowrap">{{ $course->formatted_price }}</bdi>
                                    @elseif ($course->price > 0)
                                        <bdi class="text-nowrap">{{ number_format($course->price, 2) }} SAR</bdi>
                                        @if ($course->original_price > $course->price)
                                            <span
                                                class="fs-6 text-decoration-line-through text-muted ms-2"><bdi>{{ number_format($course->original_price, 2) }} SAR</bdi></span>
                                        @endif
                                    @else
                                        {{ custom_trans('free', 'front') }}
                                    @endif
                                </span>
                            </li>
                            @if ($course->discountCountdownEndsAt() && !(auth()->check() && auth()->user()->hasCourseAccess($course->id)))
                                <li class="list-group-item">
                                    @include('partials.courses.discount-countdown', ['variant' => 'panel'])
                                </li>
                            @endif
                            <li class="list-group-item d-flex align-items-center"><i
                                    class="fa fa-home me-2 text-orange"></i> <span
                                    class="fw-bold">{{ custom_trans('instructor', 'front') }}:</span>
                                <span class="ms-auto text-end">{{ $course->instructorNamesLabel() ?: custom_trans('Not Found', 'front') }}</span>
                            </li>
                            <li class="list-group-item d-flex align-items-center"><i
                                    class="fa fa-book me-2 text-orange"></i> <span
                                    class="fw-bold">{{ custom_trans('lectures', 'front') }}:</span>
                                <span
                                    class="ms-auto">{{ $course->sections->sum(function ($section) {return $section->lectures->count();}) }}</span>
                            </li>
                            <li class="list-group-item d-flex align-items-center"><i
                                    class="fa fa-clock me-2 text-orange"></i> <span
                                    class="fw-bold">{{ custom_trans('duration', 'front') }}:</span>
                                <span class="ms-auto">{{ $course->duration ?? 'Not Found' }}</span>
                            </li>
                            {{-- Real student count (the enrolled_students column is not kept up to date); hidden while 0 --}}
                            @php $studentsCount = $course->enrollments()->accessible()->count(); @endphp
                            @if ($studentsCount > 0)
                                <li class="list-group-item d-flex align-items-center"><i
                                        class="fa fa-user me-2 text-orange"></i> <span
                                        class="fw-bold">{{ custom_trans('Students', 'front') }}:</span>
                                    <span class="ms-auto">{{ $studentsCount }}</span>
                                </li>
                            @endif
                            <li class="list-group-item d-flex align-items-center"><i
                                    class="fa fa-globe me-2 text-orange"></i> <span
                                    class="fw-bold">{{ custom_trans('language', 'front') }}:</span>
                                <span class="ms-auto">
                                    @if ($course->default_language)
                                        {{ \App\Helpers\MultilingualHelper::getLanguageName($course->default_language) }}
                                    @else
                                        {{ custom_trans('Not Found', 'front') }}
                                    @endif
                                </span>
                            </li>
                        </ul>
                        <div class="p-3">
                            @auth
                                @if (auth()->user()->hasCourseAccess($course->id))
                                    <a href="{{ route('courses.learn', $course->id) }}"
                                        class="btn btn-orange w-100 fw-bold mb-3">{{ custom_trans('go_to_course', 'front') }}</a>
                                    @if ($userEnrollment && $userEnrollment->isSubscription() && $course->offersSubscription())
                                        @include('courses.partials.pricing-options', ['course' => $course, 'context' => 'm-ext'])
                                        <button class="btn btn-outline-secondary w-100 fw-bold mb-3 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="paid">
                                            <i class="fas fa-plus-circle me-2"></i>{{ custom_trans('Extend access', 'front') }}
                                        </button>
                                    @endif
                                @elseif (auth()->user()->hasPendingEnrollment($course->id))
                                    <button class="btn btn-secondary w-100 fw-bold mb-3" disabled>
                                        <i class="fas fa-clock me-2"></i>{{ custom_trans('Pending Confirmation', 'front') }}
                                    </button>
                                    <p class="small text-muted text-center mb-3">
                                        {{ custom_trans('Your enrollment will be pending until our team verifies your transfer.', 'front') }}
                                    </p>
                                @else
                                    @include('courses.partials.pricing-options', ['course' => $course, 'context' => 'm'])
                                    @if ($course->requiresPayment())
                                        <button class="btn btn-orange w-100 fw-bold mb-3 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="paid">
                                            <i
                                                class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                        </button>
                                    @else
                                        <button class="btn btn-orange w-100 fw-bold mb-3 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="free">
                                            <i
                                                class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                        </button>
                                    @endif
                                @endif
                            @else
                                <a href="{{ route('register', ['enroll' => $course->id]) }}" data-quick-signup class="btn btn-orange w-100 fw-bold mb-3">
                                    <i class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                </a>
                            @endauth
                        </div>
                    </div>

                    <div class="what-learn-box p-4 rounded-4 border">
                        <h5 class="fw-bold mb-3">{{ custom_trans('What learn', 'front') }}</h5>
                        @php
                            $localizedLearningObjectives = \App\Helpers\TranslationHelper::getLocalizedArray(
                                $course->what_to_learn,
                                $course->what_to_learn_ar,
                            );
                        @endphp
                        @if (!empty($localizedLearningObjectives) && is_array($localizedLearningObjectives))
                            <div class="row g-3">
                                @foreach (array_chunk($localizedLearningObjectives, 2) as $chunk)
                                    <div class="col-md-6">
                                        @foreach ($chunk as $item)
                                            @if (!empty($item))
                                                <div class="d-flex align-items-start mb-2">
                                                    <span class="learn-check-icon me-2"><i class="fa fa-check"></i></span>
                                                    <span>{{ $item }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                <p class="mb-0">{{ custom_trans('Not Found', 'front') }}</p>
                            </div>
                        @endif
                    </div>
                    <!-- Meetings Requirements & Description -->
                    <div class="mt-5">
                        <h4 class="fw-bold mb-3">{{ custom_trans('Meetings Requirements', 'front') }}</h4>
                        @if (!empty($course->localized_requirements))
                            <div class="mb-3 text-muted fs-1rem">{{ $course->localized_requirements }}</div>
                        @else
                            <div class="mb-3 text-muted fs-1rem">
                                <i class="fas fa-info-circle me-2"></i>{{ custom_trans('Not Found', 'front') }}
                            </div>
                        @endif
                        <h4 class="fw-bold mb-3">{{ custom_trans('Description', 'front') }}</h4>
                        @if (!empty($course->localized_description))
                            <div class="mb-4" @if (\App\Helpers\TranslationHelper::getFrontendLanguage()->code === 'ar') dir="rtl" @endif>
                                {!! $course->localized_description !!}
                            </div>
                        @else
                            <div class="mb-4 text-muted">
                                <i class="fas fa-info-circle me-2"></i>{{ custom_trans('Not Found', 'front') }}
                            </div>
                        @endif
                        <!-- FAQ Section -->
                        <h4 class="fw-bold mb-4">{{ custom_trans('Frequently Asked Questions', 'front') }}</h4>
                        @php
                            $localizedFaq = \App\Helpers\TranslationHelper::getLocalizedArray(
                                $course->faq_course,
                                $course->faq_course_ar,
                            );
                        @endphp
                        @if (!empty($localizedFaq) && is_array($localizedFaq))
                            <section class="faq-section">
                                <div class="container px-0">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="accordion faq-accordion" id="accordionExample">
                                                @foreach ($localizedFaq as $index => $faq)
                                                    @if (!empty($faq['question']) && !empty($faq['answer']))
                                                        <div class="accordion-item mb-3">
                                                            <h2 class="accordion-header">
                                                                <button
                                                                    class="accordion-button {{ $index === 0 ? '' : 'collapsed' }} faq-accordion-header"
                                                                    type="button" data-bs-toggle="collapse"
                                                                    data-bs-target="#collapse{{ $index }}"
                                                                    {{ $index === 0 ? 'aria-expanded="true"' : '' }}
                                                                    aria-controls="collapse{{ $index }}"
                                                                    @if (\App\Helpers\TranslationHelper::getFrontendLanguage()->code === 'ar') dir="rtl" @endif>
                                                                    <span class="fw-bold">{{ $faq['question'] }}</span>
                                                                    <span class="ms-auto faq-chevron"><i
                                                                            class="fa-solid fa-chevron-down"></i></span>
                                                                </button>
                                                            </h2>
                                                            <div id="collapse{{ $index }}"
                                                                class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                                                data-bs-parent="#accordionExample">
                                                                <div class="accordion-body faq-accordion-body"
                                                                    @if (\App\Helpers\TranslationHelper::getFrontendLanguage()->code === 'ar') dir="rtl" @endif>
                                                                    {{ $faq['answer'] }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        @else
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-question-circle fa-2x mb-2"></i>
                                <p class="mb-0">{{ custom_trans('Not Found', 'front') }}</p>
                            </div>
                        @endif
                        <!-- About Instructor Section -->
                        <section class="about-instructor-section mt-5">
                            <h4 class="fw-bold mb-4">
                                @if ($course->instructors && $course->instructors->count() > 1)
                                    {{ custom_trans('About Instructors', 'front') }}
                                @else
                                    {{ custom_trans('About Instructor', 'front') }}
                                @endif
                            </h4>
                            @if ($course->instructors && $course->instructors->count() > 0)
                                @foreach ($course->instructors as $instructor)
                                    <div
                                        class="row align-items-start g-3 g-sm-4 {{ !$loop->last ? 'mb-4 pb-4 border-bottom' : '' }}">
                                        {{-- Phones: photo above the bio instead of floating beside a long text column --}}
                                        <div class="col-12 col-sm-auto">
                                            @if ($instructor->avatar)
                                                <img src="{{ asset('storage/' . $instructor->avatar) }}"
                                                    alt="{{ $instructor->name }}" class="rounded-circle instructor-img" width="64" height="64">
                                            @else
                                                <div
                                                    class="rounded-circle instructor-img bg-primary text-white d-flex align-items-center justify-content-center">
                                                    <i class="fas fa-user fa-2x"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-12 col-sm">
                                            <div class="fw-bold fs-5 mb-1 text-primary">
                                                {{ $instructor->name ?? custom_trans('Not Found', 'front') }}</div>
                                            <div class="text-muted mb-2 instructor-subtitle">
                                                {{ $instructor->title ?? custom_trans('Instructor', 'front') }}</div>
                                            <div class="text-muted instructor-desc">
                                                @if ($instructor->getLocalizedAboutMe())
                                                    {!! $instructor->getLocalizedAboutMe() !!}
                                                @else
                                                    {{ custom_trans('No bio available', 'front') }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @elseif($course->instructor)
                                <!-- Fallback to legacy single instructor -->
                                <div class="row align-items-start g-3 g-sm-4">
                                    <div class="col-12 col-sm-auto">
                                        @if ($course->instructor->avatar)
                                            <img src="{{ asset('storage/' . $course->instructor->avatar) }}"
                                                alt="{{ $course->instructor->name }}"
                                                class="rounded-circle instructor-img" width="64" height="64">
                                        @else
                                            <div
                                                class="rounded-circle instructor-img bg-primary text-white d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user fa-2x"></i>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-12 col-sm">
                                        <div class="fw-bold fs-5 mb-1 text-primary">
                                            {{ $course->instructor->name ?? custom_trans('Not Found', 'front') }}</div>
                                        <div class="text-muted mb-2 instructor-subtitle">
                                            {{ $course->instructor->title ?? custom_trans('Not Found', 'front') }}</div>
                                        <div class="text-muted instructor-desc">
                                            @if ($course->instructor->getLocalizedAboutMe())
                                                {!! $course->instructor->getLocalizedAboutMe() !!}
                                            @else
                                                {{ custom_trans('No bio available', 'front') }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-user-tie fa-2x mb-2"></i>
                                    <p class="mb-0">{{ custom_trans('No instructor assigned', 'front') }}</p>
                                </div>
                            @endif
                        </section>
                        <!-- Student Feedback Section -->
                        <section class="student-feedback-section mt-5">
                            <h4 class="fw-bold mb-4">{{ custom_trans('Student Feedback', 'front') }}</h4>
                            @if ($course->ratings && $course->ratings->count() > 0)
                                <div class="row align-items-center g-4">
                                    <div class="col-auto text-center">
                                        <div class="display-4 fw-bold mb-0 feedback-rating">
                                            {{ number_format($course->average_rating ?? 0, 1) }}</div>
                                        <div class="text-muted feedback-rating-label">
                                            {{ custom_trans('Course Rating', 'front') }}
                                        </div>
                                    </div>
                                    <div class="col">
                                        @for ($i = 5; $i >= 1; $i--)
                                            @php
                                                $ratingCount = $course->ratings->where('rating', $i)->count();
                                                $percentage =
                                                    $course->ratings->count() > 0
                                                        ? ($ratingCount / $course->ratings->count()) * 100
                                                        : 0;
                                            @endphp
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="progress flex-grow-1 me-2 feedback-progress">
                                                    <div class="progress-bar bg-dark" role="progressbar"
                                                        style="width: {{ $percentage }}%;"
                                                        aria-valuenow="{{ $percentage }}" aria-valuemin="0"
                                                        aria-valuemax="100"></div>
                                                </div>
                                                <span
                                                    class="ms-2 text-muted feedback-percent">{{ round($percentage) }}%</span>
                                            </div>
                                        @endfor
                                    </div>
                                </div>
                            @else
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-star fa-2x mb-2"></i>
                                    <p class="mb-0">{{ custom_trans('Not Found', 'front') }}</p>
                                </div>
                            @endif
                        </section>
                        <hr class="my-5">
                        <!-- Reviews Section -->
                        <section class="reviews-section mb-5">
                            <h4 class="fw-bold mb-4">{{ custom_trans('Reviews', 'front') }}</h4>

                            @if ($course->ratings && $course->ratings->count() > 0)
                                <div class="mb-4">
                                    @foreach ($course->ratings->take(5) as $rating)
                                        <div class="mb-3 pb-3 border-bottom">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div class="fw-semibold">
                                                    {{ $rating->user->name ?? custom_trans('Student', 'front') }}
                                                </div>
                                                <div class="text-warning">
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        <i
                                                            class="fa fa-star {{ $i <= $rating->rating ? 'text-warning' : 'text-muted' }}"></i>
                                                    @endfor
                                                </div>
                                            </div>
                                            <div class="text-muted small mb-1">
                                                {{ $rating->created_at->format('Y-m-d') }}
                                            </div>
                                            @if ($rating->review)
                                                <div>{{ $rating->review }}</div>
                                            @endif
                                        </div>
                                    @endforeach

                                    @if ($course->ratings->count() > 5)
                                        <div class="text-center">
                                            <a href="#" onclick="event.preventDefault(); window.location.reload();"
                                                class="text-decoration-none">
                                                {{ custom_trans('View all reviews', 'front') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Only enrolled students can review (the server rejects everyone else); others get a hint instead of a form that fails --}}
                            @if (auth()->check() && auth()->user()->hasCourseAccess($course->id))
                            <div class="review-stars-list mb-3">
                                @php $categories = ['learn', 'price', 'value']; @endphp
                                @foreach ($categories as $cat)
                                    <div class="row align-items-center mb-2 gx-3">
                                        <div class="col-auto review-label text-capitalize">
                                            {{ custom_trans($cat, 'front') }}
                                        </div>
                                        <div class="col review-stars">
                                            <div class="star-rating" data-category="{{ $cat }}">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <i class="fa fa-star star-item"
                                                        data-rating="{{ $i }}"></i>
                                                @endfor
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mb-3">
                                <label for="reviewText" class="form-label">
                                    {{ custom_trans('Write review:', 'front') }}
                                </label>
                                <textarea class="form-control review-textarea" id="reviewText" rows="3" placeholder=""></textarea>
                            </div>
                            <button class="btn btn-orange px-5 py-2 fw-bold review-submit-btn" type="button">
                                {{ custom_trans('submit', 'front') }}
                            </button>
                            @else
                                <p class="text-muted small mb-0">
                                    <i class="fa fa-star text-warning me-1"></i>
                                    {{ custom_trans('Enroll in this course to rate it.', 'front') }}
                                </p>
                            @endif
                        </section>

                        <!-- Q&A Section -->
                        @include('courses.partials.course-qa', ['course' => $course])
                    </div>
                </div>
                <!-- Right Side - Desktop only: full sidebar with features + enroll -->
                <div class="col-lg-4 d-none d-lg-block">
                    <div class="course-features-box course-enroll-sticky rounded-4 shadow-sm bg-white mb-4 position-sticky" style="top: 1rem;">
                        <div class="course-features-header p-3 rounded-top-4 text-white fw-bold">
                            {{ custom_trans('Course Features', 'front') }}
                        </div>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex align-items-center justify-content-between">
                                <span class="fs-5 text-orange fw-bold">
                                    @if ($course->is_free)
                                        {{ custom_trans('free', 'front') }}
                                    @elseif (!$course->offersLifetime())
                                        <bdi class="text-nowrap">{{ $course->formatted_price }}</bdi>
                                    @elseif ($course->price > 0)
                                        <bdi class="text-nowrap">{{ number_format($course->price, 2) }} SAR</bdi>
                                        @if ($course->original_price > $course->price)
                                            <span class="fs-6 text-decoration-line-through text-muted ms-2"><bdi>{{ number_format($course->original_price, 2) }} SAR</bdi></span>
                                        @endif
                                    @else
                                        {{ custom_trans('free', 'front') }}
                                    @endif
                                </span>
                            </li>
                            @if ($course->discountCountdownEndsAt() && !(auth()->check() && auth()->user()->hasCourseAccess($course->id)))
                                <li class="list-group-item">
                                    @include('partials.courses.discount-countdown', ['variant' => 'panel'])
                                </li>
                            @endif
                            <li class="list-group-item d-flex align-items-center"><i class="fa fa-home me-2 text-orange"></i> <span class="fw-bold">{{ custom_trans('instructor', 'front') }}:</span>
                                <span class="ms-auto text-end">{{ $course->instructorNamesLabel() ?: custom_trans('Not Found', 'front') }}</span>
                            </li>
                            <li class="list-group-item d-flex align-items-center"><i class="fa fa-book me-2 text-orange"></i> <span class="fw-bold">{{ custom_trans('lectures', 'front') }}:</span>
                                <span class="ms-auto">{{ $course->sections->sum(function ($section) {return $section->lectures->count();}) }}</span>
                            </li>
                            <li class="list-group-item d-flex align-items-center"><i class="fa fa-clock me-2 text-orange"></i> <span class="fw-bold">{{ custom_trans('duration', 'front') }}:</span>
                                <span class="ms-auto">{{ $course->duration ?? 'Not Found' }}</span>
                            </li>
                            @php $studentsCount ??= $course->enrollments()->accessible()->count(); @endphp
                            @if ($studentsCount > 0)
                                <li class="list-group-item d-flex align-items-center"><i class="fa fa-user me-2 text-orange"></i> <span class="fw-bold">{{ custom_trans('Students', 'front') }}:</span>
                                    <span class="ms-auto">{{ $studentsCount }}</span>
                                </li>
                            @endif
                            <li class="list-group-item d-flex align-items-center"><i class="fa fa-globe me-2 text-orange"></i> <span class="fw-bold">{{ custom_trans('language', 'front') }}:</span>
                                <span class="ms-auto">
                                    @if ($course->default_language)
                                        {{ \App\Helpers\MultilingualHelper::getLanguageName($course->default_language) }}
                                    @else
                                        {{ custom_trans('Not Found', 'front') }}
                                    @endif
                                </span>
                            </li>
                        </ul>
                        <div class="p-3">
                            @auth
                                @if (auth()->user()->hasCourseAccess($course->id))
                                    <a href="{{ route('courses.learn', $course->id) }}"
                                        class="btn btn-orange w-100 fw-bold mb-2">{{ custom_trans('go_to_course', 'front') }}</a>
                                    @if ($userEnrollment && $userEnrollment->isSubscription() && $course->offersSubscription())
                                        @include('courses.partials.pricing-options', ['course' => $course, 'context' => 'd-ext'])
                                        <button class="btn btn-outline-secondary w-100 fw-bold mb-2 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="paid">
                                            <i class="fas fa-plus-circle me-2"></i>{{ custom_trans('Extend access', 'front') }}
                                        </button>
                                    @endif
                                @else
                                    @include('courses.partials.pricing-options', ['course' => $course, 'context' => 'd'])
                                    @if ($course->requiresPayment())
                                        <button class="btn btn-orange w-100 fw-bold mb-2 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="paid">
                                            <i class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                        </button>
                                    @else
                                        <button class="btn btn-orange w-100 fw-bold mb-2 detail-enroll-btn"
                                            data-course-id="{{ $course->id }}" data-enroll-type="free">
                                            <i class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                        </button>
                                    @endif
                                @endif
                            @else
                                <a href="{{ route('register', ['enroll' => $course->id]) }}" data-quick-signup class="btn btn-orange w-100 fw-bold mb-2">
                                    <i class="fas fa-graduation-cap me-2"></i>{{ custom_trans('enroll_now', 'front') }}
                                </a>
                            @endauth
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <div class="btn-group share-dropdown">
                                    <button class="icon-btn share-btn" type="button" data-bs-toggle="dropdown"
                                        aria-expanded="false" data-share-url="{{ url()->current() }}"
                                        data-share-title="{{ $course->localized_name }}" aria-label="{{ custom_trans('Share', 'front') }}">
                                        <i class="fa fa-share-alt"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <button class="dropdown-item share-option" type="button"
                                                data-platform="facebook">
                                                <i
                                                    class="fab fa-facebook me-2 text-primary"></i>{{ custom_trans('Share on Facebook', 'front') }}
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item share-option" type="button"
                                                data-platform="twitter">
                                                <i
                                                    class="fab fa-x-twitter me-2"></i>{{ custom_trans('Share on Twitter (X)', 'front') }}
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item share-option" type="button"
                                                data-platform="linkedin">
                                                <i
                                                    class="fab fa-linkedin me-2 text-primary"></i>{{ custom_trans('Share on LinkedIn', 'front') }}
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item share-option" type="button"
                                                data-platform="whatsapp">
                                                <i
                                                    class="fab fa-whatsapp me-2 text-success"></i>{{ custom_trans('Share on WhatsApp', 'front') }}
                                            </button>
                                        </li>
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>
                                        <li>
                                            <button class="dropdown-item share-copy" type="button">
                                                <i
                                                    class="fa fa-link me-2"></i>{{ custom_trans('Copy course link', 'front') }}
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                                @auth
                                    <!-- Wishlist Button -->
                                    <button class="icon-btn wishlist-btn" aria-label="{{ custom_trans('wishlist', 'front') }}" data-course-id="{{ $course->id }}"
                                        data-in-wishlist="{{ auth()->user()->hasInWishlist($course) ? 'true' : 'false' }}">
                                        <i
                                            class="fa fa-heart {{ auth()->user()->hasInWishlist($course) ? 'text-danger' : '' }}"></i>
                                    </button>
                                @else
                                    <button class="icon-btn" aria-label="{{ custom_trans('wishlist', 'front') }}" onclick="window.location.href='{{ route('login', 'front') }}'">
                                        <i class="fa fa-heart"></i>
                                    </button>
                                @endauth
                            </div>
                        </div>
                    </div>

                    <!-- Preview Video Section -->
                    @if ($course->preview_video_embed_url)
                        <div class="course-preview-video rounded-4 shadow-sm bg-white mb-4">
                            <div class="video-header p-3 rounded-top-4 text-white fw-bold">
                                <i class="fa fa-play-circle me-2"></i>{{ custom_trans('Course Preview', 'front') }}
                            </div>
                            <div class="video-container">
                                <div class="ratio ratio-16x9">
                                    <iframe src="{{ $course->preview_video_embed_url }}"
                                        title="{{ custom_trans('Course Preview Video', 'front') }}" frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen>
                                    </iframe>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- Mobile only: sticky bottom enroll bar (scrolls with user) -->
    <div class="course-detail-mobile-enroll-bar d-lg-none">
        <div class="course-detail-mobile-enroll-bar-inner container">
            <div class="d-flex align-items-center justify-content-between gap-3 w-100">
                <div class="course-detail-mobile-enroll-price text-white fw-bold">
                    @if ($course->is_free)
                        {{ custom_trans('free', 'front') }}
                    @elseif (!$course->offersLifetime())
                        <bdi class="text-nowrap">{{ $course->formatted_price }}</bdi>
                    @elseif ($course->price > 0)
                        <bdi class="text-nowrap">{{ number_format($course->price, 2) }} SAR</bdi>
                        @if ($course->original_price > $course->price)
                            <span class="text-white-50 text-decoration-line-through ms-1 small"><bdi>{{ number_format($course->original_price, 2) }} SAR</bdi></span>
                        @endif
                    @else
                        {{ custom_trans('free', 'front') }}
                    @endif
                </div>
                <div class="course-detail-mobile-enroll-cta">
                    @auth
                        @if (auth()->user()->hasCourseAccess($course->id))
                            <a href="{{ route('courses.learn', $course->id) }}" class="btn btn-light btn-sm fw-bold">
                                {{ custom_trans('go_to_course', 'front') }}
                            </a>
                        @else
                            <button type="button" class="btn btn-light btn-sm fw-bold detail-enroll-btn"
                                data-course-id="{{ $course->id }}" data-enroll-type="{{ $course->requiresPayment() ? 'paid' : 'free' }}">
                                <i class="fas fa-graduation-cap me-1"></i>{{ custom_trans('enroll_now', 'front') }}
                            </button>
                        @endif
                    @else
                        <a href="{{ route('register', ['enroll' => $course->id]) }}" data-quick-signup class="btn btn-light btn-sm fw-bold">
                            <i class="fas fa-graduation-cap me-1"></i>{{ custom_trans('enroll_now', 'front') }}
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <!-- Related Courses Slider Section - same style as home sliders -->
    @if ($relatedCourses && $relatedCourses->count() > 0)
        <section class="home-courses-slider home-courses-slider--white related-courses-section py-5" id="relatedCoursesSection" data-home-courses-slider>
            <div class="home-courses-slider__container">
                <header class="home-courses-slider__header">
                    <div class="home-courses-slider__title-row">
                        <span class="home-courses-slider__label">
                            <i class="fas fa-star" aria-hidden="true"></i> {{ custom_trans('Related Courses', 'front') }}
                        </span>
                        <h2 class="home-courses-slider__title">{{ custom_trans('Related Courses', 'front') }}</h2>
                    </div>
                </header>
                <div class="home-courses-slider__slider-wrap">
                    <button type="button" class="home-courses-slider__arrow home-courses-slider__arrow--prev" aria-label="{{ custom_trans('Previous', 'front') }}" data-home-courses-prev>
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="home-courses-slider__arrow home-courses-slider__arrow--next" aria-label="{{ custom_trans('Next', 'front') }}" data-home-courses-next>
                        <i class="fas fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    <div class="home-courses-slider__track" data-home-courses-track role="region" aria-label="{{ custom_trans('Related Courses', 'front') }}">
                        <div class="home-courses-slider__list">
                            @foreach ($relatedCourses as $relatedCourse)
                                @include('partials.home.course-card', ['course' => $relatedCourse])
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @guest
        @include('courses.partials.quick-signup-modal', ['course' => $course])
    @endguest

    {{-- Add-to-cart success modal --}}
    <div class="modal fade" id="cartSuccessModal" tabindex="-1" aria-labelledby="cartSuccessModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold" id="cartSuccessModalLabel">
                        {{ custom_trans('Course added to cart', 'front') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0">
                        {{ custom_trans('You can continue shopping or proceed to checkout to complete your purchase.', 'front') }}
                    </p>
                </div>
                <div class="modal-footer border-0 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        {{ custom_trans('Continue shopping', 'front') }}
                    </button>
                    <a href="{{ route('checkout.index') }}" class="btn btn-orange fw-bold">
                        {{ custom_trans('Go to checkout', 'front') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Interactive Star Rating System + enroll/cart/review handlers
        document.addEventListener('DOMContentLoaded', function() {
            const starRatings = document.querySelectorAll('.star-rating');
            const ratings = {}; // Store ratings for each category

            starRatings.forEach(rating => {
                const category = rating.getAttribute('data-category');
                const stars = rating.querySelectorAll('.star-item');

                // Initialize rating for this category
                ratings[category] = 0;

                stars.forEach((star, index) => {
                    const starRating = index + 1;

                    // Mouse enter event
                    star.addEventListener('mouseenter', function() {
                        highlightStars(stars, starRating);
                        showRatingTooltip(rating, starRating);
                    });

                    // Mouse leave event
                    star.addEventListener('mouseleave', function() {
                        resetStars(stars);
                        updateSelectedStars(stars, ratings[category]);
                        hideRatingTooltip(rating);
                    });

                    // Click event
                    star.addEventListener('click', function() {
                        ratings[category] = starRating;

                        // Add click animation
                        star.classList.add('star-clicked');
                        setTimeout(() => {
                            star.classList.remove('star-clicked');
                        }, 400);

                        updateSelectedStars(stars, starRating);
                        showRatingFeedback(rating, category, starRating);

                        // Store rating in localStorage
                        localStorage.setItem(`rating_${category}`, starRating);
                    });
                });

                // Load saved rating from localStorage
                const savedRating = localStorage.getItem(`rating_${category}`);
                if (savedRating) {
                    ratings[category] = parseInt(savedRating);
                    updateSelectedStars(stars, ratings[category]);
                }
            });

            function highlightStars(stars, rating) {
                stars.forEach((star, index) => {
                    star.classList.remove('star-hover');
                    if (index < rating) {
                        star.classList.add('star-hover');
                    }
                });
            }

            function resetStars(stars) {
                stars.forEach(star => {
                    star.classList.remove('star-hover');
                });
            }

            function updateSelectedStars(stars, rating) {
                stars.forEach((star, index) => {
                    star.classList.remove('star-selected', 'star-filled');
                    if (index < rating) {
                        star.classList.add('star-selected');
                    }
                });
            }

            function showRatingTooltip(ratingContainer, rating) {
                // Remove existing tooltip
                const existingTooltip = ratingContainer.querySelector('.rating-tooltip');
                if (existingTooltip) {
                    existingTooltip.remove();
                }

                // Create new tooltip
                const tooltip = document.createElement('span');
                tooltip.className = 'rating-tooltip';
                tooltip.textContent = starLabel(rating);
                tooltip.style.cssText = `
                    position: absolute;
                    background: #333;
                    color: #fff;
                    padding: 4px 8px;
                    border-radius: 4px;
                    font-size: 0.8rem;
                    top: -30px;
                    left: 50%;
                    transform: translateX(-50%);
                    white-space: nowrap;
                    z-index: 1000;
                    opacity: 0;
                    transition: opacity 0.3s ease;
                `;

                ratingContainer.style.position = 'relative';
                ratingContainer.appendChild(tooltip);

                // Show tooltip with animation
                setTimeout(() => {
                    tooltip.style.opacity = '1';
                }, 10);
            }

            function hideRatingTooltip(ratingContainer) {
                const tooltip = ratingContainer.querySelector('.rating-tooltip');
                if (tooltip) {
                    tooltip.style.opacity = '0';
                    setTimeout(() => {
                        tooltip.remove();
                    }, 300);
                }
            }

            function showRatingFeedback(ratingContainer, category, rating) {
                // Remove existing feedback
                const existingFeedback = ratingContainer.parentNode.querySelector('.rating-display');
                if (existingFeedback) {
                    existingFeedback.remove();
                }

                // Create feedback display
                const feedback = document.createElement('span');
                feedback.className = 'rating-display show';
                feedback.textContent = `${rating}/5`;

                ratingContainer.parentNode.appendChild(feedback);

                // Show success message
                const categoryLabel = (ratingContainer.closest('.row')?.querySelector('.review-label')?.textContent || category).trim();
                showToast(`${categoryLabel}: ${starLabel(rating)}`,
                    'success');
            }

            // "1 star" / "2 stars" / "5 stars", with Arabic's singular / dual / plural forms
            @php
                $starWords = ['one' => custom_trans('star_one', 'front'), 'two' => custom_trans('stars_two', 'front'), 'many' => custom_trans('stars_many', 'front')];
            @endphp
            const STAR_WORDS = @json($starWords);
            function starLabel(n) {
                if (n === 1) return STAR_WORDS.one;
                if (n === 2) return STAR_WORDS.two;
                return n + ' ' + STAR_WORDS.many;
            }

            function showToast(message, type = 'success') {
                // Remove existing toasts
                const existingToasts = document.querySelectorAll('.rating-toast');
                existingToasts.forEach(toast => toast.remove());

                const toast = document.createElement('div');
                toast.className =
                    `rating-toast alert alert-${type === 'success' ? 'success' : 'info'} position-fixed`;
                toast.style.cssText = `
                    top: 20px;
                    right: 20px;
                    z-index: 9999;
                    min-width: 250px;
                    opacity: 0;
                    transform: translateX(100%);
                    transition: all 0.3s ease;
                `;
                toast.innerHTML = `
                    <i class="fa fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
                    ${message}
                `;

                document.body.appendChild(toast);

                // Show toast
                setTimeout(() => {
                    toast.style.opacity = '1';
                    toast.style.transform = 'translateX(0)';
                }, 10);

                // Hide toast after 3 seconds
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        toast.remove();
                    }, 300);
                }, 3000);
            }

            // Submit review functionality
            const reviewSubmitBtn = document.querySelector('.review-submit-btn');
            const reviewTextarea = document.querySelector('.review-textarea');

            if (reviewSubmitBtn) {
                reviewSubmitBtn.addEventListener('click', async function() {
                    const hasAnyRating = (ratings.learn || ratings.price || ratings.value);

                    if (!hasAnyRating) {
                        showToast(
                            '{{ custom_trans('Please select a star rating before submitting your review.', 'front') }}',
                            'info');
                        return;
                    }

                    const reviewText = reviewTextarea ? reviewTextarea.value.trim() : '';

                    try {
                        const response = await fetch(
                            '{{ route('courses.review.store', $course->id) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                },
                                body: JSON.stringify({
                                    review: reviewText,
                                    content_quality: ratings.learn || null,
                                    value_for_money: ratings.price || null,
                                    course_material: ratings.value || null,
                                }),
                            });

                        const data = await response.json();

                        if (!response.ok || !data.success) {
                            const message = data.message ||
                                '{{ custom_trans('Unable to submit review. Please try again.', 'front') }}';
                            showToast(message, 'info');
                            return;
                        }

                        // Clear local selections for this course
                        ['learn', 'price', 'value'].forEach(cat => {
                            localStorage.removeItem(`rating_${cat}`);
                        });

                        if (reviewTextarea) {
                            reviewTextarea.value = '';
                        }

                        showToast('{{ custom_trans('Review submitted successfully!', 'front') }}',
                            'success');

                        // Optionally, reload to show updated ratings/reviews
                        setTimeout(() => {
                            window.location.reload();
                        }, 1200);
                    } catch (error) {
                        console.error('Review submit error:', error);
                        showToast(
                            '{{ custom_trans('An unexpected error occurred. Please try again later.', 'front') }}',
                            'info');
                    }
                });
            }

            // Keep the pricing option groups (mobile box / desktop sidebar) in sync
            document.addEventListener('change', function(e) {
                if (!e.target.matches('input[data-pricing-option]')) return;
                document.querySelectorAll('input[data-pricing-option]').forEach(input => {
                    input.checked = input.value === e.target.value;
                });
            });

            // Enroll button logic (paid -> cart + modal, free -> direct enroll) - detail page only (delegated for multiple buttons)
            document.addEventListener('click', async function(e) {
                const enrollBtn = e.target.closest('.detail-enroll-btn');
                if (!enrollBtn) return;
                    e.preventDefault();
                    e.stopPropagation();

                    const enrollType = enrollBtn.dataset.enrollType;
                    const courseId = enrollBtn.dataset.courseId;

                    if (!courseId) {
                        return;
                    }

                    if (enrollType === 'free') {
                        // Direct enrollment via JSON
                        try {
                            const response = await fetch(
                                '{{ route('courses.enroll', $course->id) }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    },
                                    body: JSON.stringify({}),
                                });

                            const data = await response.json();

                            if (data.success) {
                                showToast(data.message || '{{ custom_trans('Enrolled successfully', 'front') }}',
                                    'success');
                                setTimeout(() => {
                                    window.location.href = data.redirect ||
                                        '{{ route('courses.enrolled', $course) }}';
                                }, 600);
                            } else {
                                showToast(data.message ||
                                    '{{ custom_trans('Unable to enroll in this course.', 'front') }}',
                                    'info');
                            }
                        } catch (error) {
                            console.error('Free enroll error:', error);
                            showToast(
                                '{{ custom_trans('An unexpected error occurred. Please try again later.', 'front') }}',
                                'info');
                        }

                        return;
                    }

                    // Paid course: add to cart via AJAX and show modal
                    try {
                        console.log('Adding paid course to cart, course ID:', courseId);

                        // Chosen pricing option: plan id, or "" for lifetime
                        const pricingOption = document.querySelector('input[data-pricing-option]:checked');

                        const response = await fetch('{{ route('cart.add', $course->id) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ plan_id: pricingOption ? pricingOption.value : '' }),
                        });

                        console.log('Cart add response status:', response.status);
                        const data = await response.json();
                        console.log('Cart add response data:', data);

                        if (!data.success) {
                            showToast(data.message ||
                                '{{ custom_trans('Unable to add course to cart.', 'front') }}',
                                'info');
                            return;
                        }

                        // Show modal
                        const modalElement = document.getElementById('cartSuccessModal');
                        console.log('Modal element found:', !!modalElement);

                        if (modalElement && typeof bootstrap !== 'undefined') {
                            const modal = new bootstrap.Modal(modalElement);
                            modal.show();
                            console.log('Modal shown successfully');
                        } else {
                            // Fallback if Bootstrap JS not available
                            console.log('Bootstrap not available or modal not found, showing toast');
                            showToast(
                                '{{ custom_trans('Course added to cart successfully.', 'front') }}',
                                'success');
                        }
                    } catch (error) {
                        console.error('Add to cart error:', error);
                        showToast(
                            '{{ custom_trans('An unexpected error occurred. Please try again later.', 'front') }}',
                                'info');
                    }
            });

            // Share functionality
            const shareDropdowns = document.querySelectorAll('.share-dropdown');
            shareDropdowns.forEach(dropdown => {
                const trigger = dropdown.querySelector('.share-btn');
                if (!trigger) {
                    return;
                }

                const shareUrl = trigger.dataset.shareUrl || window.location.href;
                const shareTitle = trigger.dataset.shareTitle || document.title;

                dropdown.querySelectorAll('.share-option').forEach(option => {
                    option.addEventListener('click', () => {
                        const platform = option.dataset.platform;
                        const encodedUrl = encodeURIComponent(shareUrl);
                        const encodedTitle = encodeURIComponent(shareTitle);
                        let targetUrl = '';

                        switch (platform) {
                            case 'facebook':
                                targetUrl =
                                    `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
                                break;
                            case 'twitter':
                                targetUrl =
                                    `https://twitter.com/intent/tweet?url=${encodedUrl}&text=${encodedTitle}`;
                                break;
                            case 'linkedin':
                                targetUrl =
                                    `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
                                break;
                            case 'whatsapp':
                                targetUrl =
                                    `https://api.whatsapp.com/send?text=${encodedTitle}%20${encodedUrl}`;
                                break;
                            default:
                                break;
                        }

                        if (targetUrl) {
                            window.open(targetUrl, '_blank', 'noopener');
                        }
                    });
                });

                const copyButton = dropdown.querySelector('.share-copy');
                if (copyButton) {
                    copyButton.addEventListener('click', async () => {
                        const notify = (type, message) => {
                            toastr[type](message);
                        };

                        try {
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                await navigator.clipboard.writeText(shareUrl);
                            } else {
                                const tempInput = document.createElement('input');
                                tempInput.value = shareUrl;
                                document.body.appendChild(tempInput);
                                tempInput.select();
                                document.execCommand('copy');
                                document.body.removeChild(tempInput);
                            }
                            notify('success',
                                '{{ custom_trans('Course link copied to clipboard!', 'front') }}'
                            );
                        } catch (error) {
                            console.error('Clipboard error:', error);
                            notify('error',
                                '{{ custom_trans('Unable to copy link. Please try again.', 'front') }}'
                            );
                        }
                    });
                }
            });

            // Related Courses: vanilla slider (same as home)
            (function() {
                var isRtl = document.documentElement.getAttribute('dir') === 'rtl';
                document.querySelectorAll('[data-home-courses-slider]').forEach(function(wrap) {
                    var track = wrap.querySelector('[data-home-courses-track]');
                    var prevBtn = wrap.querySelector('[data-home-courses-prev]');
                    var nextBtn = wrap.querySelector('[data-home-courses-next]');
                    if (!track || !prevBtn || !nextBtn) return;
                    var cardWidth = 0;
                    function getScrollAmount() {
                        if (!cardWidth && track.firstElementChild && track.firstElementChild.firstElementChild) {
                            var card = track.firstElementChild.firstElementChild;
                            var style = window.getComputedStyle(track.firstElementChild);
                            var gap = parseFloat(style.gap) || 0;
                            cardWidth = card.offsetWidth + gap;
                        }
                        return cardWidth || 280;
                    }
                    function scrollPrev() {
                        track.scrollBy({ left: isRtl ? getScrollAmount() : -getScrollAmount(), behavior: 'smooth' });
                    }
                    function scrollNext() {
                        track.scrollBy({ left: isRtl ? -getScrollAmount() : getScrollAmount(), behavior: 'smooth' });
                    }
                    prevBtn.addEventListener('click', scrollPrev);
                    nextBtn.addEventListener('click', scrollNext);
                });
            })();
        });
    </script>
@endpush
