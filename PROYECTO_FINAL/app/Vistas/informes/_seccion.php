<?php // DRY: vista parcial; dibuja cada bloque de cuentas (Activo, Pasivo, Ingresos...) de todos los informes. ?>
<tbody>
    <tr class="grupo"><th colspan="3"><?= e($nombre) ?></th></tr>
    <?php foreach ($s['cuentas'] as $c): ?>
        <tr><td class="codigo-cuenta"><?= e($c['codigo']) ?></td><td><?= e($c['nombre']) ?></td><td class="num"><?= e(dinero($c['monto'])) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$s['cuentas']): ?><tr><td></td><td class="tenue">Sin movimientos</td><td class="num">0.00</td></tr><?php endif; ?>
    <?php if (isset($extra)): ?><tr><td class="codigo-cuenta">—</td><td><?= e($extra[0]) ?></td><td class="num"><?= e(dinero($extra[1])) ?></td></tr><?php endif; ?>
    <tr class="subtotal"><td></td><td>Total <?= e(mb_strtolower($nombre)) ?></td><td class="num"><?= e(dinero($total ?? $s['total'])) ?></td></tr>
</tbody>
