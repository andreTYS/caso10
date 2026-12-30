-- P03: S1 y S2 inactivos
INSERT INTO informes (id, sala_id, sede_id, autor_id, fecha, ronda, version, estado, creado_en) VALUES
 (10,1,1,1,'2026-12-29',1,1,'en_revision','2026-12-29 08:00');
INSERT INTO informe_lecturas (id, informe_id, version, sensor_id, humedad) VALUES
 (10,10,1,1,80), (11,10,1,2,42), (12,10,1,3,61), (13,10,1,4,60), (14,10,1,5,10);
INSERT INTO historial (informe_id, version, cuenta_id, accion, fecha) VALUES (10,1,1,'enviar','2026-12-29 08:00');
UPDATE sensores SET activo = 0 WHERE id IN (1,2);
