-- Restaura la estructura desde cero (borra los datos).
DROP TABLE IF EXISTS historial, confirmaciones, detalle_informe, resultados,
  informe_lecturas, informes, sensores, salas, cuentas, sedes;

CREATE TABLE sedes (
  id INT PRIMARY KEY,
  nombre VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cuentas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  rol ENUM('operador','supervisor','auditoria') NOT NULL,
  sede_id INT NOT NULL,
  FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE salas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  sede_id INT NOT NULL,
  UNIQUE KEY uq_sala_nombre (sede_id, nombre),
  UNIQUE KEY uq_sala_sede (id, sede_id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE sensores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sala_id INT NOT NULL,
  codigo VARCHAR(20) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  -- No puede haber dos sensores con el mismo código en una sala.
  UNIQUE KEY uq_sensor_codigo (sala_id, codigo),
  CHECK (activo IN (0,1)),
  FOREIGN KEY (sala_id) REFERENCES salas(id)
) ENGINE=InnoDB;

-- Expediente: una ronda de lecturas de una sala.
CREATE TABLE informes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sala_id INT NOT NULL,
  sede_id INT NOT NULL,
  autor_id INT NOT NULL,
  fecha DATE NOT NULL,
  ronda INT NOT NULL,
  version INT NOT NULL DEFAULT 1,
  estado ENUM('en_revision','devuelto','confirmado') NOT NULL DEFAULT 'en_revision',
  creado_en DATETIME NOT NULL,
  UNIQUE KEY uq_informe_ronda (sala_id, fecha, ronda),
  CHECK (ronda BETWEEN 1 AND 99),
  -- La sede del expediente siempre es la sede real de la sala.
  FOREIGN KEY (sala_id, sede_id) REFERENCES salas(id, sede_id),
  FOREIGN KEY (autor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- Datos de origen: lo que envió el operador en cada versión. No se sobrescribe.
CREATE TABLE informe_lecturas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  informe_id INT NOT NULL,
  version INT NOT NULL,
  sensor_id INT NOT NULL,
  humedad INT NOT NULL,
  UNIQUE KEY uq_lectura (informe_id, version, sensor_id),
  CONSTRAINT ck_humedad CHECK (humedad BETWEEN 0 AND 100),
  FOREIGN KEY (informe_id) REFERENCES informes(id),
  FOREIGN KEY (sensor_id) REFERENCES sensores(id)
) ENGINE=InnoDB;

CREATE TABLE resultados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  informe_id INT NOT NULL,
  sala_id INT NOT NULL,
  sede_id INT NOT NULL,
  -- DECIMAL conserva el medio punto de la mediana.
  mediana DECIMAL(4,1) NOT NULL,
  alerta TINYINT(1) NOT NULL,
  sensores_activos INT NOT NULL,
  observacion VARCHAR(255) NOT NULL DEFAULT '',
  cuenta_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  -- Un expediente solo se confirma una vez, aunque lleguen dos conexiones.
  UNIQUE KEY uq_resultado_informe (informe_id),
  CHECK (sensores_activos >= 3),
  CHECK (alerta = (mediana < 40 OR mediana > 60)),
  FOREIGN KEY (informe_id) REFERENCES informes(id),
  FOREIGN KEY (sala_id, sede_id) REFERENCES salas(id, sede_id),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

-- Copia de los valores usados al confirmar.
CREATE TABLE detalle_informe (
  id INT AUTO_INCREMENT PRIMARY KEY,
  informe_id INT NOT NULL,
  sensor_id INT NOT NULL,
  codigo VARCHAR(20) NOT NULL,
  humedad INT NOT NULL,
  incluido TINYINT(1) NOT NULL,
  origen_id INT NOT NULL,
  UNIQUE KEY uq_detalle (informe_id, sensor_id),
  FOREIGN KEY (informe_id) REFERENCES informes(id),
  FOREIGN KEY (sensor_id) REFERENCES sensores(id),
  FOREIGN KEY (origen_id) REFERENCES informe_lecturas(id)
) ENGINE=InnoDB;

CREATE TABLE confirmaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  clave CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  huella CHAR(64) CHARACTER SET ascii NOT NULL,
  cuenta_id INT NOT NULL,
  accion ENUM('enviar','confirmar','devolver') NOT NULL,
  informe_id INT NOT NULL,
  version INT NOT NULL,
  resultado_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  -- Evita procesar dos veces el mismo envío.
  UNIQUE KEY uq_confirmacion_clave (clave),
  -- Evita repetir una acción sobre la misma versión, aunque las claves sean distintas.
  UNIQUE KEY uq_confirmacion_version (informe_id, accion, version),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
  FOREIGN KEY (informe_id) REFERENCES informes(id)
) ENGINE=InnoDB;

CREATE TABLE historial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  informe_id INT NOT NULL,
  version INT NOT NULL,
  cuenta_id INT NOT NULL,
  accion VARCHAR(30) NOT NULL,
  motivo VARCHAR(255) NOT NULL DEFAULT '',
  fecha DATETIME NOT NULL,
  KEY ix_historial (informe_id, id),
  FOREIGN KEY (informe_id) REFERENCES informes(id),
  FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;
