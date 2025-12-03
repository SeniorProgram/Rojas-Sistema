<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../config/database.php';

// Log para debug
$logFile = __DIR__ . '/debug.log';
file_put_contents($logFile, "=== " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    file_put_contents($logFile, "ERROR: No es POST\n", FILE_APPEND);
    header('Location: index.php?error=invalid_method');
    exit;
}

file_put_contents($logFile, "POST recibido\n", FILE_APPEND);
file_put_contents($logFile, print_r($_POST, true) . "\n", FILE_APPEND);

try {
    // Recoger datos básicos
    $id_producto = isset($_POST['id_producto']) ? intval($_POST['id_producto']) : 0;
    $sku = isset($_POST['sku']) ? trim($_POST['sku']) : '';
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $descripcion = isset($_POST['descripcion']) && $_POST['descripcion'] !== '' ? trim($_POST['descripcion']) : null;
    $id_categoria = isset($_POST['id_categoria']) && $_POST['id_categoria'] !== '' ? intval($_POST['id_categoria']) : null;
    $id_proveedor = isset($_POST['id_proveedor']) && $_POST['id_proveedor'] !== '' ? intval($_POST['id_proveedor']) : null;
    $id_unidad = isset($_POST['id_unidad']) && $_POST['id_unidad'] !== '' ? intval($_POST['id_unidad']) : null;
    $stock_actual = isset($_POST['stock_actual']) && $_POST['stock_actual'] !== '' ? floatval($_POST['stock_actual']) : 0;
    $stock_minimo = isset($_POST['stock_minimo']) && $_POST['stock_minimo'] !== '' ? floatval($_POST['stock_minimo']) : 0;
    $stock_maximo = isset($_POST['stock_maximo']) && $_POST['stock_maximo'] !== '' ? floatval($_POST['stock_maximo']) : 0;
    $precio_compra = isset($_POST['precio_compra']) && $_POST['precio_compra'] !== '' ? floatval($_POST['precio_compra']) : 0;
    $precio_venta = isset($_POST['precio_venta']) && $_POST['precio_venta'] !== '' ? floatval($_POST['precio_venta']) : 0;
    $ubicacion = isset($_POST['ubicacion']) && $_POST['ubicacion'] !== '' ? trim($_POST['ubicacion']) : null;
    $peso = isset($_POST['peso']) && $_POST['peso'] !== '' ? floatval($_POST['peso']) : null;
    $volumen = isset($_POST['volumen']) && $_POST['volumen'] !== '' ? floatval($_POST['volumen']) : null;
    $activo = isset($_POST['activo']) ? 1 : 0;
    $es_series = isset($_POST['es_series']) ? 1 : 0;
    $numero_serie_lote = isset($_POST['numero_serie_lote']) && $_POST['numero_serie_lote'] !== '' ? trim($_POST['numero_serie_lote']) : null;
    $user_id = isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 1;
    
    file_put_contents($logFile, "Datos procesados:\n", FILE_APPEND);
    file_put_contents($logFile, "- SKU: $sku\n", FILE_APPEND);
    file_put_contents($logFile, "- Nombre: $nombre\n", FILE_APPEND);
    file_put_contents($logFile, "- Precio Venta: $precio_venta\n", FILE_APPEND);
    file_put_contents($logFile, "- ID Producto: $id_producto\n", FILE_APPEND);
    
    // Validaciones
    if (empty($sku)) {
        file_put_contents($logFile, "ERROR: SKU vacío\n", FILE_APPEND);
        header('Location: index.php?error=sku_empty');
        exit;
    }
    
    if (empty($nombre)) {
        file_put_contents($logFile, "ERROR: Nombre vacío\n", FILE_APPEND);
        header('Location: index.php?error=nombre_empty');
        exit;
    }
    
    if ($precio_venta <= 0) {
        file_put_contents($logFile, "ERROR: Precio inválido\n", FILE_APPEND);
        header('Location: index.php?error=precio_invalid');
        exit;
    }
    
    // Verificar si existe la conexión
    if (!$conexion) {
        throw new Exception("No hay conexión a la base de datos");
    }
    
    file_put_contents($logFile, "Conexión BD OK\n", FILE_APPEND);
    
    if ($id_producto > 0) {
        // ============================================
        // ACTUALIZAR PRODUCTO EXISTENTE
        // ============================================
        file_put_contents($logFile, "Modo: ACTUALIZAR\n", FILE_APPEND);
        
        $sql = "UPDATE productos SET 
                sku = ?,
                nombre = ?,
                descripcion = ?,
                id_categoria = ?,
                id_proveedor = ?,
                id_unidad = ?,
                stock_actual = ?,
                stock_minimo = ?,
                stock_maximo = ?,
                precio_compra = ?,
                precio_venta = ?,
                ubicacion = ?,
                peso = ?,
                volumen = ?,
                activo = ?,
                es_series = ?,
                numero_serie_lote = ?,
                updated_at = NOW(),
                updated_by = ?
                WHERE id_producto = ?";
        
        $stmt = $conexion->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Error prepare UPDATE: " . $conexion->error);
        }
        
        // 19 parámetros para UPDATE
        $bind_result = $stmt->bind_param("sssiidddddsdddiiisi",
            $sku,
            $nombre,
            $descripcion,
            $id_categoria,
            $id_proveedor,
            $id_unidad,
            $stock_actual,
            $stock_minimo,
            $stock_maximo,
            $precio_compra,
            $precio_venta,
            $ubicacion,
            $peso,
            $volumen,
            $activo,
            $es_series,
            $numero_serie_lote,
            $user_id,
            $id_producto
        );
        
        if (!$bind_result) {
            throw new Exception("Error bind_param UPDATE: " . $stmt->error);
        }
        
    } else {
        // ============================================
        // INSERTAR NUEVO PRODUCTO
        // ============================================
        file_put_contents($logFile, "Modo: INSERTAR\n", FILE_APPEND);
        
        $sql = "INSERT INTO productos (
                sku, nombre, descripcion, id_categoria, id_proveedor, id_unidad,
                stock_actual, stock_minimo, stock_maximo, 
                precio_compra, precio_venta,
                ubicacion, peso, volumen, 
                activo, es_series, numero_serie_lote,
                created_at, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
        
        file_put_contents($logFile, "SQL: $sql\n", FILE_APPEND);
        
        $stmt = $conexion->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Error prepare INSERT: " . $conexion->error);
        }
        
        // 18 parámetros para INSERT
        $bind_result = $stmt->bind_param("sssiidddddsdddiiisi",
            $sku,
            $nombre,
            $descripcion,
            $id_categoria,
            $id_proveedor,
            $id_unidad,
            $stock_actual,
            $stock_minimo,
            $stock_maximo,
            $precio_compra,
            $precio_venta,
            $ubicacion,
            $peso,
            $volumen,
            $activo,
            $es_series,
            $numero_serie_lote,
            $user_id
        );
        
        if (!$bind_result) {
            throw new Exception("Error bind_param INSERT: " . $stmt->error);
        }
    }
    
    file_put_contents($logFile, "Ejecutando query...\n", FILE_APPEND);
    
    // Ejecutar
    if ($stmt->execute()) {
        $affected = $stmt->affected_rows;
        file_put_contents($logFile, "SUCCESS! Filas afectadas: $affected\n", FILE_APPEND);
        
        $stmt->close();
        $conexion->close();
        
        header('Location: index.php?success=1');
        exit;
    } else {
        throw new Exception("Error execute: " . $stmt->error);
    }
    
} catch (Exception $e) {
    $error_msg = $e->getMessage();
    file_put_contents($logFile, "EXCEPTION: $error_msg\n", FILE_APPEND);
    error_log("Error en guardar.php: " . $error_msg);
    
    header('Location: index.php?error=db_error&msg=' . urlencode($error_msg));
    exit;
}
?>