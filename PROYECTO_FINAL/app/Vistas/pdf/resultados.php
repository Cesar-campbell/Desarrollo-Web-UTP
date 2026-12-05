<?php use App\Core\Vista;
$s = fn(string $n, array $sec) => Vista::generar('pdf/_seccion', ['nombre' => $n, 's' => $sec], null);
$r = fn(string $n, int $v, string $color) => '<tr bgcolor="' . $color . '" color="#FFFFFF" nobr="true"><td width="78%"><b>' . e($n) . '</b></td><td width="22%" align="right"><b>' . e(dinero($v, true)) . '</b></td></tr>';
?>
<table cellpadding="3">
<?= $s('Ingresos', $d['ingresos']) ?>
<?= $s('Costos', $d['costos']) ?>
<?= $r('Utilidad bruta', $d['utilidad_bruta'], '#5B2D90') ?>
<?= $s('Gastos', $d['gastos']) ?>
<?= $r('Utilidad de operación', $d['utilidad_operativa'], '#5B2D90') ?>
<?= $s('Otros ingresos y gastos', $d['otros']) ?>
<?= $r($d['utilidad_neta'] >= 0 ? 'Utilidad neta del período' : 'Pérdida neta del período', $d['utilidad_neta'], '#212529') ?>
</table>
