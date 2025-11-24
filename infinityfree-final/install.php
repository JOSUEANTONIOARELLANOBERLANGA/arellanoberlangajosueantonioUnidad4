<?php
/**
 * Script de Instalación Automática
 * Sistema de Gestión de Vacaciones
 */

// Verificar si ya está instalado
if (file_exists('config.php')) {
    $config_content = file_get_contents('config.php');
    if (strpos($config_content, 'sql101.infinityfree.com') === false) {
        die('El sistema ya está configurado. Elimina este archivo por seguridad.');
    }
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 1) {
        // Validar conexión a base de datos
        $db_host = trim($_POST['db_host'] ?? '');
        $db_name = trim($_POST['db_name'] ?? '');
        $db_user = trim($_POST['db_user'] ?? '');
        $db_pass = $_POST['db_pass'] ?? '';
        $db_port = trim($_POST['db_port'] ?? '3306');
        
        if (empty($db_host) || empty($db_name) || empty($db_user)) {
            $error = 'Todos los campos son obligatorios';
        } else {
            try {
                $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
                $pdo = new PDO($dsn, $db_user, $db_pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                ]);
                
                // Guardar en sesión
                session_start();
                $_SESSION['install_db'] = [
                    'host' => $db_host,
                    'name' => $db_name,
                    'user' => $db_user,
                    'pass' => $db_pass,
                    'port' => $db_port
                ];
                
                header('Location: install.php?step=2');
                exit;
                
            } catch (PDOException $e) {
                $error = 'Error de conexión: ' . $e->getMessage();
            }
        }
    } elseif ($step == 2) {
        // Importar base de datos
        session_start();
        $db = $_SESSION['install_db'] ?? null;
        
        if (!$db) {
            header('Location: install.php?step=1');
            exit;
        }
        
        try {
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Leer y ejecutar SQL
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);
            
            header('Location: install.php?step=3');
            exit;
            
        } catch (PDOException $e) {
            $error = 'Error al importar base de datos: ' . $e->getMessage();
        }
    } elseif ($step == 3) {
        // Actualizar config.php
        session_start();
        $db = $_SESSION['install_db'] ?? null;
        
        if (!$db) {
            header('Location: install.php?step=1');
            exit;
        }
        
        $config_content = file_get_contents('config.php');
        
        // Reemplazar credenciales
        $config_content = preg_replace(
            "/\\\$host = '[^']*';/",
            "\$host = '{$db['host']}';",
            $config_content
        );
        $config_content = preg_replace(
            "/\\\$dbname = '[^']*';/",
            "\$dbname = '{$db['name']}';",
            $config_content
        );
        $config_content = preg_replace(
            "/\\\$user = '[^']*';/",
            "\$user = '{$db['user']}';",
            $config_content
        );
        $config_content = preg_replace(
            "/\\\$pass = '[^']*';/",
            "\$pass = '{$db['pass']}';",
            $config_content
        );
        $config_content = preg_replace(
            "/\\\$port = '[^']*';/",
            "\$port = '{$db['port']}';",
            $config_content
        );
        
        file_put_contents('config.php', $config_content);
        
        // Limpiar sesión
        unset($_SESSION['install_db']);
        
        header('Location: install.php?step=4');
        exit;
    }
}

session_start();
$db = $_SESSION['install_db'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación - Sistema de Gestión de Vacaciones</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 600px;
            width: 100%;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
        h1 {
            color: #2d3748;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .subtitle {
            color: #718096;
            font-size: 14px;
        }
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 2px solid #e2e8f0;
        }
        .step {
            flex: 1;
            text-align: center;
            position: relative;
        }
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #a0aec0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-weight: 700;
        }
        .step.active .step-number {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .step.completed .step-number {
            background: #48bb78;
            color: white;
        }
        .step-label {
            font-size: 12px;
            color: #718096;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 600;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .btn {
            width: 100%;
            padding: 14px 24px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .info-box {
            background: #f7fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-box h3 {
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 16px;
        }
        .info-box p {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.6;
        }
        .credentials {
            background: #fef3c7;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }
        .credentials strong {
            display: block;
            margin-bottom: 8px;
            color: #92400e;
        }
        .credentials code {
            background: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-icon">🏖️</div>
            <h1>Instalación del Sistema</h1>
            <p class="subtitle">Configuración paso a paso</p>
        </div>
        
        <div class="steps">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">
                <div class="step-number">1</div>
                <div class="step-label">Base de Datos</div>
            </div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">
                <div class="step-number">2</div>
                <div class="step-label">Importar</div>
            </div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?> <?php echo $step > 3 ? 'completed' : ''; ?>">
                <div class="step-number">3</div>
                <div class="step-label">Configurar</div>
            </div>
            <div class="step <?php echo $step >= 4 ? 'active' : ''; ?>">
                <div class="step-number">4</div>
                <div class="step-label">Completado</div>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <div class="info-box">
                <h3>📊 Configuración de Base de Datos</h3>
                <p>Ingresa las credenciales de tu base de datos MySQL. Puedes encontrar esta información en el panel de control de tu hosting.</p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Host de Base de Datos</label>
                    <input type="text" name="db_host" value="localhost" required>
                </div>
                <div class="form-group">
                    <label>Nombre de Base de Datos</label>
                    <input type="text" name="db_name" required>
                </div>
                <div class="form-group">
                    <label>Usuario</label>
                    <input type="text" name="db_user" required>
                </div>
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="db_pass">
                </div>
                <div class="form-group">
                    <label>Puerto</label>
                    <input type="text" name="db_port" value="3306" required>
                </div>
                <button type="submit" class="btn">Continuar →</button>
            </form>
            
        <?php elseif ($step == 2): ?>
            <div class="info-box">
                <h3>📥 Importar Base de Datos</h3>
                <p>Se importarán las tablas y datos iniciales del sistema.</p>
            </div>
            
            <form method="POST">
                <button type="submit" class="btn">Importar Base de Datos →</button>
            </form>
            
        <?php elseif ($step == 3): ?>
            <div class="info-box">
                <h3>⚙️ Actualizar Configuración</h3>
                <p>Se actualizará el archivo config.php con las credenciales de tu base de datos.</p>
            </div>
            
            <form method="POST">
                <button type="submit" class="btn">Actualizar Configuración →</button>
            </form>
            
        <?php elseif ($step == 4): ?>
            <div class="alert alert-success">
                ✅ ¡Instalación completada exitosamente!
            </div>
            
            <div class="info-box">
                <h3>🎉 Sistema Instalado</h3>
                <p>El sistema está listo para usar. Por favor elimina el archivo <code>install.php</code> por seguridad.</p>
                
                <div class="credentials">
                    <strong>Credenciales de Acceso:</strong>
                    Administrador: <code>admin@example.com</code> / <code>admin123</code><br>
                    Empleado: <code>employee@example.com</code> / <code>employee123</code>
                </div>
            </div>
            
            <a href="login.php" class="btn" style="display: block; text-align: center; text-decoration: none; margin-top: 20px;">
                Ir al Sistema →
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
