<?php
$p = $cabecera;
$coma = fn (string $n): string => str_replace('.', ',', $n);
$vigente = $resultado ?: ($previa && !isset($previa['error']) ? $previa : null);
$barras = $resultado
    ? array_map(fn ($d) => [$d['codigo'], (int) $d['humedad'], (bool) $d['incluido']], $detalle)
    : array_map(fn ($l) => [$l['codigo'], (int) $l['humedad'], (bool) $l['activo']], $versiones[(int) $p['version']]);
?>
<section>
    <h1>Informe <?= (int) $p['id'] ?> · <?= $e($p['sala']) ?></h1>
    <p><span class="estado <?= $e($p['estado']) ?>"><?= $e(str_replace('_', ' ', $p['estado'])) ?></span> · versión <?= (int) $p['version'] ?></p>
    <p><strong>Sede:</strong> <?= $e($p['sede']) ?> · <strong>Autor:</strong> <?= $e($p['autor']) ?> ·
       <strong>Fecha:</strong> <?= $e($p['fecha']) ?> · <strong>Ronda:</strong> <?= (int) $p['ronda'] ?></p>
    <?php if ($vigente): ?>
    <div class="cifras">
        <div><span><?= $resultado ? 'Mediana confirmada' : 'Mediana (vista previa)' ?></span><b><?= $e($coma((string) $vigente['mediana'])) ?> %</b></div>
        <div class="<?= $vigente['alerta'] ? 'alerta' : 'normal' ?>"><span>Resultado</span><b><?= $vigente['alerta'] ? 'Con alerta' : 'Dentro de rango' ?></b></div>
        <div><span>Sensores activos</span><b><?= (int) ($resultado['sensores_activos'] ?? $previa['activos']) ?></b></div>
    </div>
    <?php elseif (isset($previa['error'])): ?>
    <p class="aviso"><?= $e($previa['error']) ?></p>
    <?php endif ?>
</section>

<section>
    <h2><?= $resultado ? 'Detalle guardado al confirmar' : 'Datos de origen' ?></h2>
    <?php $mediana = $vigente['mediana'] ?? null; require __DIR__ . '/grafico.php'; ?>
    <?php if ($resultado): ?>
    <p><strong>Confirmó:</strong> <?= $e($resultado['cuenta']) ?>, <?= $e($resultado['fecha']) ?>. <?= $e($resultado['observacion']) ?></p>
    <?php endif ?>
</section>

<section>
    <h2>Lecturas originales por versión</h2>
    <?php foreach ($versiones as $numero => $lecturas): ?>
    <h3>Versión <?= (int) $numero ?></h3>
    <div class="tabla"><table>
        <tr><th>Sensor</th><?php foreach ($lecturas as $l): ?><th><?= $e($l['codigo']) ?></th><?php endforeach ?></tr>
        <tr><td>Humedad (%)</td><?php foreach ($lecturas as $l): ?><td><?= (int) $l['humedad'] ?></td><?php endforeach ?></tr>
    </table></div>
    <?php endforeach ?>
</section>

<section>
    <h2>Historial</h2>
    <div class="tabla"><table>
        <tr><th>Fecha</th><th>Cuenta</th><th>Acción</th><th>Versión</th><th>Motivo u observación</th></tr>
        <?php foreach ($historial as $h): ?>
        <tr><td><?= $e($h['fecha']) ?></td><td><?= $e($h['cuenta']) ?></td><td><?= $e($h['accion']) ?></td><td><?= (int) $h['version'] ?></td><td><?= $e($h['motivo']) ?></td></tr>
        <?php endforeach ?>
    </table></div>
</section>

<?php if ($puedeDecidir): ?>
<section>
    <h2>Emitir informe</h2>
    <form method="post" action="/informe/confirmar">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
        <input type="hidden" name="informe_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="version" value="<?= (int) $p['version'] ?>">
        <label>Observación (opcional) <input name="observacion" maxlength="255"></label>
        <button>Emitir informe</button>
    </form>
</section>
<section>
    <h2>Devolver para corrección</h2>
    <form method="post" action="/informe/devolver">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
        <input type="hidden" name="informe_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="version" value="<?= (int) $p['version'] ?>">
        <label>Motivo <input name="motivo" maxlength="255" required></label>
        <button class="secundario">Devolver</button>
    </form>
</section>
<?php endif ?>

<?php if ($puedeCorregir): ?>
<section>
    <h2>Corregir y reenviar</h2>
    <?php
    $informeId = (int) $p['id'];
    $version = (int) $p['version'];
    $filas = array_map(fn ($l) => [$l['codigo'], (int) $l['humedad'], (bool) $l['activo']], $versiones[$version]);
    require __DIR__ . '/campos.php';
    ?>
</section>
<?php endif ?>
