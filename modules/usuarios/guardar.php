<?php
require_once __DIR__ . '/../../config/database.php';

// Verificar que el usuario tenga permisos
if (!isset($_SESSION['id_usuario']) || !tienePermiso('usuarios_crear_editar')) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_usuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;
    $nombre_completo = trim($_POST['nombre_completo']);
    $username = trim($_POST['username']);
    $id_rol = intval($_POST['id_rol']);
    $password = trim($_POST['password']);
    $permisos_usuario = isset($_POST['permisos_usuario']) ? $_POST['permisos_usuario'] : [];

    // Validaciones básicas
    if (empty($nombre_completo) || empty($username) || $id_rol <= 0) {
        $_SESSION['error'] = "Todos los campos son obligatorios";
        header("Location: index.php");
        exit;
    }

    // Iniciar transacción
    $conexion->begin_transaction();

    try {
        if ($id_usuario > 0) {
            // ========== EDITAR USUARIO ==========
            
            // Verificar que el username no esté en uso por otro usuario
            $check_username = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE username = ? AND id_usuario != ?");
            $check_username->bind_param("si", $username, $id_usuario);
            $check_username->execute();
            $result_check = $check_username->get_result();
            
            if ($result_check->num_rows > 0) {
                throw new Exception("El username ya está en uso por otro usuario");
            }

            // Actualizar datos del usuario
            if (!empty($password)) {
                // Si se proporciona contraseña, actualizarla
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE usuarios SET nombre_completo = ?, username = ?, id_rol = ?, password = ? WHERE id_usuario = ?";
                $stmt_update = $conexion->prepare($sql_update);
                $stmt_update->bind_param("ssisi", $nombre_completo, $username, $id_rol, $password_hash, $id_usuario);
            } else {
                // No actualizar la contraseña
                $sql_update = "UPDATE usuarios SET nombre_completo = ?, username = ?, id_rol = ? WHERE id_usuario = ?";
                $stmt_update = $conexion->prepare($sql_update);
                $stmt_update->bind_param("ssii", $nombre_completo, $username, $id_rol, $id_usuario);
            }

            if (!$stmt_update->execute()) {
                throw new Exception("Error al actualizar el usuario");
            }

            $mensaje = "Usuario actualizado correctamente";

        } else {
            // ========== CREAR NUEVO USUARIO ==========
            
            if (empty($password)) {
                throw new Exception("La contraseña es obligatoria para nuevos usuarios");
            }

            // Verificar que el username no exista
            $check_username = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE username = ?");
            $check_username->bind_param("s", $username);
            $check_username->execute();
            $result_check = $check_username->get_result();
            
            if ($result_check->num_rows > 0) {
                throw new Exception("El username ya está en uso");
            }

            // Insertar nuevo usuario
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_insert = "INSERT INTO usuarios (nombre_completo, username, password, id_rol, activo) VALUES (?, ?, ?, ?, 1)";
            $stmt_insert = $conexion->prepare($sql_insert);
            $stmt_insert->bind_param("sssi", $nombre_completo, $username, $password_hash, $id_rol);

            if (!$stmt_insert->execute()) {
                throw new Exception("Error al crear el usuario");
            }

            $id_usuario = $conexion->insert_id;
            $mensaje = "Usuario creado correctamente";
        }

        // ========== GUARDAR PERMISOS PERSONALIZADOS DEL USUARIO ==========
        
        // Primero, verificar si existe la tabla usuario_permiso
        $table_check = $conexion->query("SHOW TABLES LIKE 'usuario_permiso'");
        
        if ($table_check->num_rows == 0) {
            // Si la tabla no existe, crearla
            $create_table = "CREATE TABLE usuario_permiso (
                id_usuario INT NOT NULL,
                id_permiso INT NOT NULL,
                PRIMARY KEY (id_usuario, id_permiso),
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
                FOREIGN KEY (id_permiso) REFERENCES permisos(id_permiso) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $conexion->query($create_table);
        }

        // Eliminar permisos personalizados anteriores del usuario
        $sql_delete_permisos = "DELETE FROM usuario_permiso WHERE id_usuario = ?";
        $stmt_delete = $conexion->prepare($sql_delete_permisos);
        $stmt_delete->bind_param("i", $id_usuario);
        $stmt_delete->execute();

        // Insertar nuevos permisos personalizados
        if (!empty($permisos_usuario)) {
            $sql_insert_permiso = "INSERT INTO usuario_permiso (id_usuario, id_permiso) VALUES (?, ?)";
            $stmt_permiso = $conexion->prepare($sql_insert_permiso);

            foreach ($permisos_usuario as $id_permiso) {
                $id_permiso = intval($id_permiso);
                
                // Validar que el permiso existe
                $check_permiso = $conexion->query("SELECT id_permiso FROM permisos WHERE id_permiso = $id_permiso");
                if ($check_permiso->num_rows > 0) {
                    $stmt_permiso->bind_param("ii", $id_usuario, $id_permiso);
                    $stmt_permiso->execute();
                }
            }
            $stmt_permiso->close();
        }

        // Confirmar la transacción
        $conexion->commit();
        $_SESSION['success'] = $mensaje;

    } catch (Exception $e) {
        // Revertir en caso de error
        $conexion->rollback();
        $_SESSION['error'] = $e->getMessage();
    }

    header("Location: index.php");
    exit;

} else {
    header("Location: index.php");
    exit;
}
?>