<section>
    <h1>Comprobante</h1>
    <p><strong>Operación:</strong> <?= $e($c['accion']) ?> · <strong>Versión:</strong> <?= (int) $c['version'] ?></p>
    <p><strong>Registrada:</strong> <?= $e($c['fecha']) ?> · <strong>Resultado n.º</strong> <?= (int) $c['resultado_id'] ?></p>
    <p><strong>Clave de envío:</strong> <code><?= $e($c['clave']) ?></code></p>
    <?php if ($c['accion'] === 'confirmar'): ?>
    <div class="cifras">
        <div><span>Mediana</span><b><?= $e(str_replace('.', ',', $resultado['mediana'])) ?> %</b></div>
        <div class="<?= $resultado['alerta'] ? 'alerta' : 'normal' ?>"><span>Resultado</span><b><?= $resultado['alerta'] ? 'Con alerta' : 'Dentro de rango' ?></b></div>
        <div><span>Sensores activos</span><b><?= (int) $resultado['sensores_activos'] ?></b></div>
    </div>
    <?php endif ?>
    <p><a class="boton" href="/informe?id=<?= (int) $c['informe_id'] ?>">Ver expediente</a></p>
</section>
