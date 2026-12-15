<?php

namespace App\Http\Middleware;

use App\Models\User;

class EnsureLaboranRole extends EnsureRoleMiddleware
{
    protected function hasAllowedRole(User $user): bool
    {
        return $user->isLaboran();
    }

    protected function forbiddenMessage(): string
    {
        return 'Akses ditolak. Fitur ini hanya dapat diakses oleh petugas Laboran.';
    }
}
