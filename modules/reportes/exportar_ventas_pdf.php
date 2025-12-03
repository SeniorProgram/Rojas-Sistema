<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../dompdf/autoload.inc.php';
use Dompdf\Dompdf;

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_ventas')) { exit; }

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$id_proveedor = isset($_GET['id_proveedor']) ? intval($_GET['id_proveedor']) : 0;
$id_categoria = isset($_GET['id_categoria']) ? intval($_GET['id_categoria']) : 0;
$id_marca = isset($_GET['id_marca']) ? intval($_GET['id_marca']) : 0;

$conds = [];
$params = [$fecha_inicio, $fecha_fin];
$types = 'ss';
if ($id_proveedor > 0) { $conds[] = 'p.id_proveedor = ?'; $params[] = $id_proveedor; $types .= 'i'; }
if ($id_categoria > 0) { $conds[] = 'p.id_categoria = ?'; $params[] = $id_categoria; $types .= 'i'; }
if ($id_marca > 0) { $conds[] = 'p.id_marca = ?'; $params[] = $id_marca; $types .= 'i'; }
$where = '';
if (!empty($conds)) { $where = ' AND ' . implode(' AND ', $conds); }

$sql_resumen = "SELECT COUNT(DISTINCT v.id_venta) as num_ventas, \
                        SUM((dv.cantidad * dv.precio_unitario) - dv.descuento) as total_ingresos \
                 FROM ventas v \
                 JOIN detalle_ventas dv ON dv.id_venta = v.id_venta \
                 JOIN productos p ON p.id_producto = dv.id_producto \
                 WHERE v.estado = 'completada' AND DATE(v.fecha_venta) BETWEEN ? AND ? $where";
$stmt = $conexion->prepare($sql_resumen);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$resumen = $stmt->get_result()->fetch_assoc();

$sql_top = "SELECT p.nombre, SUM(dv.cantidad) as total_cantidad \
            FROM ventas v \
            JOIN detalle_ventas dv ON dv.id_venta = v.id_venta \
            JOIN productos p ON p.id_producto = dv.id_producto \
            WHERE v.estado = 'completada' AND DATE(v.fecha_venta) BETWEEN ? AND ? $where \
            GROUP BY p.nombre \
            ORDER BY total_cantidad DESC \
            LIMIT 5";
$stmt_top = $conexion->prepare($sql_top);
$stmt_top->bind_param($types, ...$params);
$stmt_top->execute();
$top_productos = $stmt_top->get_result();

$html = '<h1>Reporte de Ventas</h1>';
$html .= '<p>Periodo: ' . $fecha_inicio . ' al ' . $fecha_fin . '</p>';
$html .= '<h2>Resumen General</h2>';
$html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
$html .= '<tr><td>Total de Ingresos</td><td>' . getMoneda() . number_format($resumen['total_ingresos'] ?? 0, 2) . '</td></tr>';
$html .= '<tr><td>Numero de Ventas</td><td>' . $resumen['num_ventas'] ?? 0 . '</td></tr>';
$html .= '</table>';
$html .= '<h2>Top 5 Productos Mas Vendidos</h2>';
$html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
$html .= '<tr><th>Producto</th><th>Cantidad Vendida</th></tr>';
while($p = $top_productos->fetch_assoc()){
    $html .= '<tr><td>' . htmlspecialchars($p['nombre']) . '</td><td>' . $p['total_cantidad'] . '</td></tr>';
}
$html .= '</table>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("reporte_ventas_" . date('Y-m-d') . ".pdf", ["Attachment" => true]);
