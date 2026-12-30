<section>
    <h1>Nueva solicitud de informe</h1>
    <form method="get" action="/informe/nueva">
        <label>Sala
            <select name="sala">
                <?php foreach ($salas as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === $salaId ? 'selected' : '' ?>><?= $e($s['nombre']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button class="secundario">Cargar sensores</button>
    </form>
    <?php
    $informeId = 0;
    $version = 0;
    $filas = array_map(fn ($s) => [$s['codigo'], '', (bool) $s['activo']], $sensores);
    require __DIR__ . '/campos.php';
    ?>
</section>
