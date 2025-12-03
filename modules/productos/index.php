<?php
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['id_usuario'])) { redirigir('/mi_sistema/modules/auth/login.php'); }
if (!isset($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

// ============================================
// PROCESAR TODAS LAS ACCIONES ANTES DEL HTML
// ============================================

// GUARDAR PRODUCTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar') {
    if (!tienePermiso('productos_crear_editar') && !tienePermiso('productos_ver_lista')) { header('Location: index.php?error=No%20autorizado'); exit; }
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) { header('Location: index.php?error=CSRF'); exit; }
    try {
        $id_producto = isset($_POST['id_producto']) && $_POST['id_producto'] !== '' ? intval($_POST['id_producto']) : 0;
        $sku = trim($_POST['sku']);
        $nombre = trim($_POST['nombre']);
        $descripcion = !empty($_POST['descripcion']) ? trim($_POST['descripcion']) : null;
        $id_categoria = !empty($_POST['id_categoria']) ? intval($_POST['id_categoria']) : null;
        $id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;
        $id_unidad = !empty($_POST['id_unidad']) ? intval($_POST['id_unidad']) : null;
        $id_marca = !empty($_POST['id_marca']) ? intval($_POST['id_marca']) : null;
        $stock_actual = !empty($_POST['stock_actual']) ? floatval($_POST['stock_actual']) : 0;
        $stock_minimo = !empty($_POST['stock_minimo']) ? floatval($_POST['stock_minimo']) : 0;
        $stock_maximo = !empty($_POST['stock_maximo']) ? floatval($_POST['stock_maximo']) : 0;
        $precio_compra = !empty($_POST['precio_compra']) ? floatval($_POST['precio_compra']) : 0;
        $precio_venta = floatval($_POST['precio_venta']);
        $ubicacion = !empty($_POST['ubicacion']) ? trim($_POST['ubicacion']) : null;
        $peso = !empty($_POST['peso']) ? floatval($_POST['peso']) : null;
        $volumen = !empty($_POST['volumen']) ? floatval($_POST['volumen']) : null;
        $activo = isset($_POST['activo']) ? 1 : 0;
        $es_series = isset($_POST['es_series']) ? 1 : 0;
        $numero_serie_lote = !empty($_POST['numero_serie_lote']) ? trim($_POST['numero_serie_lote']) : null;
        $fecha_vencimiento = !empty($_POST['fecha_vencimiento']) ? trim($_POST['fecha_vencimiento']) : null;
        $user_id = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 1;
        
        if ($id_producto <= 0 && empty($sku)) {
            $base = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', $nombre));
            $base = trim(preg_replace('/-+/', '-', $base), '-');
            if ($base === '' || strlen($base) < 3) { $base = 'SKU'; }
            $sku = substr($base, 0, 20) . '-' . substr(uniqid('', true), -6);
            $tries = 0; $exists = 0;
            do {
                $t = $conexion->prepare("SELECT COUNT(*) c FROM productos WHERE sku=? AND deleted_at IS NULL");
                $t->bind_param("s", $sku);
                $t->execute();
                $exists = (int)$t->get_result()->fetch_assoc()['c'];
                $t->close();
                if ($exists > 0) { $sku = substr($base, 0, 20) . '-' . substr(uniqid('', true), -6); }
                $tries++;
            } while ($exists > 0 && $tries < 5);
        }
        if (strlen($sku) < 3 || strlen($sku) > 30) { throw new Exception('SKU inválido'); }
        if (strlen($nombre) < 3 || strlen($nombre) > 120) { throw new Exception('Nombre inválido'); }
        if ($descripcion !== null && strlen($descripcion) > 500) { throw new Exception('Descripción demasiado larga'); }
        if ($ubicacion !== null && strlen($ubicacion) > 60) { throw new Exception('Ubicación demasiado larga'); }
        if ($numero_serie_lote !== null && strlen($numero_serie_lote) > 50) { throw new Exception('Serie/Lote demasiado largo'); }
        if ($id_producto > 0 && empty($sku)) throw new Exception('El SKU es obligatorio');
        if (empty($nombre)) throw new Exception('El nombre es obligatorio');
        if ($precio_venta <= 0) throw new Exception('El precio de venta debe ser mayor a 0');
        if ($precio_compra < 0) throw new Exception('Precio de compra inválido');
        if ($stock_actual < 0 || $stock_minimo < 0 || $stock_maximo < 0) throw new Exception('Stock inválido');
        if ($stock_minimo > $stock_maximo) throw new Exception('Stock mínimo no puede ser mayor al máximo');
        if ($es_series && empty($numero_serie_lote)) throw new Exception('Serie/Lote requerido');
        if ($fecha_vencimiento !== null) { $d = DateTime::createFromFormat('Y-m-d', $fecha_vencimiento); if (!$d || $d->format('Y-m-d') !== $fecha_vencimiento) { throw new Exception('Fecha de vencimiento inválida'); } }
        if ($id_categoria !== null) { $t=$conexion->prepare("SELECT COUNT(*) c FROM categorias WHERE id_categoria=? AND activo=1"); $t->bind_param("i", $id_categoria); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c==0){ throw new Exception('Categoría inválida'); } }
        if ($id_proveedor !== null) { $t=$conexion->prepare("SELECT COUNT(*) c FROM proveedores WHERE id_proveedor=? AND activo=1"); $t->bind_param("i", $id_proveedor); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c==0){ throw new Exception('Proveedor inválido'); } }
        if ($id_unidad !== null) { $t=$conexion->prepare("SELECT COUNT(*) c FROM unidades_medida WHERE id_unidad=?"); $t->bind_param("i", $id_unidad); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c==0){ throw new Exception('Unidad inválida'); } }
        if ($id_marca !== null) { $t=$conexion->prepare("SELECT COUNT(*) c FROM marcas WHERE id_marca=? AND activo=1"); $t->bind_param("i", $id_marca); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c==0){ throw new Exception('Marca inválida'); } }
        if ($id_producto > 0) { $t=$conexion->prepare("SELECT COUNT(*) c FROM productos WHERE sku=? AND id_producto!=? AND deleted_at IS NULL"); $t->bind_param("si", $sku, $id_producto); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c>0){ throw new Exception('SKU ya existe'); } } else { $t=$conexion->prepare("SELECT COUNT(*) c FROM productos WHERE sku=? AND deleted_at IS NULL"); $t->bind_param("s", $sku); $t->execute(); $c=$t->get_result()->fetch_assoc()['c']; $t->close(); if($c>0){ throw new Exception('SKU ya existe'); } }
        $has_fecha_col = $conexion->query("SHOW COLUMNS FROM productos LIKE 'fecha_vencimiento'");
        if (!$has_fecha_col || $has_fecha_col->num_rows === 0) { $conexion->query("ALTER TABLE productos ADD COLUMN fecha_vencimiento DATE NULL AFTER numero_serie_lote"); }
        if ($id_producto > 0) {
            // ACTUALIZAR
            $sql = "UPDATE productos SET 
                    sku=?, nombre=?, descripcion=?, id_categoria=?, id_proveedor=?, id_unidad=?, id_marca=?,
                    stock_actual=?, stock_minimo=?, stock_maximo=?, precio_compra=?, precio_venta=?,
                    ubicacion=?, peso=?, volumen=?, activo=?, es_series=?, numero_serie_lote=?, fecha_vencimiento=?,
                    updated_at=NOW(), updated_by=?
                    WHERE id_producto=?";
            
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("sssiiiidddddsddiissii",
                $sku, $nombre, $descripcion, $id_categoria, $id_proveedor, $id_unidad, $id_marca,
                $stock_actual, $stock_minimo, $stock_maximo, $precio_compra, $precio_venta,
                $ubicacion, $peso, $volumen, $activo, $es_series, $numero_serie_lote, $fecha_vencimiento,
                $user_id, $id_producto
            );
        } else {
            // INSERTAR
            $sql = "INSERT INTO productos (
                    sku, nombre, descripcion, id_categoria, id_proveedor, id_unidad, id_marca,
                    stock_actual, stock_minimo, stock_maximo, precio_compra, precio_venta,
                    ubicacion, peso, volumen, activo, es_series, numero_serie_lote, fecha_vencimiento,
                    created_at, created_by
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)";
            
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("sssiiiidddddsddiissi",
                $sku, $nombre, $descripcion, $id_categoria, $id_proveedor, $id_unidad, $id_marca,
                $stock_actual, $stock_minimo, $stock_maximo, $precio_compra, $precio_venta,
                $ubicacion, $peso, $volumen, $activo, $es_series, $numero_serie_lote, $fecha_vencimiento,
                $user_id
            );
        }
        
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: index.php?success=1');
            exit;
        } else {
            throw new Exception('Error al guardar');
        }
        
    } catch (Exception $e) {
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'eliminar') {
    header('Content-Type: application/json');
    if (!tienePermiso('productos_crear_editar') && !tienePermiso('productos_ver_lista')) { echo json_encode(['success'=>false,'message'=>'No autorizado']); exit; }
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) { echo json_encode(['success'=>false,'message'=>'CSRF']); exit; }
    $id = intval($_POST['id']);
    $user_id = intval($_SESSION['id_usuario']);
    $sql = "UPDATE productos SET activo=0, deleted_at=NOW(), updated_by=? WHERE id_producto=?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ii", $user_id, $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Error al eliminar']);
    }
    exit;
}

// AJAX GET PRODUCTO
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_producto' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM productos WHERE id_producto=? AND deleted_at IS NULL";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    header('Content-Type: application/json');
    echo json_encode($result->num_rows > 0 ? ['success'=>true, 'producto'=>$result->fetch_assoc()] : ['success'=>false]);
    exit;
}
if (isset($_GET['ajax']) && $_GET['ajax'] === 'check_sku' && isset($_GET['sku'])) {
    header('Content-Type: application/json');
    $sku = trim($_GET['sku']);
    $idp = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($idp > 0) {
        $t = $conexion->prepare("SELECT COUNT(*) c FROM productos WHERE sku=? AND id_producto!=? AND deleted_at IS NULL");
        $t->bind_param("si", $sku, $idp);
    } else {
        $t = $conexion->prepare("SELECT COUNT(*) c FROM productos WHERE sku=? AND deleted_at IS NULL");
        $t->bind_param("s", $sku);
    }
    $t->execute();
    $c = $t->get_result()->fetch_assoc()['c'];
    $t->close();
    echo json_encode(['unique' => $c == 0]);
    exit;
}

// ============================================
// OBTENER DATOS PARA LA VISTA
// ============================================
if (!tienePermiso('productos_ver_lista')) {
    require_once __DIR__ . '/../../includes/header.php';
    echo "<div class='alert alert-danger'>No tienes permiso para ver productos.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}
$categorias_res = $conexion->query("SELECT id_categoria,nombre FROM categorias WHERE activo=1 ORDER BY nombre");
$proveedores_res = $conexion->query("SELECT id_proveedor,nombre_proveedor FROM proveedores WHERE activo=1 ORDER BY nombre_proveedor");
$unidades_res = $conexion->query("SELECT id_unidad,nombre_unidad,abreviatura FROM unidades_medida WHERE activo=1 ORDER BY nombre_unidad");
$marcas_res = $conexion->query("SELECT id_marca,nombre_marca FROM marcas WHERE activo=1 ORDER BY nombre_marca");
$marcas_res = $conexion->query("SELECT id_marca,nombre_marca FROM marcas WHERE activo=1 ORDER BY nombre_marca");

$f_categoria = isset($_GET['f_categoria']) && $_GET['f_categoria']!=='' ? (int)$_GET['f_categoria'] : null;
$f_proveedor = isset($_GET['f_proveedor']) && $_GET['f_proveedor']!=='' ? (int)$_GET['f_proveedor'] : null;
$f_marca = isset($_GET['f_marca']) && $_GET['f_marca']!=='' ? (int)$_GET['f_marca'] : null;
$has_marcas_tbl = $conexion->query("SHOW TABLES LIKE 'marcas'");
$has_marcas_col = $conexion->query("SHOW COLUMNS FROM productos LIKE 'id_marca'");
$has_deleted_col = $conexion->query("SHOW COLUMNS FROM productos LIKE 'deleted_at'");
$has_marcas = ($has_marcas_tbl && $has_marcas_tbl->num_rows>0) && ($has_marcas_col && $has_marcas_col->num_rows>0);
$where = ($has_deleted_col && $has_deleted_col->num_rows>0) ? "p.deleted_at IS NULL" : "1=1";
if ($f_categoria) { $where .= " AND p.id_categoria=".$f_categoria; }
if ($f_proveedor) { $where .= " AND p.id_proveedor=".$f_proveedor; }
if ($has_marcas && $f_marca) { $where .= " AND p.id_marca=".$f_marca; }
$sql_productos = "SELECT p.*, c.nombre as nombre_categoria, pr.nombre_proveedor, u.abreviatura" . ($has_marcas ? ", m.nombre_marca" : "") . "
                  FROM productos p
                  LEFT JOIN categorias c ON p.id_categoria=c.id_categoria
                  LEFT JOIN proveedores pr ON p.id_proveedor=pr.id_proveedor
                  LEFT JOIN unidades_medida u ON p.id_unidad=u.id_unidad" . ($has_marcas ? "\n                  LEFT JOIN marcas m ON p.id_marca=m.id_marca" : "") . "
                  WHERE $where ORDER BY p.nombre";
$productos_res = $conexion->query($sql_productos);
if (!$productos_res) {
    $sql_productos = "SELECT * FROM productos p WHERE $where ORDER BY p.nombre";
    $productos_res = $conexion->query($sql_productos);
}
$total_productos = $productos_res ? $productos_res->num_rows : 0;

$where_activos = ($has_deleted_col && $has_deleted_col->num_rows>0) ? "activo=1 AND deleted_at IS NULL" : "activo=1";
$r = $conexion->query("SELECT COUNT(*) as t FROM productos WHERE $where_activos AND stock_actual<=stock_minimo");
$productos_bajo_stock = $r ? $r->fetch_assoc()['t'] : 0;

$r = $conexion->query("SELECT COUNT(*) as t FROM productos WHERE $where_activos AND stock_actual=0");
$productos_sin_stock = $r ? $r->fetch_assoc()['t'] : 0;

$r = $conexion->query("SELECT SUM(stock_actual*precio_venta) as t FROM productos WHERE $where_activos");
$valor_inventario = $r ? $r->fetch_assoc()['t'] : 0;

// AHORA SÍ INCLUIR EL HEADER
require_once __DIR__ . '/../../includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--color-primary:#e60023;--color-accent:#ff3b3b;--color-primary-dark:#990014;--color-accent-dark:#ff1f1f}
body{font-family:'Inter',sans-serif!important;background:#f8fafc}
.page-header{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff;padding:2rem;margin:-1.5rem -1.5rem 2rem -1.5rem;border-radius:0 0 24px 24px;box-shadow:0 8px 24px rgba(44,62,80,.15);position:relative;overflow:hidden}
.page-header::before{content:'';position:absolute;top:0;left:0;right:0;bottom:0;background-image:linear-gradient(30deg,transparent 0%,transparent 49%,rgba(255,59,59,.08) 49%,rgba(255,59,59,.08) 51%,transparent 51%,transparent 100%);background-size:60px 60px}
.page-header::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--color-accent)}
.page-header .container-fluid{position:relative;z-index:2}
.page-title{font-size:2rem;font-weight:800;margin:0;display:flex;align-items:center;gap:1rem}
.page-title i{color:#fff}
.page-subtitle{color:rgba(236,240,241,.9);margin:.5rem 0 0 0}
.stat-card{background:#fff;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08);border-top:3px solid var(--stat-color);transition:all .3s}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 8px 20px rgba(44,62,80,.15)}
.stat-card.primary{--stat-color:var(--color-primary)}
.stat-card.accent{--stat-color:var(--color-accent)}
.stat-card.warning{--stat-color:#f39c12}
.stat-card.danger{--stat-color:#e74c3c}
.stat-icon{width:55px;height:55px;background:var(--stat-color);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;margin-bottom:1rem}
.stat-number{font-size:2rem;font-weight:800;color:var(--stat-color)}
.stat-label{color:#64748b;font-weight:600;margin-top:.5rem}
.toolbar{background:#fff;border-radius:16px;padding:1.5rem;margin-bottom:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08)}
.filters{display:grid;grid-template-columns:repeat(3,minmax(180px,1fr)) auto auto;gap:.75rem;align-items:center}
@media (max-width:768px){.filters{grid-template-columns:1fr}}
.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.75rem 1.5rem;border-radius:12px;font-weight:600;border:none;box-shadow:0 4px 12px rgba(255,59,59,.3);transition:all .3s}
.btn-primary-custom:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(255,59,59,.4);color:#fff}
.table-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.table-custom thead{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff}
.table-custom thead th{padding:1.25rem 1rem;font-weight:700;font-size:.85rem;text-transform:uppercase;border:none}
.table-custom tbody tr{transition:all .3s;border-bottom:1px solid #e2e8f0}
.table-custom tbody tr:hover{background:#f8fafc;transform:translateX(4px)}
.table-custom tbody td{padding:1.25rem 1rem;vertical-align:middle}
.badge-stock{padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem;display:inline-flex;align-items:center;gap:.5rem}
.badge-ok{background:linear-gradient(135deg,#1abc9c 0%,#16a085 100%);color:#fff}
.badge-low{background:linear-gradient(135deg,#f39c12 0%,#e67e22 100%);color:#fff}
.badge-out{background:linear-gradient(135deg,#e74c3c 0%,#c0392b 100%);color:#fff}
.badge-active{background:linear-gradient(135deg,#10b981 0%,#059669 100%);color:#fff}
.badge-inactive{background:linear-gradient(135deg,#94a3b8 0%,#64748b 100%);color:#fff}
.btn-action{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;border:none;cursor:pointer;transition:all .3s;margin:0 2px}
.btn-edit{background:#f59e0b;color:#fff}
.btn-delete{background:#ef4444;color:#fff}
.btn-action:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.2)}
.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control,.form-select{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem;transition:all .3s}
.form-control:focus,.form-select:focus{border-color:var(--color-accent);box-shadow:0 0 0 4px rgba(255,59,59,.15)}
.modal-content{border-radius:20px;border:none}
.modal-header{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff;border-radius:20px 20px 0 0;padding:1.5rem 2rem;border:none}
.form-section-title{font-weight:700;color:var(--color-primary);margin:1.5rem 0 1rem 0;padding-bottom:.5rem;border-bottom:2px solid var(--color-accent);font-size:1rem}
</style>

<div class="container-fluid" style="padding:1.5rem">
<div class="page-header">
<div class="container-fluid">
<h1 class="page-title"><i class="fas fa-boxes"></i>Gestión de Productos</h1>
<p class="page-subtitle">Administra tu inventario de productos de forma eficiente</p>
</div></div>

<?php if(isset($_GET['success'])):?>
<div class="alert alert-success alert-dismissible fade show">
<i class="fas fa-check-circle me-2"></i>✅ <strong>¡Producto guardado correctamente!</strong>
<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<?php if(isset($_GET['deleted'])):?>
<div class="alert alert-success alert-dismissible fade show">
<i class="fas fa-check-circle me-2"></i>Producto eliminado correctamente
<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<?php if(isset($_GET['error'])):?>
<div class="alert alert-danger alert-dismissible fade show">
<i class="fas fa-exclamation-circle me-2"></i><strong>Error:</strong> <?=htmlspecialchars($_GET['error'])?>
<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<div class="row g-3 mb-4">
<div class="col-xl-3 col-md-6"><div class="stat-card primary"><div class="stat-icon"><i class="fas fa-box"></i></div><div class="stat-number"><?=number_format($total_productos)?></div><div class="stat-label">Total Productos</div></div></div>
<div class="col-xl-3 col-md-6"><div class="stat-card accent"><div class="stat-icon"><i class="fas fa-dollar-sign"></i></div><div class="stat-number"><?= getMoneda() ?> <?=number_format((float)$valor_inventario,2)?></div><div class="stat-label">Valor Inventario</div></div></div>
<div class="col-xl-3 col-md-6"><div class="stat-card warning"><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-number"><?=number_format($productos_bajo_stock)?></div><div class="stat-label">Stock Bajo</div></div></div>
<div class="col-xl-3 col-md-6"><div class="stat-card danger"><div class="stat-icon"><i class="fas fa-times-circle"></i></div><div class="stat-number"><?=number_format($productos_sin_stock)?></div><div class="stat-label">Sin Stock</div></div></div>
</div>

<div class="toolbar">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div class="d-flex align-items-center gap-2 flex-grow-1" style="max-width:680px">
      <i class="fas fa-search text-secondary"></i>
      <input type="text" id="searchInput" class="form-control" placeholder="Buscar productos...">
    </div>
    <button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#productoModal" onclick="nuevoProducto()">
      <i class="fas fa-plus me-2"></i>Nuevo Producto
    </button>
  </div>
  <form method="GET" class="filters mt-3">
    <select name="f_categoria" class="form-select form-select-sm">
      <option value="">Todas las categorías</option>
      <?php if($categorias_res){ mysqli_data_seek($categorias_res,0); while($cat=$categorias_res->fetch_assoc()){ ?>
        <option value="<?= $cat['id_categoria'] ?>" <?= isset($_GET['f_categoria']) && (int)$_GET['f_categoria']==(int)$cat['id_categoria']?'selected':'' ?>><?= htmlspecialchars($cat['nombre']) ?></option>
      <?php }} ?>
    </select>
    <select name="f_proveedor" class="form-select form-select-sm">
      <option value="">Todos los proveedores</option>
      <?php if($proveedores_res){ mysqli_data_seek($proveedores_res,0); while($prov=$proveedores_res->fetch_assoc()){ ?>
        <option value="<?= $prov['id_proveedor'] ?>" <?= isset($_GET['f_proveedor']) && (int)$_GET['f_proveedor']==(int)$prov['id_proveedor']?'selected':'' ?>><?= htmlspecialchars($prov['nombre_proveedor']) ?></option>
      <?php }} ?>
    </select>
    <select name="f_marca" class="form-select form-select-sm">
      <option value="">Todas las marcas</option>
      <?php if(isset($marcas_res) && $marcas_res){ mysqli_data_seek($marcas_res,0); while($m=$marcas_res->fetch_assoc()){ ?>
        <option value="<?= $m['id_marca'] ?>" <?= isset($_GET['f_marca']) && (int)$_GET['f_marca']==(int)$m['id_marca']?'selected':'' ?>><?= htmlspecialchars($m['nombre_marca']) ?></option>
      <?php }} ?>
    </select>
    <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-filter me-1"></i>Filtrar</button>
    <a href="index.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1"></i>Limpiar</a>
  </form>
</div>

<div class="table-card">
<div class="table-responsive">
<table class="table table-custom table-hover" id="tablaProductos">
<thead><tr><th>ID</th><th>SKU</th><th>PRODUCTO</th><th>CATEGORÍA</th><th>MARCA</th><th>PROVEEDOR</th><th>STOCK</th><th>P.VENTA</th><th>VENCIMIENTO</th><th>ESTADO</th><th class="text-center">ACCIONES</th></tr></thead>
<tbody>
<?php if($productos_res && $productos_res->num_rows>0): while($p=$productos_res->fetch_assoc()):
$stock=floatval($p['stock_actual']);
$stock_min=floatval($p['stock_minimo']);
$badge_class = $stock<=0 ? 'badge-out' : ($stock<=$stock_min ? 'badge-low' : 'badge-ok');
$badge_icon = $stock<=0 ? 'times' : ($stock<=$stock_min ? 'exclamation' : 'check');
?>
<tr>
<td><strong>#<?=$p['id_producto']?></strong></td>
<td><code style="background:#f1f5f9;padding:.25rem .5rem;border-radius:4px"><?=htmlspecialchars($p['sku'])?></code></td>
<td><strong><?=htmlspecialchars($p['nombre'])?></strong></td>
<td><?= $p['nombre_categoria'] ? htmlspecialchars($p['nombre_categoria']) : 'Sin categoría' ?></td>
<td><?= isset($p['nombre_marca']) && $p['nombre_marca'] ? htmlspecialchars($p['nombre_marca']) : 'Sin marca' ?></td>
<td><?= $p['nombre_proveedor'] ? htmlspecialchars($p['nombre_proveedor']) : 'Sin proveedor' ?></td>
<td><span class="badge-stock <?=$badge_class?>"><i class="fas fa-<?=$badge_icon?>"></i> <?=number_format($stock,2)?></span> <small style="color:#64748b;margin-left:.5rem">min: <?=number_format($stock_min,2)?></small></td>
<td><strong><?= getMoneda() ?> <?=number_format((float)$p['precio_venta'],2)?></strong></td>
<td><?= (isset($p['fecha_vencimiento']) && $p['fecha_vencimiento']) ? htmlspecialchars($p['fecha_vencimiento']) : '—' ?></td>
<td><span class="badge-stock <?=$p['activo']?'badge-active':'badge-inactive'?>"><i class="fas fa-<?=$p['activo']?'check':'times'?>-circle"></i><?=$p['activo']?'Activo':'Inactivo'?></span></td>
<td class="text-center">
<button class="btn-action btn-edit" onclick="editarProducto(<?=$p['id_producto']?>)" title="Editar"><i class="fas fa-edit"></i></button>
<button class="btn-action btn-delete" onclick="eliminarProducto(<?=$p['id_producto']?>)" title="Eliminar"><i class="fas fa-trash"></i></button>
</td>
</tr>
<?php endwhile; else:?>
<tr><td colspan="10" class="text-center" style="padding:3rem">
<i class="fas fa-box-open" style="font-size:4rem;color:#cbd5e1;display:block;margin-bottom:1rem"></i>
<p style="color:#64748b;font-size:1.2rem;margin:0">No hay productos registrados</p>
<button class="btn-primary-custom mt-3" data-bs-toggle="modal" data-bs-target="#productoModal" onclick="nuevoProducto()"><i class="fas fa-plus me-2"></i>Agregar Primer Producto</button>
</td></tr>
<?php endif;?>
</tbody>
</table>
</div></div>
</div>

<div class="modal fade" id="productoModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"><i class="fas fa-box me-2"></i><span id="modalTitle">Nuevo Producto</span></h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form id="formProducto" method="POST" action="index.php">
<input type="hidden" name="action" value="guardar">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<input type="hidden" name="id_producto" id="id_producto">
<div class="modal-body" style="padding:2rem">

<div class="form-section-title"><i class="fas fa-info-circle me-2"></i>Información Básica</div>
<div class="row">
<div class="col-md-6 mb-3"><label class="form-label">SKU</label><input type="text" class="form-control" name="sku" id="sku" minlength="3" maxlength="30" pattern="^[A-Za-z0-9._-]+$" placeholder="Autogenerado si lo dejas vacío"></div>
<div class="col-md-6 mb-3"><label class="form-label">Nombre <span class="text-danger">*</span></label><input type="text" class="form-control" name="nombre" id="nombre" required minlength="3" maxlength="120" placeholder="Ej: Laptop HP"></div>
</div>
<div class="row">
<div class="col-md-3 mb-3"><label class="form-label">Categoría</label><select class="form-select" name="id_categoria" id="id_categoria"><option value="">Sin categoría</option><?php if($categorias_res): mysqli_data_seek($categorias_res,0); while($cat=$categorias_res->fetch_assoc()):?><option value="<?=$cat['id_categoria']?>"><?=htmlspecialchars($cat['nombre'])?></option><?php endwhile; endif;?></select></div>
<div class="col-md-3 mb-3"><label class="form-label">Proveedor</label><select class="form-select" name="id_proveedor" id="id_proveedor"><option value="">Sin proveedor</option><?php if($proveedores_res): mysqli_data_seek($proveedores_res,0); while($prov=$proveedores_res->fetch_assoc()):?><option value="<?=$prov['id_proveedor']?>"><?=htmlspecialchars($prov['nombre_proveedor'])?></option><?php endwhile; endif;?></select></div>
<div class="col-md-3 mb-3"><label class="form-label">Marca</label><select class="form-select" name="id_marca" id="id_marca"><option value="">Sin marca</option><?php if($marcas_res): mysqli_data_seek($marcas_res,0); while($m=$marcas_res->fetch_assoc()):?><option value="<?=$m['id_marca']?>"><?=htmlspecialchars($m['nombre_marca'])?></option><?php endwhile; endif;?></select></div>
<div class="col-md-3 mb-3"><label class="form-label">Unidad</label><select class="form-select" name="id_unidad" id="id_unidad"><option value="">Seleccionar...</option><?php if($unidades_res): mysqli_data_seek($unidades_res,0); while($uni=$unidades_res->fetch_assoc()):?><option value="<?=$uni['id_unidad']?>"><?=htmlspecialchars($uni['nombre_unidad'].' ('.$uni['abreviatura'].')')?></option><?php endwhile; endif;?></select></div>
</div>
<div class="mb-3"><label class="form-label">Descripción</label><textarea class="form-control" name="descripcion" id="descripcion" rows="2" maxlength="500"></textarea></div>

<div class="form-section-title"><i class="fas fa-cubes me-2"></i>Control de Stock</div>
<div class="row">
<div class="col-md-4 mb-3"><label class="form-label">Stock Actual</label><input type="number" class="form-control" name="stock_actual" id="stock_actual" step="0.01" min="0" placeholder="Unidades"></div>
<div class="col-md-4 mb-3"><label class="form-label">Stock Mínimo</label><input type="number" class="form-control" name="stock_minimo" id="stock_minimo" step="0.01" min="0" placeholder="Unidades"></div>
<div class="col-md-4 mb-3"><label class="form-label">Stock Máximo</label><input type="number" class="form-control" name="stock_maximo" id="stock_maximo" step="0.01" min="0" placeholder="Unidades"></div>
</div>

<div class="form-section-title"><i class="fas fa-dollar-sign me-2"></i>Precios</div>
<div class="row">
<div class="col-md-6 mb-3"><label class="form-label">Precio Compra</label><input type="number" class="form-control" name="precio_compra" id="precio_compra" step="0.01" min="0" placeholder="0.00"></div>
<div class="col-md-6 mb-3"><label class="form-label">Precio Venta <span class="text-danger">*</span></label><input type="number" class="form-control" name="precio_venta" id="precio_venta" step="0.01" min="0.01" required placeholder="0.00"></div>
</div>

<div class="form-section-title"><i class="fas fa-plus-circle me-2"></i>Información Adicional</div>
<div class="row">
<div class="col-md-4 mb-3"><label class="form-label">Ubicación</label><input type="text" class="form-control" name="ubicacion" id="ubicacion" maxlength="60" pattern="^[A-Za-z0-9 _\/\-]+$" placeholder="Ej: Almacén 1"></div>
<div class="col-md-4 mb-3"><label class="form-label">Peso (Kg)</label><input type="number" class="form-control" name="peso" id="peso" step="0.001" min="0" placeholder="0.000"></div>
<div class="col-md-4 mb-3"><label class="form-label">Volumen (m³)</label><input type="number" class="form-control" name="volumen" id="volumen" step="0.001" min="0" placeholder="0.000"></div>
</div>
        <div class="row">
            <div class="col-md-6 mb-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="es_series" id="es_series"><label class="form-check-label" for="es_series">Producto con Serie/Lote</label></div></div>
            <div class="col-md-6 mb-3" id="serieContainer" style="display:none"><input type="text" class="form-control" name="numero_serie_lote" id="numero_serie_lote" maxlength="50" pattern="^[A-Za-z0-9._-]+$" placeholder="Número de Serie/Lote"></div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Fecha de Vencimiento</label><input type="date" class="form-control" name="fecha_vencimiento" id="fecha_vencimiento"></div>
        </div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="activo" id="activo" checked><label class="form-check-label" for="activo">Producto Activo</label></div>

</div>
<div class="modal-footer" style="background:#f8fafc;padding:1.5rem">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-2"></i>Cancelar</button>
<button type="submit" class="btn-primary-custom"><i class="fas fa-save me-2"></i>Guardar Producto</button>
</div>
</form>
</div></div></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('searchInput').addEventListener('keyup',function(){const t=this.value.toLowerCase();document.querySelectorAll('#tablaProductos tbody tr').forEach(r=>{if(r.cells.length>1)r.style.display=r.textContent.toLowerCase().includes(t)?'':'none'})});
document.getElementById('es_series').addEventListener('change',function(){document.getElementById('serieContainer').style.display=this.checked?'block':'none'});
function nuevoProducto(){document.getElementById('formProducto').reset();document.getElementById('modalTitle').textContent='Nuevo Producto';document.getElementById('id_producto').value='';document.getElementById('serieContainer').style.display='none';setupPlaceholders()}
document.getElementById('formProducto').addEventListener('submit',async function(e){e.preventDefault();const id=document.getElementById('id_producto').value||0;const sku=document.getElementById('sku').value.trim(),nombre=document.getElementById('nombre').value.trim(),precioVenta=parseFloat(document.getElementById('precio_venta').value),precioCompra=parseFloat(document.getElementById('precio_compra').value||0),stockActual=parseFloat(document.getElementById('stock_actual').value||0),stockMin=parseFloat(document.getElementById('stock_minimo').value||0),stockMax=parseFloat(document.getElementById('stock_maximo').value||0),esSeries=document.getElementById('es_series').checked,serie=document.getElementById('numero_serie_lote').value.trim();if(id>0&&(!sku)){Swal.fire('Error','El SKU es obligatorio','error');return}if(sku&&(sku.length<3||sku.length>30||!/^[A-Za-z0-9._-]+$/.test(sku))){Swal.fire('Error','SKU inválido','error');return}if(!nombre){Swal.fire('Error','El nombre es obligatorio','error');return}if(nombre.length<3||nombre.length>120){Swal.fire('Error','Nombre inválido','error');return}if(!precioVenta||precioVenta<=0){Swal.fire('Error','El precio de venta debe ser mayor a 0','error');return}if(precioCompra<0){Swal.fire('Error','Precio de compra inválido','error');return}if(stockActual<0||stockMin<0||stockMax<0){Swal.fire('Error','Stock inválido','error');return}if(stockMin>stockMax){Swal.fire('Error','Stock mínimo no puede ser mayor al máximo','error');return}if(esSeries&&(!serie||serie.length>50||!/^[A-Za-z0-9._-]+$/.test(serie))){Swal.fire('Error','Serie/Lote inválido','error');return}if(sku){const r=await fetch(`index.php?ajax=check_sku&sku=${encodeURIComponent(sku)}&id=${id}`);const j=await r.json();if(!j.unique){Swal.fire('Error','SKU ya existe','error');return}}Swal.fire({title:'Guardando...',html:'<div class="spinner-border text-primary mt-3"></div>',allowOutsideClick:false,showConfirmButton:false});this.submit()});
function editarProducto(id){Swal.fire({title:'Cargando...',html:'<div class="spinner-border text-primary mt-3"></div>',allowOutsideClick:false,showConfirmButton:false});fetch(`index.php?ajax=get_producto&id=${id}`).then(r=>r.json()).then(data=>{Swal.close();if(data.success){const p=data.producto;document.getElementById('modalTitle').textContent='Editar Producto';document.getElementById('id_producto').value=p.id_producto;document.getElementById('sku').value=p.sku;document.getElementById('nombre').value=p.nombre;document.getElementById('descripcion').value=p.descripcion||'';document.getElementById('id_categoria').value=p.id_categoria||'';document.getElementById('id_proveedor').value=p.id_proveedor||'';document.getElementById('id_marca').value=p.id_marca||'';document.getElementById('id_unidad').value=p.id_unidad||'';document.getElementById('stock_actual').value=p.stock_actual;document.getElementById('stock_minimo').value=p.stock_minimo;document.getElementById('stock_maximo').value=p.stock_maximo;document.getElementById('precio_compra').value=p.precio_compra;document.getElementById('precio_venta').value=p.precio_venta;document.getElementById('ubicacion').value=p.ubicacion||'';document.getElementById('peso').value=p.peso||'';document.getElementById('volumen').value=p.volumen||'';document.getElementById('activo').checked=p.activo==1;document.getElementById('es_series').checked=p.es_series==1;document.getElementById('numero_serie_lote').value=p.numero_serie_lote||'';document.getElementById('fecha_vencimiento').value=p.fecha_vencimiento||'';document.getElementById('serieContainer').style.display=p.es_series?'block':'none';new bootstrap.Modal(document.getElementById('productoModal')).show()}else{Swal.fire('Error','No se pudo cargar','error')}}).catch(err=>{Swal.close();Swal.fire('Error','Error al cargar','error')})}
function eliminarProducto(id){Swal.fire({title:'¿Estás seguro?',text:"No se puede deshacer",icon:'warning',showCancelButton:true,confirmButtonColor:'#e74c3c',cancelButtonColor:'#6c757d',confirmButtonText:'Sí, eliminar',cancelButtonText:'Cancelar'}).then(async result=>{if(result.isConfirmed){const fd=new FormData();fd.append('action','eliminar');fd.append('id',id);fd.append('csrf_token','<?= $_SESSION['csrf_token'] ?>');const r=await fetch('index.php',{method:'POST',body:fd});const j=await r.json();if(j.success){Swal.fire('Eliminado','Producto eliminado correctamente','success').then(()=>window.location.reload());}else{Swal.fire('Error',j.message||'Error al eliminar','error');}}})}
setTimeout(()=>document.querySelectorAll('.alert').forEach(a=>new bootstrap.Alert(a).close()),5000);
</script>
<script>
function setupPlaceholders(){
  const fields=[
    {id:'sku',ph:'Autogenerado si lo dejas vacío'},
    {id:'stock_actual',ph:'Unidades'},
    {id:'stock_minimo',ph:'Unidades'},
    {id:'stock_maximo',ph:'Unidades'},
    {id:'precio_compra',ph:'0.00'},
    {id:'precio_venta',ph:'0.00'},
    {id:'peso',ph:'0.000'},
    {id:'volumen',ph:'0.000'},
    {id:'ubicacion',ph:'Ej: Almacén 1'}
  ];
  fields.forEach(f=>{
    const el=document.getElementById(f.id);
    if(!el) return;
    el.placeholder=f.ph;
    el.addEventListener('focus',()=>{el.placeholder='';});
    el.addEventListener('blur',()=>{if(!el.value) el.placeholder=f.ph;});
  });
}
document.addEventListener('DOMContentLoaded',setupPlaceholders);
</script>

<?php require_once __DIR__.'/../../includes/footer.php'?>
