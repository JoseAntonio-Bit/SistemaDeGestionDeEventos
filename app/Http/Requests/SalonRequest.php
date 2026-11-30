<?php

namespace App\Http\Requests;

use App\Models\Salon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalonRequest extends FormRequest
{
    /** Con {salon} en la ruta es una edición; sin él, un alta. */
    public function authorize(): bool
    {
        $salon = $this->route('salon');

        return $salon instanceof Salon
            ? $this->user()->can('update', $salon)
            : $this->user()->can('create', Salon::class);
    }

    public function rules(): array
    {
        return [
            'nombre'         => ['required', 'string', 'max:255', Rule::unique('salones', 'nombre')->ignore($this->route('salon'))],
            'capacidad'      => ['required', 'integer', 'min:1', 'max:100000'],
            'direccion'      => ['nullable', 'string', 'max:255'],
            'descripcion'    => ['nullable', 'string', 'max:2000'],
            'margen_minutos' => ['required', 'integer', 'min:0', 'max:720'],
            'activo'         => ['required', 'boolean'],
            // Solo imágenes rasterizadas (nada de SVG, que puede llevar scripts).
            'imagen'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'quitar_imagen'  => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'         => 'Escribe el nombre del salón.',
            'nombre.max'              => 'El nombre no puede pasar de 255 caracteres.',
            'nombre.unique'           => 'Ya existe un salón con ese nombre.',
            'capacidad.required'      => 'Indica la capacidad del salón.',
            'capacidad.integer'       => 'La capacidad debe ser un número entero.',
            'capacidad.min'           => 'La capacidad debe ser de al menos 1 persona.',
            'capacidad.max'           => 'La capacidad es demasiado grande.',
            'direccion.max'           => 'La dirección no puede pasar de 255 caracteres.',
            'descripcion.max'         => 'La descripción no puede pasar de 2000 caracteres.',
            'margen_minutos.required' => 'Indica el margen entre eventos (puede ser 0).',
            'margen_minutos.integer'  => 'El margen debe ser un número entero de minutos.',
            'margen_minutos.min'      => 'El margen no puede ser negativo.',
            'margen_minutos.max'      => 'El margen no puede pasar de 720 minutos (12 horas).',
            'imagen.image'            => 'El archivo debe ser una imagen.',
            'imagen.mimes'            => 'La imagen debe ser JPG, PNG o WEBP.',
            'imagen.max'              => 'La imagen no puede pesar más de 2 MB.',
            'imagen.uploaded'         => 'No se pudo subir la imagen. Verifica que pese menos de 2 MB.',
        ];
    }
}
