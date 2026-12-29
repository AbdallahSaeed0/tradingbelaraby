{{-- Time left on a course discount. Renders nothing when the discount has no end date,
     is over, or the visitor already has the course.
     Params: $course, $variant: "card" (strip on the bottom of the course image; its parent must be
     position: relative) or "panel" (block under the price on the course page). --}}
@php
    $countdownEndsAt = $course->discountCountdownEndsAt();
    if ($countdownEndsAt && auth()->check() && auth()->user()->hasCourseAccess($course->id)) {
        $countdownEndsAt = null;
    }
@endphp
@if ($countdownEndsAt)
    @php
        $countdownVariant = $variant ?? 'card';
        $countdownLeft = max(0, $countdownEndsAt->getTimestamp() - now()->getTimestamp());
        // First values come from the server, so nothing jumps when the script starts
        $countdownUnits = [
            'days' => [intdiv($countdownLeft, 86400), 'Countdown days'],
            'hours' => [intdiv($countdownLeft % 86400, 3600), 'Countdown hours'],
            'minutes' => [intdiv($countdownLeft % 3600, 60), 'Countdown minutes'],
            'seconds' => [$countdownLeft % 60, 'Countdown seconds'],
        ];
        $countdownDate = $countdownEndsAt->copy()->setTimezone(\App\Models\LiveClass::wallTimezone())->format('Y-m-d H:i');
    @endphp
    <div class="discount-countdown discount-countdown--{{ $countdownVariant }} {{ $countdownLeft < 86400 ? 'is-urgent' : '' }}"
        data-discount-countdown data-ends="{{ $countdownEndsAt->getTimestamp() }}" data-now="{{ now()->getTimestamp() }}">
        <div class="discount-countdown__label">
            <i class="fas fa-clock" aria-hidden="true"></i>
            <span>{{ custom_trans('Offer ends in', 'front') }}</span>
            <span class="visually-hidden">{{ $countdownDate }}</span>
            @if ($countdownVariant === 'panel' && $course->discount_percentage)
                <span class="discount-countdown__percent">{{ custom_trans('Discount', 'front') }} <bdi>{{ $course->discount_percentage }}%</bdi></span>
            @endif
        </div>
        {{-- Screen readers get the end date above instead of a number changing every second --}}
        <div class="discount-countdown__units" aria-hidden="true">
            @foreach ($countdownUnits as $unit => [$value, $label])
                <span class="discount-countdown__unit" data-unit="{{ $unit }}" @if ($unit === 'days' && $value === 0) hidden @endif>
                    <span class="discount-countdown__value" data-value>{{ str_pad($value, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="discount-countdown__name">{{ custom_trans($label, 'front') }}</span>
                </span>
            @endforeach
        </div>
        <div class="discount-countdown__ended" data-ended role="status"></div>
        <template data-ended-text>{{ custom_trans('Offer ended', 'front') }}</template>
    </div>
    @once
        @push('bundle-css')
            css/components/discount-countdown.css
        @endpush
        @push('scripts')
            <script src="{{ versioned_asset('js/discount-countdown.js') }}"></script>
        @endpush
    @endonce
@endif
