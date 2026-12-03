<?php

declare(strict_types=1);

namespace App\Services\Ecosystem;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\DB;

/**
 * Crea y mantiene las cuentas que el portal aprobo. La autoridad es la aprobacion del portal y la firma del puente.
 * Nunca toca una cuenta existente con ese correo (el correo no esta verificado: emparejar por correo dejaria entrar
 * a la cuenta de otra persona). La contrasena llega como hash bcrypt y se guarda tal cual.
 */
final class PortalProvisioningService
{
    public const CREATED = 'creada';

    public const ALREADY = 'ya_aprovisionada';

    public const EMAIL_TAKEN = 'correo_existente';

    public const UPDATED = 'actualizada';

    public const NOT_FOUND = 'no_encontrada';

    public const LAST_ADMIN = 'ultimo_administrador';

    /** @param array<string, mixed> $data @return array{estado: string, user_id?: int} */
    public function provision(array $data): array
    {
        $email = mb_strtolower((string) $data['email']);

        return DB::transaction(function () use ($data, $email): array {
            $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

            if ($existing !== null) {
                return $existing->portal_user_id === $data['portal_user_id']
                    ? ['estado' => self::ALREADY, 'user_id' => $existing->id]
                    : ['estado' => self::EMAIL_TAKEN];
            }

            $user = new User(['name' => trim((string) $data['name']), 'email' => $email, 'password' => bin2hex(random_bytes(16))]);
            $user->forceFill([
                'portal_user_id' => $data['portal_user_id'],
                'estacion_id' => $data['estacion_id'] ?? null,
                'activo' => true,
                'email_verified_at' => now(),
            ])->save();

            // El cast `hashed` volveria a cifrar un hash ya cifrado: se escribe tal cual llego.
            DB::table('users')->where('id', $user->id)->update(['password' => $data['password_hash']]);

            $user->assignRole(Roles::CLAVES[$data['role']]);

            return ['estado' => self::CREATED, 'user_id' => $user->id];
        });
    }

    /** Estado y/o rol y estacion de una cuenta ya emparejada. @param array<string, mixed> $data @return array{estado: string} */
    public function sync(string $portalUserId, array $data): array
    {
        return DB::transaction(function () use ($portalUserId, $data): array {
            $user = User::query()->where('portal_user_id', $portalUserId)->lockForUpdate()->first();

            if ($user === null) {
                return ['estado' => self::NOT_FOUND];
            }

            $activo = array_key_exists('estado', $data) ? $data['estado'] === 'activo' : $user->activo;
            $rol = isset($data['role']) ? Roles::CLAVES[$data['role']] : $user->getRoleNames()->first();

            // No dejar al sistema sin ninguna cuenta de jefatura activa.
            $eraJefatura = $user->activo && $user->hasAnyRole(Roles::JEFATURA);
            $seraJefatura = $activo && in_array($rol, Roles::JEFATURA, true);

            if ($eraJefatura && ! $seraJefatura && ! $this->otraJefaturaActiva($user)) {
                return ['estado' => self::LAST_ADMIN];
            }

            $user->forceFill(['activo' => $activo]);

            if (array_key_exists('estacion_id', $data)) {
                $user->estacion_id = $data['estacion_id'];
            }

            $user->save();

            if ($rol !== null && ! $user->hasRole($rol)) {
                $user->syncRoles([$rol]);
            }

            return ['estado' => self::UPDATED];
        });
    }

    private function otraJefaturaActiva(User $excepto): bool
    {
        return User::query()->where('activo', true)->where('id', '!=', $excepto->id)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', Roles::JEFATURA))->exists();
    }
}
