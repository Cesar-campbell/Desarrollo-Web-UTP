<?php
// Modelo/Modelo.php - Clase base abstracta de los modelos (herencia).
// Trae lo común (errores, obtener por id, eliminar) y obliga a cada modelo a definir
// su tabla y su validación (métodos abstractos). Usa enlace estático tardío (static::).
require_once __DIR__ . '/conexion.php';

abstract class Modelo
{
    // Errores de validación: campo => mensaje
    protected array $errores = [];

    // Cada modelo dice en qué tabla guarda sus datos
    abstract protected static function tabla(): string;

    // Cada modelo valida sus propios campos; $esNuevo distingue guardar de modificar
    abstract public function validar(bool $esNuevo): bool;

    public function errores(): array
    {
        return $this->errores;
    }

    public function agregarError(string $campo, string $mensaje): void
    {
        $this->errores[$campo] = $mensaje;
    }

    // Devuelve una fila por id o null (static::tabla() usa la tabla de la subclase)
    public static function obtener(int $id): ?array
    {
        $filas = DB::getInstance()->query('SELECT * FROM ' . static::tabla() . ' WHERE id = :id', ['id' => $id]);
        return $filas[0] ?? null;
    }

    // Elimina por id (reto extra)
    public static function eliminar(int $id): bool
    {
        return DB::getInstance()->deleteSeguro(static::tabla(), $id) > 0;
    }
}
