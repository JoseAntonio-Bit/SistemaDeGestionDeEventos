<?php

namespace App\Http\Requests;

use App\Models\Pago;
use Illuminate\Foundation\Http\FormRequest;

class PagoAnulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pago = $this->route('pago');

        return $pago instanceof Pago && $this->user()->can('anular', $pago);
    }

    public function rules(): array
    {
        return [
            'motivo_anulacion' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo_anulacion.required' => 'Explica por qué se anula el pago (queda en la bitácora).',
            'motivo_anulacion.min'      => 'El motivo debe tener al menos 5 caracteres.',
            'motivo_anulacion.max'      => 'El motivo no puede pasar de 500 caracteres.',
        ];
    }
}
