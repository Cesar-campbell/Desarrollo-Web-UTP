<?php
// servidor/claves.php - Pone contraseñas nuevas a las cuentas de demostración antes de publicar.
//   php servidor/claves.php                    cambia las cinco
//   php servidor/claves.php --solo-publicadas  cambia solo las que sigan siendo las del repositorio
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/arranque.php';

use App\Modelos\Usuario;
use App\Seguridad\FabricaCriptografica;

$soloPublicadas = in_array('--solo-publicadas', $argv, true);
$carpeta = getenv('HOME') . '/.local/share/balanza';
$archivo = $carpeta . '/claves.txt';

$guardadas = [];
foreach (is_file($archivo) ? file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $linea) {
    if ($linea[0] !== '#' && preg_match('/^(\S+)\s+(\S+)$/', $linea, $p)) {
        $guardadas[$p[1]] = $p[2];
    }
}

$modelo = new Usuario();
$hasheador = FabricaCriptografica::hasheador();
$letras = 'abcdefghjkmnpqrstuvwxyz23456789';
$cambiadas = 0;
foreach (require __DIR__ . '/publicadas.php' as $usuario => $publicada) {
    $fila = $modelo->porUsuario($usuario);
    if (!$fila || ($soloPublicadas && !$hasheador->verificar($publicada, $fila['clave_hash']))) {
        continue;
    }
    $nueva = 'Bz#';
    for ($i = 0; $i < 10; $i++) {
        $nueva .= $letras[random_int(0, strlen($letras) - 1)];
    }
    $nueva .= 'K' . random_int(10, 99);
    $modelo->cambiarClave((int) $fila['id'], $nueva, false);
    $guardadas[$usuario] = $nueva;
    $cambiadas++;
}

if ($cambiadas) {
    is_dir($carpeta) || mkdir($carpeta, 0700, true);
    umask(0077);
    $texto = "# NEXUM: contraseñas vigentes. Compartir solo por privado.\n";
    foreach ($guardadas as $usuario => $clave) {
        $texto .= str_pad($usuario, 10) . $clave . "\n";
    }
    file_put_contents($archivo, $texto);
    chmod($archivo, 0600);
}
echo "Contraseñas cambiadas: $cambiadas" . ($cambiadas ? " (guardadas en $archivo)" : '') . "\n";
