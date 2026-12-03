<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internal\PortalAccountRequest;
use App\Http\Requests\Internal\PortalAccountUpdateRequest;
use App\Models\User;
use App\Services\Ecosystem\PortalProvisioningService as Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortalAccountController extends Controller
{
    public function store(PortalAccountRequest $request, Servicio $servicio): JsonResponse
    {
        $r = $servicio->provision($request->validated());

        return response()->json($r, $r['estado'] === Servicio::EMAIL_TAKEN ? 409 : 200);
    }

    public function update(PortalAccountUpdateRequest $request, string $portalUserId, Servicio $servicio): JsonResponse
    {
        abort_unless(Str::isUuid($portalUserId), 404);

        $r = $servicio->sync($portalUserId, $request->validated());

        return response()->json($r, match ($r['estado']) {
            Servicio::NOT_FOUND => 404,
            Servicio::LAST_ADMIN => 409,
            default => 200,
        });
    }

    /** Listado para la simulacion de emparejado: nunca contrasenas ni tokens. */
    public function index(Request $request): JsonResponse
    {
        $after = max(0, (int) $request->query('despues', 0));
        $limit = min(500, max(1, (int) $request->query('limite', 500)));

        $users = User::query()->with('roles:id,name')->where('id', '>', $after)
            ->orderBy('id')->limit($limit + 1)->get(['id', 'email', 'name', 'activo', 'portal_user_id']);
        $page = $users->take($limit);

        return response()->json([
            'cuentas' => $page->map(fn (User $u): array => [
                'email' => mb_strtolower((string) $u->email),
                'nombre' => $u->name,
                'estado' => $u->activo ? 'activo' : 'inactivo',
                'rol' => $u->roles->first()?->name,
                'vinculada' => false,
                'emparejada' => $u->portal_user_id !== null,
            ])->values()->all(),
            'siguiente' => $users->count() > $limit ? $page->last()->id : null,
        ]);
    }
}
