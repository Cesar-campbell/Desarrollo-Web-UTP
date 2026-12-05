<div class="tabla"><table class="informe">
    <thead><tr><th>Fecha</th><th>Asiento / cuenta</th><th class="num">Debe</th><th class="num">Haber</th></tr></thead>
    <?php foreach ($d['asientos'] as $a): $anulada = $a['estado'] === 'anulada'; ?>
        <tbody class="<?= $anulada ? 'anulada' : '' ?>">
            <tr class="grupo"><th><?= e(fecha($a['fecha'])) ?></th><th colspan="3"><?= e(numeroAsiento($a['id'])) ?> · <?= e($a['descripcion']) ?>
                <small><?= e($a['referencia']) ?> · registró <?= e($a['usuario']) ?><?= $anulada ? ' · ANULADO' : '' ?></small></th></tr>
            <?php foreach ($a['lineas'] as $l): ?>
                <tr><td></td><td class="<?= $l['haber'] ? 'sangria' : '' ?>"><?= e($l['codigo'] . ' ' . $l['cuenta']) ?></td>
                    <td class="num"><?= $l['debe'] ? e(dinero($l['debe'])) : '' ?></td><td class="num"><?= $l['haber'] ? e(dinero($l['haber'])) : '' ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    <?php endforeach; ?>
    <?php if (!$d['asientos']): ?><tbody><tr><td colspan="4" class="vacio">No hay asientos en el período.</td></tr></tbody><?php endif; ?>
    <tfoot><tr><th colspan="2">Totales (sin anulados)</th><th class="num"><?= e(dinero($d['total_debe'])) ?></th><th class="num"><?= e(dinero($d['total_haber'])) ?></th></tr></tfoot>
</table></div>
