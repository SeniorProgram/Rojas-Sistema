<?php
require_once __DIR__ . '/../../config/database.php';

$id = intval($_GET['id']);

$sql = "SELECT p.*, 
        c.nombre as nombre_categoria,
        pr.nombre_proveedor,
        u.nombre_unidad
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
        LEFT JOIN proveedores pr ON p.id_proveedor = pr.id_proveedor
        LEFT JOIN unidades_medida u ON p.id_unidad = u.id_unidad
        WHERE p.id_producto = ? AND p.deleted_at IS NULL";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'producto' => $row
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Producto no encontrado'
    ]);
}
?>