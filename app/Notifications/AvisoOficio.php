<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Oficio;
use Illuminate\Notifications\Notification;

/**
 * Aviso dentro del sistema (canal database). En la fase 3 el mismo evento tambien se manda a Tickets por el puente.
 */
class AvisoOficio extends Notification
{
    public const TURNADO = 'turnado';

    public const POR_VENCER = 'por_vencer';

    public const VENCE_HOY = 'vence_hoy';

    public const VENCIDO = 'vencido';

    public function __construct(public readonly Oficio $oficio, public readonly string $tipo) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $ref = $this->oficio->folio ?? $this->oficio->numero_externo ?? '#'.$this->oficio->id;
        $limite = $this->oficio->fecha_limite?->format('d/m/Y');

        $mensaje = match ($this->tipo) {
            self::TURNADO => "Se te turnó el oficio {$ref}: {$this->oficio->asunto}",
            self::POR_VENCER => "El oficio {$ref} vence el {$limite}",
            self::VENCE_HOY => "El oficio {$ref} vence hoy",
            self::VENCIDO => "El oficio {$ref} está vencido desde el {$limite}",
            default => "Oficio {$ref}",
        };

        return [
            'tipo' => $this->tipo,
            'oficio_id' => $this->oficio->id,
            'mensaje' => $mensaje,
            'url' => route('oficios.show', $this->oficio->id, false),
        ];
    }
}
