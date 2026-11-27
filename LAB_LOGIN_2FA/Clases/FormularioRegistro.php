<?php
// Clases/FormularioRegistro.php - Recibe lo que llega de $_POST, lo sanitiza y lo valida.
// Cada método valida un solo campo (una responsabilidad); validar() los junta.
require_once __DIR__ . '/SanitizarEntrada.php';

class FormularioRegistro
{
    private array $datos = [];
    private array $errores = [];
    private string $clave = '';
    private string $clave2 = '';

    public function __construct(array $post)
    {
        $this->cargar($post);
    }

    // Sanitiza cada campo. Las contraseñas NO se modifican (cambiarlas alteraría lo que el usuario eligió)
    private function cargar(array $post): void
    {
        $this->datos = [
            'nombre'   => SanitizarEntrada::nombre((string) ($post['nombre'] ?? '')),
            'apellido' => SanitizarEntrada::nombre((string) ($post['apellido'] ?? '')),
            'sexo'     => SanitizarEntrada::sexo((string) ($post['sexo'] ?? '')),
            'usuario'  => SanitizarEntrada::usuario((string) ($post['usuario'] ?? '')),
            'correo'   => SanitizarEntrada::correo((string) ($post['correo'] ?? '')),
        ];
        $this->clave  = (string) ($post['clave'] ?? '');
        $this->clave2 = (string) ($post['clave2'] ?? '');
    }

    private function validarNombre(string $campo, string $etiqueta): void
    {
        $largo = mb_strlen($this->datos[$campo]);
        if ($largo === 0)      $this->errores[$campo] = "Escribe tu $etiqueta.";
        elseif ($largo < 2)    $this->errores[$campo] = "El $etiqueta es muy corto.";
        elseif ($largo > 50)   $this->errores[$campo] = "El $etiqueta es muy largo (máximo 50).";
    }

    private function validarSexo(): void
    {
        if ($this->datos['sexo'] === '') $this->errores['sexo'] = 'Elige una opción.';
    }

    private function validarUsuario(): void
    {
        $u = $this->datos['usuario'];
        if ($u === '')                    $this->errores['usuario'] = 'Elige un nombre de usuario.';
        elseif (strlen($u) < 4)           $this->errores['usuario'] = 'Mínimo 4 caracteres.';
        elseif (strlen($u) > 20)          $this->errores['usuario'] = 'Máximo 20 caracteres.';
    }

    private function validarCorreo(): void
    {
        $c = $this->datos['correo'];
        if ($c === '')                                       $this->errores['correo'] = 'Escribe tu correo.';
        elseif (!filter_var($c, FILTER_VALIDATE_EMAIL))      $this->errores['correo'] = 'El correo no es válido.';
        elseif (mb_strlen($c) > 100)                         $this->errores['correo'] = 'El correo es muy largo.';
    }

    private function validarClave(): void
    {
        $k = $this->clave;
        if ($k === '')                                  $this->errores['clave'] = 'Escribe una contraseña.';
        elseif (strlen($k) < 8)                         $this->errores['clave'] = 'Mínimo 8 caracteres.';
        elseif (strlen($k) > 72)                        $this->errores['clave'] = 'Máximo 72 caracteres.';
        elseif (!preg_match('/[a-z]/', $k) || !preg_match('/[A-Z]/', $k) || !preg_match('/\d/', $k)) {
            $this->errores['clave'] = 'Usa mayúsculas, minúsculas y números.';
        }

        if ($this->clave2 === '' || !hash_equals($k, $this->clave2)) {
            $this->errores['clave2'] = 'Las contraseñas no coinciden.';
        }
    }

    // Usuario y correo no pueden estar repetidos
    private function validarDuplicados(RepositorioUsuarios $repo): void
    {
        if (!isset($this->errores['usuario']) && $repo->existeUsuario($this->datos['usuario'])) {
            $this->errores['usuario'] = 'Ese usuario ya está en uso.';
        }
        if (!isset($this->errores['correo']) && $repo->existeCorreo($this->datos['correo'])) {
            $this->errores['correo'] = 'Ese correo ya está registrado.';
        }
    }

    public function validar(RepositorioUsuarios $repo): bool
    {
        $this->errores = [];
        $this->validarNombre('nombre', 'nombre');
        $this->validarNombre('apellido', 'apellido');
        $this->validarSexo();
        $this->validarUsuario();
        $this->validarCorreo();
        $this->validarClave();
        $this->validarDuplicados($repo);
        return empty($this->errores);
    }

    public function agregarError(string $campo, string $mensaje): void { $this->errores[$campo] = $mensaje; }
    public function errores(): array { return $this->errores; }
    public function error(string $campo): string { return $this->errores[$campo] ?? ''; }
    public function datos(): array { return $this->datos; }
    public function valor(string $campo): string { return $this->datos[$campo] ?? ''; }
    public function clave(): string { return $this->clave; }
}
