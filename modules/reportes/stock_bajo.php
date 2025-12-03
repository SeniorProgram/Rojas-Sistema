<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('reportes_ver_stock_bajo')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$dias = isset($_GET['dias']) ? max(1, intval($_GET['dias'])) : 30;
$has_deleted = $conexion->query("SHOW COLUMNS FROM productos LIKE 'deleted_at'");
$deleted_cond = ($has_deleted && $has_deleted->num_rows>0) ? "AND deleted_at IS NULL" : "";

// Bajo stock
$sql_bajo = "SELECT nombre, stock_actual, stock_minimo 
             FROM productos 
             WHERE activo = 1 $deleted_cond AND stock_actual <= stock_minimo 
             ORDER BY stock_actual ASC";
$productos_bajo = $conexion->query($sql_bajo);

// Próximos a vencer
$has_fecha = $conexion->query("SHOW COLUMNS FROM productos LIKE 'fecha_vencimiento'");
$vencimientos = null;
if ($has_fecha && $has_fecha->num_rows > 0) {
    $stmt = $conexion->prepare("SELECT sku, nombre, fecha_vencimiento, stock_actual 
                                FROM productos 
                                WHERE activo=1 $deleted_cond AND fecha_vencimiento IS NOT NULL 
                                  AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                                ORDER BY fecha_vencimiento ASC");
    $stmt->bind_param("i", $dias);
    $stmt->execute();
    $vencimientos = $stmt->get_result();
    $stmt->close();
}
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mt-4"><i class="fas fa-bell text-danger"></i> Alertas</h1>
        <a href="/mi_sistema/index.php" class="btn btn-secondary">Volver al Dashboard</a>
    </div>

    <form method="GET" class="row g-3 align-items-end mt-3">
        <div class="col-md-3">
            <label class="form-label">Días por delante (vencimientos)</label>
            <input type="number" name="dias" class="form-control" value="<?php echo $dias; ?>" min="1">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </form>

    <div class="row mt-4 g-3">
        <div class="col-xl-6">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4><i class="fas fa-exclamation-triangle text-warning me-2"></i> Productos con Bajo Stock</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Producto</th>
                                    <th>Stock Actual</th>
                                    <th>Stock Mínimo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($productos_bajo && $productos_bajo->num_rows > 0): ?>
                                    <?php while($p = $productos_bajo->fetch_assoc()): ?>
                                        <tr class="table-danger">
                                            <td><?php echo htmlspecialchars($p['nombre']); ?></td>
                                            <td><strong><?php echo $p['stock_actual']; ?></strong></td>
                                            <td><?php echo $p['stock_minimo']; ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center">No hay productos con bajo stock.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card shadow-sm">
                <div class="card-header">
                    <h4><i class="fas fa-hourglass-half text-danger me-2"></i> Productos Próximos a Vencer</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>SKU</th>
                                    <th>Producto</th>
                                    <th>Vencimiento</th>
                                    <th>Días</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($vencimientos && $vencimientos->num_rows > 0): ?>
                                    <?php while($v = $vencimientos->fetch_assoc()): ?>
                                        <?php 
                                            $hoy = new DateTime('today');
                                            $f = DateTime::createFromFormat('Y-m-d', $v['fecha_vencimiento']);
                                            $dias_rest = $f ? (int)$hoy->diff($f)->format('%r%a') : null;
                                        ?>
                                        <tr class="<?php echo ($dias_rest !== null && $dias_rest <= 7) ? 'table-warning' : ''; ?>">
                                            <td><?php echo htmlspecialchars($v['sku']); ?></td>
                                            <td><?php echo htmlspecialchars($v['nombre']); ?></td>
                                            <td><?php echo htmlspecialchars($v['fecha_vencimiento']); ?></td>
                                            <td class="text-end"><?php echo ($dias_rest !== null) ? $dias_rest : '—'; ?></td>
                                            <td class="text-end"><?php echo number_format($v['stock_actual'], 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center">No hay productos próximos a vencer en <?php echo $dias; ?> días.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
