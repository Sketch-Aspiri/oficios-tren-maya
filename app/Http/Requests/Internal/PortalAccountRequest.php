<?php

declare(strict_types=1);

namespace App\Http\Requests\Internal;

use App\Models\Estacion;
use App\Support\Roles;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta de una cuenta aprobada en el portal. La firma del puente ya autentico la llamada. */
class PortalAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'portal_user_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:strict', 'max:255'],
            'password_hash' => ['required', 'string', 'regex:/^\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{53}$/D'],
            'role' => ['required', 'string', Rule::in(array_keys(Roles::CLAVES))],
            'estacion_id' => ['nullable', 'integer', 'exists:estaciones,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            if ($this->input('role') === 'estacion' && ! Estacion::whereKey($this->input('estacion_id'))->exists()) {
                $v->errors()->add('estacion_id', 'El rol Estación requiere una estación.');
            }
        });
    }
}
