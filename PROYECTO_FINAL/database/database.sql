-- =====================================================================
--  Sistema Financiero "NEXUM" - Proyecto final de Desarrollo Web (UTP)
--  Ejecutar con un usuario administrador de MariaDB / MySQL:
--      sudo mariadb < database/database.sql
--  Se puede volver a ejecutar: BORRA y crea de nuevo la base balanza_db.
-- =====================================================================

DROP DATABASE IF EXISTS balanza_db;
CREATE DATABASE balanza_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE balanza_db;

-- ---------------------------------------------------------------------
--  Seguridad: usuarios, roles y permisos
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(50)  NOT NULL,
    apellido           VARCHAR(50)  NOT NULL,
    usuario            VARCHAR(20)  NOT NULL UNIQUE,
    correo             VARCHAR(100) NOT NULL UNIQUE,
    clave_hash         VARCHAR(255) NOT NULL,
    activo             TINYINT(1)   NOT NULL DEFAULT 1,
    debe_cambiar_clave TINYINT(1)   NOT NULL DEFAULT 0,
    secreto_2fa        VARCHAR(64)  NULL,
    dosfa_activo       TINYINT(1)   NOT NULL DEFAULT 0,
    creado_por         INT UNSIGNED NULL,
    creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     DATETIME     NULL,
    ultimo_acceso      DATETIME     NULL,
    CONSTRAINT fk_usuario_creador FOREIGN KEY (creado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave       VARCHAR(30)  NOT NULL UNIQUE,
    nombre      VARCHAR(50)  NOT NULL,
    descripcion VARCHAR(200) NOT NULL,
    es_sistema  TINYINT(1)   NOT NULL DEFAULT 0,
    activo      TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE permisos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave       VARCHAR(40)  NOT NULL UNIQUE,
    modulo      VARCHAR(40)  NOT NULL,
    descripcion VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE rol_permiso (
    rol_id     INT UNSIGNED NOT NULL,
    permiso_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (rol_id, permiso_id),
    CONSTRAINT fk_rp_rol     FOREIGN KEY (rol_id)     REFERENCES roles(id)    ON DELETE CASCADE,
    CONSTRAINT fk_rp_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE usuario_rol (
    usuario_id INT UNSIGNED NOT NULL,
    rol_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (usuario_id, rol_id),
    CONSTRAINT fk_ur_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_rol     FOREIGN KEY (rol_id)     REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE intentos_login (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario   VARCHAR(20) NOT NULL,
    ip        VARCHAR(45) NOT NULL,
    resultado ENUM('clave_ok','clave_fallo','codigo_ok','codigo_fallo','bloqueado') NOT NULL,
    creado_en DATETIME    NOT NULL,
    INDEX idx_intentos (usuario, creado_en)
) ENGINE=InnoDB;

-- Última conexión de cada persona (panel de Administración)
CREATE TABLE presencia (
    usuario_id  INT UNSIGNED PRIMARY KEY,
    ip          VARCHAR(45) NOT NULL,
    dispositivo VARCHAR(60) NOT NULL,
    vista_en    DATETIME    NOT NULL,
    abierta     TINYINT(1)  NOT NULL DEFAULT 1,
    CONSTRAINT fk_presencia FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Contabilidad: catálogo de cuentas y diario general
-- ---------------------------------------------------------------------
CREATE TABLE cuentas (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo             VARCHAR(15)  NOT NULL UNIQUE,
    nombre             VARCHAR(80)  NOT NULL,
    clase              TINYINT UNSIGNED NOT NULL,
    naturaleza         ENUM('deudora','acreedora') NOT NULL,
    padre_id           INT UNSIGNED NULL,
    acepta_movimientos TINYINT(1)   NOT NULL DEFAULT 1,
    activa             TINYINT(1)   NOT NULL DEFAULT 1,
    creado_por         INT UNSIGNED NOT NULL,
    creado_en          DATETIME     NOT NULL,
    actualizado_por    INT UNSIGNED NULL,
    actualizado_en     DATETIME     NULL,
    CONSTRAINT chk_clase CHECK (clase BETWEEN 1 AND 7),
    CONSTRAINT fk_cuenta_padre    FOREIGN KEY (padre_id)        REFERENCES cuentas(id),
    CONSTRAINT fk_cuenta_creador  FOREIGN KEY (creado_por)      REFERENCES usuarios(id),
    CONSTRAINT fk_cuenta_editor   FOREIGN KEY (actualizado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE transacciones (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha            DATE         NOT NULL,
    descripcion      VARCHAR(200) NOT NULL,
    referencia       VARCHAR(40)  NOT NULL DEFAULT '',
    estado           ENUM('registrada','anulada') NOT NULL DEFAULT 'registrada',
    usuario_id       INT UNSIGNED NOT NULL,
    creado_en        DATETIME     NOT NULL,
    actualizado_por  INT UNSIGNED NULL,
    actualizado_en   DATETIME     NULL,
    anulada_por      INT UNSIGNED NULL,
    anulada_en       DATETIME     NULL,
    motivo_anulacion VARCHAR(200) NULL,
    INDEX idx_tx_fecha (fecha),
    CONSTRAINT fk_tx_usuario FOREIGN KEY (usuario_id)      REFERENCES usuarios(id),
    CONSTRAINT fk_tx_editor  FOREIGN KEY (actualizado_por) REFERENCES usuarios(id),
    CONSTRAINT fk_tx_anula   FOREIGN KEY (anulada_por)     REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE transaccion_detalle (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaccion_id INT UNSIGNED  NOT NULL,
    cuenta_id      INT UNSIGNED  NOT NULL,
    glosa          VARCHAR(120)  NOT NULL DEFAULT '',
    debe           DECIMAL(15,2) NOT NULL DEFAULT 0,
    haber          DECIMAL(15,2) NOT NULL DEFAULT 0,
    CONSTRAINT chk_importes CHECK (debe >= 0 AND haber >= 0 AND (debe = 0) <> (haber = 0)),
    CONSTRAINT fk_det_tx     FOREIGN KEY (transaccion_id) REFERENCES transacciones(id),
    CONSTRAINT fk_det_cuenta FOREIGN KEY (cuenta_id)      REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Cierre, firma digital e informes
-- ---------------------------------------------------------------------
CREATE TABLE certificados (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT UNSIGNED NOT NULL,
    certificado   TEXT         NOT NULL,
    llave_privada TEXT         NOT NULL,
    huella        CHAR(64)     NOT NULL,
    valido_desde  DATETIME     NOT NULL,
    valido_hasta  DATETIME     NOT NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en     DATETIME     NOT NULL,
    CONSTRAINT fk_cert_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE cierres (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    periodo_inicio DATE         NOT NULL,
    periodo_fin    DATE         NOT NULL,
    estado         ENUM('solicitado','autorizado','rechazado') NOT NULL DEFAULT 'solicitado',
    resumen_json   LONGTEXT     NOT NULL,
    hash_resumen   CHAR(64)     NOT NULL,
    solicitado_por INT UNSIGNED NOT NULL,
    solicitado_en  DATETIME     NOT NULL,
    resuelto_por   INT UNSIGNED NULL,
    resuelto_en    DATETIME     NULL,
    observacion    VARCHAR(200) NULL,
    CONSTRAINT chk_periodo CHECK (periodo_inicio <= periodo_fin),
    CONSTRAINT fk_cierre_solicita FOREIGN KEY (solicitado_por) REFERENCES usuarios(id),
    CONSTRAINT fk_cierre_resuelve FOREIGN KEY (resuelto_por)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE informes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cierre_id           INT UNSIGNED NOT NULL,
    tipo                ENUM('diario','resultados','balance') NOT NULL,
    codigo_verificacion CHAR(24)     NOT NULL UNIQUE,
    datos_json          LONGTEXT     NOT NULL,
    hash_datos          CHAR(64)     NOT NULL,
    algoritmo           VARCHAR(30)  NOT NULL,
    firma               TEXT         NOT NULL,
    certificado_id      INT UNSIGNED NOT NULL,
    pdf                 MEDIUMBLOB   NOT NULL,
    hash_pdf            CHAR(64)     NOT NULL,
    sello               CHAR(64)     NOT NULL,
    firmado_en          DATETIME     NOT NULL,
    UNIQUE KEY uq_informe (cierre_id, tipo),
    INDEX idx_hash_pdf (hash_pdf),
    CONSTRAINT fk_inf_cierre FOREIGN KEY (cierre_id)      REFERENCES cierres(id),
    CONSTRAINT fk_inf_cert   FOREIGN KEY (certificado_id) REFERENCES certificados(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Trazabilidad (Audit Trail): tabla independiente y encadenada
--  Sin llaves foráneas a propósito: el historial no depende de otras filas.
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_name    VARCHAR(40)  NOT NULL,
    record_id     BIGINT UNSIGNED NOT NULL,
    action        ENUM('INSERT','UPDATE','DELETE','AUTHORIZE','REQUEST','LOGIN','LOGIN_FAIL','LOGOUT') NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    user_name     VARCHAR(20)  NOT NULL,
    created_at    DATETIME     NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    old_values    LONGTEXT     NULL,
    new_values    LONGTEXT     NULL,
    hash_anterior CHAR(64)     NOT NULL,
    sello         CHAR(64)     NOT NULL,
    INDEX idx_audit_registro (table_name, record_id),
    INDEX idx_audit_usuario (user_id),
    INDEX idx_audit_fecha (created_at)
) ENGINE=InnoDB;

-- Una sola fila: el sello del último registro (detecta si se recorta la bitácora)
CREATE TABLE audit_cadena (
    id           TINYINT UNSIGNED PRIMARY KEY,
    ultimo_sello CHAR(64) NOT NULL
) ENGINE=InnoDB;
INSERT INTO audit_cadena VALUES (1, REPEAT('0', 64));

-- ---------------------------------------------------------------------
--  Disparadores: reglas que se cumplen aunque alguien entre por fuera
-- ---------------------------------------------------------------------
DELIMITER //
CREATE TRIGGER audit_logs_sin_cambios BEFORE UPDATE ON audit_logs FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora de auditoria no se modifica'//
CREATE TRIGGER audit_logs_sin_borrado BEFORE DELETE ON audit_logs FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora de auditoria no se borra'//
CREATE TRIGGER transacciones_sin_borrado BEFORE DELETE ON transacciones FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las transacciones no se eliminan: se anulan'//
CREATE TRIGGER informes_sin_borrado BEFORE DELETE ON informes FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los informes firmados no se borran'//
DELIMITER ;

-- =====================================================================
--  Datos iniciales
-- =====================================================================

-- Usuarios de demostración (las claves están en el README; guardadas solo como hash Argon2id)
INSERT INTO usuarios (id, nombre, apellido, usuario, correo, clave_hash, creado_por, creado_en) VALUES
 (1,'Ana','Ríos',      'admin',    'admin@nexum.test',    '$argon2id$v=19$m=65536,t=4,p=1$deqwYRNJp4GaL9ZJBdNerw$9YSkZhKE0wGNIzrPM/yVbrDQ2GsJYCyFhGe/Aw5UTro', NULL, '2026-09-01 08:00:00'),
 (2,'Gabriel','Moreno','gerente',  'gerente@nexum.test',  '$argon2id$v=19$m=65536,t=4,p=1$JT8ZIWU1cOF1SuI18u15aw$7WCk3KXkoxpOqmbF5KiWMDo3tG6chqJFxN0rHtjy0nI', 1, '2026-09-01 08:05:00'),
 (3,'Carla','Núñez',   'contador', 'contador@nexum.test', '$argon2id$v=19$m=65536,t=4,p=1$1+BbJxNVmsHr8zT33moPJA$eO+TwcrrPCU0CCJF+3C8lc80oJsv6f40YTTlgMr1/8s', 1, '2026-09-01 08:10:00'),
 (4,'Omar','Pinzón',   'operador', 'operador@nexum.test', '$argon2id$v=19$m=65536,t=4,p=1$D4xQ2593KeyamKWcKaHsZg$8X4tynKgZlg2cXrBxz9s7umv2b6Bp8mPrbzMU7RNI44', 1, '2026-09-01 08:15:00'),
 (5,'Lucía','Vega',    'auditor',  'auditor@nexum.test',  '$argon2id$v=19$m=65536,t=4,p=1$x+Ry8ysHpfQUXVHoCGmouQ$65gb8TiT3U2m2Nag7tLEj8KJNzuSbt5QmVKvXrPbS8Q', 1, '2026-09-01 08:20:00');

INSERT INTO roles (id, clave, nombre, descripcion, es_sistema) VALUES
 (1,'administrador','Administrador',     'Control total de la configuración y los módulos (no firma informes).', 1),
 (2,'gerente',      'Gerente Financiero','Revisa, autoriza y firma digitalmente los informes financieros.', 1),
 (3,'contador',     'Contador',          'Lleva el catálogo de cuentas y el diario; solicita cierres.', 1),
 (4,'operador',     'Operador',          'Registra transacciones y marca el período como listo para cierre.', 1),
 (5,'auditor',      'Auditor',           'Consulta todo, incluida la bitácora, sin modificar nada.', 1);

INSERT INTO permisos (id, clave, modulo, descripcion) VALUES
 (1, 'usuarios.ver',          'Usuarios',            'Consultar usuarios'),
 (2, 'usuarios.crear',        'Usuarios',            'Dar de alta usuarios'),
 (3, 'usuarios.editar',       'Usuarios',            'Actualizar, activar y desactivar usuarios'),
 (4, 'roles.ver',             'Roles',               'Consultar roles y permisos'),
 (5, 'roles.gestionar',       'Roles',               'Crear y modificar roles'),
 (6, 'cuentas.ver',           'Catálogo de cuentas', 'Consultar el catálogo'),
 (7, 'cuentas.crear',         'Catálogo de cuentas', 'Crear cuentas'),
 (8, 'cuentas.editar',        'Catálogo de cuentas', 'Modificar y desactivar cuentas'),
 (9, 'cuentas.eliminar',      'Catálogo de cuentas', 'Eliminar cuentas sin movimientos'),
 (10,'transacciones.ver',     'Diario general',      'Consultar transacciones'),
 (11,'transacciones.crear',   'Diario general',      'Registrar transacciones'),
 (12,'transacciones.editar',  'Diario general',      'Corregir transacciones'),
 (13,'transacciones.anular',  'Diario general',      'Anular transacciones'),
 (14,'informes.ver',          'Informes',            'Consultar los informes financieros'),
 (15,'cierres.ver',           'Cierres y firmas',    'Consultar cierres e informes firmados'),
 (16,'cierres.solicitar',     'Cierres y firmas',    'Marcar un período como listo para cierre'),
 (17,'cierres.autorizar',     'Cierres y firmas',    'Autorizar y firmar (solo Gerente Financiero)'),
 (18,'auditoria.ver',         'Auditoría',           'Consultar la bitácora de auditoría');

-- Administrador: todo menos firmar
INSERT INTO rol_permiso (rol_id, permiso_id) SELECT 1, id FROM permisos WHERE clave <> 'cierres.autorizar';
-- Gerente Financiero
INSERT INTO rol_permiso (rol_id, permiso_id) SELECT 2, id FROM permisos
 WHERE clave IN ('cuentas.ver','transacciones.ver','informes.ver','cierres.ver','cierres.autorizar','auditoria.ver');
-- Contador
INSERT INTO rol_permiso (rol_id, permiso_id) SELECT 3, id FROM permisos
 WHERE clave IN ('cuentas.ver','cuentas.crear','cuentas.editar','cuentas.eliminar','transacciones.ver','transacciones.crear',
                 'transacciones.editar','transacciones.anular','informes.ver','cierres.ver','cierres.solicitar');
-- Operador
INSERT INTO rol_permiso (rol_id, permiso_id) SELECT 4, id FROM permisos
 WHERE clave IN ('cuentas.ver','transacciones.ver','transacciones.crear','informes.ver','cierres.ver','cierres.solicitar');
-- Auditor
INSERT INTO rol_permiso (rol_id, permiso_id) SELECT 5, id FROM permisos
 WHERE clave IN ('usuarios.ver','roles.ver','cuentas.ver','transacciones.ver','informes.ver','cierres.ver','auditoria.ver');

INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (1,1),(2,2),(3,3),(4,4),(5,5);

-- Catálogo de cuentas (clases 1 a 7). Las cuentas de grupo no reciben movimientos.
INSERT INTO cuentas (id, codigo, nombre, clase, naturaleza, padre_id, acepta_movimientos, creado_por, creado_en) VALUES
 (1, '1',      'Activo',                      1,'deudora',  NULL,0,1,'2026-09-02 09:00:00'),
 (2, '1.1',    'Activo corriente',            1,'deudora',  1,   0,1,'2026-09-02 09:00:00'),
 (3, '1.1.01', 'Caja',                        1,'deudora',  2,   1,3,'2026-09-02 09:05:00'),
 (4, '1.1.02', 'Banco',                       1,'deudora',  2,   1,3,'2026-09-02 09:05:00'),
 (5, '1.1.03', 'Cuentas por cobrar',          1,'deudora',  2,   1,3,'2026-09-02 09:06:00'),
 (6, '1.1.04', 'Inventario de mercancía',     1,'deudora',  2,   1,3,'2026-09-02 09:06:00'),
 (7, '1.2',    'Activo no corriente',         1,'deudora',  1,   0,1,'2026-09-02 09:00:00'),
 (8, '1.2.01', 'Mobiliario y equipo',         1,'deudora',  7,   1,3,'2026-09-02 09:07:00'),
 (9, '1.2.02', 'Equipo de cómputo',           1,'deudora',  7,   1,3,'2026-09-02 09:07:00'),
 (10,'1.2.03', 'Depreciación acumulada',      1,'acreedora',7,   1,3,'2026-09-02 09:08:00'),
 (11,'2',      'Pasivo',                      2,'acreedora',NULL,0,1,'2026-09-02 09:00:00'),
 (12,'2.1',    'Pasivo corriente',            2,'acreedora',11,  0,1,'2026-09-02 09:00:00'),
 (13,'2.1.01', 'Cuentas por pagar',           2,'acreedora',12,  1,3,'2026-09-02 09:10:00'),
 (14,'2.1.02', 'ITBMS por pagar',             2,'acreedora',12,  1,3,'2026-09-02 09:10:00'),
 (15,'2.2',    'Pasivo no corriente',         2,'acreedora',11,  0,1,'2026-09-02 09:00:00'),
 (16,'2.2.01', 'Préstamo bancario',           2,'acreedora',15,  1,3,'2026-09-02 09:11:00'),
 (17,'3',      'Patrimonio',                  3,'acreedora',NULL,0,1,'2026-09-02 09:00:00'),
 (18,'3.1',    'Capital',                     3,'acreedora',17,  0,1,'2026-09-02 09:00:00'),
 (19,'3.1.01', 'Capital social',              3,'acreedora',18,  1,3,'2026-09-02 09:12:00'),
 (20,'3.2',    'Resultados acumulados',       3,'acreedora',17,  0,1,'2026-09-02 09:00:00'),
 (21,'3.2.01', 'Utilidades retenidas',        3,'acreedora',20,  1,3,'2026-09-02 09:12:00'),
 (22,'4',      'Ingresos',                    4,'acreedora',NULL,0,1,'2026-09-02 09:00:00'),
 (23,'4.1',    'Ingresos de operación',       4,'acreedora',22,  0,1,'2026-09-02 09:00:00'),
 (24,'4.1.01', 'Ventas',                      4,'acreedora',23,  1,3,'2026-09-02 09:14:00'),
 (25,'4.1.02', 'Ingresos por servicios',      4,'acreedora',23,  1,3,'2026-09-02 09:14:00'),
 (26,'5',      'Costos',                      5,'deudora',  NULL,0,1,'2026-09-02 09:00:00'),
 (27,'5.1',    'Costo de operación',          5,'deudora',  26,  0,1,'2026-09-02 09:00:00'),
 (28,'5.1.01', 'Costo de ventas',             5,'deudora',  27,  1,3,'2026-09-02 09:15:00'),
 (29,'6',      'Gastos',                      6,'deudora',  NULL,0,1,'2026-09-02 09:00:00'),
 (30,'6.1',    'Gastos de administración',    6,'deudora',  29,  0,1,'2026-09-02 09:00:00'),
 (31,'6.1.01', 'Salarios',                    6,'deudora',  30,  1,3,'2026-09-02 09:16:00'),
 (32,'6.1.02', 'Alquiler',                    6,'deudora',  30,  1,3,'2026-09-02 09:16:00'),
 (33,'6.1.03', 'Servicios públicos',          6,'deudora',  30,  1,3,'2026-09-02 09:16:00'),
 (34,'6.1.04', 'Depreciación',                6,'deudora',  30,  1,3,'2026-09-02 09:17:00'),
 (35,'7',      'Otros ingresos y gastos',     7,'deudora',  NULL,0,1,'2026-09-02 09:00:00'),
 (36,'7.1',    'Resultado financiero',        7,'deudora',  35,  0,1,'2026-09-02 09:00:00'),
 (37,'7.1.01', 'Ingresos por intereses',      7,'acreedora',36,  1,3,'2026-09-02 09:18:00'),
 (38,'7.1.02', 'Gastos bancarios',            7,'deudora',  36,  1,3,'2026-09-02 09:18:00');

-- Diario de ejemplo: octubre y noviembre de 2026 (todos los asientos cuadran)
INSERT INTO transacciones (id, fecha, descripcion, referencia, usuario_id, creado_en) VALUES
 (1, '2026-10-01','Aporte inicial de capital de los socios',    'AP-001',   3,'2026-10-01 09:00:00'),
 (2, '2026-10-02','Préstamo bancario a cinco años',             'PR-7781',  3,'2026-10-02 10:20:00'),
 (3, '2026-10-03','Compra de mobiliario y computadoras',        'FC-1042',  4,'2026-10-03 11:05:00'),
 (4, '2026-10-05','Compra de mercancía al crédito',             'FC-0310',  4,'2026-10-05 15:40:00'),
 (5, '2026-10-12','Venta de mercancía al contado (con ITBMS)',  'FV-0001',  4,'2026-10-12 12:15:00'),
 (6, '2026-10-12','Costo de la venta FV-0001',                  'FV-0001',  4,'2026-10-12 12:20:00'),
 (7, '2026-10-20','Servicio de instalación al crédito',         'FV-0002',  4,'2026-10-20 16:00:00'),
 (8, '2026-10-28','Pago de alquiler del local',                 'CK-0101',  3,'2026-10-28 09:30:00'),
 (9, '2026-10-30','Pago de planilla de octubre',                'PL-10',    3,'2026-10-30 17:10:00'),
 (10,'2026-10-31','Depreciación mensual de activos',            'AJ-10',    3,'2026-10-31 18:00:00'),
 (11,'2026-11-04','Cobro al cliente de la factura FV-0002',     'RC-0007',  4,'2026-11-04 10:00:00'),
 (12,'2026-11-09','Venta de mercancía al contado (con ITBMS)',  'FV-0003',  4,'2026-11-09 14:45:00'),
 (13,'2026-11-09','Costo de la venta FV-0003',                  'FV-0003',  4,'2026-11-09 14:50:00'),
 (14,'2026-11-15','Pago de luz, agua e internet',               'SP-1115',  4,'2026-11-15 08:55:00'),
 (15,'2026-11-18','Abono a proveedores',                        'CK-0102',  3,'2026-11-18 11:30:00'),
 (16,'2026-11-27','Intereses ganados y comisiones del banco',   'EC-11',    3,'2026-11-27 16:25:00'),
 (17,'2026-11-28','Pago de alquiler del local',                 'CK-0103',  3,'2026-11-28 09:15:00'),
 (18,'2026-11-30','Pago de planilla de noviembre',              'PL-11',    3,'2026-11-30 17:00:00'),
 (19,'2026-11-30','Depreciación mensual de activos',            'AJ-11',    3,'2026-11-30 18:00:00');

INSERT INTO transaccion_detalle (transaccion_id, cuenta_id, debe, haber) VALUES
 (1,4,50000,0),(1,19,0,50000),
 (2,4,20000,0),(2,16,0,20000),
 (3,8,4500,0),(3,9,6300,0),(3,4,0,10800),
 (4,6,18000,0),(4,13,0,18000),
 (5,3,10700,0),(5,24,0,10000),(5,14,0,700),
 (6,28,6000,0),(6,6,0,6000),
 (7,5,3200,0),(7,25,0,3200),
 (8,32,1500,0),(8,4,0,1500),
 (9,31,4800,0),(9,4,0,4800),
 (10,34,180,0),(10,10,0,180),
 (11,4,3200,0),(11,5,0,3200),
 (12,3,19795,0),(12,24,0,18500),(12,14,0,1295),
 (13,28,7400,0),(13,6,0,7400),
 (14,33,465.35,0),(14,4,0,465.35),
 (15,13,7000,0),(15,4,0,7000),
 (16,4,95.20,0),(16,38,32.50,0),(16,37,0,95.20),(16,4,0,32.50),
 (17,32,1500,0),(17,4,0,1500),
 (18,31,4800,0),(18,4,0,4800),
 (19,34,180,0),(19,10,0,180);

-- =====================================================================
--  Cuentas de MariaDB con privilegios mínimos (la aplicación nunca usa root)
-- =====================================================================
DROP USER IF EXISTS 'balanza_app'@'localhost';
DROP USER IF EXISTS 'balanza_lectura'@'localhost';
CREATE USER 'balanza_app'@'localhost'     IDENTIFIED BY 'Bal4nza#App2026';
CREATE USER 'balanza_lectura'@'localhost' IDENTIFIED BY 'Bal4nza#Lee2026';

-- balanza_app: opera el sistema. No puede crear ni alterar tablas.
GRANT SELECT, INSERT, UPDATE, DELETE ON balanza_db.usuarios            TO 'balanza_app'@'localhost'; -- DELETE solo sin actividad (lo protegen las llaves foráneas)
GRANT SELECT, INSERT, UPDATE         ON balanza_db.roles               TO 'balanza_app'@'localhost';
GRANT SELECT                         ON balanza_db.permisos            TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT, DELETE         ON balanza_db.rol_permiso         TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT, DELETE         ON balanza_db.usuario_rol         TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT                 ON balanza_db.intentos_login      TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON balanza_db.presencia           TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON balanza_db.cuentas             TO 'balanza_app'@'localhost'; -- DELETE solo cuentas sin movimientos
GRANT SELECT, INSERT, UPDATE         ON balanza_db.transacciones       TO 'balanza_app'@'localhost'; -- sin DELETE: se anulan
GRANT SELECT, INSERT, DELETE         ON balanza_db.transaccion_detalle TO 'balanza_app'@'localhost'; -- al corregir se reescriben las líneas
GRANT SELECT, INSERT                 ON balanza_db.certificados        TO 'balanza_app'@'localhost';
GRANT UPDATE (activo)                ON balanza_db.certificados        TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON balanza_db.cierres             TO 'balanza_app'@'localhost';
GRANT SELECT, INSERT                 ON balanza_db.informes            TO 'balanza_app'@'localhost'; -- inmutables
GRANT SELECT, INSERT                 ON balanza_db.audit_logs          TO 'balanza_app'@'localhost'; -- inmutable
GRANT SELECT, UPDATE                 ON balanza_db.audit_cadena        TO 'balanza_app'@'localhost';

-- balanza_lectura: solo para comprobar duplicados desde el formulario (no ve claves ni secretos)
GRANT SELECT (id, usuario, correo) ON balanza_db.usuarios TO 'balanza_lectura'@'localhost';
GRANT SELECT (id, codigo)          ON balanza_db.cuentas  TO 'balanza_lectura'@'localhost';

FLUSH PRIVILEGES;
