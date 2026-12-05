<?php use App\Core\Sesion; $propio = (int) $u['id'] === Sesion::id(); ?>
<header class="titulo">
    <div><p class="rotulo">Usuario · <?= e($u['usuario']) ?></p><h1><?= e($u['nombre'] . ' ' . $u['apellido']) ?></h1></div>
    <div class="acciones">
        <a class="boton boton-claro" href="<?= e(url('usuarios')) ?>">← Volver</a>
        <?php if (puede('usuarios.editar')): ?><a class="boton" href="<?= e(url('usuarios.editar', ['id' => $u['id']])) ?>">Actualizar</a><?php endif; ?>
    </div>
</header>
<div class="dos-columnas">
    <section class="bloque">
        <h2>Datos</h2>
        <dl class="datos">
            <dt>Estado</dt><dd><span class="chip <?= $u['activo'] ? 'chip-bien' : '' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></dd>
            <dt>Correo</dt><dd><?= e($u['correo']) ?></dd>
            <dt>Roles</dt><dd><?= e(implode(', ', $u['roles']) ?: 'Sin rol activo') ?></dd>
            <dt>Alta</dt><dd><?= e(fechaHora($u['creado_en'])) ?></dd>
            <dt>Último acceso</dt><dd><?= e(fechaHora($u['ultimo_acceso'])) ?></dd>
            <dt>Verificación en dos pasos</dt><dd><?= $u['dosfa_activo'] ? 'Activada' : 'No activada' ?></dd>
        </dl>
    </section>
    <?php if (puede('usuarios.editar')): ?>
    <section class="bloque">
        <h2>Acciones</h2>
        <?php if (!$propio): ?>
        <form method="post" action="<?= e(url('usuarios.estado')) ?>" data-confirmar="<?= $u['activo'] ? '¿Desactivar este usuario? Ya no podrá ingresar.' : '¿Volver a activar este usuario?' ?>">
            <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="activo" value="<?= $u['activo'] ? '0' : '1' ?>">
            <button class="boton boton-oscuro"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
        </form>
        <hr>
        <form method="post" action="<?= e(url('usuarios.clave')) ?>" class="formulario">
            <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <label for="temporal">Asignar contraseña temporal</label>
            <span class="con-boton"><input type="password" id="temporal" name="clave" maxlength="72" autocomplete="new-password" required><button type="button" data-ver="temporal">Ver</button></span>
            <button class="boton boton-claro">Restablecer</button>
        </form>
        <?php if ($u['dosfa_activo']): ?>
        <form method="post" action="<?= e(url('usuarios.segundopaso')) ?>" data-confirmar="¿Retirar la verificación en dos pasos de este usuario?">
            <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="boton boton-claro">Retirar verificación en dos pasos</button>
        </form>
        <?php endif; ?>
        <hr>
        <?php if ($conActividad): ?>
            <p class="nota">Tiene registros o actividad: <b>no se puede eliminar</b>, solo desactivar.</p>
        <?php else: ?>
            <form method="post" action="<?= e(url('usuarios.eliminar')) ?>" data-confirmar="Este usuario no tiene actividad. ¿Eliminarlo definitivamente?">
                <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="boton boton-peligro">Eliminar (sin actividad)</button>
            </form>
        <?php endif; ?>
        <?php else: ?>
            <p class="nota">Esta es tu cuenta: cambia tu contraseña desde «Mi cuenta».</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>
<?= App\Core\Vista::generar('auditoria/_historial', ['historial' => $historial], null) ?>
