@extends('layouts.app')

@section('title', custom_trans('Homework Assignments', 'front'))

@section('content')
    @php
        $statusBadges = [
            'graded' => ['bg-success', 'Graded'],
            'not_submitted' => ['bg-warning', 'Not submitted'],
        ];
    @endphp
    <div class="container py-5">
        <h1 class="h2 fw-bold mb-4">{{ custom_trans('Homework Assignments', 'front') }}</h1>

        @forelse ($homeworks as $homework)
            @php [$badgeClass, $badgeText] = $statusBadges[$homework->submission_status] ?? ['bg-primary', 'Submitted']; @endphp
            <article class="student-list-item">
                <div class="student-list-item__body">
                    <h2 class="student-list-item__title">{{ \App\Helpers\TranslationHelper::getLocalizedContent($homework->name, $homework->name_ar) }}</h2>
                    <div class="student-list-item__meta">
                        <span>{{ $homework->course?->localized_name }}</span>
                        @if ($homework->due_date)
                            <span>{{ custom_trans('Due Date', 'front') }}: {{ $homework->due_date->translatedFormat('j F Y') }}</span>
                        @endif
                    </div>
                </div>
                <span class="badge {{ $badgeClass }}">{{ custom_trans($badgeText, 'front') }}</span>
                <a href="{{ route('homework.show', $homework) }}" class="btn btn-brand">{{ custom_trans('Open', 'front') }}</a>
            </article>
        @empty
            <div class="text-center py-5">
                <i class="fas fa-clipboard-list fa-3x text-muted mb-3" aria-hidden="true"></i>
                <p class="text-muted mb-4">{{ custom_trans('No homework yet', 'front') }}</p>
                <a href="{{ route('student.my-courses') }}" class="btn btn-brand">{{ custom_trans('My Courses', 'front') }}</a>
            </div>
        @endforelse

        @if ($homeworks->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $homeworks->links() }}</div>
        @endif
    </div>
@endsection
