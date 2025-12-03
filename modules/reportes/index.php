<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

if (!tienePermiso('reportes_ver_ventas') && !tienePermiso('reportes_ver_inventario')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}
?>

<style>
:root { --color-primary: #0ea5e9; --color-accent: #0369a1; }
.page-header{background:linear-gradient(135deg,var(--color-primary),var(--color-accent));color:#fff;padding:2rem;margin-bottom:2rem}
.page-title{font-size:1.8rem;font-weight:800;display:flex;align-items:center;gap:1rem}
.card-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.5rem}
.feature-card{background:#fff;border-radius:14px;box-shadow:0 4px 16px rgba(2,6,23,.08);padding:1.25rem}
.feature-card .feature-header{display:flex;align-items:center;gap:1rem;margin-bottom:1rem}
.feature-card .feature-actions{margin-top:1rem}
.btn-primary-custom{background:#0ea5e9;color:#fff;border:none;border-radius:8px;padding:.7rem 1.1rem}
.btn-outline-custom{border:1px solid #0ea5e9;color:#0ea5e9;border-radius:8px;padding:.6rem 1rem}
</style>

<div class="container-fluid" style="padding:1.5rem">
    <div class="page-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title"><i class="fas fa-chart-line"></i> Módulo de Reportes</h1>
                    <p>Selecciona un reporte y exporta resultados con filtros.</p>
                </div>
            </div>
        </div>
    </div>

    <?php
    $proveedores = $conexion->query("SELECT id_proveedor, nombre_proveedor FROM proveedores WHERE activo=1 ORDER BY nombre_proveedor ASC");
    $categorias = $conexion->query("SELECT id_categoria, nombre FROM categorias WHERE activo=1 ORDER BY nombre ASC");
    $has_marcas_tbl = $conexion->query("SHOW TABLES LIKE 'marcas'");
    $marcas = null;
    if ($has_marcas_tbl && $has_marcas_tbl->num_rows>0) {
        $marcas = $conexion->query("SELECT id_marca, nombre_marca FROM marcas ORDER BY nombre_marca ASC");
    }
    ?>

    <div class="card-grid">
        <?php if (tienePermiso('reportes_ver_inventario')): ?>
        <div class="feature-card">
                <div class="feature-header">
                    <i class="fas fa-boxes fa-2x text-warning"></i>
                    <h5 class="m-0">Inventario</h5>
                </div>
                    <form action="exportar_inventario_pdf.php" method="GET" target="_blank">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Proveedor</label>
                                <select name="id_proveedor" class="form-select">
                                    <option value="">Todos</option>
                                    <?php if ($proveedores) { while($pr = $proveedores->fetch_assoc()) { echo '<option value="'.$pr['id_proveedor'].'">'.htmlspecialchars($pr['nombre_proveedor']).'</option>'; } } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Categoría</label>
                                <select name="id_categoria" class="form-select">
                                    <option value="">Todas</option>
                                    <?php if ($categorias) { while($cat = $categorias->fetch_assoc()) { echo '<option value="'.$cat['id_categoria'].'">'.htmlspecialchars($cat['nombre']).'</option>'; } } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Marca</label>
                                <select name="id_marca" class="form-select">
                                    <option value="">Todas</option>
                                    <?php if ($marcas) { while($m = $marcas->fetch_assoc()) { echo '<option value="'.$m['id_marca'].'">'.htmlspecialchars($m['nombre_marca']).'</option>'; } } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Stock</label>
                                <select name="stock" class="form-select">
                                    <option value="todos">Todos</option>
                                    <option value="bajo">Bajo stock (≤ mínimo)</option>
                                    <option value="sin">Sin stock (0)</option>
                                </select>
                            </div>
                        </div>
                        <div class="feature-actions">
                            <button type="submit" class="btn-primary-custom"><i class="fas fa-file-pdf me-2"></i>Descargar PDF</button>
                            <a class="btn-outline-custom ms-2" href="exportar_inventario_excel.php"><i class="fas fa-file-excel me-2"></i>Excel Stock Actual</a>
                        </div>
                    </form>
        </div>
        <div class="feature-card">
            <div class="feature-header">
                <i class="fas fa-hourglass-half fa-2x text-danger"></i>
                <h5 class="m-0">Próximos a vencer</h5>
            </div>
            <form action="exportar_vencimientos_pdf.php" method="GET" target="_blank">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Días por delante</label>
                        <input type="number" name="dias" class="form-control" value="30" min="1">
                    </div>
                </div>
                <div class="feature-actions">
                    <button type="submit" class="btn-primary-custom"><i class="fas fa-file-pdf me-2"></i>Descargar PDF</button>
                </div>
            </form>
        </div>
        <div class="feature-card">
            <div class="feature-header">
                <i class="fas fa-sync fa-2x text-info"></i>
                <h5 class="m-0">Rotación de Inventario</h5>
            </div>
            <form action="exportar_rotacion_pdf.php" method="GET" target="_blank">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Desde</label>
                        <input type="date" name="desde" class="form-control" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="feature-actions">
                    <button type="submit" class="btn-primary-custom"><i class="fas fa-file-pdf me-2"></i>Descargar PDF</button>
                </div>
            </form>
        </div>
        <div class="feature-card">
            <div class="feature-header">
                <i class="fas fa-exchange-alt fa-2x text-primary"></i>
                <h5 class="m-0">Ingresos y Salidas (Kardex)</h5>
            </div>
            <form action="../productos/kardex/index.php" method="GET" target="_blank">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Fecha desde</label>
                        <input type="date" name="fecha_desde" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control" value="<?php echo date('Y-m-t'); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tipo</label>
                        <select name="tipo" class="form-select"><option value="">Todos</option><option value="entrada">Entradas</option><option value="salida">Salidas</option><option value="ajuste">Ajustes</option></select>
                    </div>
                </div>
                <input type="hidden" name="full" value="1">
                <input type="hidden" name="export" value="1">
                <div class="feature-actions">
                    <button type="submit" class="btn-primary-custom"><i class="fas fa-file-csv me-2"></i>Descargar CSV</button>
                </div>
            </form>
        </div>
        <div class="feature-card">
            <div class="feature-header">
                <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                <h5 class="m-0">Quiebres de Stock</h5>
            </div>
            <div class="feature-actions">
                <a class="btn-outline-custom" href="exportar_inventario_pdf.php?stock=sin" target="_blank"><i class="fas fa-file-pdf me-2"></i>Sin stock</a>
                <a class="btn-outline-custom ms-2" href="exportar_inventario_pdf.php?stock=bajo" target="_blank"><i class="fas fa-file-pdf me-2"></i>Bajo stock</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if (tienePermiso('reportes_ver_inventario')): ?>
        <div class="feature-card">
            <div class="feature-header">
                <i class="fas fa-sync-alt fa-2x text-primary"></i>
                <h5 class="m-0">Rotación de Inventario</h5>
            </div>
            <p class="text-muted">Calcula la rotación y la cobertura de stock por período.</p>
            <a href="rotacion.php" class="btn-outline-custom"><i class="fas fa-external-link-alt me-2"></i>Abrir</a>
        </div>
        <?php endif; ?>

        <?php if (tienePermiso('reportes_ver_ventas')): ?>
        <div class="feature-card">
                <div class="feature-header">
                    <i class="fas fa-dollar-sign fa-2x text-success"></i>
                    <h5 class="m-0">Ventas</h5>
                </div>
                    <form action="exportar_ventas_pdf.php" method="GET" target="_blank">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Fecha inicio</label>
                                <input type="date" name="fecha_inicio" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fecha fin</label>
                                <input type="date" name="fecha_fin" class="form-control" value="<?php echo date('Y-m-t'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Proveedor</label>
                                <select name="id_proveedor" class="form-select">
                                    <option value="">Todos</option>
                                    <?php
                                    if (isset($proveedores)) {
                                        $proveedores2 = $conexion->query("SELECT id_proveedor, nombre_proveedor FROM proveedores WHERE activo=1 ORDER BY nombre_proveedor ASC");
                                        if ($proveedores2) { while($pr2 = $proveedores2->fetch_assoc()) { echo '<option value="'.$pr2['id_proveedor'].'">'.htmlspecialchars($pr2['nombre_proveedor']).'</option>'; } }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Categoría</label>
                                <select name="id_categoria" class="form-select">
                                    <option value="">Todas</option>
                                    <?php
                                    if (isset($categorias)) {
                                        $categorias2 = $conexion->query("SELECT id_categoria, nombre FROM categorias WHERE activo=1 ORDER BY nombre ASC");
                                        if ($categorias2) { while($cat2 = $categorias2->fetch_assoc()) { echo '<option value="'.$cat2['id_categoria'].'">'.htmlspecialchars($cat2['nombre']).'</option>'; } }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Marca</label>
                                <select name="id_marca" class="form-select">
                                    <option value="">Todas</option>
                                    <?php
                                    if ($has_marcas_tbl && $has_marcas_tbl->num_rows>0) {
                                        $marcas2 = $conexion->query("SELECT id_marca, nombre_marca FROM marcas ORDER BY nombre_marca ASC");
                                        if ($marcas2) { while($m2 = $marcas2->fetch_assoc()) { echo '<option value="'.$m2['id_marca'].'">'.htmlspecialchars($m2['nombre_marca']).'</option>'; } }
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="feature-actions">
                            <button type="submit" class="btn-primary-custom"><i class="fas fa-file-pdf me-2"></i>Descargar PDF</button>
                        </div>
                    </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
