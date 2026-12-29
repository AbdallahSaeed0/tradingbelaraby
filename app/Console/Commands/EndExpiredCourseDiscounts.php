<?php

namespace App\Console\Commands;

use App\Models\Course;
use Illuminate\Console\Command;

class EndExpiredCourseDiscounts extends Command
{
    protected $signature = 'courses:end-expired-discounts';

    protected $description = 'Put courses whose discount end date has passed back to their original price';

    public function handle(): int
    {
        // Course::getPriceAttribute() already charges the original price from the very second the
        // discount ends. This makes it permanent, and saving through the model updates the app stores.
        $ended = 0;

        Course::query()
            ->whereNotNull('discount_ends_at')
            ->where('discount_ends_at', '<=', now())
            ->get()
            ->each(function (Course $course) use (&$ended) {
                // Read before clearing the date: this is the original price once the discount is over
                $price = $course->price;

                $course->price = $price;
                $course->discount_ends_at = null;
                $course->save();
                $ended++;
            });

        $this->info("Ended {$ended} course discount(s).");

        return self::SUCCESS;
    }
}
