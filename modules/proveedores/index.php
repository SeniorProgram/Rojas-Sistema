<?php
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['id_usuario'])) { 
    redirigir('/mi_sistema/modules/auth/login.php'); 
}

if (!tienePermiso('proveedores_ver_lista')) {
    require_once __DIR__ . '/../../includes/header.php';
    echo "<div class='alert alert-danger d-flex align-items-center'>
            <i class='fas fa-exclamation-triangle me-3'></i>
            <div>No tienes permiso para acceder a esta sección.</div>
          </div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Filtro para ver activos o inactivos
$ver_inactivos = isset($_GET['ver']) && $_GET['ver'] == 'inactivos';
$filtro_activo = $ver_inactivos ? 0 : 1;

$stmt = $conexion->prepare("SELECT * FROM proveedores WHERE activo = ? ORDER BY nombre_proveedor ASC");
$stmt->bind_param("i", $filtro_activo);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado === false) {
    die("Error en la consulta de proveedores: " . $stmt->error);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --color-primary: #dc3545;
    --color-accent: #c82333;
    --color-primary-dark: #a71d2a;
    --color-accent-light: #f8d7da;
}

body {
    font-family: 'Inter', sans-serif !important;
    background: #f8fafc;
}

.page-header {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
    color: #fff;
    padding: 2rem;
    margin: -1.5rem -1.5rem 2rem -1.5rem;
    border-radius: 0 0 24px 24px;
    box-shadow: 0 8px 24px rgba(220, 53, 69, 0.15);
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: linear-gradient(30deg, transparent 0%, transparent 49%, rgba(255, 255, 255, 0.08) 49%, rgba(255, 255, 255, 0.08) 51%, transparent 51%, transparent 100%);
    background-size: 60px 60px;
}

.page-header::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: rgba(255, 255, 255, 0.3);
}

.page-header .container-fluid {
    position: relative;
    z-index: 2;
}

.page-title {
    font-size: 2rem;
    font-weight: 800;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.page-title i {
    color: rgba(255, 255, 255, 0.9);
}

.page-subtitle {
    color: rgba(255, 255, 255, 0.9);
    margin: 0.5rem 0 0 0;
}

.stat-card {
    background: #fff;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.08);
    border-top: 3px solid var(--stat-color);
    transition: all 0.3s;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(220, 53, 69, 0.15);
}

.stat-card.primary {
    --stat-color: var(--color-primary);
}

.stat-card.accent {
    --stat-color: #0dcaf0;
}

.stat-icon {
    width: 55px;
    height: 55px;
    background: var(--stat-color);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.5rem;
    margin-bottom: 1rem;
}

.stat-number {
    font-size: 2rem;
    font-weight: 800;
    color: var(--stat-color);
}

.stat-label {
    color: #64748b;
    font-weight: 600;
    margin-top: 0.5rem;
    font-size: 0.85rem;
}

.toolbar {
    background: #fff;
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.08);
}

.btn-primary-custom {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
    transition: all 0.3s;
}

.btn-primary-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(220, 53, 69, 0.4);
    color: #fff;
}

.btn-secondary-custom {
    background: linear-gradient(135deg, #6c757d 0%, #5c636a 100%);
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
    transition: all 0.3s;
}

.btn-secondary-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(108, 117, 125, 0.4);
    color: #fff;
}

.btn-info-custom {
    background: linear-gradient(135deg, #0dcaf0 0%, #31d2f2 100%);
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    box-shadow: 0 4px 12px rgba(13, 202, 240, 0.3);
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-info-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(13, 202, 240, 0.4);
    color: #fff;
}

.table-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 4px 16px rgba(220, 53, 69, 0.08);
    overflow: hidden;
}

.table-custom thead {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
    color: #fff;
}

.table-custom thead th {
    padding: 1.25rem 1rem;
    font-weight: 700;
    font-size: 0.85rem;
    text-transform: uppercase;
    border: none;
}

.table-custom tbody tr {
    transition: all 0.3s;
    border-bottom: 1px solid #e2e8f0;
}

.table-custom tbody tr:hover {
    background: #f8fafc;
    transform: translateX(3px);
}

.table-custom tbody td {
    padding: 1rem;
    vertical-align: middle;
    font-size: 0.9rem;
}

.proveedor-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.2rem;
    margin-right: 1rem;
}

.badge-activo {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85rem;
}

.badge-inactivo {
    background: linear-gradient(135deg, #6c757d 0%, #5c636a 100%);
    color: #fff;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85rem;
}

.btn-action {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    cursor: pointer;
    transition: all 0.3s;
    margin: 0 2px;
    text-decoration: none;
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.btn-edit {
    background: #ffc107;
    color: #212529;
}

.btn-deactivate {
    background: #dc3545;
    color: #fff;
}

.btn-activate {
    background: #10b981;
    color: #fff;
}

.empty-state {
    text-align: center;
    padding: 3rem 2rem;
}

.empty-state i {
    font-size: 4rem;
    color: #cbd5e1;
    display: block;
    margin-bottom: 1rem;
}

.empty-state h4 {
    color: #64748b;
    font-size: 1.2rem;
    margin: 0;
}

.modal-content {
    border-radius: 20px;
    border: none;
}

.modal-header {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
    color: #fff;
    border-radius: 20px 20px 0 0;
    padding: 1.5rem 2rem;
    border: none;
}

.modal-header .btn-close {
    filter: brightness(0) invert(1);
}

.form-label {
    font-weight: 600;
    color: var(--color-primary);
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.form-control,
.form-select {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.75rem 1rem;
    transition: all 0.3s;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1);
}

@media (max-width: 768px) {
    .page-header {
        margin: -1rem -1rem 2rem -1rem;
    }

    .toolbar {
        flex-direction: column;
        align-items: stretch !important;
    }

    .toolbar .btn-primary-custom,
    .toolbar .btn-info-custom,
    .toolbar .btn-secondary-custom {
        width: 100%;
        margin-bottom: 0.5rem;
    }
}
</style>

<div class="container-fluid" style="padding: 1.5rem">
    <!-- Header de la página -->
    <div class="page-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-truck-loading"></i>
                        Gestión de Proveedores
                    </h1>
                    <p class="page-subtitle">
                        Administra y gestiona los proveedores de tu negocio
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="row g-3 mb-4">
        <div class="col-xl-6 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon"><i class="fas fa-truck-loading"></i></div>
                <div class="stat-number">
                    <?php 
                    $total_activos = $conexion->query("SELECT COUNT(*) as total FROM proveedores WHERE activo = 1")->fetch_assoc()['total'];
                    echo $total_activos;
                    ?>
                </div>
                <div class="stat-label">Proveedores Activos</div>
            </div>
        </div>
        <div class="col-xl-6 col-md-6">
            <div class="stat-card accent">
                <div class="stat-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-number">
                    <?php 
                    $total_inactivos = $conexion->query("SELECT COUNT(*) as total FROM proveedores WHERE activo = 0")->fetch_assoc()['total'];
                    echo $total_inactivos;
                    ?>
                </div>
                <div class="stat-label">Proveedores Inactivos</div>
            </div>
        </div>
    </div>

    <!-- Ranking de Proveedores -->
    <?php 
    $dias_validos = [90,180,365];
    $dias = isset($_GET['rango']) && in_array((int)$_GET['rango'], $dias_validos) ? (int)$_GET['rango'] : 180;
    $sql_rank = "SELECT p.id_proveedor, p.nombre_proveedor,
                        COUNT(c.id_compra) AS compras,
                        SUM(c.total_compra) AS total,
                        AVG(c.total_compra) AS ticket_promedio,
                        COUNT(DISTINCT dc.id_producto) AS productos_distintos
                 FROM compras c
                 LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor
                 LEFT JOIN detalle_compras dc ON dc.id_compra = c.id_compra
                 WHERE c.fecha_compra >= DATE_SUB(CURDATE(), INTERVAL $dias DAY)
                 GROUP BY p.id_proveedor, p.nombre_proveedor
                 ORDER BY total DESC
                 LIMIT 10";
    $ranking_res = $conexion->query($sql_rank);
    ?>
    <div class="table-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap px-3 pt-3">
            <h5 class="m-0"><i class="fas fa-trophy me-2"></i>Ranking de Proveedores</h5>
            <form method="GET" class="d-flex gap-2">
                <input type="hidden" name="ver" value="<?php echo $ver_inactivos ? 'inactivos' : 'activos'; ?>">
                <select name="rango" class="form-select form-select-sm">
                    <option value="90" <?php echo $dias==90?'selected':''; ?>>Últimos 90 días</option>
                    <option value="180" <?php echo $dias==180?'selected':''; ?>>Últimos 180 días</option>
                    <option value="365" <?php echo $dias==365?'selected':''; ?>>Últimos 365 días</option>
                </select>
                <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-sync me-1"></i>Actualizar</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-custom table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Proveedor</th>
                        <th class="text-center">Compras</th>
                        <th>Total Comprado</th>
                        <th>Ticket Promedio</th>
                        <th>Productos Distintos</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $rank_pos = 1;
                if ($ranking_res && $ranking_res->num_rows>0):
                    while ($r = $ranking_res->fetch_assoc()):
                ?>
                    <tr>
                        <td><span class="badge bg-secondary"><?php echo $rank_pos++; ?></span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="proveedor-avatar"><?php echo strtoupper(substr($r['nombre_proveedor'] ?? 'P', 0, 1)); ?></div>
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($r['nombre_proveedor'] ?? 'Sin nombre'); ?></div>
                                    <small class="text-muted">ID #<?php echo (int)($r['id_proveedor'] ?? 0); ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="text-center"><span class="badge bg-info"><?php echo (int)$r['compras']; ?></span></td>
                        <td><strong>S/ <?php echo number_format((float)$r['total'],2); ?></strong></td>
                        <td>S/ <?php echo number_format((float)$r['ticket_promedio'],2); ?></td>
                        <td><span class="badge bg-success"><?php echo (int)$r['productos_distintos']; ?></span></td>
                    </tr>
                <?php 
                    endwhile;
                else:
                ?>
                    <tr><td colspan="6" class="text-center text-muted">No hay datos de compras en el rango seleccionado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0"><i class="fas fa-list me-2"></i>Listado de Proveedores <?php echo $ver_inactivos ? 'Inactivos' : 'Activos'; ?></h5>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($ver_inactivos): ?>
                    <a href="index.php" class="btn-info-custom">
                        <i class="fas fa-eye"></i>
                        Ver Activos
                    </a>
                <?php else: ?>
                    <a href="index.php?ver=inactivos" class="btn-secondary-custom">
                        <i class="fas fa-eye-slash"></i>
                        Ver Inactivos
                    </a>
                <?php endif; ?>
                
                <?php if (tienePermiso('proveedores_crear_editar')): ?>
                    <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#proveedorModal">
                        <i class="fas fa-plus me-2"></i>
                        Nuevo Proveedor
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tabla de proveedores -->
    <div class="table-card">
        <div class="table-responsive">
            <?php if ($resultado->num_rows > 0): ?>
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>RUC/Documento</th>
                            <th>Contacto</th>
                            <th>Email</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($proveedor = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="proveedor-avatar">
                                        <?php echo strtoupper(substr($proveedor['nombre_proveedor'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($proveedor['nombre_proveedor']); ?></div>
                                        <?php if (!empty($proveedor['direccion'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($proveedor['direccion'], 0, 50)); ?><?php echo strlen($proveedor['direccion']) > 50 ? '...' : ''; ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted"><?php echo htmlspecialchars($proveedor['ruc']) ?: 'No especificado'; ?></span>
                            </td>
                            <td>
                                <?php if (!empty($proveedor['telefono'])): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-phone text-muted me-2"></i>
                                        <span><?php echo htmlspecialchars($proveedor['telefono']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No especificado</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($proveedor['email'])): ?>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-envelope text-muted me-2"></i>
                                        <span><?php echo htmlspecialchars($proveedor['email']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No especificado</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($proveedor['activo']): ?>
                                    <span class="badge-activo">
                                        <i class="fas fa-check-circle me-1"></i>
                                        Activo
                                    </span>
                                <?php else: ?>
                                    <span class="badge-inactivo">
                                        <i class="fas fa-times-circle me-1"></i>
                                        Inactivo
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center">
                                    <?php if (tienePermiso('proveedores_crear_editar')): ?>
                                        <button type="button" 
                                                class="btn-action btn-edit edit-proveedor-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#proveedorModal"
                                                data-id="<?php echo $proveedor['id_proveedor']; ?>"
                                                data-nombre="<?php echo htmlspecialchars($proveedor['nombre_proveedor']); ?>"
                                                data-ruc="<?php echo htmlspecialchars($proveedor['ruc']); ?>"
                                                data-telefono="<?php echo htmlspecialchars($proveedor['telefono']); ?>"
                                                data-email="<?php echo htmlspecialchars($proveedor['email']); ?>"
                                                data-direccion="<?php echo htmlspecialchars($proveedor['direccion']); ?>"
                                                title="Editar proveedor">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (tienePermiso('proveedores_cambiar_estado')): ?>
                                        <?php if ($proveedor['activo']): ?>
                                            <a href="cambiar_estado.php?id=<?php echo $proveedor['id_proveedor']; ?>&estado=0" 
                                               class="btn-action btn-deactivate" 
                                               title="Desactivar proveedor"
                                               onclick="return confirm('¿Estás seguro de desactivar este proveedor?')">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="cambiar_estado.php?id=<?php echo $proveedor['id_proveedor']; ?>&estado=1" 
                                               class="btn-action btn-activate" 
                                               title="Activar proveedor"
                                               onclick="return confirm('¿Estás seguro de activar este proveedor?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-truck-loading"></i>
                    <h4>No hay proveedores <?php echo $ver_inactivos ? 'inactivos' : 'activos'; ?></h4>
                    <p style="color: #94a3b8">No se encontraron proveedores en esta categoría.</p>
                    <?php if (tienePermiso('proveedores_crear_editar') && !$ver_inactivos): ?>
                        <button type="button" class="btn-primary-custom mt-3" data-bs-toggle="modal" data-bs-target="#proveedorModal">
                            <i class="fas fa-plus me-2"></i>
                            Agregar primer proveedor
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para agregar/editar proveedores -->
<div class="modal fade" id="proveedorModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="proveedorModalLabel">
                    <i class="fas fa-truck-loading me-2"></i>
                    Agregar Nuevo Proveedor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 2rem">
                <form action="guardar.php" method="POST" id="formProveedor">
                    <input type="hidden" name="id_proveedor" id="id_proveedor">
                    
                    <div class="mb-3">
                        <label for="nombre_proveedor" class="form-label">
                            <i class="fas fa-building me-2"></i>Nombre del Proveedor
                        </label>
                        <input type="text" class="form-control" name="nombre_proveedor" id="nombre_proveedor" required placeholder="Ingresa el nombre de la empresa">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ruc" class="form-label">
                                <i class="fas fa-id-card me-2"></i>RUC / Documento
                            </label>
                            <input type="text" class="form-control" name="ruc" id="ruc" placeholder="20123456789">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">
                                <i class="fas fa-phone me-2"></i>Teléfono
                            </label>
                            <input type="text" class="form-control" name="telefono" id="telefono" placeholder="999 123 456">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope me-2"></i>Email
                        </label>
                        <input type="email" class="form-control" name="email" id="email" placeholder="contacto@proveedor.com">
                    </div>
                    
                    <div class="mb-3">
                        <label for="direccion" class="form-label">
                            <i class="fas fa-map-marker-alt me-2"></i>Dirección
                        </label>
                        <textarea class="form-control" name="direccion" id="direccion" rows="3" placeholder="Dirección completa del proveedor"></textarea>
                    </div>
                    
                    <div class="modal-footer" style="background: #f8fafc; padding: 1.5rem; margin: 0 -2rem -2rem -2rem; border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancelar
                        </button>
                        <button type="submit" class="btn-primary-custom">
                            <i class="fas fa-save me-2"></i>Guardar Proveedor
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Limpiar formulario al abrir modal
document.getElementById('proveedorModal').addEventListener('show.bs.modal', function (e) {
    if (!e.relatedTarget || !e.relatedTarget.classList.contains('edit-proveedor-btn')) {
        document.getElementById('formProveedor').reset();
        document.getElementById('id_proveedor').value = '';
        document.getElementById('proveedorModalLabel').innerHTML = '<i class="fas fa-truck-loading me-2"></i>Agregar Nuevo Proveedor';
    }
});

// Cargar datos para editar
document.querySelectorAll('.edit-proveedor-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('id_proveedor').value = this.dataset.id;
        document.getElementById('nombre_proveedor').value = this.dataset.nombre;
        document.getElementById('ruc').value = this.dataset.ruc;
        document.getElementById('telefono').value = this.dataset.telefono;
        document.getElementById('email').value = this.dataset.email;
        document.getElementById('direccion').value = this.dataset.direccion;
        document.getElementById('proveedorModalLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Proveedor';
    });
});

// Confirmación de guardado
<?php if(isset($_GET['success'])): ?>
Swal.fire({
    icon: 'success',
    title: '¡Éxito!',
    text: 'Proveedor guardado correctamente',
    timer: 2000,
    showConfirmButton: false
});
<?php endif; ?>

<?php if(isset($_GET['error'])): ?>
Swal.fire({
    icon: 'error',
    title: 'Error',
    text: 'Hubo un problema al guardar el proveedor'
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
