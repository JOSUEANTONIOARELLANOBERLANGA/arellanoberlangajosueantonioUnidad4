<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();
$request_id = intval($_GET['id'] ?? 0);

if ($request_id <= 0) {
    header('Location: admin_dashboard.php');
    exit;
}

// Obtener solicitud
$stmt = $pdo->prepare("
    SELECT vr.*, u.name, u.email 
    FROM vacation_requests vr 
    JOIN users u ON vr.user_id = u.id 
    WHERE vr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    header('Location: admin_dashboard.php');
    exit;
}

if ($request['status'] !== 'pending') {
    header('Location: admin_dashboard.php?error=already_processed');
    exit;
}

$error = '';
$rejection_reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rejection_reason = sanitize($_POST['rejection_reason'] ?? '');
    
    if (empty($rejection_reason)) {
        $error = 'Debes proporcionar un motivo de rechazo';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Actualizar solicitud
            $stmt = $pdo->prepare("
                UPDATE vacation_requests 
                SET status = 'rejected', 
                    approved_by = ?, 
                    approved_at = NOW(),
                    rejection_reason = ?
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id'], $rejection_reason, $request_id]);
            
            // Devolver días al balance si es vacación
            if ($request['type'] === 'vacation') {
                $stmt = $pdo->prepare("
                    UPDATE vacation_balances 
                    SET pending_days = pending_days - ?,
                        available_days = available_days + ?
                    WHERE user_id = ? AND year = YEAR(CURDATE())
                ");
                $stmt->execute([
                    $request['days_requested'],
                    $request['days_requested'],
                    $request['user_id']
                ]);
            }
            
            // Crear notificación para el empleado
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type)
                VALUES (?, ?, ?, 'warning')
            ");
            $stmt->execute([
                $request['user_id'],
                'Solicitud Rechazada',
                'Tu solicitud de ' . $request['days_requested'] . ' días ha sido rechazada. Motivo: ' . $rejection_reason
            ]);
            
            // Log de actividad
            logActivity($_SESSION['user_id'], 'request_rejected', "Solicitud ID: $request_id, Usuario: {$request['name']}, Motivo: $rejection_reason");
            
            $pdo->commit();
            
            header('Location: admin_dashboard.php?success=rejected');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error al rechazar solicitud: " . $e->getMessage());
            $error = 'Error al rechazar la solicitud. Por favor intenta nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rechazar Solicitud - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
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
        .request-info {
            background: #f7fafc;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .request-info .row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .request-info .row:last-child {
            border-bottom: none;
        }
        .request-info .label {
            font-weight: 600;
            color: #4a5568;
        }
        .request-info .value {
            color: #2d3748;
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
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
            resize: vertical;
            min-height: 120px;
        }
        textarea:focus {
            outline: none;
            border-color: #f56565;
            box-shadow: 0 0 0 3px rgba(245, 101, 101, 0.1);
        }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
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
        .btn-danger {
            background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%);
            color: white;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(245, 101, 101, 0.4);
        }
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        .btn-secondary:hover {
            background: #cbd5e0;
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
            <div class="header-icon">❌</div>
            <h1>Rechazar Solicitud</h1>
            <p class="subtitle">Proporciona un motivo para el rechazo</p>
        </div>
        
        <div class="request-info">
            <div class="row">
                <span class="label">Empleado:</span>
                <span class="value"><?php echo htmlspecialchars($request['name']); ?></span>
            </div>
            <div class="row">
                <span class="label">Tipo:</span>
                <span class="value"><?php echo ucfirst(str_replace('_', ' ', $request['type'])); ?></span>
            </div>
            <div class="row">
                <span class="label">Período:</span>
                <span class="value">
                    <?php echo date('d/m/Y', strtotime($request['start_date'])); ?> - 
                    <?php echo date('d/m/Y', strtotime($request['end_date'])); ?>
                </span>
            </div>
            <div class="row">
                <span class="label">Días solicitados:</span>
                <span class="value"><strong><?php echo $request['days_requested']; ?></strong></span>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert">⚠️ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="rejection_reason">Motivo del Rechazo *</label>
                <textarea name="rejection_reason" id="rejection_reason" required 
                          placeholder="Explica el motivo del rechazo de manera clara y profesional..."><?php echo htmlspecialchars($rejection_reason); ?></textarea>
            </div>
            
            <div class="btn-group">
                <a href="admin_dashboard.php" class="btn btn-secondary">← Cancelar</a>
                <button type="submit" class="btn btn-danger">Confirmar Rechazo</button>
            </div>
        </form>
    </div>
</body>
</html>
