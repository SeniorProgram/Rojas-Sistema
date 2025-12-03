<?php
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) { exit; }

$desde = $_GET['desde'] ?? date('Y-m-d', strtotime('-30 days'));
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$productos = [];
$res_prod = $conexion->query("SELECT id_producto, nombre, stock, precio_compra FROM productos WHERE activo=1 ORDER BY nombre ASC");
if ($res_prod) {
    while($p = $res_prod->fetch_assoc()) {
        $productos[(int)$p['id_producto']] = [
            'id' => (int)$p['id_producto'],
            'nombre' => $p['nombre'],
            'stock_fin' => (float)$p['stock'],
            'precio_compra' => (float)$p['precio_compra'],
            'ventas_qty' => 0,
            'neto_mov' => 0,
            'mov_count' => 0,
        ];
    }
}

$stmt_ventas = $conexion->prepare("SELECT dv.id_producto, SUM(dv.cantidad) as ventas_qty FROM detalle_ventas dv JOIN ventas v ON v.id_venta = dv.id_venta WHERE v.estado = 'completada' AND DATE(v.fecha_venta) BETWEEN ? AND ? GROUP BY dv.id_producto");
$stmt_ventas->bind_param('ss', $desde, $hasta);
$stmt_ventas->execute();
$res_ventas = $stmt_ventas->get_result();
while($row = $res_ventas->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) { $productos[$pid]['ventas_qty'] = (float)$row['ventas_qty']; }
}
$stmt_ventas->close();

$stmt_mov = $conexion->prepare("SELECT id_producto, SUM(CASE WHEN tipo_movimiento IN ('compra','ajuste_positivo','devolucion') THEN cantidad ELSE -cantidad END) AS neto FROM movimientos_inventario WHERE DATE(fecha) BETWEEN ? AND ? GROUP BY id_producto");
$stmt_mov->bind_param('ss', $desde, $hasta);
$stmt_mov->execute();
$res_mov = $stmt_mov->get_result();
while($row = $res_mov->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) { $productos[$pid]['neto_mov'] = (float)($row['neto'] ?? 0); }
}
$stmt_mov->close();

$stmt_movc = $conexion->prepare("SELECT id_producto, COUNT(*) AS movimientos FROM movimientos_inventario WHERE DATE(fecha) BETWEEN ? AND ? GROUP BY id_producto");
$stmt_movc->bind_param('ss', $desde, $hasta);
$stmt_movc->execute();
$res_movc = $stmt_movc->get_result();
while($row = $res_movc->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) { $productos[$pid]['mov_count'] = (int)$row['movimientos']; }
}
$stmt_movc->close();

$dias_periodo = max(1, (int)((strtotime($hasta) - strtotime($desde)) / 86400) + 1);
$metricas = [];
foreach ($productos as $p) {
    $stock_fin = max(0.0, (float)$p['stock_fin']);
    $stock_ini = max(0.0, $stock_fin - (float)$p['neto_mov']);
    $stock_prom = max(0.0, ($stock_ini + $stock_fin) / 2.0);
    $ventas_qty = (float)$p['ventas_qty'];
    $rotacion = ($stock_prom > 0) ? ($ventas_qty / $stock_prom) : 0.0;
    $consumo_diario = ($dias_periodo > 0) ? ($ventas_qty / $dias_periodo) : 0.0;
    $cobertura_dias = ($consumo_diario > 0) ? ($stock_fin / $consumo_diario) : null;
    $frecuencia_dia = $p['mov_count'] > 0 ? ($p['mov_count'] / $dias_periodo) : 0.0;
    $avg_inv_val = $stock_prom * (float)$p['precio_compra'];
    $cogs_est = $ventas_qty * (float)$p['precio_compra'];
    $dsi = ($cogs_est > 0) ? (($avg_inv_val / $cogs_est) * $dias_periodo) : null;
    $metricas[] = [
        'nombre' => $p['nombre'],
        'ventas_qty' => $ventas_qty,
        'stock_ini' => $stock_ini,
        'stock_fin' => $stock_fin,
        'stock_prom' => $stock_prom,
        'rotacion' => $rotacion,
        'cobertura_dias' => $cobertura_dias,
        'movimientos' => (int)$p['mov_count'],
        'frecuencia_dia' => $frecuencia_dia,
        'dsi' => $dsi,
    ];
}

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=reporte_rotacion_" . date('Y-m-d') . ".xls");
?>
<h3>Rotación de Inventario (<?php echo $desde . " al " . $hasta; ?>)</h3>
<table border="1">
    <thead>
        <tr>
            <th>Producto</th>
            <th>Ventas (Unid.)</th>
            <th>Stock Inicial</th>
            <th>Stock Final</th>
            <th>Stock Promedio</th>
            <th>Rotación</th>
            <th>Cobertura (días)</th>
            <th>Movimientos</th>
            <th>Frecuencia/día</th>
            <th>DSI (días)</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($metricas)): foreach ($metricas as $m): ?>
            <tr>
                <td><?php echo htmlspecialchars($m['nombre']); ?></td>
                <td><?php echo number_format($m['ventas_qty'], 2); ?></td>
                <td><?php echo number_format($m['stock_ini'], 2); ?></td>
                <td><?php echo number_format($m['stock_fin'], 2); ?></td>
                <td><?php echo number_format($m['stock_prom'], 2); ?></td>
                <td><?php echo number_format($m['rotacion'], 2); ?></td>
                <td><?php echo ($m['cobertura_dias'] !== null) ? number_format($m['cobertura_dias'], 1) : '—'; ?></td>
                <td><?php echo (int)$m['movimientos']; ?></td>
                <td><?php echo number_format($m['frecuencia_dia'], 2); ?></td>
                <td><?php echo ($m['dsi'] !== null) ? number_format($m['dsi'], 1) : '—'; ?></td>
            </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="10">No hay datos para el período seleccionado.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

