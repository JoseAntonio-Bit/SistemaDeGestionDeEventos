/* Agenda: calendario mensual. Pide al servidor solo los eventos del rango visible. */
(function () {
    'use strict';

    const raiz = document.getElementById('agenda');
    if (!raiz) return;

    const URL_EVENTOS = raiz.dataset.urlEventos;
    const URL_NUEVO   = raiz.dataset.urlNuevo;
    const HOY         = raiz.dataset.hoy;                 // YYYY-MM-DD según la hora del servidor
    const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    const DIAS  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    const MAX_ETIQUETAS = 2;
    const NOMBRE_ESTADO = { pendiente: 'Pendiente', confirmado: 'Confirmado', finalizado: 'Finalizado' };

    const $ = id => document.getElementById(id);
    const cuadricula = $('agenda-cuadricula');
    const aviso      = $('agenda-aviso');
    const selSalon   = $('agenda-salon');
    const modal      = bootstrap.Modal.getOrCreateInstance($('modal-dia'));

    let mesActual   = raiz.dataset.mes;
    let salonActual = raiz.dataset.salon || '';           // '' = solo mis eventos
    let datosPorDia = new Map();
    let token = 0;                                        // descarta respuestas viejas si el usuario cambia de mes rápido
    const cache = new Map();                              // 'YYYY-MM|salon' -> eventos

    // ---------- Utilidades de fecha (todo en UTC para evitar problemas de horario de verano) ----------
    const pad   = n => String(n).padStart(2, '0');
    const fmt   = d => `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}`;
    const parse = s => { const [a, m, d] = s.split('-').map(Number); return new Date(Date.UTC(a, m - 1, d)); };
    const mesValido = s => /^\d{4}-(0[1-9]|1[0-2])$/.test(s || '');
    const hora  = s => s.slice(11, 16);
    const clave = (mes, salon) => `${mes}|${salon}`;

    function desplazar(mes, delta) {
        const [a, m] = mes.split('-').map(Number);
        const d = new Date(Date.UTC(a, m - 1 + delta, 1));
        return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}`;
    }

    /** Días que muestra la cuadrícula: de lunes a domingo, completando semanas. */
    function diasDelMes(mes) {
        const [a, m] = mes.split('-').map(Number);
        const primero = new Date(Date.UTC(a, m - 1, 1));
        const ultimo  = new Date(Date.UTC(a, m, 0));
        const inicio  = new Date(primero);
        inicio.setUTCDate(1 - ((primero.getUTCDay() + 6) % 7));
        const fin = new Date(ultimo);
        fin.setUTCDate(ultimo.getUTCDate() + (6 - ((ultimo.getUTCDay() + 6) % 7)));

        const dias = [];
        for (let d = new Date(inicio); d <= fin; d.setUTCDate(d.getUTCDate() + 1)) {
            dias.push({
                fecha: fmt(d),
                dia: d.getUTCDate(),
                delMes: d.getUTCMonth() === m - 1,
                finDeSemana: d.getUTCDay() === 0 || d.getUTCDay() === 6,
            });
        }
        return { dias, desde: dias[0].fecha, hasta: dias[dias.length - 1].fecha, primero: fmt(primero), ultimo: fmt(ultimo) };
    }

    function textoFecha(fecha, conDiaSemana) {
        const d = parse(fecha);
        const base = `${d.getUTCDate()} de ${MESES[d.getUTCMonth()]}`;
        return conDiaSemana ? `${DIAS[d.getUTCDay()]} ${base} de ${d.getUTCFullYear()}` : base;
    }

    /** Qué horario mostrar de un evento en un día concreto (puede abarcar varios días). */
    function horaEnDia(e, fecha) {
        const ini = e.inicio.slice(0, 10);
        const fin = (e.fin || e.inicio).slice(0, 10);
        if (ini === fecha) {
            if (!e.fin) return hora(e.inicio);
            return fin === fecha
                ? `${hora(e.inicio)} – ${hora(e.fin)}`
                : `${hora(e.inicio)} – ${hora(e.fin)} (${fin.slice(8)}/${fin.slice(5, 7)})`;
        }
        return fecha === fin && e.fin ? `Hasta ${hora(e.fin)}` : 'Todo el día';
    }

    function el(tag, clase, texto) {
        const n = document.createElement(tag);
        if (clase) n.className = clase;
        if (texto !== undefined) n.textContent = texto;       // textContent: los nombres de evento nunca se interpretan como HTML
        return n;
    }

    // ---------- Pintado ----------
    function etiqueta(e, fecha) {
        const prefijo = e.inicio.slice(0, 10) === fecha ? hora(e.inicio) + ' ' : '';
        return e.ocupado
            ? el('span', 'etiqueta ev-ocupado', prefijo + 'Ocupado')
            : el('span', `etiqueta ev-${e.estado}`, prefijo + e.nombre);
    }

    function celda(d, lista) {
        const b = el('button', 'dia' + (d.delMes ? '' : ' dia--otro') + (d.finDeSemana ? ' dia--fin' : '') + (d.fecha === HOY ? ' dia--hoy' : ''));
        b.type = 'button';
        b.dataset.fecha = d.fecha;
        b.setAttribute('aria-label', `${textoFecha(d.fecha, true)}, ` +
            (lista.length ? `${lista.length} ${lista.length === 1 ? 'evento' : 'eventos'}` : 'sin eventos'));
        b.append(el('span', 'dia__num', d.dia));

        if (lista.length) {
            const cont = el('div', 'dia__etiquetas');
            lista.slice(0, MAX_ETIQUETAS).forEach(e => cont.append(etiqueta(e, d.fecha)));
            if (lista.length > MAX_ETIQUETAS) cont.append(el('span', 'dia__mas', `+${lista.length - MAX_ETIQUETAS} más`));
            b.append(cont, el('span', 'dia__contador', lista.length));
        }
        return b;
    }

    function pintar(mes, eventos) {
        const { dias } = diasDelMes(mes);
        const porDia = new Map(dias.map(d => [d.fecha, []]));

        (eventos || []).forEach(e => {
            const ini = e.inicio.slice(0, 10);
            const fin = (e.fin || e.inicio).slice(0, 10);
            porDia.forEach((lista, fecha) => { if (fecha >= ini && fecha <= fin) lista.push(e); });
        });

        datosPorDia = porDia;
        cuadricula.replaceChildren(...dias.map(d => celda(d, porDia.get(d.fecha))));
    }

    function actualizarResumen(mes, eventos) {
        const campos = { total: $('res-total'), pendiente: $('res-pendiente'), confirmado: $('res-confirmado'), finalizado: $('res-finalizado') };
        const ocupado = $('res-ocupado');
        if (!eventos) { Object.values(campos).forEach(c => { c.textContent = '…'; }); ocupado.textContent = salonActual ? '…' : '—'; return; }

        const { primero, ultimo } = diasDelMes(mes);
        const delMes = eventos.filter(e => e.inicio.slice(0, 10) <= ultimo && (e.fin || e.inicio).slice(0, 10) >= primero);
        const propios = delMes.filter(e => !e.ocupado);
        campos.total.textContent = propios.length;
        ['pendiente', 'confirmado', 'finalizado'].forEach(est => {
            campos[est].textContent = propios.filter(e => e.estado === est).length;
        });
        ocupado.textContent = salonActual ? delMes.length - propios.length : '—';
    }

    // ---------- Carga de datos ----------
    function mostrarError(mes) {
        aviso.replaceChildren(
            el('span', '', 'No se pudieron cargar los eventos. Si tu sesión expiró, recarga la página. '),
            Object.assign(el('button', 'btn btn-sm btn-peligro ms-2', 'Reintentar'), { type: 'button', onclick: () => cargar(mes) })
        );
        aviso.classList.remove('d-none');
    }

    async function cargar(mes) {
        const mio = ++token;
        const llave = clave(mes, salonActual);
        aviso.classList.add('d-none');

        const enCache = cache.get(llave);
        pintar(mes, enCache);
        actualizarResumen(mes, enCache);
        if (enCache) return;

        cuadricula.setAttribute('aria-busy', 'true');
        try {
            const { desde, hasta } = diasDelMes(mes);
            const r = await fetch(`${URL_EVENTOS}?desde=${desde}&hasta=${hasta}` + (salonActual ? `&salon=${encodeURIComponent(salonActual)}` : ''), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!r.ok || !(r.headers.get('content-type') || '').includes('json')) throw new Error('respuesta no válida');
            const { eventos } = await r.json();
            cache.set(llave, eventos);
            if (mio !== token) return;
            pintar(mes, eventos);
            actualizarResumen(mes, eventos);
        } catch (e) {
            if (mio === token) mostrarError(mes);
        } finally {
            if (mio === token) cuadricula.removeAttribute('aria-busy');
        }
    }

    // ---------- Navegación ----------
    function ir(mes, empujar) {
        mesActual = mes;
        const [a, m] = mes.split('-').map(Number);
        $('agenda-mes').textContent = MESES[m - 1];
        $('agenda-periodo').textContent = `${pad(m)}/${a}`;
        selSalon.value = salonActual;
        if (empujar) history.pushState({ mes }, '', `?mes=${mes}` + (salonActual ? `&salon=${encodeURIComponent(salonActual)}` : ''));
        cargar(mes);
    }

    function leerUrl() {
        const p = new URLSearchParams(location.search);
        const salon = p.get('salon') || '';
        salonActual = [...selSalon.options].some(o => o.value === salon) ? salon : '';
        return mesValido(p.get('mes')) ? p.get('mes') : (mesValido(mesActual) ? mesActual : HOY.slice(0, 7));
    }

    $('agenda-anterior').addEventListener('click', () => ir(desplazar(mesActual, -1), true));
    $('agenda-siguiente').addEventListener('click', () => ir(desplazar(mesActual, 1), true));
    $('agenda-hoy').addEventListener('click', () => { if (mesActual !== HOY.slice(0, 7)) ir(HOY.slice(0, 7), true); });
    selSalon.addEventListener('change', () => { salonActual = selSalon.value; ir(mesActual, true); });
    window.addEventListener('popstate', () => ir(leerUrl(), false));

    // ---------- Modal del día ----------
    cuadricula.addEventListener('click', ev => {
        const boton = ev.target.closest('.dia');
        if (!boton) return;

        const fecha = boton.dataset.fecha;
        const lista = datosPorDia.get(fecha) || [];

        $('titulo-dia').textContent = `Eventos del ${textoFecha(fecha, true)}`;
        $('enlace-nuevo-dia').href = `${URL_NUEVO}&fecha=${fecha}` + (salonActual ? `&salon=${encodeURIComponent(salonActual)}` : '');

        if (!lista.length) {
            $('lista-dia').replaceChildren(el('li', 'text-muted', 'No hay eventos este día.'));
        } else {
            $('lista-dia').replaceChildren(...lista.map(e => {
                const li = el('li', `evento-dia borde-${e.ocupado ? 'ocupado' : e.estado}`);
                const hora_ = el('span', 'evento-dia__hora', horaEnDia(e, fecha));
                if (e.ocupado) {
                    li.append(hora_, el('span', 'text-muted', 'Ocupado (evento de otro equipo)'));
                } else {
                    li.append(hora_, el('span', 'visually-hidden', `Estado: ${NOMBRE_ESTADO[e.estado] || e.estado}. `), el('span', '', e.nombre));
                }
                return li;
            }));
        }
        modal.show();
    });

    ir(leerUrl(), false);
})();
