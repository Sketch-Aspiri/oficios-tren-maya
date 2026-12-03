<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Oficio;
use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarOficioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Oficio::class) ?? false;
    }

    public function rules(): array
    {
        $recibido = $this->input('tipo') === Oficio::RECIBIDO;
        $ext = implode(',', config('oficios.adjuntos.extensiones'));

        return [
            'tipo' => ['required', Rule::in([Oficio::EMITIDO, Oficio::RECIBIDO])],
            // La estacion solo la elige la jefatura; una cuenta de Estacion siempre usa la suya.
            'estacion_id' => ['nullable', 'integer', 'exists:estaciones,id'],
            'asunto' => ['required', 'string', 'max:300'],
            'numero_externo' => [Rule::requiredIf($recibido), 'nullable', 'string', 'max:120'],
            'remitente' => [Rule::requiredIf($recibido), 'nullable', 'string', 'max:200'],
            'destinatario' => [Rule::requiredIf(! $recibido), 'nullable', 'string', 'max:200'],
            'fecha_oficio' => ['required', 'date'],
            'fecha_recepcion' => ['nullable', 'date', 'after_or_equal:fecha_oficio'],
            'fecha_limite' => ['nullable', 'date', 'after_or_equal:fecha_oficio'],
            'responde_a_id' => ['nullable', 'integer', 'exists:oficios,id'],
            'adjunto' => ['nullable', 'file', 'mimes:'.$ext, 'max:'.config('oficios.adjuntos.max_kb')],
        ];
    }

    /** Estacion efectiva: la propia para una cuenta de Estacion; la elegida (o zona) para jefatura. */
    public function estacionId(): ?int
    {
        $user = $this->user();

        if ($user->hasRole(Roles::ESTACION) && ! $user->hasAnyRole(Roles::JEFATURA)) {
            return $user->estacion_id;
        }

        return $this->filled('estacion_id') ? (int) $this->input('estacion_id') : null;
    }
}
