<?php

namespace App\Policies;

use App\Models\ItemPortafolio;
use App\Models\Usuario;

class ItemPortafolioPolicy
{
    /** Solo el barbero dueño de la foto (o el admin) puede borrarla. */
    public function delete(Usuario $user, ItemPortafolio $item): bool
    {
        return $user->isAdmin() || ($user->isBarber() && $user->barber?->id === $item->barbero_id);
    }
}
