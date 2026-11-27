-- Base de datos del Parcial Práctico 2FA
-- Ejecutar con un usuario administrador:  sudo mariadb < database.sql   (o desde phpMyAdmin)

CREATE DATABASE IF NOT EXISTS login2fa_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE login2fa_db;

-- Tabla 1: usuarios. La contraseña se guarda solo como hash (HashMagic)
-- y el secreto del segundo factor en secret_2fa (se genera al registrarse).
CREATE TABLE IF NOT EXISTS usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Nombre          VARCHAR(50)  NOT NULL,
    Apellido        VARCHAR(50)  NOT NULL,
    Sexo            ENUM('M','F','Otro') NOT NULL,
    Usuario         VARCHAR(20)  NOT NULL UNIQUE,
    Correo          VARCHAR(100) NOT NULL UNIQUE,
    HashMagic       VARCHAR(255) NOT NULL,
    secret_2fa      VARCHAR(255) NULL,
    Confirmado2fa   TINYINT(1)   NOT NULL DEFAULT 0,
    FechaDelSistema DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Tabla 2: cada intento de acceso (sirve de bitácora y para bloquear fuerza bruta)
CREATE TABLE IF NOT EXISTS intentos_login (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Usuario         VARCHAR(20)  NOT NULL,
    ipRemoto        VARCHAR(45)  NOT NULL,
    Resultado       ENUM('clave_ok','clave_fallo','codigo_ok','codigo_fallo','bloqueado') NOT NULL,
    FechaDelSistema DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario_fecha (Usuario, FechaDelSistema)
);

-- Usuarios de la aplicación con privilegios mínimos (NO se usa root ni un superusuario).
-- Cambia las contraseñas aquí y en config.php si lo deseas.
CREATE USER IF NOT EXISTS 'login_app'@'localhost'     IDENTIFIED BY 'App2fa#Utp2026';
CREATE USER IF NOT EXISTS 'login_lectura'@'localhost' IDENTIFIED BY 'Lee2fa#Utp2026';

-- login_app: registra usuarios, consulta para el login y solo puede modificar Confirmado2fa.
--            Registra intentos. No puede borrar ni alterar tablas.
GRANT SELECT, INSERT          ON login2fa_db.usuarios        TO 'login_app'@'localhost';
GRANT UPDATE (Confirmado2fa)  ON login2fa_db.usuarios        TO 'login_app'@'localhost';
GRANT SELECT, INSERT          ON login2fa_db.intentos_login  TO 'login_app'@'localhost';

-- login_lectura: solo puede leer Usuario y Correo (valida duplicados; no ve hashes ni secretos)
GRANT SELECT (Usuario, Correo) ON login2fa_db.usuarios TO 'login_lectura'@'localhost';

FLUSH PRIVILEGES;

-- Comando para ver los privilegios concedidos:
SHOW GRANTS FOR 'login_app'@'localhost';
SHOW GRANTS FOR 'login_lectura'@'localhost';
