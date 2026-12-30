<form method="post" action="/informe/enviar">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="clave" value="<?= $nuevaClave() ?>">
    <input type="hidden" name="informe_id" value="<?= (int) $informeId ?>">
    <input type="hidden" name="version" value="<?= (int) $version ?>">
    <?php if ($informeId === 0): ?>
    <input type="hidden" name="sala_id" value="<?= (int) $salaId ?>">
    <label>Fecha <input type="date" name="fecha" value="<?= $e($hoy) ?>" required></label>
    <label>Ronda <input type="number" name="ronda" min="1" max="99" value="1" required></label>
    <?php endif ?>
    <table class="lecturas">
        <tr><th>Código del sensor</th><th>Humedad (0 a 100)</th><th>Situación</th></tr>
        <?php foreach ($filas as [$codigo, $humedad, $activo]): ?>
        <tr>
            <td><input name="codigo[]" value="<?= $e($codigo) ?>" required maxlength="20"></td>
            <td><input type="number" name="humedad[]" min="0" max="100" step="1" value="<?= $e($humedad) ?>" required></td>
            <td><span class="estado <?= $activo ? 'normal' : 'devuelto' ?>"><?= $activo ? 'activo' : 'inactivo' ?></span></td>
        </tr>
        <?php endforeach ?>
    </table>
    <button>Enviar a revisión</button>
</form>
