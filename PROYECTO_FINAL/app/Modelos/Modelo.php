<?php
namespace App\Modelos;

// Clase base de los modelos: cada uno opera sobre su tabla
// DRY: los 12 modelos heredan buscar(), exigir() y paginar(); se escriben una sola vez.
abstract class Modelo
{
    protected const TABLA = '';

    protected Conexion $db;
    protected Auditoria $auditoria;

    // PDO: cada modelo toma la conexión compartida (Conexion::instancia()).
    public function __construct(?Conexion $db = null)
    {
        $this->db = $db ?? Conexion::instancia();
        $this->auditoria = $this instanceof Auditoria ? $this : new Auditoria($this->db);
    }

    public function buscar(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM `' . static::TABLA . '` WHERE id = ?', [$id]);
    }

    public function exigir(int $id): array
    {
        return $this->buscar($id) ?? throw new \App\Excepciones\NoEncontrado();
    }

    // Devuelve la página pedida y el total de filas
    protected function paginar(string $columnas, string $desde, string $orden, array $params, int $pagina, int $porPagina = POR_PAGINA): array
    {
        $total   = (int) $this->db->valor("SELECT COUNT(*) $desde", $params);
        $paginas = max(1, (int) ceil($total / $porPagina));
        $pagina  = min($pagina, $paginas);
        $salto   = ($pagina - 1) * $porPagina;
        $filas   = $this->db->todos("SELECT $columnas $desde $orden LIMIT $porPagina OFFSET $salto", $params);
        return compact('filas', 'total', 'paginas', 'pagina');
    }

    protected static function comodin(string $texto): string
    {
        return '%' . addcslashes($texto, '%_\\') . '%';
    }
}
