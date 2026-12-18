<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Users may only see and change records that belong to their own clinic.
 */
abstract class ClinicOwnedPolicy
{
    public function view(User $user, Model $model): bool
    {
        return $this->ownsRecord($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->ownsRecord($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->ownsRecord($user, $model);
    }

    protected function ownsRecord(User $user, Model $model): bool
    {
        return $user->clinic_id !== null && $user->clinic_id === $model->getAttribute('clinic_id');
    }
}
