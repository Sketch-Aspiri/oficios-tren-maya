<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\GuardarOficioRequest;
use App\Models\Estacion;
use App\Models\Oficio;
use App\Services\Oficios\OficioService;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OficioController extends Controller
{
    public function __construct(private readonly OficioService $servicio) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Oficio::class);

        $consulta = Oficio::query()->visiblesPara($request->user())->with('estacion')
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->string('estado')->toString()))
            ->when($request->boolean('vencidos'), fn ($q) => $q->vencidos())
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')->toString()).'%';
                $q->where(fn ($w) => $w->where('asunto', 'like', $t)->orWhere('folio', 'like', $t)
                    ->orWhere('numero_externo', 'like', $t));
            })
            ->orderByDesc('fecha_oficio')->orderByDesc('id');

        return view('oficios.index', ['oficios' => $consulta->paginate(20)->withQueryString()]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Oficio::class);

        return view('oficios.create', [
            'estaciones' => Estacion::orderBy('nombre')->get(),
            'jefatura' => $request->user()->hasAnyRole(Roles::JEFATURA),
            'tipo' => $request->input('tipo') === Oficio::RECIBIDO ? Oficio::RECIBIDO : Oficio::EMITIDO,
        ]);
    }

    public function store(GuardarOficioRequest $request): RedirectResponse
    {
        $estacionId = $request->estacionId();

        if ($estacionId !== null && Estacion::whereKey($estacionId)->whereNull('clave')->exists()
            && $request->input('tipo') === Oficio::EMITIDO) {
            return back()->withInput()->withErrors(['estacion_id' => 'La estación no tiene clave de folio configurada.']);
        }

        $oficio = $this->servicio->registrar(
            $request->safe()->except('adjunto'), $estacionId, $request->user(), $request->file('adjunto'),
        );

        return redirect()->route('oficios.show', $oficio)->with('status', 'Oficio registrado.');
    }

    public function show(Request $request, int $oficio)
    {
        $oficio = Oficio::query()->visiblesPara($request->user())->with(['estacion', 'creador', 'respondeA'])->findOrFail($oficio);

        $candidatos = $request->user()->can('update', $oficio)
            ? app(\App\Services\Oficios\TurnadoService::class)->candidatos($oficio, $request->user())
            : collect();

        return view('oficios.show', ['oficio' => $oficio, 'candidatos' => $candidatos]);
    }

    public function estado(Request $request, int $oficio): RedirectResponse
    {
        $oficio = Oficio::query()->visiblesPara($request->user())->findOrFail($oficio);
        Gate::authorize('update', $oficio);

        $datos = $request->validate(['estado' => ['required', Rule::in(Oficio::ESTADOS)]]);
        $this->servicio->cambiarEstado($oficio, $datos['estado']);

        return back()->with('status', 'Estado actualizado.');
    }

    public function descargar(Request $request, int $oficio): StreamedResponse
    {
        $oficio = Oficio::query()->visiblesPara($request->user())->findOrFail($oficio);
        abort_if($oficio->adjunto_ruta === null || ! $this->servicio->disco()->exists($oficio->adjunto_ruta), 404);

        return $this->servicio->disco()->download($oficio->adjunto_ruta, $oficio->adjunto_nombre);
    }

    public function destroy(Request $request, int $oficio): RedirectResponse
    {
        $oficio = Oficio::query()->visiblesPara($request->user())->findOrFail($oficio);
        Gate::authorize('delete', $oficio);

        $this->servicio->eliminar($oficio);

        return redirect()->route('oficios.index')->with('status', 'Oficio eliminado.');
    }
}
