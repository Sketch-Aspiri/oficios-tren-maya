<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Oficio;
use App\Models\User;
use App\Support\Roles;

/**
 * Jefatura gestiona todo; Edificio ve todo; Estacion ve y registra solo los de su estacion;
 * Personal no ve oficios (el turnado llega en la fase 2). Lo ajeno responde 404, no 403.
 */
class OficioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([...Roles::ZONA, Roles::ESTACION]);
    }

    public function view(User $user, Oficio $oficio): bool
    {
        if ($user->hasAnyRole(Roles::ZONA)) {
            return true;
        }

        return $user->hasRole(Roles::ESTACION)
            && $user->estacion_id !== null
            && $user->estacion_id === $oficio->estacion_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([...Roles::JEFATURA, Roles::ESTACION]);
    }

    public function update(User $user, Oficio $oficio): bool
    {
        return $this->create($user) && $this->view($user, $oficio);
    }

    public function delete(User $user, Oficio $oficio): bool
    {
        return $user->hasAnyRole(Roles::JEFATURA);
    }
}
