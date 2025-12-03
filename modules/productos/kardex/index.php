<?php
session_start();
require_once __DIR__ . '/../../../config/database.php';

// ============================================
// PROCESAR ACCIONES ANTES DEL HTML
// ============================================

// REGISTRAR MOVIMIENTO MANUAL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_movimiento') {
    try {
        $id_producto = intval($_POST['id_producto']);
        $tipo_movimiento = $_POST['tipo_movimiento'];
        $cantidad = floatval($_POST['cantidad']);
        $observaciones = !empty($_POST['observaciones']) ? trim($_POST['observaciones']) : null;
        $id_usuario = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 1;
        
        if ($cantidad <= 0) throw new Exception('La cantidad debe ser mayor a 0');
        
        // Obtener stock actual del producto
        $sql_stock = "SELECT stock_actual FROM productos WHERE id_producto = ?";
        $stmt = $conexion->prepare($sql_stock);
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result = $stmt->get_result();
        $producto = $result->fetch_assoc();
        $stock_anterior = floatval($producto['stock_actual']);
        
        // Calcular nuevo stock
        if ($tipo_movimiento === 'entrada') {
            $stock_nuevo = $stock_anterior + $cantidad;
        } elseif ($tipo_movimiento === 'salida') {
            if ($cantidad > $stock_anterior) {
                throw new Exception('Stock insuficiente. Stock actual: ' . $stock_anterior);
            }
            $stock_nuevo = $stock_anterior - $cantidad;
        } else { // ajuste
            $stock_nuevo = $cantidad;
        }
        
        // Iniciar transacción
        $conexion->begin_transaction();
        
        // Mapear tipo para esquema de BD
        $tipo_db = $tipo_movimiento === 'entrada' ? 'ajuste_positivo' : ($tipo_movimiento === 'salida' ? 'ajuste_negativo' : (($cantidad >= $stock_anterior) ? 'ajuste_positivo' : 'ajuste_negativo'));

        // Insertar movimiento
        $sql_mov = "INSERT INTO movimientos_inventario 
                    (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, fecha, id_usuario, referencia_id) 
                    VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)";
        $stmt_mov = $conexion->prepare($sql_mov);
        $referencia = null;
        $stmt_mov->bind_param("isiiiii", $id_producto, $tipo_db, $cantidad, $stock_anterior, $stock_nuevo, $id_usuario, $referencia);
        $stmt_mov->execute();
        
        // Actualizar stock del producto
        $sql_update = "UPDATE productos SET stock_actual = ?, updated_at = NOW(), updated_by = ? WHERE id_producto = ?";
        $stmt_update = $conexion->prepare($sql_update);
        $stmt_update->bind_param("dii", $stock_nuevo, $id_usuario, $id_producto);
        $stmt_update->execute();
        
        $conexion->commit();
        header('Location: index.php?success=1');
        exit;
        
    } catch (Exception $e) {
        $conexion->rollback();
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// AJAX: Obtener productos para el select
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_productos') {
    header('Content-Type: application/json');
    $sql = "SELECT id_producto, sku, nombre, stock_actual FROM productos WHERE activo = 1 AND deleted_at IS NULL ORDER BY nombre";
    $result = $conexion->query($sql);
    $productos = [];
    while($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
    echo json_encode($productos);
    exit;
}

// ============================================
// OBTENER DATOS PARA LA VISTA
// ============================================

// Filtros
$filtro_producto = isset($_GET['producto']) ? intval($_GET['producto']) : 0;
$filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$filtro_fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$filtro_fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$filtro_full = isset($_GET['full']) ? 1 : 0;

// Query base
$sql_movimientos = "SELECT m.*, p.nombre as nombre_producto, p.sku, u.nombre_completo as nombre_usuario
                    FROM movimientos_inventario m
                    INNER JOIN productos p ON m.id_producto = p.id_producto
                    LEFT JOIN usuarios u ON m.id_usuario = u.id_usuario
                    WHERE 1=1";

// Aplicar filtros
if ($filtro_producto > 0) {
    $sql_movimientos .= " AND m.id_producto = " . $filtro_producto;
}
if (!empty($filtro_tipo)) {
    if ($filtro_tipo === 'entrada') {
        $sql_movimientos .= " AND m.tipo_movimiento = 'compra'";
    } elseif ($filtro_tipo === 'salida') {
        $sql_movimientos .= " AND m.tipo_movimiento = 'venta'";
    } else {
        $sql_movimientos .= " AND m.tipo_movimiento IN ('ajuste_positivo','ajuste_negativo')";
    }
}
if (!empty($filtro_fecha_desde)) {
    $sql_movimientos .= " AND DATE(m.fecha) >= '" . $conexion->real_escape_string($filtro_fecha_desde) . "'";
}
if (!empty($filtro_fecha_hasta)) {
    $sql_movimientos .= " AND DATE(m.fecha) <= '" . $conexion->real_escape_string($filtro_fecha_hasta) . "'";
}

// Orden y límite
$sql_movimientos .= " ORDER BY m.fecha DESC";
if (!$filtro_full && !isset($_GET['export'])) { $sql_movimientos .= " LIMIT 500"; }

// Exportar CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=kardex_'.date('Y-m-d_His').'.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Fecha','Producto','SKU','Tipo','Cantidad','Stock Anterior','Stock Nuevo','Usuario','Referencia']);
    $res = $conexion->query($sql_movimientos);
    while($r = $res->fetch_assoc()) {
        fputcsv($out, [
            $r['id_movimiento'],
            $r['fecha'],
            $r['nombre_producto'],
            $r['sku'],
            $r['tipo_movimiento'],
            $r['cantidad'],
            $r['stock_anterior'],
            $r['stock_nuevo'],
            $r['nombre_usuario'] ?? 'Sistema',
            $r['referencia_id'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

$movimientos_res = $conexion->query($sql_movimientos);

// Estadísticas
$stats_entradas = $conexion->query("SELECT COUNT(*) as total, COALESCE(SUM(cantidad), 0) as cantidad FROM movimientos_inventario WHERE tipo_movimiento = 'compra' AND DATE(fecha) = CURDATE()");
$entradas_hoy = $stats_entradas->fetch_assoc();

$stats_salidas = $conexion->query("SELECT COUNT(*) as total, COALESCE(SUM(cantidad), 0) as cantidad FROM movimientos_inventario WHERE tipo_movimiento = 'venta' AND DATE(fecha) = CURDATE()");
$salidas_hoy = $stats_salidas->fetch_assoc();

$stats_ajustes = $conexion->query("SELECT COUNT(*) as total FROM movimientos_inventario WHERE tipo_movimiento IN ('ajuste_positivo','ajuste_negativo') AND DATE(fecha) = CURDATE()");
$ajustes_hoy = $stats_ajustes->fetch_assoc()['total'];

$total_movimientos = $movimientos_res ? $movimientos_res->num_rows : 0;

// Productos para filtro
$productos_filtro = $conexion->query("SELECT id_producto, nombre, sku FROM productos WHERE activo = 1 AND deleted_at IS NULL ORDER BY nombre");

require_once __DIR__ . '/../../../includes/header.php';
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
.stat-card{background:#fff;border-radius:16px;padding:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08);border-top:3px solid var(--stat-color);transition:all .3s;height:100%}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 8px 20px rgba(44,62,80,.15)}
.stat-card.primary{--stat-color:var(--color-primary)}
.stat-card.success{--stat-color:#10b981}
.stat-card.warning{--stat-color:#f59e0b}
.stat-card.danger{--stat-color:#ef4444}
.stat-icon{width:55px;height:55px;background:var(--stat-color);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;margin-bottom:1rem}
.stat-number{font-size:2rem;font-weight:800;color:var(--stat-color)}
.stat-label{color:#64748b;font-weight:600;margin-top:.5rem;font-size:.85rem}
.stat-sublabel{color:#94a3b8;font-size:.75rem;margin-top:.25rem}
.toolbar{background:#fff;border-radius:16px;padding:1.5rem;margin-bottom:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08)}
.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.75rem 1.5rem;border-radius:12px;font-weight:600;border:none;box-shadow:0 4px 12px rgba(255,59,59,.3);transition:all .3s}
.btn-primary-custom:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(255,59,59,.4);color:#fff}
.table-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.table-custom thead{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff}
.table-custom thead th{padding:1.25rem 1rem;font-weight:700;font-size:.85rem;text-transform:uppercase;border:none}
.table-custom tbody tr{transition:all .3s;border-bottom:1px solid #e2e8f0}
.table-custom tbody tr:hover{background:#f8fafc}
.table-custom tbody td{padding:1rem;vertical-align:middle;font-size:.9rem}
.badge-mov{padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem;display:inline-flex;align-items:center;gap:.5rem}
.badge-entrada{background:linear-gradient(135deg,#10b981 0%,#059669 100%);color:#fff}
.badge-salida{background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%);color:#fff}
.badge-ajuste{background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff}
.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control,.form-select{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem;transition:all .3s}
.form-control:focus,.form-select:focus{border-color:var(--color-accent);box-shadow:0 0 0 4px rgba(255,59,59,.15)}
.modal-content{border-radius:20px;border:none}
.modal-header{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff;border-radius:20px 20px 0 0;padding:1.5rem 2rem;border:none}
.stock-info{background:#f8fafc;padding:1rem;border-radius:10px;border-left:4px solid var(--color-accent);margin-top:1rem}
.stock-info strong{color:var(--color-primary);font-size:1.5rem}
</style>

<div class="container-fluid" style="padding:1.5rem">
<div class="page-header">
<div class="container-fluid">
<h1 class="page-title"><i class="fas fa-exchange-alt"></i>Kardex - Movimientos de Inventario</h1>
<p class="page-subtitle">Control de entradas, salidas y ajustes de inventario</p>
</div></div>

<?php if(isset($_GET['success'])):?>
<div class="alert alert-success alert-dismissible fade show">
<i class="fas fa-check-circle me-2"></i>✅ <strong>¡Movimiento registrado correctamente!</strong>
<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<?php if(isset($_GET['error'])):?>
<div class="alert alert-danger alert-dismissible fade show">
<i class="fas fa-exclamation-circle me-2"></i><strong>Error:</strong> <?=htmlspecialchars($_GET['error'])?>
<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif;?>

<!-- Estadísticas -->
<div class="row g-3 mb-4">
<div class="col-xl-3 col-md-6">
<div class="stat-card primary">
<div class="stat-icon"><i class="fas fa-list"></i></div>
<div class="stat-number"><?=number_format($total_movimientos)?></div>
<div class="stat-label">Movimientos Mostrados</div>
</div>
</div>
<div class="col-xl-3 col-md-6">
<div class="stat-card success">
<div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
<div class="stat-number"><?=number_format($entradas_hoy['total'])?></div>
<div class="stat-label">Entradas Hoy</div>
<div class="stat-sublabel"><?=number_format($entradas_hoy['cantidad'])?> unidades</div>
</div>
</div>
<div class="col-xl-3 col-md-6">
<div class="stat-card danger">
<div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
<div class="stat-number"><?=number_format($salidas_hoy['total'])?></div>
<div class="stat-label">Salidas Hoy</div>
<div class="stat-sublabel"><?=number_format($salidas_hoy['cantidad'])?> unidades</div>
</div>
</div>
<div class="col-xl-3 col-md-6">
<div class="stat-card warning">
<div class="stat-icon"><i class="fas fa-edit"></i></div>
<div class="stat-number"><?=number_format($ajustes_hoy)?></div>
<div class="stat-label">Ajustes Hoy</div>
</div>
</div>
</div>

<!-- Toolbar -->
<div class="toolbar">
<form method="GET" class="row g-3 align-items-end">
<div class="col-md-3">
<label class="form-label">Producto</label>
<select name="producto" class="form-select">
<option value="">Todos los productos</option>
<?php while($prod = $productos_filtro->fetch_assoc()): ?>
<option value="<?=$prod['id_producto']?>" <?=$filtro_producto==$prod['id_producto']?'selected':''?>>
<?=htmlspecialchars($prod['sku'].' - '.$prod['nombre'])?>
</option>
<?php endwhile; ?>
</select>
</div>
<div class="col-md-2">
<label class="form-label">Tipo Movimiento</label>
<select name="tipo" class="form-select">
<option value="">Todos</option>
<option value="entrada" <?=$filtro_tipo=='entrada'?'selected':''?>>Entradas</option>
<option value="salida" <?=$filtro_tipo=='salida'?'selected':''?>>Salidas</option>
<option value="ajuste" <?=$filtro_tipo=='ajuste'?'selected':''?>>Ajustes</option>
</select>
</div>
<div class="col-md-2">
<label class="form-label">Fecha Desde</label>
<input type="date" name="fecha_desde" class="form-control" value="<?=$filtro_fecha_desde?>">
</div>
<div class="col-md-2">
<label class="form-label">Fecha Hasta</label>
<input type="date" name="fecha_hasta" class="form-control" value="<?=$filtro_fecha_hasta?>">
</div>
<div class="col-md-3">
<button type="submit" class="btn btn-secondary me-2">
<i class="fas fa-filter me-2"></i>Filtrar
</button>
<a href="index.php" class="btn btn-outline-secondary">
<i class="fas fa-redo me-2"></i>Limpiar
</a>
<div class="form-check d-inline-block ms-3">
  <input class="form-check-input" type="checkbox" id="chkFull" name="full" value="1" <?=$filtro_full? 'checked':''?>>
  <label class="form-check-label" for="chkFull">Histórico completo</label>
</div>
<a href="index.php?<?=http_build_query(array_filter(['producto'=>$filtro_producto?:null,'tipo'=>$filtro_tipo?:null,'fecha_desde'=>$filtro_fecha_desde?:null,'fecha_hasta'=>$filtro_fecha_hasta?:null,'full'=>$filtro_full?:null]))?>&export=1" class="btn btn-success float-end">
  <i class="fas fa-file-csv me-2"></i>Exportar CSV
</a>
<button type="button" class="btn-primary-custom float-end" data-bs-toggle="modal" data-bs-target="#movimientoModal">
<i class="fas fa-plus me-2"></i>Registrar Movimiento
</button>
</div>
</form>
</div>

<!-- Tabla -->
<div class="table-card">
<div class="table-responsive">
<table class="table table-custom table-hover">
<thead>
<tr>
<th>ID</th>
<th>FECHA Y HORA</th>
<th>PRODUCTO</th>
<th>TIPO</th>
<th>CANTIDAD</th>
<th>STOCK ANTERIOR</th>
<th>STOCK NUEVO</th>
<th>USUARIO</th>
<th>REFERENCIA</th>
</tr>
</thead>
<tbody>
<?php if($movimientos_res && $movimientos_res->num_rows>0): while($m=$movimientos_res->fetch_assoc()):
$badge_clase = ($m['tipo_movimiento']=='compra')?'badge-entrada':(($m['tipo_movimiento']=='venta')?'badge-salida':'badge-ajuste');
$icono = ($m['tipo_movimiento']=='compra')?'arrow-down':(($m['tipo_movimiento']=='venta')?'arrow-up':'edit');
?>
<tr>
<td><strong>#<?=$m['id_movimiento']?></strong></td>
<td><?=date('d/m/Y H:i', strtotime($m['fecha']))?></td>
<td>
<strong><?=htmlspecialchars($m['nombre_producto'])?></strong><br>
<small style="color:#64748b">SKU: <?=htmlspecialchars($m['sku'])?></small>
</td>
<td>
<span class="badge-mov <?=$badge_clase?>">
<i class="fas fa-<?=$icono?>"></i>
<?=ucfirst($m['tipo_movimiento'])?>
</span>
</td>
<td><strong><?=number_format($m['cantidad'],2)?></strong></td>
<td><?=number_format($m['stock_anterior'],2)?></td>
<td>
<strong style="color:var(--color-accent)"><?=number_format($m['stock_nuevo'],2)?></strong>
</td>
<td><?=htmlspecialchars($m['nombre_usuario']??'Sistema')?></td>
<td><?=htmlspecialchars($m['referencia_id']??'-')?></td>
</tr>
<?php endwhile; else:?>
<tr>
<td colspan="9" class="text-center" style="padding:3rem">
<i class="fas fa-inbox" style="font-size:4rem;color:#cbd5e1;display:block;margin-bottom:1rem"></i>
<p style="color:#64748b;font-size:1.2rem;margin:0">No hay movimientos registrados</p>
<?php if($filtro_producto>0 || !empty($filtro_tipo)): ?>
<a href="index.php" class="btn btn-secondary mt-3"><i class="fas fa-redo me-2"></i>Limpiar Filtros</a>
<?php endif; ?>
</td>
</tr>
<?php endif;?>
</tbody>
</table>
</div>
</div>
</div>

<!-- Modal Registrar Movimiento -->
<div class="modal fade" id="movimientoModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Registrar Movimiento de Inventario</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="index.php">
<input type="hidden" name="action" value="registrar_movimiento">
<div class="modal-body" style="padding:2rem">

<div class="mb-3">
<label class="form-label">Producto <span class="text-danger">*</span></label>
<select name="id_producto" id="id_producto" class="form-select" required onchange="cargarStockActual()">
<option value="">Seleccionar producto...</option>
</select>
</div>

<div id="stockInfo" class="stock-info" style="display:none">
<i class="fas fa-box me-2"></i>Stock Actual: <strong id="stockActual">0</strong> unidades
</div>

<div class="row">
<div class="col-md-6 mb-3">
<label class="form-label">Tipo de Movimiento <span class="text-danger">*</span></label>
<select name="tipo_movimiento" id="tipo_movimiento" class="form-select" required>
<option value="">Seleccionar...</option>
<option value="entrada">📥 Entrada (Agregar stock)</option>
<option value="salida">📤 Salida (Disminuir stock)</option>
<option value="ajuste">✏️ Ajuste (Establecer stock)</option>
</select>
<small class="text-muted">
<div id="ayuda_entrada" style="display:none">Suma unidades al inventario</div>
<div id="ayuda_salida" style="display:none">Resta unidades del inventario</div>
<div id="ayuda_ajuste" style="display:none">Establece un stock específico</div>
</small>
</div>

<div class="col-md-6 mb-3">
<label class="form-label">Cantidad <span class="text-danger">*</span></label>
<input type="number" name="cantidad" id="cantidad" class="form-control" step="0.01" min="0.01" required placeholder="Unidades">
</div>
</div>

<div class="mb-3">
<label class="form-label">Observaciones / Referencia</label>
<textarea name="observaciones" class="form-control" rows="3" placeholder="Ej: Compra #123, Venta #456, Ajuste por inventario físico, etc."></textarea>
</div>

</div>
<div class="modal-footer" style="background:#f8fafc;padding:1.5rem">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
<i class="fas fa-times me-2"></i>Cancelar
</button>
<button type="submit" class="btn-primary-custom">
<i class="fas fa-save me-2"></i>Registrar Movimiento
</button>
</div>
</form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Cargar productos al abrir modal
document.getElementById('movimientoModal').addEventListener('show.bs.modal', function() {
    fetch('index.php?ajax=get_productos')
        .then(r => r.json())
        .then(productos => {
            const select = document.getElementById('id_producto');
            select.innerHTML = '<option value="">Seleccionar producto...</option>';
            productos.forEach(p => {
                select.innerHTML += `<option value="${p.id_producto}" data-stock="${p.stock_actual}">${p.sku} - ${p.nombre} (Stock: ${p.stock_actual})</option>`;
            });
        });
});

// Mostrar stock actual al seleccionar producto
function cargarStockActual() {
    const select = document.getElementById('id_producto');
    const option = select.options[select.selectedIndex];
    const stock = option.getAttribute('data-stock');
    
    if (stock !== null) {
        document.getElementById('stockInfo').style.display = 'block';
        document.getElementById('stockActual').textContent = parseFloat(stock).toFixed(2);
    } else {
        document.getElementById('stockInfo').style.display = 'none';
    }
}

// Mostrar ayuda según tipo de movimiento
document.getElementById('tipo_movimiento').addEventListener('change', function() {
    document.querySelectorAll('[id^="ayuda_"]').forEach(el => el.style.display = 'none');
    if (this.value) {
        document.getElementById('ayuda_' + this.value).style.display = 'block';
    }
});

// Auto-ocultar alertas
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => new bootstrap.Alert(a).close());
}, 5000);
</script>
<script>
// Placeholder dinámico para cantidad
document.addEventListener('DOMContentLoaded',function(){
  const c=document.getElementById('cantidad');
  if(!c) return;
  const ph='Unidades';
  c.placeholder=ph;
  c.addEventListener('focus',()=>{c.placeholder='';});
  c.addEventListener('blur',()=>{if(!c.value) c.placeholder=ph;});
});
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
