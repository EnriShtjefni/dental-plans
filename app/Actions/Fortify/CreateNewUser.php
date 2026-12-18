<?php

namespace App\Actions\Fortify;

use App\Actions\CreateClinic;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private CreateClinic $createClinic) {}

    /**
     * Validate and create a newly registered user together with their clinic.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'clinic_name' => ['nullable', 'string', 'max:150'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $clinicName = trim($input['clinic_name'] ?? '') ?: $user->name."'s clinic";
            $this->createClinic->handle($user, $clinicName);

            return $user->refresh();
        });
    }
}
