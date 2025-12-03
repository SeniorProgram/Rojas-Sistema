<?php
require_once __DIR__ . '/../../config/database.php';

if (isset($_GET['ajax']) && $_GET['ajax'] === 'ver_detalle' && isset($_GET['id'])) {
    if (!isset($_SESSION['id_usuario']) || !tienePermiso('compras_ver_lista')) {
        http_response_code(403);
        exit;
    }
    header('Content-Type: application/json');
    $id = (int)$_GET['id'];
    $stmt_c = $conexion->prepare("SELECT c.*, p.nombre_proveedor, u.nombre_completo FROM compras c LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario WHERE c.id_compra = ?");
    $stmt_c->bind_param("i", $id);
    $stmt_c->execute();
    $compra = $stmt_c->get_result()->fetch_assoc();
    $stmt_c->close();
    $stmt_d = $conexion->prepare("SELECT d.*, pr.nombre, pr.sku, (d.cantidad * d.costo_unitario) AS subtotal FROM detalle_compras d INNER JOIN productos pr ON d.id_producto = pr.id_producto WHERE d.id_compra = ?");
    $stmt_d->bind_param("i", $id);
    $stmt_d->execute();
    $res_d = $stmt_d->get_result();
    $detalle = [];
    while ($row = $res_d->fetch_assoc()) { $detalle[] = $row; }
    $stmt_d->close();
    echo json_encode(['compra' => $compra, 'detalle' => $detalle]);
    exit;
}

require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('compras_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Asegurar que el estado soporte aprobar/denegar en BD
$col = $conexion->query("SHOW COLUMNS FROM compras LIKE 'estado'");
if ($col && $row = $col->fetch_assoc()) {
    $type = $row['Type'] ?? '';
    if (strpos($type, 'aprobada') === false || strpos($type, 'denegada') === false) {
        $conexion->query("ALTER TABLE compras MODIFY COLUMN estado ENUM('solicitada','aprobada','denegada','recibida','pagada') NOT NULL DEFAULT 'solicitada'");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cambiar_estado') {
    $id_compra = isset($_POST['id_compra']) ? (int)$_POST['id_compra'] : 0;
    $nuevo_estado = isset($_POST['nuevo_estado']) ? trim($_POST['nuevo_estado']) : '';
    if ($id_compra > 0 && in_array($nuevo_estado, ['aprobada','denegada'])) {
        if (!tienePermiso('compras_recibir')) { $_SESSION['mensaje'] = 'Sin permisos para gestionar órdenes.'; $_SESSION['mensaje_tipo'] = 'danger'; redirigir('index.php'); }
        if ($nuevo_estado === 'denegada') {
            $stmt = $conexion->prepare("UPDATE compras SET estado='denegada' WHERE id_compra=? AND estado='solicitada'");
            $stmt->bind_param("i", $id_compra);
            if ($stmt->execute()) { $_SESSION['mensaje'] = 'Orden actualizada a Denegada.'; $_SESSION['mensaje_tipo'] = 'success'; }
            else { $_SESSION['mensaje'] = 'No se pudo actualizar la orden.'; $_SESSION['mensaje_tipo'] = 'danger'; }
            redirigir('index.php');
        } else {
            $conexion->begin_transaction();
            try {
                $stmt_detalles = $conexion->prepare("SELECT id_producto, cantidad FROM detalle_compras WHERE id_compra = ?");
                $stmt_detalles->bind_param("i", $id_compra);
                $stmt_detalles->execute();
                $detalles = $stmt_detalles->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt_detalles->close();

                if (empty($detalles)) { throw new Exception('No se encontraron detalles para esta compra.'); }

                foreach ($detalles as $detalle) {
                    $id_producto = (int)$detalle['id_producto'];
                    $cantidad = (int)$detalle['cantidad'];

                    $stmt_stock = $conexion->prepare("SELECT stock_actual FROM productos WHERE id_producto = ? FOR UPDATE");
                    $stmt_stock->bind_param("i", $id_producto);
                    $stmt_stock->execute();
                    $row = $stmt_stock->get_result()->fetch_assoc();
                    $stmt_stock->close();
                    if (!$row) { throw new Exception('Producto no encontrado: '.$id_producto); }
                    $stock_anterior = (int)$row['stock_actual'];
                    $stock_nuevo = $stock_anterior + $cantidad;

                    $stmt_kardex = $conexion->prepare("INSERT INTO movimientos_inventario (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, fecha, id_usuario, referencia_id) VALUES (?, 'compra', ?, ?, ?, NOW(), ?, ?)");
                    $stmt_kardex->bind_param("iiiiii", $id_producto, $cantidad, $stock_anterior, $stock_nuevo, $_SESSION['id_usuario'], $id_compra);
                    $stmt_kardex->execute();
                    $stmt_kardex->close();

                    $stmt_upd = $conexion->prepare("UPDATE productos SET stock_actual = ?, updated_at = NOW(), updated_by = ? WHERE id_producto = ?");
                    $stmt_upd->bind_param("dii", $stock_nuevo, $_SESSION['id_usuario'], $id_producto);
                    $stmt_upd->execute();
                    $stmt_upd->close();
                }

                $stmt_compra = $conexion->prepare("UPDATE compras SET estado = 'aprobada', fecha_recepcion = CURRENT_TIMESTAMP WHERE id_compra = ?");
                $stmt_compra->bind_param("i", $id_compra);
                $stmt_compra->execute();
                $stmt_compra->close();

                $conexion->commit();
                $_SESSION['mensaje'] = 'Compra aprobada y registrada como ingreso (tipo: compra).';
                $_SESSION['mensaje_tipo'] = 'success';
            } catch (Exception $e) {
                $conexion->rollback();
                $_SESSION['mensaje'] = 'Error al registrar ingreso: '.$e->getMessage();
                $_SESSION['mensaje_tipo'] = 'danger';
            }
            redirigir('index.php');
        }
    }
}

$resultado_pendientes = $conexion->query("SELECT c.*, p.nombre_proveedor FROM compras c LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor WHERE c.estado='solicitada' ORDER BY c.fecha_compra DESC");
$resultado_aprobadas = $conexion->query("SELECT c.*, p.nombre_proveedor FROM compras c LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor WHERE c.estado='aprobada' ORDER BY c.fecha_compra DESC");
$resultado_denegadas = $conexion->query("SELECT c.*, p.nombre_proveedor FROM compras c LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor WHERE c.estado='denegada' ORDER BY c.fecha_compra DESC");

$c_solicitadas = $conexion->query("SELECT COUNT(*) t FROM compras WHERE estado='solicitada'")->fetch_assoc()['t'] ?? 0;
$c_aprobadas = $conexion->query("SELECT COUNT(*) t FROM compras WHERE estado='aprobada'")->fetch_assoc()['t'] ?? 0;
$c_recibidas = $conexion->query("SELECT COUNT(*) t FROM compras WHERE estado='recibida'")->fetch_assoc()['t'] ?? 0;
$c_denegadas = $conexion->query("SELECT COUNT(*) t FROM compras WHERE estado='denegada'")->fetch_assoc()['t'] ?? 0;
$c_totales = $conexion->query("SELECT COUNT(*) t FROM compras")->fetch_assoc()['t'] ?? 0;
?>

<style>
:root { --color-primary: #0ea5e9; --color-accent: #0369a1; }
.page-header{background:linear-gradient(135deg,var(--color-primary),var(--color-accent));color:#fff;padding:2rem;margin-bottom:2rem}
.page-title{font-size:1.8rem;font-weight:800;display:flex;align-items:center;gap:.75rem}
.stat-card{border-radius:14px;padding:1.25rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 16px rgba(2,6,23,.08)}
.stat-card .stat-number{font-size:1.8rem;font-weight:800}
.stat-card .stat-label{color:#64748b}
.stat-card.primary .stat-icon{color:#0ea5e9}
.stat-card.success .stat-icon{color:#22c55e}
.stat-card.warning .stat-icon{color:#f59e0b}
.stat-card.danger .stat-icon{color:#ef4444}
.toolbar{margin:1rem 0}
.btn-primary-custom{background:#0ea5e9;color:#fff;border:none;border-radius:8px;padding:.6rem 1rem}
.table-card{background:#fff;border-radius:14px;box-shadow:0 4px 16px rgba(2,6,23,.08);padding:1rem}
.btn-action{border:none;border-radius:8px;padding:.35rem .55rem;margin-right:.25rem}
</style>

<div class="container-fluid" style="padding:1.5rem">
    <div class="page-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title"><i class="fas fa-shopping-cart"></i> Gestión de Compras</h1>
                    <p>Administra órdenes de compra y su estado</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6"><div class="stat-card primary"><div><div class="stat-number"><?php echo number_format($c_totales); ?></div><div class="stat-label">Órdenes Totales</div></div><div class="stat-icon"><i class="fas fa-list"></i></div></div></div>
        <div class="col-xl-3 col-md-6"><div class="stat-card warning"><div><div class="stat-number"><?php echo number_format($c_solicitadas); ?></div><div class="stat-label">Solicitadas</div></div><div class="stat-icon"><i class="fas fa-hourglass-half"></i></div></div></div>
        <div class="col-xl-3 col-md-6"><div class="stat-card success"><div><div class="stat-number"><?php echo number_format($c_aprobadas); ?></div><div class="stat-label">Aprobadas</div></div><div class="stat-icon"><i class="fas fa-check-circle"></i></div></div></div>
        <div class="col-xl-3 col-md-6"><div class="stat-card danger"><div><div class="stat-number"><?php echo number_format($c_denegadas); ?></div><div class="stat-label">Denegadas</div></div><div class="stat-icon"><i class="fas fa-times-circle"></i></div></div></div>
    </div>

    <div class="toolbar">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0"><i class="fas fa-layer-group me-2"></i>Órdenes por Estado</h5>
            <?php if (tienePermiso('compras_crear')): ?>
            <a href="crear_compra.php" class="btn-primary-custom"><i class="fas fa-plus me-2"></i>Nueva Orden de Compra</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-card">
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['mensaje_tipo']; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['mensaje']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']); ?>
        <?php endif; ?>

        <div class="toolbar"><h5 class="m-0"><i class="fas fa-hourglass-half me-2"></i>Solicitudes Pendientes</h5></div>
        <div class="table-responsive">
            <table class="table table-custom table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Proveedor</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado_pendientes && $resultado_pendientes->num_rows > 0): ?>
                        <?php while($compra = $resultado_pendientes->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $compra['id_compra']; ?></strong></td>
                            <td><?php echo htmlspecialchars($compra['nombre_proveedor'] ?? 'Sin proveedor'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></td>
                            <td><strong><?php echo getMoneda(); ?><?php echo number_format($compra['total_compra'], 2); ?></strong></td>
                            <td class="text-center">
                                <button type="button" class="btn-action btn btn-sm btn-info ver-detalle-btn" data-id="<?php echo (int)$compra['id_compra']; ?>" title="Ver Detalle"><i class="fas fa-eye"></i></button>
                                <?php if (tienePermiso('compras_recibir')): ?>
                                    <form method="POST" action="index.php" class="d-inline">
                                        <input type="hidden" name="action" value="cambiar_estado">
                                        <input type="hidden" name="id_compra" value="<?php echo (int)$compra['id_compra']; ?>">
                                        <input type="hidden" name="nuevo_estado" value="aprobada">
                                        <button type="submit" class="btn-action btn btn-sm btn-success" title="Aprobar"><i class="fas fa-thumbs-up"></i></button>
                                    </form>
                                    <form method="POST" action="index.php" class="d-inline">
                                        <input type="hidden" name="action" value="cambiar_estado">
                                        <input type="hidden" name="id_compra" value="<?php echo (int)$compra['id_compra']; ?>">
                                        <input type="hidden" name="nuevo_estado" value="denegada">
                                        <button type="submit" class="btn-action btn btn-sm btn-danger" title="Denegar"><i class="fas fa-thumbs-down"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center" style="padding:2rem;color:#64748b">No hay solicitudes pendientes.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="table-card" style="margin-top:1rem">
        <div class="toolbar"><h5 class="m-0"><i class="fas fa-check-circle me-2"></i>Solicitudes Aprobadas</h5></div>
        <div class="table-responsive">
            <table class="table table-custom table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Proveedor</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado_aprobadas && $resultado_aprobadas->num_rows > 0): ?>
                        <?php while($compra = $resultado_aprobadas->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $compra['id_compra']; ?></strong></td>
                            <td><?php echo htmlspecialchars($compra['nombre_proveedor'] ?? 'Sin proveedor'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></td>
                            <td><strong><?php echo getMoneda(); ?><?php echo number_format($compra['total_compra'], 2); ?></strong></td>
                            <td class="text-center">
                                <button type="button" class="btn-action btn btn-sm btn-info ver-detalle-btn" data-id="<?php echo (int)$compra['id_compra']; ?>" title="Ver Detalle"><i class="fas fa-eye"></i></button>
                                <?php if (tienePermiso('compras_recibir')): ?>
                                    <a href="recibir_compra.php?id=<?php echo (int)$compra['id_compra']; ?>" class="btn-action btn btn-sm btn-primary confirm-receive-btn" title="Marcar como Recibida"><i class="fas fa-check"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center" style="padding:2rem;color:#64748b">No hay solicitudes aprobadas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="table-card" style="margin-top:1rem">
        <div class="toolbar"><h5 class="m-0"><i class="fas fa-times-circle me-2"></i>Solicitudes Denegadas</h5></div>
        <div class="table-responsive">
            <table class="table table-custom table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Proveedor</th>
                        <th>Fecha</th>
                        <th>Total</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado_denegadas && $resultado_denegadas->num_rows > 0): ?>
                        <?php while($compra = $resultado_denegadas->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $compra['id_compra']; ?></strong></td>
                            <td><?php echo htmlspecialchars($compra['nombre_proveedor'] ?? 'Sin proveedor'); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></td>
                            <td><strong><?php echo getMoneda(); ?><?php echo number_format($compra['total_compra'], 2); ?></strong></td>
                            <td class="text-center">
                                <button type="button" class="btn-action btn btn-sm btn-info ver-detalle-btn" data-id="<?php echo (int)$compra['id_compra']; ?>" title="Ver Detalle"><i class="fas fa-eye"></i></button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center" style="padding:2rem;color:#64748b">No hay solicitudes denegadas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="detalleCompraModal" tabindex="-1" aria-labelledby="detalleCompraModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detalleCompraModalLabel">Detalle de Orden de Compra</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="detalleCompraContent"></div>
        </div>
    </div>
    </div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmReceiveButtons = document.querySelectorAll('.confirm-receive-btn');
    confirmReceiveButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            event.preventDefault();
            const href = this.href;
            Swal.fire({
                title: '¿Estás seguro?',
                text: 'Esta acción marcará la orden como recibida y actualizará el stock.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, recibir',
                cancelButtonText: 'Cancelar'
            }).then((result) => { if (result.isConfirmed) { window.location.href = href; } });
        });
    });

    const MONEDA = '<?php echo getMoneda(); ?>';
    const detalleButtons = document.querySelectorAll('.ver-detalle-btn');
    detalleButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const modal = new bootstrap.Modal(document.getElementById('detalleCompraModal'));
            modal.show();
            const content = document.getElementById('detalleCompraContent');
            content.innerHTML = '<div class="text-center"><div class="spinner-border"></div></div>';
            fetch(`index.php?ajax=ver_detalle&id=${id}`)
                .then(r => r.json())
                .then(data => {
                    const c = data.compra || {};
                    const d = data.detalle || [];
                    let html = '';
                    html += `<div class="row mb-3">`+
                            `<div class=\"col-6\"><strong>Compra:</strong> #${c.id_compra}</div>`+
                            `<div class=\"col-6\"><strong>Fecha:</strong> ${c.fecha_compra ? new Date(c.fecha_compra).toLocaleString('es-ES') : ''}</div>`+
                            `<div class=\"col-6\"><strong>Proveedor:</strong> ${c.nombre_proveedor || 'Sin proveedor'}</div>`+
                            `<div class=\"col-6\"><strong>Usuario:</strong> ${c.nombre_completo || ''}</div>`+
                            `<div class=\"col-6\"><strong>Estado:</strong> ${c.estado ? `<span class=\\\"badge bg-success\\\">${c.estado}</span>` : ''}</div>`+
                            `</div>`;
                    html += `<table class=\"table table-sm table-bordered\">`+
                            `<thead class=\"table-light\">`+
                            `<tr>`+
                            `<th>SKU</th>`+
                            `<th>Producto</th>`+
                            `<th class=\"text-center\">Cantidad</th>`+
                            `<th class=\"text-end\">Precio</th>`+
                            `<th class=\"text-end\">Subtotal</th>`+
                            `</tr>`+
                            `</thead>`+
                            `<tbody>`;
                    d.forEach(item => {
                        html += `<tr>`+
                                `<td>${item.sku || ''}</td>`+
                                `<td>${item.nombre || ''}</td>`+
                                `<td class=\"text-center\">${item.cantidad}</td>`+
                                `<td class=\"text-end\">${MONEDA}${parseFloat(item.costo_unitario).toFixed(2)}</td>`+
                                `<td class=\"text-end\"><strong>${MONEDA}${parseFloat(item.subtotal).toFixed(2)}</strong></td>`+
                                `</tr>`;
                    });
                    html += `</tbody></table>`+
                            `<div class=\"text-end mt-3\">`+
                            `<h4 class=\"mb-0\">Total: <strong>${MONEDA}${parseFloat(c.total_compra || 0).toFixed(2)}</strong></h4>`+
                            `</div>`;
                    content.innerHTML = html;
                })
                .catch(() => { content.innerHTML = '<div class="alert alert-danger">Error al cargar el detalle</div>'; });
        });
    });
});
</script>
