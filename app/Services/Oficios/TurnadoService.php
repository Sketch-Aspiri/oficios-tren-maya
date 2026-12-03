<?php

declare(strict_types=1);

namespace App\Services\Oficios;

use App\Models\Oficio;
use App\Models\OficioTurno;
use App\Models\User;
use App\Notifications\AvisoOficio;
use Illuminate\Support\Facades\DB;

class TurnadoService
{
    /**
     * Turna el oficio a uno o varios usuarios (los ya turnados se omiten) y los avisa.
     *
     * @param  list<int>  $userIds
     * @return int cuantos turnos nuevos se crearon
     */
    public function turnar(Oficio $oficio, array $userIds, ?string $instrucciones, User $por): int
    {
        $nuevos = DB::transaction(function () use ($oficio, $userIds, $instrucciones, $por) {
            $existentes = $oficio->turnos()->pluck('user_id')->all();
            $nuevos = [];

            foreach (array_diff(array_unique($userIds), $existentes) as $id) {
                $nuevos[] = $oficio->turnos()->create([
                    'user_id' => $id, 'turnado_por' => $por->id, 'instrucciones' => $instrucciones,
                ]);
            }

            if ($nuevos !== [] && $oficio->estado === Oficio::REGISTRADO) {
                $oficio->update(['estado' => Oficio::EN_ATENCION]);
            }

            return $nuevos;
        });

        foreach ($nuevos as $turno) {
            $turno->usuario->notify(new AvisoOficio($oficio, AvisoOficio::TURNADO));
        }

        return count($nuevos);
    }

    /** El usuario marca su turno como atendido; si todos atendieron, el oficio queda atendido. */
    public function atender(OficioTurno $turno): void
    {
        DB::transaction(function () use ($turno) {
            $turno->update(['atendido_en' => now()]);

            $oficio = $turno->oficio;

            if (! $oficio->turnos()->whereNull('atendido_en')->exists()) {
                $oficio->update(['estado' => Oficio::ATENDIDO]);
            }
        });
    }

    /** Usuarios a los que el autor puede turnar: toda la jefatura ve a todos; Estacion solo a su estacion. */
    public function candidatos(Oficio $oficio, User $autor)
    {
        $q = User::query()->where('activo', true)->orderBy('name');

        if (! $autor->hasAnyRole(\App\Support\Roles::JEFATURA)) {
            $q->where('estacion_id', $autor->estacion_id);
        }

        return $q->get(['id', 'name']);
    }
}
