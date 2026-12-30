<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Archivo histórico · Humedad</title>
    <link rel="stylesheet" href="/estilos.css">
</head>
<body>
<?php if ($cuenta): ?>
<header>
    <strong>Archivo histórico · Sede <?= $e($sedeNombre) ?></strong>
    <a href="/">Expedientes</a>
    <?php if ($cuenta->rol->value === 'operador'): ?><a href="/informe/nueva">Nueva solicitud</a><?php endif ?>
    <?php if ($cuenta->rol->value === 'auditoria'): ?><a href="/resumen">Alertas por sala</a><?php endif ?>
    <form method="post" action="/salir">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <button><?= $e($cuenta->nombre) ?> · Salir</button>
    </form>
</header>
<?php endif ?>
<main><?= $contenido ?></main>
</body>
</html>
