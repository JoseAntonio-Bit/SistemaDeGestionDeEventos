<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Interfaces\ISalonService;
use App\Models\Bitacora;
use App\Models\Salon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class SalonService implements ISalonService
{
    public function __construct(private readonly IAuditoriaService $auditoria)
    {
    }

    public function activos(): Collection
    {
        return Salon::query()->activos()->orderBy('nombre')->get(['id', 'nombre']);
    }

    public function listar(int $porPagina = 12): LengthAwarePaginator
    {
        return Salon::query()
            // withTrashed: la llave foránea también cuenta los eventos eliminados (borrado lógico)
            ->withCount(['eventos' => fn ($q) => $q->withTrashed()])
            ->orderBy('nombre')
            ->paginate($porPagina);
    }

    public function crear(array $datos, ?UploadedFile $imagen = null): Salon
    {
        $archivo = $imagen ? $this->guardarImagen($imagen) : null;

        try {
            return DB::transaction(function () use ($datos, $archivo) {
                $salon = Salon::create($this->campos($datos) + ['imagen' => $archivo]);

                $this->auditoria->registrar(
                    accion: 'salon.creado',
                    descripcion: "Salón «{$salon->nombre}» creado",
                    entidadTipo: 'salon',
                    entidadId: $salon->id,
                    despues: $this->instantanea($salon),
                );

                return $salon;
            });
        } catch (Throwable $e) {
            $this->borrarImagen($archivo);   // no dejar fotos huérfanas si falla el guardado
            throw $e;
        }
    }

    public function actualizar(Salon $salon, array $datos, ?UploadedFile $imagen = null, bool $quitarImagen = false): Salon
    {
        $anterior = $salon->imagen;
        $nueva    = $imagen ? $this->guardarImagen($imagen) : null;
        $campos   = $this->campos($datos);

        if ($nueva) {
            $campos['imagen'] = $nueva;
        } elseif ($quitarImagen) {
            $campos['imagen'] = null;
        }

        try {
            DB::transaction(function () use ($salon, $campos) {
                $antes = $this->instantanea($salon);
                $salon->update($campos);
                [$cambiosAntes, $cambiosDespues] = Bitacora::diferencias($antes, $this->instantanea($salon));

                if ($cambiosDespues) {
                    $this->auditoria->registrar(
                        accion: 'salon.modificado',
                        descripcion: "Salón «{$salon->nombre}» modificado",
                        entidadTipo: 'salon',
                        entidadId: $salon->id,
                        antes: $cambiosAntes,
                        despues: $cambiosDespues,
                    );
                }
            });
        } catch (Throwable $e) {
            $this->borrarImagen($nueva);
            throw $e;
        }

        if ($anterior && ($nueva || $quitarImagen)) {
            $this->borrarImagen($anterior);
        }

        return $salon;
    }

    public function eliminar(Salon $salon): void
    {
        $total = $salon->eventos()->withTrashed()->count();

        if ($total > 0) {
            $texto = $total === 1 ? '1 evento asociado' : "{$total} eventos asociados";

            throw ValidationException::withMessages([
                'eliminar' => "No se puede eliminar «{$salon->nombre}» porque tiene {$texto} (incluidos los eliminados). "
                    . 'Desactívalo para que ya no se pueda elegir en eventos nuevos.',
            ]);
        }

        $imagen = $salon->imagen;

        DB::transaction(function () use ($salon) {
            $this->auditoria->registrar(
                accion: 'salon.eliminado',
                descripcion: "Salón «{$salon->nombre}» eliminado",
                entidadTipo: 'salon',
                entidadId: $salon->id,
                antes: $this->instantanea($salon),
            );

            $salon->delete();
        });

        $this->borrarImagen($imagen);
    }

    private function instantanea(Salon $salon): array
    {
        return [
            'nombre'         => $salon->nombre,
            'capacidad'      => $salon->capacidad,
            'direccion'      => $salon->direccion,
            'descripcion'    => $salon->descripcion,
            'margen_minutos' => $salon->margen_minutos,
            'activo'         => (bool) $salon->activo,
            'imagen'         => $salon->imagen,
        ];
    }

    private function campos(array $datos): array
    {
        return [
            'nombre'         => $datos['nombre'],
            'capacidad'      => (int) $datos['capacidad'],
            'direccion'      => $datos['direccion'] ?? null,
            'descripcion'    => $datos['descripcion'] ?? null,
            'margen_minutos' => (int) $datos['margen_minutos'],
            'activo'         => (bool) $datos['activo'],
        ];
    }

    /**
     * Las fotos se guardan directamente en public/img/salones, así que se ven con `php artisan serve`
     * sin necesidad de `storage:link` (que en Windows pide permisos de administrador).
     * El nombre lo genera Laravel (aleatorio), nunca el que trae el archivo.
     */
    private function disco(): Filesystem
    {
        return Storage::build([
            'driver'     => 'local',
            'root'       => public_path(Salon::CARPETA_IMAGENES),
            'visibility' => 'public',
        ]);
    }

    private function guardarImagen(UploadedFile $archivo): string
    {
        $nombre = $archivo->hashName();
        $this->disco()->putFileAs('', $archivo, $nombre);

        return $nombre;
    }

    private function borrarImagen(?string $nombre): void
    {
        if ($nombre) {
            $this->disco()->delete($nombre);
        }
    }
}
