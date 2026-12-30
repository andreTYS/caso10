# Evidencias de pruebas

**Estudiante:** Yucra Andre

Generado por `pruebas/ejecutar.php` el 2026-12-30 01:09 UTC · commit del código probado: `72477fa` · MySQL 8.0.46-0ubuntu0.24.04.6 · PHP 8.3.6.

Reloj fijado en `2026-12-29 09:00`. Contraseña de las cuentas de prueba: `Taller2026`.

## P01 · Valores centrales 60 y 61

- **Cuenta:** sup_centro
- **Datos:** S1..S4 = 80, 42, 61, 60; S5 inactivo (10)
- **Pasos:** Iniciar sesión, abrir /informe?id=10 y pulsar "Emitir informe".
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Mediana desde las lecturas (MySQL) | 60.5 | 60.5 | ✅ |
| Mediana guardada y alerta | 60.5 alerta=1 activos=4 | 60.5 alerta=1 activos=4 | ✅ |
| Detalle conservado | S1:80; S2:42; S3:61; S4:60; S5:10 (inactivo) | S1:80; S2:42; S3:61; S4:60; S5:10 (inactivo) | ✅ |
| Expediente | informe=confirmado v2 | informe=confirmado v2 | ✅ |
| Totales en CSV | TOTAL,1,1,0,, | TOTAL,1,1,0,, | ✅ |
| Mismos totales en pantalla | 1 | 1 | ✅ |

```sql
SELECT CAST(AVG(humedad) AS DECIMAL(4,1)) FROM (SELECT l.humedad, ROW_NUMBER() OVER (ORDER BY l.humedad) AS n, COUNT(*) OVER () AS t FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id WHERE l.informe_id = 10 AND l.version = 1 AND s.activo = 1) x WHERE n IN (FLOOR((t + 1) / 2), FLOOR(t / 2) + 1);
SELECT CONCAT(mediana, ' alerta=', alerta, ' activos=', sensores_activos) FROM resultados WHERE informe_id=10;
SELECT CONCAT(codigo, ':', humedad, IF(incluido, '', ' (inactivo)')) FROM detalle_informe WHERE informe_id=10 ORDER BY codigo;
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
```

## P02 · S1 inactivo

- **Cuenta:** sup_centro
- **Datos:** S1 desactivado: 42, 60, 61
- **Pasos:** Emitir el informe 10.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Mediana 60 sin alerta | 60.0 alerta=0 activos=3 | 60.0 alerta=0 activos=3 | ✅ |
| Expediente | informe=confirmado v2 | informe=confirmado v2 | ✅ |

```sql
SELECT CONCAT(mediana, ' alerta=', alerta, ' activos=', sensores_activos) FROM resultados WHERE informe_id=10;
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
```

## P03 · Falta de lecturas activas

- **Cuenta:** sup_centro
- **Datos:** S1 y S2 desactivados: quedan 2 activos
- **Pasos:** Emitir el informe 10.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 409 | 409 | ✅ |
| Expediente sin cambios | informe=en_revision v1 | informe=en_revision v1 | ✅ |
| Sin resultado, detalle ni clave | resultados=1 detalle=3 claves=0 | resultados=1 detalle=3 claves=0 | ✅ |

```sql
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P04 · S3 cambia a 60

- **Cuenta:** sup_centro
- **Datos:** Activos: 80, 42, 60, 60
- **Pasos:** Emitir el informe 10.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Mediana 60 sin alerta | 60.0 alerta=0 activos=4 | 60.0 alerta=0 activos=4 | ✅ |
| Expediente | informe=confirmado v2 | informe=confirmado v2 | ✅ |

```sql
SELECT CONCAT(mediana, ' alerta=', alerta, ' activos=', sensores_activos) FROM resultados WHERE informe_id=10;
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
```

## P05 · Acceso desde la otra sede

- **Cuenta:** sup_sur y aud_sur
- **Datos:** Expediente 10 de Centro
- **Pasos:** Abrir el detalle, hacer POST directo con su propio token CSRF y pedir el CSV.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| GET /informe?id=10 | 403 | 403 | ✅ |
| POST directo de confirmar | 403 | 403 | ✅ |
| POST directo de devolver | 403 | 403 | ✅ |
| Comprobante de Centro | 403 | 403 | ✅ |
| CSV pidiendo sede=1 | 403 | 403 | ✅ |
| CSV de Sur sin datos de Centro | 0 | 0 | ✅ |
| CSV de Sur con sus propios datos | 1 | 1 | ✅ |
| Pantalla de Sur sin datos de Centro | 0 | 0 | ✅ |
| Sin cambios | resultados=2 detalle=8 claves=1 | resultados=2 detalle=8 claves=1 | ✅ |

```sql
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P06 · Falla parcial y rollback

- **Cuenta:** sup_centro
- **Datos:** Disparador que falla al insertar el detalle (después de guardar el resultado)
- **Pasos:** Crear el disparador, emitir, revisar la base, borrar el disparador y reenviar la misma clave.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP con fallo | 500 | 500 | ✅ |
| Sin resultado, detalle ni clave | resultados=1 detalle=3 claves=0 | resultados=1 detalle=3 claves=0 | ✅ |
| Expediente sin cambios | informe=en_revision v1 | informe=en_revision v1 | ✅ |
| Reenvío sin fallo: HTTP | 303 | 303 | ✅ |
| Ahora sí se guarda | resultados=2 detalle=8 claves=1 | resultados=2 detalle=8 claves=1 | ✅ |

```sql
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
```

## P07 · Reintento con la misma clave

- **Cuenta:** sup_centro
- **Datos:** Continuación de P01
- **Pasos:** Repetir el mismo POST; luego repetirlo cambiando la observación con la misma clave.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Reintento: HTTP | 303 | 303 | ✅ |
| Reintento: mismo comprobante | /resultado?clave=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | /resultado?clave=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa | ✅ |
| Clave con otros datos: HTTP | 409 | 409 | ✅ |
| Sin otro movimiento | resultados=2 detalle=8 claves=1 | resultados=2 detalle=8 claves=1 | ✅ |

```sql
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## P08 · Concurrencia sobre la versión 1

- **Cuenta:** sup_centro y sup_centro2
- **Datos:** Claves distintas, peticiones simultáneas
- **Pasos:** Una conexión aparte bloquea la fila de la sala, se lanzan ambos POST, se comprueba que esperan y se libera.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Peticiones esperando el bloqueo | 2 | 2 | ✅ |
| Códigos de ambas sesiones | 303 409 | 303 409 | ✅ |
| Solo avanza a versión 2 | informe=confirmado v2 | informe=confirmado v2 | ✅ |
| Un solo resultado nuevo | resultados=2 detalle=8 claves=1 | resultados=2 detalle=8 claves=1 | ✅ |
| CSV igual que en P01 | (contenido idéntico, 98 bytes) | (contenido idéntico, 98 bytes) | ✅ |
| Resumen igual que en P01 | (contenido idéntico, 316 bytes) | (contenido idéntico, 316 bytes) | ✅ |

```sql
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## VAR · Variación individual: mediana 39,5

- **Cuenta:** sup_centro
- **Datos:** Activos 39, 40, 35, 70. Predicción: (39+40)/2 = 39,5, con alerta. Redondeando primero sería 40, sin alerta
- **Pasos:** Emitir el informe 10.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 303 | 303 | ✅ |
| Mediana desde las lecturas (MySQL) | 39.5 | 39.5 | ✅ |
| Guardada con medio punto y alerta | 39.5 alerta=1 activos=4 | 39.5 alerta=1 activos=4 | ✅ |
| Si se redondeara antes: 40, sin alerta | 40 0 | 40 0 | ✅ |

```sql
SELECT CAST(AVG(humedad) AS DECIMAL(4,1)) FROM (SELECT l.humedad, ROW_NUMBER() OVER (ORDER BY l.humedad) AS n, COUNT(*) OVER () AS t FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id WHERE l.informe_id = 10 AND l.version = 1 AND s.activo = 1) x WHERE n IN (FLOOR((t + 1) / 2), FLOOR(t / 2) + 1);
SELECT CONCAT(mediana, ' alerta=', alerta, ' activos=', sensores_activos) FROM resultados WHERE informe_id=10;
SELECT ROUND(mediana), ROUND(mediana) NOT BETWEEN 40 AND 60 FROM resultados WHERE informe_id=10;
```

## X01 · El supervisor no confirma una solicitud propia

- **Cuenta:** sup_centro
- **Datos:** Expediente 10 cuyo autor es sup_centro (antes era operador)
- **Pasos:** Intentar emitir el informe.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| HTTP | 403 | 403 | ✅ |
| Sin cambios | resultados=1 detalle=3 claves=0 | resultados=1 detalle=3 claves=0 | ✅ |

```sql
SELECT CONCAT('resultados=', (SELECT COUNT(*) FROM resultados), ' detalle=', (SELECT COUNT(*) FROM detalle_informe), ' claves=', (SELECT COUNT(*) FROM confirmaciones));
```

## X02 · Devolver, reenviar y pestaña antigua

- **Cuenta:** sup_centro y op_centro
- **Datos:** Expediente 10 versión 1
- **Pasos:** Devolver sin motivo, devolver con motivo, reenviar dos veces con la misma clave y confirmar desde la pestaña antigua.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Devolver sin motivo | 422 | 422 | ✅ |
| Devolver con motivo | 303 | 303 | ✅ |
| Reenvío | 303 | 303 | ✅ |
| Reintento del reenvío | 303 | 303 | ✅ |
| Misma clave con otra lectura | 409 | 409 | ✅ |
| Envío nuevo sobre versión antigua | 409 | 409 | ✅ |
| Confirmar desde pestaña antigua | 409 | 409 | ✅ |
| Se conservan las lecturas originales | 1 80; 2 58 | 1 80; 2 58 | ✅ |
| Expediente | informe=en_revision v2 | informe=en_revision v2 | ✅ |

```sql
SELECT version, humedad FROM informe_lecturas WHERE informe_id=10 AND sensor_id=1 ORDER BY version;
SELECT CONCAT('informe=', estado, ' v', version) FROM informes WHERE id=10;
```

## X03 · Validación de datos y seguridad básica

- **Cuenta:** op_centro
- **Datos:** Límites de humedad, códigos, sensores activos, CSRF y método
- **Pasos:** Enviar solicitudes nuevas variando las lecturas.
- **Commit:** `72477fa`

| Comprobación | Esperado | Real | OK |
|---|---|---|---|
| Humedad 101 | 422 | 422 | ✅ |
| Humedad -1 | 422 | 422 | ✅ |
| Humedad decimal 50.5 | 422 | 422 | ✅ |
| Código repetido | 409 | 409 | ✅ |
| Sensor desconocido | 422 | 422 | ✅ |
| Falta un sensor | 422 | 422 | ✅ |
| Extremos 0 y 100 | 303 | 303 | ✅ |
| Misma sala, fecha y ronda | 409 | 409 | ✅ |
| Sala de otra sede | 403 | 403 | ✅ |
| Menos de tres activos al enviar | 409 | 409 | ✅ |
| POST sin token CSRF | 403 | 403 | ✅ |
| GET sobre una ruta de modificación | 405 | 405 | ✅ |
| Solo se creó un expediente nuevo | 3 | 3 | ✅ |

```sql
SELECT COUNT(*) FROM informes;
```

## Capturas desde el navegador

Generadas con `node pruebas/capturas.js` (Chromium, servidor de PHP y MySQL reales; reloj fijado en 2026-12-29 09:00). Las imágenes de fondo oscuro muestran la salida del cliente `mysql`.

### Entorno y base de datos

PHP, Composer, MySQL, tablas y procedimiento.

![00_entorno](pruebas/capturas/00_entorno.png)


### Inicio de sesión y lista



![01_login](pruebas/capturas/01_login.png)

![02_lista](pruebas/capturas/02_lista.png)


### P01: valores centrales 60 y 61

`sup_centro` emite el informe 10. La mediana es 60,5, con alerta; S5 (inactivo) no entra. Resumen y CSV coinciden.

![P01_a_expediente](pruebas/capturas/P01_a_expediente.png)

![P01_b_comprobante](pruebas/capturas/P01_b_comprobante.png)

![P01_f_confirmado](pruebas/capturas/P01_f_confirmado.png)

![P01_c_mysql](pruebas/capturas/P01_c_mysql.png)

![P01_d_resumen](pruebas/capturas/P01_d_resumen.png)

![P01_e_csv](pruebas/capturas/P01_e_csv.png)


### P02: S1 inactivo

Mediana 60, sin alerta.

![P02_a_pantalla](pruebas/capturas/P02_a_pantalla.png)

![P02_b_mysql](pruebas/capturas/P02_b_mysql.png)


### P03: falta de lecturas activas

Quedan 2 sensores: 409 y ningún cambio.

![P03_a_pantalla](pruebas/capturas/P03_a_pantalla.png)

![P03_b_mysql](pruebas/capturas/P03_b_mysql.png)


### P04: S3 cambia a 60

Mediana 60, sin alerta.

![P04_a_pantalla](pruebas/capturas/P04_a_pantalla.png)

![P04_b_mysql](pruebas/capturas/P04_b_mysql.png)


### P05: acceso desde Sur

Detalle y POST directo dan 403; el resumen de Sur no muestra datos de Centro y pedir sede=1 da 403.

![P05_a_detalle_403](pruebas/capturas/P05_a_detalle_403.png)

![P05_b_post_403](pruebas/capturas/P05_b_post_403.png)

![P05_c_resumen_sur](pruebas/capturas/P05_c_resumen_sur.png)

![P05_d_csv_ajeno_403](pruebas/capturas/P05_d_csv_ajeno_403.png)


### P06: falla parcial

Un disparador provoca el fallo: 500 y rollback. Sin el disparador, la misma clave funciona.

![P06_a_error_500](pruebas/capturas/P06_a_error_500.png)

![P06_b_mysql_sin_cambios](pruebas/capturas/P06_b_mysql_sin_cambios.png)

![P06_c_reenvio_ok](pruebas/capturas/P06_c_reenvio_ok.png)

![P06_d_mysql_guardado](pruebas/capturas/P06_d_mysql_guardado.png)


### P07: reintento

Misma clave y datos: comprobante original. Datos cambiados: 409.

![P07_a_reintento](pruebas/capturas/P07_a_reintento.png)

![P07_b_clave_cambiada_409](pruebas/capturas/P07_b_clave_cambiada_409.png)

![P07_c_mysql](pruebas/capturas/P07_c_mysql.png)


### P08: concurrencia

Las dos sesiones esperan el bloqueo de la fila de la sala (`RepositorioPDO::bloquearSala()`); al liberarlo una confirma y la otra recibe 409.

![P08_a_bloqueo](pruebas/capturas/P08_a_bloqueo.png)

![P08_b_sesion_1](pruebas/capturas/P08_b_sesion_1.png)

![P08_c_sesion_2](pruebas/capturas/P08_c_sesion_2.png)

![P08_d_mysql](pruebas/capturas/P08_d_mysql.png)


### Variación individual: mediana 39,5

Con alerta. Si se redondeara primero sería 40 y no habría alerta.

![VAR_0_vista_previa](pruebas/capturas/VAR_0_vista_previa.png)

![VAR_a_pantalla](pruebas/capturas/VAR_a_pantalla.png)

![VAR_b_mysql](pruebas/capturas/VAR_b_mysql.png)


### RF02: nueva solicitud



![RF02_nueva_solicitud](pruebas/capturas/RF02_nueva_solicitud.png)


### RF04: devolver, corregir y reenviar

Se conservan las lecturas de las versiones 1 y 2.

![RF04_a_devuelta](pruebas/capturas/RF04_a_devuelta.png)

![RF04_b_correccion](pruebas/capturas/RF04_b_correccion.png)

![RF04_c_versiones](pruebas/capturas/RF04_c_versiones.png)

## Reproducción desde el navegador y dónde se bloquea el recurso

**Prueba reproducida:** P08, dos supervisores confirman la versión 1 del informe 10.

**Video:** [P08_reproduccion.mp4](pruebas/P08_reproduccion.mp4) (se regenera con `node pruebas/reproducir.js`).

**Pasos**

1. Restaurar los datos: `sql/restaurar.sh base`.
2. Abrir dos navegadores: `sup_centro` y `sup_centro2`, ambos en `/informe?id=10`.
3. En una consola de MySQL bloquear la sala: `BEGIN; SELECT id FROM salas WHERE id=1 FOR UPDATE;`
4. Pulsar "Emitir informe" en los dos navegadores. Ambos quedan esperando.
5. Liberar con `COMMIT;`. Uno confirma (versión 2) y el otro recibe 409.

**Dónde se bloquea:** en `src/RepositorioPDO.php`, método `bloquearSala()`, que ejecuta `SELECT id FROM salas WHERE id = ? FOR UPDATE`. Lo llama `ServicioInforme::confirmar()` al empezar la transacción; después bloquea el informe (`bloquear()`) y sus lecturas con los sensores (`bloquearLecturas()`), siempre en ese orden. La segunda petición espera en la primera línea y, al entrar, ya encuentra la versión nueva. Como respaldo, `UNIQUE (informe_id)` en `resultados` impide un segundo resultado.

## Comprensión del problema

Profesor, el problema que entiendo es este: varios sensores miden la humedad de una sala y uno puede dar un valor extremo. Si usamos el promedio, ese solo valor puede disparar una alerta que no corresponde. Por eso el caso pide la **mediana**, el valor central de las lecturas ordenadas.

El **operador** registra la ronda, el **supervisor** la devuelve o emite el informe (nunca una propia) y **auditoría** consulta y exporta. Cada cuenta trabaja solo con su sede.

## Cómo funciona mi solución

1. El operador registra un entero de 0 a 100 por sensor: queda en revisión, versión 1.
2. El supervisor lo devuelve con un motivo o emite el informe.
3. Al emitir se excluyen los inactivos; con menos de 3 activos se rechaza.
4. Se ordenan los valores y se calcula la mediana. Fuera de 40 a 60 (incluidos) hay alerta.
5. El expediente queda confirmado, versión 2, con su detalle e historial.

Separé el código en vista → controlador → servicio → repositorio PDO → MySQL. Cada operación es una transacción, la sala se bloquea ante peticiones simultáneas y cada formulario lleva una clave para reconocer reenvíos.

## Comparación con otras medias

Para entender por qué se pide la mediana, comparé otras medidas con los datos de partida y con un caso con una lectura extrema:

| Lecturas | Mediana | Aritmética | Recortada (sin mayor ni menor) | Geométrica | Armónica |
|---|---|---|---|---|---|
| 80, 42, 61, 60 | 60,5 (alerta) | 60,75 (alerta) | 60,5 (alerta) | 59,22 (sin alerta) | 57,66 (sin alerta) |
| 45, 50, 55, 99 | 52,5 (sin alerta) | 62,25 (alerta) | 52,5 (sin alerta) | 59,16 (sin alerta) | 56,73 (sin alerta) |

- La **aritmética** se deja arrastrar por el 99 y da una alerta innecesaria.
- La **geométrica** y la **armónica** reducen el peso de los valores altos, pero cambian el resultado de los datos de partida y fallan si una lectura es 0 (la armónica no se puede calcular).
- La **recortada** coincide aquí con la mediana porque hay 4 datos; con más sensores ya no serían iguales.

Me quedo con la mediana: es la regla del caso, resiste valores extremos y con enteros se calcula de forma exacta.

La primera fila se puede comprobar en MySQL (la media aritmética):

```sql
SELECT AVG(l.humedad) FROM informe_lecturas l JOIN sensores s ON s.id = l.sensor_id
WHERE l.informe_id = 10 AND l.version = 1 AND s.activo = 1;
```

## Uso de IA

Profesor, usé IA (Claude) como herramienta de apoyo para generar el código (PHP y SQL), las pruebas, los diagramas y las capturas, a partir del enunciado del Caso 10 y tomando como referencia la estructura de mi actividad del Caso 12.

**Mis indicaciones:** pedí mantener la misma calidad y estructura del Caso 12, una presentación clara, la reproducción de la prueba desde el navegador y los diagramas como imágenes.

**Sugerencia y verificación:** la IA propuso guardar el doble de la mediana como entero para no redondear ni usar coma flotante (39,5 se guarda internamente como 79). Lo comprobé con la variación individual: queda como `39.5`, da alerta y coincide con la mediana calculada directamente en MySQL.

**Ajuste durante las pruebas:** el script de capturas no lograba pulsar "Enviar a revisión" después de una captura de página completa; se cambió el clic por la tecla Enter.
