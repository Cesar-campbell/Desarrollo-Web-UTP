<?php
// Clases/Validadores.php - Un validador por tipo de campo.
// Herencia: todos extienden Validador y sobrescriben validar().
// Polimorfismo: FormularioRegistro los recorre a todos con la misma llamada ->validar($valor).

abstract class Validador
{
    public function __construct(protected string $etiqueta = '') {}

    // Devuelve el mensaje de error, o '' si el valor es correcto
    abstract public function validar(string $valor): string;
}

// Nombre y apellido: entre 2 y 50 caracteres
final class ValidadorNombre extends Validador
{
    public function validar(string $valor): string
    {
        $largo = mb_strlen($valor);
        if ($largo === 0)    return "Escribe tu {$this->etiqueta}.";
        if ($largo < 2)      return "El {$this->etiqueta} es muy corto.";
        if ($largo > 50)     return "El {$this->etiqueta} es muy largo (máximo 50).";
        return '';
    }
}

// Sexo: debe haberse elegido una de las opciones (ya sanitizada)
final class ValidadorSexo extends Validador
{
    public function validar(string $valor): string
    {
        return $valor === '' ? 'Elige una opción.' : '';
    }
}

// Usuario: de 4 a 20 caracteres (letras minúsculas, números y guion bajo)
final class ValidadorUsuario extends Validador
{
    public function validar(string $valor): string
    {
        if ($valor === '')          return 'Elige un nombre de usuario.';
        if (strlen($valor) < 4)     return 'Mínimo 4 caracteres.';
        if (strlen($valor) > 20)    return 'Máximo 20 caracteres.';
        return '';
    }
}

// Correo: formato válido (filter_var de la rúbrica)
final class ValidadorCorreo extends Validador
{
    public function validar(string $valor): string
    {
        if ($valor === '')                                  return 'Escribe tu correo.';
        if (!filter_var($valor, FILTER_VALIDATE_EMAIL))     return 'El correo no es válido.';
        if (mb_strlen($valor) > 100)                        return 'El correo es muy largo.';
        return '';
    }
}

// Contraseña: 8 a 72 caracteres con mayúsculas, minúsculas y números
final class ValidadorClave extends Validador
{
    public function validar(string $valor): string
    {
        if ($valor === '')                  return 'Escribe una contraseña.';
        if (strlen($valor) < 8)             return 'Mínimo 8 caracteres.';
        if (strlen($valor) > 72)            return 'Máximo 72 caracteres.';
        if (!preg_match('/[a-z]/', $valor) || !preg_match('/[A-Z]/', $valor) || !preg_match('/\d/', $valor)) {
            return 'Usa mayúsculas, minúsculas y números.';
        }
        return '';
    }
}
