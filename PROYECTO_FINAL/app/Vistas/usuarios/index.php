<header class="titulo">
    <div><p class="rotulo">Seguridad y acceso</p><h1>Usuarios administrativos</h1></div>
    <div class="acciones"><?php if (puede('usuarios.crear')): ?><a class="boton" href="<?= e(url('usuarios.nuevo')) ?>">+ Agregar usuario</a><?php endif; ?></div>
</header>
<form class="filtros" method="get">
    <input type="hidden" name="r" value="usuarios">
    <label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Nombre, usuario o correo" maxlength="50"></label>
    <label>Estado<select name="estado">
        <option value="">Todos</option>
        <option value="activos"<?= $estado === 'activos' ? ' selected' : '' ?>>Activos</option>
        <option value="inactivos"<?= $estado === 'inactivos' ? ' selected' : '' ?>>Inactivos</option>
    </select></label>
    <button class="boton boton-oscuro">Consultar</button>
</form>
<section class="bloque">
    <div class="tabla"><table>
        <thead><tr><th>Usuario</th><th>Nombre</th><th>Roles</th><th>Último acceso</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($pagina['filas'] as $u): ?>
            <tr class="<?= $u['activo'] ? '' : 'inactivo' ?>">
                <td><b><?= e($u['usuario']) ?></b></td>
                <td><?= e($u['nombre'] . ' ' . $u['apellido']) ?><small><?= e($u['correo']) ?></small></td>
                <td><?= e($u['roles'] ?? 'Sin rol') ?></td>
                <td><?= e(fechaHora($u['ultimo_acceso'])) ?></td>
                <td><span class="chip <?= $u['activo'] ? 'chip-bien' : '' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="der"><a href="<?= e(url('usuarios.ver', ['id' => $u['id']])) ?>">Abrir →</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pagina['filas']): ?><tr><td colspan="6" class="vacio">Sin resultados.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?= App\Core\Vista::generar('plantillas/_paginas', ['pagina' => $pagina, 'ruta' => 'usuarios', 'filtros' => array_filter(['q' => $q, 'estado' => $estado])], null) ?>
</section>
