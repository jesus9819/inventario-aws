<?php
require_once __DIR__ . '/lib.php';

$productos = [];
$errorDb = false;
$inicio = microtime(true);
try {
    $productos = db()->query('SELECT * FROM productos ORDER BY id DESC')->fetchAll();
} catch (Throwable $e) {
    registrar_error($e);
    $errorDb = true;
}
$ms = round((microtime(true) - $inicio) * 1000, 1);

encabezado('Productos');

$msg = $_GET['msg'] ?? '';
if (isset(MENSAJES[$msg])) {
    [$tipo, $texto] = MENSAJES[$msg];
    $srv = $_GET['srv'] ?? '';
    echo '<div class="alerta ' . $tipo . '">' . h($texto);
    if ($srv !== '') {
        echo ' <small>(operación ejecutada por ' . h($srv) . ')</small>';
    }
    echo '</div>';
}
?>
<?php if ($errorDb): ?>
  <div class="alerta error">No se pudo consultar la base de datos desde este servidor.</div>
<?php else: ?>
  <p class="consulta">Consulta a la base de datos compartida desde <strong><?= h(servidor()['nombre']) ?></strong>:
     <?= count($productos) ?> productos en <?= $ms ?> ms.</p>
<?php endif; ?>

<p><a class="boton" href="form.php">+ Nuevo producto</a></p>

<table>
  <thead>
    <tr><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th>Precio</th><th>Cantidad</th>
        <th>Creado por</th><th>Modificado por</th><th>Acciones</th></tr>
  </thead>
  <tbody>
  <?php foreach ($productos as $p): ?>
    <tr>
      <td><?= h($p['id']) ?></td>
      <td><?= h($p['codigo']) ?></td>
      <td><?= h($p['nombre']) ?></td>
      <td><?= h($p['categoria']) ?></td>
      <td class="num">$<?= number_format((float) $p['precio'], 2, ',', '.') ?></td>
      <td class="num"><?= h($p['cantidad']) ?></td>
      <td><?= h($p['creado_por']) ?></td>
      <td><?= h($p['modificado_por'] ?? '—') ?></td>
      <td class="acciones">
        <a href="form.php?id=<?= (int) $p['id'] ?>">Editar</a>
        <form method="post" action="delete.php"
              onsubmit="return confirm('¿Seguro que desea eliminar «<?= h(addslashes($p['nombre'])) ?>»? Esta acción no se puede deshacer.');">
          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <button type="submit" class="peligro">Eliminar</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$productos && !$errorDb): ?>
    <tr><td colspan="9">No hay productos registrados.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php pie();
