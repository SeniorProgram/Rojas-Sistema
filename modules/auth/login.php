<?php
require_once __DIR__ . '/../../config/database.php';

if (isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/index.php');
}

$error = '';
$bloqueado = false;
$tiempo_espera = 0;

// Sistema anti-fuerza bruta
$max_intentos = 3;
$tiempo_bloqueo = 30;

if (!isset($_SESSION['intentos_login'])) {
    $_SESSION['intentos_login'] = 0;
    $_SESSION['ultimo_intento'] = time();
}

if (isset($_SESSION['bloqueado_hasta'])) {
    if (time() < $_SESSION['bloqueado_hasta']) {
        $bloqueado = true;
        $tiempo_espera = $_SESSION['bloqueado_hasta'] - time();
    } else {
        unset($_SESSION['bloqueado_hasta']);
        $_SESSION['intentos_login'] = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Por favor, completa ambos campos.';
        $_SESSION['intentos_login']++;
    } else {
        $stmt = $conexion->prepare("SELECT id_usuario, nombre_completo, password, id_rol, moneda FROM usuarios WHERE username = ? AND activo = 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            
            if (password_verify($password, $usuario['password'])) {
                $_SESSION['intentos_login'] = 0;
                unset($_SESSION['bloqueado_hasta']);
                
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre_usuario'] = $usuario['nombre_completo'];
                $_SESSION['id_rol'] = $usuario['id_rol'];
                $_SESSION['moneda_usuario'] = $usuario['moneda'];

                $stmt_permisos = $conexion->prepare("SELECT p.nombre_permiso FROM rol_permiso rp JOIN permisos p ON rp.id_permiso = p.id_permiso WHERE rp.id_rol = ?");
                $stmt_permisos->bind_param("i", $usuario['id_rol']);
                $stmt_permisos->execute();
                $resultado_permisos = $stmt_permisos->get_result();
                $permisos = [];
                while ($fila = $resultado_permisos->fetch_assoc()) {
                    $permisos[] = $fila['nombre_permiso'];
                }
                $_SESSION['permisos'] = $permisos;
                $_SESSION['login_exitoso'] = true;
                $stmt_permisos->close();
                $stmt->close();
            } else {
                $error = 'Usuario o contraseña incorrectos.';
                $_SESSION['intentos_login']++;
                $stmt->close();
            }
        } else {
            $error = 'Usuario o contraseña incorrectos.';
            $_SESSION['intentos_login']++;
            $stmt->close();
        }
    }

    if ($_SESSION['intentos_login'] >= $max_intentos) {
        $_SESSION['bloqueado_hasta'] = time() + $tiempo_bloqueo;
        $bloqueado = true;
        $tiempo_espera = $tiempo_bloqueo;
        $error = '';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rojas Distribuciones - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="../../image/logo.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --color-primary: #e60023;
            --color-accent: #ff3b3b;
            --color-light: #ffffff;
            --color-primary-dark: #990014;
            --color-accent-dark: #ff1f1f;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--color-light);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: auto;
            padding: 20px;
        }

        /* ============================================
           CONTENEDOR PRINCIPAL - DISEÑO SPLIT
        ============================================ */
        .login-wrapper {
            width: 100%;
            max-width: 540px;
            height: auto;
            display: block;
            background: white;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(44, 62, 80, 0.15);
            margin: 10px;
        }

        /* ============================================
           PANEL IZQUIERDO - FORMULARIO
        ============================================ */
        .login-left {
            flex: 1;
            padding: 40px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            background: white;
            position: relative;
        }

        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-primary) 0%, var(--color-accent) 100%);
        }

        .brand-section {
            margin-bottom: 40px;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .brand-logo img {
            height: 90px;
            width: auto;
            display: block;
        }

        .login-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            font-size: 16px;
            color: #64748b;
            font-weight: 400;
        }

        .form-section {
            flex: 1;
            width: 100%;
            max-width: 360px;
            margin: 0 auto;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        .input-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            height: 48px;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 0 44px 0 14px;
            font-size: 15px;
            font-weight: 500;
            color: #334155;
            transition: all 0.3s ease;
            outline: none;
        }

        .input-group input:focus {
            background: white;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
        }

        .input-group input::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .input-group input:focus ~ .input-icon {
            color: var(--color-accent);
        }

        .options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 14px;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            color: #64748b;
            font-weight: 500;
        }

        .checkbox-container input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--color-accent);
        }

        .forgot-link {
            color: var(--color-accent);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .forgot-link:hover {
            color: var(--color-accent-dark);
        }

        .btn-login {
            width: 100%;
            height: 48px;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            border: none;
            border-radius: 12px;
            color: white;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 16px rgba(44, 62, 80, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-login:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(44, 62, 80, 0.3);
        }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            font-weight: 500;
            animation: slideInDown 0.4s ease;
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #fca5a5;
        }

        .alert-warning {
            background: #fef3c7;
            color: #92400e;
            border: 2px solid #fcd34d;
        }

        .countdown {
            font-size: 20px;
            font-weight: 700;
            color: #dc2626;
        }

        /* ============================================
           PANEL DERECHO - IMAGEN
        ============================================ */
        .login-right {
            flex: 1;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-right::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(30deg, transparent 0%, transparent 49%, rgba(239, 68, 68, 0.08) 49%, rgba(239, 68, 68, 0.08) 51%, transparent 51%, transparent 100%),
                linear-gradient(-30deg, transparent 0%, transparent 49%, rgba(239, 68, 68, 0.08) 49%, rgba(239, 68, 68, 0.08) 51%, transparent 51%, transparent 100%);
            background-size: 80px 80px;
            opacity: 0.5;
        }

        .image-container {
            position: relative;
            z-index: 2;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
        }

        .image-container img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.3));
            animation: float 6s ease-in-out infinite;
        }

        /* Placeholder cuando no hay imagen */
        .image-placeholder {
            text-align: center;
            color: white;
        }

        .image-placeholder i {
            font-size: 120px;
            color: var(--color-accent);
            margin-bottom: 20px;
            opacity: 0.9;
            animation: float 6s ease-in-out infinite;
        }

        .image-placeholder h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 12px;
            color: white;
        }

        .image-placeholder p {
            font-size: 16px;
            opacity: 0.9;
            max-width: 300px;
            margin: 0 auto;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        /* ============================================
           PANTALLA DE CARGA
        ============================================ */
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.5s ease;
        }

        .loading-screen.active {
            display: flex;
            animation: fadeIn 0.5s ease forwards;
        }

        .loading-content {
            text-align: center;
            color: white;
        }

        .loading-spinner {
            width: 80px;
            height: 80px;
            margin: 0 auto 30px;
            position: relative;
        }

        .spinner-ring {
            width: 100%;
            height: 100%;
            border: 6px solid rgba(255, 255, 255, 0.2);
            border-top-color: var(--color-accent);
            border-radius: 50%;
            animation: rotate 1s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-text {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .success-icon {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--color-accent);
            animation: scaleIn 0.5s ease;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        /* ============================================
           RESPONSIVE
        ============================================ */
        @media (max-width: 968px) {
            .login-wrapper {
                flex-direction: column;
                height: auto;
                max-width: 500px;
            }

            .login-right {
                min-height: 300px;
                order: -1;
            }

            .login-left {
                padding: 40px 30px;
            }

            .image-placeholder i {
                font-size: 80px;
            }
        }

        @media (max-width: 480px) {
            .login-wrapper {
                margin: 10px;
                border-radius: 16px;
            }

            .login-left {
                padding: 30px 20px;
            }

            .login-title {
                font-size: 26px;
            }

            .options-row {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }
        }

        /* ============================================
           ANIMACIONES
        ============================================ */
        @keyframes fadeIn {
            to { opacity: 1; }
        }

        @keyframes slideInDown {
            0% { transform: translateY(-20px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }

        .shake {
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); }
            20%, 40%, 60%, 80% { transform: translateX(8px); }
        }

        .system-info {
            text-align: center;
            padding: 20px 0;
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <!-- Pantalla de Carga -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loading-content">
            <div class="success-icon" id="successIcon" style="display: none;">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="loading-spinner" id="loadingSpinner">
                <div class="spinner-ring"></div>
            </div>
            <div class="loading-text" id="loadingText">Iniciando sesión...</div>
            <div class="loading-subtext">Por favor espera</div>
        </div>
    </div>

    <!-- Contenedor Principal -->
    <div style="width: 100%; display: flex; flex-direction: column; align-items: center;">
        <div class="login-wrapper">
            <!-- Panel Izquierdo - Formulario -->
            <div class="login-left">
                <div class="brand-section">
                    <div class="brand-logo">
                        <img src="../../image/logo.png" alt="Logo del Sistema">
                    </div>
                    <h1 class="login-title">Rojas Distribuciones</h1>
                    <p class="login-subtitle">Inicia sesión en tu cuenta</p>
                </div>

                <div class="form-section">
                    <?php if ($bloqueado): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>¡Demasiados intentos!</strong><br>
                                Espera <span class="countdown" id="countdown"><?php echo $tiempo_espera; ?></span> segundos
                            </div>
                        </div>
                    <?php elseif ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <?php echo htmlspecialchars($error); ?>
                                <?php if ($_SESSION['intentos_login'] > 0): ?>
                                    <br><small>Intentos restantes: <?php echo $max_intentos - $_SESSION['intentos_login']; ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="login.php" method="POST" id="loginForm">
                        <div class="input-group">
                            <label class="input-label">Usuario</label>
                            <input type="text" name="username" placeholder="Ingresa tu usuario" required autocomplete="username" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                            <i class="fas fa-user input-icon"></i>
                        </div>

                        <div class="input-group">
                            <label class="input-label">Contraseña</label>
                            <input type="password" name="password" id="password" placeholder="Ingresa tu contraseña" required autocomplete="current-password" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                            <i class="fas fa-eye input-icon" id="togglePassword"></i>
                        </div>

                        <div class="options-row">
                            <label class="checkbox-container">
                                <input type="checkbox" name="remember" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                                Recordarme
                            </label>
                            <a href="#" class="forgot-link">¿Olvidaste tu contraseña?</a>
                        </div>

                        <button type="submit" class="btn-login" <?php echo $bloqueado ? 'disabled' : ''; ?>>
                            <i class="fas fa-sign-in-alt"></i>
                            Iniciar Sesión
                        </button>
                    </form>
                </div>
            </div>

            
        </div>

        <div class="system-info">
            <p>© 2025  Desarrollado por AdresPick. Todos los derechos reservados para VQ.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Login exitoso - Pantalla de carga
        <?php if (isset($_SESSION['login_exitoso']) && $_SESSION['login_exitoso']): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const loadingScreen = document.getElementById('loadingScreen');
                const loadingText = document.getElementById('loadingText');
                const loadingSpinner = document.getElementById('loadingSpinner');
                const successIcon = document.getElementById('successIcon');
                
                loadingScreen.classList.add('active');
                
                setTimeout(function() {
                    loadingSpinner.style.display = 'none';
                    successIcon.style.display = 'block';
                    loadingText.textContent = '¡Bienvenido!';
                }, 1500);
                
                setTimeout(function() {
                    window.location.href = '/mi_sistema/index.php';
                }, 2500);
            });
            <?php unset($_SESSION['login_exitoso']); ?>
        <?php endif; ?>

        // Countdown para desbloqueo
        <?php if ($bloqueado): ?>
            let tiempoRestante = <?php echo $tiempo_espera; ?>;
            const countdownElement = document.getElementById('countdown');
            
            const interval = setInterval(function() {
                tiempoRestante--;
                countdownElement.textContent = tiempoRestante;
                
                if (tiempoRestante <= 0) {
                    clearInterval(interval);
                    window.location.reload();
                }
            }, 1000);
        <?php endif; ?>

        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this;
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Shake animation on error
        <?php if ($error && !$bloqueado): ?>
            document.addEventListener('DOMContentLoaded', function() {
                const loginLeft = document.querySelector('.login-left');
                loginLeft.classList.add('shake');
                setTimeout(() => loginLeft.classList.remove('shake'), 500);
            });
        <?php endif; ?>

        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-danger');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                }, 5000);
            });
        });
    </script>
</body>
</html>
<?php unset($_SESSION['login_exitoso']); ?>
