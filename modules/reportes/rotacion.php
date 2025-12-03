<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_inventario')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$desde = $_GET['desde'] ?? date('Y-m-d', strtotime('-30 days'));
$hasta = $_GET['hasta'] ?? date('Y-m-d');

// Productos base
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

// Ventas por producto en el rango
$stmt_ventas = $conexion->prepare("SELECT dv.id_producto, SUM(dv.cantidad) as ventas_qty
                                   FROM detalle_ventas dv
                                   JOIN ventas v ON v.id_venta = dv.id_venta
                                   WHERE v.estado = 'completada' AND DATE(v.fecha_venta) BETWEEN ? AND ?
                                   GROUP BY dv.id_producto");
$stmt_ventas->bind_param('ss', $desde, $hasta);
$stmt_ventas->execute();
$res_ventas = $stmt_ventas->get_result();
while($row = $res_ventas->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) {
        $productos[$pid]['ventas_qty'] = (float)$row['ventas_qty'];
    }
}
$stmt_ventas->close();

// Neto de movimientos para estimar stock inicial del periodo
$stmt_mov = $conexion->prepare("SELECT id_producto,
                                      SUM(CASE WHEN tipo_movimiento IN ('compra','ajuste_positivo','devolucion') THEN cantidad ELSE -cantidad END) AS neto
                               FROM movimientos_inventario
                               WHERE DATE(fecha) BETWEEN ? AND ?
                               GROUP BY id_producto");
$stmt_mov->bind_param('ss', $desde, $hasta);
$stmt_mov->execute();
$res_mov = $stmt_mov->get_result();
while($row = $res_mov->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) {
        $productos[$pid]['neto_mov'] = (float)($row['neto'] ?? 0);
    }
}
$stmt_mov->close();

// Conteo de movimientos para frecuencia de actualización
$stmt_movc = $conexion->prepare("SELECT id_producto, COUNT(*) AS movimientos
                                 FROM movimientos_inventario
                                 WHERE DATE(fecha) BETWEEN ? AND ?
                                 GROUP BY id_producto");
$stmt_movc->bind_param('ss', $desde, $hasta);
$stmt_movc->execute();
$res_movc = $stmt_movc->get_result();
while($row = $res_movc->fetch_assoc()) {
    $pid = (int)$row['id_producto'];
    if (isset($productos[$pid])) {
        $productos[$pid]['mov_count'] = (int)$row['movimientos'];
    }
}
$stmt_movc->close();

// Calcular métricas
$dias_periodo = max(1, (int)((strtotime($hasta) - strtotime($desde)) / 86400) + 1);
$metricas = [];
$sum_avg_inv_val = 0.0; // para DSI global
$sum_cogs_est = 0.0;    // para DSI y rotación global basadas en costo
$sum_stock_prom = 0.0;  // para rotación por unidades
$sum_ventas_qty = 0.0;
$sum_movimientos = 0;
foreach ($productos as $pid => $p) {
    $stock_fin = max(0.0, (float)$p['stock_fin']);
    $stock_ini = max(0.0, $stock_fin - (float)$p['neto_mov']);
    $stock_prom = max(0.0, ($stock_ini + $stock_fin) / 2.0);
    $ventas_qty = (float)$p['ventas_qty'];
    $rotacion = ($stock_prom > 0) ? ($ventas_qty / $stock_prom) : 0.0;
    $consumo_diario = ($dias_periodo > 0) ? ($ventas_qty / $dias_periodo) : 0.0;
    $cobertura_dias = ($consumo_diario > 0) ? ($stock_fin / $consumo_diario) : null;
    $movimientos = (int)$p['mov_count'];
    $frecuencia_dia = $movimientos > 0 ? ($movimientos / $dias_periodo) : 0.0;

    // DSI (Days Sales of Inventory) aproximado por producto
    $avg_inv_val = $stock_prom * (float)$p['precio_compra'];
    $cogs_est = $ventas_qty * (float)$p['precio_compra'];
    $dsi = ($cogs_est > 0) ? (($avg_inv_val / $cogs_est) * $dias_periodo) : null;

    // Acumulados globales
    $sum_avg_inv_val += $avg_inv_val;
    $sum_cogs_est += $cogs_est;
    $sum_stock_prom += $stock_prom;
    $sum_ventas_qty += $ventas_qty;
    $sum_movimientos += $movimientos;

    $metricas[] = [
        'id' => $pid,
        'nombre' => $p['nombre'],
        'ventas_qty' => $ventas_qty,
        'stock_ini' => $stock_ini,
        'stock_fin' => $stock_fin,
        'stock_prom' => $stock_prom,
        'rotacion' => $rotacion,
        'cobertura_dias' => $cobertura_dias,
        'movimientos' => $movimientos,
        'frecuencia_dia' => $frecuencia_dia,
        'dsi' => $dsi,
    ];
}

// Ordenar por mayor rotación
usort($metricas, function($a, $b){ return ($b['rotacion'] <=> $a['rotacion']); });

// Indicadores globales
$freq_actualizacion = $sum_movimientos > 0 ? ($sum_movimientos / $dias_periodo) : 0.0; // movimientos por día (total)
$dsi_global = ($sum_cogs_est > 0) ? (($sum_avg_inv_val / $sum_cogs_est) * $dias_periodo) : null;
$rotacion_global_unidades = ($sum_stock_prom > 0) ? ($sum_ventas_qty / $sum_stock_prom) : 0.0;
?>

<style>
:root { --color-primary: #0ea5e9; --color-accent: #0369a1; }
.page-header{background:linear-gradient(135deg,var(--color-primary),var(--color-accent));color:#fff;padding:2rem;margin-bottom:2rem}
.page-title{font-size:1.8rem;font-weight:800;display:flex;align-items:center;gap:.75rem}
.stat-card{border-radius:14px;padding:1.25rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 16px rgba(2,6,23,.08);background:#fff}
.stat-card .stat-number{font-size:1.8rem;font-weight:800}
.stat-card .stat-label{color:#64748b}
.toolbar{margin:1rem 0}
.btn-primary-custom{background:#0ea5e9;color:#fff;border:none;border-radius:8px;padding:.6rem 1rem}
.table-card{background:#fff;border-radius:14px;box-shadow:0 4px 16px rgba(2,6,23,.08);padding:1rem}
</style>

<div class="container-fluid" style="padding:1.5rem">
    <div class="page-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title"><i class="fas fa-sync-alt"></i> Rotación de Inventario</h1>
                    <p>Indicadores clave de desempeño del inventario</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="index.php" class="btn btn-light">Volver</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4 mt-3">
        <div class="card-body">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="desde" class="form-label">Desde</label>
                    <input type="date" name="desde" id="desde" class="form-control" value="<?php echo htmlspecialchars($desde); ?>">
                </div>
                <div class="col-md-5">
                    <label for="hasta" class="form-label">Hasta</label>
                    <input type="date" name="hasta" id="hasta" class="form-control" value="<?php echo htmlspecialchars($hasta); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Calcular</button>
                </div>
            </form>
            <small class="text-muted d-block mt-2">La rotación se calcula como Ventas del período / Stock promedio del período. El stock inicial se estima con los movimientos registrados.</small>
            <div class="mt-3 d-flex flex-wrap gap-2">
                <button onclick="window.print();" class="btn btn-info text-white"><i class="fas fa-print"></i> Imprimir</button>
                <a href="exportar_rotacion_excel.php?desde=<?php echo htmlspecialchars($desde); ?>&hasta=<?php echo htmlspecialchars($hasta); ?>" class="btn btn-success"><i class="fas fa-file-excel"></i> Exportar a Excel</a>
                <a href="exportar_rotacion_pdf.php?desde=<?php echo htmlspecialchars($desde); ?>&hasta=<?php echo htmlspecialchars($hasta); ?>" class="btn btn-danger"><i class="fas fa-file-pdf"></i> Exportar a PDF</a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-4 col-md-6"><div class="stat-card"><div><div class="stat-number"><?php echo number_format($freq_actualizacion, 2); ?></div><div class="stat-label">Movimientos por día</div></div><div class="stat-icon"><i class="fas fa-exchange-alt"></i></div></div></div>
        <div class="col-xl-4 col-md-6"><div class="stat-card"><div><div class="stat-number"><?php echo ($dsi_global !== null) ? number_format($dsi_global, 1) : '—'; ?></div><div class="stat-label">Permanencia promedio (días)</div></div><div class="stat-icon"><i class="fas fa-clock"></i></div></div></div>
        <div class="col-xl-4 col-md-6"><div class="stat-card"><div><div class="stat-number"><?php echo number_format($rotacion_global_unidades, 2); ?></div><div class="stat-label">Rotación en el período</div></div><div class="stat-icon"><i class="fas fa-sync"></i></div></div></div>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-custom table-hover">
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
                        <?php if (!empty($metricas)): ?>
                            <?php foreach ($metricas as $m): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['nombre']); ?></td>
                                    <td><?php echo number_format($m['ventas_qty'], 2); ?></td>
                                    <td><?php echo number_format($m['stock_ini'], 2); ?></td>
                                    <td><?php echo number_format($m['stock_fin'], 2); ?></td>
                                    <td><?php echo number_format($m['stock_prom'], 2); ?></td>
                                    <td><strong><?php echo number_format($m['rotacion'], 2); ?></strong></td>
                                    <td><?php echo ($m['cobertura_dias'] !== null) ? number_format($m['cobertura_dias'], 1) : '—'; ?></td>
                                    <td><?php echo (int)$m['movimientos']; ?></td>
                                    <td><?php echo number_format($m['frecuencia_dia'], 2); ?></td>
                                    <td><?php echo ($m['dsi'] !== null) ? number_format($m['dsi'], 1) : '—'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="10" class="text-center">No hay datos para el período seleccionado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
