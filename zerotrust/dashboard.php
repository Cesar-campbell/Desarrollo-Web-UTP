<?php
/**
 * dashboard.php — Panel de demostración.
 *
 * La página en sí no contiene datos sensibles: es solo la "consola" del usuario.
 * Todo dato protegido se pide a /api/ con fetch() y cada petición pasa por el gateway.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth/jwt.php';

header('Cache-Control: no-store');

$escenarios = [
    1 => ['Profesor consulta notas',          'Login como profesor → GET notas',                        '200'],
    2 => ['Asistente intenta ver notas',       'Login como asistente → GET notas (RBAC)',                 '403'],
    3 => ['Estudiante pide datos sensibles',   'Login como estudiante → GET notas y matrícula',           '403'],
    4 => ['Petición sin token',                'GET notas sin header Authorization',                      '401'],
    5 => ['Token modificado manualmente',      'Envía el token del editor (si no lo tocas, se altera 1 carácter)', '401'],
    6 => ['Token expirado',                    'Espera a que el token caduque (' . JWT_TTL . ' s) y reintenta', '401'],
    7 => ['Atacar: cambiar rol en el navegador', 'Estudiante edita su rol a "profesor" sin re-firmar',    '401'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel · Laboratorio Zero Trust UTP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="pagina-dashboard">

<header class="topbar">
    <div class="marca">
        <span class="logo">UTP</span>
        <div>
            <strong>Laboratorio Zero Trust</strong>
            <small>FISC · Nunca confiar, siempre verificar</small>
        </div>
    </div>

    <div id="sesion" class="sesion sesion-vacia" title="Datos leídos del token en el navegador (sin verificar: solo el servidor puede verificar la firma)">
        Sin token
    </div>

    <div class="acciones">
        <button id="btnFull" class="btn btn-ghost" type="button">⛶ Pantalla completa</button>
        <button id="btnLogout" class="btn btn-ghost" type="button">Cerrar sesión</button>
    </div>
</header>

<main class="layout">
    <!-- Columna izquierda: escenarios y herramientas -->
    <section class="col-izq">
        <div class="panel">
            <h2>Escenarios de demostración</h2>
            <ol class="escenarios">
                <?php foreach ($escenarios as $n => [$titulo, $desc, $esperado]): ?>
                    <li>
                        <button type="button" class="escenario<?= $n === 7 ? ' escenario-ataque' : '' ?>" data-esc="<?= $n ?>">
                            <span class="num"><?= $n ?></span>
                            <span class="txt">
                                <strong><?= htmlspecialchars($titulo) ?></strong>
                                <small><?= htmlspecialchars($desc) ?></small>
                            </span>
                            <span class="esperado <?= $esperado === '200' ? 'esp-ok' : 'esp-err' ?>"><?= $esperado ?></span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <div class="panel">
            <h2>Token en el navegador <small>localStorage["zt_token"]</small></h2>
            <div class="timer"><div id="timerBarra" class="timer-barra"></div></div>
            <div id="tokenPartes" class="token-partes"><span class="vacio">No hay token guardado.</span></div>
            <div class="token-decod">
                <div>
                    <h3>Header</h3>
                    <pre id="tokHeader">—</pre>
                </div>
                <div>
                    <h3>Payload <small>(sin verificar)</small></h3>
                    <pre id="tokPayload">—</pre>
                </div>
            </div>

            <label for="editor" class="etiqueta">Editor de token (escenario 5)</label>
            <textarea id="editor" class="editor" spellcheck="false" rows="4"
                      placeholder="Pega o edita un JWT aquí…"></textarea>
            <div class="fila">
                <button id="btnGuardarEditor" class="btn btn-secundario" type="button">Guardar en localStorage</button>
                <button id="btnRestaurarEditor" class="btn btn-ghost-oscuro" type="button">Restaurar</button>
            </div>
        </div>

        <div class="panel">
            <h2>Petición manual</h2>
            <div class="fila">
                <select id="selEndpoint" class="select">
                    <option value="api/whoami.php">GET /api/whoami.php · cualquier rol</option>
                    <option value="api/notas.php">GET /api/notas.php · profesor</option>
                    <option value="api/matricula.php">GET /api/matricula.php · asistente</option>
                </select>
                <button id="btnEnviar" class="btn btn-primario" type="button">Enviar con token actual</button>
            </div>
            <div class="fila login-rapido">
                <span>Iniciar sesión como:</span>
                <button type="button" class="btn btn-chip" data-login="profesor">profesor</button>
                <button type="button" class="btn btn-chip" data-login="asistente">asistente</button>
                <button type="button" class="btn btn-chip" data-login="estudiante">estudiante</button>
            </div>
        </div>
    </section>

    <!-- Columna derecha: log visual -->
    <section class="col-der panel">
        <div class="log-cab">
            <h2>Registro de peticiones</h2>
            <div class="contadores">
                <span class="cont cont-ok"><b id="cOk">0</b> permitidas</span>
                <span class="cont cont-err"><b id="cErr">0</b> bloqueadas</span>
            </div>
            <button id="btnLimpiar" class="btn btn-ghost-oscuro" type="button">Limpiar</button>
        </div>
        <div id="log" class="log">
            <p class="vacio" id="logVacio">Ejecuta un escenario para ver cómo el gateway verifica cada petición.</p>
        </div>
    </section>
</main>

<script>
(function () {
    'use strict';

    const CLAVE = 'zt_token';
    const $ = (s) => document.querySelector(s);
    const contadores = { ok: 0, err: 0 };

    /* ---------- Utilidades ---------- */

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function b64urlDecode(s) {
        s = s.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4) s += '=';
        const bin = atob(s);
        return new TextDecoder().decode(Uint8Array.from(bin, (c) => c.charCodeAt(0)));
    }

    function b64urlEncode(str) {
        let bin = '';
        new TextEncoder().encode(str).forEach((b) => { bin += String.fromCharCode(b); });
        return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    function getToken() {
        try { return localStorage.getItem(CLAVE); } catch (e) { return null; }
    }

    function setToken(t) {
        try {
            if (t) localStorage.setItem(CLAVE, t); else localStorage.removeItem(CLAVE);
        } catch (e) { /* almacenamiento no disponible */ }
        pintarToken();
    }

    /** Decodifica SIN verificar (el navegador no tiene la clave secreta). */
    function decodificar(token) {
        if (!token) return null;
        const partes = token.split('.');
        if (partes.length !== 3) return { partes, header: null, payload: null };
        let header = null, payload = null;
        try { header = JSON.parse(b64urlDecode(partes[0])); } catch (e) {}
        try { payload = JSON.parse(b64urlDecode(partes[1])); } catch (e) {}
        return { partes, header, payload };
    }

    // Desfase (s) entre el reloj del servidor y el del navegador, medido con el header Date.
    // Así la cuenta atrás coincide con lo que decide el servidor aunque los relojes difieran.
    let desfase = 0;
    function medirDesfase(res) {
        const fecha = Date.parse(res.headers.get('Date') || '');
        if (!isNaN(fecha)) desfase = Math.round((fecha - Date.now()) / 1000);
    }

    const ahora = () => Math.floor(Date.now() / 1000) + desfase;
    const esperar = (ms) => new Promise((r) => setTimeout(r, ms));

    /* ---------- Vista del token ---------- */

    function pintarToken() {
        const token = getToken();
        const d = decodificar(token);
        $('#editor').value = token || '';

        if (!d) {
            $('#tokenPartes').innerHTML = '<span class="vacio">No hay token guardado.</span>';
            $('#tokHeader').textContent = '—';
            $('#tokPayload').textContent = '—';
        } else {
            const [h, p, s] = d.partes;
            $('#tokenPartes').innerHTML = d.partes.length === 3
                ? `<span class="tp-h">${esc(h)}</span>.<span class="tp-p">${esc(p)}</span>.<span class="tp-s">${esc(s)}</span>`
                : `<span class="tp-x">${esc(token)}</span>`;
            $('#tokHeader').textContent = d.header ? JSON.stringify(d.header, null, 2) : '(ilegible)';
            $('#tokPayload').textContent = d.payload ? JSON.stringify(d.payload, null, 2) : '(ilegible)';
        }
        actualizarReloj();
    }

    function actualizarReloj() {
        const d = decodificar(getToken());
        const caja = $('#sesion');
        const barra = $('#timerBarra');

        if (!d || !d.payload) {
            caja.className = 'sesion sesion-vacia';
            caja.textContent = d ? 'Token ilegible' : 'Sin token';
            barra.style.width = '0%';
            return;
        }

        const p = d.payload;
        const total = Math.max(1, (p.exp || 0) - (p.iat || 0));
        const resta = (p.exp || 0) - ahora();
        const vivo = resta > 0;

        caja.className = 'sesion ' + (vivo ? 'sesion-activa' : 'sesion-expirada');
        caja.innerHTML =
            `<span class="ses-user">👤 ${esc(p.sub)}</span>` +
            `<span class="ses-rol">${esc(p.rol)} · ${esc(p.facultad)}</span>` +
            `<span class="ses-tiempo">${vivo ? '⏱ ' + resta + ' s' : 'EXPIRADO'}</span>`;

        const pct = vivo ? Math.min(100, (resta / total) * 100) : 0;
        barra.style.width = pct + '%';
        barra.className = 'timer-barra' + (pct < 25 ? ' timer-bajo' : '');
    }

    /* ---------- Log visual ---------- */

    function rutaDe(endpoint) {
        return new URL(endpoint, location.href).pathname;
    }

    function nodosHtml(nodos) {
        return (nodos || []).map((n, i) => {
            const flecha = i === 0 ? '' :
                `<span class="flecha ${n.estado === 'no_alcanzado' ? 'flecha-cortada' : ''}">${n.estado === 'no_alcanzado' ? '✕' : '→'}</span>`;
            return flecha +
                `<span class="nodo nodo-${esc(n.estado)}"><b>${esc(n.nodo)}</b><small>${esc(n.detalle)}</small></span>`;
        }).join('');
    }

    function verificacionesHtml(lista) {
        const icono = { ok: '✓', fallo: '✗', omitido: '–' };
        return (lista || []).map((v) =>
            `<span class="chk chk-${esc(v.estado)}">${icono[v.estado] || ''} ${esc(v.nombre)}</span>`
        ).join('');
    }

    function insertarEnLog(el) {
        const vacio = $('#logVacio');
        if (vacio) vacio.remove();
        $('#log').prepend(el);
    }

    function registrar(e) {
        const ok = !!e.ok;
        contadores[ok ? 'ok' : 'err']++;
        $('#cOk').textContent = contadores.ok;
        $('#cErr').textContent = contadores.err;

        const art = document.createElement('article');
        art.className = 'entrada ' + (ok ? 'entrada-ok' : 'entrada-err') + (e.tipo === 'auth' ? ' entrada-auth' : '');

        const tokenTxt = e.token === undefined ? '' :
            `<p class="mini"><b>Token enviado:</b> <code>${e.token ? esc(e.token.slice(0, 40)) + '…' + esc(e.token.slice(-12)) : '(ninguno)'}</code></p>`;

        art.innerHTML = `
            <header class="entrada-cab">
                <span class="metodo">${esc(e.metodo)}</span>
                <code class="endpoint">${esc(e.endpoint)}</code>
                <span class="http http-${ok ? 'ok' : 'err'}">${e.http || '—'}</span>
                <span class="decision">${ok ? '✅ PERMITIDO' : '❌ BLOQUEADO'}</span>
                <span class="hora">${new Date().toLocaleTimeString()} · ${e.ms} ms</span>
            </header>
            ${e.escenario ? `<p class="esc-tag">${esc(e.escenario)}</p>` : ''}
            <p class="motivo">${esc(e.motivo)}</p>
            <div class="nodos">${nodosHtml(e.nodos)}</div>
            ${e.verificaciones && e.verificaciones.length ? `<div class="chks">${verificacionesHtml(e.verificaciones)}</div>` : ''}
            <details>
                <summary>Detalles de la respuesta</summary>
                ${tokenTxt}
                <pre>${esc(e.crudo !== undefined ? e.crudo : JSON.stringify(e.cuerpo, null, 2))}</pre>
            </details>`;
        insertarEnLog(art);
    }

    function nota(texto, clase) {
        const div = document.createElement('div');
        div.className = 'nota ' + (clase || '');
        div.innerHTML = `<span class="hora">${new Date().toLocaleTimeString()}</span> ${texto}`;
        insertarEnLog(div);
        return div;
    }

    /* ---------- Peticiones ---------- */

    async function login(usuario, escenario) {
        const t0 = performance.now();
        let http = 0, cuerpo = null;
        try {
            const res = await fetch('index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ usuario, password: 'pass123' }),
                cache: 'no-store'
            });
            medirDesfase(res);
            http = res.status;
            cuerpo = await res.json();
        } catch (err) {
            cuerpo = { ok: false, motivo: 'Error de red: ' + err.message };
        }
        registrar({
            tipo: 'auth', escenario, metodo: 'POST', endpoint: rutaDe('index.php'),
            http, ok: cuerpo.ok, motivo: cuerpo.motivo, nodos: cuerpo.nodos,
            cuerpo: { usuario, payload: cuerpo.payload }, ms: Math.round(performance.now() - t0)
        });
        if (cuerpo.ok) setToken(cuerpo.token);
        return cuerpo.ok ? cuerpo.token : null;
    }

    /** token: string = enviar ese token; null = no enviar header Authorization. */
    async function llamar(endpoint, token, escenario) {
        const headers = { 'Accept': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;

        const t0 = performance.now();
        let http = 0, cuerpo = null, crudo;
        try {
            const res = await fetch(endpoint, { headers, cache: 'no-store' });
            medirDesfase(res);
            http = res.status;
            const texto = await res.text();
            try { cuerpo = JSON.parse(texto); } catch (e) { crudo = texto; }
        } catch (err) {
            crudo = 'Error de red: ' + err.message;
        }

        const motivo = cuerpo ? cuerpo.motivo
            : (http ? 'El servidor no respondió JSON (¿error de PHP?)' : crudo);

        registrar({
            escenario, metodo: 'GET', endpoint: rutaDe(endpoint), http,
            ok: !!(cuerpo && cuerpo.ok), motivo,
            nodos: cuerpo ? cuerpo.nodos : [
                { nodo: 'Usuario', estado: 'ok', detalle: 'Petición enviada' },
                { nodo: 'Servidor', estado: 'bloqueado', detalle: 'Respuesta inesperada' }
            ],
            verificaciones: cuerpo ? cuerpo.verificaciones : [],
            cuerpo, crudo, token, ms: Math.round(performance.now() - t0)
        });
        return cuerpo;
    }

    /** Devuelve el token actual si sigue vigente; si no, inicia sesión con el usuario dado. */
    async function tokenVigente(usuarioPorDefecto, escenario) {
        const token = getToken();
        const d = decodificar(token);
        if (d && d.payload && d.payload.exp > ahora() + 2) return token;
        return login(usuarioPorDefecto, escenario);
    }

    /* ---------- Escenarios ---------- */

    let esperaExpiracion = null; // para cancelar el escenario 6

    const escenarios = {
        1: async (t) => {
            const tok = await login('profesor', t);
            if (tok) await llamar('api/notas.php', tok, t);
        },
        2: async (t) => {
            const tok = await login('asistente', t);
            if (tok) await llamar('api/notas.php', tok, t);
        },
        3: async (t) => {
            const tok = await login('estudiante', t);
            if (!tok) return;
            await llamar('api/notas.php', tok, t);
            await llamar('api/matricula.php', tok, t);
        },
        4: async (t) => {
            nota('Se envía la petición <b>sin</b> header Authorization.');
            await llamar('api/notas.php', null, t);
        },
        5: async (t) => {
            let tok = $('#editor').value.trim();
            if (!tok) {
                tok = await login('profesor', t);
                if (!tok) return;
            }
            if (tok === getToken()) {
                // El usuario no lo editó: alteramos un carácter del payload
                const partes = tok.split('.');
                if (partes.length === 3 && partes[1].length > 2) {
                    const i = Math.floor(partes[1].length / 2);
                    const c = partes[1][i];
                    partes[1] = partes[1].slice(0, i) + (c === 'A' ? 'B' : 'A') + partes[1].slice(i + 1);
                    tok = partes.join('.');
                    nota(`Token alterado a mano: carácter ${i + 1} del payload cambiado de <code>${esc(c)}</code> a <code>${c === 'A' ? 'B' : 'A'}</code>.`, 'nota-aviso');
                }
                $('#editor').value = tok;
                $('#editor').classList.add('editor-alterado');
                setTimeout(() => $('#editor').classList.remove('editor-alterado'), 1500);
            } else {
                nota('Se envía el token tal como está en el editor.', 'nota-aviso');
            }
            await llamar('api/notas.php', tok, t);
        },
        6: async (t, boton) => {
            if (esperaExpiracion) { esperaExpiracion.cancelar(); return; }

            const tok = await tokenVigente('profesor', t);
            if (!tok) return;
            const exp = decodificar(tok).payload.exp;

            // Se guarda este token concreto; aunque otro escenario cambie de usuario, se usa éste.
            const aviso = nota('', 'nota-espera');
            let cancelado = false;
            esperaExpiracion = { cancelar: () => { cancelado = true; } };
            boton.classList.add('esperando');

            while (!cancelado && ahora() <= exp) {
                aviso.innerHTML = `⏳ Esperando a que el token de <b>${esc(decodificar(tok).payload.sub)}</b> expire… ` +
                    `<b>${exp - ahora() + 1} s</b> <small>(pulsa el escenario 6 otra vez para cancelar)</small>`;
                await esperar(250);
            }
            esperaExpiracion = null;
            boton.classList.remove('esperando');

            if (cancelado) { aviso.innerHTML = 'Espera del escenario 6 cancelada.'; return; }
            aviso.innerHTML = '⌛ El token expiró. Se reintenta con el <b>mismo</b> token.';
            // Si el reloj del servidor aún no llegó a exp, se vuelve a intentar hasta que lo rechace.
            for (let intento = 0; intento < 5; intento++) {
                const r = await llamar('api/notas.php', tok, t);
                if (!r || !r.ok) break;
                nota('El servidor todavía acepta el token (relojes desfasados); se reintenta en 2 s…', 'nota-aviso');
                await esperar(2000);
            }
        },
        7: async (t) => {
            // El atacante es un estudiante con un token legítimo y vigente
            const tok = await login('estudiante', t);
            if (!tok) return;
            const d = decodificar(tok);
            const rolOriginal = d.payload.rol;
            const falso = Object.assign({}, d.payload, { rol: 'profesor' });
            const falsificado = d.partes[0] + '.' + b64urlEncode(JSON.stringify(falso)) + '.' + d.partes[2];

            setToken(falsificado); // el atacante reescribe su propio localStorage
            nota(`⚠ <b>Ataque:</b> payload editado en localStorage — rol <code>${esc(rolOriginal)}</code> → <code>profesor</code>. ` +
                 'Se reutiliza la firma original porque el navegador no conoce la clave secreta.', 'nota-ataque');
            await llamar('api/notas.php', falsificado, t);
        }
    };

    document.querySelectorAll('.escenario').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const n = btn.dataset.esc;
            const titulo = `Escenario ${n}: ${btn.querySelector('strong').textContent}`;
            if (btn.classList.contains('corriendo') && n !== '6') return;
            btn.classList.add('corriendo');
            try { await escenarios[n](titulo, btn); }
            finally { btn.classList.remove('corriendo'); }
        });
    });

    /* ---------- Controles ---------- */

    $('#btnEnviar').addEventListener('click', () => {
        llamar($('#selEndpoint').value, getToken(), 'Petición manual');
    });

    document.querySelectorAll('[data-login]').forEach((b) =>
        b.addEventListener('click', () => login(b.dataset.login, 'Cambio de usuario'))
    );

    $('#btnGuardarEditor').addEventListener('click', () => {
        setToken($('#editor').value.trim() || null);
        nota('Token del editor guardado en localStorage.', 'nota-aviso');
    });

    $('#btnRestaurarEditor').addEventListener('click', pintarToken);

    $('#btnLimpiar').addEventListener('click', () => {
        contadores.ok = contadores.err = 0;
        $('#cOk').textContent = $('#cErr').textContent = '0';
        $('#log').innerHTML = '<p class="vacio" id="logVacio">Registro vacío.</p>';
    });

    $('#btnLogout').addEventListener('click', () => {
        setToken(null);
        location.href = 'index.php';
    });

    $('#btnFull').addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else if (document.documentElement.requestFullscreen) document.documentElement.requestFullscreen();
    });

    window.addEventListener('storage', (ev) => { if (ev.key === CLAVE) pintarToken(); });

    pintarToken();
    setInterval(actualizarReloj, 1000);
})();
</script>
</body>
</html>
