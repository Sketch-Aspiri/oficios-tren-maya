<?php

declare(strict_types=1);

namespace App\Services\Oficios;

use App\Models\Estacion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Folio consecutivo por serie y anio. El consecutivo se toma dentro de una transaccion con bloqueo de fila:
 * dos capturas simultaneas nunca reciben el mismo numero.
 *
 * Estacion: `T.M.M./RR.HH./23PMO/00340/2026`. Zona (sin estacion): `TM/UAI/CGGIF/DGTZO/00012/2026`.
 */
class FolioService
{
    /** Genera y reserva el siguiente folio. Debe llamarse dentro de la transaccion que guarda el oficio. */
    public function siguiente(?Estacion $estacion, ?int $anio = null): string
    {
        $anio ??= (int) now()->year;
        [$serie, $prefijo] = $this->serie($estacion);

        return DB::transaction(function () use ($serie, $prefijo, $anio): string {
            DB::table('oficio_folios')->insertOrIgnore([
                'serie' => $serie, 'anio' => $anio, 'ultimo' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $fila = DB::table('oficio_folios')
                ->where('serie', $serie)->where('anio', $anio)
                ->lockForUpdate()->first();

            $numero = $fila->ultimo + 1;

            DB::table('oficio_folios')->where('id', $fila->id)
                ->update(['ultimo' => $numero, 'updated_at' => now()]);

            return $prefijo.str_pad((string) $numero, (int) config('oficios.folio.digitos'), '0', STR_PAD_LEFT).'/'.$anio;
        });
    }

    /** Pone el contador en un valor (para continuar la numeracion historica). */
    public function fijarUltimo(?Estacion $estacion, int $anio, int $ultimo): void
    {
        [$serie] = $this->serie($estacion);

        DB::table('oficio_folios')->updateOrInsert(
            ['serie' => $serie, 'anio' => $anio],
            ['ultimo' => $ultimo, 'updated_at' => now(), 'created_at' => now()],
        );
    }

    /** @return array{0: string, 1: string} [clave de serie, prefijo del folio] */
    private function serie(?Estacion $estacion): array
    {
        if ($estacion === null) {
            $prefijo = (string) config('oficios.folio.zona_prefijo');

            return ['zona', $prefijo];
        }

        if (blank($estacion->clave)) {
            throw new InvalidArgumentException("La estación {$estacion->nombre} no tiene clave de folio.");
        }

        return ['estacion:'.$estacion->clave, config('oficios.folio.estacion_prefijo').$estacion->clave.'/'];
    }
}
