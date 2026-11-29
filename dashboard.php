<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: /LLM2/login.php');
    exit;
}
require_once 'config/db.php';

$customer_id = $_SESSION['customer_id'];

// Fetch customer data
$stmt = mysqli_prepare($conn, "SELECT name, email, points FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $customer_id);
mysqli_stmt_execute($stmt);
$result   = mysqli_stmt_get_result($stmt);
$customer = mysqli_fetch_assoc($result);

// Fetch recent QR scans
$scanStmt = mysqli_prepare($conn, "
    SELECT q.points_value, q.used_at
    FROM qr_codes q
    WHERE q.used_by = ?
    ORDER BY q.used_at DESC
    LIMIT 5
");
mysqli_stmt_bind_param($scanStmt, 'i', $customer_id);
mysqli_stmt_execute($scanStmt);
$scans = mysqli_stmt_get_result($scanStmt);

// Fetch recent redemptions
$redStmt = mysqli_prepare($conn, "
    SELECT r.name, rd.points_spent, rd.redeemed_at
    FROM redemptions rd
    JOIN rewards r ON rd.reward_id = r.id
    WHERE rd.customer_id = ?
    ORDER BY rd.redeemed_at DESC
    LIMIT 5
");
mysqli_stmt_bind_param($redStmt, 'i', $customer_id);
mysqli_stmt_execute($redStmt);
$redemptions = mysqli_stmt_get_result($redStmt);

// Fetch total scans count
$totalScans = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM qr_codes WHERE used_by = $customer_id"))['c'];

// Fetch total redeemed count
$totalRedeemed = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM redemptions WHERE customer_id = $customer_id"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — LoyalBox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- HEADER -->
<header class="site-header">
    <div class="header-inner">
        <a href="index.php" class="logo">
            <span class="logo-icon">🎁</span>
            <span class="logo-text">LoyalBox</span>
        </a>
        <nav class="header-nav">
            <a href="rewards.php" class="btn-nav-outline">Rewards</a>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </nav>
    </div>
</header>

<div class="page-wrap">

    <!-- Welcome Banner -->
    <div class="welcome-banner">
        <div class="welcome-left">
            <div class="welcome-avatar">
                <?php echo strtoupper(substr($customer['name'], 0, 1)); ?>
            </div>
            <div>
                <h1 class="welcome-title">Welcome back, <?php echo htmlspecialchars($customer['name']); ?>!</h1>
                <p class="welcome-sub">Keep scanning boxes to earn more rewards.</p>
            </div>
        </div>
        <div class="points-display">
            <div class="points-num"><?php echo number_format($customer['points']); ?></div>
            <div class="points-label">Available Points</div>
            <a href="rewards.php" class="btn-redeem">Redeem Now →</a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-card-icon">⭐</div>
            <div>
                <div class="stat-card-val"><?php echo number_format($customer['points']); ?></div>
                <div class="stat-card-lbl">Points Balance</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon">📦</div>
            <div>
                <div class="stat-card-val"><?php echo $totalScans; ?></div>
                <div class="stat-card-lbl">Boxes Scanned</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-card-icon">🎁</div>
            <div>
                <div class="stat-card-val"><?php echo $totalRedeemed; ?></div>
                <div class="stat-card-lbl">Rewards Claimed</div>
            </div>
        </div>
    </div>

    <div class="dash-grid">

        <!-- Recent Scans -->
        <div class="card">
            <div class="card-title">📱 Recent QR Scans</div>
            <?php if (mysqli_num_rows($scans) === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">📦</div>
                    <p>No scans yet. Buy a box and scan the QR code inside!</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Points Earned</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($scan = mysqli_fetch_assoc($scans)): ?>
                            <tr>
                                <td><span class="badge badge-green">+<?php echo $scan['points_value']; ?> pts</span></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($scan['used_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Redemptions -->
        <div class="card">
            <div class="card-title">🎁 Recent Redemptions</div>
            <?php if (mysqli_num_rows($redemptions) === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">🎀</div>
                    <p>No redemptions yet. <a href="rewards.php">Browse rewards →</a></p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Reward</th>
                                <th>Points Used</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($red = mysqli_fetch_assoc($redemptions)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($red['name']); ?></td>
                                <td><span class="badge badge-gold">-<?php echo $red['points_spent']; ?> pts</span></td>
                                <td><?php echo date('d M Y', strtotime($red['redeemed_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<!-- Dashboard extra styles -->
<style>
.welcome-banner {
    background: linear-gradient(135deg, var(--green) 0%, #166534 100%);
    border-radius: var(--radius);
    padding: 2rem;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1.5rem;
}
.welcome-left    { display: flex; align-items: center; gap: 1rem; }
.welcome-avatar  {
    width: 56px; height: 56px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.5rem; font-weight: 700; color: #fff;
    flex-shrink: 0;
}
.welcome-title   { font-family: 'Playfair Display', serif; font-size: 1.4rem; margin-bottom: 0.2rem; }
.welcome-sub     { font-size: 0.85rem; color: rgba(255,255,255,0.7); }
.points-display  { text-align: right; }
.points-num      { font-size: 2.5rem; font-weight: 700; color: var(--gold); line-height: 1; }
.points-label    { font-size: 0.8rem; color: rgba(255,255,255,0.7); margin-bottom: 0.75rem; }
.btn-redeem {
    display: inline-block;
    background: var(--gold);
    color: var(--green);
    font-weight: 700;
    font-size: 0.85rem;
    padding: 0.5rem 1.25rem;
    border-radius: 999px;
    text-decoration: none;
    transition: background 0.2s;
}
.btn-redeem:hover { background: var(--gold-dark); color: #fff; }
.dash-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-top: 1.5rem;
}
.empty-state { text-align: center; padding: 2rem; color: var(--text-muted); }
.empty-icon  { font-size: 2.5rem; margin-bottom: 0.75rem; }
.empty-state p { font-size: 0.875rem; }
.empty-state a { color: var(--green); font-weight: 600; text-decoration: none; }
@media (max-width: 768px) {
    .dash-grid { grid-template-columns: 1fr; }
    .points-display { text-align: left; }
}
</style>

<footer class="site-footer">
    <p>© <?php echo date('Y'); ?> LoyalBox</p>
</footer>

</body>
</html>