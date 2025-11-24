<?php
require_once 'config.php';
requireLogin();

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Marcar notificación como leída
if (isset($_GET['mark_read'])) {
    $notification_id = intval($_GET['mark_read']);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    header('Location: notifications.php');
    exit;
}

// Marcar todas como leídas
if (isset($_GET['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header('Location: notifications.php');
    exit;
}

// Obtener notificaciones
$notifications = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$notifications->execute([$user_id]);
$notifications = $notifications->fetchAll();

$unread_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$unread_count->execute([$user_id]);
$unread_count = $unread_count->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones - <?php echo SITE_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 {
            font-size: 26px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        .actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .unread-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
        }
        .mark-all-btn {
            background: #48bb78;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .mark-all-btn:hover {
            background: #38a169;
            transform: translateY(-2px);
        }
        .notification {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        .notification:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        .notification.unread {
            background: #f7fafc;
            border-left-color: #667eea;
        }
        .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        .notification-title {
            font-weight: 700;
            font-size: 16px;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .notification-time {
            font-size: 13px;
            color: #a0aec0;
        }
        .notification-message {
            color: #4a5568;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        .notification-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .type-badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .type-info { background: #bee3f8; color: #2c5282; }
        .type-success { background: #c6f6d5; color: #22543d; }
        .type-warning { background: #feebc8; color: #7c2d12; }
        .type-error { background: #fed7d7; color: #742a2a; }
        .mark-read-btn {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .mark-read-btn:hover {
            text-decoration: underline;
        }
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 12px;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
        .empty-state p {
            color: #a0aec0;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>
                <span>🔔</span>
                <span>Notificaciones</span>
            </h1>
            <a href="<?php echo isAdmin() ? 'admin_dashboard.php' : 'employee_dashboard.php'; ?>" class="back-btn">
                ← Volver al Dashboard
            </a>
        </div>
    </div>
    
    <div class="container">
        <?php if (count($notifications) > 0): ?>
            <div class="actions">
                <div class="unread-badge">
                    <?php echo $unread_count; ?> sin leer
                </div>
                <?php if ($unread_count > 0): ?>
                    <a href="?mark_all_read=1" class="mark-all-btn">
                        ✓ Marcar todas como leídas
                    </a>
                <?php endif; ?>
            </div>
            
            <?php foreach ($notifications as $notif): ?>
                <div class="notification <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                    <div class="notification-header">
                        <div class="notification-title">
                            <?php
                            $icons = [
                                'info' => 'ℹ️',
                                'success' => '✅',
                                'warning' => '⚠️',
                                'error' => '❌'
                            ];
                            echo $icons[$notif['type']];
                            ?>
                            <?php echo htmlspecialchars($notif['title']); ?>
                        </div>
                        <div class="notification-time">
                            <?php echo date('d/m/Y H:i', strtotime($notif['created_at'])); ?>
                        </div>
                    </div>
                    <div class="notification-message">
                        <?php echo htmlspecialchars($notif['message']); ?>
                    </div>
                    <div class="notification-footer">
                        <span class="type-badge type-<?php echo $notif['type']; ?>">
                            <?php echo ucfirst($notif['type']); ?>
                        </span>
                        <?php if (!$notif['is_read']): ?>
                            <a href="?mark_read=<?php echo $notif['id']; ?>" class="mark-read-btn">
                                Marcar como leída
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <p>No tienes notificaciones</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
