#!/bin/sh
# Regenera las capturas resaltadas de docs/img/guia (Brave en flatpak + ImageMagick).
# Ejemplo: sh generar-capturas.sh general@1300x1500 persona puerta resultado trucos permiso falsa vencido sincarne tradicional demo@1000x1100
# Uso: capturar.sh escena1 escena2 ...
U="http://localhost/Desarrollo-Web-UTP/blackwall/pruebas/capturas.html"
TMP=/home/daddy/Descargas/ztg
DEST=/var/www/html/Desarrollo-Web-UTP/blackwall/docs/img/guia
H="flatpak-spawn --host --directory=/home/daddy/Descargas"
BR0="flatpak run --command=brave com.brave.Browser --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=2 --virtual-time-budget=30000"
$H mkdir -p $TMP
for arg in "$@"; do
  e=${arg%@*}; T=${arg#*@}; [ "$T" = "$arg" ] && T=1500x1600
  BR="$BR0 --window-size=${T%x*},${T#*x}"
  J=$(timeout 120 $H $BR --dump-dom "$U?escena=$e" 2>/dev/null | python3 -c "
import sys,re,html
m=re.search(r'<pre id=\"datos\">(.*?)</pre>',sys.stdin.read(),re.S)
print(html.unescape(m.group(1)) if m else '')")
  if [ -z "$J" ]; then echo "ERROR sin datos: $e"; continue; fi
  timeout 120 $H $BR --screenshot=$TMP/$e.png "$U?escena=$e" >/dev/null 2>&1
  echo "$J" | python3 -c "
import sys,json,subprocess
for nombre,r in json.loads(sys.stdin.read()).items():
    g='%dx%d+%d+%d'%(r['w']*2,r['h']*2,r['x']*2,r['y']*2)
    subprocess.run(['flatpak-spawn','--host','--directory=/','magick','$TMP/$e.png','-crop',g,'+repage','$DEST/'+nombre+'.png'],check=True)
    print('$e ->',nombre,g)"
done
