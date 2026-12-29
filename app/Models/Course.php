<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'slug',
        'description',
        'description_ar',
        'requirements',
        'requirements_ar',
        'image',
        'preview_video_url',
        'duration',
        'price',
        'original_price',
        'discount_ends_at',
        'allow_lifetime',
        'allow_subscription',
        'certificate_template',
        'certificate_text',
        'certificate_text_ar',
        'enable_certificate',
        'certificate_hours',
        'book',
        'category_id',
        'what_to_learn',
        'what_to_learn_ar',
        'faq_course',
        'faq_course_ar',
        'instructor_id',
        'status',
        'is_featured',
        'show_in_top_discounted',
        'show_in_subscription_bundles',
        'show_in_live_meeting',
        'show_in_recent_courses',
        'is_free',
        'total_lessons',
        'total_duration_minutes',
        'enrolled_students',
        'completion_rate',
        'average_rating',
        'total_ratings',
        'total_reviews',
        'meta_title',
        'meta_title_ar',
        'meta_description',
        'meta_description_ar',
        'meta_keywords',
        'meta_keywords_ar',
        'canonical_url',
        'robots',
        'og_title',
        'og_title_ar',
        'og_description',
        'og_description_ar',
        'og_image',
        'twitter_title',
        'twitter_title_ar',
        'twitter_description',
        'twitter_description_ar',
        'twitter_image',
        'structured_data',
        'structured_data_ar',
        'default_language',
        'supported_languages',
    ];

    protected $casts = [
        'what_to_learn' => 'array',
        'what_to_learn_ar' => 'array',
        'faq_course' => 'array',
        'faq_course_ar' => 'array',
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'discount_ends_at' => 'datetime',
        'average_rating' => 'decimal:2',
        'is_featured' => 'boolean',
        'show_in_top_discounted' => 'boolean',
        'show_in_subscription_bundles' => 'boolean',
        'show_in_live_meeting' => 'boolean',
        'show_in_recent_courses' => 'boolean',
        'is_free' => 'boolean',
        'allow_lifetime' => 'boolean',
        'allow_subscription' => 'boolean',
        'enable_certificate' => 'boolean',
        'structured_data' => 'array',
        'structured_data_ar' => 'array',
        'supported_languages' => 'array',
    ];

    protected $appends = [
        'formatted_price',
        'formatted_original_price',
        'discount_percentage',
        'rating_stars',
        'is_discounted',
    ];

    /**
     * Boot method to automatically generate slug
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($course) {
            if (empty($course->slug)) {
                $course->slug = Str::slug($course->name);
            }
        });

        static::updating(function ($course) {
            if ($course->isDirty('name') && empty($course->slug)) {
                $course->slug = Str::slug($course->name);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getRouteKey()
    {
        return $this->slug ?: $this->getKey();
    }

    /**
     * Find a course by numeric id or slug (same rules as route binding), e.g. for API links copied from the website
     */
    public function scopeWhereIdOrSlug($query, $value)
    {
        return is_numeric($value)
            ? $query->where('id', $value)
            : $query->where('slug', $value);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (is_numeric($value)) {
            return $this->where('id', $value)->firstOrFail();
        }

        $course = $this->where('slug', $value)->first();

        return $course ?? $this->where('id', $value)->firstOrFail();
    }

    /**
     * Get the category that owns the course
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    /**
     * Get the instructor that owns the course (legacy - single instructor)
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'instructor_id');
    }

    /**
     * Get the instructors for the course (many-to-many)
     */
    public function instructors()
    {
        return $this->belongsToMany(Admin::class, 'course_instructor', 'course_id', 'instructor_id')
                    ->withTimestamps();
    }

    /**
     * Comma-separated instructor names (many-to-many first, legacy single fallback).
     */
    public function instructorNamesLabel(int $limit = 0): string
    {
        $names = $this->instructors->pluck('name')->filter();

        if ($names->isEmpty() && $this->instructor) {
            return (string) ($this->instructor->name ?? '');
        }

        if ($limit > 0 && $names->count() > $limit) {
            return $names->take($limit)->join(', ') . ' +' . ($names->count() - $limit);
        }

        return $names->join(', ');
    }

    /**
     * Get the ratings for the course
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(CourseRating::class);
    }

    /**
     * Get the approved ratings for the course
     */
    public function approvedRatings(): HasMany
    {
        return $this->hasMany(CourseRating::class)->where('status', 'approved');
    }

    /**
     * Get the enrollments for the course
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * Get the active enrollments for the course
     */
    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class)->where('status', 'active');
    }

    /**
     * Get the completed enrollments for the course
     */
    public function completedEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class)->where('status', 'completed');
    }

    /**
     * Get the sections for the course
     */
    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('order');
    }

    /**
     * Get the published sections for the course
     */
    public function publishedSections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->where('is_published', true)->orderBy('order');
    }

    /**
     * Get the lectures for the course
     */
    public function lectures(): HasMany
    {
        return $this->hasMany(CourseLecture::class);
    }

    /**
     * Get the published lectures for the course
     */
    public function publishedLectures(): HasMany
    {
        return $this->hasMany(CourseLecture::class)->where('is_published', true);
    }

    /**
     * Subscription plans (3 / 6 / 12 months ...) for the course
     */
    public function subscriptionPlans(): HasMany
    {
        return $this->hasMany(CourseSubscriptionPlan::class)->orderBy('duration_months');
    }

    /**
     * Active subscription plans offered to students
     */
    public function activeSubscriptionPlans(): HasMany
    {
        return $this->subscriptionPlans()->where('is_active', true);
    }

    /**
     * Whether the course can be bought with a one-time "forever" price.
     */
    public function offersLifetime(): bool
    {
        return $this->allow_lifetime !== false;
    }

    /**
     * Whether the course can be bought as a time-limited subscription.
     */
    public function offersSubscription(): bool
    {
        return (bool) $this->allow_subscription && $this->activeSubscriptionPlans->isNotEmpty();
    }

    /**
     * Whether enrolling requires going through cart/checkout.
     */
    public function requiresPayment(): bool
    {
        // A course marked free is always enrolled in directly (no cart / checkout),
        // even if it still has a leftover price or subscription plan configured.
        if ($this->is_free) {
            return false;
        }

        return $this->offersSubscription() || !$this->offersLifetime() || $this->price > 0;
    }

    /**
     * Lowest price a new student can pay (lifetime or cheapest plan).
     */
    public function getStartingPriceAttribute(): float
    {
        $prices = [];
        if ($this->offersLifetime()) {
            $prices[] = (float) $this->price;
        }
        if ($this->offersSubscription()) {
            $prices[] = (float) $this->activeSubscriptionPlans->min('price');
        }

        return $prices ? min($prices) : (float) $this->price;
    }

    /**
     * Get the live classes for the course
     */
    public function liveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class);
    }

    /**
     * Get the upcoming live classes for the course
     */
    public function upcomingLiveClasses(): HasMany
    {
        return $this->hasMany(LiveClass::class)->where('scheduled_at', '>', LiveClass::wallNow())->where('status', 'scheduled');
    }

    /**
     * The next live session students can attend (also one that started in the last hour).
     */
    public function nextLiveClass(): ?LiveClass
    {
        return $this->liveClasses()
            ->whereIn('status', ['scheduled', 'live'])
            ->where('scheduled_at', '>=', LiveClass::wallNow()->subHour())
            ->orderBy('scheduled_at')
            ->first();
    }

    /**
     * Get the questions and answers for the course
     */
    public function questionsAnswers(): HasMany
    {
        return $this->hasMany(QuestionsAnswer::class);
    }

    /**
     * Get the published questions and answers for the course
     */
    public function publishedQuestionsAnswers(): HasMany
    {
        return $this->hasMany(QuestionsAnswer::class)
            ->where('is_public', true)
            ->whereIn('status', ['pending', 'answered']);
    }

    /**
     * Get the approved questions and answers for the course (for display)
     */
    public function approvedQuestionsAnswers(): HasMany
    {
        return $this->hasMany(QuestionsAnswer::class)
            ->where('is_public', true)
            ->where('status', 'answered');
    }

    /**
     * Get the quizzes for the course
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * Get the published quizzes for the course
     */
    public function publishedQuizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->where('is_published', true);
    }

    /**
     * Get the homework for the course
     */
    public function homework(): HasMany
    {
        return $this->hasMany(Homework::class);
    }

    /**
     * Get the published homework for the course
     */
    public function publishedHomework(): HasMany
    {
        return $this->hasMany(Homework::class)->where('is_published', true);
    }

    /**
     * Check if a user is enrolled in this course
     */
    public function isEnrolledBy(User $user): bool
    {
        return $this->enrollments()
            ->where('user_id', $user->id)
            ->accessible()
            ->exists();
    }

    public function hasPendingEnrollmentBy(User $user): bool
    {
        return $user->hasPendingEnrollment($this->id);
    }

    /**
     * Get user's enrollment for this course
     */
    public function getUserEnrollment(User $user): ?CourseEnrollment
    {
        return $this->enrollments()->where('user_id', $user->id)->accessible()->first()
            ?? $this->enrollments()->where('user_id', $user->id)->first();
    }

    /**
     * Check if a user has rated this course
     */
    public function isRatedBy(User $user): bool
    {
        return $this->ratings()->where('user_id', $user->id)->exists();
    }

    /**
     * Get user's rating for this course
     */
    public function getUserRating(User $user): ?CourseRating
    {
        return $this->ratings()->where('user_id', $user->id)->first();
    }

    /**
     * Scope for published courses
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope for featured courses
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope for free courses
     */
    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    /**
     * Scope for courses displayed in Top Discounted section
     */
    public function scopeTopDiscounted($query)
    {
        return $query->where('show_in_top_discounted', true);
    }

    /**
     * Scope for courses displayed in Subscription Bundles section
     */
    public function scopeSubscriptionBundles($query)
    {
        return $query->where('show_in_subscription_bundles', true);
    }

    /**
     * Scope for courses displayed in Live Meeting section
     */
    public function scopeLiveMeeting($query)
    {
        return $query->where('show_in_live_meeting', true);
    }

    /**
     * Scope for courses displayed in Recent Courses section
     */
    public function scopeRecentCourses($query)
    {
        return $query->where('show_in_recent_courses', true);
    }

    /**
     * Scope for paid courses
     */
    public function scopePaid($query)
    {
        return $query->where('is_free', false);
    }

    /**
     * Scope for courses by category
     */
    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Scope for courses by instructor
     */
    public function scopeByInstructor($query, $instructorId)
    {
        return $query->where('instructor_id', $instructorId);
    }

    /**
     * Scope for courses by level
     */
    public function scopeByLevel($query, $level)
    {
        return $query->where('level', $level);
    }

    /**
     * Scope for courses by price range
     */
    public function scopeByPriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    /**
     * Scope for courses by rating
     */
    public function scopeByRating($query, $minRating)
    {
        return $query->where('average_rating', '>=', $minRating);
    }

    /**
     * Scope for courses whose English or Arabic name contains the text
     */
    public function scopeSearchName($query, $text)
    {
        // Grouped, so the "or" cannot bypass other conditions such as published()
        return $query->where(function ($q) use ($text) {
            $q->where('name', 'like', '%' . $text . '%')
                ->orWhere('name_ar', 'like', '%' . $text . '%');
        });
    }

    /**
     * The price a student pays now. Once the discount end date passes this is the original price,
     * everywhere it is read, even before courses:end-expired-discounts has updated the row.
     */
    public function getPriceAttribute($value)
    {
        $original = $this->attributes['original_price'] ?? null;
        $endsAt = $this->attributes['discount_ends_at'] ?? null;

        if ($value !== null && $endsAt && (float) $original > (float) $value && $this->asDateTime($endsAt)->isPast()) {
            $value = $original;
        }

        return $value === null ? null : $this->asDecimal($value, 2);
    }

    /**
     * When the running discount ends, or null when there is nothing to count down to.
     */
    public function discountCountdownEndsAt(): ?\Carbon\CarbonInterface
    {
        if (!$this->discount_ends_at?->isFuture() || $this->is_free || $this->price <= 0 || !$this->is_discounted) {
            return null;
        }

        return $this->discount_ends_at;
    }

    /**
     * Get formatted price attribute
     */
    public function getFormattedPriceAttribute(): string
    {
        if ($this->is_free) {
            return custom_trans('Free', 'front');
        }
        $currency = config('app.currency', 'SAR');
        if (!$this->offersLifetime()) {
            return custom_trans('From', 'front') . ' ' . number_format($this->starting_price, 2) . ' ' . $currency;
        }
        return number_format($this->price, 2) . ' ' . $currency;
    }

    /**
     * Get formatted original price attribute
     */
    public function getFormattedOriginalPriceAttribute(): ?string
    {
        if (!$this->original_price) {
            return null;
        }
        $currency = config('app.currency', 'SAR');
        return number_format($this->original_price, 2) . ' ' . $currency;
    }

    /**
     * Get discount percentage attribute
     */
    public function getDiscountPercentageAttribute(): ?int
    {
        if ($this->original_price && $this->original_price > $this->price) {
            return round((($this->original_price - $this->price) / $this->original_price) * 100);
        }
        return null;
    }

    /**
     * Get rating stars attribute
     */
    public function getRatingStarsAttribute(): string
    {
        $rating = $this->average_rating;
        $fullStars = floor($rating);
        $halfStar = $rating - $fullStars >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        $stars = str_repeat('★', $fullStars);
        if ($halfStar) $stars .= '☆';
        $stars .= str_repeat('☆', $emptyStars);

        return $stars;
    }

    /**
     * Get is discounted attribute
     */
    public function getIsDiscountedAttribute(): bool
    {
        return $this->offersLifetime() && $this->original_price && $this->original_price > $this->price;
    }

    /**
     * Update course statistics
     */
    public function updateStatistics(): void
    {
        // Update enrollment count
        $this->enrolled_students = $this->enrollments()->where('status', 'active')->count();

        // Update completion rate
        $totalEnrollments = $this->enrollments()->where('status', 'active')->count();
        $completedEnrollments = $this->enrollments()->where('status', 'completed')->count();
        $this->completion_rate = $totalEnrollments > 0 ? round(($completedEnrollments / $totalEnrollments) * 100) : 0;

        // Update rating statistics
        $approvedRatings = $this->approvedRatings();
        $this->total_ratings = $approvedRatings->count();
        $this->total_reviews = $approvedRatings->whereNotNull('review')->count();
        $this->average_rating = $this->total_ratings > 0 ? round($approvedRatings->avg('rating'), 2) : 0;

        $this->save();
    }

    /**
     * Generate certificate for a user
     */
    public function generateCertificate(User $user): ?string
    {
        if (!$this->has_certificate || !$this->certificate_template) {
            return null;
        }

        // Check if user has completed the course
        $enrollment = $this->getUserEnrollment($user);
        if (!$enrollment || $enrollment->status !== 'completed') {
            return null;
        }

        // Generate certificate logic here
        // This would typically involve using a PDF library like DomPDF
        // to merge the template with user data

        $certificatePath = 'certificates/' . $this->id . '_' . $user->id . '_' . time() . '.pdf';

        // Update enrollment with certificate path
        $enrollment->update([
            'certificate_path' => $certificatePath,
            'certificate_issued_at' => now(),
        ]);

        return $certificatePath;
    }

    /**
     * Get course image URL
     */
    public function getImageUrlAttribute(): string
    {
        if ($this->image) {
            return asset('storage/' . $this->image);
        }
        return asset('images/default-course.jpg');
    }

    /**
     * Get certificate template URL
     */
    public function getCertificateTemplateUrlAttribute(): ?string
    {
        if ($this->certificate_template) {
            return asset('storage/' . $this->certificate_template);
        }
        return null;
    }

    /**
     * Get book URL
     */
    public function getBookUrlAttribute(): ?string
    {
        if ($this->book) {
            return asset('storage/' . $this->book);
        }
        return null;
    }

    /**
     * Get localized name based on current locale
     */
    public function getLocalizedNameAttribute(): string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->name_ar) {
            return $this->name_ar;
        }
        return $this->name;
    }

    /**
     * Get localized description based on current locale
     */
    public function getLocalizedDescriptionAttribute(): string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->description_ar) {
            return $this->description_ar;
        }
        return $this->description;
    }

    /**
     * Get the localized requirements
     */
    public function getLocalizedRequirementsAttribute(): ?string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->requirements_ar) {
            return $this->requirements_ar;
        }
        return $this->requirements;
    }

    /**
     * Get localized what to learn based on current locale
     */
    public function getLocalizedWhatToLearnAttribute(): ?array
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->what_to_learn_ar) {
            return $this->what_to_learn_ar;
        }
        return $this->what_to_learn;
    }

    /**
     * Get localized FAQ based on current locale
     */
    public function getLocalizedFaqCourseAttribute(): ?array
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->faq_course_ar) {
            return $this->faq_course_ar;
        }
        return $this->faq_course;
    }

    /**
     * Get localized meta title based on current locale
     */
    public function getLocalizedMetaTitleAttribute(): ?string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->meta_title_ar) {
            return $this->meta_title_ar;
        }
        return $this->meta_title;
    }

    /**
     * Get localized meta description based on current locale
     */
    public function getLocalizedMetaDescriptionAttribute(): ?string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->meta_description_ar) {
            return $this->meta_description_ar;
        }
        return $this->meta_description;
    }

    /**
     * Get localized meta keywords based on current locale
     */
    public function getLocalizedMetaKeywordsAttribute(): ?string
    {
        $currentLanguage = \App\Helpers\TranslationHelper::getCurrentLanguage();
        if ($currentLanguage && $currentLanguage->code === 'ar' && $this->meta_keywords_ar) {
            return $this->meta_keywords_ar;
        }
        return $this->meta_keywords;
    }

    /**
     * Check if course supports a specific language
     */
    public function supportsLanguage(string $language): bool
    {
        if (!$this->supported_languages) {
            return $language === $this->default_language;
        }
        return in_array($language, $this->supported_languages);
    }

    /**
     * Get available languages for this course
     */
    public function getAvailableLanguagesAttribute(): array
    {
        $languages = [$this->default_language];
        if ($this->supported_languages) {
            $languages = array_unique(array_merge($languages, $this->supported_languages));
        }
        return $languages;
    }

    /**
     * Get embed URL for preview video
     */
    public function getPreviewVideoEmbedUrlAttribute(): ?string
    {
        if (!$this->preview_video_url) {
            return null;
        }

        $url = $this->preview_video_url;

        // YouTube URL patterns
        if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }
        if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }
        if (preg_match('/youtube\.com\/embed\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return $url; // Already in embed format
        }

        // Vimeo URL patterns
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }
        if (preg_match('/player\.vimeo\.com\/video\/(\d+)/', $url, $matches)) {
            return $url; // Already in embed format
        }

        return null;
    }
}
