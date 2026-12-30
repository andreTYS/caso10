-- RF05: alertas por sala. Lo usan la pantalla y el CSV.
DROP PROCEDURE IF EXISTS sp_resumen;
DELIMITER //
CREATE PROCEDURE sp_resumen(IN p_sede INT, IN p_desde DATE, IN p_hasta DATE)
  SQL SECURITY INVOKER
  READS SQL DATA
BEGIN
  SELECT s.nombre AS sala,
         COUNT(*) AS informes,
         SUM(r.alerta) AS alertas,
         SUM(1 - r.alerta) AS en_rango,
         MIN(r.mediana) AS mediana_menor,
         MAX(r.mediana) AS mediana_mayor
    FROM resultados r
    JOIN salas s ON s.id = r.sala_id
   WHERE r.sede_id = p_sede
     AND r.fecha >= p_desde
     AND r.fecha < p_hasta + INTERVAL 1 DAY
   GROUP BY s.id, s.nombre
   ORDER BY s.nombre;
END//
DELIMITER ;
