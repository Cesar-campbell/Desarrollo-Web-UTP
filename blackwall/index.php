<?php
/**
 * index.php — La pantalla del laboratorio.
 *
 * 1. Eliges quién eres  → la recepción (entrar.php) te da un carné sellado.
 * 2. Eliges una puerta  → el navegador presenta el carné (puerta.php).
 * 3. El guardia revisa  → se ven las 4 preguntas y el resultado.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

header('Cache-Control: no-store');

$personas = [];
foreach (PERSONAS as $id => $p) {
    $personas[$id] = $p + ['rol_txt' => ROLES[$p['rol']]];
}
$puertas = [];
foreach (PUERTAS as $id => $p) {
    $puertas[$id] = $p + ['quienes' => array_map(fn($r) => ROLES[$r], $p['permitidos'])];
}
$json = fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Zero Trust paso a paso · UTP</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body class="modo-zerotrust">

<!-- Iconos (estilo línea) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="i-usuario" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
        <symbol id="i-escudo" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></symbol>
        <symbol id="i-escudo-ok" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></symbol>
        <symbol id="i-candado" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
        <symbol id="i-abierto" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></symbol>
        <symbol id="i-grafica" viewBox="0 0 24 24"><path d="M12 20V10M18 20V4M6 20v-4"/></symbol>
        <symbol id="i-carpeta" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></symbol>
        <symbol id="i-lapiz" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></symbol>
        <symbol id="i-reloj" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
        <symbol id="i-prohibido" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M4.9 4.9l14.2 14.2"/></symbol>
        <symbol id="i-recargar" viewBox="0 0 24 24"><path d="M23 4v6h-6"/><path d="M20.5 15a9 9 0 1 1-2.1-9.4L23 10"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></symbol>
        <symbol id="i-menos" viewBox="0 0 24 24"><path d="M5 12h14"/></symbol>
        <symbol id="i-alerta" viewBox="0 0 24 24"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
        <symbol id="i-play" viewBox="0 0 24 24"><path d="M6 4l14 8-14 8V4z"/></symbol>
        <symbol id="i-flecha" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
        <symbol id="i-flecha-izq" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
        <symbol id="i-edificio" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></symbol>
        <symbol id="i-carne" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2.2"/><path d="M14 10h4M14 14h4"/></symbol>
        <symbol id="i-bombilla" viewBox="0 0 24 24"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></symbol>
        <symbol id="i-cerrar" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></symbol>
    </defs>
</svg>

<header class="cabecera">
    <div class="marca">
        <span class="logo">UTP</span>
        <div>
            <h1>Zero Trust, paso a paso</h1>
            <p>Laboratorio práctico · FISC</p>
        </div>
    </div>

    <div class="selector-modo" role="radiogroup" aria-label="Modelo de seguridad">
        <button type="button" data-modo="tradicional" role="radio" aria-checked="false">
            <svg class="i"><use href="#i-edificio"/></svg> Tradicional
        </button>
        <button type="button" data-modo="zerotrust" role="radio" aria-checked="true" class="activo">
            <svg class="i"><use href="#i-escudo-ok"/></svg> Zero Trust
        </button>
    </div>

    <button type="button" id="btnDemo" class="btn btn-demo">
        <svg class="i"><use href="#i-play"/></svg> Demo guiada
    </button>
</header>

<!-- Idea en una frase -->
<section class="idea" id="idea">
    <div class="idea-texto">
        <p class="idea-frase"><b>Zero Trust = "nunca confiar, siempre verificar".</b>
            Imagina la universidad como un edificio: en vez de un solo guardia en la entrada,
            hay <b>un guardia en cada puerta</b> que siempre hace las mismas 4 preguntas.</p>
        <p class="idea-modo-trad"><b>Modo tradicional activado:</b> el guardia solo revisa en la entrada
            y después confía en lo que diga tu carné. Prueba a hacer trampa y compara.</p>
    </div>
    <ol class="cuatro">
        <li><span>1</span>¿Trae carné?</li>
        <li><span>2</span>¿Es auténtico?</li>
        <li><span>3</span>¿Sigue vigente?</li>
        <li><span>4</span>¿Tiene permiso aquí?</li>
    </ol>
</section>

<!-- Demo guiada -->
<section class="demo" id="demo" hidden>
    <div class="demo-cab">
        <span class="demo-num" id="demoNum">Paso 1 de 10</span>
        <h2 id="demoTitulo"></h2>
        <button type="button" class="btn-icono" id="demoCerrar" title="Cerrar demo"><svg class="i"><use href="#i-cerrar"/></svg></button>
    </div>
    <div class="demo-cuerpo">
        <p class="demo-etiqueta">Qué decir:</p>
        <p class="demo-decir" id="demoDecir"></p>
    </div>
    <div class="demo-acciones">
        <button type="button" class="btn btn-claro" id="demoAnterior"><svg class="i"><use href="#i-flecha-izq"/></svg> Anterior</button>
        <div class="demo-puntos" id="demoPuntos"></div>
        <button type="button" class="btn btn-ejecutar" id="demoEjecutar"><svg class="i"><use href="#i-play"/></svg> Ejecutar paso</button>
        <button type="button" class="btn btn-claro" id="demoSiguiente">Siguiente <svg class="i"><use href="#i-flecha"/></svg></button>
    </div>
</section>

<main class="tablero">
    <!-- 1. Persona -->
    <section class="panel">
        <h2><span class="paso">1</span> ¿Quién eres?</h2>
        <div class="personas">
            <?php foreach ($personas as $id => $p): ?>
                <button type="button" class="persona" data-persona="<?= $id ?>">
                    <span class="avatar rol-<?= $p['rol'] ?>"><?= $p['iniciales'] ?></span>
                    <span class="persona-txt">
                        <b><?= htmlspecialchars($p['nombre']) ?></b>
                        <small><?= $p['rol_txt'] ?></small>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>

        <div id="carne" class="carne"></div>

        <h3 class="subtitulo">Pon a prueba al guardia</h3>
        <div class="trucos">
            <button type="button" class="truco" id="btnFalsificar">
                <svg class="i"><use href="#i-lapiz"/></svg>
                <span><b id="txtFalsificar">Falsificar mi rol</b><small>Cambia el rol sin el sello correcto</small></span>
            </button>
            <button type="button" class="truco" id="btnVencido">
                <svg class="i"><use href="#i-reloj"/></svg>
                <span><b>Usar carné vencido</b><small>Un carné auténtico pero caducado</small></span>
            </button>
            <button type="button" class="truco" id="btnSinCarne">
                <svg class="i"><use href="#i-prohibido"/></svg>
                <span><b>Ir sin carné</b><small>Intentar pasar sin identificarse</small></span>
            </button>
            <button type="button" class="truco truco-neutro" id="btnNuevo">
                <svg class="i"><use href="#i-recargar"/></svg>
                <span><b>Carné nuevo</b><small>Volver a un carné original</small></span>
            </button>
        </div>
    </section>

    <!-- 2. Puertas -->
    <section class="panel">
        <h2><span class="paso">2</span> Elige una puerta</h2>
        <div class="puertas">
            <?php foreach ($puertas as $id => $p): ?>
                <button type="button" class="puerta" data-puerta="<?= $id ?>">
                    <span class="puerta-icono"><svg class="i"><use href="#i-<?= $p['icono'] ?>"/></svg></span>
                    <span class="puerta-txt">
                        <b><?= htmlspecialchars($p['titulo']) ?></b>
                        <small><?= htmlspecialchars($p['detalle']) ?></small>
                    </span>
                    <span class="puerta-quien">
                        <?= count($p['permitidos']) === count(ROLES) ? 'Todos' : 'Solo ' . implode(' / ', $p['quienes']) ?>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
        <p class="nota-puertas">Cada clic es una petición nueva al servidor. El guardia revisa desde cero cada vez.</p>
    </section>

    <!-- 3. Guardia -->
    <section class="panel panel-guardia">
        <h2><span class="paso">3</span> El guardia revisa</h2>
        <div id="resultado" class="resultado">
            <div class="inicio">
                <svg class="i grande"><use href="#i-escudo"/></svg>
                <p><b>Elige una persona y luego una puerta.</b></p>
                <p>Aquí verás las 4 preguntas del guardia y si la persona puede pasar.</p>
            </div>
        </div>
    </section>
</main>

<section class="panel historial">
    <div class="historial-cab">
        <h2>Historial</h2>
        <span class="contador ok" id="cOk">0 pasaron</span>
        <span class="contador no" id="cNo">0 bloqueados</span>
        <span class="contador alerta" id="cAlerta" hidden>0 pasaron sin deber</span>
        <button type="button" class="btn btn-claro btn-chico" id="btnLimpiar">Limpiar</button>
    </div>
    <div class="tabla-scroll">
        <table>
            <thead><tr><th>Hora</th><th>Modelo</th><th>Persona</th><th>Carné</th><th>Puerta</th><th>Resultado</th><th>Motivo</th></tr></thead>
            <tbody id="historial"><tr class="vacio"><td colspan="7">Todavía no hay intentos.</td></tr></tbody>
        </table>
    </div>
</section>

<div id="aviso" class="aviso" role="status" aria-live="polite"></div>

<script>
(function () {
    'use strict';

    const PERSONAS = <?= $json($personas) ?>;
    const PUERTAS  = <?= $json($puertas) ?>;
    const ROLES    = <?= $json(ROLES) ?>;

    const estado = { persona: null, carne: null, tipo: 'ninguno', modo: 'zerotrust', ocupado: false };
    const cuenta = { ok: 0, no: 0, alerta: 0 };

    const $  = (s) => document.querySelector(s);
    const $$ = (s) => document.querySelectorAll(s);
    const esperar = (ms) => new Promise((r) => setTimeout(r, ms));
    const ahora = () => Math.floor(Date.now() / 1000);
    const icono = (n, c = '') => `<svg class="i ${c}"><use href="#i-${n}"/></svg>`;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /* ---------- Base64URL (para leer y "falsificar" el carné) ---------- */
    function b64Decodificar(s) {
        s = s.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4) s += '=';
        return new TextDecoder().decode(Uint8Array.from(atob(s), (c) => c.charCodeAt(0)));
    }
    function b64Codificar(texto) {
        let bin = '';
        new TextEncoder().encode(texto).forEach((b) => { bin += String.fromCharCode(b); });
        return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }
    function leerCarne(carne) {
        try { return JSON.parse(b64Decodificar(carne.split('.')[0])); } catch (e) { return null; }
    }

    function avisar(texto, tipo = '') {
        const el = $('#aviso');
        el.innerHTML = texto;
        el.className = 'aviso visible ' + tipo;
        clearTimeout(avisar.t);
        avisar.t = setTimeout(() => { el.className = 'aviso'; }, 3200);
    }

    function resaltar(el) {
        if (!el) return;
        el.classList.remove('pulso');
        void el.offsetWidth;
        el.classList.add('pulso');
    }

    /* ---------- Modo ---------- */
    function ponerModo(modo) {
        estado.modo = modo;
        document.body.classList.remove('modo-zerotrust', 'modo-tradicional');
        document.body.classList.add('modo-' + modo);
        $$('.selector-modo button').forEach((b) => {
            const activo = b.dataset.modo === modo;
            b.classList.toggle('activo', activo);
            b.setAttribute('aria-checked', activo);
        });
    }

    /* ---------- Carné ---------- */
    async function entrar(id, vencido = false) {
        const res = await fetch('entrar.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ persona: id, vencido }),
            cache: 'no-store'
        });
        const j = await res.json();
        if (!j.ok) { avisar('No se pudo obtener el carné', 'error'); return; }
        estado.persona = id;
        estado.carne = j.carne;
        estado.tipo = vencido ? 'vencido' : 'original';
        $$('.persona').forEach((b) => b.classList.toggle('activa', b.dataset.persona === id));
        resaltar(document.querySelector(`.persona[data-persona="${id}"]`));
        pintarCarne();
    }

    function falsificar() {
        if (!estado.carne) { avisar('Primero elige una persona para tener un carné.', 'error'); return false; }
        const [parteDatos, sello] = estado.carne.split('.');
        const datos = leerCarne(estado.carne);
        const anterior = datos.rol;
        datos.rol = anterior === 'profesor' ? 'secretaria' : 'profesor';
        // Se cambian los datos, pero el sello sigue siendo el original (no tenemos la clave)
        estado.carne = b64Codificar(JSON.stringify(datos)) + '.' + sello;
        estado.tipo = 'alterado';
        pintarCarne();
        resaltar($('#carne'));
        avisar(`Rol cambiado de <b>${ROLES[anterior]}</b> a <b>${ROLES[datos.rol]}</b>. El sello sigue siendo el original.`, 'trampa');
        return true;
    }

    function sinCarne() {
        estado.persona = null;
        estado.carne = null;
        estado.tipo = 'ninguno';
        $$('.persona').forEach((b) => b.classList.remove('activa'));
        pintarCarne();
        resaltar($('#carne'));
    }

    function estadoCarne() {
        if (!estado.carne) return { clase: 'ninguno', texto: 'Sin carné' };
        if (estado.tipo === 'alterado') return { clase: 'alterado', texto: 'Alterado' };
        const d = leerCarne(estado.carne);
        if (!d || d.vence <= ahora()) return { clase: 'vencido', texto: 'Vencido' };
        return { clase: 'vigente', texto: 'Vigente' };
    }

    function pintarCarne() {
        const caja = $('#carne');
        if (!estado.carne) {
            caja.className = 'carne carne-vacio';
            caja.innerHTML = `${icono('carne', 'grande')}<p>Sin carné</p><small>Elige una persona para recibir uno</small>`;
            return;
        }
        const d = leerCarne(estado.carne);
        const p = PERSONAS[d.persona] || {};
        const est = estadoCarne();
        const rolOriginal = p.rol;
        const rolTxt = estado.tipo === 'alterado'
            ? `<s>${esc(ROLES[rolOriginal])}</s> <em>${esc(ROLES[d.rol])}</em>`
            : esc(ROLES[d.rol]);
        const [parteDatos, sello] = estado.carne.split('.');

        caja.className = 'carne carne-' + est.clase;
        caja.innerHTML = `
            <div class="carne-top"><span>UTP · Carné digital</span><span class="carne-estado">${est.texto}</span></div>
            <div class="carne-cuerpo">
                <span class="avatar rol-${esc(rolOriginal)}">${esc(p.iniciales || '?')}</span>
                <div><b>${esc(d.nombre)}</b><span class="carne-rol">${rolTxt}</span></div>
            </div>
            <div class="carne-vence"><div class="barra"><i id="barraVence"></i></div><span id="txtVence"></span></div>
            <div class="carne-sello" title="Huella de los datos hecha con la clave secreta del servidor">
                ${icono('escudo')} Sello: <code>${esc(sello.slice(0, 14))}…</code>
            </div>
            <details class="carne-dentro">
                <summary>Ver el carné por dentro</summary>
                <p>El carné tiene dos partes: <b>datos</b> (cualquiera puede leerlos) y <b>sello</b> (solo el servidor puede crearlo).</p>
                <pre>${esc(JSON.stringify(d, null, 2))}</pre>
                <code class="carne-crudo"><span class="c-datos">${esc(parteDatos)}</span>.<span class="c-sello">${esc(sello)}</span></code>
            </details>`;
        $('#txtFalsificar').textContent = d.rol === 'profesor' ? 'Falsificar: hacerme Secretaría' : 'Falsificar: hacerme Profesor';
        actualizarVence();
    }

    function actualizarVence() {
        const txt = $('#txtVence');
        if (!txt || !estado.carne) return;
        const d = leerCarne(estado.carne);
        const total = d.vence - d.emitido;
        const resta = d.vence - ahora();
        const barra = $('#barraVence');
        if (resta > 0) {
            txt.textContent = `Vence en ${resta} s`;
            barra.style.width = Math.min(100, (resta / total) * 100) + '%';
        } else {
            txt.textContent = `Venció hace ${-resta} s`;
            barra.style.width = '0%';
        }
        const est = estadoCarne();
        const caja = $('#carne');
        if (!caja.classList.contains('carne-' + est.clase)) pintarCarne();
    }

    /* ---------- Abrir una puerta ---------- */
    async function abrir(idPuerta) {
        if (estado.ocupado) return;
        estado.ocupado = true;
        document.body.classList.add('ocupado');
        resaltar(document.querySelector(`.puerta[data-puerta="${idPuerta}"]`));

        const headers = { 'Accept': 'application/json' };
        if (estado.carne) headers['X-Carne'] = estado.carne;   // el navegador presenta el carné

        const quien = estado.carne ? (leerCarne(estado.carne) || {}).nombre || 'Desconocido' : 'Desconocido';
        const carneTxt = estadoCarne().texto;

        try {
            const res = await fetch(`puerta.php?puerta=${encodeURIComponent(idPuerta)}&modo=${estado.modo}`, { headers, cache: 'no-store' });
            const j = await res.json();
            await mostrarResultado(j, idPuerta, quien);
            agregarHistorial(j, idPuerta, quien, carneTxt);
        } catch (e) {
            $('#resultado').innerHTML = `<div class="inicio">${icono('alerta', 'grande')}<p><b>No se pudo contactar al servidor.</b></p><p>${esc(e.message)}</p></div>`;
        } finally {
            estado.ocupado = false;
            document.body.classList.remove('ocupado');
        }
    }

    async function mostrarResultado(j, idPuerta, quien) {
        const puerta = PUERTAS[idPuerta];
        const alerta = j.pasa && j.alerta;
        const final = !j.pasa ? 'no' : (alerta ? 'alerta' : 'ok');

        const preguntas = j.preguntas.map((p, i) => `
            <li class="pregunta" data-i="${i}">
                <span class="p-icono">${i + 1}</span>
                <span class="p-txt"><b>${esc(p.texto)}</b><small>${esc(p.detalle)}</small></span>
                <span class="p-resp"></span>
            </li>`).join('');

        $('#resultado').innerHTML = `
            <div class="recorrido">
                <div class="nodo">${icono('usuario')}<span>${esc(quien)}</span></div>
                <div class="tramo" id="tramo1"><i></i></div>
                <div class="nodo nodo-guardia">${icono('escudo')}<span>Guardia</span></div>
                <div class="tramo" id="tramo2"><i></i></div>
                <div class="nodo nodo-puerta" id="nodoPuerta">${icono('candado')}<span>${esc(puerta.titulo)}</span></div>
            </div>
            <ol class="preguntas">${preguntas}</ol>
            <div id="final"></div>`;

        $('#tramo1').classList.add('avanza');
        await esperar(450);

        const textos = { si: 'Sí', no: 'No', omitida: '—', no_se_pregunta: 'No se pregunta' };
        const iconos = { si: 'check', no: 'x', omitida: 'menos', no_se_pregunta: 'menos' };
        for (let i = 0; i < j.preguntas.length; i++) {
            const p = j.preguntas[i];
            const li = document.querySelector(`.pregunta[data-i="${i}"]`);
            li.classList.add('estado-' + p.estado);
            li.querySelector('.p-resp').innerHTML = `${icono(iconos[p.estado])} ${textos[p.estado]}`;
            await esperar(p.estado === 'si' || p.estado === 'no' ? 380 : 120);
        }

        const tramo2 = $('#tramo2');
        const nodoPuerta = $('#nodoPuerta');
        if (j.pasa) {
            tramo2.classList.add('avanza');
            await esperar(400);
            nodoPuerta.classList.add(alerta ? 'puerta-alerta' : 'puerta-abierta');
            nodoPuerta.querySelector('use').setAttribute('href', '#i-abierto');
        } else {
            tramo2.classList.add('cortado');
            nodoPuerta.classList.add('puerta-cerrada');
        }

        const titulos = { ok: 'Puede pasar', no: 'No puede pasar', alerta: 'Pasó… pero no debía' };
        const iconosFinal = { ok: 'check', no: 'x', alerta: 'alerta' };
        let contenido = '';
        if (j.contenido && j.contenido.filas.length) {
            contenido = `
                <div class="contenido ${alerta ? 'contenido-expuesto' : ''}">
                    <p class="contenido-titulo">${alerta ? icono('alerta') + ' Datos expuestos' : icono('abierto') + ' Lo que hay detrás de la puerta'}</p>
                    <div class="tabla-scroll"><table>
                        <thead><tr>${j.contenido.columnas.map((c) => `<th>${esc(c)}</th>`).join('')}</tr></thead>
                        <tbody>${j.contenido.filas.map((f) => `<tr>${f.map((c) => `<td>${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody>
                    </table></div>
                </div>`;
        }

        $('#final').innerHTML = `
            <div class="veredicto veredicto-${final}">
                <span class="v-icono">${icono(iconosFinal[final])}</span>
                <div><b>${titulos[final]}</b><span>${esc(j.motivo)}</span></div>
                <code class="v-http" title="Código HTTP de la respuesta">HTTP ${j.http}</code>
            </div>
            ${alerta ? `<div class="alerta-zt">${icono('escudo')} ${esc(j.alerta)}</div>` : ''}
            <div class="explicacion">
                ${icono('bombilla')}
                <p>${esc(j.explicacion)}</p>
                <span class="principio">${esc(j.principio)}</span>
            </div>
            ${contenido}`;
    }

    function agregarHistorial(j, idPuerta, quien, carneTxt) {
        const alerta = j.pasa && j.alerta;
        if (!j.pasa) cuenta.no++; else if (alerta) cuenta.alerta++; else cuenta.ok++;
        $('#cOk').textContent = `${cuenta.ok} pasaron`;
        $('#cNo').textContent = `${cuenta.no} bloqueados`;
        $('#cAlerta').textContent = `${cuenta.alerta} pasaron sin deber`;
        $('#cAlerta').hidden = cuenta.alerta === 0;

        const vacio = $('#historial .vacio');
        if (vacio) vacio.remove();
        const fila = document.createElement('tr');
        const res = !j.pasa ? '<span class="chip no">Bloqueado</span>'
            : alerta ? '<span class="chip alerta">Pasó sin deber</span>' : '<span class="chip ok">Pasó</span>';
        fila.innerHTML = `
            <td>${new Date().toLocaleTimeString()}</td>
            <td><span class="chip modo-${j.modo}">${j.modo === 'zerotrust' ? 'Zero Trust' : 'Tradicional'}</span></td>
            <td>${esc(quien)}</td>
            <td>${esc(carneTxt)}</td>
            <td>${esc(PUERTAS[idPuerta].titulo)}</td>
            <td>${res}</td>
            <td>${esc(j.motivo)}</td>`;
        $('#historial').prepend(fila);
    }

    /* ---------- Demo guiada ---------- */
    const PASOS = [
        {
            titulo: '¿Qué es Zero Trust?',
            decir: 'Imaginen la universidad como un edificio. En la seguridad tradicional, un guardia revisa tu carné solo en la entrada; después puedes abrir cualquier puerta. En Zero Trust hay un guardia en CADA puerta y siempre hace 4 preguntas: ¿traes carné?, ¿es auténtico?, ¿sigue vigente? y ¿tienes permiso para esta puerta? Vamos a verlo.',
            accion: null
        },
        {
            titulo: 'Cesar (Profesor) abre Calificaciones',
            decir: 'Cesar es profesor y quiere ver las calificaciones. El guardia hace las 4 preguntas y todas dan "sí": puede pasar. Fíjense que aunque es profesor, lo revisan igual. Eso es "nunca confiar, siempre verificar".',
            accion: async () => { ponerModo('zerotrust'); await entrar('cesar'); await esperar(400); await abrir('notas'); }
        },
        {
            titulo: 'Nicole (Secretaría) intenta abrir Calificaciones',
            decir: 'Nicole trabaja en Secretaría. Su carné es auténtico y está vigente: el guardia sabe perfectamente quién es. Pero las calificaciones son solo para profesores, así que no pasa. Esto se llama MÍNIMO PRIVILEGIO: cada persona abre solo lo que necesita para su trabajo.',
            accion: async () => { ponerModo('zerotrust'); await entrar('nicole'); await esperar(400); await abrir('notas'); }
        },
        {
            titulo: 'Nicole abre Matrícula',
            decir: 'Con el mismo carné, Nicole sí puede abrir Matrícula, porque es su trabajo. El guardia no la bloquea por ser ella, sino por la puerta que intenta abrir.',
            accion: async () => { ponerModo('zerotrust'); if (estado.persona !== 'nicole' || estado.tipo !== 'original') await entrar('nicole'); await abrir('matricula'); }
        },
        {
            titulo: 'Angel (Estudiante) intenta ver Calificaciones',
            decir: 'Angel es estudiante. Puede ver su perfil, pero si intenta ver las notas de todos, el guardia lo detiene en la pregunta 4: no tiene permiso.',
            accion: async () => { ponerModo('zerotrust'); await entrar('angel'); await esperar(400); await abrir('notas'); }
        },
        {
            titulo: 'Angel hace trampa: falsifica su carné',
            decir: 'Ahora Angel edita su carné en el navegador y cambia "Estudiante" por "Profesor". Pero el carné tiene un SELLO que el servidor calculó con una clave secreta. Al cambiar el texto, el sello ya no coincide, y Angel no puede fabricar uno nuevo porque no tiene la clave. El guardia lo detecta en la pregunta 2.',
            accion: async () => { ponerModo('zerotrust'); await entrar('angel'); await esperar(300); falsificar(); await esperar(900); await abrir('notas'); }
        },
        {
            titulo: 'Angel usa un carné vencido',
            decir: 'Un carné auténtico también caduca. Este venció hace un minuto. Aunque Angel SÍ tiene permiso para ver su perfil, el guardia no lo deja pasar. Así, si alguien roba un carné, solo le sirve por poco tiempo.',
            accion: async () => { ponerModo('zerotrust'); await entrar('angel', true); await esperar(500); await abrir('perfil'); }
        },
        {
            titulo: 'Alguien sin carné',
            decir: 'Alguien intenta entrar sin identificarse. En Zero Trust no importa si ya está dentro del edificio o conectado a la red de la universidad: sin carné, no pasa ninguna puerta.',
            accion: async () => { ponerModo('zerotrust'); sinCarne(); await esperar(400); await abrir('perfil'); }
        },
        {
            titulo: '¿Y sin Zero Trust? Modo tradicional',
            decir: 'Cambiamos al modelo tradicional y repetimos la trampa de Angel. Ahora el guardia solo pregunta si trae carné y confía en lo que dice. ¡Angel ve todas las calificaciones! Esto es lo que pasa en muchos sistemas reales, y por eso existe Zero Trust.',
            accion: async () => { ponerModo('tradicional'); await entrar('angel'); await esperar(300); falsificar(); await esperar(900); await abrir('notas'); }
        },
        {
            titulo: 'Resumen',
            decir: 'Zero Trust no es un programa que se instala: es una forma de diseñar la seguridad. Uno: verificar siempre, en cada puerta. Dos: dar el mínimo permiso necesario. Tres: asumir que puede haber intrusos, por eso se revisa el sello y el vencimiento. ¿Preguntas?',
            accion: async () => { ponerModo('zerotrust'); }
        }
    ];
    let pasoActual = 0;

    function pintarPaso() {
        const p = PASOS[pasoActual];
        $('#demoNum').textContent = `Paso ${pasoActual + 1} de ${PASOS.length}`;
        $('#demoTitulo').textContent = p.titulo;
        $('#demoDecir').textContent = p.decir;
        $('#demoEjecutar').hidden = !p.accion;
        $('#demoAnterior').disabled = pasoActual === 0;
        $('#demoSiguiente').disabled = pasoActual === PASOS.length - 1;
        $('#demoPuntos').innerHTML = PASOS.map((_, i) =>
            `<button type="button" class="punto ${i === pasoActual ? 'actual' : ''} ${i < pasoActual ? 'hecho' : ''}" data-paso="${i}" title="Paso ${i + 1}"></button>`).join('');
    }

    async function ejecutarPaso() {
        const p = PASOS[pasoActual];
        if (!p.accion || estado.ocupado) return;
        $('#demoEjecutar').disabled = true;
        try { await p.accion(); } finally { $('#demoEjecutar').disabled = false; }
    }

    function abrirDemo(abierta) {
        $('#demo').hidden = !abierta;
        $('#btnDemo').classList.toggle('activo', abierta);
        if (abierta) { pintarPaso(); $('#demo').scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
    }

    /* ---------- Eventos ---------- */
    $$('.persona').forEach((b) => b.addEventListener('click', () => entrar(b.dataset.persona)));
    $$('.puerta').forEach((b) => b.addEventListener('click', () => abrir(b.dataset.puerta)));
    $$('.selector-modo button').forEach((b) => b.addEventListener('click', () => {
        ponerModo(b.dataset.modo);
        avisar(b.dataset.modo === 'zerotrust'
            ? 'Modo Zero Trust: el guardia hace las 4 preguntas en cada puerta.'
            : 'Modo tradicional: el guardia solo revisa que haya carné y confía en lo que dice.', b.dataset.modo);
    }));

    $('#btnFalsificar').addEventListener('click', falsificar);
    $('#btnVencido').addEventListener('click', async () => {
        await entrar(estado.persona || 'angel', true);
        avisar('Ahora tienes un carné auténtico que venció hace un minuto.', 'trampa');
    });
    $('#btnSinCarne').addEventListener('click', () => { sinCarne(); avisar('Ya no tienes carné.', 'trampa'); });
    $('#btnNuevo').addEventListener('click', async () => {
        await entrar(estado.persona || 'angel');
        avisar('Carné nuevo, original y vigente.');
    });
    $('#btnLimpiar').addEventListener('click', () => {
        cuenta.ok = cuenta.no = cuenta.alerta = 0;
        $('#cOk').textContent = '0 pasaron';
        $('#cNo').textContent = '0 bloqueados';
        $('#cAlerta').hidden = true;
        $('#historial').innerHTML = '<tr class="vacio"><td colspan="7">Todavía no hay intentos.</td></tr>';
    });

    $('#btnDemo').addEventListener('click', () => abrirDemo($('#demo').hidden));
    $('#demoCerrar').addEventListener('click', () => abrirDemo(false));
    $('#demoAnterior').addEventListener('click', () => { if (pasoActual > 0) { pasoActual--; pintarPaso(); } });
    $('#demoSiguiente').addEventListener('click', () => { if (pasoActual < PASOS.length - 1) { pasoActual++; pintarPaso(); } });
    $('#demoEjecutar').addEventListener('click', ejecutarPaso);
    $('#demoPuntos').addEventListener('click', (e) => {
        const b = e.target.closest('.punto');
        if (b) { pasoActual = +b.dataset.paso; pintarPaso(); }
    });

    // Atajos de teclado durante la demo: ← → para moverse, Enter para ejecutar
    document.addEventListener('keydown', (e) => {
        if ($('#demo').hidden || e.target.closest('input, textarea, select, summary')) return;
        if (e.key === 'ArrowRight') $('#demoSiguiente').click();
        else if (e.key === 'ArrowLeft') $('#demoAnterior').click();
        else if (e.key === 'Enter' && !e.target.closest('button')) { e.preventDefault(); ejecutarPaso(); }
    });

    pintarCarne();
    setInterval(actualizarVence, 1000);
    window.zt = { entrar, abrir, falsificar, sinCarne, ponerModo, PASOS, estado };   // para pruebas
})();
</script>
</body>
</html>
