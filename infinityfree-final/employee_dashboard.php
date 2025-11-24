<?php
require_once 'config.php';
requireLogin();

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

// Balance de vacaciones
$balance = $pdo->prepare("SELECT * FROM vacation_balances WHERE user_id = ?");
$balance->execute([$user_id]);
$balance = $balance->fetch() ?: ['available_days' => 0, 'used_days' => 0, 'pending_days' => 0];

// Solicitudes recientes
$requests = $pdo->prepare("
    SELECT * FROM vacation_requests 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$requests->execute([$user_id]);
$requests = $requests->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Dashboard - <?php echo SITE_NAME; ?></title>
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
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-icon {
            font-size: 36px;
            animation: float 3s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }
        .header h1 { 
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .user-info { 
            font-size: 14px;
            opacity: 0.95;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .security-badge {
            background: rgba(255,255,255,0.15);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .logout-btn:hover { 
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        .balance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            margin-bottom: 35px;
            color: white;
            position: relative;
            overflow: hidden;
        }
        .balance-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: movePattern 20s linear infinite;
        }
        @keyframes movePattern {
            0% { transform: translate(0, 0); }
            100% { transform: translate(30px, 30px); }
        }
        .balance-card h2 {
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }
        .balance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            position: relative;
            z-index: 1;
        }
        .balance-item {
            text-align: center;
            padding: 25px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s;
        }
        .balance-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.25);
        }
        .balance-item .label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .balance-item .value {
            font-size: 42px;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .balance-item .icon {
            font-size: 32px;
            margin-bottom: 10px;
            display: block;
        }
        .section {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }
        .section h2 {
            color: #2d3748;
            font-size: 22px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        th, td {
            padding: 16px;
            text-align: left;
        }
        th {
            background: #f7fafc;
            font-weight: 700;
            color: #4a5568;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
        }
        td {
            border-bottom: 1px solid #f0f2f5;
            color: #2d3748;
            font-size: 14px;
        }
        tr:hover td {
            background: #f7fafc;
        }
        .badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
        }
        .badge-pending { 
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }
        .badge-approved { 
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }
        .badge-rejected { 
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        .empty-state p {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 20px;
        }
        .btn-new {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 14px 28px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 15px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-new:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
        }
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            .balance-grid {
                grid-template-columns: 1fr;
            }
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="header-left">
                <span class="header-icon">🏖️</span>
                <div>
                    <h1>Mi Panel de Vacaciones</h1>
                    <div class="user-info">
                        <span>👤</span>
                        <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <?php
                $unread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $unread->execute([$user_id]);
                $unread_count = $unread->fetchColumn();
                ?>
                <a href="notifications.php" class="logout-btn" style="position: relative;">
                    <span>🔔</span>
                    <span>Notificaciones</span>
                    <?php if ($unread_count > 0): ?>
                        <span style="position: absolute; top: -5px; right: -5px; background: #f56565; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700;">
                            <?php echo $unread_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <?php if (isSecureConnection()): ?>
                    <div class="security-badge">
                        <span>🔐</span>
                        <span>SSL Activo</span>
                    </div>
                <?php endif; ?>
                <a href="logout.php" class="logout-btn">
                    <span>🚪</span>
                    <span>Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="balance-card">
            <h2>📊 Mi Balance de Vacaciones</h2>
            <div class="balance-grid">
                <div class="balance-item">
                    <span class="icon">✨</span>
                    <div class="label">Días Disponibles</div>
                    <div class="value"><?php echo $balance['available_days']; ?></div>
                </div>
                <div class="balance-item">
                    <span class="icon">📅</span>
                    <div class="label">Días Usados</div>
                    <div class="value"><?php echo $balance['used_days']; ?></div>
                </div>
                <div class="balance-item">
                    <span class="icon">⏳</span>
                    <div class="label">Días Pendientes</div>
                    <div class="value"><?php echo $balance['pending_days']; ?></div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h2>
                    <span>📋</span>
                    <span>Historial de Solicitudes</span>
                </h2>
                <a href="new_request.php" class="btn-new">
                    <span>➕</span>
                    <span>Nueva Solicitud</span>
                </a>
            </div>
            
            <?php if (count($requests) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Fecha Inicio</th>
                                <th>Fecha Fin</th>
                                <th>Días Solicitados</th>
                                <th>Estado</th>
                                <th>Fecha de Solicitud</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $req): ?>
                                <tr>
                                    <td><strong><?php echo ucfirst(str_replace('_', ' ', $req['type'])); ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($req['start_date'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($req['end_date'])); ?></td>
                                    <td><strong><?php echo $req['days_requested']; ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $req['status']; ?>">
                                            <?php 
                                            $status_icons = [
                                                'pending' => '⏳',
                                                'approved' => '✅',
                                                'rejected' => '❌'
                                            ];
                                            echo $status_icons[$req['status']] . ' ' . ucfirst($req['status']); 
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($req['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📝</div>
                    <p>No tienes solicitudes de vacaciones aún</p>
                    <a href="new_request.php" class="btn-new">
                        <span>➕</span>
                        <span>Crear Primera Solicitud</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
