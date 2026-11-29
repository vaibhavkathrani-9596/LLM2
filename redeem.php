<?php
session_start();
if (!isset($_SESSION['customer_id'])) {
    header('Location: /LLM2/login.php');
    exit;
}
require_once __DIR__ . '/config/db.php';

$customer_id = $_SESSION['customer_id'];
$reward_id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch customer
$stmt = mysqli_prepare($conn, "SELECT name, points FROM customers WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $customer_id);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Fetch reward
$rstmt = mysqli_prepare($conn, "SELECT * FROM rewards WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($rstmt, 'i', $reward_id);
mysqli_stmt_execute($rstmt);
$reward = mysqli_fetch_assoc(mysqli_stmt_get_result($rstmt));

$error   = '';
$success = '';

// If reward not found redirect back
if (!$reward) {
    header('Location: /LLM2/rewards.php');
    exit;
}

// Handle redeem confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_redeem'])) {

    // Re-check everything fresh from DB
    $checkStmt = mysqli_prepare($conn, "SELECT points FROM customers WHERE id = ?");
    mysqli_stmt_bind_param($checkStmt, 'i', $customer_id);
    mysqli_stmt_execute($checkStmt);
    $fresh = mysqli_fetch_assoc(mysqli_stmt_get_result($checkStmt));

    $checkReward = mysqli_prepare($conn, "SELECT stock, points_required FROM rewards WHERE id = ?");
    mysqli_stmt_bind_param($checkReward, 'i', $reward_id);
    mysqli_stmt_execute($checkReward);
    $freshReward = mysqli_fetch_assoc(mysqli_stmt_get_result($checkReward));

    if ($fresh['points'] < $freshReward['points_required']) {
        $error = 'You do not have enough points for this reward.';
    } elseif ($freshReward['stock'] <= 0) {
        $error = 'Sorry this reward is out of stock.';
    } else {
        // Deduct points from customer
        $deductStmt = mysqli_prepare($conn,
            "UPDATE customers SET points = points - ? WHERE id = ?");
        mysqli_stmt_bind_param($deductStmt, 'ii',
            $freshReward['points_required'], $customer_id);
        mysqli_stmt_execute($deductStmt);

        // Reduce reward stock
        $stockStmt = mysqli_prepare($conn,
            "UPDATE rewards SET stock = stock - 1 WHERE id = ?");
        mysqli_stmt_bind_param($stockStmt, 'i', $reward_id);
        mysqli_stmt_execute($stockStmt);

        // Record redemption
        $redStmt = mysqli_prepare($conn,
            "INSERT INTO redemptions (customer_id, reward_id, points_spent)
             VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($redStmt, 'iii',
            $customer_id, $reward_id, $freshReward['points_required']);
        mysqli_stmt_execute($redStmt);

        $success = true;

        // Refresh customer points
        $newStmt = mysqli_prepare($conn, "SELECT points FROM customers WHERE id = ?");
        mysqli_stmt_bind_param($newStmt, 'i', $customer_id);
        mysqli_stmt_execute($newStmt);
        $newData     = mysqli_fetch_assoc(mysqli_stmt_get_result($newStmt));
        $newPoints   = $newData['points'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redeem Reward — LoyalBox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .redeem-wrap {
            max-width: 520px;
            margin: 3rem auto;
            padding: 0 1.5rem;
        }
        .redeem-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2.5rem 2rem;
            box-shadow: var(--shadow-lg);
            text-align: center;
        }
        .redeem-icon  { font-size: 3.5rem; margin-bottom: 1rem; }
        .redeem-name  { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: var(--green); margin-bottom: 0.5rem; }
        .redeem-desc  { font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1.75rem; }
        .redeem-summary {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 1.25rem;
            margin-bottom: 1.75rem;
            text-align: left;
        }
        .redeem-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.4rem 0;
            font-size: 0.9rem;
        }
        .redeem-row:not(:last-child) { border-bottom: 1px solid var(--border); }
        .redeem-row span:first-child { color: var(--text-muted); }
        .redeem-row span:last-child  { font-weight: 600; color: var(--text); }
        .redeem-actions { display: flex; flex-direction: column; gap: 0.75rem; }
        .btn-confirm {
            background: var(--green);
            color: #fff;
            padding: 0.85rem;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-confirm:hover { background: var(--green-mid); }
        .btn-cancel {
            display: block;
            text-align: center;
            padding: 0.85rem;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }
        .btn-cancel:hover { border-color: var(--error); color: var(--error); }

        /* Success state */
        .success-icon  { font-size: 4rem; margin-bottom: 1rem; }
        .success-title { font-family: 'Playfair Display', serif; font-size: 1.8rem; color: var(--green); margin-bottom: 0.5rem; }
        .success-msg   { font-size: 0.95rem; color: var(--text-muted); margin-bottom: 1.5rem; }
        .new-balance   {
            background: var(--green-light);
            color: var(--green);
            padding: 0.75rem 1.5rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 1rem;
            display: inline-block;
            margin-bottom: 1.75rem;
        }
    </style>
</head>
<body>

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

<div class="redeem-wrap">

    <?php if ($success): ?>

        <!-- SUCCESS STATE -->
        <div class="redeem-card">
            <div class="success-icon">🎉</div>
            <h1 class="success-title">Reward Claimed!</h1>
            <p class="success-msg">
                You have successfully redeemed
                <strong><?php echo htmlspecialchars($reward['name']); ?></strong>.
                Our team will contact you soon!
            </p>
            <div class="new-balance">
                ⭐ New Balance: <?php echo number_format($newPoints); ?> points
            </div>
            <div class="redeem-actions">
                <a href="/LLM2/rewards.php" class="btn-confirm" style="text-decoration:none; display:block; text-align:center;">
                    Browse More Rewards
                </a>
                <a href="/LLM2/dashboard.php" class="btn-cancel">Go to Dashboard</a>
            </div>
        </div>

    <?php else: ?>

        <!-- CONFIRM STATE -->
        <div class="redeem-card">
            <div class="redeem-icon">🎁</div>
            <h1 class="redeem-name"><?php echo htmlspecialchars($reward['name']); ?></h1>
            <p class="redeem-desc"><?php echo htmlspecialchars($reward['description']); ?></p>

            <?php if ($error): ?>
                <div class="alert alert-error" style="text-align:left; margin-bottom:1.25rem;">
                    ⚠️ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="redeem-summary">
                <div class="redeem-row">
                    <span>Your Points</span>
                    <span><?php echo number_format($customer['points']); ?> pts</span>
                </div>
                <div class="redeem-row">
                    <span>Cost</span>
                    <span style="color:var(--error);">-<?php echo number_format($reward['points_required']); ?> pts</span>
                </div>
                <div class="redeem-row">
                    <span>Remaining After</span>
                    <span style="color:var(--green);">
                        <?php echo number_format($customer['points'] - $reward['points_required']); ?> pts
                    </span>
                </div>
                <div class="redeem-row">
                    <span>Stock Available</span>
                    <span><?php echo $reward['stock']; ?> left</span>
                </div>
            </div>

            <?php if ($customer['points'] >= $reward['points_required'] && $reward['stock'] > 0): ?>
                <form method="POST">
                    <div class="redeem-actions">
                        <button type="submit" name="confirm_redeem" class="btn-confirm">
                            ✅ Confirm Redemption
                        </button>
                        <a href="/LLM2/rewards.php" class="btn-cancel">Cancel</a>
                    </div>
                </form>
            <?php elseif ($reward['stock'] <= 0): ?>
                <div class="alert alert-error">This reward is out of stock.</div>
                <a href="/LLM2/rewards.php" class="btn-cancel" style="display:block; margin-top:1rem;">← Back to Rewards</a>
            <?php else: ?>
                <div class="alert alert-error">
                    You need <?php echo number_format($reward['points_required'] - $customer['points']); ?> more points for this reward.
                </div>
                <a href="/LLM2/rewards.php" class="btn-cancel" style="display:block; margin-top:1rem;">← Back to Rewards</a>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<footer class="site-footer">
    <p>© <?php echo date('Y'); ?> LoyalBox</p>
</footer>

</body>
</html>