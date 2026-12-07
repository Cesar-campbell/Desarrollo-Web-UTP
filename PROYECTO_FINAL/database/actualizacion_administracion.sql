-- Actualiza una base ya instalada sin borrar datos: añade el registro de conexiones.
--   sudo mariadb < database/actualizacion_administracion.sql
USE balanza_db;

CREATE TABLE IF NOT EXISTS presencia (
    usuario_id  INT UNSIGNED PRIMARY KEY,
    ip          VARCHAR(45) NOT NULL,
    dispositivo VARCHAR(60) NOT NULL,
    vista_en    DATETIME    NOT NULL,
    abierta     TINYINT(1)  NOT NULL DEFAULT 1,
    CONSTRAINT fk_presencia FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

GRANT SELECT, INSERT, UPDATE ON balanza_db.presencia TO 'balanza_app'@'localhost';
FLUSH PRIVILEGES;
