<header class="titulo"><div><p class="rotulo">Cierre de operaciones</p><h1>Cierres y firmas</h1></div></header>
<?php if (puede('cierres.solicitar')): ?>
<section class="bloque bloque-acento">
    <h2>Marcar un período como listo para cierre</h2>
    <form method="post" action="<?= e(url('cierres.solicitar')) ?>" class="filtros" data-confirmar="¿Enviar el período a revisión? Mientras tanto no se podrá modificar.">
        <?= csrf() ?>
        <label>Desde<input type="date" name="desde" required max="<?= date('Y-m-d') ?>"></label>
        <label>Hasta<input type="date" name="hasta" required max="<?= date('Y-m-d') ?>"></label>
        <button class="boton">Solicitar cierre</button>
    </form>
</section>
<?php endif; ?>
<section class="bloque">
    <div class="tabla"><table>
        <thead><tr><th>N.º</th><th>Período</th><th>Solicitó</th><th>Resolvió</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cierres as $c): ?>
            <tr>
                <td><b><?= (int) $c['id'] ?></b></td>
                <td><?= e(fecha($c['periodo_inicio'])) ?> – <?= e(fecha($c['periodo_fin'])) ?></td>
                <td><?= e($c['solicitante']) ?><small><?= e(fechaHora($c['solicitado_en'])) ?></small></td>
                <td><?= e($c['resolutor'] ?? '—') ?><small><?= $c['resuelto_en'] ? e(fechaHora($c['resuelto_en'])) : '' ?></small></td>
                <td><?= App\Core\Vista::generar('cierres/_estado', ['c' => $c], null) ?></td>
                <td class="der"><a href="<?= e(url('cierres.ver', ['id' => $c['id']])) ?>">Abrir →</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$cierres): ?><tr><td colspan="6" class="vacio">Todavía no hay cierres.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
