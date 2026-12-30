// Graba en video la prueba P08 (dos supervisores sobre el mismo informe). Recarga la base "sensores".
// Uso: node pruebas/reproducir.js
const { chromium } = require('playwright');
const { execSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const raiz = path.resolve(__dirname, '..');
const MYSQL = process.env.MYSQL || 'mysql -uroot';
const URL = 'http://127.0.0.1:8097';
const sh = (c) => execSync(c, { cwd: raiz, encoding: 'utf8', env: { ...process.env, MYSQL } });
const sql = (q) => sh(`${MYSQL} --default-character-set=utf8mb4 --table sensores -e ${JSON.stringify(q)}`);
const pausa = (ms) => new Promise((r) => setTimeout(r, ms));

// Rótulo explicativo sobre la página (solo para el video).
const rotulo = (p, texto) => p.evaluate((t) => {
  let d = document.getElementById('rotulo');
  if (!d) { d = document.createElement('pre'); d.id = 'rotulo'; document.body.appendChild(d); }
  Object.assign(d.style, { position: 'fixed', left: '0', right: '0', bottom: '0', margin: '0', padding: '14px 20px',
    background: '#101820', color: '#d7f5e6', font: '15px monospace', whiteSpace: 'pre-wrap', zIndex: '9' });
  d.textContent = t;
}, texto);

(async () => {
  sh('bash sql/restaurar.sh base');
  const cfg = path.join(os.tmpdir(), 'config_video.php');
  fs.writeFileSync(cfg, `<?php return ['reloj' => '2026-12-29 09:00:00'] + require '${raiz}/config/ejemplo.php';`);
  const servidor = spawn('php', ['-S', '127.0.0.1:8097', '-t', 'public', 'public/index.php'],
    { cwd: raiz, env: { ...process.env, APP_CONFIG: cfg, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore', detached: true });
  await pausa(800);
  const navegador = await chromium.launch();
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'video-'));
  const tam = { width: 1100, height: 760 };
  const entrar = async (usuario, opciones = {}) => {
    const p = await (await navegador.newContext({ viewport: tam, ...opciones })).newPage();
    await p.goto(URL + '/login');
    await rotulo(p, `P08. Se inicia sesión como ${usuario}.`);
    await p.fill('[name=usuario]', usuario);
    await p.fill('[name=password]', 'Taller2026');
    await pausa(1500);
    await Promise.all([p.waitForNavigation(), p.press('[name=password]', 'Enter')]);
    await p.goto(URL + '/informe?id=10');
    return p;
  };
  try {
    const uno = await entrar('sup_centro');
    const dos = await entrar('sup_centro2', { recordVideo: { dir: tmp, size: tam } });
    await rotulo(dos, 'Informe 10 en revisión, versión 1. Mediana 60,5: con alerta.');
    await pausa(3500);

    const candado = spawn('sh', ['-c', `${MYSQL} sensores`], { stdio: ['pipe', 'ignore', 'inherit'] });
    candado.stdin.write('BEGIN; SELECT id FROM salas WHERE id=1 FOR UPDATE;\n');
    await pausa(500);
    await rotulo(dos, 'Una conexión aparte bloquea la fila de la Sala A:\nSELECT id FROM salas WHERE id=1 FOR UPDATE;');
    await pausa(3500);
    const emitir = (p) => Promise.all([p.waitForNavigation(), p.evaluate(() => document.querySelector('form[action="/informe/confirmar"]').requestSubmit())]);
    await dos.locator('button:has-text("Emitir informe")').scrollIntoViewIfNeeded();
    await rotulo(dos, 'sup_centro pulsa "Emitir informe" y justo después sup_centro2.\nLas dos peticiones quedarán esperando el bloqueo.');
    await pausa(3500);
    // Mientras la página espera respuesta no se puede escribir en ella: la cola se muestra al terminar.
    const primera = emitir(uno);
    await pausa(500);
    const segunda = emitir(dos);
    await pausa(3000);
    const cola = sql("SELECT id, command, info FROM information_schema.processlist WHERE info LIKE '%FOR UPDATE%' AND user='app_sens'");
    await pausa(2000);
    candado.stdin.end('COMMIT;\n');
    await Promise.all([primera, segunda]);
    await rotulo(dos, 'Mientras esperaban en RepositorioPDO::bloquearSala(), MySQL mostraba:\n' + cola);
    await pausa(6000);
    await rotulo(dos, 'Al liberar el bloqueo, sup_centro confirmó (versión 2).\nsup_centro2 llegó después, vio la versión nueva y recibió 409.');
    await pausa(5000);
    await dos.goto(URL + '/informe?id=10');
    await rotulo(dos, 'Queda un solo resultado:\n' + sql('SELECT informe_id, mediana, alerta, cuenta_id FROM resultados WHERE informe_id=10'));
    await pausa(5000);
    await dos.context().close();
    const video = await dos.video().path();
    sh(`ffmpeg -y -loglevel error -i "${video}" -c:v libx264 -pix_fmt yuv420p pruebas/P08_reproduccion.mp4`);
    console.log(sql('SELECT informe_id, mediana, alerta, cuenta_id FROM resultados WHERE informe_id=10'));
  } finally {
    await navegador.close();
    process.kill(-servidor.pid);
    fs.unlinkSync(cfg);
    fs.rmSync(tmp, { recursive: true, force: true });
  }
})().catch((e) => { console.error(e.stack); process.exit(1); });
