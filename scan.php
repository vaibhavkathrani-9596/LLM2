<?php
session_start();
require_once 'config/db.php';

$code    = isset($_GET['code']) ? trim($_GET['code']) : '';
$message = '';
$type    = '';
$points  = 0;

// If not logged in, save code and redirect to login
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['pending_code'] = $code;
    header('Location: /LLM2/login.php?redirect=scan');
    exit;
}

$customer_id = $_SESSION['customer_id'];

if (empty($code)) {
    $message = 'Invalid QR code. Please scan again.';
    $type    = 'error';
} else {
    // ── Rate limit check: max 5 scans per hour ──
    $hourAgo  = date('Y-m-d H:i:s', strtotime('-1 hour'));
    $rateStmt = mysqli_prepare($conn,
        "SELECT COUNT(*) as cnt FROM scan_attempts
         WHERE customer_id = ? AND attempted_at > ?");
    mysqli_stmt_bind_param($rateStmt, 'is', $customer_id, $hourAgo);
    mysqli_stmt_execute($rateStmt);
    $rateRes = mysqli_stmt_get_result($rateStmt);
    $rateRow = mysqli_fetch_assoc($rateRes);

    if ($rateRow['cnt'] >= 5) {
        $message = 'Too many scans. Please wait before scanning again.';
        $type    = 'error';
    } else {
        // Log this scan attempt
        $logStmt = mysqli_prepare($conn,
            "INSERT INTO scan_attempts (customer_id) VALUES (?)");
        mysqli_stmt_bind_param($logStmt, 'i', $customer_id);
        mysqli_stmt_execute($logStmt);

        // Check if code exists
        $codeStmt = mysqli_prepare($conn,
            "SELECT id, points_value, is_used FROM qr_codes WHERE code = ?");
        mysqli_stmt_bind_param($codeStmt, 's', $code);
        mysqli_stmt_execute($codeStmt);
        $codeRes = mysqli_stmt_get_result($codeStmt);
        $qr      = mysqli_fetch_assoc($codeRes);

        if (!$qr) {
            $message = 'This QR code is not valid. Please try another box.';
            $type    = 'error';
        } elseif ($qr['is_used'] == 1) {
            $message = 'This QR code has already been used. Each code can only be scanned once.';
            $type    = 'error';
        } else {
            // ✅ Valid code — mark as used and add points
            $points   = $qr['points_value'];
            $now      = date('Y-m-d H:i:s');
            $qr_id    = $qr['id'];

            // Mark QR as used
            $updateStmt = mysqli_prepare($conn,
                "UPDATE qr_codes SET is_used = 1, used_by = ?, used_at = ? WHERE id = ?");
            mysqli_stmt_bind_param($updateStmt, 'isi', $customer_id, $now, $qr_id);
            mysqli_stmt_execute($updateStmt);

            // Add points to customer
            $pointsStmt = mysqli_prepare($conn,
                "UPDATE customers SET points = points + ? WHERE id = ?");
            mysqli_stmt_bind_param($pointsStmt, 'ii', $points, $customer_id);
            mysqli_stmt_execute($pointsStmt);

            $message = "🎉 You earned $points points!";
            $type    = 'success';

            // Update session name
            $nameStmt = mysqli_prepare($conn,
                "SELECT name, points FROM customers WHERE id = ?");
            mysqli_stmt_bind_param($nameStmt, 'i', $customer_id);
            mysqli_stmt_execute($nameStmt);
            $nameRes  = mysqli_stmt_get_result($nameStmt);
            $updated  = mysqli_fetch_assoc($nameRes);
            $newTotal = $updated['points'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Result — LoyalBox</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem; background: var(--bg); }
        .scan-card {
            background: var(--bg-card);
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            padding: 3rem 2.5rem;
            text-align: center;
            max-width: 420px;
            width: 100%;
            border: 1px solid var(--border);
        }
        .scan-icon { font-size: 4rem; margin-bottom: 1rem; }
        .scan-title { font-family: 'Playfair Display', serif; font-size: 1.8rem; margin-bottom: 0.5rem; }
        .scan-msg   { font-size: 1rem; color: var(--text-muted); margin-bottom: 1.5rem; }
        .points-big { font-size: 3.5rem; font-weight: 700; color: var(--green); line-height: 1; margin: 1rem 0; }
        .points-big span { font-size: 1rem; color: var(--text-muted); display: block; font-weight: 400; margin-top: 0.3rem; }
        .new-total  { background: var(--green-light); color: var(--green); padding: 0.6rem 1.25rem; border-radius: 999px; font-weight: 600; font-size: 0.9rem; display: inline-block; margin-bottom: 1.5rem; }
        .scan-actions { display: flex; flex-direction: column; gap: 0.75rem; }
        .btn-green {
            display: block;
            background: var(--green);
            color: #fff;
            padding: 0.8rem;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }
        .btn-green:hover { background: var(--green-mid); }
        .btn-outline-green {
            display: block;
            border: 1.5px solid var(--green);
            color: var(--green);
            padding: 0.8rem;
            border-radius: var(--radius-sm);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-outline-green:hover { background: var(--green); color: #fff; }
        .error-icon  { color: var(--error); }
        .success-icon{ color: var(--green); }
    </style>
</head>
<body>

<div class="scan-card">
    <a href="/LLM2/index.php" class="logo" style="justify-content:center; margin-bottom:1.5rem; display:flex;">
        <span class="logo-icon">🎁</span>
        <span class="logo-text" style="color:var(--green);">LoyalBox</span>
    </a>

    <?php if ($type === 'success'): ?>

        <div class="scan-icon">🎉</div>
        <h1 class="scan-title" style="color:var(--green);">Points Earned!</h1>
        <div class="points-big">
            +<?php echo $points; ?>
            <span>points added to your account</span>
        </div>
        <?php if (isset($newTotal)): ?>
            <div class="new-total">
                🏆 Total Balance: <?php echo number_format($newTotal); ?> points
            </div>
        <?php endif; ?>
        <div class="scan-actions">
            <a href="/LLM2/rewards.php" class="btn-green">🎁 Redeem Rewards</a>
            <a href="/LLM2/dashboard.php" class="btn-outline-green">View Dashboard</a>
        </div>

    <?php else: ?>

        <div class="scan-icon">❌</div>
        <h1 class="scan-title" style="color:var(--error);">Scan Failed</h1>
        <p class="scan-msg"><?php echo htmlspecialchars($message); ?></p>
        <div class="scan-actions">
            <a href="/LLM2/dashboard.php" class="btn-green">Go to Dashboard</a>
        </div>

    <?php endif; ?>
</div>

</body>
</html>