<?php
// privilegios.php - Muestra los privilegios de las cuentas de MySQL que usa la aplicación
// y el comando con el que se consultan. Ninguna es root ni superusuario.
require __DIR__ . '/inicio.php';
exigirAcceso();

$descripciones = [
    'app'     => 'Cuenta principal: registra usuarios y bitácora, y solo puede modificar Confirmado2fa.',
    'lectura' => 'Cuenta de solo lectura: únicamente ve Usuario y Correo para validar duplicados.',
];

// Para cada cuenta se abre una conexión con ella y se ejecuta SHOW GRANTS FOR CURRENT_USER()
$cuentas = [];
foreach (DB_CUENTAS as $rol => $datos) {
    $fila = ['rol' => $rol, 'usuario' => $datos['usuario'], 'descripcion' => $descripciones[$rol] ?? '', 'permisos' => [], 'error' => ''];
    try {
        foreach (DB::instancia($rol)->query('SHOW GRANTS FOR CURRENT_USER()') as $linea) {
            $texto = (string) array_values($linea)[0];
            // Se oculta el hash de la contraseña que MariaDB agrega a la primera línea
            $fila['permisos'][] = preg_replace("/ IDENTIFIED BY PASSWORD '[^']*'/", '', $texto);
        }
    } catch (PDOException $e) {
        error_log('LAB_LOGIN_2FA privilegios: ' . $e->getMessage());
        $fila['error'] = 'No se pudo conectar con esta cuenta. ¿Ya ejecutaste database.sql?';
    }
    $cuentas[] = $fila;
}

cabecera('Privilegios', 'pantalla-panel');
?>
<header class="barra">
    <div class="barra-in">
        <h1><?= e(APP_NOMBRE) ?></h1>
        <a class="boton boton-claro" href="dashboard.php">← Volver al panel</a>
    </div>
</header>
<main class="panel">
    <div class="panel-titulo">
        <p class="etiqueta-seccion">Base de datos</p>
        <h2>Privilegios mínimos</h2>
    </div>

    <section class="bloque">
        <h2>Comando para ver los privilegios</h2>
        <pre class="sql">SHOW GRANTS FOR CURRENT_USER();
SHOW GRANTS FOR 'login_app'@'localhost';</pre>
    </section>

    <div class="rejilla rejilla-dos">
        <?php foreach ($cuentas as $c): ?>
            <section class="bloque">
                <h2><?= e($c['usuario']) ?>@localhost</h2>
                <p><?= e($c['descripcion']) ?></p>
                <?php if ($c['error']): ?>
                    <p class="aviso aviso-error"><?= e($c['error']) ?></p>
                <?php else: ?>
                    <pre class="sql"><?= e(implode(";\n", $c['permisos']) . ';') ?></pre>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<footer>Desarrollo Web · UTP</footer>
<?php pie();
