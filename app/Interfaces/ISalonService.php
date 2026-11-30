<?php

namespace App\Interfaces;

use App\Models\Salon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface ISalonService
{
    /** Salones activos (id y nombre), ordenados por nombre. Los usan los formularios de eventos y la agenda. */
    public function activos(): Collection;

    /** Todos los salones (activos o no) con la cantidad de eventos asociados, incluidos los eliminados. */
    public function listar(int $porPagina = 12): LengthAwarePaginator;

    public function crear(array $datos, ?UploadedFile $imagen = null): Salon;

    /** Con $imagen reemplaza la foto; con $quitarImagen la elimina (si no se sube otra). */
    public function actualizar(Salon $salon, array $datos, ?UploadedFile $imagen = null, bool $quitarImagen = false): Salon;

    /**
     * @throws \Illuminate\Validation\ValidationException si el salón tiene eventos asociados
     */
    public function eliminar(Salon $salon): void;
}
