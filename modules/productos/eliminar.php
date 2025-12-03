<?php
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$id = intval($_GET['id']);
$updated_by = $_SESSION['id_usuario'];

// Soft delete
$sql = "UPDATE productos 
        SET deleted_at = NOW(), updated_by = ? 
        WHERE id_producto = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("ii", $updated_by, $id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Producto eliminado correctamente'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error al eliminar el producto'
    ]);
}
?>