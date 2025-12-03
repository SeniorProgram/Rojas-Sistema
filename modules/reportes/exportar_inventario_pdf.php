<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) { exit; }
$id_proveedor = isset($_GET['id_proveedor']) ? intval($_GET['id_proveedor']) : 0;
$id_categoria = isset($_GET['id_categoria']) ? intval($_GET['id_categoria']) : 0;
$id_marca = isset($_GET['id_marca']) ? intval($_GET['id_marca']) : 0;
$stock = isset($_GET['stock']) ? $_GET['stock'] : 'todos';

$conds = [];
$params = [];
$types = '';
if ($id_proveedor > 0) { $conds[] = 'p.id_proveedor = ?'; $params[] = $id_proveedor; $types .= 'i'; }
if ($id_categoria > 0) { $conds[] = 'p.id_categoria = ?'; $params[] = $id_categoria; $types .= 'i'; }
// Verificar existencia de tabla marcas
$hasMarcasTbl = $conexion->query("SHOW TABLES LIKE 'marcas'");
$marcasDisponible = $hasMarcasTbl && $hasMarcasTbl->num_rows > 0;
if ($id_marca > 0 && $marcasDisponible) { $conds[] = 'p.id_marca = ?'; $params[] = $id_marca; $types .= 'i'; }
if ($stock === 'bajo') { $conds[] = 'p.stock_actual <= p.stock_minimo'; }
if ($stock === 'sin') { $conds[] = 'p.stock_actual = 0'; }

$where = 'WHERE p.activo = 1';
if (!empty($conds)) { $where .= ' AND ' . implode(' AND ', $conds); }

$selectMarca = $marcasDisponible ? "m.nombre_marca" : "NULL AS nombre_marca";
$joinMarca = $marcasDisponible ? "LEFT JOIN marcas m ON p.id_marca = m.id_marca" : "";
$sql = "SELECT p.sku, p.nombre, p.stock_actual, p.stock_minimo, p.precio_compra, p.precio_venta, 
                pr.nombre_proveedor, c.nombre AS categoria, $selectMarca 
        FROM productos p 
        LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor 
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria 
        $joinMarca 
        $where 
        ORDER BY p.nombre ASC";
$stmt = $conexion->prepare($sql);
if ($stmt && !empty($params)) { $stmt->bind_param($types, ...$params); }
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conexion->query($sql);
}

$valor_total = 0;
$empresa = getConfig('nombre_tienda') ?: 'Mi Empresa';
$fecha = date('Y-m-d H:i');
// Seleccionar logo según disponibilidad de extensiones
$hasGd = extension_loaded('gd');
$logoLocalPng = __DIR__ . '/../../image/logo.png';
$logoLocalJpg = __DIR__ . '/../../image/logo.jpg';
$logoUrl = '';
if ($hasGd && file_exists($logoLocalPng)) {
    $logoUrl = 'http://localhost/mi_sistema/image/logo.png';
} elseif (file_exists($logoLocalJpg)) {
    $logoUrl = 'http://localhost/mi_sistema/image/logo.jpg';
}

$provName = 'Todos';
if ($id_proveedor > 0) {
    $sp = $conexion->prepare('SELECT nombre_proveedor FROM proveedores WHERE id_proveedor = ?');
    $sp->bind_param('i', $id_proveedor);
    $sp->execute();
    $provName = ($sp->get_result()->fetch_assoc()['nombre_proveedor'] ?? 'Proveedor');
}
$catName = 'Todas';
if ($id_categoria > 0) {
    $sc = $conexion->prepare('SELECT nombre FROM categorias WHERE id_categoria = ?');
    $sc->bind_param('i', $id_categoria);
    $sc->execute();
    $catName = ($sc->get_result()->fetch_assoc()['nombre'] ?? 'Categoría');
}
$marcaName = 'Todas';
if ($id_marca > 0 && $marcasDisponible) {
    $sm = $conexion->prepare('SELECT nombre_marca FROM marcas WHERE id_marca = ?');
    $sm->bind_param('i', $id_marca);
    $sm->execute();
    $marcaName = ($sm->get_result()->fetch_assoc()['nombre_marca'] ?? 'Marca');
}
$stockLabel = ($stock === 'bajo') ? 'Bajo stock (≤ mínimo)' : (($stock === 'sin') ? 'Sin stock (0)' : 'Todos');

$html = '<html><head><meta charset="utf-8"><style>
    body { font-family: DejaVu Sans, sans-serif; color: #222; }
    .header { display: flex; align-items: center; border-bottom: 2px solid #444; padding-bottom: 10px; margin-bottom: 12px; }
    .header img { height: 48px; margin-right: 12px; }
    .title { font-size: 20px; font-weight: 700; }
    .subtitle { color: #666; font-size: 12px; }
    .filters { background: #f7f7f7; border: 1px solid #ddd; padding: 8px; margin: 10px 0 14px 0; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    thead th { background: #f0f0f0; border: 1px solid #ccc; padding: 6px; text-align: left; }
    tbody td { border: 1px solid #ddd; padding: 6px; }
    tbody tr:nth-child(even) { background: #fafafa; }
    td.num { text-align: right; }
    .total { margin-top: 8px; font-weight: 600; }
  </style></head><body>';

$html .= '<div class="header">';
if ($logoUrl !== '') {
    $html .= '<img src="' . htmlspecialchars($logoUrl) . '" alt="Logo">';
}
$html .= '<div><div class="title">' . htmlspecialchars($empresa) . '</div><div class="subtitle">Reporte de Inventario · ' . $fecha . '</div></div>';
$html .= '</div>';

$html .= '<div class="filters">Proveedor: ' . htmlspecialchars($provName) . ' · Categoría: ' . htmlspecialchars($catName) . ' · Marca: ' . htmlspecialchars($marcaName) . ' · Stock: ' . htmlspecialchars($stockLabel) . '</div>';

$html .= '<table><thead><tr><th>SKU</th><th>Producto</th><th>Proveedor</th><th>Categoría</th><th>Marca</th><th>Stock</th><th>Mínimo</th><th>Costo</th><th>Venta</th></tr></thead><tbody>';
if ($result && $result->num_rows > 0) {
    while($p = $result->fetch_assoc()){
        $valor_total += floatval($p['stock_actual']) * floatval($p['precio_compra']);
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($p['sku']) . '</td>';
        $html .= '<td>' . htmlspecialchars($p['nombre']) . '</td>';
        $html .= '<td>' . htmlspecialchars($p['nombre_proveedor'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($p['categoria'] ?? '') . '</td>';
        $html .= '<td>' . htmlspecialchars($p['nombre_marca'] ?? '') . '</td>';
        $html .= '<td class="num">' . $p['stock_actual'] . '</td>';
        $html .= '<td class="num">' . $p['stock_minimo'] . '</td>';
        $html .= '<td class="num">' . getMoneda() . number_format($p['precio_compra'], 2) . '</td>';
        $html .= '<td class="num">' . getMoneda() . number_format($p['precio_venta'], 2) . '</td>';
        $html .= '</tr>';
    }
} else {
    $html .= '<tr><td colspan="9">No hay productos.</td></tr>';
}
$html .= '</tbody></table>';
$html .= '<div class="total">Valor Total del Inventario: ' . getMoneda() . number_format($valor_total, 2) . '</div>';
$html .= '</body></html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("reporte_inventario_" . date('Y-m-d') . ".pdf", ["Attachment" => true]);
?>
