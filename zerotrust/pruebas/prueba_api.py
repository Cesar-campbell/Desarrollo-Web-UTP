"""
Pruebas automáticas del Laboratorio Zero Trust (solo librería estándar de Python).

Uso:
    python3 prueba_api.py                      # pruebas rápidas
    python3 prueba_api.py --exp                # + espera 62 s para probar la expiración
    python3 prueba_api.py --url http://localhost/zerotrust/
"""
import json, base64, urllib.request, urllib.error, sys, time
B = "http://localhost/Desarrollo-Web-UTP/zerotrust/"
if "--url" in sys.argv:
    B = sys.argv[sys.argv.index("--url") + 1].rstrip("/") + "/"
def req(path, token=None, method="GET", body=None, headers=None):
    h = {"Accept": "application/json", **(headers or {})}
    if token is not None: h["Authorization"] = "Bearer " + token
    data = None
    if body is not None:
        data = json.dumps(body).encode(); h["Content-Type"] = "application/json"
    r = urllib.request.Request(B + path, data=data, headers=h, method=method)
    try:
        with urllib.request.urlopen(r, timeout=10) as res: code, txt = res.status, res.read().decode()
    except urllib.error.HTTPError as e: code, txt = e.code, e.read().decode()
    try: return code, json.loads(txt)
    except Exception: return code, {"_raw": txt[:300]}
def login(u, p="pass123"):
    c, j = req("index.php", method="POST", body={"usuario": u, "password": p}); return c, j
def b64d(s): return base64.urlsafe_b64decode(s + "=" * (-len(s) % 4))
def b64e(b): return base64.urlsafe_b64encode(b).rstrip(b"=").decode()
fails = 0
def check(name, code, j, exp):
    global fails
    ok = code == exp
    fails += not ok
    chk = " ".join(f"{v['paso']}:{v['estado']}" for v in j.get("verificaciones", []) or [])
    print(f"{'PASS' if ok else 'FAIL'} [{code} esperado {exp}] {name} | {j.get('motivo', j.get('_raw'))} | {chk}")
c, j = login("profesor"); check("login profesor", c, j, 200); tp = j["token"]
c, j = login("asistente"); check("login asistente", c, j, 200); ta = j["token"]
c, j = login("estudiante"); check("login estudiante", c, j, 200); te = j["token"]
c, j = login("profesor", "malo"); check("login pass incorrecta", c, j, 401)
c, j = login("nadie"); check("login usuario inexistente", c, j, 401)
check("E1 profesor -> notas", *req("api/notas.php", tp), 200)
check("E2 asistente -> notas", *req("api/notas.php", ta), 403)
check("   asistente -> matricula", *req("api/matricula.php", ta), 200)
check("E3 estudiante -> notas", *req("api/notas.php", te), 403)
check("E3 estudiante -> matricula", *req("api/matricula.php", te), 403)
check("   estudiante -> whoami", *req("api/whoami.php", te), 200)
check("   profesor -> matricula", *req("api/matricula.php", tp), 403)
check("E4 sin token", *req("api/notas.php"), 401)
h, p, s = tp.split("."); i = len(p)//2; p2 = p[:i] + ("B" if p[i] == "A" else "A") + p[i+1:]
check("E5 token alterado 1 char", *req("api/notas.php", f"{h}.{p2}.{s}"), 401)
h, p, s = te.split("."); pl = json.loads(b64d(p)); pl["rol"] = "profesor"
check("E7 ataque rol->profesor", *req("api/notas.php", f"{h}.{b64e(json.dumps(pl).encode())}.{s}"), 401)
none_tok = b64e(b'{"alg":"none","typ":"JWT"}') + "." + p + "."
check("extra alg:none", *req("api/notas.php", none_tok), 401)
check("extra basura", *req("api/notas.php", "abc.def"), 401)
check("extra esquema Basic", *req("api/notas.php", headers={"Authorization": "Basic eDp5"}), 401)
check("extra POST a notas", *req("api/notas.php", tp, method="POST", body={}), 405)
check("extra gateway.php directo", req("gateway.php")[0], {}, 404)
check("extra auth/jwt.php directo", req("auth/jwt.php")[0], {}, 404)
if "--exp" in sys.argv:
    print("esperando 62 s para E6..."); time.sleep(62)
    check("E6 token expirado", *req("api/notas.php", tp), 401)
print("FALLOS:", fails)
sys.exit(1 if fails else 0)
