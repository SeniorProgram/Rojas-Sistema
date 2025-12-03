<?php
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['id_usuario']) || !tienePermiso('clientes_ver_lista')) {
    require_once __DIR__ . '/../../includes/header.php';
    echo "<div class='alert alert-danger d-flex align-items-center'><i class='fas fa-exclamation-triangle me-3'></i><div>No tienes permiso para acceder.</div></div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}
require_once __DIR__ . '/../../includes/header.php';

// Añadimos una columna 'activo' a la tabla si no existe
$check_column = $conexion->query("SHOW COLUMNS FROM `clientes` LIKE 'activo'");
if ($check_column->num_rows == 0) {
    $conexion->query("ALTER TABLE `clientes` ADD `activo` BOOLEAN NOT NULL DEFAULT TRUE AFTER `direccion`");
}

$ver_inactivos = isset($_GET['ver']) && $_GET['ver'] == 'inactivos';
$filtro_activo = $ver_inactivos ? 0 : 1;
$stmt = $conexion->prepare("SELECT * FROM clientes WHERE activo = ? ORDER BY nombre_cliente ASC");
$stmt->bind_param("i", $filtro_activo);
$stmt->execute();
$resultado = $stmt->get_result();
?>
<style>
:root { --color-primary: #10b981; --color-accent: #065f46; }
.page-header{background:linear-gradient(135deg,var(--color-primary),var(--color-accent));color:#fff;padding:2rem;margin-bottom:2rem}
.page-title{font-size:1.8rem;font-weight:800;display:flex;align-items:center;gap:.75rem}
.stat-card{border-radius:14px;padding:1.25rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 4px 16px rgba(2,6,23,.08)}
.stat-card .stat-number{font-size:1.8rem;font-weight:800}
.stat-card .stat-label{color:#64748b}
.stat-card.primary .stat-icon{color:#10b981}
.stat-card.accent .stat-icon{color:#ef4444}
.toolbar{margin:1rem 0}
.btn-primary-custom{background:#10b981;color:#fff;border:none;border-radius:8px;padding:.6rem 1rem}
.table-card{background:#fff;border-radius:14px;box-shadow:0 4px 16px rgba(2,6,23,.08);padding:1rem}
.table-custom thead th{color:#334155}
.cliente-avatar{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:#e2e8f0;color:#475569;margin-right:.75rem;font-weight:700}
.btn-action{border:none;border-radius:8px;padding:.35rem .55rem;margin-right:.25rem}
</style>

<?php 
$total_activos = $conexion->query("SELECT COUNT(*) t FROM clientes WHERE activo=1")->fetch_assoc()['t'] ?? 0;
$total_inactivos = $conexion->query("SELECT COUNT(*) t FROM clientes WHERE activo=0")->fetch_assoc()['t'] ?? 0;
?>

<div class="container-fluid" style="padding:1.5rem">
    <div class="page-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title"><i class="fas fa-users"></i> Gestión de Clientes</h1>
                    <p>Administra los datos de tus clientes</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6 col-md-6"><div class="stat-card primary"><div><div class="stat-number"><?php echo number_format($total_activos); ?></div><div class="stat-label">Clientes Activos</div></div><div class="stat-icon"><i class="fas fa-user-check"></i></div></div></div>
        <div class="col-xl-6 col-md-6"><div class="stat-card accent"><div><div class="stat-number"><?php echo number_format($total_inactivos); ?></div><div class="stat-label">Clientes Inactivos</div></div><div class="stat-icon"><i class="fas fa-user-times"></i></div></div></div>
    </div>

    <div class="toolbar">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0"><i class="fas fa-list me-2"></i>Listado de Clientes <?php echo $ver_inactivos ? 'Inactivos' : 'Activos'; ?></h5>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($ver_inactivos): ?>
                    <a href="index.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Ver Activos</a>
                <?php else: ?>
                    <a href="index.php?ver=inactivos" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye-slash"></i> Ver Inactivos</a>
                <?php endif; ?>
                <?php if (tienePermiso('clientes_crear_editar')): ?>
                    <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#clienteModal">
                        <i class="fas fa-plus me-2"></i> Agregar Cliente
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-custom table-hover">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>Documento</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Estado</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($cliente = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="cliente-avatar"><?php echo strtoupper(substr($cliente['nombre_cliente'], 0, 1)); ?></div>
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($cliente['nombre_cliente']); ?></div>
                                    <?php if (!empty($cliente['direccion'])): ?><small class="text-muted"><?php echo htmlspecialchars(substr($cliente['direccion'],0,60)); ?><?php echo strlen($cliente['direccion'])>60?'...':''; ?></small><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($cliente['documento_identidad']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['telefono']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                        <td>
                            <span class="badge-<?php echo $cliente['activo'] ? 'success' : 'danger'; ?>">
                                <i class="fas <?php echo $cliente['activo'] ? 'fa-check-circle' : 'fa-times-circle'; ?> me-1"></i><?php echo $cliente['activo'] ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <?php if (tienePermiso('clientes_crear_editar')): ?>
                                <button type="button" class="btn-action btn btn-sm btn-warning edit-cliente-btn" 
                                        data-bs-toggle="modal" data-bs-target="#clienteModal"
                                        data-id="<?php echo $cliente['id_cliente']; ?>"
                                        data-nombre="<?php echo htmlspecialchars($cliente['nombre_cliente']); ?>"
                                        data-documento="<?php echo htmlspecialchars($cliente['documento_identidad']); ?>"
                                        data-telefono="<?php echo htmlspecialchars($cliente['telefono']); ?>"
                                        data-email="<?php echo htmlspecialchars($cliente['email']); ?>"
                                        data-direccion="<?php echo htmlspecialchars($cliente['direccion']); ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php endif; ?>
                            <?php if (tienePermiso('clientes_cambiar_estado')): ?>
                                <?php if ($cliente['activo']): ?>
                                    <a href="cambiar_estado.php?id=<?php echo $cliente['id_cliente']; ?>&estado=0" class="btn-action btn btn-sm btn-danger" title="Desactivar"><i class="fas fa-ban"></i></a>
                                <?php else: ?>
                                    <a href="cambiar_estado.php?id=<?php echo $cliente['id_cliente']; ?>&estado=1" class="btn-action btn btn-sm btn-success" title="Activar"><i class="fas fa-check"></i></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="modal fade" id="clienteModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="clienteModalLabel"><i class="fas fa-user-plus me-2"></i>Agregar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="guardar.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_cliente" id="id_cliente">
                    <div class="mb-3"><label for="nombre_cliente" class="form-label">Nombre</label><input type="text" class="form-control" name="nombre_cliente" id="nombre_cliente" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label for="documento_identidad" class="form-label">Documento</label><input type="text" class="form-control" name="documento_identidad" id="documento_identidad"></div>
                        <div class="col-md-6 mb-3"><label for="telefono" class="form-label">Teléfono</label><input type="text" class="form-control" name="telefono" id="telefono"></div>
                    </div>
                    <div class="mb-3"><label for="email" class="form-label">Email</label><input type="email" class="form-control" name="email" id="email"></div>
                    <div class="mb-3"><label for="direccion" class="form-label">Dirección</label><textarea class="form-control" name="direccion" id="direccion" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php 
echo '<script src="/mi_sistema/assets/js/clientes.js"></script>';
require_once __DIR__ . '/../../includes/footer.php'; 
?>
