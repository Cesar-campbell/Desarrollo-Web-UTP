<?php
// dashboard.php - Zona protegida: solo se entra con la sesión 2 (después del código).
require __DIR__ . '/inicio.php';

$acceso = exigirAcceso();
$repo = new RepositorioUsuarios(DB::instancia('app'));
$usuario = $repo->buscarPorId($acceso['id']);
if (!$usuario) {
    $_SESSION = [];
    redirigir('login.php');
}

$aviso = tomarAviso();
cabecera('Panel', 'pantalla-panel');
?>
<header class="barra">
    <div class="barra-in">
        <h1><?= e(APP_NOMBRE) ?></h1>
        <form method="post" action="logout.php">
            <?= CSRFProtection::campoHidden() ?>
            <button type="submit" class="boton boton-claro">Cerrar sesión</button>
        </form>
    </div>
</header>
<main class="panel">
    <div class="panel-titulo">
        <p class="etiqueta-seccion">Sesión verificada</p>
        <h2>Hola, <?= e($usuario['Nombre']) ?>.</h2>
    </div>

    <?php mostrarAviso($aviso); ?>

    <div class="rejilla">
        <section class="bloque bloque-grande">
            <h2>Tu cuenta</h2>
            <dl class="datos">
                <div><dt>Nombre</dt><dd><?= e($usuario['Nombre'] . ' ' . $usuario['Apellido']) ?></dd></div>
                <div><dt>Usuario</dt><dd><?= e($usuario['Usuario']) ?></dd></div>
                <div><dt>Correo</dt><dd><?= e($usuario['Correo']) ?></dd></div>
                <div><dt>Registrada</dt><dd><?= e($usuario['FechaDelSistema']) ?></dd></div>
            </dl>
        </section>

        <section class="bloque bloque-acento">
            <h2>Segundo paso</h2>
            <p class="grande">Activo</p>
            <p>Cada entrada pide el código de tu teléfono.</p>
        </section>

        <section class="bloque">
            <h2>Cuentas de base de datos</h2>
            <p>Mira qué puede hacer cada cuenta que usa el sistema.</p>
            <a class="boton" href="privilegios.php">Ver privilegios</a>
        </section>

        <section class="bloque">
            <h2>Generador de hash</h2>
            <p>Genera el hash de un texto (Argon2id y bcrypt) y compruébalo.</p>
            <a class="boton" href="hash.php">Abrir generador</a>
        </section>
    </div>
</main>
<footer>Desarrollo Web · UTP</footer>
<?php pie();
