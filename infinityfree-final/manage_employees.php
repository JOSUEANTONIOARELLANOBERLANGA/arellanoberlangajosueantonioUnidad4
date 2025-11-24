<?php
require_once 'config.php';
requireAdmin();

$pdo = getDBConnection();

// Obtener todos los empleados
$employees = $pdo->query("
    SELECT u.*, 
           vb.available_days, 
           vb.used_days, 
           vb.pending_days,
           (SELECT COUNT(*) FROM vacation_requests WHERE user_id = u.id AND status = 'pending') as pending_requests
    FROM users u
    LEFT JOIN vacation_balances vb ON u.id = vb.user_id AND vb.year = YEAR(CURDATE())
    WHERE u.role = 'employee'
    ORDER BY u.name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Empleados - <?php echo SITE_NAME; ?></title>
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
            max-width: 1400px;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
        }
        .section {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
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
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-active {
            background: #c6f6d5;
            color: #22543d;
        }
        .badge-inactive {
            background: #fed7d7;
            color: #742a2a;
        }
        .stats-mini {
            display: flex;
            gap: 10px;
            font-size: 13px;
        }
        .stat-item {
            padding: 4px 10px;
            background: #f7fafc;
            border-radius: 6px;
        }
        .stat-item strong {
            color: #667eea;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #a0aec0;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>
                <span>👥</span>
                <span>Gestión de Empleados</span>
            </h1>
            <a href="admin_dashboard.php" class="back-btn">← Volver al Dashboard</a>
        </div>
    </div>
    
    <div class="container">
        <div class="section">
            <?php if (count($employees) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Fecha de Contratación</th>
                            <th>Balance de Vacaciones</th>
                            <th>Solicitudes Pendientes</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($emp['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                <td><?php echo $emp['hire_date'] ? date('d/m/Y', strtotime($emp['hire_date'])) : 'N/A'; ?></td>
                                <td>
                                    <div class="stats-mini">
                                        <span class="stat-item">
                                            Disponibles: <strong><?php echo $emp['available_days'] ?? 0; ?></strong>
                                        </span>
                                        <span class="stat-item">
                                            Usados: <strong><?php echo $emp['used_days'] ?? 0; ?></strong>
                                        </span>
                                        <span class="stat-item">
                                            Pendientes: <strong><?php echo $emp['pending_days'] ?? 0; ?></strong>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($emp['pending_requests'] > 0): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e;">
                                            <?php echo $emp['pending_requests']; ?> pendiente(s)
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #a0aec0;">Sin solicitudes</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $emp['status']; ?>">
                                        <?php echo ucfirst($emp['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👥</div>
                    <p>No hay empleados registrados</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
