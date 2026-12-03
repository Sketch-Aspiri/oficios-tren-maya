<?php

declare(strict_types=1);

namespace App\Services\Oficios;

use App\Models\Oficio;
use App\Models\User;
use App\Notifications\AvisoOficio;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Avisos de fecha limite: a los 3 dias (por_vencer), el dia (vence_hoy) y el primer dia vencido (vencido).
 * Cada aviso se manda una sola vez por oficio y tipo (tabla oficio_avisos). Avisa a los turnados y a quien lo registro.
 */
class VencimientosService
{
    public const DIAS_ANTES = 3;

    /**
     * @return list<array{oficio: Oficio, tipo: string, destinatarios: int}> lo que se avisó (o se avisaría)
     */
    public function procesar(?CarbonInterface $hoy = null, bool $simular = false): array
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $resultado = [];

        $candidatos = Oficio::query()->with('turnos')
            ->whereNotNull('fecha_limite')->where('estado', '!=', Oficio::ATENDIDO)
            ->whereDate('fecha_limite', '<=', $hoy->copy()->addDays(self::DIAS_ANTES))
            ->get();

        foreach ($candidatos as $oficio) {
            $tipo = $this->tipo($oficio, $hoy);

            if ($tipo === null || $oficio->avisos()->where('tipo', $tipo)->exists()) {
                continue;
            }

            $destinatarios = $this->destinatarios($oficio);
            $resultado[] = ['oficio' => $oficio, 'tipo' => $tipo, 'destinatarios' => $destinatarios->count()];

            if ($simular) {
                continue;
            }

            $oficio->avisos()->create(['tipo' => $tipo, 'fecha' => $hoy->toDateString()]);

            foreach ($destinatarios as $user) {
                $user->notify(new AvisoOficio($oficio, $tipo));
            }
        }

        return $resultado;
    }

    private function tipo(Oficio $oficio, CarbonInterface $hoy): ?string
    {
        $dias = (int) $hoy->diffInDays($oficio->fecha_limite->startOfDay(), false);

        return match (true) {
            $dias < 0 => AvisoOficio::VENCIDO,
            $dias === 0 => AvisoOficio::VENCE_HOY,
            $dias <= self::DIAS_ANTES => AvisoOficio::POR_VENCER,
            default => null,
        };
    }

    /** @return Collection<int, User> turnados pendientes y quien registro el oficio, sin repetir y solo activos */
    private function destinatarios(Oficio $oficio): Collection
    {
        $ids = $oficio->turnos->whereNull('atendido_en')->pluck('user_id')->push($oficio->creado_por)->filter()->unique();

        return User::whereIn('id', $ids)->where('activo', true)->get();
    }
}
