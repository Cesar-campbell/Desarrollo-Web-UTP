<?php
// Tabla de rutas: ruta => [Controlador, método, verbo, acceso]
// acceso: 'publico', 'sesion' (cualquier usuario) o la clave del permiso necesario.
// DRY: cada ruta declara su permiso aquí; el Enrutador lo revisa por todas.
return [
    'inicio'    => ['PublicoControlador', 'inicio',    'GET',   'publico'],
    'verificar' => ['PublicoControlador', 'verificar', 'AMBOS', 'publico'],

    'acceso'        => ['AccesoControlador', 'ingresar', 'AMBOS', 'publico'],
    'acceso.codigo' => ['AccesoControlador', 'codigo',   'AMBOS', 'publico'],
    'salir'         => ['AccesoControlador', 'salir',    'POST',  'sesion'],

    'registro'        => ['RegistroControlador', 'datos',  'AMBOS', 'publico'],
    'registro.codigo' => ['RegistroControlador', 'codigo', 'AMBOS', 'publico'],

    'panel' => ['PanelControlador', 'index', 'GET', 'sesion'],

    'administracion'          => ['AdministracionControlador', 'index',    'GET',  'usuarios.editar'],
    'administracion.roles'    => ['AdministracionControlador', 'roles',    'POST', 'usuarios.editar'],
    'administracion.rechazar' => ['AdministracionControlador', 'rechazar', 'POST', 'usuarios.editar'],

    'usuarios'            => ['UsuarioControlador', 'index',       'GET',   'usuarios.ver'],
    'usuarios.ver'        => ['UsuarioControlador', 'ver',         'GET',   'usuarios.ver'],
    'usuarios.nuevo'      => ['UsuarioControlador', 'nuevo',       'AMBOS', 'usuarios.crear'],
    'usuarios.editar'     => ['UsuarioControlador', 'editar',      'AMBOS', 'usuarios.editar'],
    'usuarios.estado'     => ['UsuarioControlador', 'estado',      'POST',  'usuarios.editar'],
    'usuarios.clave'      => ['UsuarioControlador', 'restablecer', 'POST',  'usuarios.editar'],
    'usuarios.segundopaso'=> ['UsuarioControlador', 'quitar2fa',   'POST',  'usuarios.editar'],
    'usuarios.eliminar'   => ['UsuarioControlador', 'eliminar',    'POST',  'usuarios.editar'],
    'usuarios.disponible' => ['UsuarioControlador', 'disponible',  'GET',   'usuarios.ver'],

    'roles'      => ['RolControlador', 'index',      'GET',   'roles.ver'],
    'roles.form' => ['RolControlador', 'formulario', 'AMBOS', 'roles.gestionar'],

    'cuentas'            => ['CuentaControlador', 'index',      'GET',  'cuentas.ver'],
    'cuentas.lista'      => ['CuentaControlador', 'lista',      'GET',  'cuentas.ver'],
    'cuentas.disponible' => ['CuentaControlador', 'disponible', 'GET',  'cuentas.ver'],
    'cuentas.crear'      => ['CuentaControlador', 'crear',      'POST', 'cuentas.crear'],
    'cuentas.editar'     => ['CuentaControlador', 'editar',     'POST', 'cuentas.editar'],
    'cuentas.eliminar'   => ['CuentaControlador', 'eliminar',   'POST', 'cuentas.eliminar'],

    'diario'        => ['TransaccionControlador', 'index',  'GET',   'transacciones.ver'],
    'diario.ver'    => ['TransaccionControlador', 'ver',    'GET',   'transacciones.ver'],
    'diario.nuevo'  => ['TransaccionControlador', 'nuevo',  'AMBOS', 'transacciones.crear'],
    'diario.editar' => ['TransaccionControlador', 'editar', 'AMBOS', 'transacciones.editar'],
    'diario.anular' => ['TransaccionControlador', 'anular', 'POST',  'transacciones.anular'],

    'informes' => ['InformeControlador', 'index', 'GET', 'informes.ver'],

    'cierres'             => ['CierreControlador', 'index',       'GET',  'cierres.ver'],
    'cierres.ver'         => ['CierreControlador', 'ver',         'GET',  'cierres.ver'],
    'cierres.solicitar'   => ['CierreControlador', 'solicitar',   'POST', 'cierres.solicitar'],
    'cierres.autorizar'   => ['CierreControlador', 'autorizar',   'POST', 'cierres.autorizar'],
    'cierres.rechazar'    => ['CierreControlador', 'rechazar',    'POST', 'cierres.autorizar'],
    'cierres.pdf'         => ['CierreControlador', 'pdf',         'GET',  'cierres.ver'],
    'cierres.certificado' => ['CierreControlador', 'certificado', 'GET',  'cierres.ver'],

    'auditoria'           => ['AuditoriaControlador', 'index',     'GET',  'auditoria.ver'],
    'auditoria.comprobar' => ['AuditoriaControlador', 'comprobar', 'POST', 'auditoria.ver'],

    'perfil'             => ['PerfilControlador', 'index',       'GET',   'sesion'],
    'perfil.clave'       => ['PerfilControlador', 'clave',       'POST',  'sesion'],
    'perfil.segundopaso' => ['PerfilControlador', 'segundoPaso', 'AMBOS', 'sesion'],
    'perfil.firma'       => ['PerfilControlador', 'firma',       'POST',  'cierres.autorizar'],
];
