<?php $e = fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<div class="tabla">
<table>
    <tr><th>Sala</th><th>Informes</th><th>Con alerta</th><th>Dentro de rango</th><th>Mediana menor</th><th>Mediana mayor</th></tr>
    <?php foreach ($filas as $f): ?>
    <tr><td><?= $e($f['sala']) ?></td><td><?= (int) $f['informes'] ?></td><td><?= (int) $f['alertas'] ?></td><td><?= (int) $f['en_rango'] ?></td><td><?= $e($f['mediana_menor']) ?></td><td><?= $e($f['mediana_mayor']) ?></td></tr>
    <?php endforeach ?>
    <tr><th>TOTAL</th><th><?= $totales['informes'] ?></th><th><?= $totales['alertas'] ?></th><th><?= $totales['en_rango'] ?></th><th></th><th></th></tr>
</table>
</div>
