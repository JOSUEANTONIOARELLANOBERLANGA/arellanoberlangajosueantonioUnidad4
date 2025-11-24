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

try {
    $pdo->beginTransaction();
    
    // Actualizar solicitud
    $stmt = $pdo->prepare("
        UPDATE vacation_requests 
        SET status = 'approved', 
            approved_by = ?, 
            approved_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $request_id]);
    
    // Actualizar balance
    if ($request['type'] === 'vacation') {
        $stmt = $pdo->prepare("
            UPDATE vacation_balances 
            SET pending_days = pending_days - ?,
                used_days = used_days + ?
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
        VALUES (?, ?, ?, 'success')
    ");
    $stmt->execute([
        $request['user_id'],
        'Solicitud Aprobada',
        'Tu solicitud de ' . $request['days_requested'] . ' días ha sido aprobada por ' . $_SESSION['name']
    ]);
    
    // Log de actividad
    logActivity($_SESSION['user_id'], 'request_approved', "Solicitud ID: $request_id, Usuario: {$request['name']}");
    
    $pdo->commit();
    
    header('Location: admin_dashboard.php?success=approved');
    exit;
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Error al aprobar solicitud: " . $e->getMessage());
    header('Location: admin_dashboard.php?error=approval_failed');
    exit;
}
