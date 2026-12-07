<?php
// Da el rol Administrador a una cuenta ya creada. Solo por consola, en el equipo del servidor:
//   php servidor/administrador.php USUARIO
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/arranque.php';

use App\Modelos\Rol;
use App\Modelos\Usuario;

$modelo = new Usuario();
$cuenta = $modelo->porUsuario($argv[1] ?? '');
if (!$cuenta) {
    fwrite(STDERR, "No existe esa cuenta. Uso: php servidor/administrador.php USUARIO\n");
    exit(1);
}
$admin = (int) array_column((new Rol())->todos(true), 'id', 'clave')['administrador'];
$roles = array_values(array_unique([...$modelo->idsRoles((int) $cuenta['id']), $admin]));
$modelo->cambiarRoles((int) $cuenta['id'], $roles);
echo "Listo: {$cuenta['usuario']} ahora es Administrador.\n";
