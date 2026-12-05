<?php use App\Modelos\Auditoria; ?>
<header class="titulo">
    <div><p class="rotulo">Trazabilidad</p><h1>Bitácora de auditoría</h1></div>
    <div class="acciones"><button type="button" class="boton boton-oscuro" data-comprobar="<?= e(url('auditoria.comprobar')) ?>">Comprobar integridad</button></div>
</header>
<div id="integridad" class="aviso" hidden role="status"></div>
<form class="filtros" method="get">
    <input type="hidden" name="r" value="auditoria">
    <label>Módulo<select name="tabla"><option value="">Todos</option>
        <?php foreach (Auditoria::TABLAS as $k => $v): ?><option value="<?= e($k) ?>"<?= $filtros['tabla'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Acción<select name="accion"><option value="">Todas</option>
        <?php foreach (Auditoria::ACCIONES as $k => $v): ?><option value="<?= e($k) ?>"<?= $filtros['accion'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Quién<select name="usuario"><option value="">Todos</option>
        <?php foreach ($usuarios as $x): ?><option<?= $filtros['usuario'] === $x ? ' selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></label>
    <label>Registro N.º<input type="number" name="registro" min="0" value="<?= $filtros['registro'] ?: '' ?>"></label>
    <label>Desde<input type="date" name="desde" value="<?= e($filtros['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>"></label>
    <button class="boton boton-oscuro">Filtrar</button>
</form>
<section class="bloque">
    <ol class="linea-tiempo">
        <?php foreach ($pagina['filas'] as $h): ?>
            <li class="accion-<?= e(strtolower($h['action'])) ?>">
                <p><span class="chip"><?= e(Auditoria::ACCIONES[$h['action']] ?? $h['action']) ?></span>
                    <b><?= e($h['user_name']) ?></b> en <b><?= e(Auditoria::TABLAS[$h['table_name']] ?? $h['table_name']) ?></b>, registro <?= (int) $h['record_id'] ?>
                    <span class="tenue">· <?= e(date('d/m/Y H:i:s', strtotime($h['created_at']))) ?> · IP <?= e($h['ip_address']) ?> · #<?= (int) $h['id'] ?></span></p>
                <?= App\Core\Vista::generar('auditoria/_cambios', ['h' => $h], null) ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if (!$pagina['filas']): ?><p class="vacio">No hay registros con esos filtros.</p><?php endif; ?>
    <?= App\Core\Vista::generar('plantillas/_paginas', ['pagina' => $pagina, 'ruta' => 'auditoria', 'filtros' => array_filter($filtros)], null) ?>
</section>
