<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Oficio;
use App\Models\User;
use App\Support\Roles;

/**
 * Jefatura gestiona todo; Edificio ve todo; Estacion ve y registra solo los de su estacion;
 * Personal ve solo los oficios que le turnaron. Lo ajeno responde 404, no 403.
 */
class OficioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(Roles::TODOS);
    }

    public function view(User $user, Oficio $oficio): bool
    {
        if ($user->hasAnyRole(Roles::ZONA)) {
            return true;
        }

        if ($user->hasRole(Roles::ESTACION) && $user->estacion_id !== null && $user->estacion_id === $oficio->estacion_id) {
            return true;
        }

        return $oficio->turnos()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([...Roles::JEFATURA, Roles::ESTACION]);
    }

    /** Cambiar estado y turnar: jefatura o la estacion duena del oficio (no quien solo recibio un turno). */
    public function update(User $user, Oficio $oficio): bool
    {
        if ($user->hasAnyRole(Roles::JEFATURA)) {
            return true;
        }

        return $user->hasRole(Roles::ESTACION) && $user->estacion_id !== null && $user->estacion_id === $oficio->estacion_id;
    }

    public function delete(User $user, Oficio $oficio): bool
    {
        return $user->hasAnyRole(Roles::JEFATURA);
    }
}
