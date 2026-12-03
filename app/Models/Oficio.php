<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tipo', 'folio', 'numero_externo', 'estacion_id', 'asunto', 'remitente', 'destinatario',
    'fecha_oficio', 'fecha_recepcion', 'fecha_limite', 'estado', 'responde_a_id',
    'adjunto_ruta', 'adjunto_nombre', 'adjunto_tamano', 'creado_por',
])]
class Oficio extends Model
{
    use SoftDeletes;

    public const EMITIDO = 'emitido';

    public const RECIBIDO = 'recibido';

    public const REGISTRADO = 'registrado';

    public const EN_ATENCION = 'en_atencion';

    public const ATENDIDO = 'atendido';

    public const ESTADOS = [self::REGISTRADO, self::EN_ATENCION, self::ATENDIDO];

    protected function casts(): array
    {
        return [
            'fecha_oficio' => 'date',
            'fecha_recepcion' => 'date',
            'fecha_limite' => 'date',
        ];
    }

    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class);
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function respondeA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'responde_a_id');
    }

    /** Oficios que el usuario puede ver (zona, su estacion o los que le turnaron); lo ajeno es 404. */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(\App\Support\Roles::ZONA)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->whereHas('turnos', fn ($t) => $t->where('user_id', $user->id));

            if ($user->hasRole(\App\Support\Roles::ESTACION) && $user->estacion_id !== null) {
                $q->orWhere('estacion_id', $user->estacion_id);
            }
        });
    }

    public function turnos(): HasMany
    {
        return $this->hasMany(OficioTurno::class);
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(OficioAviso::class);
    }

    public function scopeVencidos(Builder $query): Builder
    {
        return $query->whereNotNull('fecha_limite')
            ->where('estado', '!=', self::ATENDIDO)
            ->whereDate('fecha_limite', '<', today());
    }

    public function estaVencido(): bool
    {
        return $this->fecha_limite !== null
            && $this->estado !== self::ATENDIDO
            && $this->fecha_limite->lt(today());
    }
}
