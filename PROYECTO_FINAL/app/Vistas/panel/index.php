<?php use App\Core\Sesion; ?>
<header class="titulo">
    <div>
        <p class="rotulo">Panel · <?= e(fecha(date('Y-m-d'))) ?></p>
        <h1>Hola, <?= e(Sesion::usuario()['nombre']) ?>.</h1>
    </div>
    <div class="acciones">
        <?php if (puede('transacciones.crear')): ?><a class="boton" href="<?= e(url('diario.nuevo')) ?>">+ Nuevo asiento</a><?php endif; ?>
    </div>
</header>

<?php if (!Sesion::usuario()['permisos']): ?>
<section class="bloque espera">
    <p class="rotulo">Cuenta creada</p>
    <h2>Falta que te asignen un rol</h2>
    <p>Un administrador debe darte acceso. Cuando lo haga, tus módulos aparecerán en el menú.</p>
    <p class="acciones"><a class="boton" href="<?= e(url('panel')) ?>">Volver a comprobar</a> <a class="boton boton-claro" href="<?= e(url('perfil')) ?>">Mi cuenta</a></p>
</section>
<?php endif; ?>

<?php if ($balance): ?>
<section class="cifras">
    <article class="cifra cifra-mayor">
        <p>Total activo</p>
        <strong><?= e(dinero($balance['activo']['total'], true)) ?></strong>
        <span class="chip <?= $balance['cuadra'] ? 'chip-bien' : 'chip-mal' ?>"><?= $balance['cuadra'] ? 'Activo = Pasivo + Patrimonio' : 'El balance no cuadra' ?></span>
    </article>
    <article class="cifra"><p>Pasivo</p><strong><?= e(dinero($balance['pasivo']['total'], true)) ?></strong></article>
    <article class="cifra"><p>Patrimonio</p><strong><?= e(dinero($balance['total_patrimonio'], true)) ?></strong></article>
    <article class="cifra cifra-acento"><p>Resultado acumulado</p><strong><?= e(dinero($balance['resultado_acumulado'], true)) ?></strong></article>
</section>
<?php endif; ?>

<div class="dos-columnas">
    <?php if ($meses): $tope = max(1, max(array_map(fn($m) => max($m['ingresos'], $m['egresos']), $meses))); ?>
    <section class="bloque">
        <h2>Ingresos y egresos, últimos seis meses</h2>
        <div class="barras" role="img" aria-label="Comparación mensual de ingresos y egresos">
            <?php foreach ($meses as $m): ?>
                <div class="mes">
                    <div class="par">
                        <span class="b-ing" style="height:<?= round(max(0, $m['ingresos']) * 100 / $tope, 1) ?>%" title="Ingresos <?= e(dinero($m['ingresos'], true)) ?>"></span>
                        <span class="b-egr" style="height:<?= round(max(0, $m['egresos']) * 100 / $tope, 1) ?>%" title="Egresos <?= e(dinero($m['egresos'], true)) ?>"></span>
                    </div>
                    <small><?= e(date('m/y', strtotime($m['mes']))) ?></small>
                    <small class="neta <?= $m['neta'] < 0 ? 'negativo' : '' ?>"><?= e(dinero($m['neta'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="leyenda"><span class="b-ing"></span> Ingresos <span class="b-egr"></span> Costos y gastos · debajo, la utilidad neta</p>
    </section>
    <?php endif; ?>

    <?php if (puede('cierres.ver')): ?>
    <section class="bloque">
        <h2>Cierres recientes</h2>
        <?php if (!$cierres): ?><p class="tenue">Todavía no se ha solicitado ningún cierre.</p><?php endif; ?>
        <ul class="lista-cierres">
            <?php foreach ($cierres as $c): ?>
                <li><a href="<?= e(url('cierres.ver', ['id' => $c['id']])) ?>">
                    <span><?= e(fecha($c['periodo_inicio'])) ?> – <?= e(fecha($c['periodo_fin'])) ?></span>
                    <?= App\Core\Vista::generar('cierres/_estado', ['c' => $c], null) ?>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</div>

<?php if ($recientes): ?>
<section class="bloque">
    <h2>Últimos asientos</h2>
    <div class="tabla"><table>
        <thead><tr><th>Asiento</th><th>Fecha</th><th>Descripción</th><th>Registró</th><th class="num">Importe</th></tr></thead>
        <tbody>
        <?php foreach ($recientes as $t): ?>
            <tr class="<?= $t['estado'] === 'anulada' ? 'anulada' : '' ?>">
                <td><a href="<?= e(url('diario.ver', ['id' => $t['id']])) ?>"><?= e(numeroAsiento((int) $t['id'])) ?></a></td>
                <td><?= e(fecha($t['fecha'])) ?></td><td><?= e($t['descripcion']) ?></td><td><?= e($t['registrado_por']) ?></td>
                <td class="num"><?= e(dinero(centavos($t['total']))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>
