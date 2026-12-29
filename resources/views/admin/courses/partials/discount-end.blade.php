{{-- Optional end of the course discount; typed and shown in the site's timezone, stored in UTC. Param: $course (null when creating) --}}
@php
    $discountTimezone = \App\Models\LiveClass::wallTimezone();
    $discountEndsValue = $course?->discount_ends_at?->isFuture()
        ? $course->discount_ends_at->copy()->setTimezone($discountTimezone)->format('Y-m-d\TH:i')
        : '';
@endphp
<div class="row">
    <div class="col-md-4 mb-3">
        <label for="discount_ends_at" class="form-label">Discount Ends At</label>
        <input type="datetime-local" class="form-control @error('discount_ends_at') is-invalid @enderror"
            id="discount_ends_at" name="discount_ends_at" value="{{ old('discount_ends_at', $discountEndsValue) }}">
        <small class="text-muted">Optional ({{ $discountTimezone }} time). Shows a countdown on the course card and page; when it ends, the price goes back to the original price automatically. Leave empty for a discount with no end date.</small>
        @error('discount_ends_at')
            <div class="text-danger small">{{ $message }}</div>
        @enderror
    </div>
</div>
