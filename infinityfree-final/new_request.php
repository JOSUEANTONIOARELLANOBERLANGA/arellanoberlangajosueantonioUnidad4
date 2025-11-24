<?php
require_once 'config.php';
requireLogin();

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Obtener balance actual
$balance = $pdo->prepare("SELECT * FROM vacation_balances WHERE user_id = ? AND year = YEAR(CURDATE())");
$balance->execute([$user_id]);
$balance = $balance->fetch() ?: ['available_days' => 0];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = sanitize($_POST['type'] ?? '');
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $reason = sanitize($_POST['reason'] ?? '');
    
    // Validaciones
    if (empty($type) || empty($start_date) || empty($end_date)) {
        $error = 'Todos los campos son obligatorios';
    } elseif (strtotime($start_date) > strtotime($end_date)) {
        $error = 'La fecha de inicio no puede ser posterior a la fecha de fin';
    } elseif (strtotime($start_date) < strtotime('today')) {
        $error = 'La fecha de inicio no puede ser anterior a hoy';
    } else {
        // Calcular días solicitados (excluyendo fines de semana)
        $start = new DateTime($start_date);
        $end = new DateTime($end_date);
        $end->modify('+1 day');
        $interval = new DateInterval('P1D');
        $period = new DatePeriod($start, $interval, $end);
        
        $days_requested = 0;
        foreach ($period as $date) {
            $day_of_week = $date->format('N');
            if ($day_of_week < 6) { // 1-5 son días laborables
                $days_requested++;
            }
        }
        
        if ($days_requested <= 0) {
            $error = 'Debe solicitar al menos un día laboral';
        } elseif ($type === 'vacation' && $days_requested > $balance['available_days']) {
            $error = 'No tienes suficientes días disponibles. Disponibles: ' . $balance['available_days'];
        } else {
            try {
                $pdo->beginTransaction();
                
                // Crear solicitud
                $stmt = $pdo->prepare("
                    INSERT INTO vacation_requests (user_id, type, start_date, end_date, days_requested, reason, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([$user_id, $type, $start_date, $end_date, $days_requested, $reason]);
                
                // Actualizar balance (días pendientes)
                if ($type === 'vacation') {
                    $stmt = $pdo->prepare("
                        UPDATE vacation_balances 
                        SET pending_days = pending_days + ?,
                            available_days = available_days - ?
                        WHERE user_id = ? AND year = YEAR(CURDATE())
                    ");
                    $stmt->execute([$days_requested, $days_requested, $user_id]);
                }
                
                // Log de actividad
                logActivity($user_id, 'vacation_request_created', "Tipo: $type, Días: $days_requested");
                
                // Notificar a administradores
                $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
                foreach ($admins as $admin) {
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, title, message, type)
                        VALUES (?, ?, ?, 'info')
                    ");
                    $stmt->execute([
                        $admin['id'],
                        'Nueva solicitud de vacaciones',
                        $_SESSION['name'] . " ha solicitado $days_requested días de " . ucfirst(str_replace('_', ' ', $type))
                    ]);
                }
                
                $pdo->commit();
                $success = 'Solicitud creada exitosamente. Será revisada por un administrador.';
                
                // Limpiar formulario
                $_POST = [];
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Error al crear solicitud: " . $e->getMessage());
                $error = 'Error al crear la solicitud. Por favor intenta nuevamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Solicitud - <?php echo SITE_NAME; ?></title>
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
        .balance-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
        }
        .balance-info .label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        .balance-info .value {
            font-size: 36px;
            font-weight: 800;
        }
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 600;
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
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
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        .help-text {
            font-size: 13px;
            color: #718096;
            margin-top: 5px;
        }
        @media (max-width: 768px) {
            .container {
                padding: 30px 20px;
            }
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-icon">📝</div>
            <h1>Nueva Solicitud de Vacaciones</h1>
            <p class="subtitle">Completa el formulario para solicitar tus días</p>
        </div>
        
        <div class="balance-info">
            <div class="label">Días Disponibles</div>
            <div class="value"><?php echo number_format($balance['available_days'], 1); ?></div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="type">Tipo de Solicitud *</label>
                <select name="type" id="type" required>
                    <option value="">Selecciona un tipo</option>
                    <option value="vacation">Vacaciones</option>
                    <option value="permission">Permiso</option>
                    <option value="sick_leave">Incapacidad</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="start_date">Fecha de Inicio *</label>
                <input type="date" name="start_date" id="start_date" 
                       min="<?php echo date('Y-m-d'); ?>" required>
                <p class="help-text">Los fines de semana no se cuentan</p>
            </div>
            
            <div class="form-group">
                <label for="end_date">Fecha de Fin *</label>
                <input type="date" name="end_date" id="end_date" 
                       min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="reason">Motivo (Opcional)</label>
                <textarea name="reason" id="reason" 
                          placeholder="Describe brevemente el motivo de tu solicitud..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
            </div>
            
            <div class="btn-group">
                <a href="employee_dashboard.php" class="btn btn-secondary">← Cancelar</a>
                <button type="submit" class="btn btn-primary">Enviar Solicitud →</button>
            </div>
        </form>
    </div>
    
    <script>
        // Actualizar fecha mínima de fin cuando cambia la fecha de inicio
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
        });
    </script>
</body>
</html>
