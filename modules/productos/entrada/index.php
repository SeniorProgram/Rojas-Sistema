<?php
// NO llamar session_start() porque header.php ya lo hace
require_once __DIR__ . '/../../../config/database.php';

// ============================================
// GUARDAR COMPRA
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'guardar_compra') {
    try {
        if (!isset($_POST['productos']) || empty($_POST['productos'])) {
            throw new Exception('No se recibieron productos. Verifique el formulario.');
        }
        
        $id_proveedor = !empty($_POST['id_proveedor']) ? intval($_POST['id_proveedor']) : null;
        $fecha_compra = !empty($_POST['fecha_compra']) ? $_POST['fecha_compra'] : date('Y-m-d H:i:s');
        $id_usuario = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 1;
        
        $productos = json_decode($_POST['productos'], true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Error al decodificar productos: ' . json_last_error_msg());
        }
        
        if (empty($productos) || !is_array($productos)) {
            throw new Exception('Debe agregar al menos un producto al carrito');
        }
        
        $total_compra = 0;
        foreach ($productos as $prod) {
            if (!isset($prod['cantidad']) || !isset($prod['precio'])) {
                throw new Exception('Datos de producto incompletos');
            }
            $total_compra += floatval($prod['cantidad']) * floatval($prod['precio']);
        }
        
        $conexion->begin_transaction();
        
        // ✅ CORREGIDO: Ahora usa 'recibida' que SÍ está en el ENUM
        $sql_compra = "INSERT INTO compras (id_proveedor, fecha_compra, total_compra, estado, id_usuario) 
                       VALUES (?, ?, ?, 'recibida', ?)";
        $stmt_compra = $conexion->prepare($sql_compra);
        
        if (!$stmt_compra) {
            throw new Exception('Error preparando inserción de compra: ' . $conexion->error);
        }
        
        $stmt_compra->bind_param("isdi", $id_proveedor, $fecha_compra, $total_compra, $id_usuario);
        
        if (!$stmt_compra->execute()) {
            throw new Exception('Error al insertar compra: ' . $stmt_compra->error);
        }
        
        $id_compra = $conexion->insert_id;
        
        if (!$id_compra) {
            throw new Exception('No se pudo obtener el ID de la compra');
        }
        
        // 2. Insertar detalles y actualizar stock
        foreach ($productos as $prod) {
            $id_producto = intval($prod['id_producto']);
            $cantidad = intval($prod['cantidad']);
            $precio = floatval($prod['precio']);
            
            // Obtener stock actual
            $sql_stock = "SELECT stock_actual FROM productos WHERE id_producto = ?";
            $stmt_stock = $conexion->prepare($sql_stock);
            $stmt_stock->bind_param("i", $id_producto);
            $stmt_stock->execute();
            $result_stock = $stmt_stock->get_result();
            
            if ($result_stock->num_rows === 0) {
                throw new Exception("Producto con ID $id_producto no encontrado");
            }
            
            $row = $result_stock->fetch_assoc();
            $stock_anterior = floatval($row['stock_actual']);
            $stock_nuevo = $stock_anterior + $cantidad;
            
            // Insertar detalle de compra
            $sql_det = "INSERT INTO detalle_compras (id_compra, id_producto, cantidad, costo_unitario) 
                        VALUES (?, ?, ?, ?)";
            $stmt_det = $conexion->prepare($sql_det);
            
            if (!$stmt_det) {
                throw new Exception('Error preparando detalle: ' . $conexion->error);
            }
            
            $stmt_det->bind_param("iiid", $id_compra, $id_producto, $cantidad, $precio);
            
            if (!$stmt_det->execute()) {
                throw new Exception('Error al insertar detalle: ' . $stmt_det->error);
            }
            
            // Actualizar stock del producto
            $sql_upd = "UPDATE productos 
                        SET stock_actual = stock_actual + ?, 
                            precio_compra = ?, 
                            updated_at = NOW() 
                        WHERE id_producto = ?";
            $stmt_upd = $conexion->prepare($sql_upd);
            
            if (!$stmt_upd) {
                throw new Exception('Error preparando actualización de stock: ' . $conexion->error);
            }
            
            $stmt_upd->bind_param("idi", $cantidad, $precio, $id_producto);
            
            if (!$stmt_upd->execute()) {
                throw new Exception('Error al actualizar stock: ' . $stmt_upd->error);
            }
            
            // Registrar en kardex (tipo compra y referencia a ID compra)
            $sql_kardex = "INSERT INTO movimientos_inventario 
                          (id_producto, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, fecha, id_usuario, referencia_id) 
                          VALUES (?, 'compra', ?, ?, ?, NOW(), ?, ?)";
            $stmt_kardex = $conexion->prepare($sql_kardex);
            if (!$stmt_kardex) { throw new Exception('Error preparando kardex: ' . $conexion->error); }
            $cantidad_i = (int)$cantidad;
            $stock_ant_i = (int)$stock_anterior;
            $stock_nue_i = (int)$stock_nuevo;
            $stmt_kardex->bind_param("iiiiii", $id_producto, $cantidad_i, $stock_ant_i, $stock_nue_i, $id_usuario, $id_compra);
            if (!$stmt_kardex->execute()) { throw new Exception('Error al registrar en kardex: ' . $stmt_kardex->error); }
        }
        
        $conexion->commit();
        
        header('Location: index.php?success=1&id=' . $id_compra);
        exit;
        
    } catch (Exception $e) {
        if (isset($conexion)) {
            $conexion->rollback();
        }
        error_log("Error en compra: " . $e->getMessage());
        header('Location: index.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// ============================================
// AJAX
// ============================================
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    if ($_GET['ajax'] === 'get_productos') {
        $sql = "SELECT id_producto, sku, nombre, stock_actual, precio_compra 
                FROM productos 
                WHERE activo = 1 AND deleted_at IS NULL 
                ORDER BY nombre";
        $result = $conexion->query($sql);
        $productos = [];
        while($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
        echo json_encode($productos);
        exit;
    }
    
    if ($_GET['ajax'] === 'ver_detalle' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        
        $sql_compra = "SELECT c.*, p.nombre_proveedor, u.nombre_completo 
                       FROM compras c 
                       LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor 
                       LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario 
                       WHERE c.id_compra = ?";
        $stmt = $conexion->prepare($sql_compra);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $compra = $stmt->get_result()->fetch_assoc();
        
        $sql_detalle = "SELECT d.*, pr.nombre, pr.sku, 
                        (d.cantidad * d.costo_unitario) as subtotal 
                        FROM detalle_compras d 
                        INNER JOIN productos pr ON d.id_producto = pr.id_producto 
                        WHERE d.id_compra = ?";
        $stmt = $conexion->prepare($sql_detalle);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $detalle = [];
        while($row = $result->fetch_assoc()) {
            $detalle[] = $row;
        }
        
        echo json_encode(['compra' => $compra, 'detalle' => $detalle]);
        exit;
    }
}

// ============================================
// CONSULTAS PARA LA VISTA
// ============================================
$sql_compras = "SELECT c.*, 
                p.nombre_proveedor, 
                u.nombre_completo, 
                (SELECT COUNT(*) FROM detalle_compras WHERE id_compra = c.id_compra) as total_productos 
                FROM compras c 
                LEFT JOIN proveedores p ON c.id_proveedor = p.id_proveedor 
                LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario 
                ORDER BY c.fecha_compra DESC 
                LIMIT 100";
$compras_res = $conexion->query($sql_compras);

$stats_mes = $conexion->query("SELECT COUNT(*) as total, COALESCE(SUM(total_compra), 0) as monto 
                               FROM compras 
                               WHERE estado IN ('aprobada','recibida') 
                               AND MONTH(fecha_compra) = MONTH(CURDATE()) 
                               AND YEAR(fecha_compra) = YEAR(CURDATE())");
$compras_mes = $stats_mes->fetch_assoc();

$stats_hoy = $conexion->query("SELECT COUNT(*) as total FROM compras WHERE estado IN ('aprobada','recibida') AND DATE(fecha_compra) = CURDATE()");
$compras_hoy = $stats_hoy->fetch_assoc()['total'];

$proveedores = $conexion->query("SELECT id_proveedor, nombre_proveedor 
                                 FROM proveedores 
                                 WHERE activo = 1 
                                 ORDER BY nombre_proveedor");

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
.stat-card.accent{--stat-color:var(--color-accent)}
.stat-card.success{--stat-color:#10b981}
.stat-icon{width:55px;height:55px;background:var(--stat-color);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;margin-bottom:1rem}
.stat-number{font-size:2rem;font-weight:800;color:var(--stat-color)}
.stat-label{color:#64748b;font-weight:600;margin-top:.5rem;font-size:.85rem}
.stat-sublabel{color:#94a3b8;font-size:.75rem}
.toolbar{background:#fff;border-radius:16px;padding:1.5rem;margin-bottom:1.5rem;box-shadow:0 4px 12px rgba(44,62,80,.08)}
.btn-primary-custom{background:linear-gradient(135deg,var(--color-accent) 0%,var(--color-accent-dark) 100%);color:#fff;padding:.75rem 1.5rem;border-radius:12px;font-weight:600;border:none;box-shadow:0 4px 12px rgba(255,59,59,.3);transition:all .3s}
.btn-primary-custom:hover{transform:translateY(-2px);box-shadow:0 6px 16px rgba(255,59,59,.4);color:#fff}
.table-card{background:#fff;border-radius:20px;box-shadow:0 4px 16px rgba(44,62,80,.08);overflow:hidden}
.table-custom thead{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff}
.table-custom thead th{padding:1.25rem 1rem;font-weight:700;font-size:.85rem;text-transform:uppercase;border:none}
.table-custom tbody tr{transition:all .3s;border-bottom:1px solid #e2e8f0}
.table-custom tbody tr:hover{background:#f8fafc}
.table-custom tbody td{padding:1rem;vertical-align:middle;font-size:.9rem}
.badge-recibida{background:linear-gradient(135deg,#10b981 0%,#059669 100%);color:#fff;padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem}
.badge-solicitada{background:linear-gradient(135deg,#f59e0b 0%,#d97706 100%);color:#fff;padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem}
.badge-pagada{background:linear-gradient(135deg,#3b82f6 0%,#2563eb 100%);color:#fff;padding:.5rem 1rem;border-radius:20px;font-weight:600;font-size:.85rem}
.form-label{font-weight:600;color:var(--color-primary);margin-bottom:.5rem;font-size:.9rem}
.form-control,.form-select{border:2px solid #e2e8f0;border-radius:10px;padding:.75rem 1rem;transition:all .3s}
.form-control:focus,.form-select:focus{border-color:var(--color-accent);box-shadow:0 0 0 4px rgba(255,59,59,.15)}
.modal-content{border-radius:20px;border:none}
.modal-header{background:linear-gradient(135deg,var(--color-primary) 0%,var(--color-primary-dark) 100%);color:#fff;border-radius:20px 20px 0 0;padding:1.5rem 2rem;border:none}
.form-section-title{font-weight:700;color:var(--color-primary);margin:1.5rem 0 1rem 0;padding-bottom:.5rem;border-bottom:2px solid var(--color-accent);font-size:1rem}
.carrito-item{background:#f8fafc;padding:1rem;border-radius:10px;margin-bottom:.5rem;display:flex;justify-content:space-between;align-items:center}
.btn-action{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;border:none;cursor:pointer;transition:all .3s;margin:0 2px}
.btn-view{background:#3b82f6;color:#fff}
.btn-action:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.2)}
#totalCompra{font-size:2rem;font-weight:800;color:var(--color-accent)}
</style>

<div class="container-fluid" style="padding:1.5rem">
<div class="page-header">
<div class="container-fluid">
<h1 class="page-title"><i class="fas fa-truck-loading"></i>Entradas de Inventario / Compras</h1>
<p class="page-subtitle">Registra las compras e ingresos de productos al inventario</p>
</div></div>

<?php if(isset($_GET['success'])):?>
<div class="alert alert-success alert-dismissible fade show">
<i class="fas fa-check-circle me-2"></i>✅ <strong>¡Compra registrada correctamente!</strong> ID: #<?=htmlspecialchars($_GET['id'])?>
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
<div class="col-xl-4 col-md-6">
<div class="stat-card primary">
<div class="stat-icon"><i class="fas fa-list"></i></div>
<div class="stat-number"><?=$compras_res->num_rows?></div>
<div class="stat-label">Compras Registradas</div>
</div>
</div>
<div class="col-xl-4 col-md-6">
<div class="stat-card accent">
<div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
<div class="stat-number">S/ <?=number_format($compras_mes['monto'],2)?></div>
<div class="stat-label">Total Este Mes</div>
<div class="stat-sublabel"><?=$compras_mes['total']?> compras</div>
</div>
</div>
<div class="col-xl-4 col-md-6">
<div class="stat-card success">
<div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
<div class="stat-number"><?=$compras_hoy?></div>
<div class="stat-label">Compras Hoy</div>
</div>
</div>
</div>

<div class="toolbar">
<div class="d-flex justify-content-between align-items-center">
<h5 class="m-0"><i class="fas fa-list me-2"></i>Listado de Compras</h5>
<button type="button" class="btn-primary-custom" data-bs-toggle="modal" data-bs-target="#compraModal">
<i class="fas fa-plus me-2"></i>Nueva Compra
</button>
</div>
</div>

<div class="table-card">
<div class="table-responsive">
<table class="table table-custom table-hover">
<thead>
<tr>
<th>ID</th>
<th>FECHA</th>
<th>PROVEEDOR</th>
<th>PRODUCTOS</th>
<th>TOTAL</th>
<th>ESTADO</th>
<th>USUARIO</th>
<th class="text-center">ACCIONES</th>
</tr>
</thead>
<tbody>
<?php if($compras_res && $compras_res->num_rows>0): while($c=$compras_res->fetch_assoc()): ?>
<tr>
<td><strong>#<?=$c['id_compra']?></strong></td>
<td><?=date('d/m/Y H:i', strtotime($c['fecha_compra']))?></td>
<td><?=htmlspecialchars($c['nombre_proveedor']??'Sin proveedor')?></td>
<td><span class="badge bg-secondary"><?=$c['total_productos']?> productos</span></td>
<td><strong>S/ <?=number_format($c['total_compra'],2)?></strong></td>
<td><span class="badge-<?=$c['estado']?>"><?=ucfirst($c['estado'])?></span></td>
<td><?=htmlspecialchars($c['nombre_completo']??'Sistema')?></td>
<td class="text-center">
<button class="btn-action btn-view" onclick="verDetalle(<?=$c['id_compra']?>)" title="Ver Detalle">
<i class="fas fa-eye"></i>
</button>
</td>
</tr>
<?php endwhile; else:?>
<tr>
<td colspan="8" class="text-center" style="padding:3rem">
<i class="fas fa-inbox" style="font-size:4rem;color:#cbd5e1;display:block;margin-bottom:1rem"></i>
<p style="color:#64748b;font-size:1.2rem;margin:0">No hay compras registradas</p>
</td>
</tr>
<?php endif;?>
</tbody>
</table>
</div>
</div>
</div>

<!-- Modal Nueva Compra -->
<div class="modal fade" id="compraModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Registrar Nueva Compra</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form id="formCompra" method="POST" action="index.php">
<input type="hidden" name="action" value="guardar_compra">
<input type="hidden" name="productos" id="productosJSON">
<div class="modal-body" style="padding:2rem">

<div class="row">
<div class="col-md-6 mb-3">
<label class="form-label">Proveedor</label>
<select name="id_proveedor" class="form-select">
<option value="">Sin proveedor</option>
<?php mysqli_data_seek($proveedores,0); while($prov = $proveedores->fetch_assoc()): ?>
<option value="<?=$prov['id_proveedor']?>"><?=htmlspecialchars($prov['nombre_proveedor'])?></option>
<?php endwhile; ?>
</select>
</div>
<div class="col-md-6 mb-3">
<label class="form-label">Fecha de Compra</label>
<input type="datetime-local" name="fecha_compra" class="form-control" value="<?=date('Y-m-d\TH:i')?>">
</div>
</div>

<div class="form-section-title"><i class="fas fa-cart-plus me-2"></i>Agregar Productos</div>
<div class="row">
<div class="col-md-5 mb-3">
<label class="form-label">Producto</label>
<select id="selectProducto" class="form-select">
<option value="">Seleccionar...</option>
</select>
</div>
<div class="col-md-2 mb-3">
<label class="form-label">Cantidad</label>
<input type="number" id="inputCantidad" class="form-control" value="1" min="1">
</div>
<div class="col-md-3 mb-3">
<label class="form-label">Precio</label>
<input type="number" id="inputPrecio" class="form-control" step="0.01" min="0.01" value="0">
</div>
<div class="col-md-2 mb-3">
<label class="form-label">&nbsp;</label>
<button type="button" class="btn btn-success w-100" onclick="agregarProducto()">
<i class="fas fa-plus"></i> Agregar
</button>
</div>
</div>

<div class="form-section-title"><i class="fas fa-shopping-cart me-2"></i>Productos en el Carrito</div>
<div id="carritoProductos" style="max-height:300px;overflow-y:auto">
<p class="text-muted text-center py-3">No hay productos agregados</p>
</div>

<div class="row mt-3">
<div class="col-md-8"></div>
<div class="col-md-4">
<label class="form-label">TOTAL DE LA COMPRA</label>
<div id="totalCompra">S/ 0.00</div>
</div>
</div>

</div>
<div class="modal-footer" style="background:#f8fafc;padding:1.5rem">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
<i class="fas fa-times me-2"></i>Cancelar
</button>
<button type="submit" class="btn-primary-custom" id="btnGuardar" disabled>
<i class="fas fa-save me-2"></i>Registrar Compra
</button>
</div>
</form>
</div>
</div>
</div>

<!-- Modal Detalle -->
<div class="modal fade" id="detalleModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header">
<h5 class="modal-title"><i class="fas fa-file-invoice me-2"></i>Detalle de Compra</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="detalleContent" style="padding:2rem">
<div class="text-center"><div class="spinner-border text-primary"></div></div>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let carrito = [];
let productos = [];

document.getElementById('compraModal').addEventListener('show.bs.modal', function() {
    console.log('🔄 Cargando productos...');
    
    fetch('index.php?ajax=get_productos')
        .then(r => {
            console.log('📡 Respuesta recibida:', r.status);
            return r.json();
        })
        .then(data => {
            console.log('✅ Productos cargados:', data);
            productos = data;
            
            const select = document.getElementById('selectProducto');
            select.innerHTML = '<option value="">Seleccionar...</option>';
            
            data.forEach(p => {
                select.innerHTML += `<option value="${p.id_producto}" 
                    data-sku="${p.sku}" 
                    data-nombre="${p.nombre}" 
                    data-precio="${p.precio_compra}">${p.sku} - ${p.nombre} (Stock: ${p.stock_actual})</option>`;
            });
            
            console.log('✅ Select poblado con', data.length, 'productos');
        })
        .catch(err => {
            console.error('❌ Error cargando productos:', err);
            Swal.fire('Error', 'No se pudieron cargar los productos', 'error');
        });
});

document.getElementById('selectProducto').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    const precio = option.getAttribute('data-precio') || 0;
    document.getElementById('inputPrecio').value = parseFloat(precio).toFixed(2);
    console.log('💰 Precio autocompletado:', precio);
});

function agregarProducto() {
    const select = document.getElementById('selectProducto');
    const selectedOption = select.options[select.selectedIndex];
    const id_producto = parseInt(select.value);
    const cantidad = parseInt(document.getElementById('inputCantidad').value);
    const precio = parseFloat(document.getElementById('inputPrecio').value);
    
    console.log('🛒 Intentando agregar producto:', {id_producto, cantidad, precio});
    
    if (!id_producto) {
        Swal.fire('Error', 'Debe seleccionar un producto', 'warning');
        return;
    }
    
    if (isNaN(cantidad) || cantidad <= 0) {
        Swal.fire('Error', 'La cantidad debe ser mayor a 0', 'warning');
        return;
    }
    
    if (isNaN(precio) || precio <= 0) {
        Swal.fire('Error', 'El precio debe ser mayor a 0', 'warning');
        return;
    }
    
    const sku = selectedOption.getAttribute('data-sku');
    const nombre = selectedOption.getAttribute('data-nombre');
    
    console.log('📦 Datos del producto:', {id_producto, sku, nombre, cantidad, precio});
    
    if (!sku || !nombre) {
        console.error('❌ No se pudieron obtener datos del producto');
        Swal.fire('Error', 'Error al obtener datos del producto', 'error');
        return;
    }
    
    const existe = carrito.findIndex(item => item.id_producto === id_producto);
    
    if (existe >= 0) {
        console.log('📝 Actualizando producto existente en el carrito');
        carrito[existe].cantidad += cantidad;
        carrito[existe].precio = precio;
    } else {
        console.log('➕ Agregando nuevo producto al carrito');
        carrito.push({
            id_producto: id_producto,
            nombre: nombre,
            sku: sku,
            cantidad: cantidad,
            precio: precio
        });
    }
    
    console.log('✅ Carrito actualizado:', carrito);
    
    actualizarCarrito();
    
    document.getElementById('inputCantidad').value = 1;
    document.getElementById('inputPrecio').value = 0;
    select.selectedIndex = 0;
    
    Swal.fire({
        icon: 'success',
        title: 'Producto agregado',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 1500
    });
}

function actualizarCarrito() {
    const container = document.getElementById('carritoProductos');
    
    if (carrito.length === 0) {
        container.innerHTML = '<p class="text-muted text-center py-3">No hay productos agregados</p>';
        document.getElementById('btnGuardar').disabled = true;
        document.getElementById('totalCompra').textContent = 'S/ 0.00';
        return;
    }
    
    let html = '';
    let total = 0;
    
    carrito.forEach((item, index) => {
        const subtotal = item.cantidad * item.precio;
        total += subtotal;
        html += `
            <div class="carrito-item">
                <div>
                    <strong>${item.sku} - ${item.nombre}</strong><br>
                    <small class="text-muted">Cantidad: ${item.cantidad} × S/ ${item.precio.toFixed(2)} = <strong>S/ ${subtotal.toFixed(2)}</strong></small>
                </div>
                <button type="button" class="btn btn-sm btn-danger" onclick="eliminarProducto(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
    });
    
    container.innerHTML = html;
    document.getElementById('totalCompra').textContent = 'S/ ' + total.toFixed(2);
    document.getElementById('btnGuardar').disabled = false;
}

function eliminarProducto(index) {
    Swal.fire({
        title: '¿Eliminar producto?',
        text: carrito[index].nombre,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            carrito.splice(index, 1);
            actualizarCarrito();
        }
    });
}

document.getElementById('formCompra').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (carrito.length === 0) {
        Swal.fire('Error', 'Debe agregar al menos un producto al carrito', 'error');
        return;
    }
    
    const carritoJSON = JSON.stringify(carrito);
    document.getElementById('productosJSON').value = carritoJSON;
    
    console.log('📤 Enviando compra:', carritoJSON);
    
    Swal.fire({
        title: 'Guardando compra...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
    
    this.submit();
});

function verDetalle(id) {
    const modal = new bootstrap.Modal(document.getElementById('detalleModal'));
    modal.show();
    
    document.getElementById('detalleContent').innerHTML = '<div class="text-center"><div class="spinner-border text-primary"></div></div>';
    
    fetch(`index.php?ajax=ver_detalle&id=${id}`)
        .then(r => r.json())
        .then(data => {
            const c = data.compra;
            const d = data.detalle;
            
            let html = `
                <div class="row mb-3">
                    <div class="col-6"><strong>Compra:</strong> #${c.id_compra}</div>
                    <div class="col-6"><strong>Fecha:</strong> ${new Date(c.fecha_compra).toLocaleString('es-PE')}</div>
                    <div class="col-6"><strong>Proveedor:</strong> ${c.nombre_proveedor || 'Sin proveedor'}</div>
                    <div class="col-6"><strong>Usuario:</strong> ${c.nombre_completo}</div>
                    <div class="col-6"><strong>Estado:</strong> <span class="badge bg-success">${c.estado}</span></div>
                </div>
                <hr>
                <h6>Productos:</h6>
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>SKU</th>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            d.forEach(item => {
                html += `<tr>
                    <td>${item.sku}</td>
                    <td>${item.nombre}</td>
                    <td class="text-center">${item.cantidad}</td>
                    <td class="text-end">S/ ${parseFloat(item.costo_unitario).toFixed(2)}</td>
                    <td class="text-end"><strong>S/ ${parseFloat(item.subtotal).toFixed(2)}</strong></td>
                </tr>`;
            });
            
            html += `</tbody></table>
                <div class="text-end mt-3 p-3" style="background:#f8fafc;border-radius:10px">
                    <h4 class="mb-0">Total: <strong style="color:var(--color-accent)">S/ ${parseFloat(c.total_compra).toFixed(2)}</strong></h4>
                </div>
            `;
            
            document.getElementById('detalleContent').innerHTML = html;
        })
        .catch(err => {
            console.error('Error:', err);
            document.getElementById('detalleContent').innerHTML = '<div class="alert alert-danger">Error al cargar el detalle</div>';
        });
}

setTimeout(() => {
    document.querySelectorAll('.alert').forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
