@extends('layouts.panel')

@section('titulo', $esSuper ? 'Usuarios' : 'Gestores')

@push('estilos')
    <link href="{{ asset('css/eventos.css') }}" rel="stylesheet">
@endpush

@section('contenido')
    @php
        // Si el formulario falló, se vuelve a abrir el modal en el mismo modo (alta o modificación).
        $modoAnterior  = old('_modo', 'crear');
        $idAnterior    = old('_usuario_id');
        $editandoAhora = $modoAnterior === 'editar' && $idAnterior;
        $hayErrorForm  = $errors->any() && ! $errors->has('accion') && old('_modo');
        $abrirModal    = $hayErrorForm || request()->boolean('nuevo');
        $urlCrear      = $usuario->ruta('usuarios.store');
        $urlInicial    = $editandoAhora ? $usuario->ruta('usuarios.update', $idAnterior) : $urlCrear;
        $titulo        = $esSuper ? 'Usuarios' : 'Gestores';
        $horasInv      = $vigenciaHoras['invitacion'];
        $horasRes      = $vigenciaHoras['restablecer'];
    @endphp

    <div class="encabezado d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="titulo-serif">{{ $titulo }}</h1>
        <button type="button" class="btn btn-principal" id="btn-nuevo">{{ $esSuper ? 'Dar de alta usuario' : 'Dar de alta gestor' }}</button>
    </div>

    @if (session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif
    @if (session('aviso'))
        <div class="alert alert-warning" role="alert">{{ session('aviso') }}</div>
    @endif
    @if ($errors->has('accion'))
        <div class="alert alert-danger" role="alert">{{ $errors->first('accion') }}</div>
    @endif

    {{-- Búsqueda y filtros --}}
    <form method="GET" action="{{ $usuario->ruta('usuarios.index') }}" class="filtros row g-2 align-items-end mb-4">
        <div class="col-12 col-md">
            <label for="buscar" class="form-label mb-1">Buscar por nombre o correo</label>
            <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" maxlength="100" class="form-control">
        </div>
        @if ($esSuper)
            <div class="col-6 col-md-3 col-xl-2">
                <label for="filtro-rol" class="form-label mb-1">Rol</label>
                <select id="filtro-rol" name="rol" class="form-select" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    <option value="administrador" @selected($rol === 'administrador')>Administrador</option>
                    <option value="gestor" @selected($rol === 'gestor')>Gestor</option>
                </select>
            </div>
        @endif
        <div class="col-6 col-md-3 col-xl-2">
            <label for="filtro-estado" class="form-label mb-1">Estado</label>
            <select id="filtro-estado" name="estado" class="form-select" onchange="this.form.submit()">
                <option value="">Todos</option>
                <option value="activa" @selected($estado === 'activa')>Activa</option>
                <option value="pendiente" @selected($estado === 'pendiente')>Pendiente</option>
                <option value="desactivada" @selected($estado === 'desactivada')>Desactivada</option>
            </select>
        </div>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="btn btn-principal">Buscar</button>
            @if ($buscar !== '' || $rol || $estado)
                <a href="{{ $usuario->ruta('usuarios.index') }}" class="btn btn-secundario">Limpiar</a>
            @endif
        </div>
    </form>

    @if ($usuarios->isEmpty())
        <div class="bloque text-center py-5">
            @if ($buscar !== '' || $rol || $estado)
                <p class="mb-1">Ninguna cuenta coincide con tu búsqueda.</p>
                <a href="{{ $usuario->ruta('usuarios.index') }}">Ver todas</a>
            @else
                <p class="mb-1">Aún no hay {{ $esSuper ? 'cuentas' : 'gestores' }} registrados.</p>
                <p class="text-muted mb-0">Agrega el primero con «{{ $esSuper ? 'Dar de alta usuario' : 'Dar de alta gestor' }}».</p>
            @endif
        </div>
    @else
        <section class="bloque">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Correo</th>
                            <th scope="col">Rol</th>
                            @if ($esSuper) <th scope="col">Administrador</th> @endif
                            <th scope="col">Estado</th>
                            <th scope="col"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $u)
                            @php
                                $estadoCuenta = $u->estadoCuenta();
                                $token        = $u->tokensCuenta->first();
                                $esGestor     = $u->tieneRol('gestor');
                                $esAdmin      = $u->tieneRol('administrador');
                                $datos = [
                                    'nombre'           => $u->nombre,
                                    'email'            => $u->email,
                                    'rol'              => $u->rol->slug,
                                    'rol_nombre'       => $u->rol->nombre,
                                    'pendiente'        => $u->estaPendiente(),
                                    'administrador_id' => $esGestor ? $u->creado_por : null,
                                    'url'              => $usuario->ruta('usuarios.update', $u),
                                ];
                            @endphp
                            <tr>
                                <td>{{ $u->nombre }}@if ($u->id === $usuario->id) <span class="text-muted">(tú)</span>@endif</td>
                                <td>{{ $u->email }}</td>
                                <td>{{ $u->rol->nombre }}</td>
                                @if ($esSuper) <td>{{ $esGestor ? ($u->creador?->nombre ?? '—') : '—' }}</td> @endif
                                <td>
                                    @if ($estadoCuenta === 'activa')
                                        <span class="badge text-bg-success">Activa</span>
                                    @elseif ($estadoCuenta === 'pendiente')
                                        <span class="badge text-bg-warning">Pendiente</span>
                                        <div class="small text-muted">
                                            @if ($token && $token->estaVigente())
                                                Invitación vigente hasta el {{ $token->expires_at->format('d/m H:i') }}
                                            @else
                                                Invitación vencida
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge text-bg-secondary">Desactivada</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                                        @can('update', $u)
                                            <button type="button" class="btn btn-secundario btn-sm" data-editar data-id="{{ $u->id }}"
                                                    data-info="{{ json_encode($datos) }}">Modificar</button>
                                        @endcan

                                        @can('reenviarInvitacion', $u)
                                            <button type="button" class="btn btn-secundario btn-sm" data-confirmar
                                                    data-url="{{ $usuario->ruta('usuarios.invitacion', $u) }}" data-metodo="POST"
                                                    data-titulo="Reenviar invitación" data-boton="Reenviar" data-peligro="0"
                                                    data-texto="Se enviará una nueva invitación a {{ $u->email }}. El enlace anterior dejará de funcionar y el nuevo vencerá en {{ $horasInv }} horas.">Reenviar invitación</button>
                                        @endcan
                                        @can('cancelarInvitacion', $u)
                                            <button type="button" class="btn btn-peligro btn-sm" data-confirmar
                                                    data-url="{{ $usuario->ruta('usuarios.invitacion.cancelar', $u) }}" data-metodo="DELETE"
                                                    data-titulo="Cancelar invitación" data-boton="Cancelar invitación" data-peligro="1"
                                                    data-texto="Se eliminará la cuenta pendiente de {{ $u->nombre }}. El enlace de invitación dejará de funcionar.">Cancelar invitación</button>
                                        @endcan

                                        @can('restablecer', $u)
                                            <button type="button" class="btn btn-secundario btn-sm" data-confirmar
                                                    data-url="{{ $usuario->ruta('usuarios.restablecer', $u) }}" data-metodo="POST"
                                                    data-titulo="Restablecer contraseña" data-boton="Enviar enlace" data-peligro="0"
                                                    data-texto="Se enviará a {{ $u->email }} un enlace para crear una nueva contraseña (vence en {{ $horasRes }} horas). Su contraseña actual sigue funcionando hasta que la cambie.">Restablecer contraseña</button>
                                        @endcan
                                        @can('desactivar', $u)
                                            <button type="button" class="btn btn-peligro btn-sm" data-confirmar
                                                    data-url="{{ $usuario->ruta('usuarios.desactivar', $u) }}" data-metodo="POST"
                                                    data-titulo="Desactivar cuenta" data-boton="Desactivar" data-peligro="1"
                                                    data-texto="{{ $u->nombre }} ya no podrá iniciar sesión y se cerrarán sus sesiones abiertas. Sus eventos y pagos se conservan.{{ $esAdmin ? ' Los gestores de este administrador seguirán activos.' : '' }}">Desactivar</button>
                                        @endcan
                                        @can('activar', $u)
                                            <button type="button" class="btn btn-secundario btn-sm" data-confirmar
                                                    data-url="{{ $usuario->ruta('usuarios.activar', $u) }}" data-metodo="POST"
                                                    data-titulo="Activar cuenta" data-boton="Activar" data-peligro="0"
                                                    data-texto="{{ $u->nombre }} podrá volver a iniciar sesión.">Activar</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">
            <p class="text-muted mb-0">Mostrando {{ $usuarios->firstItem() }}–{{ $usuarios->lastItem() }} de {{ $usuarios->total() }}</p>
            {{ $usuarios->links('pagination.eventos') }}
        </div>
    @endif

    {{-- Modal: alta / modificación --}}
    <div class="modal fade modal-evento" id="modal-usuario" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="form-usuario" method="POST" action="{{ $urlInicial }}" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" id="campo-method" {{ $editandoAhora ? '' : 'disabled' }}>
                <input type="hidden" name="_modo" id="campo-modo" value="{{ $modoAnterior }}">
                <input type="hidden" name="_usuario_id" id="campo-usuario-id" value="{{ $idAnterior }}">

                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-modal">{{ $editandoAhora ? 'Modificar cuenta' : ($esSuper ? 'Dar de alta usuario' : 'Dar de alta gestor') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12" id="aviso-invitacion">
                            <div class="alert alert-info mb-0">
                                Se enviará una invitación al correo. La persona creará su propia contraseña con un enlace que vence en {{ $horasInv }} horas;
                                tú no necesitas conocerla.
                                @unless ($esSuper) La cuenta será un <strong>gestor</strong> de tu equipo. @endunless
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="255"
                                   class="form-control @error('nombre') is-invalid @enderror" required>
                            @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="off"
                                   class="form-control @error('email') is-invalid @enderror" required aria-describedby="ayuda-email">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text d-none" id="ayuda-email">El correo de una cuenta ya activada no se puede cambiar.</div>
                        </div>

                        @if ($esSuper)
                            <div class="col-md-6" id="bloque-rol-select">
                                <label for="rol" class="form-label">Rol</label>
                                <select id="rol" name="rol" class="form-select @error('rol') is-invalid @enderror">
                                    <option value="">Selecciona un rol</option>
                                    <option value="administrador" @selected(old('rol') === 'administrador')>Administrador</option>
                                    <option value="gestor" @selected(old('rol') === 'gestor')>Gestor</option>
                                </select>
                                @error('rol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 d-none" id="bloque-rol-texto">
                                <span class="form-label d-block">Rol</span>
                                <div class="form-control-plaintext" id="rol-texto"></div>
                            </div>

                            <div class="col-md-6 d-none" id="bloque-admin">
                                <label for="administrador_id" class="form-label">Administrador responsable</label>
                                <select id="administrador_id" name="administrador_id" class="form-select @error('administrador_id') is-invalid @enderror">
                                    <option value="">Selecciona un administrador</option>
                                    @foreach ($administradores as $a)
                                        <option value="{{ $a->id }}" @selected((string) old('administrador_id') === (string) $a->id)>{{ $a->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('administrador_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Los eventos del gestor se suman al equipo de este administrador.</div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-principal" id="btn-guardar">{{ $editandoAhora ? 'Guardar cambios' : 'Crear y enviar invitación' }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: confirmar acción --}}
    <div class="modal fade modal-evento" id="modal-confirmar" tabindex="-1" aria-labelledby="titulo-confirmar" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-confirmar" method="POST" action="">
                @csrf
                <input type="hidden" name="_method" value="DELETE" id="confirmar-metodo" disabled>
                <div class="modal-header">
                    <h2 class="modal-title" id="titulo-confirmar"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="texto-confirmar"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secundario" data-bs-dismiss="modal">Volver</button>
                    <button type="submit" class="btn btn-principal" id="boton-confirmar"></button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const esSuper = @json($esSuper);
    const urlCrear = @json($urlCrear);
    const textoAlta = @json($esSuper ? 'Dar de alta usuario' : 'Dar de alta gestor');

    const modal   = bootstrap.Modal.getOrCreateInstance($('modal-usuario'));
    const form    = $('form-usuario');
    const metodo  = $('campo-method');
    const modo    = $('campo-modo');
    const idCampo = $('campo-usuario-id');
    const selRol  = $('rol');                 // solo existe para el superadministrador
    const selAdmin = $('administrador_id');
    let rolActual = 'gestor';

    function limpiarErrores() {
        form.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach(x => x.remove());
    }

    function mostrarAdmin() {
        if (!esSuper) return;
        const visible = rolActual === 'gestor';
        $('bloque-admin').classList.toggle('d-none', !visible);
        selAdmin.disabled = !visible;         // oculto = no se envía
    }

    /** Ajusta el formulario según sea alta o modificación. */
    function configurar(esEdicion, d) {
        $('aviso-invitacion').classList.toggle('d-none', esEdicion);
        $('ayuda-email').classList.toggle('d-none', !(esEdicion && !d.pendiente));
        form.elements['email'].readOnly = esEdicion && !d.pendiente;
        $('btn-guardar').textContent = esEdicion ? 'Guardar cambios' : 'Crear y enviar invitación';
        $('titulo-modal').textContent = esEdicion ? 'Modificar cuenta' : textoAlta;

        if (esSuper) {
            $('bloque-rol-select').classList.toggle('d-none', esEdicion);
            $('bloque-rol-texto').classList.toggle('d-none', !esEdicion);
            selRol.disabled = esEdicion;      // el rol no cambia: no se envía al modificar
            if (esEdicion) $('rol-texto').textContent = d.rol_nombre;
        }
        rolActual = esEdicion ? d.rol : (esSuper ? selRol.value : 'gestor');
        mostrarAdmin();
    }

    if (selRol) {
        selRol.addEventListener('change', () => { rolActual = selRol.value; mostrarAdmin(); });
    }

    $('btn-nuevo').addEventListener('click', () => {
        limpiarErrores();
        form.elements['nombre'].value = '';
        form.elements['email'].value = '';
        if (selRol) selRol.value = '';
        if (selAdmin) selAdmin.value = '';
        form.action = urlCrear;
        metodo.disabled = true;
        modo.value = 'crear';
        idCampo.value = '';
        configurar(false, {});
        modal.show();
    });

    document.querySelectorAll('[data-editar]').forEach(btn => btn.addEventListener('click', () => {
        const d = JSON.parse(btn.dataset.info);
        limpiarErrores();
        form.elements['nombre'].value = d.nombre;
        form.elements['email'].value = d.email;
        if (selAdmin) selAdmin.value = d.administrador_id ?? '';
        form.action = d.url;
        metodo.disabled = false;
        modo.value = 'editar';
        idCampo.value = btn.dataset.id;
        configurar(true, d);
        modal.show();
    }));

    // ---------- Confirmación de acciones (reenviar, cancelar, restablecer, activar, desactivar) ----------
    const modalConfirmar = bootstrap.Modal.getOrCreateInstance($('modal-confirmar'));
    document.querySelectorAll('[data-confirmar]').forEach(btn => btn.addEventListener('click', () => {
        $('form-confirmar').action = btn.dataset.url;
        $('confirmar-metodo').disabled = btn.dataset.metodo !== 'DELETE';
        $('titulo-confirmar').textContent = btn.dataset.titulo;
        $('texto-confirmar').textContent = btn.dataset.texto;
        const boton = $('boton-confirmar');
        boton.textContent = btn.dataset.boton;
        boton.className = 'btn ' + (btn.dataset.peligro === '1' ? 'btn-peligro' : 'btn-principal');
        modalConfirmar.show();
    }));

    @if ($abrirModal)
        @if ($hayErrorForm)
            // El envío falló: se reabre el modal con lo escrito y los errores.
            @if ($editandoAhora)
                const previo = document.querySelector('[data-editar][data-id="{{ $idAnterior }}"]');
                if (previo) {
                    const d = JSON.parse(previo.dataset.info);
                    metodo.disabled = false;
                    configurar(true, d);
                }
            @else
                configurar(false, {});
            @endif
            modal.show();
        @else
            $('btn-nuevo').click();   // viene de «Dar de alta…» en el panel
        @endif
    @endif
})();
</script>
@endpush
