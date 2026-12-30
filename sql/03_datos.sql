-- Datos de partida. Contraseña de todas las cuentas: Taller2026
INSERT INTO sedes (id, nombre) VALUES (1,'Centro'), (2,'Sur');

INSERT INTO cuentas (id, usuario, clave_hash, nombre, rol, sede_id) VALUES
 (1,'op_centro','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Operador Centro','operador',1),
 (2,'sup_centro','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Supervisor Centro','supervisor',1),
 (3,'sup_centro2','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Supervisor Centro 2','supervisor',1),
 (4,'aud_centro','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Auditoría Centro','auditoria',1),
 (5,'op_sur','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Operador Sur','operador',2),
 (6,'sup_sur','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Supervisor Sur','supervisor',2),
 (7,'aud_sur','$2y$10$LRN6ueTs3f2/duLPREBPyuDnbeVy3A3ZzjQuhwd.47ljIvvaM1jZ.','Auditoría Sur','auditoria',2);

INSERT INTO salas (id, nombre, sede_id) VALUES
 (1,'Sala A',1), (2,'Sala B',1), (3,'Depósito Sur',2);

INSERT INTO sensores (id, sala_id, codigo, activo) VALUES
 (1,1,'S1',1), (2,1,'S2',1), (3,1,'S3',1), (4,1,'S4',1), (5,1,'S5',0),
 (6,2,'B1',1), (7,2,'B2',1), (8,2,'B3',1),
 (9,3,'D1',1), (10,3,'D2',1), (11,3,'D3',1);

-- Informe ya confirmado en Sur, para comprobar que cada sede ve solo lo suyo.
INSERT INTO informes (id, sala_id, sede_id, autor_id, fecha, ronda, version, estado, creado_en) VALUES
 (1,3,2,5,'2026-12-29',1,2,'confirmado','2026-12-29 07:00');
INSERT INTO informe_lecturas (id, informe_id, version, sensor_id, humedad) VALUES
 (1,1,1,9,48), (2,1,1,10,52), (3,1,1,11,55);
INSERT INTO resultados (id, informe_id, sala_id, sede_id, mediana, alerta, sensores_activos, cuenta_id, fecha) VALUES
 (1,1,3,2,52.0,0,3,6,'2026-12-29 07:30');
INSERT INTO detalle_informe (informe_id, sensor_id, codigo, humedad, incluido, origen_id) VALUES
 (1,9,'D1',48,1,1), (1,10,'D2',52,1,2), (1,11,'D3',55,1,3);
INSERT INTO historial (informe_id, version, cuenta_id, accion, fecha) VALUES
 (1,1,5,'enviar','2026-12-29 07:00'), (1,2,6,'confirmar','2026-12-29 07:30');
