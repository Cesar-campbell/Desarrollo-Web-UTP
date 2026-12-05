<section class="p-portada">
    <div class="p-titular">
        <p class="rotulo">Sistema financiero</p>
        <h1>Lo que no queda registrado, <em>no se puede defender.</em></h1>
        <p class="p-entrada">Cada compra, venta y pago de una empresa cuenta una historia. <?= e(APP_NOMBRE) ?> la guarda completa:
            quién la escribió, cuándo, qué decía antes y quién la aprobó.</p>
        <p class="p-acciones">
            <a class="boton boton-grande" href="<?= e(url('acceso')) ?>">Entrar al sistema</a>
            <a class="enlace" href="<?= e(url('verificar')) ?>">Verificar un informe →</a>
        </p>
    </div>
    <figure class="p-asiento" aria-label="Ejemplo de un asiento contable">
        <figcaption>Asiento AS-000005 <span class="chip chip-bien">Cuadrado</span></figcaption>
        <table>
            <tr><th>Cuenta</th><th>Debe</th><th>Haber</th></tr>
            <tr><td>Caja</td><td>10,700.00</td><td></td></tr>
            <tr><td>Ventas</td><td></td><td>10,000.00</td></tr>
            <tr><td>ITBMS por pagar</td><td></td><td>700.00</td></tr>
            <tr class="total"><td>Totales</td><td>10,700.00</td><td>10,700.00</td></tr>
        </table>
        <img src="assets/img/sello-confiable.svg" alt="Sello de informe confiable" width="170" height="85">
    </figure>
</section>

<section class="p-importancia" id="importancia">
    <h2>Por qué importa registrar las transacciones en un sistema</h2>
    <div class="p-columnas">
        <p>Una hoja de cálculo se puede cambiar sin dejar huella. Cuando llega una auditoría, un préstamo o una
            disputa con un socio, la pregunta no es solo <b>cuánto</b>, sino <b>cómo sabemos que es verdad</b>.</p>
        <p>Un sistema contable obliga a que cada movimiento tenga contrapartida, fecha y responsable. Los errores se
            corrigen o se anulan a la vista de todos, nunca desaparecen. Así las decisiones se toman sobre cifras
            que se pueden explicar.</p>
    </div>
</section>

<section class="p-bondades" id="bondades">
    <h2>Bondades</h2>
    <ol>
        <li><b>Transparencia total</b><p>Una bitácora de auditoría que no se edita. Cada operación queda unida a una persona, una hora y un origen: una cadena de responsabilidad clara.</p></li>
        <li><b>Cumplimiento normativo</b><p>Se conserva el estado anterior y el posterior de la información, lo que facilita las auditorías externas.</p></li>
        <li><b>Control preventivo</b><p>El cierre se protege con firma digital. Quien autoriza no puede negar después su aprobación.</p></li>
        <li><b>Informes que se delatan</b><p>Si alguien cambia un dato después de firmado, el informe muestra de inmediato que ya no es confiable.</p></li>
        <li><b>Cada quien en su lugar</b><p>Roles con permisos distintos: quien registra no es quien aprueba.</p></li>
        <li><b>Cuentas que cuadran</b><p>Partida doble obligatoria, Estado de Resultados y Balance General al momento.</p></li>
    </ol>
</section>

<section class="p-valor" id="valor">
    <div>
        <h2>Valor estratégico</h2>
        <ul>
            <li><b>Decidir a tiempo.</b> La utilidad y la posición financiera están disponibles sin esperar al fin de año.</li>
            <li><b>Ganar confianza.</b> Bancos, socios y auditores reciben documentos que pueden comprobar por sí mismos.</li>
            <li><b>Reducir fraude.</b> Alterar una cifra deja de ser silencioso.</li>
            <li><b>Cuidar la memoria.</b> La historia contable no se va cuando una persona deja la empresa.</li>
        </ul>
    </div>
    <div class="p-flujo">
        <h3>Cómo se cierra un período</h3>
        <ol>
            <li><b>Solicitud</b> Operaciones marca el período como listo.</li>
            <li><b>Revisión</b> El sistema arma el resumen de los tres informes.</li>
            <li><b>Autorización</b> El Gerente Financiero firma con su llave personal.</li>
            <li><b>Constancia</b> La firma y la acción quedan registradas para siempre.</li>
        </ol>
    </div>
</section>
