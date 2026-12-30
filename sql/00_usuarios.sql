-- Ejecutar como administrador de MySQL. Las contraseñas son de ejemplo para el taller.
CREATE DATABASE IF NOT EXISTS sensores CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;

CREATE USER IF NOT EXISTS 'app_sens'@'localhost' IDENTIFIED BY 'app_sens_demo';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON sensores.* TO 'app_sens'@'localhost';

-- Cuenta de solo lectura para la consulta de verificación con MySQLi.
CREATE USER IF NOT EXISTS 'lector_sens'@'localhost' IDENTIFIED BY 'lector_demo';
GRANT SELECT ON sensores.* TO 'lector_sens'@'localhost';

-- Base aparte para las pruebas automáticas.
CREATE DATABASE IF NOT EXISTS sensores_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON sensores_pruebas.* TO 'app_sens'@'localhost';
GRANT SELECT ON sensores_pruebas.* TO 'lector_sens'@'localhost';
