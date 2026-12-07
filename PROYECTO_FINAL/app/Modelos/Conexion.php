<?php
namespace App\Modelos;

use PDO;
use PDOStatement;

// Clase de conexión (PDO). Una sola instancia por cuenta de MariaDB (Singleton):
//   app     -> opera el sistema       lectura -> solo comprueba duplicados
// PDO: clase que envuelve PDO. Todo el sistema habla con la base solo a través de ella.
final class Conexion
{
    /** @var self[] */
    private static array $instancias = [];
    private PDO $pdo;

    private function __construct(string $rol)
    {
        $cuenta = DB_CUENTAS[$rol] ?? throw new \InvalidArgumentException("Cuenta de base de datos desconocida: $rol");
        // PDO: AQUÍ SE CONECTA A LA BASE. new PDO(dsn, usuario, clave, opciones): errores como excepciones, filas como arreglos asociativos y consultas preparadas reales.
        $this->pdo = new PDO(DB_DSN, $cuenta['usuario'], $cuenta['clave'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $this->pdo->exec("SET time_zone = '" . date('P') . "'");
    }

    // PDO: Singleton. La primera llamada crea la conexión; las siguientes reutilizan la misma.
    public static function instancia(string $rol = 'app'): self
    {
        return self::$instancias[$rol] ??= new self($rol);
    }

    // Toda consulta va preparada: los datos nunca se pegan dentro del SQL
    // PDO + DRY: único lugar donde se ejecuta SQL. prepare() separa el SQL de los datos, bindValue() los pasa con su tipo y execute() la corre (evita inyección SQL).
    public function ejecutar(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $clave => $valor) {
            $tipo = match (true) {
                is_int($valor), is_bool($valor) => PDO::PARAM_INT,
                $valor === null                 => PDO::PARAM_NULL,
                default                         => PDO::PARAM_STR,
            };
            $stmt->bindValue(is_int($clave) ? $clave + 1 : $clave, is_bool($valor) ? (int) $valor : $valor, $tipo);
        }
        $stmt->execute();
        return $stmt;
    }

    // PDO: lectura de resultados. fetchAll() = todas las filas, fetch() = una fila, fetchColumn() = un solo valor.
    public function todos(string $sql, array $params = []): array
    {
        return $this->ejecutar($sql, $params)->fetchAll();
    }

    public function uno(string $sql, array $params = []): ?array
    {
        return $this->ejecutar($sql, $params)->fetch() ?: null;
    }

    public function valor(string $sql, array $params = []): mixed
    {
        $v = $this->ejecutar($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    // Los nombres de tabla y columna los fija el código, nunca la persona usuaria
    // PDO: INSERT genérico; lastInsertId() devuelve el id que la base le asignó a la fila nueva.
    public function insertar(string $tabla, array $datos): int
    {
        $cols = array_keys($datos);
        $this->ejecutar("INSERT INTO `$tabla` (`" . implode('`,`', $cols) . '`) VALUES (:' . implode(',:', $cols) . ')', $datos);
        return (int) $this->pdo->lastInsertId();
    }

    public function actualizar(string $tabla, array $datos, int $id): int
    {
        $sets = implode(', ', array_map(fn($c) => "`$c` = :$c", array_keys($datos)));
        return $this->ejecutar("UPDATE `$tabla` SET $sets WHERE id = :_id", $datos + ['_id' => $id])->rowCount();
    }

    // Todo o nada. Si ya hay una transacción abierta, se une a ella.
    // PDO: transacción. beginTransaction() abre, commit() guarda todo, rollBack() deshace todo si algo falla.
    public function transaccion(callable $trabajo): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $trabajo($this);
        }
        $this->pdo->beginTransaction();
        try {
            $resultado = $trabajo($this);
            $this->pdo->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
