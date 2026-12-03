<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['oficio_id', 'user_id', 'turnado_por', 'instrucciones', 'atendido_en'])]
class OficioTurno extends Model
{
    protected function casts(): array
    {
        return ['atendido_en' => 'datetime'];
    }

    public function oficio(): BelongsTo
    {
        return $this->belongsTo(Oficio::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function turnador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'turnado_por');
    }
}
