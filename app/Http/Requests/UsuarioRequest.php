<?php

namespace App\Http\Requests;

use App\Models\Rol;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    /** Con {usuario} en la ruta es una edición; sin él, un alta. */
    public function authorize(): bool
    {
        $objetivo = $this->route('usuario');

        return $objetivo instanceof User
            ? $this->user()->can('update', $objetivo)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $cambios = ['email' => mb_strtolower(trim((string) $this->input('email')))];

        // El administrador solo da de alta gestores, sin importar lo que llegue en el formulario.
        if (! $this->route('usuario') && ! $this->user()->tieneRol(Rol::SUPERADMINISTRADOR)) {
            $cambios['rol'] = Rol::GESTOR;
        }

        $this->merge($cambios);
    }

    public function rules(): array
    {
        $objetivo   = $this->route('usuario');
        $esEdicion  = $objetivo instanceof User;
        $esSuper    = $this->user()->tieneRol(Rol::SUPERADMINISTRADOR);
        $rolFinal   = $esEdicion ? $objetivo->rol?->slug : $this->input('rol');

        return [
            'nombre' => ['required', 'string', 'max:255'],
            'email'  => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($objetivo)],
            // El rol solo se elige al dar de alta; después no cambia.
            'rol'    => $esEdicion ? ['prohibited'] : ['required', Rule::in([Rol::ADMINISTRADOR, Rol::GESTOR])],
            'administrador_id' => [
                Rule::requiredIf($esSuper && $rolFinal === Rol::GESTOR),
                'nullable',
                function (string $atributo, mixed $valor, Closure $fallar) use ($objetivo) {
                    // Un administrador activo con cuenta ya activada; o el que el gestor ya tenía asignado.
                    $existe = User::query()
                        ->whereKey($valor)
                        ->whereHas('rol', fn ($q) => $q->where('slug', Rol::ADMINISTRADOR))
                        ->where(fn ($q) => $q
                            ->where(fn ($q) => $q->where('activo', true)->whereNotNull('activado_at'))
                            ->orWhere('id', $objetivo?->creado_por))
                        ->exists();

                    if (! $existe) {
                        $fallar('Selecciona un administrador válido y activo.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'                => 'Escribe el nombre de la persona.',
            'nombre.max'                     => 'El nombre no puede pasar de 255 caracteres.',
            'email.required'                 => 'Escribe el correo electrónico.',
            'email.email'                    => 'Escribe un correo válido, por ejemplo nombre@dominio.com.',
            'email.max'                      => 'El correo no puede pasar de 255 caracteres.',
            'email.unique'                   => 'Ya existe una cuenta con ese correo.',
            'rol.required'                   => 'Selecciona el rol de la cuenta.',
            'rol.in'                         => 'El rol seleccionado no es válido.',
            'rol.prohibited'                 => 'El rol de una cuenta no se puede cambiar.',
            'administrador_id.required'      => 'Selecciona el administrador al que pertenecerá el gestor.',
        ];
    }
}
