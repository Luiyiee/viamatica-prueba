<?php

namespace App\Policies;

use App\Models\User;

/**
 * Reglas de autorizacion sobre usuarios (permisos por rol y por dueno).
 * Laravel la descubre automaticamente: App\Models\User -> App\Policies\UserPolicy.
 *
 * $actor  = quien hace la accion.
 * $target = sobre quien se hace.
 */
class UserPolicy
{
    /** Listar usuarios: solo admin. */
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Ver un usuario: el admin, o uno mismo. */
    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    /** Crear usuarios: solo admin. */
    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /** Editar: uno puede editarse a si mismo; el admin edita a NO-admins. */
    public function update(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return true;
        }
        // No se permite modificar a otros administradores.
        return $actor->isAdmin() && ! $target->isAdmin();
    }

    /** Eliminar: admin, pero no a si mismo ni a otro admin. */
    public function delete(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id && ! $target->isAdmin();
    }

    /** Acciones administrativas (desbloquear, cambiar estado) sobre no-admins. */
    public function manage(User $actor, User $target): bool
    {
        return $actor->isAdmin() && ! $target->isAdmin();
    }
}
