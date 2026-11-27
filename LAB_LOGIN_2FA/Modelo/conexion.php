<?php
// Modelo/conexion.php - Clase DB sobre PDO. Una instancia por rol (app / lectura),
// cada rol usa una cuenta de MySQL distinta con privilegios mínimos.

class DB
{
    /** @var DB[] */
    private static array $instancias = [];
    private PDO $pdo;

    private function __construct(string $rol)
    {
        $cuenta = DB_CUENTAS[$rol] ?? throw new InvalidArgumentException("Rol de base de datos desconocido: $rol");
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';
        $this->pdo = new PDO($dsn, $cuenta['usuario'], $cuenta['clave'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function instancia(string $rol = 'app'): DB
    {
        return self::$instancias[$rol] ??= new DB($rol);
    }

    // SELECT con parámetros: devuelve todas las filas
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // INSERT seguro desde columna => valor; devuelve el id nuevo
    public function insertSeguro(string $tabla, array $datos): int
    {
        $cols   = array_keys($datos);
        $marcas = array_map(fn($c) => ':' . $c, $cols);
        $sql = "INSERT INTO `$tabla` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $marcas) . ")";
        $this->pdo->prepare($sql)->execute($datos);
        return (int) $this->pdo->lastInsertId();
    }

    // UPDATE seguro por id
    public function updateSeguro(string $tabla, array $datos, int $id): int
    {
        $sets = array_map(fn($c) => "`$c` = :$c", array_keys($datos));
        $stmt = $this->pdo->prepare("UPDATE `$tabla` SET " . implode(', ', $sets) . " WHERE id = :_id");
        $stmt->execute($datos + ['_id' => $id]);
        return $stmt->rowCount();
    }
}
