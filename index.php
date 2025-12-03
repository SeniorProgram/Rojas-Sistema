<?php
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('dashboard_ver')) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

// --- Consultas para todos los paneles de resumen ---
// 1. Contar ventas emitidas
$ventas_res = $conexion->query("SELECT COUNT(id_venta) as total FROM ventas WHERE estado = 'EMITIDA'");
$total_ventas = $ventas_res ? $ventas_res->fetch_assoc()['total'] : 0;

// 2. Contar compras recibidas
$compras_res = $conexion->query("SELECT COUNT(id_compra) as total FROM compras WHERE estado = 'recibida'");
$total_compras = $compras_res ? $compras_res->fetch_assoc()['total'] : 0;

// 3. Contar productos activos
$productos_res = $conexion->query("SELECT COUNT(id_producto) as total FROM productos WHERE activo = 1");
$total_productos = $productos_res ? $productos_res->fetch_assoc()['total'] : 0;

// 4. Contar productos con bajo stock
$productos_bajos_res = $conexion->query("SELECT COUNT(id_producto) as total FROM productos WHERE activo = 1 AND stock_actual <= stock_minimo");
$total_productos_bajos = $productos_bajos_res ? $productos_bajos_res->fetch_assoc()['total'] : 0;

// --- Lógica para la gráfica de ventas ---
$sql_ventas_dias = "SELECT DATE(fecha_venta) as dia, SUM(total_venta) as total
                    FROM ventas
                    WHERE fecha_venta >= DATE_SUB(CURDATE(), INTERVAL 10 DAY) AND estado = 'completada'
                    GROUP BY DATE(fecha_venta)
                    ORDER BY dia ASC";
$resultado_ventas = $conexion->query($sql_ventas_dias);
$dias_labels = [];
for ($i = 4; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $dias_labels[$fecha] = 0;
}
if ($resultado_ventas) {
    while ($fila = $resultado_ventas->fetch_assoc()) {
        $dias_labels[$fila['dia']] = $fila['total'];
    }
}
$labels_json = json_encode(array_keys($dias_labels));
$data_json = json_encode(array_values($dias_labels));

$fecha_inicio_mes = date('Y-m-01');
$fecha_fin_mes = date('Y-m-t');

$stmt_top_prod = $conexion->prepare("SELECT p.nombre, SUM(dv.cantidad) AS total_cantidad FROM detalle_ventas dv JOIN ventas v ON dv.id_venta = v.id_venta JOIN productos p ON dv.id_producto = p.id_producto WHERE v.estado='completada' AND DATE(v.fecha_venta) BETWEEN ? AND ? GROUP BY p.nombre ORDER BY total_cantidad DESC LIMIT 5");
$stmt_top_prod->bind_param("ss", $fecha_inicio_mes, $fecha_fin_mes);
$stmt_top_prod->execute();
$top_productos_res = $stmt_top_prod->get_result();
$top_productos = $top_productos_res ? $top_productos_res->fetch_all(MYSQLI_ASSOC) : [];
$stmt_top_prod->close();

$stmt_mejores_clientes = $conexion->prepare("SELECT COALESCE(c.nombre_cliente,'Venta genérica') AS nombre_cliente, COUNT(v.id_venta) AS num_ventas, SUM(v.total_venta) AS total FROM ventas v LEFT JOIN clientes c ON v.id_cliente = c.id_cliente WHERE v.estado='completada' AND DATE(v.fecha_venta) BETWEEN ? AND ? GROUP BY c.id_cliente ORDER BY total DESC LIMIT 5");
$stmt_mejores_clientes->bind_param("ss", $fecha_inicio_mes, $fecha_fin_mes);
$stmt_mejores_clientes->execute();
$mejores_clientes_res = $stmt_mejores_clientes->get_result();
$mejores_clientes = $mejores_clientes_res ? $mejores_clientes_res->fetch_all(MYSQLI_ASSOC) : [];
$stmt_mejores_clientes->close();

$res_ingresos_mes = $conexion->prepare("SELECT SUM(total_venta) AS total_ingresos, COUNT(*) AS num_ventas FROM ventas WHERE estado='completada' AND DATE(fecha_venta) BETWEEN ? AND ?");
$res_ingresos_mes->bind_param("ss", $fecha_inicio_mes, $fecha_fin_mes);
$res_ingresos_mes->execute();
$ingresos_mes = $res_ingresos_mes->get_result()->fetch_assoc();
$res_ingresos_mes->close();

$resultado_valor_inv = $conexion->query("SELECT SUM(stock * precio_compra) AS valor_total FROM productos");
$valor_inventario_total = ($resultado_valor_inv) ? ($resultado_valor_inv->fetch_assoc()['valor_total'] ?? 0) : 0;

require_once __DIR__ . '/includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    :root {
        --color-primary: #e60023;
        --color-accent: #ff3b3b;
        --color-light: #ffffff;
        --color-primary-dark: #990014;
        --color-primary-light: #ff4d4d;
        --color-accent-dark: #ff1f1f;
        --color-accent-light: #ff8a8a;
    }

    body {
        font-family: 'Inter', sans-serif !important;
        background: var(--color-light) !important;
        color: #334155 !important;
    }

    .dashboard-content {
        padding: 1rem;
        transition: all 0.3s ease;
    }

    /* ============================================
       HEADER PRINCIPAL - TECH STYLE
    ============================================ */
    .main-header {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        padding: 2.5rem 0;
        margin: -1rem -1rem 2.5rem -1rem;
        position: relative;
        overflow: hidden;
        border-radius: 0 0 24px 24px;
        box-shadow: 0 8px 24px rgba(44, 62, 80, 0.15);
    }

    .main-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.03);
        background-image: 
            linear-gradient(30deg, transparent 0%, transparent 49%, rgba(26, 188, 156, 0.05) 49%, rgba(26, 188, 156, 0.05) 51%, transparent 51%, transparent 100%),
            linear-gradient(-30deg, transparent 0%, transparent 49%, rgba(26, 188, 156, 0.05) 49%, rgba(26, 188, 156, 0.05) 51%, transparent 51%, transparent 100%);
        background-size: 60px 60px;
    }

    .main-header::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--color-accent);
    }

    .main-header .container-fluid {
        position: relative;
        z-index: 2;
        padding: 0 2rem;
    }

    .main-title {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        letter-spacing: -0.025em;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .main-title i {
        color: var(--color-accent);
        font-size: 2.25rem;
    }

    .main-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
        font-weight: 400;
    }

    .user-name {
        color: var(--color-accent);
        font-weight: 600;
        background: rgba(26, 188, 156, 0.15);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        display: inline-block;
        border: 1px solid rgba(26, 188, 156, 0.2);
    }

    /* ============================================
       TARJETAS DE ESTADÍSTICAS - TECH STYLE
    ============================================ */
    .stats-container {
        margin-bottom: 3rem;
    }

    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 2rem;
        box-shadow: 0 4px 12px rgba(44, 62, 80, 0.08);
        border: 1px solid rgba(44, 62, 80, 0.1);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        height: 100%;
    }

    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 28px rgba(44, 62, 80, 0.15);
        border-color: var(--card-color);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--card-color);
    }

    .stat-card.primary {
        --card-color: var(--color-primary);
    }

    .stat-card.accent {
        --card-color: var(--color-accent);
    }

    .stat-card.success {
        --card-color: #16a085;
    }

    .stat-card.warning {
        --card-color: #f39c12;
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.5rem;
    }

    .stat-icon {
        width: 64px;
        height: 64px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        color: white;
        background: var(--card-color);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .stat-number {
        font-size: 3rem;
        font-weight: 800;
        color: var(--card-color);
        line-height: 1;
        margin-bottom: 0.5rem;
        letter-spacing: -0.02em;
    }

    .stat-label {
        font-size: 1rem;
        color: #64748b;
        font-weight: 500;
        margin-bottom: 1.5rem;
    }

    .stat-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        text-decoration: none;
        color: var(--card-color);
        font-weight: 600;
        font-size: 0.875rem;
        transition: all 0.2s;
        padding: 0.875rem 1.25rem;
        background: rgba(44, 62, 80, 0.04);
        border-radius: 10px;
        margin: -0.5rem -1rem -1rem -1rem;
        margin-top: auto;
    }

    .stat-link:hover {
        color: white;
        background: var(--card-color);
        transform: translateY(-2px);
        text-decoration: none;
    }

    .stat-link i {
        transition: transform 0.2s;
    }

    .stat-link:hover i {
        transform: translateX(4px);
    }

    /* ============================================
       GRÁFICA - TECH STYLE
    ============================================ */
    .chart-container {
        margin-top: 2rem;
    }

    .chart-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 12px rgba(44, 62, 80, 0.08);
        border: 1px solid rgba(44, 62, 80, 0.1);
        overflow: hidden;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .chart-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px rgba(44, 62, 80, 0.15);
    }

    .chart-header {
        background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
        color: white;
        padding: 1.5rem 2rem;
        display: flex;
        align-items: center;
        font-weight: 600;
        font-size: 1.1rem;
        position: relative;
    }

    .chart-header::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 2rem;
        right: 2rem;
        height: 2px;
        background: linear-gradient(90deg, transparent, var(--color-accent), transparent);
    }

    .chart-header i {
        margin-right: 0.75rem;
        font-size: 1.3rem;
        color: var(--color-accent);
    }

.chart-body {
        padding: 2.5rem;
    }

    .list-card { background: white; border-radius: 16px; box-shadow: 0 4px 12px rgba(44, 62, 80, 0.08); border: 1px solid rgba(44, 62, 80, 0.1); overflow: hidden; }
    .list-header { background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%); color: white; padding: 1rem 1.5rem; font-weight: 600; display:flex; align-items:center }
    .list-header i { margin-right:.6rem; color: var(--color-accent) }
    .list-body { padding: 1rem 1.5rem }
    .list-item { display:flex; align-items:center; justify-content:space-between; padding:.6rem 0; border-bottom:1px solid rgba(44,62,80,.08) }
    .list-item:last-child { border-bottom:none }
    .badge-soft { background: rgba(44,62,80,.06); color:#334155; padding:.3rem .6rem; border-radius:999px; font-weight:600 }
    .kpi-card { background:#fff; border-radius:14px; box-shadow:0 4px 12px rgba(44,62,80,.08); border:1px solid rgba(44,62,80,.1); padding:1rem; height:100% }
    .kpi-title { color:#64748b; font-weight:600; margin-bottom:.25rem }
    .kpi-value { font-size:1.4rem; font-weight:800; color:#16a085 }

    /* ============================================
       RESPONSIVE
    ============================================ */
    @media (max-width: 768px) {
        .main-title {
            font-size: 2rem;
        }
        
        .main-title i {
            font-size: 1.75rem;
        }
        
        .main-subtitle {
            font-size: 1rem;
        }
        
        .stat-card {
            padding: 1.5rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
        }
        
        .main-header .container-fluid {
            padding: 0 1rem;
        }

        .chart-body {
            padding: 1.5rem;
        }
    }

    /* ============================================
       ANIMACIONES
    ============================================ */
    .stat-card {
        animation: fadeInUp 0.6s ease;
        animation-fill-mode: backwards;
    }

    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }

    .chart-card {
        animation: fadeInUp 0.6s ease 0.5s backwards;
    }

    @keyframes fadeInUp {
        0% {
            transform: translateY(30px);
            opacity: 0;
        }
        100% {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .welcome-message {
        animation: fadeIn 0.8s ease;
    }

    @keyframes fadeIn {
        0% { opacity: 0; }
        100% { opacity: 1; }
    }

    /* Efecto de brillo en el header */
    @keyframes shimmer {
        0% { background-position: -1000px 0; }
        100% { background-position: 1000px 0; }
    }
</style>

<div class="dashboard-content">
    <!-- Header Principal Tech -->
    <div class="main-header">
        <div class="container-fluid">
            <div class="welcome-message">
                <h1 class="main-title">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </h1>
                <p class="main-subtitle">
                    Bienvenido, <span class="user-name"><?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario'); ?></span>. 
                    Desde aquí puedes gestionar las operaciones del sistema.
                </p>
            </div>
        </div>
    </div>

    <!-- Tarjetas de Estadísticas -->
    <div class="stats-container">
        <div class="row g-4">
            <!-- Ventas -->
            <div class="col-xl-3 col-md-6">
                <div class="stat-card accent">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo number_format($total_ventas); ?></div>
                            <div class="stat-label">Ventas Realizadas</div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                    <a href="/mi_sistema/modules/ventas/listado_ventas.php" class="stat-link">
                        <span>Ver Detalles</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Compras -->
            <div class="col-xl-3 col-md-6">
                <div class="stat-card primary">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo number_format($total_compras); ?></div>
                            <div class="stat-label">Compras Realizadas</div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                    </div>
                    <a href="/mi_sistema/modules/compras/index.php" class="stat-link">
                        <span>Ver Detalles</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Productos -->
            <div class="col-xl-3 col-md-6">
                <div class="stat-card success">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo number_format($total_productos); ?></div>
                            <div class="stat-label">Productos en Inventario</div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                    </div>
                    <a href="/mi_sistema/modules/productos/index.php" class="stat-link">
                        <span>Ver Detalles</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Productos Bajos -->
            <div class="col-xl-3 col-md-6">
                <div class="stat-card warning">
                    <div class="stat-header">
                        <div>
                            <div class="stat-number"><?php echo number_format($total_productos_bajos); ?></div>
                            <div class="stat-label">Productos Bajo Stock</div>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                    <a href="/mi_sistema/modules/reportes/stock_bajo.php" class="stat-link">
                        <span>Ver Detalles</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfica de Ventas -->
    <div class="chart-container">
        <div class="chart-card">
            <div class="chart-header">
                <i class="fas fa-chart-area"></i>
                Ventas de los Últimos 5 Días
            </div>
            <div class="chart-body">
                <canvas id="graficoVentas" width="100%" height="60"></canvas>
            </div>
        </div>
    </div>

    <div class="stats-container">
        <div class="row g-4">
            <div class="col-xl-4 col-md-6">
                <div class="kpi-card">
                    <div class="kpi-title">Ingresos del mes</div>
                    <div class="kpi-value"><?php echo getMoneda(); ?><?php echo number_format($ingresos_mes['total_ingresos'] ?? 0, 2); ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="kpi-card">
                    <div class="kpi-title">Ventas del mes</div>
                    <div class="kpi-value"><?php echo number_format($ingresos_mes['num_ventas'] ?? 0); ?></div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6">
                <div class="kpi-card">
                    <div class="kpi-title">Valor del inventario</div>
                    <div class="kpi-value"><?php echo getMoneda(); ?><?php echo number_format($valor_inventario_total ?? 0, 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-6 col-md-12">
            <div class="list-card">
                <div class="list-header"><i class="fas fa-star"></i>Top 5 Productos más vendidos (mes)</div>
                <div class="list-body">
                    <?php if (!empty($top_productos)): foreach ($top_productos as $p): ?>
                        <div class="list-item">
                            <span><?php echo htmlspecialchars($p['nombre']); ?></span>
                            <span class="badge-soft"><?php echo number_format($p['total_cantidad']); ?> unid.</span>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="text-muted">Sin datos en el período.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-xl-6 col-md-12">
            <div class="list-card">
                <div class="list-header"><i class="fas fa-user-tie"></i>Mejores Clientes (mes)</div>
                <div class="list-body">
                    <?php if (!empty($mejores_clientes)): foreach ($mejores_clientes as $c): ?>
                        <div class="list-item">
                            <span><?php echo htmlspecialchars($c['nombre_cliente']); ?></span>
                            <span class="badge-soft"><?php echo getMoneda(); ?><?php echo number_format($c['total'] ?? 0, 2); ?> · <?php echo (int)($c['num_ventas'] ?? 0); ?> ventas</span>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="text-muted">Sin datos en el período.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Datos para el gráfico
    const labelsVentas = <?php echo $labels_json; ?>;
    const dataVentas = <?php echo $data_json; ?>;

    // Configuración del gráfico con colores tech
    const ctx = document.getElementById('graficoVentas').getContext('2d');
    
    // Crear gradiente
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, 'rgba(26, 188, 156, 0.3)');
    gradient.addColorStop(1, 'rgba(26, 188, 156, 0.01)');

    const graficoVentas = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labelsVentas.map(label => {
                const date = new Date(label);
                return date.toLocaleDateString('es-ES', { 
                    month: 'short', 
                    day: 'numeric' 
                });
            }),
            datasets: [{
                label: 'Ventas',
                data: dataVentas,
                borderColor: '#1abc9c',
                backgroundColor: gradient,
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#1abc9c',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 3,
                pointRadius: 6,
                pointHoverRadius: 9,
                pointHoverBackgroundColor: '#16a085',
                pointHoverBorderColor: '#ffffff',
                pointHoverBorderWidth: 3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#2c3e50',
                    titleColor: '#1abc9c',
                    bodyColor: '#ecf0f1',
                    borderColor: '#1abc9c',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: function(context) {
                            return 'Total: S/ ' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(44, 62, 80, 0.08)',
                        drawBorder: false,
                    },
                    ticks: {
                        color: '#64748b',
                        font: {
                            size: 12,
                            weight: '500',
                            family: 'Inter'
                        },
                        callback: function(value) {
                            return 'S/ ' + value;
                        }
                    },
                    border: {
                        display: false
                    }
                },
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#64748b',
                        font: {
                            size: 12,
                            weight: '500',
                            family: 'Inter'
                        }
                    },
                    border: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index',
            }
        }
    });

    // Animación de los números
    function animateNumbers() {
        const numbers = document.querySelectorAll('.stat-number');
        
        numbers.forEach((element, index) => {
            const finalNumber = parseInt(element.textContent.replace(/,/g, ''));
            const duration = 2000;
            const increment = finalNumber / (duration / 16);
            let currentNumber = 0;
            
            const timer = setInterval(() => {
                currentNumber += increment;
                if (currentNumber >= finalNumber) {
                    element.textContent = finalNumber.toLocaleString();
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(currentNumber).toLocaleString();
                }
            }, 16);
        });
    }

    // Ejecutar animación cuando la página carga
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            animateNumbers();
        }, 600);
    });
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
