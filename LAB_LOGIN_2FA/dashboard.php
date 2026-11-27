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
<main class="panel">
    <header class="panel-cab">
        <div>
            <p class="etiqueta-seccion">Sesión verificada</p>
            <h1>Hola, <?= e($usuario['Nombre']) ?>.</h1>
        </div>
        <form method="post" action="logout.php">
            <?= CSRFProtection::campoHidden() ?>
            <button type="submit" class="boton boton-claro">Cerrar sesión</button>
        </form>
    </header>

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
            <a class="boton boton-claro" href="privilegios.php">Ver privilegios</a>
        </section>
    </div>
</main>
<?php pie();
