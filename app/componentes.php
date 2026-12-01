<?php
// =====================================================================
// Componentes reutilizables de la interfaz.
// Todas las vistas (index.php, form.php) se arman con estas funciones,
// así un cambio de diseño o de texto se hace en un solo lugar.
// =====================================================================

// ---------- Datos institucionales (se cambian aquí una sola vez) ----------
const APP_NOMBRE      = 'Sistema de Inventario';
const APP_MATERIA     = 'Fundamentos de Computación en la Nube';
const APP_FACULTAD    = 'Facultad de Ingeniería';
const APP_UNIVERSIDAD = 'Universidad Autónoma del Caribe';
const APP_CIUDAD      = 'Barranquilla';
const APP_PROYECTO    = 'Proyecto Final AWS · EC2, MySQL y Application Load Balancer';

// Opciones del menú: clave => [texto, enlace]
const APP_MENU = [
    'productos' => ['Productos', 'index.php'],
    'nuevo'     => ['Registrar producto', 'form.php'],
];

// ---------- Estructura de página ----------
function encabezado(string $titulo, string $activo = 'productos'): void
{
    header('Cache-Control: no-store'); // evita que el navegador muestre una página de otro servidor
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($titulo) ?> · Inventario · <?= h(APP_UNIVERSIDAD) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="cabecera">
  <div class="contenedor cabecera-fila">
    <a class="marca" href="index.php">
      <img src="logo.png" alt="<?= h(APP_UNIVERSIDAD) ?>" onerror="this.remove()">
      <span class="marca-texto">
        <span class="marca-sistema"><?= h(APP_NOMBRE) ?></span>
        <span class="marca-unidad"><?= h(APP_MATERIA) ?> · <?= h(APP_FACULTAD) ?></span>
      </span>
    </a>
    <?php insignia_servidor(); ?>
  </div>
  <?php menu($activo); ?>
</header>
<?php franja_servidor(); ?>
<main class="contenedor contenido">
<?php
}

function pie(): void
{
    ?>
</main>
<footer class="pie">
  <div class="contenedor pie-fila">
    <span><?= h(APP_UNIVERSIDAD) ?> · <?= h(APP_CIUDAD) ?></span>
    <span><?= h(APP_PROYECTO) ?></span>
    <span><?= date('d/m/Y H:i') ?></span>
  </div>
</footer>
</body>
</html>
<?php
}

function menu(string $activo): void
{
    echo '<nav class="menu"><div class="contenedor">';
    foreach (APP_MENU as $clave => [$texto, $enlace]) {
        $clase = $clave === $activo ? ' class="activo"' : '';
        echo '<a href="' . h($enlace) . '"' . $clase . '>' . h($texto) . '</a>';
    }
    echo '</div></nav>';
}

// ---------- Identidad del servidor ----------
function insignia_servidor(): void
{
    $s = servidor();
    echo '<div class="nodo" title="Servidor que atendió esta solicitud">'
       . '<span class="nodo-punto"></span><span class="nodo-etq">Atendido por</span>'
       . '<strong>' . h($s['nombre']) . '</strong></div>';
}

function franja_servidor(): void
{
    $s = servidor();
    $datos = [
        'Servidor'   => $s['nombre'],
        'Hostname'   => $s['hostname'],
        'IP privada' => $s['ip'],
        'Instancia'  => $s['instancia'],
        'Zona'       => $s['zona'],
    ];
    echo '<div class="franja-servidor"><div class="contenedor">';
    foreach ($datos as $etiqueta => $valor) {
        echo '<span><b>' . h($etiqueta) . '</b> ' . h($valor) . '</span>';
    }
    echo '</div></div>';
}

// ---------- Bloques de contenido ----------
function titulo_pagina(string $titulo, string $subtitulo = '', ?array $accion = null): void
{
    echo '<div class="titulo-fila"><div><h1>' . h($titulo) . '</h1>';
    if ($subtitulo !== '') {
        echo '<p class="subtitulo">' . h($subtitulo) . '</p>';
    }
    echo '</div>';
    if ($accion) {
        [$texto, $enlace] = $accion;
        echo '<a class="boton" href="' . h($enlace) . '">' . h($texto) . '</a>';
    }
    echo '</div>';
}

function alerta(string $tipo, string $texto, string $detalle = ''): void
{
    echo '<div class="alerta ' . h($tipo) . '">' . h($texto);
    if ($detalle !== '') {
        echo ' <small>' . h($detalle) . '</small>';
    }
    echo '</div>';
}

// Muestra el mensaje que llega por la URL después de crear, editar o eliminar
function mensaje_flash(): void
{
    $msg = $_GET['msg'] ?? '';
    if (!isset(MENSAJES[$msg])) {
        return;
    }
    [$tipo, $texto] = MENSAJES[$msg];
    $srv = $_GET['srv'] ?? '';
    alerta($tipo, $texto, $srv !== '' ? '(operación ejecutada por ' . $srv . ')' : '');
}

// $items: [[etiqueta, valor, nota opcional], ...]
function tarjetas_resumen(array $items): void
{
    echo '<section class="resumen">';
    foreach ($items as $item) {
        [$etiqueta, $valor] = $item;
        $nota = $item[2] ?? '';
        echo '<div><span>' . h($etiqueta) . '</span><strong>' . h($valor) . '</strong>';
        if ($nota !== '') {
            echo '<small>' . h($nota) . '</small>';
        }
        echo '</div>';
    }
    echo '</section>';
}

function etiqueta(string $texto): string
{
    return '<span class="etiqueta">' . h($texto) . '</span>';
}

function dinero($valor): string
{
    return '$' . number_format((float) $valor, 2, ',', '.');
}

// ---------- Formularios ----------
// Campo de texto con etiqueta, valor previo y mensaje de error.
// $sugerencias: lista opcional que se despliega (datalist) y permite escribir un valor nuevo.
function campo(string $nombre, string $etiqueta, array $valores, array $errores,
               array $atributos = [], array $sugerencias = [], string $ayuda = ''): void
{
    $attrs = '';
    foreach ($atributos as $clave => $valor) {
        $attrs .= $valor === true ? ' ' . $clave : ' ' . $clave . '="' . h($valor) . '"';
    }
    if (isset($errores[$nombre])) {
        $attrs .= ' class="invalido"';
    }
    $lista = '';
    if ($sugerencias) {
        $lista = 'lista-' . $nombre;
        $attrs .= ' list="' . $lista . '" autocomplete="off"';
    }

    echo '<label>' . h($etiqueta)
       . '<input name="' . h($nombre) . '" value="' . h($valores[$nombre] ?? '') . '"' . $attrs . '>'
       . '</label>';

    if ($lista !== '') {
        echo '<datalist id="' . $lista . '">';
        foreach ($sugerencias as $opcion) {
            echo '<option value="' . h($opcion) . '">';
        }
        echo '</datalist>';
    }
    if ($ayuda !== '') {
        echo '<span class="ayuda">' . h($ayuda) . '</span>';
    }
    if (isset($errores[$nombre])) {
        echo '<span class="error-campo">' . h($errores[$nombre]) . '</span>';
    }
}

// Valor informativo que no se puede editar (por ejemplo, el código generado)
function campo_solo_lectura(string $etiqueta, string $valor): void
{
    echo '<label>' . h($etiqueta) . '<input value="' . h($valor) . '" readonly class="solo-lectura" tabindex="-1"></label>';
}

// Buscador por código, nombre o categoría (GET, se puede compartir el enlace)
function buscador(string $q): void
{
    echo '<form method="get" action="index.php" class="buscador">'
       . '<input type="search" name="q" value="' . h($q) . '" placeholder="Buscar por código, nombre o categoría">'
       . '<button type="submit" class="boton">Buscar</button>';
    if ($q !== '') {
        echo '<a class="boton-sec" href="index.php">Limpiar</a>';
    }
    echo '</form>';
}

// Cantidad con aviso visual de stock bajo
function cantidad_stock(int $cantidad): string
{
    $html = (string) $cantidad;
    if ($cantidad < STOCK_MINIMO) {
        $html .= ' <span class="etiqueta alerta-stock">Stock bajo</span>';
    }
    return $html;
}

function botones_formulario(string $textoGuardar = 'Guardar', string $volver = 'index.php'): void
{
    echo '<div class="botones"><button type="submit" class="boton">' . h($textoGuardar) . '</button>'
       . '<a class="boton-sec" href="' . h($volver) . '">Cancelar</a></div>';
}

// Botón eliminar con confirmación (se envía por POST)
function boton_eliminar(int $id, string $nombre): void
{
    $confirmacion = '¿Seguro que desea eliminar «' . $nombre . '»? Esta acción no se puede deshacer.';
    echo '<form method="post" action="delete.php" onsubmit="return confirm(this.dataset.confirmar);"'
       . ' data-confirmar="' . h($confirmacion) . '">'
       . '<input type="hidden" name="id" value="' . $id . '">'
       . '<button type="submit" class="peligro">Eliminar</button></form>';
}
