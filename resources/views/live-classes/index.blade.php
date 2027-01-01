@extends('layouts.app')

@section('title', custom_trans('Live Classes', 'front'))

@section('content')
    @php
        $statusBadges = [
            'scheduled' => ['bg-info', 'Scheduled'],
            'live' => ['bg-danger', 'Live now'],
            'completed' => ['bg-success', 'Completed'],
            'cancelled' => ['bg-secondary', 'Cancelled'],
        ];
    @endphp
    <div class="container py-5">
        <h1 class="h2 fw-bold mb-4">{{ custom_trans('Live Classes', 'front') }}</h1>

        @forelse ($liveClasses as $liveClass)
            @php [$badgeClass, $badgeText] = $statusBadges[$liveClass->status] ?? ['bg-secondary', ucfirst($liveClass->status)]; @endphp
            <article class="student-list-item">
                <div class="student-list-item__body">
                    <h2 class="student-list-item__title">{{ $liveClass->localized_name }}</h2>
                    <div class="student-list-item__meta">
                        <span>{{ $liveClass->course?->localized_name }}</span>
                        @if ($liveClass->scheduled_at)
                            <span>{{ $liveClass->scheduled_at->translatedFormat('j F Y - g:i A') }}</span>
                        @endif
                    </div>
                </div>
                <span class="badge {{ $badgeClass }}">{{ custom_trans($badgeText, 'front') }}</span>
                <a href="{{ route('live-classes.show', $liveClass) }}" class="btn btn-brand">{{ custom_trans('Open', 'front') }}</a>
            </article>
        @empty
            <div class="text-center py-5">
                <i class="fas fa-video fa-3x text-muted mb-3" aria-hidden="true"></i>
                <p class="text-muted mb-4">{{ custom_trans('No live classes yet', 'front') }}</p>
                <a href="{{ route('student.my-courses') }}" class="btn btn-brand">{{ custom_trans('My Courses', 'front') }}</a>
            </div>
        @endforelse

        @if ($liveClasses->hasPages())
            <div class="d-flex justify-content-center mt-4">{{ $liveClasses->links() }}</div>
        @endif
    </div>
@endsection
