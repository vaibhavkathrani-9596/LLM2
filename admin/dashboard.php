<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: /LLM2/admin/login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';

// Stats
$totalCustomers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM customers"))['c'];
$totalQRCodes   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM qr_codes"))['c'];
$usedQRCodes    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM qr_codes WHERE is_used = 1"))['c'];
$totalRedeemed  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM redemptions"))['c'];
$unusedQRCodes  = $totalQRCodes - $usedQRCodes;

// Recent customers
$customers = mysqli_query($conn,
    "SELECT name, email, points, created_at FROM customers ORDER BY created_at DESC LIMIT 8");

// Recent redemptions
$redemptions = mysqli_query($conn,
    "SELECT c.name, r.name as reward, rd.points_spent, rd.redeemed_at
     FROM redemptions rd
     JOIN customers c ON rd.customer_id = c.id
     JOIN rewards r   ON rd.reward_id   = r.id
     ORDER BY rd.redeemed_at DESC LIMIT 8");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — LoyalBox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/LLM2/assets/css/style.css">
    <style>
        .admin-header {
            background: var(--green);
            padding: 0 2rem;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .admin-nav { display: flex; align-items: center; gap: 0.5rem; }
        .admin-nav a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            font-size: 0.85rem;
            padding: 0.4rem 0.9rem;
            border-radius: 999px;
            transition: all 0.2s;
            border: 1px solid transparent;
        }
        .admin-nav a:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .admin-nav a.active { background: rgba(255,255,255,0.15); color: #fff; border-color: rgba(255,255,255,0.2); }
        .admin-nav a.btn-logout-nav { color: #fca5a5; }
        .admin-nav a.btn-logout-nav:hover { background: rgba(239,68,68,0.2); color: #fca5a5; }

        .dash-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 1.5rem; }
        .stats-grid-4 { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card-admin {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.25rem;
            box-shadow: var(--shadow);
            display: flex; align-items: center; gap: 1rem;
        }
        .sca-icon { font-size: 1.8rem; }
        .sca-val  { font-size: 1.6rem; font-weight: 700; color: var(--green); line-height: 1; }
        .sca-lbl  { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem; }

        @media(max-width:768px) {
            .stats-grid-4 { grid-template-columns: repeat(2,1fr); }
            .dash-grid-2  { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header class="admin-header">
    <a href="/LLM2/index.php" class="logo">
        <span class="logo-icon">🎁</span>
        <span class="logo-text">LoyalBox Admin</span>
    </a>
    <nav class="admin-nav">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="generate_qr.php">Generate QR</a>
        <a href="customers.php">Customers</a>
        <a href="rewards.php">Rewards</a>
        <a href="logout.php" class="btn-logout-nav">Logout</a>
    </nav>
</header>

<div class="page-wrap">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub">Factory owner overview</p>

    <!-- Stats -->
    <div class="stats-grid-4">
        <div class="stat-card-admin">
            <div class="sca-icon">👥</div>
            <div><div class="sca-val"><?php echo $totalCustomers; ?></div><div class="sca-lbl">Customers</div></div>
        </div>
        <div class="stat-card-admin">
            <div class="sca-icon">📱</div>
            <div><div class="sca-val"><?php echo $totalQRCodes; ?></div><div class="sca-lbl">Total QR Codes</div></div>
        </div>
        <div class="stat-card-admin">
            <div class="sca-icon">✅</div>
            <div><div class="sca-val"><?php echo $usedQRCodes; ?></div><div class="sca-lbl">QR Codes Used</div></div>
        </div>
        <div class="stat-card-admin">
            <div class="sca-icon">🎁</div>
            <div><div class="sca-val"><?php echo $totalRedeemed; ?></div><div class="sca-lbl">Redemptions</div></div>
        </div>
    </div>

    <div class="dash-grid-2">

        <!-- Recent Customers -->
        <div class="card">
            <div class="card-title">👥 Recent Customers</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Points</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($customers) === 0): ?>
                            <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">No customers yet</td></tr>
                        <?php else: ?>
                            <?php while ($c = mysqli_fetch_assoc($customers)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($c['name']); ?></td>
                                <td><span class="badge badge-gold"><?php echo $c['points']; ?> pts</span></td>
                                <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="margin-top:1rem;">
                <a href="customers.php" style="color:var(--green); font-size:0.85rem; font-weight:600; text-decoration:none;">View all customers →</a>
            </div>
        </div>

        <!-- Recent Redemptions -->
        <div class="card">
            <div class="card-title">🎁 Recent Redemptions</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Reward</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($redemptions) === 0): ?>
                            <tr><td colspan="3" style="text-align:center; color:var(--text-muted);">No redemptions yet</td></tr>
                        <?php else: ?>
                            <?php while ($rd = mysqli_fetch_assoc($redemptions)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rd['name']); ?></td>
                                <td><?php echo htmlspecialchars($rd['reward']); ?></td>
                                <td><span class="badge badge-red">-<?php echo $rd['points_spent']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<footer class="site-footer"><p>© <?php echo date('Y'); ?> LoyalBox Admin</p></footer>
</body>
</html>