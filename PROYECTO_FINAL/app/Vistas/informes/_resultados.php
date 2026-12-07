<?php use App\Core\Vista;
// DRY: $s reutiliza la parcial _seccion para cada bloque del informe.
$s = fn(string $n, array $sec) => Vista::generar('informes/_seccion', ['nombre' => $n, 's' => $sec], null);
$r = fn(string $n, int $v, string $clase = 'resultado') => '<tbody><tr class="' . $clase . '"><th colspan="2">' . e($n) . '</th><th class="num">' . e(dinero($v, true)) . '</th></tr></tbody>';
?>
<div class="tabla"><table class="informe">
    <?= $s('Ingresos', $d['ingresos']) ?>
    <?= $s('Costos', $d['costos']) ?>
    <?= $r('Utilidad bruta', $d['utilidad_bruta']) ?>
    <?= $s('Gastos', $d['gastos']) ?>
    <?= $r('Utilidad de operación', $d['utilidad_operativa']) ?>
    <?= $s('Otros ingresos y gastos', $d['otros']) ?>
    <?= $r($d['utilidad_neta'] >= 0 ? 'Utilidad neta del período' : 'Pérdida neta del período', $d['utilidad_neta'], 'resultado final') ?>
</table></div>
