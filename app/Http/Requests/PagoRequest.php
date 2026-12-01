<?php

namespace App\Http\Requests;

use App\Models\Evento;
use App\Models\Pago;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PagoRequest extends FormRequest
{
    /** Con {pago} en la ruta es una corrección; con {evento}, un pago nuevo. */
    public function authorize(): bool
    {
        $pago = $this->route('pago');
        if ($pago instanceof Pago) {
            return $this->user()->can('update', $pago);
        }

        $evento = $this->route('evento');

        return $evento instanceof Evento && $this->user()->can('registrarPago', $evento);
    }

    public function rules(): array
    {
        return [
            'monto'      => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'metodo'     => ['required', Rule::in(Pago::METODOS)],
            'fecha_pago' => ['required', 'date', 'before_or_equal:today'],
            'referencia' => ['nullable', 'string', 'max:255'],
            'notas'      => ['nullable', 'string', 'max:1000'],
            // Al corregir un pago es obligatorio explicar por qué; queda en la bitácora.
            'motivo'     => [Rule::requiredIf(fn () => $this->route('pago') instanceof Pago), 'nullable', 'string', 'min:5', 'max:500],
        ];
    }

    public function messages(): array
    {
        return [
            'monto.required'            => 'Escribe cuánto pagó el cliente.',
            'monto.numeric'             => 'El monto debe ser un número, por ejemplo 2500.50.',
            'monto.min'                 => 'El monto debe ser mayor a cero.',
            'monto.max'                 => 'El monto es demasiado grande.',
            'metodo.required'           => 'Selecciona cómo pagó el cliente.',
            'metodo.in'                 => 'El método de pago no es válido.',
            'fecha_pago.required'       => 'Indica la fecha del pago.',
            'fecha_pago.date'           => 'La fecha del pago no es válida.',
            'fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.',
            'referencia.max'            => 'La referencia no puede pasar de 255 caracteres.',
            'notas.max'                 => 'Las notas no pueden pasar de 1000 caracteres.',
            'motivo.required'           => 'Explica por qué se modifica el pago (queda en la bitácora).',
            'motivo.min'                => 'El motivo debe tener al menos 5 caracteres.',
            'motivo.max'                => 'El motivo no puede pasar de 500 caracteres.',
        ];
    }
}
