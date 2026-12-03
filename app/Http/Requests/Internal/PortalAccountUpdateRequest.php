<?php

declare(strict_types=1);

namespace App\Http\Requests\Internal;

use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortalAccountUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['sometimes', Rule::in(['activo', 'inactivo'])],
            'role' => ['sometimes', 'string', Rule::in(array_keys(Roles::CLAVES))],
            'estacion_id' => ['sometimes', 'nullable', 'integer', 'exists:estaciones,id'],
        ];
    }
}
