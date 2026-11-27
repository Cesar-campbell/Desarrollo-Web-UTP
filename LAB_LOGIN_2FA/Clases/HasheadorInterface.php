<?php
// Clases/HasheadorInterface.php - Contrato para generar y validar el hash de una contraseña.
// Quien lo implemente puede cambiar de algoritmo sin tocar el resto del sistema.

interface HasheadorInterface
{
    // Devuelve el hash de la contraseña en texto plano
    public function generar(string $clave): string;

    // Comprueba si la contraseña corresponde a ese hash
    public function validar(string $clave, string $hash): bool;
}
