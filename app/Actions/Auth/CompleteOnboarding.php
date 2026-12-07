<?php

namespace App\Actions\Auth;

use App\Models\User;

class CompleteOnboarding
{
    /**
     * @param  string|null  $email  for accounts without one (phone sign-ups); stored unverified
     */
    public function handle(User $user, string $name, ?string $email = null): void
    {
        $user->forceFill(array_filter([
            'name' => $name,
            'onboarded_at' => now(),
            'email' => $user->email === null ? $email : null,
        ], fn (mixed $value): bool => $value !== null))->save();
    }
}
