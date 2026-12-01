<?php
require_once __DIR__ . '/lib.php';

$q = trim((string) ($_GET['q'] ?? ''));
$productos = [];
$errorDb = false;
$inicio = microtime(true);
try {
    if ($q === '') {
        $productos = db()->query('SELECT * FROM productos ORDER BY id DESC')->fetchAll();
    } else {
        $like = '%' . $q . '%';
        $st = db()->prepare('SELECT * FROM productos WHERE codigo LIKE ? OR nombre LIKE ? OR categoria LIKE ? ORDER BY id DESC');
        $st->execute([$like, $like, $like]);
        $productos = $st->fetchAll();
    }
} catch (Throwable $e) {
    registrar_error($e);
    $errorDb = true;
}
$ms = round((microtime(true) - $inicio) * 1000, 1);

$unidades = 0;
$valor = 0.0;
$bajos = 0;
foreach ($productos as $fila) {
    $unidades += (int) $fila['cantidad'];
    $bajos    += (int) $fila['cantidad'] < STOCK_MINIMO ? 1 : 0;
    $valor    += (float) $fila['precio'] * (int) $fila['cantidad'];
}

encabezado('Productos', 'productos');
titulo_pagina('Productos', 'Inventario compartido por los tres servidores web.', ['Registrar producto', 'form.php']);
mensaje_flash();

if ($errorDb) {
    alerta('error', 'No se pudo consultar la base de datos desde este servidor.');
} else {
    tarjetas_resumen([
        ['Productos', count($productos)],
        ['Unidades en stock', number_format($unidades, 0, ',', '.')],
        ['Valor del inventario', '$' . number_format($valor, 0, ',', '.')],
        ['Stock bajo', $bajos, 'menos de ' . STOCK_MINIMO . ' unidades'],
        ['Consulta a MySQL', $ms . ' ms', 'desde ' . servidor()['nombre']],
    ]);
}
buscador($q);
?>
<div class="tabla-caja">
<table>
  <thead>
    <tr><th>ID</th><th>Código</th><th>Nombre</th><th>Categoría</th><th class="num">Precio</th><th class="num">Cantidad</th>
        <th>Creado por</th><th>Modificado por</th><th>Acciones</th></tr>
  </thead>
  <tbody>
  <?php foreach ($productos as $p): ?>
    <tr>
      <td><?= (int) $p['id'] ?></td>
      <td class="codigo"><?= h($p['codigo']) ?></td>
      <td class="texto"><?= h($p['nombre']) ?></td>
      <td><?= etiqueta($p['categoria']) ?></td>
      <td class="num"><?= dinero($p['precio']) ?></td>
      <td class="num"><?= cantidad_stock((int) $p['cantidad']) ?></td>
      <td><?= h($p['creado_por']) ?></td>
      <td><?= h($p['modificado_por'] ?? '—') ?></td>
      <td><div class="acciones">
        <a class="enlace" href="form.php?id=<?= (int) $p['id'] ?>">Editar</a>
        <?php boton_eliminar((int) $p['id'], $p['nombre']); ?>
      </div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$productos && !$errorDb): ?>
    <tr><td colspan="9"><?= $q === '' ? 'No hay productos registrados.' : 'Ningún producto coincide con «' . h($q) . '».' ?></td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
<?php pie();
