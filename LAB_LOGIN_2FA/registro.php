<?php
// registro.php - Formulario de registro. Al guardar crea el usuario y su secreto 2FA,
// y manda a activar.php para mostrar el código QR.
require __DIR__ . '/inicio.php';

if (usuarioAutenticado()) redirigir('dashboard.php');

$form = new FormularioRegistro($_POST);
$enviado = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($enviado) {
    CSRFProtection::verificarFormulario();
    try {
        $repo = new RepositorioUsuarios(DB::instancia('app'));
        if ($form->validar($repo)) {
            $hasheador = HasheadorBase::predeterminado();
            $secreto   = SanitizarEntrada::secreto((new Autenticador2FA())->generarSecreto());
            if (!SanitizarEntrada::secretoValido($secreto)) {
                throw new RuntimeException('Secreto 2FA inválido');
            }
            $id = $repo->crear($form->datos(), $hasheador->generar($form->clave()), $secreto);

            CSRFProtection::regenerarToken();
            iniciarFase1(['id' => $id, 'Usuario' => $form->valor('usuario')]);
            avisar('ok', 'Cuenta creada. Escanea el código QR para activar tu segundo paso.');
            redirigir('activar.php');
        }
    } catch (PDOException | RuntimeException $e) {
        // 23000 = valor duplicado: otra persona se registró con lo mismo justo antes
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            $form->agregarError('usuario', 'Ese usuario o correo ya está registrado.');
        } else {
            error_log('LAB_LOGIN_2FA registro: ' . $e->getMessage());
            $form->agregarError('general', 'No se pudo crear la cuenta. Intenta de nuevo.');
        }
    }
}

$sexos = ['M' => 'Masculino', 'F' => 'Femenino', 'Otro' => 'Otro'];
cabecera('Crear cuenta', 'pantalla-acceso');
?>
<main class="escena">
    <?php panelMarca('Tu cuenta, con una llave que solo vive en tu teléfono.') ?>

    <section class="formulario-lado">
        <form id="formRegistro" class="tarjeta" method="post" action="registro.php" novalidate>
            <div class="tarjeta-cab">
                <p class="etiqueta-seccion">Paso 1 de 2</p>
                <h2>Crear cuenta</h2>
            </div>

            <?php if ($form->error('general')) mostrarAviso(['tipo' => 'error', 'texto' => $form->error('general')]); ?>
            <?= CSRFProtection::campoHidden() ?>

            <div class="fila">
                <div class="campo" data-campo="nombre">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="50" autocomplete="given-name" required value="<?= e($form->valor('nombre')) ?>">
                    <p class="msg"><?= e($form->error('nombre')) ?></p>
                </div>
                <div class="campo" data-campo="apellido">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido" maxlength="50" autocomplete="family-name" required value="<?= e($form->valor('apellido')) ?>">
                    <p class="msg"><?= e($form->error('apellido')) ?></p>
                </div>
            </div>

            <div class="campo" data-campo="sexo">
                <span class="label-falso">Sexo</span>
                <div class="opciones">
                    <?php foreach ($sexos as $valor => $texto): ?>
                        <label class="opcion">
                            <input type="radio" name="sexo" value="<?= e($valor) ?>" <?= $form->valor('sexo') === $valor ? 'checked' : '' ?> required>
                            <span><?= e($texto) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="msg"><?= e($form->error('sexo')) ?></p>
            </div>

            <div class="fila">
                <div class="campo" data-campo="usuario">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" maxlength="20" autocomplete="username" required value="<?= e($form->valor('usuario')) ?>">
                    <p class="msg"><?= e($form->error('usuario')) ?></p>
                </div>
                <div class="campo" data-campo="correo">
                    <label for="correo">Correo</label>
                    <input type="email" id="correo" name="correo" maxlength="100" autocomplete="email" required value="<?= e($form->valor('correo')) ?>">
                    <p class="msg"><?= e($form->error('correo')) ?></p>
                </div>
            </div>

            <div class="campo" data-campo="clave">
                <label for="clave">Contraseña</label>
                <div class="con-boton">
                    <input type="password" id="clave" name="clave" maxlength="72" autocomplete="new-password" required>
                    <button type="button" class="ojo" data-ver="clave" aria-label="Mostrar contraseña">Ver</button>
                </div>
                <div class="fuerza" id="fuerza" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                <p class="msg"><?= e($form->error('clave')) ?></p>
            </div>

            <div class="campo" data-campo="clave2">
                <label for="clave2">Repite la contraseña</label>
                <input type="password" id="clave2" name="clave2" maxlength="72" autocomplete="new-password" required>
                <p class="msg"><?= e($form->error('clave2')) ?></p>
            </div>

            <button type="submit" class="boton boton-principal">Crear cuenta <span aria-hidden="true">→</span></button>
            <p class="pie-tarjeta">¿Ya tienes cuenta? <a href="login.php">Entrar</a></p>
        </form>
    </section>
</main>
<?php pie('js/ver-clave.js', 'js/registro.js');
