<?php

namespace App\Console\Commands;

use App\Support\Countries;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fills users.country where it is empty: from the phone number when it shows the country,
 * else from the billing country of the user's latest order. Users it can't tell are left empty
 * (they get their country from their IP on their next visit).
 */
class FillUserCountries extends Command
{
    protected $signature = 'users:fill-country {--dry-run : Only show what would be filled}';

    protected $description = 'Fill in the country of users who have none, from their phone number or their orders';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $fromPhone = $fromOrder = $unknown = 0;

        DB::table('users')
            ->where(fn ($q) => $q->whereNull('country')->orWhere('country', ''))
            ->select('id', 'phone')
            ->orderBy('id')
            ->chunkById(500, function ($users) use ($dry, &$fromPhone, &$fromOrder, &$unknown) {
                foreach ($users as $user) {
                    $country = Countries::fromPhone($user->phone);
                    if ($country) {
                        $fromPhone++;
                    } else {
                        $billing = DB::table('orders')->where('user_id', $user->id)
                            ->whereNotNull('billing_country')->where('billing_country', '!=', '')
                            ->latest('id')->value('billing_country');
                        $country = Countries::isKnown($billing) ? strtoupper(trim($billing)) : null;
                        $country ? $fromOrder++ : $unknown++;
                    }

                    if ($country && !$dry) {
                        DB::table('users')->where('id', $user->id)->update(['country' => $country]);
                    }
                }
            });

        $this->info(($dry ? 'Would fill' : 'Filled') . ": {$fromPhone} from phone, {$fromOrder} from orders. Still unknown: {$unknown}.");

        return self::SUCCESS;
    }
}
