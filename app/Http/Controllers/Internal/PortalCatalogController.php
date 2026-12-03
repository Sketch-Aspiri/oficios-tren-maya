<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Estacion;
use App\Support\Roles;
use Illuminate\Http\JsonResponse;

/** Catalogo que el portal muestra al aprobar una cuenta: roles y estaciones. Sin datos de usuarios. */
class PortalCatalogController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'sistema' => 'oficios',
            'roles' => collect(Roles::CLAVES)->map(fn (string $nombre, string $clave): array => [
                'clave' => $clave,
                'nombre' => $nombre,
                'requiere_estacion' => $nombre === Roles::ESTACION,
            ])->values()->all(),
            'estaciones' => Estacion::orderBy('nombre')->get(['id', 'nombre'])
                ->map(fn (Estacion $e): array => ['id' => $e->id, 'nombre' => $e->nombre])->all(),
            'areas' => [],
        ]);
    }
}
