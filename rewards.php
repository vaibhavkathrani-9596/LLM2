<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: /LLM2/login.php');
    exit;
}
require_once __DIR__ . '/config/db.php';

$customer_id = $_SESSION['customer_id'];

// Fetch customer points
$stmt = mysqli_prepare($conn, "SELECT name, points FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $customer_id);
mysqli_stmt_execute($stmt);
$result   = mysqli_stmt_get_result($stmt);
$customer = mysqli_fetch_assoc($result);

// Fetch all active rewards
$rewards = mysqli_query($conn,
    "SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_required ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards — LoyalBox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .points-bar {
            background: linear-gradient(135deg, var(--green), #166534);
            color: #fff;
            border-radius: var(--radius);
            padding: 1.25rem 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .points-bar-left  { display: flex; align-items: center; gap: 0.75rem; }
        .points-bar-icon  { font-size: 2rem; }
        .points-bar-label { font-size: 0.85rem; color: rgba(255,255,255,0.7); }
        .points-bar-val   { font-size: 1.6rem; font-weight: 700; color: var(--gold); }
        .btn-dashboard {
            background: rgba(255,255,255,0.15);
            color: #fff;
            padding: 0.5rem 1.25rem;
            border-radius: 999px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid rgba(255,255,255,0.25);
            transition: background 0.2s;
        }
        .btn-dashboard:hover { background: rgba(255,255,255,0.25); }

        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        .reward-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .reward-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
        .reward-card.locked { opacity: 0.65; }
        .reward-icon  { font-size: 2.5rem; margin-bottom: 1rem; }
        .reward-name  { font-weight: 700; font-size: 1.05rem; color: var(--green); margin-bottom: 0.4rem; }
        .reward-desc  { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1.25rem; flex: 1; }
        .reward-footer{ display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; }
        .reward-pts   { display: flex; flex-direction: column; }
        .reward-pts-num { font-size: 1.3rem; font-weight: 700; color: var(--gold-dark); }
        .reward-pts-lbl { font-size: 0.72rem; color: var(--text-muted); }
        .reward-stock { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.75rem; }

        .btn-redeem-now {
            background: var(--green);
            color: #fff;
            padding: 0.55rem 1.25rem;
            border-radius: 999px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .btn-redeem-now:hover { background: var(--green-mid); }
        .btn-locked {
            background: #e2e8f0;
            color: var(--text-muted);
            padding: 0.55rem 1.25rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: not-allowed;
        }
        .need-more {
            font-size: 0.75rem;
            color: var(--error);
            margin-top: 0.4rem;
        }
        .out-of-stock {
            background: #fef2f2;
            color: var(--error);
            padding: 0.55rem 1.25rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
        }
    </style>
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
            <a href="dashboard.php" class="btn-nav-outline">Dashboard</a>
            <a href="logout.php" class="btn-nav-outline">Logout</a>
        </nav>
    </div>
</header>

<div class="page-wrap">

    <h1 class="page-title">Rewards Store</h1>
    <p class="page-sub">Redeem your points for amazing rewards</p>

    <!-- Points Bar -->
    <div class="points-bar">
        <div class="points-bar-left">
            <div class="points-bar-icon">⭐</div>
            <div>
                <div class="points-bar-label">Your Points Balance</div>
                <div class="points-bar-val"><?php echo number_format($customer['points']); ?> pts</div>
            </div>
        </div>
        <a href="dashboard.php" class="btn-dashboard">← Back to Dashboard</a>
    </div>

    <!-- Rewards Grid -->
    <?php if (mysqli_num_rows($rewards) === 0): ?>
        <div class="card" style="text-align:center; padding:3rem;">
            <div style="font-size:3rem; margin-bottom:1rem;">🎁</div>
            <h3 style="color:var(--green); margin-bottom:0.5rem;">No rewards available yet</h3>
            <p style="color:var(--text-muted);">Check back soon for exciting rewards!</p>
        </div>
    <?php else: ?>
        <div class="rewards-grid">
            <?php
            $icons = ['🎁', '🏷️', '🧺', '🚚', '🎀', '💝', '🏆', '⭐'];
            $i = 0;
            while ($reward = mysqli_fetch_assoc($rewards)):
                $canAfford  = $customer['points'] >= $reward['points_required'];
                $inStock    = $reward['stock'] > 0;
                $needMore   = $reward['points_required'] - $customer['points'];
                $icon       = $icons[$i % count($icons)];
                $i++;
            ?>
            <div class="reward-card <?php echo (!$canAfford || !$inStock) ? 'locked' : ''; ?>">
                <div class="reward-icon"><?php echo $icon; ?></div>
                <div class="reward-name"><?php echo htmlspecialchars($reward['name']); ?></div>
                <div class="reward-desc"><?php echo htmlspecialchars($reward['description']); ?></div>
                <div class="reward-footer">
                    <div class="reward-pts">
                        <div class="reward-pts-num"><?php echo number_format($reward['points_required']); ?> pts</div>
                        <div class="reward-pts-lbl">required</div>
                    </div>
                    <?php if (!$inStock): ?>
                        <div class="out-of-stock">Out of Stock</div>
                    <?php elseif ($canAfford): ?>
                        <a href="redeem.php?id=<?php echo $reward['id']; ?>" class="btn-redeem-now">Redeem →</a>
                    <?php else: ?>
                        <div>
                            <div class="btn-locked">🔒 Locked</div>
                            <div class="need-more">Need <?php echo $needMore; ?> more pts</div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="reward-stock">
                    <?php echo $reward['stock']; ?> left in stock
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

</div>

<footer class="site-footer">
    <p>© <?php echo date('Y'); ?> LoyalBox</p>
</footer>

</body>
</html>