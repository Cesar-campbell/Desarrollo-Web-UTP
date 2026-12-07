"""
Pruebas automáticas del laboratorio "Zero Trust, paso a paso".
Uso:  python3 probar.py   [--url http://localhost/otra-ruta/blackwall/]
"""
import json, base64, sys, urllib.request, urllib.error

URL = "http://localhost/Desarrollo-Web-UTP/blackwall/"
if "--url" in sys.argv:
    URL = sys.argv[sys.argv.index("--url") + 1].rstrip("/") + "/"

def pedir(ruta, carne=None, cuerpo=None):
    h = {"Accept": "application/json"}
    if carne is not None: h["X-Carne"] = carne
    data = None
    if cuerpo is not None:
        data = json.dumps(cuerpo).encode(); h["Content-Type"] = "application/json"
    req = urllib.request.Request(URL + ruta, data=data, headers=h, method="POST" if data else "GET")
    try:
        with urllib.request.urlopen(req, timeout=10) as r: return r.status, json.loads(r.read() or b"{}")
    except urllib.error.HTTPError as e:
        txt = e.read()
        try: return e.code, json.loads(txt)
        except Exception: return e.code, {}

def carne(persona, vencido=False):
    return pedir("entrar.php", cuerpo={"persona": persona, "vencido": vencido})[1]["carne"]

def falsificar(c, rol="profesor"):
    datos, sello = c.split(".")
    d = json.loads(base64.urlsafe_b64decode(datos + "=" * (-len(datos) % 4)))
    d["rol"] = rol
    return base64.urlsafe_b64encode(json.dumps(d).encode()).rstrip(b"=").decode() + "." + sello

fallos = 0
def caso(nombre, puerta, c, modo, http, pasa, fallo=None, alerta=None):
    global fallos
    code, j = pedir(f"puerta.php?puerta={puerta}&modo={modo}", c)
    ok = code == http and j.get("pasa") == pasa and (fallo is None or j.get("fallo") == fallo) \
         and (alerta is None or bool(j.get("alerta")) == alerta)
    fallos += not ok
    resp = " ".join(f"{p['id']}={p['estado']}" for p in j.get("preguntas", []))
    print(f"{'OK   ' if ok else 'FALLA'} {modo:11} {nombre:42} HTTP {code}  {j.get('motivo', '')}  [{resp}]")

cesar, nicole, angel = carne("cesar"), carne("nicole"), carne("angel")
ZT, TR = "zerotrust", "tradicional"
print("--- Zero Trust")
caso("Cesar abre Calificaciones",          "notas",     cesar,  ZT, 200, True)
caso("Cesar abre Mi perfil",               "perfil",    cesar,  ZT, 200, True)
caso("Cesar intenta Matrícula",            "matricula", cesar,  ZT, 403, False, "permiso")
caso("Nicole intenta Calificaciones",      "notas",     nicole, ZT, 403, False, "permiso")
caso("Nicole abre Matrícula",              "matricula", nicole, ZT, 200, True)
caso("Angel abre Mi perfil",               "perfil",    angel,  ZT, 200, True)
caso("Angel intenta Calificaciones",       "notas",     angel,  ZT, 403, False, "permiso")
caso("Angel falsificado -> Calificaciones","notas",     falsificar(angel), ZT, 401, False, "sello")
caso("Angel vencido -> Mi perfil",         "perfil",    carne("angel", True), ZT, 401, False, "vigente")
caso("Sin carné -> Mi perfil",             "perfil",    None,   ZT, 401, False, "carne")
caso("Carné basura -> Mi perfil",          "perfil",    "hola.mundo", ZT, 401, False, "carne")
print("--- Tradicional")
caso("Cesar abre Calificaciones",          "notas",     cesar,  TR, 200, True, alerta=False)
caso("Angel falsificado -> Calificaciones","notas",     falsificar(angel), TR, 200, True, alerta=True)
caso("Angel (sin permiso) -> Calificaciones","notas",   angel,  TR, 200, True, alerta=True)
caso("Angel vencido -> Mi perfil",         "perfil",    carne("angel", True), TR, 200, True, alerta=True)
caso("Sin carné -> Mi perfil",             "perfil",    None,   TR, 401, False, "carne")
print("--- Otros")
for ruta, esperado in [("puerta.php?puerta=nada", 404), ("config.php", 404), ("guardia.php", 404), ("entrar.php", 405)]:
    code = pedir(ruta)[0]; ok = code == esperado; fallos += not ok
    print(f"{'OK   ' if ok else 'FALLA'} {ruta:55} HTTP {code} (esperado {esperado})")
code, j = pedir("entrar.php", cuerpo={"persona": "intruso"}); ok = code == 401; fallos += not ok
print(f"{'OK   ' if ok else 'FALLA'} {'entrar.php persona desconocida':55} HTTP {code} (esperado 401)")
print("FALLOS:", fallos)
sys.exit(1 if fallos else 0)
