<?php
/* Barras SVG por sensor con la banda 40-60 y la mediana. $barras: [codigo, humedad, incluido] */
$alto = 34 * count($barras) + 34;
$x = fn (float $v): float => 70 + $v * 5;
?>
<svg class="grafico" viewBox="0 0 640 <?= $alto ?>" role="img" aria-label="Humedad por sensor">
    <rect class="banda" x="<?= $x(40) ?>" y="0" width="<?= 20 * 5 ?>" height="<?= $alto - 22 ?>"/>
    <?php foreach ($barras as $n => [$codigo, $humedad, $incluido]): $y = 6 + $n * 34; ?>
    <text x="0" y="<?= $y + 17 ?>"><?= $e($codigo) ?></text>
    <rect class="<?= $incluido ? 'barra' : 'inactiva' ?>" x="70" y="<?= $y ?>" width="<?= max(2, $humedad * 5) ?>" height="24" rx="4"/>
    <text x="<?= $x($humedad) + 8 ?>" y="<?= $y + 17 ?>"><?= (int) $humedad ?><?= $incluido ? '' : ' (inactivo)' ?></text>
    <?php endforeach ?>
    <?php if ($mediana !== null): ?>
    <line class="mediana" x1="<?= $x((float) $mediana) ?>" x2="<?= $x((float) $mediana) ?>" y1="0" y2="<?= $alto - 22 ?>"/>
    <?php endif ?>
    <?php foreach ([0, 40, 60, 100] as $m): ?><text class="eje" x="<?= $x($m) ?>" y="<?= $alto - 6 ?>" text-anchor="middle"><?= $m ?></text><?php endforeach ?>
</svg>
<p class="leyenda">Banda verde: rango 40–60. Línea roja: mediana de los sensores activos.</p>
