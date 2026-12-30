# Caso 10: Lecturas de sensores en un archivo histórico

**Estudiante:** Yucra Andre · Actividad 07 · Taller de Programación Web

Profesor, presento mi solución del Caso 10, desarrollada en PHP 8.1+ y MySQL 8, sin framework.

![Expediente](pruebas/capturas/P01_f_confirmado.png)

## Instalación

1. `composer install`
2. Crear bases y usuarios (como administrador): `mysql -u root -p < sql/00_usuarios.sql`
3. Cargar esquema, procedimiento y datos: `MYSQL="mysql -uroot -p" sql/restaurar.sh base`
4. `cp config/ejemplo.php config/config.php` (ajustar si cambiaste las contraseñas)
5. `php -S localhost:8000 -t public public/index.php` y abrir <http://localhost:8000>

`restaurar.sh` pide la contraseña de MySQL por terminal. Si prefieres no usar bash, ejecuta en este orden:
`01_esquema.sql`, `02_procedimiento.sql`, `03_datos.sql` y un archivo de `sql/escenarios/`.
En XAMPP (Windows) usa Git Bash; solo se probó con MySQL 8.0 en Linux.

## Cuentas (contraseña `Taller2026`)

| Sede | Operador | Supervisor | Auditoría |
|---|---|---|---|
| Centro | op_centro | sup_centro, sup_centro2 | aud_centro |
| Sur | op_sur | sup_sur | aud_sur |

## Pruebas

`MYSQL="mysql -uroot -pCLAVE" php pruebas/ejecutar.php` corre P01–P08, la variación y tres controles extra sobre
`sensores_pruebas`, y guarda el resultado en `pruebas/resultados.md`, sin tocar `evidencias.md`. Requiere la
extensión `curl` y bash. P08 usa varios procesos del servidor de PHP, que no están disponibles en Windows:
ejecútalo en Linux, macOS o WSL.

Video de la prueba P08: `node pruebas/reproducir.js` (además requiere `ffmpeg`).

Capturas: `node pruebas/capturas.js` (requiere Node y Playwright; recarga la base `sensores`).

Verificación de solo lectura con MySQLi: `php pruebas/verificar.php 10`

## Estructura

| Carpeta | Contenido |
|---|---|
| `public/` | Punto de entrada y estilos |
| `src/` | Controlador, servicio, repositorio PDO, dominio y reportes |
| `vistas/` | HTML y gráfico SVG |
| `sql/` | Usuarios, esquema, procedimiento, datos y escenarios |
| `pruebas/` | Ejecutor, verificación MySQLi y capturas |
| `diagramas/` | Casos de uso, secuencia y clases |

## Decisiones de diseño que puedo sustentar

**Sede.** Se compara `cuentas.sede_id` de la sesión (releído de MySQL) con `informes.sede_id`, que una clave foránea
compuesta obliga a ser la sede real de la sala. La sede nunca se toma del formulario.

**Solicitud propia.** `informes.autor_id` impide que quien la preparó la confirme, aunque ahora sea supervisor.

**Dónde se bloquea.** `RepositorioPDO::bloquearSala()` hace `SELECT ... FOR UPDATE` sobre la sala. Después se
bloquean el informe y sus lecturas con los sensores, siempre en ese orden.

**Confirmación duplicada.** `UNIQUE (informe_id)` en `resultados` impide dos resultados, incluso con dos conexiones.
Además `UNIQUE (clave)` y `UNIQUE (informe_id, accion, version)` en `confirmaciones`. El bloqueo y la versión dan el
409 antes de llegar a la restricción.

**Reintento o versión antigua.** La huella SHA-256 cubre acción, expediente, versión y contenido. Misma clave,
cuenta y huella: comprobante original. Misma clave con otra huella, o clave nueva con versión vieja: 409.

**Mediana sin redondeo.** Se guarda el doble de la mediana como entero (39,5 es 79) y se compara contra 80 y 120.
En MySQL se conserva en `DECIMAL(4,1)`.

## Supuestos

Donde el enunciado no lo precisaba, trabajé con estos criterios:

- La versión sube al reenviar una solicitud devuelta y al confirmar. Devolver no la sube.
- Todos los sensores de la sala registran lectura, también los inactivos; estos no entran en el cálculo.
- Cuenta el estado activo o inactivo del sensor al momento de confirmar; el detalle lo deja guardado.
- Una sala tiene un solo expediente por fecha y ronda.

## Evidencias

En [evidencias.md](evidencias.md) están los resultados de las pruebas, las capturas, mi explicación del caso, la comparación con otras medias y el uso de IA.
