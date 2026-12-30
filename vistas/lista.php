<section>
    <h1>Expedientes de humedad</h1>
    <div class="tabla">
    <table>
        <tr><th>N.º</th><th>Sala</th><th>Fecha</th><th>Ronda</th><th>Autor</th><th>Estado</th><th>Versión</th><th>Resultado</th></tr>
        <?php foreach ($informes as $i): ?>
        <tr>
            <td><a href="/informe?id=<?= (int) $i['id'] ?>">Ver <?= (int) $i['id'] ?></a></td>
            <td><?= $e($i['sala']) ?></td>
            <td><?= $e($i['fecha']) ?></td>
            <td><?= (int) $i['ronda'] ?></td>
            <td><?= $e($i['autor']) ?></td>
            <td><span class="estado <?= $e($i['estado']) ?>"><?= $e(str_replace('_', ' ', $i['estado'])) ?></span></td>
            <td><?= (int) $i['version'] ?></td>
            <td><?php if ($i['mediana'] !== null): ?><span class="estado <?= $i['alerta'] ? 'alerta' : 'normal' ?>"><?= $e(str_replace('.', ',', $i['mediana'])) ?> % · <?= $i['alerta'] ? 'con alerta' : 'en rango' ?></span><?php else: ?>—<?php endif ?></td>
        </tr>
        <?php endforeach ?>
        <?php if (!$informes): ?><tr><td colspan="8">Todavía no hay expedientes.</td></tr><?php endif ?>
    </table>
    </div>
</section>
