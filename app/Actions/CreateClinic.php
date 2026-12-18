<?php

namespace App\Actions;

use App\Models\Clinic;
use App\Models\User;
use App\Support\DefaultPriceList;
use App\Support\Dental;
use Illuminate\Support\Facades\DB;

/**
 * Creates a clinic for a user and fills it with the default price list.
 */
class CreateClinic
{
    public function handle(User $owner, string $name): Clinic
    {
        return DB::transaction(function () use ($owner, $name): Clinic {
            $clinic = Clinic::create([
                'name' => $name,
                'country' => 'Albania',
                'currency' => 'EUR',
                'exchange_rates' => Dental::DEFAULT_RATES,
                'default_language' => 'en',
                'email' => $owner->email,
            ]);

            $owner->forceFill(['clinic_id' => $clinic->id])->save();

            foreach (DefaultPriceList::items() as $position => $item) {
                $clinic->procedures()->create([...$item, 'sort_order' => $position]);
            }

            return $clinic;
        });
    }
}
