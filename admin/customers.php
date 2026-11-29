<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: /LLM2/admin/login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';

$customers = mysqli_query($conn,
    "SELECT c.id, c.name, c.email, c.points, c.created_at,
     COUNT(DISTINCT q.id) as total_scans,
     COUNT(DISTINCT rd.id) as total_redemptions
     FROM customers c
     LEFT JOIN qr_codes q  ON q.used_by = c.id
     LEFT JOIN redemptions rd ON rd.customer_id = c.id
     GROUP BY c.id
     ORDER BY c.points DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers — LoyalBox Admin</title>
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
        .admin-nav a:hover  { background: rgba(255,255,255,0.1); color: #fff; }
        .admin-nav a.active { background: rgba(255,255,255,0.15); color: #fff; border-color: rgba(255,255,255,0.2); }
        .admin-nav a.btn-logout-nav { color: #fca5a5; }
    </style>
</head>
<body>

<header class="admin-header">
    <a href="/LLM2/index.php" class="logo">
        <span class="logo-icon">🎁</span>
        <span class="logo-text">LoyalBox Admin</span>
    </a>
    <nav class="admin-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="generate_qr.php">Generate QR</a>
        <a href="customers.php" class="active">Customers</a>
        <a href="rewards.php">Rewards</a>
        <a href="logout.php" class="btn-logout-nav">Logout</a>
    </nav>
</header>

<div class="page-wrap">
    <h1 class="page-title">All Customers</h1>
    <p class="page-sub">View all registered customers and their points</p>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Points</th>
                        <th>Scans</th>
                        <th>Redemptions</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($customers) === 0): ?>
                        <tr><td colspan="7" style="text-align:center; color:var(--text-muted);">No customers yet</td></tr>
                    <?php else: ?>
                        <?php $n = 1; while ($c = mysqli_fetch_assoc($customers)): ?>
                        <tr>
                            <td style="color:var(--text-muted);"><?php echo $n++; ?></td>
                            <td><strong><?php echo htmlspecialchars($c['name']); ?></strong></td>
                            <td style="color:var(--text-muted);"><?php echo htmlspecialchars($c['email']); ?></td>
                            <td><span class="badge badge-gold"><?php echo number_format($c['points']); ?> pts</span></td>
                            <td><?php echo $c['total_scans']; ?></td>
                            <td><?php echo $c['total_redemptions']; ?></td>
                            <td><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<footer class="site-footer"><p>© <?php echo date('Y'); ?> LoyalBox Admin</p></footer>
</body>
</html>