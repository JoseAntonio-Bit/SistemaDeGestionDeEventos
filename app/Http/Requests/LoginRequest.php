<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Escribe tu correo electrónico.',
            'email.email'       => 'Escribe un correo válido, por ejemplo nombre@dominio.com.',
            'password.required' => 'Escribe tu contraseña.',
        ];
    }
}
