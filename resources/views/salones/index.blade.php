@extends('layouts.panel')

@section('titulo', 'Salones')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
    <link href="{{ asset('css/salones.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        // Si el formulario falló, se vuelve a abrir el modal en el mismo modo (agregar o modificar).
        $modoAnterior  = old('_modo', 'crear');
        $idAnterior    = old('_salon_id');
        $editandoAhora = $modoAnterior === 'editar' && $idAnterior;
        $abrirModal    = $errors->any() && ! $errors->has('eliminar') && old('_modo');
        $urlCrear      = $usuario->ruta('salones.store');
        $urlInicial    = $editandoAhora ? $usuario->ruta('salones.update', $idAnterior) : $urlCrear;
    @endphp

    <div class="encabezado d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="titulo-serif">Salones</h1>
        <button type="button" class="btn btn-principal" id="btn-nuevo">Agregar salón</button>
    </div>

    @if (session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif
    @if ($errors->has('eliminar'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('eliminar') }}</div>
    @endif

    @if ($salones->isEmpty())
        <div class="bloque text-center py-5">
            <p class="mb-1">Aún no hay salones registrados.</p>
            <p class="text-muted mb-0">Agrega el primero con «Agregar salón».</p>
        </div>
    @else
        <div class="row g-4">
            @foreach ($salones as $salon)
                @php
                    $datos = [
                        'nombre'         => $salon->nombre,
                        'capacidad'      => $salon->capacidad,
                        'direccion'      => $salon->direccion,
                        'descripcion'    => $salon->descripcion,
                        'margen_minutos' => $salon->margen_minutos,
                        'activo'         => $salon->activo,
                        'imagen_url'     => $salon->imagenUrl(),
                        'url'            => $usuario->ruta('salones.update', $salon),
                    ];
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="salon-card">
                        <div class="salon-card__imagen">
                            @if ($salon->imagenUrl())
                                <img src="{{ $salon->imagenUrl() }}" alt="Foto de {{ $salon->nombre }}" loading="lazy">
                            @else
                                <div class="sin-imagen"><span>Sin imagen</span></div>
                            @endif
                            @unless ($salon->activo)
                                <span class="badge text-bg-secondary salon-card__estado">Inactivo</span>
                            @endunless
                        </div>

                        <div class="salon-card__cuerpo">
                            <h2>{{ $salon->nombre }}</h2>
                            <p class="salon-card__capacidad">Capacidad: {{ number_format($salon->capacidad) }} personas</p>
                        </div>

                        <footer class="salon-card__pie">
                            <button type="button" class="btn btn-secundario btn-sm" data-editar data-id="{{ $salon->id }}"
                                    data-salon="{{ json_encode($datos) }}">Modificar</button>
                            <button type="button" class="btn btn-peligro btn-sm" data-eliminar
                                    data-nombre="{{ $salon->nombre }}" data-eventos="{{ $salon->eventos_count }}"
                                    data-url="{{ $usuario->ruta('salones.destroy', $salon) }}">Eliminar</button>
                        </footer>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
            <p class="text-muted mb-0">Mostrando {{ $salones->firstItem() }}–{{ $salones->lastItem() }} de {{ $salones->total() }} salones</p>
            {{ $salones->links('pagination.eventos') }}
        </div>
    @endif

    {{-- Modal: agregar / modificar --}}
    <div class="modal fade modal-evento" id="modal-salon" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="form-salon" method="POST" action="{{ $urlInicial }}" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" id="campo-method" {{ $editandoAhora ? '' : 'disabled' }}>
                <input type="hidden" name="_modo" id="campo-modo" value="{{ $modoAnterior }}">
                <input type="hidden" name="_salon_id" id="campo-salon-id" value="{{ $idAnterior }}">

                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-modal">{{ $editandoAhora ? 'Modificar salón' : 'Agregar salón' }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="nombre" class="form-label">Nombre del salón</label>
                            <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="255"
                                   class="form-control @error('nombre') is-invalid @enderror" required>
                            @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="capacidad" class="form-label">Capacidad (personas)</label>
                            <input type="number" id="capacidad" name="capacidad" value="{{ old('capacidad') }}" min="1" step="1"
                                   class="form-control @error('capacidad') is-invalid @enderror" required>
                            @error('capacidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="direccion" class="form-label">Dirección (opcional)</label>
                            <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}" maxlength="255"
                                   class="form-control @error('direccion') is-invalid @enderror">
                            @error('direccion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label">Descripción (opcional)</label>
                            <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000"
                                      class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion') }}</textarea>
                            @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="margen_minutos" class="form-label">Margen entre eventos (minutos)</label>
                            <input type="number" id="margen_minutos" name="margen_minutos" value="{{ old('margen_minutos', 0) }}" min="0" max="720" step="1"
                                   class="form-control @error('margen_minutos') is-invalid @enderror" required aria-describedby="ayuda-margen">
                            @error('margen_minutos') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" id="ayuda-margen">Tiempo de montaje y desmontaje que debe haber entre un evento y otro. 0 = sin margen.</div>
                        </div>
                        <div class="col-md-6 d-flex flex-column justify-content-center">
                            <input type="hidden" name="activo" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1"
                                       {{ old('activo', '1') == '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="activo">Salón activo</label>
                            </div>
                            <div class="form-text">Si lo desactivas, ya no se podrá elegir en eventos nuevos. Los eventos que ya lo tienen lo conservan.</div>
                        </div>

                        <div class="col-12">
                            <label for="imagen" class="form-label">Imagen del salón</label>
                            <div class="vista-imagen mb-2" id="contenedor-vista">
                                <img id="vista-imagen" class="d-none" alt="Vista previa de la imagen del salón">
                                <div class="sin-imagen" id="vista-vacia"><span>Sin imagen</span></div>
                            </div>
                            <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp"
                                   class="form-control @error('imagen') is-invalid @enderror" aria-describedby="ayuda-imagen">
                            @error('imagen') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text" id="ayuda-imagen">JPG, PNG o WEBP, máximo 2 MB.@if ($errors->any()) Si el formulario falló, vuelve a seleccionar la imagen. @endif</div>

                            <div class="form-check mt-2 d-none" id="bloque-quitar">
                                <input class="form-check-input" type="checkbox" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="form-check-label" for="quitar_imagen">Quitar la imagen actual</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-principal">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: confirmar eliminación --}}
    <div class="modal fade modal-evento" id="modal-eliminar" tabindex="-1" aria-labelledby="titulo-eliminar" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-eliminar" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-eliminar">Eliminar salón</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1" id="eliminar-texto"></p>
                    <p class="text-muted mb-0" id="eliminar-ayuda"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-peligro" id="btn-confirmar-eliminar">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const modalSalon = bootstrap.Modal.getOrCreateInstance($('modal-salon'));
    const form      = $('form-salon');
    const metodo    = $('campo-method');
    const modo      = $('campo-modo');
    const salonId   = $('campo-salon-id');
    const titulo    = $('titulo-modal');
    const activo    = $('activo');
    const inputImg  = $('imagen');
    const vista     = $('vista-imagen');
    const vacia     = $('vista-vacia');
    const quitar    = $('quitar_imagen');
    const bloqueQuitar = $('bloque-quitar');
    const urlCrear  = @json($urlCrear);
    const campos    = ['nombre', 'capacidad', 'direccion', 'descripcion', 'margen_minutos'];

    let imagenActual = null;        // URL de la foto guardada (al modificar)
    let urlTemporal  = null;        // vista previa de un archivo recién elegido

    function limpiarErrores() {
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
    }

    function mostrarImagen(url) {
        if (url) { vista.src = url; vista.classList.remove('d-none'); vacia.classList.add('d-none'); }
        else     { vista.removeAttribute('src'); vista.classList.add('d-none'); vacia.classList.remove('d-none'); }
    }

    function soltarTemporal() {
        if (urlTemporal) { URL.revokeObjectURL(urlTemporal); urlTemporal = null; }
    }

    inputImg.addEventListener('change', () => {
        soltarTemporal();
        const archivo = inputImg.files[0];
        if (archivo) {
            urlTemporal = URL.createObjectURL(archivo);
            quitar.checked = false;
            mostrarImagen(urlTemporal);
        } else {
            mostrarImagen(quitar.checked ? null : imagenActual);
        }
    });

    quitar.addEventListener('change', () => {
        if (quitar.checked) { inputImg.value = ''; soltarTemporal(); mostrarImagen(null); }
        else { mostrarImagen(imagenActual); }
    });

    function abrir(valores, imagen, esEdicion) {
        limpiarErrores();
        soltarTemporal();
        campos.forEach(c => { form.elements[c].value = valores[c] ?? ''; });
        activo.checked = valores.activo ?? true;
        inputImg.value = '';
        quitar.checked = false;
        imagenActual = imagen;
        mostrarImagen(imagen);
        bloqueQuitar.classList.toggle('d-none', !(esEdicion && imagen));
    }

    $('btn-nuevo').addEventListener('click', () => {
        abrir({ margen_minutos: 0, activo: true }, null, false);
        form.action = urlCrear;
        metodo.disabled = true;
        modo.value = 'crear';
        salonId.value = '';
        titulo.textContent = 'Agregar salón';
        modalSalon.show();
    });

    document.querySelectorAll('[data-editar]').forEach(btn => btn.addEventListener('click', () => {
        const s = JSON.parse(btn.dataset.salon);
        abrir(s, s.imagen_url, true);
        form.action = s.url;
        metodo.disabled = false;
        modo.value = 'editar';
        salonId.value = btn.dataset.id;
        titulo.textContent = 'Modificar salón';
        modalSalon.show();
    }));

    // Eliminar: si el salón tiene eventos asociados, solo se explica por qué no se puede.
    const modalEliminar = bootstrap.Modal.getOrCreateInstance($('modal-eliminar'));
    document.querySelectorAll('[data-eliminar]').forEach(btn => btn.addEventListener('click', () => {
        const eventos = parseInt(btn.dataset.eventos, 10) || 0;
        $('form-eliminar').action = btn.dataset.url;
        $('btn-confirmar-eliminar').classList.toggle('d-none', eventos > 0);

        if (eventos > 0) {
            $('eliminar-texto').textContent = `«${btn.dataset.nombre}» no se puede eliminar.`;
            $('eliminar-ayuda').textContent = `Tiene ${eventos} ${eventos === 1 ? 'evento asociado' : 'eventos asociados'} (incluidos los eliminados). ` +
                'Para dejar de usarlo, modifícalo y desactívalo.';
        } else {
            $('eliminar-texto').textContent = `Vas a eliminar «${btn.dataset.nombre}».`;
            $('eliminar-ayuda').textContent = 'Esta acción no se puede deshacer. Su imagen también se eliminará.';
        }
        modalEliminar.show();
    }));

    @if ($abrirModal)
        // El envío falló: se reabre el modal con lo escrito y los errores. La imagen no se conserva.
        @if ($editandoAhora)
            const previo = document.querySelector('[data-editar][data-id="{{ $idAnterior }}"]');
            if (previo) {
                const s = JSON.parse(previo.dataset.salon);
                imagenActual = s.imagen_url;
                mostrarImagen(imagenActual);
                bloqueQuitar.classList.toggle('d-none', !imagenActual);
            }
        @endif
        modalSalon.show();
    @endif
})();
</script>
@endpush
