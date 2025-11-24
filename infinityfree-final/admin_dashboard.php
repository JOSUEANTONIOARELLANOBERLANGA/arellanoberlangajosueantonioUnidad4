<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();

// Estadísticas
$stats = [
    'total_employees' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn(),
    'pending_requests' => $pdo->query("SELECT COUNT(*) FROM vacation_requests WHERE status = 'pending'")->fetchColumn(),
    'approved_today' => $pdo->query("SELECT COUNT(*) FROM vacation_requests WHERE status = 'approved' AND DATE(updated_at) = CURDATE()")->fetchColumn(),
];

// Solicitudes pendientes
$pending = $pdo->query("
    SELECT vr.*, u.name, u.email 
    FROM vacation_requests vr 
    JOIN users u ON vr.user_id = u.id 
    WHERE vr.status = 'pending' 
    ORDER BY vr.created_at DESC 
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?php echo SITE_NAME; ?></title>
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
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        .stat-card h3 {
            color: #718096;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-icon {
            font-size: 32px;
            opacity: 0.8;
        }
        .stat-card .number {
            font-size: 42px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        .stat-trend {
            font-size: 13px;
            color: #48bb78;
            font-weight: 600;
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
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-right: 8px;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-approve { 
            background: linear-gradient(135deg, #48bb78, #38a169);
            color: white;
        }
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(72, 187, 120, 0.4);
        }
        .btn-reject { 
            background: linear-gradient(135deg, #f56565, #e53e3e);
            color: white;
        }
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 101, 101, 0.4);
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
        }
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            .stats {
                grid-template-columns: 1fr;
            }
            .header-content {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            .table-wrapper {
                overflow-x: scroll;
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
                    <h1>Panel de Administración</h1>
                    <div class="user-info">
                        <span>👤</span>
                        <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <?php
                $unread = $pdo->query("SELECT COUNT(*) FROM notifications WHERE user_id = {$_SESSION['user_id']} AND is_read = 0")->fetchColumn();
                ?>
                <a href="notifications.php" class="logout-btn" style="position: relative;">
                    <span>🔔</span>
                    <span>Notificaciones</span>
                    <?php if ($unread > 0): ?>
                        <span style="position: absolute; top: -5px; right: -5px; background: #f56565; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700;">
                            <?php echo $unread; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="manage_employees.php" class="logout-btn">
                    <span>👥</span>
                    <span>Empleados</span>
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
    
    <div class="container">
        <div class="stats">
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Total Empleados</h3>
                    <span class="stat-icon">👥</span>
                </div>
                <div class="number"><?php echo $stats['total_employees']; ?></div>
                <div class="stat-trend">↗ Activos en el sistema</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Solicitudes Pendientes</h3>
                    <span class="stat-icon">⏳</span>
                </div>
                <div class="number"><?php echo $stats['pending_requests']; ?></div>
                <div class="stat-trend">Requieren atención</div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Aprobadas Hoy</h3>
                    <span class="stat-icon">✅</span>
                </div>
                <div class="number"><?php echo $stats['approved_today']; ?></div>
                <div class="stat-trend">↗ Procesadas exitosamente</div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-header">
                <h2>
                    <span>📋</span>
                    <span>Solicitudes Pendientes de Aprobación</span>
                </h2>
            </div>
            <?php if (count($pending) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Empleado</th>
                                <th>Email</th>
                                <th>Tipo</th>
                                <th>Fecha Inicio</th>
                                <th>Fecha Fin</th>
                                <th>Días</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending as $req): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($req['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($req['email']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $req['type'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($req['start_date'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($req['end_date'])); ?></td>
                                    <td><strong><?php echo $req['days_requested']; ?></strong></td>
                                    <td><span class="badge badge-pending">⏳ Pendiente</span></td>
                                    <td>
                                        <a href="approve_request.php?id=<?php echo $req['id']; ?>" class="btn-action btn-approve">✓ Aprobar</a>
                                        <a href="reject_request.php?id=<?php echo $req['id']; ?>" class="btn-action btn-reject">✗ Rechazar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">✅</div>
                    <p>No hay solicitudes pendientes de aprobación</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
