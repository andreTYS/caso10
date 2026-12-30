// Reproduce las pruebas en un navegador y guarda capturas de la aplicación y de MySQL.
// Requiere Node con Playwright. Borra y recarga la base "sensores".
// Uso: node pruebas/capturas.js   (MYSQL="mysql -uroot -pCLAVE" si tu administrador tiene contraseña)
const { chromium } = require('playwright');
const { execSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const raiz = path.resolve(__dirname, '..');
const dir = path.join(__dirname, 'capturas');
const MYSQL = process.env.MYSQL || 'mysql -uroot';
const URL = 'http://127.0.0.1:8099';
const clave = (c) => c.repeat(32);
const sh = (c) => execSync(c, { cwd: raiz, encoding: 'utf8', env: { ...process.env, MYSQL } });
const restaurar = (e) => sh(`bash sql/restaurar.sh ${e}`);
const sql = (q) => sh(`${MYSQL} --default-character-set=utf8mb4 --table sensores -e ${JSON.stringify(q)}`);
const pausa = (ms) => new Promise((r) => setTimeout(r, ms));

const ESTADO = 'SELECT id, sala_id, sede_id, estado, version FROM informes ORDER BY id';
const LECTURAS = 'SELECT s.codigo, l.humedad, s.activo FROM informe_lecturas l JOIN sensores s ON s.id=l.sensor_id WHERE l.informe_id=10 AND l.version=1 ORDER BY s.activo DESC, l.humedad';
const RESULT = 'SELECT informe_id, mediana, alerta, sensores_activos, cuenta_id FROM resultados';
const DETALLE = 'SELECT codigo, humedad, incluido, origen_id FROM detalle_informe WHERE informe_id=10 ORDER BY codigo';
const CLAVES = 'SELECT accion, informe_id, version, cuenta_id, LEFT(clave,8) clave FROM confirmaciones';
const RANGO = '/resumen?desde=2026-12-29&hasta=2026-12-29';

(async () => {
  fs.mkdirSync(dir, { recursive: true });
  const cfg = path.join(os.tmpdir(), 'config_capturas.php');
  fs.writeFileSync(cfg, `<?php return ['reloj' => '2026-12-29 09:00:00'] + require '${raiz}/config/ejemplo.php';`);
  const servidor = spawn('php', ['-S', '127.0.0.1:8099', '-t', 'public', 'public/index.php'],
    { cwd: raiz, env: { ...process.env, APP_CONFIG: cfg, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore', detached: true });
  await pausa(800);
  const navegador = await chromium.launch();
  const nueva = async () => (await navegador.newContext({ viewport: { width: 1100, height: 700 }, deviceScaleFactor: 2 })).newPage();
  const foto = (p, nombre, completa = true) => p.screenshot({ path: path.join(dir, nombre + '.png'), fullPage: completa });
  const entrar = async (usuario) => {
    const p = await nueva();
    await p.goto(URL + '/login');
    await p.fill('[name=usuario]', usuario);
    await p.fill('[name=password]', 'Taller2026');
    await p.click('text=Entrar');
    await p.waitForURL(URL + '/');
    return p;
  };
  // Imagen con la salida real del cliente mysql.
  const fotoSql = async (nombre, titulo, consultas, texto) => {
    const salida = texto ?? consultas.map((q) => `mysql> ${q};\n${sql(q) || 'Empty set\n'}`).join('\n');
    const p = await nueva();
    await p.setContent('<body style="margin:0;background:#101820;color:#d7f5e6;font:14px monospace;padding:18px"><h3 style="margin-top:0;color:#fff"></h3><pre style="white-space:pre-wrap"></pre></body>');
    await p.evaluate(([t, s]) => { document.querySelector('h3').textContent = t; document.querySelector('pre').textContent = s; }, [titulo, salida]);
    await p.setViewportSize({ width: 1100, height: 100 });
    await foto(p, nombre);
    await p.context().close();
  };
  // Envía un POST con la sesión de la página y la clave indicada.
  const enviarPost = async (p, ruta, campos) => {
    const csrf = await p.locator('[name=csrf]').first().getAttribute('value');
    await Promise.all([
      p.waitForNavigation(),
      p.evaluate(([r, d]) => {
        const f = document.createElement('form');
        f.method = 'post'; f.action = r;
        for (const [k, v] of Object.entries(d)) {
          const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i);
        }
        document.body.appendChild(f); f.submit();
      }, [ruta, { ...campos, csrf }]),
    ]);
  };
  const confirmar = (c, observacion = '') => ({ informe_id: 10, version: 1, clave: clave(c), observacion });
  const emitir = async (p) => { await Promise.all([p.waitForNavigation(), p.click('button:has-text("Emitir informe")')]); };

  try {
    // Entorno y base de datos
    restaurar('base');
    await fotoSql('00_entorno', 'Entorno y base de datos', null,
      sh('php -v | head -1') + sh('composer --version 2>/dev/null | head -1') + '\n' +
      ['SELECT VERSION()', 'SHOW TABLES', "SHOW PROCEDURE STATUS WHERE Db='sensores'"]
        .map((q) => q.startsWith('SHOW PRO')
          ? "mysql> SELECT routine_name FROM information_schema.routines;\n" + sql("SELECT routine_name, routine_type FROM information_schema.routines WHERE routine_schema='sensores'")
          : `mysql> ${q};\n${sql(q)}`).join('\n'));
    let p = await nueva();
    await p.goto(URL + '/login');
    await foto(p, '01_login', false);

    // P01
    let sup = await entrar('sup_centro');
    await foto(sup, '02_lista', false);
    await sup.goto(URL + '/informe?id=10');
    await foto(sup, 'P01_a_expediente');
    await emitir(sup);
    await foto(sup, 'P01_b_comprobante', false);
    await fotoSql('P01_c_mysql', 'P01: la columna de la mediana conserva el medio punto', [LECTURAS, RESULT, DETALLE, ESTADO]);
    const aud = await entrar('aud_centro');
    await aud.goto(URL + RANGO);
    await foto(aud, 'P01_d_resumen', false);
    const csv = await (await aud.context().request.get(URL + '/resumen.csv?desde=2026-12-29&hasta=2026-12-29')).text();
    await fotoSql('P01_e_csv', 'P01: contenido del CSV descargado', null, csv);
    await sup.goto(URL + '/informe?id=10');
    await foto(sup, 'P01_f_confirmado');

    // P05 (sobre el estado de P01)
    const sur = await entrar('sup_sur');
    await sur.goto(URL + '/informe?id=10');
    await foto(sur, 'P05_a_detalle_403', false);
    await sur.goto(URL + '/');
    await enviarPost(sur, '/informe/confirmar', confirmar('b'));
    await foto(sur, 'P05_b_post_403', false);
    const audSur = await entrar('aud_sur');
    await audSur.goto(URL + RANGO);
    await foto(audSur, 'P05_c_resumen_sur', false);
    await audSur.goto(URL + '/resumen.csv?sede=1&desde=2026-12-29').catch(() => {});
    await foto(audSur, 'P05_d_csv_ajeno_403', false);

    // P02, P03, P04 y variación
    const casos = [
      ['P02', 'sin_s1', 'S1 inactivo'],
      ['P03', 'sin_s1_s2', 'S1 y S2 inactivos'],
      ['P04', 's3_60', 'S3 cambia a 60'],
      ['VAR', 'variacion_39_5', 'mediana 39,5'],
    ];
    for (const [id, escenario, titulo] of casos) {
      restaurar(escenario);
      sup = await entrar('sup_centro');
      await sup.goto(URL + '/informe?id=10');
      if (id === 'VAR') await foto(sup, 'VAR_0_vista_previa');
      await emitir(sup);
      await foto(sup, `${id}_a_pantalla`, false);
      await fotoSql(`${id}_b_mysql`, `${id}: ${titulo}`, [LECTURAS, RESULT, ESTADO]);
    }

    // P06
    restaurar('base');
    sql("CREATE TRIGGER falla_prueba BEFORE INSERT ON detalle_informe FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo forzado'");
    sup = await entrar('sup_centro');
    await enviarPost(sup, '/informe/confirmar', confirmar('a'));
    await foto(sup, 'P06_a_error_500', false);
    await fotoSql('P06_b_mysql_sin_cambios', 'P06: tras el fallo no queda nada del informe 10', [ESTADO, RESULT, DETALLE, CLAVES]);
    sql('DROP TRIGGER falla_prueba');
    await sup.goto(URL + '/');
    await enviarPost(sup, '/informe/confirmar', confirmar('a'));
    await foto(sup, 'P06_c_reenvio_ok', false);
    await fotoSql('P06_d_mysql_guardado', 'P06: reenvío sin el fallo', [ESTADO, RESULT, DETALLE, CLAVES]);

    // P07 (sobre el estado de P06, ya confirmado con la clave "a")
    await sup.goto(URL + '/');
    await enviarPost(sup, '/informe/confirmar', confirmar('a'));
    await foto(sup, 'P07_a_reintento', false);
    await sup.goto(URL + '/');
    await enviarPost(sup, '/informe/confirmar', confirmar('a', 'contenido cambiado'));
    await foto(sup, 'P07_b_clave_cambiada_409', false);
    await fotoSql('P07_c_mysql', 'P07: sigue habiendo un solo resultado nuevo', [RESULT, CLAVES]);

    // P08
    restaurar('base');
    const uno = await entrar('sup_centro');
    const dos = await entrar('sup_centro2');
    await uno.goto(URL + '/informe?id=10');
    await dos.goto(URL + '/informe?id=10');
    const candado = spawn('sh', ['-c', `${MYSQL} sensores`], { stdio: ['pipe', 'ignore', 'inherit'] });
    candado.stdin.write('BEGIN; SELECT id FROM salas WHERE id=1 FOR UPDATE;\n');
    await pausa(800);
    const espera = [uno, dos].map((pg) => Promise.all([pg.waitForNavigation(), pg.click('button:has-text("Emitir informe")', { noWaitAfter: true })]));
    await pausa(1500);
    await fotoSql('P08_a_bloqueo', 'P08: las dos sesiones esperan el bloqueo de la fila de la sala',
      ["SELECT id, user, command, time, info FROM information_schema.processlist WHERE info LIKE '%FOR UPDATE%' AND user='app_sens'"]);
    candado.stdin.end('COMMIT;\n');
    await Promise.all(espera);
    await foto(uno, 'P08_b_sesion_1', false);
    await foto(dos, 'P08_c_sesion_2', false);
    await fotoSql('P08_d_mysql', 'P08: una sola versión 2 y un solo resultado', [ESTADO, RESULT, CLAVES]);

    // RF02 y RF04: devolver, corregir y reenviar
    restaurar('base');
    sup = await entrar('sup_centro');
    await sup.goto(URL + '/informe?id=10');
    await sup.fill('form[action="/informe/devolver"] [name=motivo]', 'Revisar la lectura de S1');
    await Promise.all([sup.waitForNavigation(), sup.click('button:has-text("Devolver")')]);
    await foto(sup, 'RF04_a_devuelta', false);
    const op = await entrar('op_centro');
    await op.goto(URL + '/informe?id=10');
    await op.locator('[name="humedad[]"]').first().fill('58');
    await foto(op, 'RF04_b_correccion');
    await Promise.all([op.waitForNavigation(), op.press('button:has-text("Enviar a revisión")', 'Enter')]);
    await op.goto(URL + '/informe?id=10');
    await foto(op, 'RF04_c_versiones');
    await op.goto(URL + '/informe/nueva');
    await foto(op, 'RF02_nueva_solicitud');
    restaurar('base');
    console.log(fs.readdirSync(dir).length + ' capturas en ' + dir);
  } finally {
    await navegador.close();
    process.kill(-servidor.pid);
    fs.unlinkSync(cfg);
  }
})().catch((e) => { console.error(e.stack); process.exit(1); });
