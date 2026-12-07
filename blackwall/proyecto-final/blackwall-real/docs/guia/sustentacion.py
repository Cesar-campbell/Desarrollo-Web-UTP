#!/usr/bin/env python3
"""Guía de sustentación (corta y fácil) de Blackwall.
Uso: python3 docs/guia/sustentacion.py → docs/Guia-Sustentacion-Blackwall.pdf"""
import os
import subprocess
import sys

AQUI = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, AQUI)
from base import CSS, nota, tabla  # noqa: E402
from diagramas import AZ, AZ2, GR, RO, SOFT, TX, VE, _flecha, _lab, _svg  # noqa: E402

DOCS = os.path.dirname(AQUI)
HTML = os.path.join(AQUI, "sustentacion.html")
PDF = os.path.join(DOCS, "Guia-Sustentacion-Blackwall.pdf")
LOGO = '<svg width="54" height="54" viewBox="0 0 64 64"><circle cx="32" cy="32" r="26" fill="none" stroke="#e8f0f9" stroke-width="5" stroke-dasharray="42 12.45" transform="rotate(-80 32 32)"/><circle cx="32" cy="32" r="16" fill="#0a4d8c"/><path d="M26.5 31v-3.5a5.5 5.5 0 0 1 11 0V31" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/><rect x="23.5" y="30.5" width="17" height="13" rx="2.5" fill="#fff"/><circle cx="32" cy="36" r="2" fill="#0a4d8c"/><rect x="31.2" y="37" width="1.6" height="3.6" rx=".6" fill="#0a4d8c"/></svg>'
EXTRA = """
@page{@bottom-left{content:"Blackwall · Guía de sustentación"}}
section.sec{break-before:auto;margin-top:7mm}section.sec h1{font-size:16pt;break-after:avoid}section.salto{break-before:page;margin-top:0}
td:first-child{white-space:nowrap}td.w{white-space:normal}
.card{border:1px solid var(--line);border-radius:7px;margin:.8em 0;break-inside:avoid;overflow:hidden}
.card .h{background:var(--azul);color:#fff;padding:.35em .8em;font-weight:700;font-size:9.6pt;display:flex;justify-content:space-between}
.card .h span{font-weight:600;opacity:.85}
.card dl{margin:0;padding:.4em .8em .5em;display:grid;grid-template-columns:22mm 1fr;gap:.25em .6em;font-size:8.7pt}
.card dt{font-weight:700;color:var(--azul2)}.card dd{margin:0}
.fig{margin:.6em 0;break-inside:avoid}.fig .cap{font-size:8.6pt;font-weight:600;color:var(--azul);margin-top:.2em}
.say{font-style:italic;color:#33425a}
.paso{display:grid;grid-template-columns:7mm 1fr;gap:.2em .6em;margin:.35em 0;break-inside:avoid;font-size:9pt}
.paso b.n{background:var(--azul2);color:#fff;border-radius:50%;width:6mm;height:6mm;text-align:center;font:700 8.4pt/6mm Inter}
"""

S = []


def sec(n, t, h, salto=False):
    S.append((n, t, h, salto))


def fig(svg, pie, ancho="100%"):
    return f'<div class="fig"><div style="width:{ancho};margin:0 auto">{svg}</div><div class="cap">{pie}</div></div>'


# =============================================================================================== diagramas (simples, poco texto)
ESTILO = {  # relleno, borde, color del título, color del subtítulo
    "n": (SOFT, AZ, AZ2, GR), "a": (AZ, AZ, "#fff", "#cfe0f2"), "d": (AZ2, AZ2, "#fff", "#cfe0f2"),
    "v": ("#e6f6ec", VE, VE, VE), "r": ("#fdecec", RO, RO, RO), "c": ("#f4f6f9", "#9aa6b5", TX, GR),
}
COL = {"n": ("b", AZ), "a": ("b", AZ), "d": ("b", AZ), "v": ("v", VE), "r": ("r", RO), "c": ("g", GR)}


def _box(x, y, w, h, t, s="", k="n", ft=15, fs=12):
    f, b, ct, cs = ESTILO[k]
    o = f'<rect x="{x:.1f}" y="{y}" width="{w:.1f}" height="{h}" rx="12" fill="{f}" stroke="{b}" stroke-width="2"/>'
    ty = y + h / 2 + (-2 if s else 5)
    o += f'<text x="{x + w / 2:.1f}" y="{ty}" text-anchor="middle" font-size="{ft}" font-weight="700" fill="{ct}">{t}</text>'
    if s:
        o += f'<text x="{x + w / 2:.1f}" y="{y + h / 2 + 16}" text-anchor="middle" font-size="{fs}" fill="{cs}">{s}</text>'
    return o


def flujo(p, pasos, etiquetas=None, debajo=None, falla=None, numerar=False, alto=None, pie=None):
    """Fila de pasos con flechas. debajo: {indice: (titulo, sub, estilo)}. falla: (titulo, sub, [indices]) caja roja ancha."""
    n = len(pasos)
    gap = 56 if etiquetas else 30
    M = 16
    w = (760 - 2 * M - (n - 1) * gap) / n
    y, h = 34, 70
    xs = [M + i * (w + gap) for i in range(n)]
    o = []
    for i, (t, s, k) in enumerate(pasos):
        o.append(_box(xs[i], y, w, h, t, s, k))
        if numerar:
            o.append(f'<circle cx="{xs[i] + 4:.1f}" cy="{y}" r="13" fill="{AM_}" stroke="#fff" stroke-width="2"/>'
                     f'<text x="{xs[i] + 4:.1f}" y="{y + 5}" text-anchor="middle" font-size="13" font-weight="800" fill="#fff">{i + 1}</text>')
        if i:
            kk = pasos[i][2]
            c, col = ("v", VE) if kk == "v" else ("b", AZ)
            o.append(_flecha([(xs[i - 1] + w + 3, y + h / 2), (xs[i] - 3, y + h / 2)], p, c, col, w=2.4))
            if etiquetas and etiquetas[i - 1]:
                o.append(_lab(xs[i] - gap / 2, y + h / 2 - 14, etiquetas[i - 1], AZ2, 11))
    ymax = y + h
    if debajo:
        for i, (t, s, k) in debajo.items():
            c, col = COL[k]
            o.append(_flecha([(xs[i] + w / 2, y + h + 3), (xs[i] + w / 2, y + h + 38)], p, c, col, k == "c", 2))
            o.append(_box(xs[i], y + h + 40, w, 54, t, s, k, 13, 11.5))
        ymax = y + h + 94
    if falla:
        t, s, idx = falla
        for i in idx:
            o.append(_flecha([(xs[i] + w / 2, y + h + 3), (xs[i] + w / 2, y + h + 44)], p, "r", RO, True, 1.8))
        x0, x1 = xs[idx[0]], xs[idx[-1]] + w
        o.append(_box(x0, y + h + 46, x1 - x0, 50, t, s, "r", 15, 12))
        ymax = y + h + 96
    if pie:
        o.append(f'<text x="380" y="{ymax + 30}" text-anchor="middle" font-size="12.5" fill="{TX}">{pie}</text>')
        ymax += 36
    return _svg(760, alto or ymax + 14, "".join(o), "diagrama", p)


AM_ = "#b45309"


def d_piezas():
    return flujo("pi", [("Navegador", "tú", "n"), ("Aplicación", "Blackwall", "d"), ("Keycloak", "el portero", "a"), ("OpenLDAP", "usuarios y grupos", "n")],
                 etiquetas=["HTTPS", "HTTPS", "LDAPS"], debajo={1: ("SQLite", "casos y auditoría", "c"), 2: ("PostgreSQL", "datos de Keycloak", "c")},
)


def d_identidad():
    return flujo("id", [("Usuario", "usuario y clave", "n"), ("Keycloak", "revisa", "a"), ("Directorio", "¿clave correcta?", "n"), ("Celular", "código TOTP", "n"), ("Entra", "sesión abierta", "v")],
                 debajo={2: ("Rechazado", "5 fallos = bloqueo", "r"), 3: ("Rechazado", "código malo", "r")}, numerar=True)


def d_login():
    return flujo("lg", [("Navegador", "pide entrar", "n"), ("Keycloak", "clave + TOTP", "a"), ("Keycloak", "da un código", "a"), ("Aplicación", "lo canjea por tokens", "d"), ("Aplicación", "valida y abre sesión", "d")],
                 debajo={0: ("PKCE", "state · nonce", "c"), 3: ("code_verifier", "", "c"), 4: ("Valida el token", "ver diagrama D", "c")}, numerar=True)


def d_token():
    return flujo("tk", [("Firma", "¿es de Keycloak?", "n"), ("Emisor", "¿quién lo emitió?", "n"), ("Audiencia", "¿es para mí?", "n"), ("Vigencia", "¿no ha vencido?", "n"), ("Aceptado", "se leen roles", "v")],
                 falla=("Falla una → 401", "no autenticado y queda en auditoría", [0, 1, 2, 3]), numerar=True)


def d_rol():
    return flujo("ro", [("Directorio", "grupo del usuario", "n"), ("Keycloak", "grupo → rol", "a"), ("Token", "roles y scopes", "n"), ("API", "¿tiene el scope?", "d")],
                 etiquetas=["", "", ""], debajo={0: ("GRP_SOC_ANALISTA", "", "c"), 1: ("ROL_ANALISTA", "", "c"), 2: ("casos:leer · …", "", "c"), 3: ("sin scope → 403", "", "r")})


def d_jwt():
    return flujo("jw", [("Keycloak", "lo emite", "a"), ("Servidor", "lo guarda", "d"), ("Navegador", "lo recibe", "n"), ("API", "lo exige", "d"), ("Respuesta", "si es válido", "v")],
                 debajo={1: ("Refresh token", "se queda aquí", "c"), 2: ("Cookie", "solo el id de sesión", "c"), 3: ("4 chequeos", "ver diagrama D", "c")}, numerar=True)


def d_decision():
    return flujo("dc", [("Token", "¿válido?", "n"), ("Sesión", "¿activa?", "n"), ("Permiso", "¿lo tiene?", "n"), ("Propiedad", "¿es suyo?", "n"), ("Atendida", "200", "v")],
                 debajo={0: ("401", "no autenticado", "r"), 1: ("401", "sesión cerrada", "r"), 2: ("403", "prohibido", "r"), 3: ("404", "no se revela", "r")}, numerar=True)


# =============================================================================================== 1
sec("1", "Blackwall en 30 segundos", f"""
<p class="lead"><b>Blackwall</b> gestiona <b>incidentes de seguridad</b>. Cada persona ve y hace <b>solo lo que su rol permite</b>.</p>
{tabla(["Pilar", "Pregunta", "Cómo lo resolvemos"], [
    ["<b>Identificación</b>", "¿Quién eres?", "Tienes un usuario único, como <code>campbell.cesar</code>"],
    ["<b>Autenticación</b>", "¿Lo puedes probar?", "Demuestras que eres tú: contraseña + código del celular"],
    ["<b>Autorización</b>", "¿Qué puedes hacer?", "Tu rol decide qué ves y qué puedes tocar (lo decide el <b>servidor</b>)"],
], anchos=["20%", "25%", "55%"])}
{tabla(["Rol", "Puede", "TOTP"], [
    ["<code>ROL_ADMIN</code>", "Gestiona usuarios y configuración", "<span class='pill al'>obligatorio</span>"],
    ["<code>ROL_ANALISTA</code>", "Atiende casos", "<span class='pill mut'>opcional</span>"],
    ["<code>ROL_AUDITOR</code>", "Solo lee (casos y auditoría)", "<span class='pill al'>obligatorio</span>"],
    ["<code>ROL_USUARIO</code>", "Reporta y ve solo lo suyo", "<span class='pill mut'>opcional</span>"],
    ["<code>ROL_INVITADO</code>", "Solo estadísticas públicas", "<span class='pill mut'>opcional</span>"],
], anchos=["26%", "50%", "24%"])}
{nota("<b>Idea central:</b> el servidor no confía en el navegador. Decide con un token <b>firmado</b>, y todo lo denegado queda <b>registrado</b>.")}
""")

# =============================================================================================== 2
sec("2", "Cómo funciona: las piezas", f"""
<p>Piensa en un <b>edificio</b>: cada pieza hace un trabajo.</p>
{tabla(["Pieza", "Qué hace", "En el edificio"], [
    ["<b>Aplicación</b> (Apache + PHP)", "Pantallas y API; decide los permisos", "La oficina"],
    ["<b>Keycloak</b>", "Login, TOTP y tokens", "El portero"],
    ["<b>OpenLDAP</b>", "Guarda usuarios, grupos y contraseñas", "La lista de residentes"],
    ["<b>PostgreSQL</b>", "Base de datos de <b>Keycloak</b>", "El archivador del portero"],
    ["<b>SQLite</b>", "Base de datos de <b>la app</b>: casos y auditoría", "El archivador de la oficina"],
    ["<b>OpenSSL</b>", "Crea los certificados que cifran todo", "La fábrica de sellos"],
    ["<b>Docker</b>", "Cada pieza en su contenedor", "Los locales"],
], anchos=["30%", "46%", "24%"])}
{fig(d_piezas(), "A · Las piezas. Todo va cifrado.")}
<h2>Ejemplo: creas un caso</h2>
<div class="paso"><b class="n">1</b><div>Tu clave viaja <b>cifrada</b> (OpenSSL).</div></div>
<div class="paso"><b class="n">2</b><div><b>Keycloak</b> la valida con <b>OpenLDAP</b> y anota la sesión en <b>PostgreSQL</b>.</div></div>
<div class="paso"><b class="n">3</b><div>La app guarda el caso y la auditoría en <b>SQLite</b>.</div></div>
{nota("Los <b>usuarios no están en SQL</b>: están en <b>OpenLDAP</b>. PostgreSQL y SQLite guardan datos, para dueños distintos. OpenSSL no guarda datos: crea certificados.")}
""", salto=True)

# =============================================================================================== 3
sec("3", "Keycloak y OpenLDAP", f"""
<h2>Keycloak = el portero</h2>
<p>Pide identificación, la verifica con OpenLDAP, pide el TOTP y entrega un <b>pase firmado</b> (el JWT).</p>
{tabla(["Función", "En simple", "¿La usamos?"], [
    ["<b>Login único</b> (SSO)", "Inicias sesión una vez y entras a las apps", "Sí"],
    ["<b>Federación</b>", "Le pregunta al directorio si tu clave es correcta (no la guarda él)", "Sí"],
    ["<b>Grupos → roles</b>", "Tu grupo del directorio se convierte en tu rol", "Sí"],
    ["<b>Segundo factor</b> (TOTP)", "Pide el código de 6 dígitos del celular", "Sí (Admin y Auditor)"],
    ["<b>Fuerza bruta</b>", "Bloquea la cuenta tras muchos intentos fallidos", "Sí (5 fallos)"],
    ["<b>Tokens y permisos</b>", "Entrega el «pase» con tus permisos (scopes)", "Sí"],
    ["<b>Eventos y sesiones</b>", "Anota los logins y puede cerrar sesiones", "Sí"],
    ["<b>Login social</b>", "Entrar con Google o GitHub", "No"],
], anchos=["24%", "52%", "24%"])}
<p class="small">Su consola de administración está <b>oculta en modo público</b>. Se ve en modo local (probar antes).</p>
<h2>OpenLDAP = la lista de personas</h2>
<p>Es donde <b>viven los usuarios y sus contraseñas</b>. Keycloak solo le pregunta. <b>LDAP</b> (<i>Lightweight Directory Access Protocol</i>) es el idioma para consultar un directorio; <b>OpenLDAP</b> es el programa libre que lo habla. <b>LDAPS</b> = con cifrado: el nuestro rechaza lo que no va cifrado.</p>
<p>Así se ve una persona: <code>uid=campbell.cesar,ou=ti,dc=blackwall,dc=utp</code>. Léelo de derecha a izquierda: la <b>raíz</b> (<code>dc</code>) → el <b>área TI</b> (<code>ou</code>) → la <b>persona</b> (<code>uid</code>).</p>
{tabla(["", "Active Directory", "OpenLDAP (el nuestro)"], [
    ["Qué es", "El directorio de Windows Server", "Solo el directorio"],
    ["Incluye", "LDAP + Kerberos + DNS + directivas de grupo", "Solo LDAP"],
    ["Costo", "Licencia de Microsoft", "Gratis y liviano (Docker)"],
], anchos=["18%", "47%", "35%"])}
{nota("<b>¿Se molesta la profesora?</b> No: la guía (7.1) dice «Samba AD DC, AD DS <b>u OpenLDAP</b>». <b>Responde:</b> «OpenLDAP es gratuito, liviano y corre en Docker; no necesitamos administrar equipos Windows».", "ok")}
""", salto=True)

# =============================================================================================== 4
sec("4", "El JWT: qué es y cómo viaja", f"""
<p>Un <b>JWT</b> es un <b>carné digital firmado</b>. Se puede <b>leer</b>, pero si se cambia algo la firma falla y la API responde <b>401</b>.</p>
{tabla(["Parte", "Qué es", "Ejemplo"], [
    ["<b>Cabecera</b>", "Cómo se firmó", "Firma tipo RS256"],
    ["<b>Datos</b>", "Quién eres y qué puedes hacer", "Usuario <code>campbell.cesar</code> · rol <code>ROL_ADMIN</code> · permiso <code>casos:leer</code> · vence en 5 min"],
    ["<b>Firma</b>", "El sello de Keycloak", "Solo Keycloak puede ponerlo; la app lo comprueba"],
], anchos=["16%", "28%", "56%"])}
{fig(d_jwt(), "G · Cómo viaja. El refresh token nunca llega al navegador.")}
<div class="paso"><b class="n">1</b><div>Keycloak entrega los tokens al <b>servidor</b> de la app (no pasan por la dirección del navegador).</div></div>
<div class="paso"><b class="n">2</b><div>El servidor los guarda. Al navegador solo le da una <b>cookie con el número de sesión</b>.</div></div>
<div class="paso"><b class="n">3</b><div>La pantalla pide el <b>access token</b> y lo guarda en memoria. El <b>refresh token</b> (el que renueva) se queda siempre en el servidor.</div></div>
<div class="paso"><b class="n">4</b><div>Cada llamada va con <code>Authorization: Bearer …</code>. La API revisa firma, emisor, audiencia y vencimiento antes de responder.</div></div>
<p class="small"><b>¿Por qué dura solo 5 minutos?</b> Si lo roban, sirve muy poco tiempo.</p>
<h2>Cómo verlo</h2>
<p><b>F12 → Network → Fetch/XHR →</b> clic en <code>casos</code> <b>→ Headers → Authorization</b>.</p>
{nota("El token es una credencial por ~5 minutos: no lo pongas en capturas.", "al")}
""", salto=True)

# =============================================================================================== 5
sec("5", "Herramientas", f"""
<p>Para cada una: <b>qué hace</b> y <b>por qué</b>. Las marcadas «No» no estaban en la guía y hay que justificarlas.</p>
{tabla(["Herramienta", "Qué hace", "Por qué", "En la guía"], [
    ["<b>Keycloak</b>", "Login y tokens", "Gratis, OIDC completo", "Sí"],
    ["<b>OpenLDAP</b>", "Usuarios y grupos", "Gratis y liviano", "Sí"],
    ["<b>Docker</b>", "Contenedores", "Igual en cualquier equipo", "Sí"],
    ["<b>OpenSSL</b>", "Certificados", "Ya instalado", "Sí"],
    ["<b>OWASP ZAP</b>", "Escáner de fallos", "Estándar y gratis", "Sí"],
    ["<b>tcpdump/tshark</b>", "Captura de red", "Prueba el cifrado", "Sí"],
    ["<b>PHP + Apache</b>", "La app y su API", "El curso usa PHP", "<b>No</b>"],
    ["<b>php-jwt</b>", "Valida firmas", "Sin cripto propia", "<b>No</b>"],
    ["<b>PostgreSQL</b>", "Base de Keycloak", "La que recomienda Keycloak", "<b>No</b>"],
    ["<b>SQLite</b>", "Base de la app", "Un archivo, basta", "<b>No</b>"],
    ["<b>Python</b>", "31 pruebas", "Repetibles", "<b>No</b>"],
    ["<b>Caddy + Tailscale</b>", "Enlace público", "Gratis, sin abrir puertos", "<b>No</b>"],
], anchos=["24%", "26%", "36%", "14%"])}
<h2>¿Por qué PHP + Apache y no Python?</h2>
{tabla(["", "Qué hace"], [
    ["<b>PHP</b>", "Es el <b>código de la app</b> y de su API: valida tokens, decide permisos, habla con Keycloak, LDAP y SQLite."],
    ["<b>Apache</b>", "Es el <b>servidor web</b>: recibe las peticiones HTTPS, ejecuta PHP y añade las cabeceras de seguridad (CSP, HSTS…)."],
], anchos=["16%", "84%"])}
<p><b>Lo que PHP tiene igual que Python</b> (por eso cumple lo mismo):</p>
{tabla(["En común", "PHP (lo nuestro)", "Python (lo sugerido)"], [
    ["Lenguaje de servidor, gratis", "PHP 8.3", "Python + Flask"],
    ["Maneja HTTP, sesiones y JSON", "Sí", "Sí"],
    ["Librería para OIDC y JWT", "<code>firebase/php-jwt</code>", "Authlib"],
    ["Conecta a LDAP y bases de datos", "Extensión LDAP + SQLite", "Librerías equivalentes"],
    ["Resultado que pide la guía", "OIDC + PKCE, valida token, roles", "Lo mismo"],
], anchos=["34%", "33%", "33%"])}
{nota("<b>¿Por qué es válido?</b> La guía (5.1) dice: «Los estudiantes pueden elegir otras herramientas, pero deben justificarlas», y Flask + Authlib aparece solo como <b>ejemplo</b>. Lo que se evalúa es el <b>mecanismo</b> (Authorization Code + PKCE, validar el token, autorizar por rol), no el lenguaje. <b>Respuesta lista:</b> «Usamos PHP + Apache porque el curso trabaja en PHP y todo el equipo puede leer y defender el código; cumple lo mismo que Flask: OIDC con PKCE, validación de tokens y roles. Ambos son gratuitos (PHP y Apache 2.0)».", "ok")}
""", salto=True)

# =============================================================================================== 6
sec("6", "Glosario rápido", f"""
{tabla(["Término", "En simple"], [
    ["<b>OAuth / OIDC</b>", "Permiso sin dar tu clave / además dice <b>quién eres</b>"],
    ["<b>PKCE</b>", "Candado extra: un código robado no sirve sin el secreto de la app"],
    ["<b>JWT</b>", "El token: un carné firmado"],
    ["<b>Access / Refresh token</b>", "Pase de 5 min para la API / sirve para pedir otro (rota)"],
    ["<b>state · nonce</b>", "Etiquetas que evitan engañar o repetir el login"],
    ["<b>Scope</b>", "Un permiso, como <code>casos:leer</code>"],
    ["<b>TOTP · MFA</b>", "TOTP: código de 6 dígitos que genera tu celular y cambia cada 30 s · MFA: dos pruebas distintas (clave + código)"],
    ["<b>RBAC</b>", "Permisos por <b>rol</b>, no por persona"],
    ["<b>Deny-by-default</b>", "Lo no permitido se rechaza"],
    ["<b>401 / 403 / 404</b>", "No sé quién eres / no puedes / no existe"],
    ["<b>TLS · CA</b>", "TLS: el candado que cifra la conexión (HTTPS = HTTP + TLS) · CA: quien firma los certificados (la nuestra, con OpenSSL)"],
    ["<b>Auditoría · CP</b>", "Registro de quién hizo qué · Caso de Prueba (tenemos 31)"],
], anchos=["30%", "70%"])}
<h2>Cómo se leen los nombres</h2>
{tabla(["Elemento", "Formato", "Ejemplo"], [
    ["Usuario", "<code>apellido.nombre</code>", "<code>campbell.cesar</code>"],
    ["Grupo", "<code>GRP_ÁREA_ROL</code>", "<code>GRP_TI_ADMIN</code>"],
    ["Rol", "<code>ROL_NOMBRE</code>", "<code>ROL_ADMIN</code>"],
    ["Cliente", "<code>cli-app-entorno</code>", "<code>cli-blackwall-dev</code>"],
    ["Permiso", "<code>recurso:acción</code>", "<code>casos:leer</code>"],
], anchos=["22%", "40%", "38%"])}
""", salto=True)

# =============================================================================================== 7
sec("7", "Diagramas: cómo viajan los datos", f"""
<p>Si explicas estos con tus palabras (y el A y el G), dominas la mitad.</p>
<h2>B · Quién eres</h2>{fig(d_identidad(), "Clave contra el directorio y TOTP según el rol.")}
<h2>C · El login (PKCE)</h2>{fig(d_login(), "La app nunca ve la contraseña.")}
<h2>D · Qué valida la app en el token</h2>{fig(d_token(), "Si falla una: 401.")}
<h2>E · Del grupo al permiso</h2>{fig(d_rol(), "El rol viaja en el token.")}
<h2>F · Cómo decide la API</h2>{fig(d_decision(), "Cada «no» da un código distinto y queda en auditoría.")}
""", salto=True)

# =============================================================================================== 8
sec("8", "La demostración", f"""
<div class="nota ok"><b>Objetivo:</b> probar <b>en vivo</b> que el servidor decide, y que lo denegado <b>queda registrado</b>. La guía pide: <b>login con cada rol · un intento denegado · la auditoría</b>.</div>
<h2>Guion (≈15 min)</h2>
<div class="paso"><b class="n">1</b><div><b>Entra con un Usuario</b> y crea un caso. Solo ve los suyos.<br><span class="say">Demuestra: identificación y control por propiedad.</span></div></div>
<div class="paso"><b class="n">2</b><div><b>Escribe <code>#config</code> en la URL:</b> sale <b>403</b>.<br><span class="say">Demuestra: el servidor niega aunque el menú no lo ofrezca.</span></div></div>
<div class="paso"><b class="n">3</b><div><b><code>campbell.cesar</code> (Admin):</b> pide el código TOTP.<br><span class="say">Demuestra: segundo factor obligatorio.</span></div></div>
<div class="paso"><b class="n">4</b><div><b>Un Auditor</b> abre la auditoría: ahí está el <b>DENY</b> del paso 2.<br><span class="say">Demuestra: todo queda registrado.</span></div></div>
<div class="paso"><b class="n">5</b><div><b>5 claves malas</b> con una cuenta de prueba.<br><span class="say">Demuestra: bloqueo por intentos.</span></div></div>
<div class="paso"><b class="n">6</b><div><b>Cierra sesión</b> y vuelve atrás: no entra.<br><span class="say">Demuestra: el logout cierra de verdad.</span></div></div>
<h2>Opcional: registrar el MFA en vivo</h2>
<div class="paso"><b class="n">1</b><div>Crea una <b>cuenta nueva</b> en Usuarios: con rol Usuario y la casilla <b>«Activar MFA»</b> marcada (en Admin y Auditor no aparece: es obligatorio y se activa solo).</div></div>
<div class="paso"><b class="n">2</b><div>Entra en <b>ventana privada</b>: escanea el QR con el celular.</div></div>
<div class="paso"><b class="n">3</b><div><b>Elimina la cuenta</b>: se borra del directorio y de Keycloak.</div></div>
<p class="small">No grabes el QR. El código del celular sí puedes mostrarlo (caduca en 30 s).</p>
<h2>Si la profesora pide ver un servicio</h2>
<p class="small">Comandos en <code>Escritorio/Blackwall-comandos.txt</code> (cópialos completos).</p>
{tabla(["Si pide ver…", "Comando nº"], [
    ["Servicios corriendo · estado", "1 · 2"],
    ["Usuarios · grupos (OpenLDAP)", "3 · 4"],
    ["Contraseña con hash", "5"],
    ["PostgreSQL", "6"],
    ["SQLite / auditoría", "7"],
    ["Pruebas de seguridad", "8"],
    ["OpenSSL (certificados)", "9 · 10"],
], anchos=["70%", "30%"])}
{nota("<b>Ensaya todo antes.</b> Ten una cuenta Admin con el TOTP ya registrado en tu celular.", "al")}
""", salto=True)

# =============================================================================================== 9
sec("9", "Cómo responder en la rúbrica", f"""
<p>Sustentación <b>individual</b>: 30 min + 5 de preguntas.</p>
{tabla(["Criterio", "Muestra", "Di", "Código"], [
    ["<b>Autenticación</b> 25 %", "Diagrama C y el TOTP", "Keycloak valida clave y TOTP; la app canjea el código con PKCE y valida el token", "<code>Oidc.php</code> <code>Tokens.php</code>"],
    ["<b>Autorización</b> 20 %", "Matriz y un 403", "Permisos en el backend, por endpoint, denegando por defecto", "<code>Api.php</code>"],
    ["<b>Nomenclatura</b> 15 %", "La tabla de nombres", "Todo sigue una convención y no se usa el correo como usuario", "<code>preparar.sh</code>"],
    ["<b>Directorio</b> 15 %", "Diagrama E", "Usuarios en OpenLDAP; el grupo da el rol automáticamente", "<code>configurar.py</code>"],
    ["<b>Pruebas</b> 10 %", "31 pruebas y ZAP", "ZAP halló 2 medias y 4 bajas; corregimos y quedó en 0", "<code>evidencias/</code>"],
    ["<b>Herramientas</b> 5 %", "Sección 5", "Cada una por licencia gratis y compatibilidad", "<code>README.md</code>"],
    ["<b>Informe y demo</b> 10 %", "Demo sin fallas", "Si no sabes algo, di dónde lo revisarías", "—"],
], anchos=["19%", "20%", "43%", "18%"])}
""", salto=True)

# =============================================================================================== 10
sec("10", "Preguntas que te pueden hacer", f"""
<h2>¿Se aplica zero trust?</h2>
<p>Sí, en versión de laboratorio: <b>nunca confíes, siempre verifica</b>.</p>
{tabla(["Principio", "En Blackwall"], [
    ["Verificar cada petición", "La API valida el token entero"],
    ["Identidad fuerte", "PKCE, TOTP, bloqueo a los 5 fallos"],
    ["Mínimo privilegio", "Cada rol, solo lo suyo"],
    ["Denegar por defecto", "Lo no declarado da 403/404"],
    ["Confianza corta", "Token de 5 min; sesión con ciclos e inactividad"],
    ["Asumir brecha", "Todo queda en la auditoría"],
    ["Microsegmentación", "LDAP y bases de datos no se publican; todo con TLS"],
], anchos=["32%", "68%"])}
{nota("<b>Dilo tú:</b> no llega a un zero trust empresarial: no evalúa el dispositivo ni el riesgo de cada acceso.", "al")}
<h2>Otras preguntas</h2>
{tabla(["Pregunta", "Respuesta"], [
    ["¿Dónde están los usuarios?", "En <b>OpenLDAP</b>, no en SQL."],
    ["¿Por qué no se oculta el código TOTP?", "Lo genera el celular y caduca en 30 s. Lo sensible es el <b>QR de registro</b>."],
    ["¿Y si falla el MFA?", "No se desactiva: un admin borra la credencial OTP y se registra de nuevo."],
    ["¿Riesgo de autorizar solo en la interfaz?", "Se salta llamando a la API directo; por eso decide el servidor."],
], anchos=["38%", "62%"])}
{nota("<b>Sobre la IA:</b> la guía exige declararla en el informe. Di la verdad en una frase y demuestra que <b>entiendes el porqué</b> de cada pieza.", "al")}
""")


def construir():
    toc = "".join(f'<div class="row"><b>{n.rstrip("bc")}</b><span class="t">{t}</span></div>' for n, t, _, _ in S if not n.endswith(("b", "c")))
    cuerpo = "".join(f'<section class="sec{" salto" if s else ""}"><h1>{"" if n.endswith(("b", "c")) else n + ". "}{t}</h1>{h}</section>' for n, t, h, s in S)
    return f"""<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Blackwall · Guía de sustentación</title><style>{CSS}{EXTRA}</style></head><body>
<div class="cover"><div class="lg">{LOGO}BLACKWALL</div>
<div><div class="eslo">Para sustentar con seguridad</div><h1>Guía de sustentación</h1><p>Cómo funciona cada pieza (Keycloak, OpenLDAP, bases de datos, OpenSSL, JWT), diagramas de cómo viajan los datos, la demostración y cómo responder en cada criterio. Corto y fácil de entender.</p></div>
<div class="foot">Proyecto final · Seguridad en accesos: identificación, autenticación y autorización<br>Universidad Tecnológica de Panamá · FISC · Ciberseguridad II<br>Sustentación: 7 de diciembre de 2026</div></div>
<section><h1>Contenido</h1><div class="toc">{toc}</div></section>{cuerpo}</body></html>"""


open(HTML, "w").write(construir())
subprocess.run(["chromium-browser", "--headless=new", "--no-sandbox", "--disable-gpu", "--no-pdf-header-footer", f"--print-to-pdf={PDF}",
                "--virtual-time-budget=20000", "file://" + HTML], capture_output=True, text=True, timeout=300)
if not os.path.exists(PDF):
    sys.exit("No se generó el PDF")
print(PDF)
