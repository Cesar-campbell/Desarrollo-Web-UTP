<?php
// Modelo/Productos.php - Clase Producto: propiedades, validación y operaciones sobre la tabla.
require_once __DIR__ . '/Modelo.php';

class Producto extends Modelo
{
    private const TABLA = 'productos';
    // Listas blancas: solo se acepta lo que está aquí; < > / ( ) ; " ' y demás se rechazan
    private const PATRON_CODIGO   = '/^[A-Za-z0-9-]+$/';
    private const PATRON_PRODUCTO = '/^[\p{L}\p{M}\p{N} .-]+$/u';

    public int $id = 0;
    public string $codigo = '';
    public string $producto = '';
    public string $precio = '';
    public string $cantidad = '';

    protected static function tabla(): string
    {
        return self::TABLA;
    }

    // Carga y limpia los datos que llegan de $_POST
    public function __construct(array $datos = [])
    {
        $this->id       = (int) ($datos['idp'] ?? 0);
        $this->codigo   = trim((string) ($datos['Codigo'] ?? ''));
        $this->producto = trim((string) ($datos['Producto'] ?? ''));
        $this->precio   = trim((string) ($datos['Precio'] ?? ''));
        $this->cantidad = trim((string) ($datos['Cantidad'] ?? ''));
    }

    // Valida campos obligatorios y formato. Regla de negocio de la guía:
    // al guardar un producto nuevo la cantidad mínima es 1; al modificar puede ser 0 (agotado).
    public function validar(bool $esNuevo): bool
    {
        $this->errores = [];

        if ($this->codigo === '') {
            $this->errores['Codigo'] = 'El código es obligatorio.';
        } elseif (mb_strlen($this->codigo) > 20) {
            $this->errores['Codigo'] = 'El código no puede pasar de 20 caracteres.';
        } elseif (!preg_match(self::PATRON_CODIGO, $this->codigo)) {
            $this->errores['Codigo'] = 'El código solo admite letras sin tilde, números y guion.';
        }

        if ($this->producto === '') {
            $this->errores['Producto'] = 'El nombre del producto es obligatorio.';
        } elseif (mb_strlen($this->producto) > 100) {
            $this->errores['Producto'] = 'El producto no puede pasar de 100 caracteres.';
        } elseif (!preg_match(self::PATRON_PRODUCTO, $this->producto)) {
            $this->errores['Producto'] = 'El producto solo admite letras, números, espacios, punto y guion.';
        }

        if ($this->precio === '') {
            $this->errores['Precio'] = 'El precio es obligatorio.';
        } elseif (!is_numeric($this->precio) || (float) $this->precio < 0 || (float) $this->precio > 99999999.99) {
            $this->errores['Precio'] = 'El precio debe ser un número válido mayor o igual a 0.';
        }

        $minimo = $esNuevo ? 1 : 0;
        if ($this->cantidad === '') {
            $this->errores['Cantidad'] = 'La cantidad es obligatoria.';
        } elseif (filter_var($this->cantidad, FILTER_VALIDATE_INT) === false || (int) $this->cantidad < $minimo) {
            $this->errores['Cantidad'] = "La cantidad debe ser un entero mayor o igual a $minimo.";
        }

        return empty($this->errores);
    }

    // Verifica que el código no esté repetido en otro producto
    private function codigoDuplicado(): bool
    {
        $filas = DB::getInstance()->query(
            'SELECT id FROM ' . self::TABLA . ' WHERE codigo = :c AND id <> :id LIMIT 1',
            ['c' => $this->codigo, 'id' => $this->id]
        );
        return !empty($filas);
    }

    private function datos(): array
    {
        return [
            'codigo'   => $this->codigo,
            'producto' => $this->producto,
            'precio'   => number_format((float) $this->precio, 2, '.', ''),
            'cantidad' => (int) $this->cantidad,
        ];
    }

    // Inserta el producto; devuelve el id nuevo
    public function guardar(): int
    {
        if ($this->codigoDuplicado()) {
            $this->errores['Codigo'] = 'Ya existe un producto con ese código.';
            return 0;
        }
        return DB::getInstance()->insertSeguro(self::TABLA, $this->datos());
    }

    // Actualiza el producto por id; devuelve true si existe (aunque no cambie ningún valor)
    public function editar(): bool
    {
        if ($this->codigoDuplicado()) {
            $this->errores['Codigo'] = 'Ya existe otro producto con ese código.';
            return false;
        }
        DB::getInstance()->updateSeguro(self::TABLA, $this->datos(), $this->id);
        return !empty(self::obtener($this->id));
    }

    // Busca por código o nombre (LIKE). Con texto vacío devuelve todos (ListarProductos)
    public static function buscar(string $texto = ''): array
    {
        $texto = trim($texto);
        if ($texto === '') {
            return DB::getInstance()->query('SELECT * FROM ' . self::TABLA . ' ORDER BY id DESC');
        }
        return DB::getInstance()->query(
            'SELECT * FROM ' . self::TABLA . ' WHERE codigo LIKE :t1 OR producto LIKE :t2 ORDER BY id DESC',
            ['t1' => '%' . $texto . '%', 't2' => '%' . $texto . '%']
        );
    }
}
