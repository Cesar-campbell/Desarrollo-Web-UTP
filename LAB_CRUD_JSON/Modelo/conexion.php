<?php
// Modelo/conexion.php - Clase DB (singleton) sobre PDO.
// Expone insertSeguro, updateSeguro, deleteSeguro y query; todo con sentencias preparadas
// para evitar inyección SQL.

class DB
{
    // Cuenta con privilegios mínimos creada en database.sql (no se usa root)
    private const HOST    = 'localhost';
    private const NOMBRE  = 'productosdb';
    private const USUARIO = 'crud_app';
    private const CLAVE   = 'Crud#Utp2026';

    private static ?DB $instancia = null;
    private PDO $pdo;

    // Constructor privado: la conexión solo se crea una vez (singleton)
    private function __construct()
    {
        $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::NOMBRE . ';charset=utf8mb4';
        $this->pdo = new PDO($dsn, self::USUARIO, self::CLAVE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public static function getInstance(): DB
    {
        return self::$instancia ??= new DB();
    }

    // SELECT: devuelve un arreglo de filas asociativas
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // INSERT seguro: arma la consulta desde un arreglo columna => valor y devuelve el id nuevo
    public function insertSeguro(string $tabla, array $datos): int
    {
        $columnas = array_keys($datos);
        $marcas   = array_map(fn($c) => ':' . $c, $columnas);
        $sql = "INSERT INTO `$tabla` (`" . implode('`, `', $columnas) . "`) VALUES (" . implode(', ', $marcas) . ")";
        $this->pdo->prepare($sql)->execute($datos);
        return (int) $this->pdo->lastInsertId();
    }

    // UPDATE seguro: SET con $datos y WHERE id = $id; devuelve las filas afectadas
    public function updateSeguro(string $tabla, array $datos, int $id): int
    {
        $sets = array_map(fn($c) => "`$c` = :$c", array_keys($datos));
        $sql  = "UPDATE `$tabla` SET " . implode(', ', $sets) . " WHERE id = :_id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($datos + ['_id' => $id]);
        return $stmt->rowCount();
    }

    // DELETE seguro (reto extra de la guía)
    public function deleteSeguro(string $tabla, int $id): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM `$tabla` WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount();
    }
}
