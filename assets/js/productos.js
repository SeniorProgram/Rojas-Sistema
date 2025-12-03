/**
 * ============================================
 * MÓDULO DE PRODUCTOS - JavaScript
 * ============================================
 * Archivo: productos.js
 * Descripción: Manejo de todas las interacciones del módulo de productos
 */

// ============================================
// VARIABLES GLOBALES
// ============================================
let productoActual = null;
const modalProducto = document.getElementById('productoModal');
const formProducto = document.querySelector('#productoModal form');

// ============================================
// INICIALIZACIÓN
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('Módulo de Productos cargado');
    
    // Inicializar eventos
    initSearchFilter();
    initCategoryFilter();
    initStockFilter();
    initModalEvents();
    initFormValidation();
    
    // Mostrar mensajes de éxito/error
    showNotifications();
});

// ============================================
// BÚSQUEDA EN TIEMPO REAL
// ============================================
function initSearchFilter() {
    const searchInput = document.getElementById('searchInput');
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase().trim();
            filterTable(searchTerm, 'search');
        });
    }
}

// ============================================
// FILTRO POR CATEGORÍA
// ============================================
function initCategoryFilter() {
    const categoriaFilter = document.getElementById('categoriaFilter');
    
    if (categoriaFilter) {
        categoriaFilter.addEventListener('change', function() {
            const categoriaId = this.value;
            filterTable(categoriaId, 'categoria');
        });
    }
}

// ============================================
// FILTRO POR STOCK
// ============================================
function initStockFilter() {
    const stockFilter = document.getElementById('stockFilter');
    
    if (stockFilter) {
        stockFilter.addEventListener('change', function() {
            const stockType = this.value;
            filterTable(stockType, 'stock');
        });
    }
}

// ============================================
// FUNCIÓN GENERAL DE FILTRADO
// ============================================
function filterTable(value, type) {
    const table = document.getElementById('tablaProductos');
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        // Si es la fila de "no hay productos", ignorarla
        if (row.cells.length === 1) {
            return;
        }
        
        let shouldShow = true;
        
        switch(type) {
            case 'search':
                const rowText = row.textContent.toLowerCase();
                shouldShow = rowText.includes(value);
                break;
                
            case 'categoria':
                if (value === '') {
                    shouldShow = true;
                } else {
                    const categoriaCell = row.cells[3]; // Columna de categoría
                    shouldShow = categoriaCell && categoriaCell.textContent.trim() !== 'Sin categoría';
                }
                break;
                
            case 'stock':
                if (value === '') {
                    shouldShow = true;
                } else {
                    const stockCell = row.cells[6]; // Columna de stock
                    if (!stockCell) {
                        shouldShow = false;
                        break;
                    }
                    
                    const badge = stockCell.querySelector('.badge-custom');
                    if (!badge) {
                        shouldShow = false;
                        break;
                    }
                    
                    if (value === 'disponible') {
                        shouldShow = badge.classList.contains('badge-stock');
                    } else if (value === 'bajo') {
                        shouldShow = badge.classList.contains('badge-low-stock');
                    } else if (value === 'agotado') {
                        shouldShow = badge.classList.contains('badge-no-stock');
                    }
                }
                break;
        }
        
        row.style.display = shouldShow ? '' : 'none';
    });
    
    // Mostrar mensaje si no hay resultados
    updateNoResultsMessage(rows);
}

// ============================================
// MENSAJE DE NO HAY RESULTADOS
// ============================================
function updateNoResultsMessage(rows) {
    const visibleRows = Array.from(rows).filter(row => row.style.display !== 'none' && row.cells.length > 1);
    const table = document.getElementById('tablaProductos');
    
    if (!table) return;
    
    let noResultsRow = table.querySelector('#noResultsRow');
    
    if (visibleRows.length === 0) {
        if (!noResultsRow) {
            const tbody = table.querySelector('tbody');
            noResultsRow = document.createElement('tr');
            noResultsRow.id = 'noResultsRow';
            noResultsRow.innerHTML = `
                <td colspan="10" class="text-center" style="padding: 3rem;">
                    <i class="fas fa-search" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                    <p style="color: #64748b; font-size: 1.1rem; margin: 0;">No se encontraron productos con los filtros aplicados</p>
                    <button class="btn btn-sm btn-outline-secondary mt-3" onclick="resetFilters()">
                        <i class="fas fa-redo me-2"></i>Limpiar Filtros
                    </button>
                </td>
            `;
            tbody.appendChild(noResultsRow);
        }
    } else {
        if (noResultsRow) {
            noResultsRow.remove();
        }
    }
}

// ============================================
// RESETEAR FILTROS
// ============================================
function resetFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('categoriaFilter').value = '';
    document.getElementById('stockFilter').value = '';
    
    const rows = document.querySelectorAll('#tablaProductos tbody tr');
    rows.forEach(row => row.style.display = '');
    
    updateNoResultsMessage(rows);
}

// ============================================
// EVENTOS DEL MODAL
// ============================================
function initModalEvents() {
    if (modalProducto) {
        // Al abrir el modal
        modalProducto.addEventListener('show.bs.modal', function() {
            if (!productoActual) {
                // Nuevo producto
                formProducto.reset();
                document.querySelector('.modal-title').innerHTML = '<i class="fas fa-plus-circle me-2"></i>Nuevo Producto';
            }
        });
        
        // Al cerrar el modal
        modalProducto.addEventListener('hidden.bs.modal', function() {
            productoActual = null;
            formProducto.reset();
        });
    }
    
    // Toggle de Serie/Lote
    const esSeries = document.getElementById('esSeries');
    const serieContainer = document.getElementById('serieContainer');
    
    if (esSeries && serieContainer) {
        esSeries.addEventListener('change', function() {
            serieContainer.style.display = this.checked ? 'block' : 'none';
            const serieInput = serieContainer.querySelector('input');
            if (serieInput) {
                serieInput.required = this.checked;
            }
        });
    }
}

// ============================================
// VALIDACIÓN DEL FORMULARIO
// ============================================
function initFormValidation() {
    if (formProducto) {
        formProducto.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm()) {
                // Mostrar loading
                showLoading();
                
                // Crear FormData
                const formData = new FormData(this);
                
                // Enviar con fetch
                fetch('guardar.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // Verificar si la respuesta es exitosa
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else {
                        return response.text();
                    }
                })
                .then(text => {
                    if (text) {
                        console.log('Respuesta del servidor:', text);
                        // Si hay texto, probablemente es un error
                        hideLoading();
                        showAlert('Error al guardar el producto. Revisa la consola.', 'error');
                    }
                })
                .catch(error => {
                    hideLoading();
                    console.error('Error:', error);
                    showAlert('Error al guardar el producto', 'error');
                });
            }
        });
        
        // Validar SKU único en tiempo real
        const skuInput = formProducto.querySelector('input[name="sku"]');
        if (skuInput) {
            skuInput.addEventListener('blur', function() {
                validateSKU(this.value);
            });
        }
        
        // Calcular margen de ganancia
        const precioCompra = formProducto.querySelector('input[name="precio_compra"]');
        const precioVenta = formProducto.querySelector('input[name="precio_venta"]');
        
        if (precioCompra && precioVenta) {
            precioVenta.addEventListener('input', function() {
                calculateMargin(precioCompra.value, this.value);
            });
            
            precioCompra.addEventListener('input', function() {
                calculateMargin(this.value, precioVenta.value);
            });
        }
    }
}

// ============================================
// VALIDAR FORMULARIO
// ============================================
function validateForm() {
    const sku = formProducto.querySelector('input[name="sku"]').value.trim();
    const nombre = formProducto.querySelector('input[name="nombre"]').value.trim();
    const precioVenta = parseFloat(formProducto.querySelector('input[name="precio_venta"]').value);
    
    if (!sku) {
        showAlert('El SKU es obligatorio', 'error');
        return false;
    }
    
    if (!nombre) {
        showAlert('El nombre del producto es obligatorio', 'error');
        return false;
    }
    
    if (!precioVenta || precioVenta <= 0) {
        showAlert('El precio de venta debe ser mayor a 0', 'error');
        return false;
    }
    
    // Validar stock
    const stockActual = parseFloat(formProducto.querySelector('input[name="stock_actual"]').value) || 0;
    const stockMinimo = parseFloat(formProducto.querySelector('input[name="stock_minimo"]').value) || 0;
    const stockMaximo = parseFloat(formProducto.querySelector('input[name="stock_maximo"]').value) || 0;
    
    if (stockMinimo > stockMaximo) {
        showAlert('El stock mínimo no puede ser mayor al stock máximo', 'error');
        return false;
    }
    
    return true;
}

// ============================================
// VALIDAR SKU ÚNICO
// ============================================
function validateSKU(sku) {
    if (!sku) return;
    
    // Si estamos editando, no validar contra el mismo producto
    const currentId = productoActual ? productoActual.id_producto : null;
    
    fetch(`validar_sku.php?sku=${encodeURIComponent(sku)}&id=${currentId || ''}`)
        .then(response => response.json())
        .then(data => {
            const skuInput = formProducto.querySelector('input[name="sku"]');
            
            if (data.existe) {
                skuInput.classList.add('is-invalid');
                showAlert('Este SKU ya está en uso', 'warning');
            } else {
                skuInput.classList.remove('is-invalid');
                skuInput.classList.add('is-valid');
            }
        })
        .catch(error => {
            console.error('Error validando SKU:', error);
        });
}

// ============================================
// CALCULAR MARGEN DE GANANCIA
// ============================================
function calculateMargin(precioCompra, precioVenta) {
    const compra = parseFloat(precioCompra) || 0;
    const venta = parseFloat(precioVenta) || 0;
    
    if (compra > 0 && venta > 0) {
        const margen = ((venta - compra) / compra * 100).toFixed(2);
        const margenElement = document.getElementById('margenGanancia');
        
        if (!margenElement) {
            // Crear elemento para mostrar margen
            const precioVentaInput = formProducto.querySelector('input[name="precio_venta"]');
            const container = precioVentaInput.closest('.mb-3');
            
            const margenDiv = document.createElement('div');
            margenDiv.id = 'margenGanancia';
            margenDiv.className = 'mt-2';
            margenDiv.innerHTML = `
                <small class="text-muted">
                    <i class="fas fa-chart-line me-1"></i>
                    Margen: <strong class="text-success">${margen}%</strong>
                </small>
            `;
            container.appendChild(margenDiv);
        } else {
            margenElement.querySelector('strong').textContent = margen + '%';
        }
    }
}

// ============================================
// VER DETALLES DEL PRODUCTO
// ============================================
function verProducto(id) {
    showLoading();
    
    fetch(`get_producto.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                mostrarDetalleProducto(data.producto);
            } else {
                showAlert('Error al cargar el producto', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Error al cargar el producto', 'error');
        });
}

// ============================================
// MOSTRAR DETALLE DEL PRODUCTO (MODAL)
// ============================================
function mostrarDetalleProducto(producto) {
    Swal.fire({
        title: `<i class="fas fa-box me-2"></i>${producto.nombre}`,
        html: `
            <div class="text-start">
                <div class="row g-3">
                    <div class="col-6">
                        <p class="mb-2"><strong>SKU:</strong> <code>${producto.sku}</code></p>
                        <p class="mb-2"><strong>Categoría:</strong> ${producto.nombre_categoria || 'Sin categoría'}</p>
                        <p class="mb-2"><strong>Proveedor:</strong> ${producto.nombre_proveedor || 'Sin proveedor'}</p>
                        <p class="mb-2"><strong>Unidad:</strong> ${producto.nombre_unidad || '-'}</p>
                    </div>
                    <div class="col-6">
                        <p class="mb-2"><strong>Stock Actual:</strong> ${producto.stock_actual}</p>
                        <p class="mb-2"><strong>Stock Mínimo:</strong> ${producto.stock_minimo}</p>
                        <p class="mb-2"><strong>Stock Máximo:</strong> ${producto.stock_maximo}</p>
                        <p class="mb-2"><strong>Ubicación:</strong> ${producto.ubicacion || '-'}</p>
                    </div>
                </div>
                <hr>
                <div class="row g-3">
                    <div class="col-6">
                        <p class="mb-2"><strong>Precio Compra:</strong> S/ ${parseFloat(producto.precio_compra).toFixed(2)}</p>
                        <p class="mb-2"><strong>Precio Venta:</strong> S/ ${parseFloat(producto.precio_venta).toFixed(2)}</p>
                    </div>
                    <div class="col-6">
                        <p class="mb-2"><strong>Peso:</strong> ${producto.peso || '-'} Kg</p>
                        <p class="mb-2"><strong>Volumen:</strong> ${producto.volumen || '-'} m³</p>
                    </div>
                </div>
                ${producto.descripcion ? `<hr><p><strong>Descripción:</strong><br>${producto.descripcion}</p>` : ''}
                ${producto.es_series ? `<hr><p><strong>Serie/Lote:</strong> ${producto.numero_serie_lote}</p>` : ''}
            </div>
        `,
        width: 700,
        confirmButtonText: 'Cerrar',
        confirmButtonColor: '#1abc9c'
    });
}

// ============================================
// EDITAR PRODUCTO
// ============================================
function editarProducto(id) {
    showLoading();
    
    fetch(`get_producto.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success) {
                productoActual = data.producto;
                cargarDatosEnFormulario(data.producto);
                
                // Abrir modal
                const modal = new bootstrap.Modal(modalProducto);
                modal.show();
            } else {
                showAlert('Error al cargar el producto', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showAlert('Error al cargar el producto', 'error');
        });
}

// ============================================
// CARGAR DATOS EN FORMULARIO
// ============================================
function cargarDatosEnFormulario(producto) {
    // Cambiar título del modal
    document.querySelector('.modal-title').innerHTML = '<i class="fas fa-edit me-2"></i>Editar Producto';
    
    // Agregar campo oculto con ID
    let idInput = formProducto.querySelector('input[name="id_producto"]');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id_producto';
        formProducto.appendChild(idInput);
    }
    idInput.value = producto.id_producto;
    
    // Cargar datos
    formProducto.querySelector('input[name="sku"]').value = producto.sku;
    formProducto.querySelector('input[name="nombre"]').value = producto.nombre;
    formProducto.querySelector('textarea[name="descripcion"]').value = producto.descripcion || '';
    formProducto.querySelector('select[name="id_categoria"]').value = producto.id_categoria || '';
    formProducto.querySelector('select[name="id_proveedor"]').value = producto.id_proveedor || '';
    formProducto.querySelector('select[name="id_unidad"]').value = producto.id_unidad || '';
    formProducto.querySelector('input[name="stock_actual"]').value = producto.stock_actual;
    formProducto.querySelector('input[name="stock_minimo"]').value = producto.stock_minimo;
    formProducto.querySelector('input[name="stock_maximo"]').value = producto.stock_maximo;
    formProducto.querySelector('input[name="precio_compra"]').value = producto.precio_compra;
    formProducto.querySelector('input[name="precio_venta"]').value = producto.precio_venta;
    formProducto.querySelector('input[name="ubicacion"]').value = producto.ubicacion || '';
    formProducto.querySelector('input[name="peso"]').value = producto.peso || '';
    formProducto.querySelector('input[name="volumen"]').value = producto.volumen || '';
    formProducto.querySelector('input[name="activo"]').checked = producto.activo == 1;
    formProducto.querySelector('input[name="es_series"]').checked = producto.es_series == 1;
    formProducto.querySelector('input[name="numero_serie_lote"]').value = producto.numero_serie_lote || '';
    
    // Mostrar/ocultar campo de serie
    document.getElementById('serieContainer').style.display = producto.es_series ? 'block' : 'none';
}

// ============================================
// ELIMINAR PRODUCTO
// ============================================
function eliminarProducto(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "Esta acción no se puede deshacer",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            showLoading();
            
            fetch(`eliminar.php?id=${id}`, {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                
                if (data.success) {
                    showAlert('Producto eliminado correctamente', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showAlert(data.message || 'Error al eliminar el producto', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showAlert('Error al eliminar el producto', 'error');
            });
        }
    });
}

// ============================================
// UTILIDADES
// ============================================

// Mostrar loading
function showLoading() {
    Swal.fire({
        title: 'Procesando...',
        html: 'Por favor espera',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

// Ocultar loading
function hideLoading() {
    Swal.close();
}

// Mostrar alerta
function showAlert(message, type = 'info') {
    const icons = {
        success: 'success',
        error: 'error',
        warning: 'warning',
        info: 'info'
    };
    
    Swal.fire({
        icon: icons[type] || 'info',
        title: message,
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
}

// Mostrar notificaciones de URL
function showNotifications() {
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.get('success') === '1') {
        showAlert('Producto guardado correctamente', 'success');
        // Limpiar URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    
    if (urlParams.get('error') === '1') {
        showAlert('Error al guardar el producto', 'error');
        window.history.replaceState({}, document.title, window.location.pathname);
    }
}

// ============================================
// EXPORTAR A EXCEL
// ============================================
function exportarExcel() {
    showLoading();
    window.location.href = 'exportar_excel.php';
    setTimeout(hideLoading, 2000);
}

// ============================================
// IMPRIMIR
// ============================================
function imprimirListado() {
    window.print();
}