<?php

namespace App\Policies;

use App\Models\PortfolioItem;
use App\Models\User;

class PortfolioItemPolicy
{
    /** Solo el barbero dueño de la foto (o el admin) puede borrarla. */
    public function delete(User $user, PortfolioItem $item): bool
    {
        return $user->isAdmin() || ($user->isBarber() && $user->barber?->id === $item->barber_id);
    }
}
