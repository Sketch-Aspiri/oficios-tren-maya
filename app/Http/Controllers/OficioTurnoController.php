<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Oficio;
use App\Models\OficioTurno;
use App\Models\User;
use App\Services\Oficios\TurnadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OficioTurnoController extends Controller
{
    public function __construct(private readonly TurnadoService $servicio) {}

    public function store(Request $request, int $oficio): RedirectResponse
    {
        $oficio = Oficio::query()->visiblesPara($request->user())->findOrFail($oficio);
        Gate::authorize('update', $oficio);

        $datos = $request->validate([
            'usuarios' => ['required', 'array', 'min:1', 'max:20'],
            'usuarios.*' => ['integer'],
            'instrucciones' => ['nullable', 'string', 'max:1000'],
        ]);

        // Solo se puede turnar a quienes el autor puede ver como candidatos (no se confia en el id recibido).
        $validos = $this->servicio->candidatos($oficio, $request->user())->pluck('id')->all();
        $ids = array_values(array_intersect($datos['usuarios'], $validos));

        abort_if($ids === [], 422, 'Ningún usuario válido seleccionado.');

        $n = $this->servicio->turnar($oficio, $ids, $datos['instrucciones'] ?? null, $request->user());

        return back()->with('status', $n > 0 ? "Turnado a {$n} persona(s)." : 'Ya estaba turnado a esas personas.');
    }

    /** Solo el dueño del turno lo marca como atendido; lo ajeno es 404. */
    public function atender(Request $request, int $oficio, int $turno): RedirectResponse
    {
        $turno = OficioTurno::query()->where('oficio_id', $oficio)
            ->where('user_id', $request->user()->id)->findOrFail($turno);

        $this->servicio->atender($turno);

        return back()->with('status', 'Marcado como atendido.');
    }
}
