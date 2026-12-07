# LAB_CRUD_JSON — CRUD con Fetch + PHP OOP + MySQL

Laboratorio de Desarrollo Web (UTP). Guardar, modificar, buscar y eliminar productos desde un formulario dinámico: el navegador envía `FormData` con `fetch` a un controlador PHP que responde solo JSON. Interfaz con Bootstrap 5 y el estilo Brave compartido (`../extras/brave-style.css`).

## Estructura

```
LAB_CRUD_JSON/
├── database.sql          Crea la base productosdb y la tabla productos
├── Modelo/
│   ├── conexion.php      Clase DB (singleton, PDO): query, insertSeguro, updateSeguro, deleteSeguro
│   ├── Modelo.php        Clase abstracta base: errores, obtener() y eliminar() con static::tabla()
│   └── Productos.php     Clase Producto (extiende Modelo): validar(), guardar(), editar(), buscar()
├── registrar.php         Controlador: switch ($_POST['Accion']) -> Guardar | Modificar | Buscar | Eliminar
├── index.html            Formulario y tabla (Bootstrap 5 + estilo Brave)
├── css/estilo.css        Estilos propios del laboratorio
└── script.js             Eventos, FormData, fetch, switch en JS y alertas SweetAlert2
```

## Instalación

1. Importa la base con un administrador de **MariaDB**: `sudo mariadb < database.sql` (o abre `database.sql` en DBeaver y ejecútalo como script). Crea la base, la tabla y la cuenta `crud_app`, que solo puede operar sobre `productos`.
2. Si cambias la contraseña de `crud_app`, actualízala en las constantes de [`Modelo/conexion.php`](Modelo/conexion.php).
3. Abre `http://localhost/Desarrollo-Web-UTP/LAB_CRUD_JSON/index.html`.

El formulario envía `Accion` (Guardar, Modificar, Buscar, Eliminar), `Codigo`, `Producto`, `Precio`, `Cantidad` e `idp` (id del producto), los mismos campos que usa la profesora en su prueba con Postman. Se puede probar `registrar.php` directo con POST `form-data`.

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

## POO aplicada

- **Herencia y clase abstracta:** `Producto extends Modelo`. `Modelo` obliga a cada modelo a definir `tabla()` y `validar()` (métodos abstractos) y trae lo común.
- **Enlace estático tardío:** `Modelo::obtener()` y `eliminar()` usan `static::tabla()`, así funcionan con la tabla de cada subclase.
- **Singleton:** `DB::getInstance()` (constructor privado). **Encapsulamiento:** propiedades y métodos `private`/`protected`.

## Metadatos

El `<head>` de `index.html` incluye `charset`, `viewport`, `author`, `description`, `keywords`, `robots`, `theme-color` y etiquetas Open Graph.

## Seguridad y validación

- PDO con sentencias preparadas (sin inyección SQL) en búsqueda, insert, update y delete.
- Validación en el cliente (JS) y en el servidor (PHP); el código no se puede repetir.
- Lista blanca de caracteres en `Codigo` (letras sin tilde, números, guion) y `Producto` (letras, números, espacios, punto, guion), en JS y en PHP.
- La tabla escapa el texto antes de pintarlo (sin XSS).

## Rúbrica

| Criterio | Dónde |
|---|---|
| Guardar, editar y buscar | `index.html` + `script.js` + `registrar.php` |
| Bootstrap y alertas | `index.html` (grid, formulario, tabla, botones, alerta de errores) |
| Lógica centralizada con switch | `registrar.php` |
| Switch en JavaScript | `script.js` (`modoFormulario`, `procesarRespuesta`, clics de la tabla) |
| Clase DB | `Modelo/conexion.php` |
| Clase Producto (herencia de `Modelo`) | `Modelo/Productos.php`, `Modelo/Modelo.php` |
| Validaciones y errores | `Producto::validar()` y `validarCliente()` |
| JSON success/message/errors | `registrar.php` |
| SweetAlert2 | `script.js` |
| Reto extra | Acción `Eliminar` con confirmación y paginación de la tabla (6 por página) |
