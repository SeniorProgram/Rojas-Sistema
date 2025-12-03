<?php
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['id_usuario'])) { 
    redirigir('/mi_sistema/modules/auth/login.php'); 
}

if (!tienePermiso('categorias_ver_lista')) {
    require_once __DIR__ . '/../../includes/header.php';
    echo "<div class='alert alert-danger d-flex align-items-center'>
            <i class='fas fa-exclamation-triangle me-3'></i>
            <div>No tienes permiso para acceder a esta sección.</div>
          </div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// Gestión inline de marcas
$has_marcas_tbl = $conexion->query("SHOW TABLES LIKE 'marcas'");
$marcas_habilitado = $has_marcas_tbl && $has_marcas_tbl->num_rows>0;
if ($marcas_habilitado) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_marca']) && $_POST['accion_marca'] === 'guardar') {
        if (!tienePermiso('categorias_crear_editar')) { redirigir('/mi_sistema/modules/categorias/index.php?error=permiso'); }
        $nombre = isset($_POST['nombre_marca']) ? trim($_POST['nombre_marca']) : '';
        $id = isset($_POST['id_marca']) && $_POST['id_marca'] !== '' ? (int)$_POST['id_marca'] : 0;
        if ($nombre === '' || strlen($nombre) > 100) { redirigir('/mi_sistema/modules/categorias/index.php?error=nombre'); }
        if ($id > 0) {
            $chk = $conexion->prepare("SELECT COUNT(*) c FROM marcas WHERE nombre_marca = ? AND id_marca != ?");
            $chk->bind_param("si", $nombre, $id);
            $chk->execute(); $existe = $chk->get_result()->fetch_assoc()['c'] ?? 0; $chk->close();
            if ($existe > 0) { redirigir('/mi_sistema/modules/categorias/index.php?error=duplicado'); }
            $stmtU = $conexion->prepare("UPDATE marcas SET nombre_marca = ?, updated_at = NOW() WHERE id_marca = ?");
            $stmtU->bind_param("si", $nombre, $id);
            $ok = $stmtU->execute(); $stmtU->close();
            redirigir('/mi_sistema/modules/categorias/index.php?' . ($ok ? 'success=1' : 'error=guardar'));
        } else {
            $chk = $conexion->prepare("SELECT COUNT(*) c FROM marcas WHERE nombre_marca = ?");
            $chk->bind_param("s", $nombre);
            $chk->execute(); $existe = $chk->get_result()->fetch_assoc()['c'] ?? 0; $chk->close();
            if ($existe > 0) { redirigir('/mi_sistema/modules/categorias/index.php?error=duplicado'); }
            $stmtI = $conexion->prepare("INSERT INTO marcas (nombre_marca) VALUES (?)");
            $stmtI->bind_param("s", $nombre);
            $ok = $stmtI->execute(); $stmtI->close();
            redirigir('/mi_sistema/modules/categorias/index.php?' . ($ok ? 'success=1' : 'error=guardar'));
        }
    }
    if (isset($_GET['accion_marca']) && $_GET['accion_marca'] === 'estado') {
        if (!tienePermiso('categorias_cambiar_estado')) { redirigir('/mi_sistema/modules/categorias/index.php?error=permiso'); }
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $estado = isset($_GET['estado']) ? (int)$_GET['estado'] : 0;
        if ($id > 0) { $stmtE = $conexion->prepare("UPDATE marcas SET activo = ? WHERE id_marca = ?"); $stmtE->bind_param("ii", $estado, $id); $stmtE->execute(); $stmtE->close(); }
        redirigir('/mi_sistema/modules/categorias/index.php?success=1' . ($estado === 0 ? '&ver_marcas=inactivos' : ''));
    }
}

// Filtro para ver activos o inactivos
$ver_inactivos = isset($_GET['ver']) && $_GET['ver'] == 'inactivos';
$filtro_activo = $ver_inactivos ? 0 : 1;

$stmt = $conexion->prepare("SELECT * FROM categorias WHERE activo = ? ORDER BY nombre ASC");
$stmt->bind_param("i", $filtro_activo);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado === false) {
    die("Error en la consulta de categorías: " . $stmt->error);
}

$has_marcas_tbl = $conexion->query("SHOW TABLES LIKE 'marcas'");
$marcas_habilitado = $has_marcas_tbl && $has_marcas_tbl->num_rows>0;
$marcas_resultado = null;
$ver_marcas_inactivos = isset($_GET['ver_marcas']) && $_GET['ver_marcas'] == 'inactivos';
$filtro_marca_activo = $ver_marcas_inactivos ? 0 : 1;
if ($marcas_habilitado) {
    $stmtM = $conexion->prepare("SELECT * FROM marcas WHERE activo = ? ORDER BY nombre_marca ASC");
    $stmtM->bind_param("i", $filtro_marca_activo);
    $stmtM->execute();
    $marcas_resultado = $stmtM->get_result();
}

require_once __DIR__ . '/../../includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --color-primary: #e60023;
    --color-accent: #ff3b3b;
    --color-primary-dark: #990014;
    --color-accent-light: #ffe5e5;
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
    box-shadow: 0 8px 24px rgba(111, 66, 193, 0.15);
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
    box-shadow: 0 4px 12px rgba(111, 66, 193, 0.08);
    border-top: 3px solid var(--stat-color);
    transition: all 0.3s;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(111, 66, 193, 0.15);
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
    box-shadow: 0 4px 12px rgba(111, 66, 193, 0.08);
}

.btn-primary-custom {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-accent) 100%);
    color: #fff;
    padding: 0.75rem 1.5rem;
    border-radius: 12px;
    font-weight: 600;
    border: none;
    box-shadow: 0 4px 12px rgba(111, 66, 193, 0.3);
    transition: all 0.3s;
}

.btn-primary-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(111, 66, 193, 0.4);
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
    box-shadow: 0 4px 16px rgba(111, 66, 193, 0.08);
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

.categoria-icon {
    width: 45px;
    height: 45px;
    border-radius: 12px;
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
    box-shadow: 0 0 0 4px rgba(111, 66, 193, 0.1);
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
                        <i class="fas fa-tags"></i>
                        Gestión de Categorías
                    </h1>
                    <p class="page-subtitle">
                        Organiza tus productos por categorías
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon"><i class="fas fa-tags"></i></div>
                <div class="stat-number">
                    <?php 
                    $total_activas = $conexion->query("SELECT COUNT(*) as total FROM categorias WHERE activo = 1")->fetch_assoc()['total'];
                    echo $total_activas;
                    ?>
                </div>
                <div class="stat-label">Categorías Activas</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card accent">
                <div class="stat-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-number">
                    <?php 
                    $total_inactivas = $conexion->query("SELECT COUNT(*) as total FROM categorias WHERE activo = 0")->fetch_assoc()['total'];
                    echo $total_inactivas;
                    ?>
                </div>
                <div class="stat-label">Categorías Inactivas</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card primary">
                <div class="stat-icon"><i class="fas fa-registered"></i></div>
                <div class="stat-number">
                    <?php if($marcas_habilitado){ echo $conexion->query("SELECT COUNT(*) as total FROM marcas WHERE activo=1")->fetch_assoc()['total']; } else { echo '-'; } ?>
                </div>
                <div class="stat-label">Marcas Activas</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="stat-card accent">
                <div class="stat-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-number">
                    <?php if($marcas_habilitado){ echo $conexion->query("SELECT COUNT(*) as total FROM marcas WHERE activo=0")->fetch_assoc()['total']; } else { echo '-'; } ?>
                </div>
                <div class="stat-label">Marcas Inactivas</div>
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="toolbar">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0"><i class="fas fa-list me-2"></i>Listado de Categorías <?php echo $ver_inactivos ? 'Inactivas' : 'Activas'; ?></h5>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($ver_inactivos): ?>
                    <a href="index.php" class="btn-info-custom">
                        <i class="fas fa-eye"></i>
                        Ver Activas
                    </a>
                <?php else: ?>
                    <a href="index.php?ver=inactivos" class="btn-secondary-custom">
                        <i class="fas fa-eye-slash"></i>
                        Ver Inactivas
                    </a>
                <?php endif; ?>
                
                <?php if (tienePermiso('categorias_crear_editar')): ?>
                    <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#categoriaModal">
                        <i class="fas fa-plus me-2"></i>
                        Nueva Categoría
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Gestión de Marcas -->
    <?php if($marcas_habilitado): ?>
    <div class="toolbar mt-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="m-0"><i class="fas fa-registered me-2"></i>Listado de Marcas <?php echo $ver_marcas_inactivos ? 'Inactivas' : 'Activas'; ?></h5>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($ver_marcas_inactivos): ?>
                    <a href="index.php" class="btn-info-custom"><i class="fas fa-eye"></i> Ver Activas</a>
                <?php else: ?>
                    <a href="index.php?ver_marcas=inactivos" class="btn-secondary-custom"><i class="fas fa-eye-slash"></i> Ver Inactivas</a>
                <?php endif; ?>
                <?php if (tienePermiso('categorias_crear_editar')): ?>
                    <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#marcaModal"><i class="fas fa-plus me-2"></i> Nueva Marca</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="table-card">
        <div class="table-responsive">
            <?php if ($marcas_resultado && $marcas_resultado->num_rows > 0): ?>
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Marca</th>
                            <th>Estado</th>
                            <th class="text-center" width="150">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($m = $marcas_resultado->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="categoria-icon"><i class="fas fa-registered"></i></div>
                                    <div><div class="fw-bold"><?php echo htmlspecialchars($m['nombre_marca']); ?></div><small class="text-muted">ID: <?php echo $m['id_marca']; ?></small></div>
                                </div>
                            </td>
                            <td>
                                <?php if ($m['activo']): ?>
                                    <span class="badge-activo"><i class="fas fa-check-circle me-1"></i> Activo</span>
                                <?php else: ?>
                                    <span class="badge-inactivo"><i class="fas fa-times-circle me-1"></i> Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center">
                                    <?php if (tienePermiso('categorias_crear_editar')): ?>
                                        <button type="button" class="btn-action btn-edit edit-marca-btn" data-bs-toggle="modal" data-bs-target="#marcaModal" data-id="<?php echo $m['id_marca']; ?>" data-nombre="<?php echo htmlspecialchars($m['nombre_marca']); ?>" title="Editar marca"><i class="fas fa-edit"></i></button>
                                    <?php endif; ?>
                                    <?php if (tienePermiso('categorias_cambiar_estado')): ?>
                                        <?php if ($m['activo']): ?>
                                            <a href="index.php?accion_marca=estado&id=<?php echo $m['id_marca']; ?>&estado=0" class="btn-action btn-deactivate" title="Desactivar marca" onclick="return confirm('¿Desactivar esta marca?')"><i class="fas fa-ban"></i></a>
                                        <?php else: ?>
                                            <a href="index.php?accion_marca=estado&id=<?php echo $m['id_marca']; ?>&estado=1" class="btn-action btn-activate" title="Activar marca" onclick="return confirm('¿Activar esta marca?')"><i class="fas fa-check"></i></a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state"><i class="fas fa-registered"></i><h4>No hay marcas <?php echo $ver_marcas_inactivos ? 'inactivas' : 'activas'; ?></h4><p style="color:#94a3b8">No se encontraron marcas en esta sección.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tabla de categorías -->
    <div class="table-card">
        <div class="table-responsive">
            <?php if ($resultado->num_rows > 0): ?>
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th class="text-center" width="150">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($cat = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="categoria-icon">
                                        <i class="fas fa-tag"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($cat['nombre']); ?></div>
                                        <small class="text-muted">ID: <?php echo $cat['id_categoria']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($cat['activo']): ?>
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
                                    <?php if (tienePermiso('categorias_crear_editar')): ?>
                                        <button type="button" 
                                                class="btn-action btn-edit edit-cat-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#categoriaModal"
                                                data-id="<?php echo $cat['id_categoria']; ?>"
                                                data-nombre="<?php echo htmlspecialchars($cat['nombre']); ?>"
                                                title="Editar categoría">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (tienePermiso('categorias_cambiar_estado')): ?>
                                        <?php if ($cat['activo']): ?>
                                            <a href="cambiar_estado.php?id=<?php echo $cat['id_categoria']; ?>&estado=0" 
                                               class="btn-action btn-deactivate" 
                                               title="Desactivar categoría"
                                               onclick="return confirm('¿Estás seguro de desactivar esta categoría?')">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="cambiar_estado.php?id=<?php echo $cat['id_categoria']; ?>&estado=1" 
                                               class="btn-action btn-activate" 
                                               title="Activar categoría"
                                               onclick="return confirm('¿Estás seguro de activar esta categoría?')">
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
                    <i class="fas fa-tags"></i>
                    <h4>No hay categorías <?php echo $ver_inactivos ? 'inactivas' : 'activas'; ?></h4>
                    <p style="color: #94a3b8">No se encontraron categorías en esta sección.</p>
                    <?php if (tienePermiso('categorias_crear_editar') && !$ver_inactivos): ?>
                        <button type="button" class="btn-primary-custom mt-3" data-bs-toggle="modal" data-bs-target="#categoriaModal">
                            <i class="fas fa-plus me-2"></i>
                            Agregar primera categoría
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para agregar/editar marcas -->
<div class="modal fade" id="marcaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="marcaModalLabel"><i class="fas fa-registered me-2"></i>Agregar Nueva Marca</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:2rem">
                <form action="index.php" method="POST" id="formMarca">
                    <input type="hidden" name="accion_marca" value="guardar">
                    <input type="hidden" name="id_marca" id="id_marca">
                    <div class="mb-3">
                        <label for="nombre_marca" class="form-label"><i class="fas fa-registered me-2"></i>Nombre de la Marca</label>
                        <input type="text" class="form-control" name="nombre_marca" id="nombre_marca" required placeholder="Ingresa el nombre de la marca" autocomplete="off" maxlength="100">
                    </div>
                    <div class="modal-footer" style="background:#f8fafc;padding:1.5rem;margin:0 -2rem -2rem -2rem;border-radius:0 0 20px 20px;">
                        <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal"><i class="fas fa-times me-2"></i>Cancelar</button>
                        <button type="submit" class="btn-primary-custom"><i class="fas fa-save me-2"></i>Guardar Marca</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal para agregar/editar categorías -->
<div class="modal fade" id="categoriaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoriaModalLabel">
                    <i class="fas fa-tags me-2"></i>
                    Agregar Nueva Categoría
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 2rem">
                <form action="guardar.php" method="POST" id="formCategoria">
                    <input type="hidden" name="id_categoria" id="id_categoria">
                    
                    <div class="mb-3">
                        <label for="nombre_categoria" class="form-label">
                            <i class="fas fa-tag me-2"></i>Nombre de la Categoría
                        </label>
                        <input type="text" 
                               class="form-control" 
                               name="nombre" 
                               id="nombre_categoria" 
                               required 
                               placeholder="Ingresa el nombre de la categoría"
                               autocomplete="off">
                    </div>
                    
                    <div class="modal-footer" style="background: #f8fafc; padding: 1.5rem; margin: 0 -2rem -2rem -2rem; border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn-secondary-custom" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancelar
                        </button>
                        <button type="submit" class="btn-primary-custom">
                            <i class="fas fa-save me-2"></i>Guardar Categoría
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
document.getElementById('categoriaModal').addEventListener('show.bs.modal', function (e) {
    if (!e.relatedTarget || !e.relatedTarget.classList.contains('edit-cat-btn')) {
        document.getElementById('formCategoria').reset();
        document.getElementById('id_categoria').value = '';
        document.getElementById('categoriaModalLabel').innerHTML = '<i class="fas fa-tags me-2"></i>Agregar Nueva Categoría';
    }
});

// Cargar datos para editar
document.querySelectorAll('.edit-cat-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('id_categoria').value = this.dataset.id;
        document.getElementById('nombre_categoria').value = this.dataset.nombre;
        document.getElementById('categoriaModalLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Categoría';
    });
});

// Modal marcas: limpiar y cargar
document.getElementById('marcaModal').addEventListener('show.bs.modal', function (e) {
    if (!e.relatedTarget || !e.relatedTarget.classList.contains('edit-marca-btn')) {
        document.getElementById('formMarca').reset();
        document.getElementById('id_marca').value = '';
        document.getElementById('marcaModalLabel').innerHTML = '<i class="fas fa-registered me-2"></i>Agregar Nueva Marca';
    }
});

document.querySelectorAll('.edit-marca-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('id_marca').value = this.dataset.id;
        document.getElementById('nombre_marca').value = this.dataset.nombre;
        document.getElementById('marcaModalLabel').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Marca';
    });
});

// Confirmación de guardado
<?php if(isset($_GET['success'])): ?>
Swal.fire({ icon: 'success', title: '¡Éxito!', text: 'Cambios guardados correctamente', timer: 2000, showConfirmButton: false });
<?php endif; ?>
<?php if(isset($_GET['error'])): ?>
Swal.fire({ icon: 'error', title: 'Error', text: 'Hubo un problema al guardar' });
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
