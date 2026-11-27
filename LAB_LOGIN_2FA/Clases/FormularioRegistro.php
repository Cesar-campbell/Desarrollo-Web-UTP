<?php
// Clases/FormularioRegistro.php - Recibe lo que llega de $_POST, lo sanitiza y lo valida.
// Cada validador revisa un solo campo (una responsabilidad); validar() los junta.
require_once __DIR__ . '/SanitizarEntrada.php';
require_once __DIR__ . '/Validadores.php';

class FormularioRegistro
{
    private array $datos = [];
    private array $errores = [];
    private string $clave = '';
    private string $clave2 = '';
    /** @var Validador[] campo => validador */
    private array $validadores;

    public function __construct(array $post)
    {
        $this->validadores = [
            'nombre'   => new ValidadorNombre('nombre'),
            'apellido' => new ValidadorNombre('apellido'),
            'sexo'     => new ValidadorSexo(),
            'usuario'  => new ValidadorUsuario(),
            'correo'   => new ValidadorCorreo(),
        ];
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

    // Polimorfismo: cada campo tiene su Validador y todos se usan con la misma llamada validar()
    private function validarCampos(): void
    {
        foreach ($this->validadores as $campo => $validador) {
            $mensaje = $validador->validar($this->datos[$campo]);
            if ($mensaje !== '') {
                $this->errores[$campo] = $mensaje;
            }
        }
    }

    // La contraseña se valida aparte (no se sanitiza) y debe coincidir con su repetición
    private function validarClaves(): void
    {
        $mensaje = (new ValidadorClave())->validar($this->clave);
        if ($mensaje !== '') {
            $this->errores['clave'] = $mensaje;
        }
        if ($this->clave2 === '' || !hash_equals($this->clave, $this->clave2)) {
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
        $this->validarCampos();
        $this->validarClaves();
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
