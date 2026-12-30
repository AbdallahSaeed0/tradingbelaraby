@extends('layouts.app')

@section('title', custom_trans('Instructors', 'front'))

@push('bundle-css')
    css/rtl/components/home-courses-slider.css
@endpush

@section('content')
    {{-- Same cards as the instructors slider on the home page, laid out as a wrapping grid --}}
    <section class="home-courses-slider home-courses-slider--instructors py-5" aria-labelledby="instructors-heading">
        <div class="home-courses-slider__container">
            <header class="home-courses-slider__header">
                <div class="home-courses-slider__title-row">
                    <h1 class="home-courses-slider__title" id="instructors-heading">{{ custom_trans('Instructors', 'front') }}</h1>
                </div>
            </header>

            @if ($instructors->isNotEmpty())
                <div class="d-flex flex-wrap justify-content-center gap-4">
                    @foreach ($instructors as $instructor)
                        @php
                            $name = $instructor->getLocalizedName();
                            $url = route('instructor.show', $instructor->id);
                        @endphp
                        <article class="home-courses-slider__card">
                            <div class="home-courses-slider__card-image-wrap">
                                <a href="{{ $url }}" class="home-courses-slider__card-image-link">
                                    <img src="{{ optimized_image_or($instructor->cover, $instructor->cover_url, 560) }}" class="home-courses-slider__card-image" alt="{{ $name }}" width="280" height="170" loading="lazy" decoding="async">
                                </a>
                                <img src="{{ optimized_image_or($instructor->avatar, $instructor->avatar_url, 96) }}" class="home-courses-slider__card-avatar" alt="" width="48" height="48" loading="lazy" decoding="async">
                            </div>
                            <div class="home-courses-slider__card-body">
                                <h2 class="home-courses-slider__card-title">
                                    <a href="{{ $url }}" class="home-courses-slider__card-title-link">{{ $name }}</a>
                                </h2>
                                <p class="home-courses-slider__card-desc">{{ custom_trans('Instructor', 'front') }}</p>
                                <div class="home-courses-slider__card-price">
                                    <span class="home-courses-slider__price-current">{{ $instructor->published_courses_count }} {{ custom_trans('Courses', 'front') }}</span>
                                </div>
                                <div class="home-courses-slider__card-ctas">
                                    <a href="{{ $url }}" class="home-courses-slider__btn home-courses-slider__btn--primary">{{ custom_trans('View Profile', 'front') }}</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="text-center text-muted py-5 mb-0">{{ custom_trans('No instructors yet', 'front') }}</p>
            @endif
        </div>
    </section>
@endsection
