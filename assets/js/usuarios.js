// Script para gestión de usuarios con permisos personalizados
document.addEventListener('DOMContentLoaded', function() {
    
    // Manejar el botón de editar usuario
    const editButtons = document.querySelectorAll('.edit-user-btn');
    
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            const username = this.getAttribute('data-username');
            const rol = this.getAttribute('data-rol');
            
            // Llenar el formulario con los datos básicos
            document.getElementById('id_usuario').value = id;
            document.getElementById('nombre_completo').value = nombre;
            document.getElementById('username').value = username;
            document.getElementById('id_rol').value = rol;
            
            // Cambiar el título del modal
            document.getElementById('usuarioModalLabel').innerHTML = '<i class="fas fa-user-edit"></i> Editar Usuario';
            
            // Hacer que el campo de contraseña no sea obligatorio al editar
            document.getElementById('password').removeAttribute('required');

            // Cargar los permisos personalizados del usuario
            cargarPermisosUsuario(id);
        });
    });
    
    // Restablecer el formulario cuando se cierra el modal
    const usuarioModal = document.getElementById('usuarioModal');
    if (usuarioModal) {
        usuarioModal.addEventListener('hidden.bs.modal', function() {
            document.getElementById('formUsuario').reset();
            document.getElementById('id_usuario').value = '';
            document.getElementById('usuarioModalLabel').innerHTML = '<i class="fas fa-user-plus"></i> Agregar Usuario';
            document.getElementById('password').setAttribute('required', 'required');
            
            // Desmarcar todos los permisos personalizados
            document.querySelectorAll('.permiso-usuario-check').forEach(cb => cb.checked = false);
        });
    }
    
    // Validación del formulario antes de enviar
    const formUsuario = document.getElementById('formUsuario');
    if (formUsuario) {
        formUsuario.addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const idUsuario = document.getElementById('id_usuario').value;
            
            // Si es un nuevo usuario y no hay contraseña
            if (!idUsuario && !password) {
                e.preventDefault();
                alert('La contraseña es obligatoria para nuevos usuarios');
                return false;
            }
        });
    }
    
    // Inicializar DataTables si está disponible
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#tablaUsuarios').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
            },
            pageLength: 10,
            order: [[1, 'asc']], // Ordenar por nombre
            columnDefs: [
                { orderable: false, targets: [5] } // La columna de acciones no se puede ordenar
            ]
        });
    }
});

// Función para cargar los permisos personalizados del usuario
function cargarPermisosUsuario(idUsuario) {
    fetch(`get_permisos_usuario.php?id_usuario=${idUsuario}`)
        .then(response => response.json())
        .then(data => {
            // Desmarcar todos primero
            document.querySelectorAll('.permiso-usuario-check').forEach(cb => cb.checked = false);
            
            // Marcar los permisos personalizados del usuario
            if (data.permisos_personalizados && data.permisos_personalizados.length > 0) {
                data.permisos_personalizados.forEach(idPermiso => {
                    const checkbox = document.getElementById('perm_user_' + idPermiso);
                    if (checkbox) {
                        checkbox.checked = true;
                    }
                });
            }
        })
        .catch(error => {
            console.error('Error al cargar permisos del usuario:', error);
        });
}