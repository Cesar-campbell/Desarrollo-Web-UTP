<header class="titulo">
    <div><p class="rotulo">Contabilidad</p><h1>Diario general</h1></div>
    <div class="acciones"><?php if (puede('transacciones.crear')): ?><a class="boton" href="<?= e(url('diario.nuevo')) ?>">+ Nuevo asiento</a><?php endif; ?></div>
</header>
<form class="filtros" method="get">
    <input type="hidden" name="r" value="diario">
    <label>Buscar<input name="q" value="<?= e($filtros['texto']) ?>" placeholder="Descripción o referencia" maxlength="60"></label>
    <label>Desde<input type="date" name="desde" value="<?= e($filtros['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>"></label>
    <label>Estado<select name="estado"><option value="">Todos</option>
        <option value="registrada"<?= $filtros['estado'] === 'registrada' ? ' selected' : '' ?>>Registrados</option>
        <option value="anulada"<?= $filtros['estado'] === 'anulada' ? ' selected' : '' ?>>Anulados</option></select></label>
    <button class="boton boton-oscuro">Consultar</button>
</form>
<section class="bloque">
    <div class="tabla"><table>
        <thead><tr><th>Asiento</th><th>Fecha</th><th>Descripción</th><th>Referencia</th><th>Registró</th><th class="num">Importe</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($pagina['filas'] as $t): ?>
            <tr class="<?= $t['estado'] === 'anulada' ? 'anulada' : '' ?>">
                <td><a href="<?= e(url('diario.ver', ['id' => $t['id']])) ?>"><?= e(numeroAsiento((int) $t['id'])) ?></a></td>
                <td><?= e(fecha($t['fecha'])) ?></td><td><?= e($t['descripcion']) ?></td><td><?= e($t['referencia'] ?: '—') ?></td>
                <td><?= e($t['registrado_por']) ?><small><?= e(fechaHora($t['creado_en'])) ?></small></td>
                <td class="num"><?= e(dinero(centavos($t['total']))) ?></td>
                <td><span class="chip <?= $t['estado'] === 'anulada' ? 'chip-mal' : 'chip-bien' ?>"><?= e(ucfirst($t['estado'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pagina['filas']): ?><tr><td colspan="7" class="vacio">No hay asientos con esos filtros.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?= App\Core\Vista::generar('plantillas/_paginas', ['pagina' => $pagina, 'ruta' => 'diario',
        'filtros' => array_filter(['q' => $filtros['texto'], 'desde' => $filtros['desde'], 'hasta' => $filtros['hasta'], 'estado' => $filtros['estado']])], null) ?>
</section>
