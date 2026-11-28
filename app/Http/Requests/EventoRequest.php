<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Salon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventoRequest extends FormRequest
{
    /** Con {evento} en la ruta es una edición; sin él, una creación. */
    public function authorize(): bool
    {
        $evento = $this->route('evento');

        return $evento instanceof Evento
            ? $this->user()->can('update', $evento)
            : $this->user()->can('create', Evento::class);
    }

    public function rules(): array
    {
        return [
            'nombre'           => ['required', 'string', 'max:255'],
            'cliente_id'       => ['required', function (string $atributo, mixed $valor, Closure $fallar) {
                if ($valor === 'nuevo') {
                    return;
                }
                $ids = $this->user()->idsVisibles();
                $existe = Cliente::query()
                    ->whereKey($valor)
                    ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
                    ->exists();
                if (! $existe) {
                    $fallar('Selecciona un cliente válido.');
                }
            }],
            'cliente_nombre'   => ['required_if:cliente_id,nuevo', 'nullable', 'string', 'max:255'],
            'cliente_email'    => ['nullable', 'email', 'max:255'],
            'cliente_telefono' => ['nullable', 'string', 'max:30'],
            'fecha_inicio'     => ['required', 'date'],
            'fecha_fin'        => ['required', 'date', 'after:fecha_inicio'],
            // Un salón registrado, o "externo" (en cuyo caso se escribe el lugar y no se valida disponibilidad).
            'salon_id'         => ['required', function (string $atributo, mixed $valor, Closure $fallar) {
                if ($valor === 'externo') {
                    return;
                }
                $actual = $this->route('evento')?->salon_id;   // un evento puede conservar su salón aunque se haya desactivado
                $existe = Salon::query()
                    ->whereKey($valor)
                    ->where(fn ($q) => $q->where('activo', true)->orWhere('id', $actual))
                    ->exists();
                if (! $existe) {
                    $fallar('Selecciona un salón válido o «Lugar externo».');
                }
            }],
            'lugar'            => ['required_if:salon_id,externo', 'nullable', 'string', 'max:255'],
            'descripcion'      => ['nullable', 'string', 'max:2000'],
            'estado'           => ['required', Rule::in(Evento::ESTADOS)],
            'costo_total'      => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'            => 'Escribe el nombre del evento.',
            'nombre.max'                 => 'El nombre no puede pasar de 255 caracteres.',
            'cliente_id.required'        => 'Selecciona un cliente o registra uno nuevo.',
            'cliente_nombre.required_if' => 'Escribe el nombre del cliente nuevo.',
            'cliente_email.email'        => 'Escribe un correo válido para el cliente.',
            'cliente_telefono.max'       => 'El teléfono no puede pasar de 30 caracteres.',
            'fecha_inicio.required'      => 'Indica cuándo empieza el evento.',
            'fecha_inicio.date'          => 'La fecha de inicio no es válida.',
            'fecha_fin.required'         => 'Indica a qué hora termina el evento.',
            'fecha_fin.date'             => 'La fecha de fin no es válida.',
            'fecha_fin.after'            => 'El fin del evento debe ser después del inicio.',
            'salon_id.required'          => 'Selecciona un salón o «Lugar externo».',
            'lugar.required_if'          => 'Escribe dónde será el evento.',
            'lugar.max'                  => 'El lugar no puede pasar de 255 caracteres.',
            'descripcion.max'            => 'La descripción no puede pasar de 2000 caracteres.',
            'estado.required'            => 'Selecciona el estado del evento.',
            'estado.in'                  => 'El estado seleccionado no es válido.',
            'costo_total.required'       => 'Escribe el costo total del evento.',
            'costo_total.numeric'        => 'El costo debe ser un número, por ejemplo 15000.50.',
            'costo_total.min'            => 'El costo no puede ser negativo.',
            'costo_total.max'            => 'El costo es demasiado grande.',
        ];
    }
}
