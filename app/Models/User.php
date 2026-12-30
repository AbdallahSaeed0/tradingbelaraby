<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\VerifyEmailNotification;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Session;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'phone_verified_at', 'avatar', 'gender', 'date_of_birth',
        'country', 'bio', 'is_active', 'google_id', 'twitter_id', 'apple_id', 'email_verified_at',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at'   => 'datetime',
        'phone_verified_at'   => 'datetime',
        'whatsapp_verified_at' => 'datetime',
        'last_visit_at'       => 'datetime',
        'date_of_birth'       => 'date',
        'password'            => 'hashed',
    ];

    public function hasVerifiedPhone(): bool
    {
        return $this->phone_verified_at !== null;
    }

    /** This exact number was confirmed with a WhatsApp code on this account (at checkout). */
    public function hasVerifiedWhatsapp(?string $phone): bool
    {
        $phone = WhatsAppService::normalizePhone($phone);

        return $phone !== '' && $this->whatsapp_verified_phone === $phone;
    }

    public function markWhatsappVerified(string $phone): void
    {
        $this->forceFill([
            'phone' => $phone,
            'whatsapp_verified_phone' => WhatsAppService::normalizePhone($phone),
            'whatsapp_verified_at' => now(),
        ])->save();
    }

    public function markPhoneAsVerified(): bool
    {
        return $this->forceFill(['phone_verified_at' => $this->freshTimestamp()])->save();
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function hasInWishlist(\App\Models\Course $course): bool
    {
        return $this->wishlistItems()->where('course_id', $course->id)->exists();
    }

    public function hasInCart(\App\Models\Course $course): bool
    {
        return $this->cartItems()->where('course_id', $course->id)->exists();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(\App\Models\Order::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(\App\Models\CourseEnrollment::class);
    }

    public function hasCourseAccess(int $courseId): bool
    {
        return $this->enrollments()
            ->where('course_id', $courseId)
            ->accessible()
            ->exists();
    }

    public function hasPendingEnrollment(int $courseId): bool
    {
        \App\Models\Order::expireStalePending($this->id);

        return $this->enrollments()
            ->where('course_id', $courseId)
            ->pending()
            ->exists();
    }

    public function blocksCoursePurchase(int $courseId): bool
    {
        \App\Models\Order::expireStalePending($this->id);

        return $this->enrollments()
            ->where('course_id', $courseId)
            ->blockingPurchase()
            ->exists();
    }

    public function lectureCompletions(): HasMany
    {
        return $this->hasMany(\App\Models\LectureCompletion::class);
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(\App\Models\UserFcmToken::class);
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification()
    {
        // Get user's language preference from session or default to 'en'
        $language = Session::get('frontend_locale', config('app.locale'));
        $language = in_array($language, ['ar', 'en']) ? $language : 'en';

        $this->notify(new VerifyEmailNotification($language));
    }
}
