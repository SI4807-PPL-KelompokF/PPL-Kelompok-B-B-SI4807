<?php

namespace App\Http\Middleware;

use App\Models\User;

class EnsureAdminRole extends EnsureRoleMiddleware
{
    protected function hasAllowedRole(User $user): bool
    {
        return $user->isAdmin();
    }

    protected function forbiddenMessage(): string
    {
        return 'Akses ditolak. Fitur ini hanya dapat diakses oleh Administrator.';
    }
}
