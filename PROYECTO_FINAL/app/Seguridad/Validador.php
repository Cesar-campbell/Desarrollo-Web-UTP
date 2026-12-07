<?php
namespace App\Seguridad;

use App\Excepciones\ErrorValidacion;

// VALIDAR = comprobar reglas. Se encadenan y al final exigir() lanza todos los errores juntos.
// DRY: reglas de validación (usuario, correo, claveSegura, importe) escritas una vez.
final class Validador
{
    /** @var array<string,string> */
    private array $errores = [];

    public function requerido(string $campo, string $valor, string $etiqueta): self
    {
        return $this->si($valor !== '', $campo, "$etiqueta es obligatorio.");
    }

    public function longitud(string $campo, string $valor, int $min, int $max, string $etiqueta): self
    {
        $n = mb_strlen($valor);
        return $this->si($n >= $min && $n <= $max, $campo, "$etiqueta debe tener entre $min y $max caracteres.");
    }

    public function usuario(string $campo, string $valor): self
    {
        return $this->si(preg_match('/^[a-z][a-z0-9_]{3,19}$/', $valor) === 1, $campo,
            'Entre 4 y 20 caracteres: letras, números o guion bajo, empezando por letra.');
    }

    public function correo(string $campo, string $valor): self
    {
        return $this->si(filter_var($valor, FILTER_VALIDATE_EMAIL) !== false, $campo, 'El correo no tiene un formato válido.');
    }

    public function claveSegura(string $campo, string $valor): self
    {
        $ok = mb_strlen($valor) >= CLAVE_LONGITUD_MIN && mb_strlen($valor) <= 72
            && preg_match('/\p{Lu}/u', $valor) && preg_match('/\p{Ll}/u', $valor)
            && preg_match('/\d/', $valor) && preg_match('/[^\p{L}\d]/u', $valor);
        return $this->si((bool) $ok, $campo,
            'Mínimo ' . CLAVE_LONGITUD_MIN . ' caracteres, con mayúscula, minúscula, número y símbolo.');
    }

    public function iguales(string $campo, string $a, string $b, string $mensaje): self
    {
        return $this->si(hash_equals($a, $b), $campo, $mensaje);
    }

    public function fecha(string $campo, string $valor): self
    {
        $f = \DateTime::createFromFormat('!Y-m-d', $valor);
        return $this->si($f !== false && $f->format('Y-m-d') === $valor && $valor >= '2000-01-01', $campo, 'La fecha no es válida.');
    }

    public function noFutura(string $campo, string $valor): self
    {
        return $this->si($valor <= date('Y-m-d'), $campo, 'La fecha no puede ser posterior a hoy.');
    }

    public function importe(string $campo, string $valor): self
    {
        return $this->si(preg_match('/^\d{1,11}(\.\d{1,2})?$/', $valor) === 1, $campo, 'Importe no válido (máximo dos decimales).');
    }

    public function codigoCuenta(string $campo, string $valor): self
    {
        return $this->si(preg_match('/^[1-7](\.\d{1,2}){0,3}$/', $valor) === 1, $campo,
            'Empieza por la clase (1 a 7) y separa niveles con puntos. Ej.: 1.1.05');
    }

    // Regla libre
    public function si(bool $condicion, string $campo, string $mensaje): self
    {
        if (!$condicion) {
            $this->errores[$campo] ??= $mensaje;
        }
        return $this;
    }

    public function correcto(): bool
    {
        return $this->errores === [];
    }

    /** @return array<string,string> */
    public function errores(): array
    {
        return $this->errores;
    }

    public function exigir(): void
    {
        if (!$this->correcto()) {
            throw new ErrorValidacion($this->errores);
        }
    }
}
