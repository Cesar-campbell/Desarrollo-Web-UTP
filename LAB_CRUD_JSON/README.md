# LAB_CRUD_JSON — CRUD con Fetch + PHP OOP + MySQL

Laboratorio de Desarrollo Web (UTP). Guardar, modificar, buscar y eliminar productos desde un formulario dinámico: el navegador envía `FormData` con `fetch` a un controlador PHP que responde solo JSON.

## Estructura

```
LAB_CRUD_JSON/
├── database.sql          Crea la base productosdb y la tabla productos
├── Modelo/
│   ├── conexion.php      Clase DB (singleton, PDO): query, insertSeguro, updateSeguro, deleteSeguro
│   └── Productos.php     Clase Producto: validar(), guardar(), editar(), buscar(), obtener(), eliminar()
├── registrar.php         Controlador: switch ($_POST['Accion']) -> Guardar | Modificar | Buscar | Eliminar
├── index.html            Formulario y tabla (Bootstrap 5)
└── script.js             Eventos, FormData, fetch, switch en JS y alertas SweetAlert2
```

## Instalación

1. Importa la base con un administrador: `sudo mariadb < database.sql` (o pega `database.sql` en phpMyAdmin). Crea la base, la tabla y la cuenta `crud_app`, que solo puede operar sobre `productos`.
2. Si cambias la contraseña de `crud_app`, actualízala en las constantes de [`Modelo/conexion.php`](Modelo/conexion.php).
3. Abre `http://localhost/Desarrollo-Web-UTP/LAB_CRUD_JSON/index.html`.

## Respuesta JSON

Todas las respuestas de `registrar.php` tienen la misma forma:

```json
{ "success": false, "message": "Revisa los campos del formulario.", "accion": "Guardar",
  "errors": { "Cantidad": "La cantidad debe ser un entero mayor o igual a 1." }, "data": null }
```

`registrar.php` no imprime nada más que ese JSON (los errores de PHP van al log, no a la salida) para que `res.json()` nunca falle.

## Regla de negocio (cantidad)

- **Guardar:** `min="1"`, un producto nuevo debe nacer con existencias.
- **Modificar:** `min="0"`, un producto agotado debe poder editarse (cambiar precio o nombre). El JS cambia el `min` según el modo y PHP aplica la misma regla.

## Seguridad y validación

- PDO con sentencias preparadas (sin inyección SQL) en búsqueda, insert, update y delete.
- Validación en el cliente (JS) y en el servidor (PHP); el código no se puede repetir.
- La tabla escapa el texto antes de pintarlo (sin XSS).

## Rúbrica

| Criterio | Dónde |
|---|---|
| Guardar, editar y buscar | `index.html` + `script.js` + `registrar.php` |
| Bootstrap | `index.html` (grid, formulario, tabla, botones) |
| Lógica centralizada con switch | `registrar.php` |
| Switch en JavaScript | `script.js` (`modoFormulario`, `procesarRespuesta`, clics de la tabla) |
| Clase DB | `Modelo/conexion.php` |
| Clase Producto | `Modelo/Productos.php` |
| Validaciones y errores | `Producto::validar()` y `validarCliente()` |
| JSON success/message/errors | `registrar.php` |
| SweetAlert2 | `script.js` |
| Reto extra | Acción `Eliminar` con confirmación |
