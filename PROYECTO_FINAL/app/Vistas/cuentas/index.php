<?php use App\Modelos\Cuenta; ?>
<header class="titulo">
    <div><p class="rotulo">Contabilidad</p><h1>Catálogo de cuentas</h1></div>
    <div class="acciones"><?php if (puede('cuentas.crear')): ?><button type="button" class="boton" id="nueva">+ Nueva cuenta</button><?php endif; ?></div>
</header>
<div id="mensaje" class="aviso" hidden role="status"></div>
<form class="filtros" id="filtros">
    <label>Buscar<input name="q" placeholder="Código o nombre" maxlength="50" autocomplete="off"></label>
    <label>Clase<select name="clase"><option value="0">Todas</option>
        <?php foreach (Cuenta::CLASES as $n => $nombre): ?><option value="<?= $n ?>"><?= $n ?> · <?= e($nombre) ?></option><?php endforeach; ?></select></label>
</form>
<section class="bloque" id="catalogo"
    data-lista="<?= e(url('cuentas.lista')) ?>" data-crear="<?= e(url('cuentas.crear')) ?>" data-editar="<?= e(url('cuentas.editar')) ?>"
    data-eliminar="<?= e(url('cuentas.eliminar')) ?>" data-disponible="<?= e(url('cuentas.disponible')) ?>"
    data-puede-editar="<?= puede('cuentas.editar') ? 1 : 0 ?>" data-puede-eliminar="<?= puede('cuentas.eliminar') ? 1 : 0 ?>">
    <div class="tabla"><table>
        <thead><tr><th>Código</th><th>Cuenta</th><th>Clase</th><th>Naturaleza</th><th>Registrada por</th><th>Último cambio</th><th></th></tr></thead>
        <tbody id="filas"><tr><td colspan="7" class="vacio">Cargando…</td></tr></tbody>
    </table></div>
    <nav class="paginas"><span id="resumen"></span>
        <button type="button" class="boton boton-claro" id="anterior">← Anterior</button>
        <button type="button" class="boton boton-claro" id="siguiente">Siguiente →</button></nav>
</section>
<dialog id="ficha">
    <form id="formCuenta" class="formulario" novalidate>
        <h2 id="fichaTitulo">Nueva cuenta</h2>
        <input type="hidden" name="id">
        <label>Código<input name="codigo" maxlength="15" placeholder="1.1.05" required autocomplete="off"><small class="campo-error" data-error="codigo"></small></label>
        <label>Nombre<input name="nombre" maxlength="80" required><small class="campo-error" data-error="nombre"></small></label>
        <label>Naturaleza<select name="naturaleza"><option value="deudora">Deudora</option><option value="acreedora">Acreedora</option></select><small class="campo-error" data-error="naturaleza"></small></label>
        <label class="opcion"><input type="checkbox" name="acepta_movimientos" value="1" checked><span>Recibe movimientos (desmarca para cuentas de grupo)</span></label>
        <label class="opcion"><input type="checkbox" name="activa" value="1" checked><span>Activa</span></label>
        <p class="acciones"><button class="boton">Guardar</button> <button type="button" class="boton boton-claro" data-cancelar>Cancelar</button></p>
    </form>
</dialog>
<script src="assets/js/cuentas.js" defer></script>
