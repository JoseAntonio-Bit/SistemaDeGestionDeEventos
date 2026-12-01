<?php

namespace App\Http\Requests;

use App\Rules\ContrasenaSegura;
use Illuminate\Foundation\Http\FormRequest;

class ContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la autorización es el propio enlace de un solo uso
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', 'max:255', new ContrasenaSegura()],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required'  => 'Escribe tu nueva contraseña.',
            'password.confirmed' => 'Las dos contraseñas no coinciden.',
            'password.max'       => 'La contraseña no puede pasar de 255 caracteres.',
        ];
    }
}
