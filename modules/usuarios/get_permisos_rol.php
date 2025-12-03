<?php
require_once __DIR__ . '/../../config/database.php';

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Verificar que se recibió el ID del rol
if (!isset($_GET['id_rol']) || empty($_GET['id_rol'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de rol no proporcionado']);
    exit;
}

$id_rol = intval($_GET['id_rol']);

try {
    // Obtener todos los permisos disponibles
    $sql_permisos = "SELECT id_permiso, nombre_permiso, descripcion FROM permisos ORDER BY nombre_permiso ASC";
    $resultado_permisos = $conexion->query($sql_permisos);
    
    $permisos = [];
    while ($permiso = $resultado_permisos->fetch_assoc()) {
        $permisos[] = [
            'id_permiso' => $permiso['id_permiso'],
            'nombre_permiso' => $permiso['nombre_permiso'],
            'descripcion' => $permiso['descripcion'] ?? 'Sin descripción'
        ];
    }
    
    // Obtener los permisos asignados al rol
    $sql_asignados = "SELECT id_permiso FROM rol_permiso WHERE id_rol = ?";
    $stmt = $conexion->prepare($sql_asignados);
    $stmt->bind_param("i", $id_rol);
    $stmt->execute();
    $resultado_asignados = $stmt->get_result();
    
    $permisos_asignados = [];
    while ($asignado = $resultado_asignados->fetch_assoc()) {
        $permisos_asignados[] = strval($asignado['id_permiso']);
    }
    
    // Devolver respuesta en JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'permisos' => $permisos,
        'permisos_asignados' => $permisos_asignados
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al obtener permisos: ' . $e->getMessage()
    ]);
}
?>