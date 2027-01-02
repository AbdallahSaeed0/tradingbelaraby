<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hasDiscount = !$this->is_free && $this->price > 0 && $this->is_discounted;

        return [
            'id' => (string) $this->id,
            'title_en' => $this->name,
            'title_ar' => $this->name_ar,
            'description_en' => $this->description,
            'description_ar' => $this->description_ar,
            'price' => (float) $this->price,
            // Running discount, null when there is none. The app counts down to discount_ends_at using
            // server_time (not the phone's clock) and hides it for students who already have the course.
            'original_price' => $hasDiscount ? (float) $this->original_price : null,
            'discount_percentage' => $hasDiscount ? $this->discount_percentage : null,
            'discount_ends_at' => $this->discountCountdownEndsAt()?->copy()->utc()->toIso8601String(),
            'server_time' => now()->utc()->toIso8601String(),
            'is_free' => (bool) $this->is_free,
            'instructor_id' => (string) $this->instructor_id,
            'instructor_name' => $this->instructor ? $this->instructor->name : null,
            'instructor_avatar_url' => $this->instructor && $this->instructor->avatar
                ? asset('storage/' . $this->instructor->avatar)
                : null,
            'thumbnail_url' => $this->image ? asset('storage/' . $this->image) : null,
            'category_id' => $this->category_id ? (string) $this->category_id : null,
            'category_name_en' => $this->category ? $this->category->name : null,
            'category_name_ar' => $this->category ? $this->category->name_ar : null,
            'duration' => $this->total_duration_minutes,
            'level' => null, // Level field doesn't exist in courses table
            'language' => $this->default_language,
            'rating' => (float) $this->average_rating,
            'total_ratings' => (int) $this->total_ratings,
            'total_students' => (int) $this->enrolled_students,
            'is_featured' => (bool) $this->is_featured,
            'status' => $this->status,
            'sections' => SectionResource::collection($this->whenLoaded('sections')),
            'faq' => $this->faq_course ?? [],
            'faq_ar' => $this->faq_course_ar ?? [],
            'reviews' => $this->whenLoaded('approvedRatings', function () {
                return $this->approvedRatings->map(function ($r) {
                    return [
                        'id' => (string) $r->id,
                        'user_name' => $r->user ? $r->user->name : __('Anonymous'),
                        'rating' => (int) $r->rating,
                        'review' => $r->review,
                        'created_at' => $r->created_at?->toIso8601String(),
                    ];
                });
            }, []),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
