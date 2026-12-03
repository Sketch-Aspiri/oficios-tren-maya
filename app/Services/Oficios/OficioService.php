<?php

declare(strict_types=1);

namespace App\Services\Oficios;

use App\Models\Estacion;
use App\Models\Oficio;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OficioService
{
    public function __construct(private readonly FolioService $folios) {}

    /** @param array<string, mixed> $datos datos validados */
    public function registrar(array $datos, ?int $estacionId, User $autor, ?UploadedFile $adjunto = null): Oficio
    {
        return DB::transaction(function () use ($datos, $estacionId, $autor, $adjunto): Oficio {
            $emitido = $datos['tipo'] === Oficio::EMITIDO;
            $estacion = $estacionId !== null ? Estacion::findOrFail($estacionId) : null;

            $oficio = new Oficio([
                'tipo' => $datos['tipo'],
                'estacion_id' => $estacionId,
                'asunto' => $datos['asunto'],
                'remitente' => $datos['remitente'] ?? null,
                'destinatario' => $datos['destinatario'] ?? null,
                'numero_externo' => $emitido ? null : ($datos['numero_externo'] ?? null),
                'fecha_oficio' => $datos['fecha_oficio'],
                'fecha_recepcion' => $datos['fecha_recepcion'] ?? null,
                'fecha_limite' => $datos['fecha_limite'] ?? null,
                'responde_a_id' => $datos['responde_a_id'] ?? null,
                'estado' => Oficio::REGISTRADO,
                'creado_por' => $autor->id,
            ]);

            if ($emitido) {
                $oficio->folio = $this->folios->siguiente($estacion, (int) date('Y', strtotime((string) $datos['fecha_oficio'])));
            }

            if ($adjunto !== null) {
                $ext = strtolower($adjunto->getClientOriginalExtension());
                $ruta = $adjunto->storeAs(
                    config('oficios.adjuntos.carpeta').'/'.date('Y/m'),
                    bin2hex(random_bytes(16)).'.'.$ext,
                    config('oficios.adjuntos.disco'),
                );
                $oficio->adjunto_ruta = $ruta;
                $oficio->adjunto_nombre = mb_substr($adjunto->getClientOriginalName(), 0, 250);
                $oficio->adjunto_tamano = $adjunto->getSize();
            }

            $oficio->save();

            return $oficio;
        });
    }

    public function cambiarEstado(Oficio $oficio, string $estado): void
    {
        $oficio->update(['estado' => $estado]);
    }

    public function eliminar(Oficio $oficio): void
    {
        $oficio->delete(); // soft delete; el archivo se conserva
    }

    public function disco(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('oficios.adjuntos.disco'));
    }
}
