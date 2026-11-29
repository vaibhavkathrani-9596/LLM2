<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: /LLM2/admin/login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';

// Download phpqrcode if not present
$qrLibPath = __DIR__ . '/../libs/phpqrcode/qrlib.php';

$success = '';
$error   = '';
$generatedCodes = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity    = (int)($_POST['quantity'] ?? 1);
    $pointsValue = (int)($_POST['points_value'] ?? 10);

    if ($quantity < 1 || $quantity > 100) {
        $error = 'Please enter a quantity between 1 and 100.';
    } elseif ($pointsValue < 1) {
        $error = 'Points value must be at least 1.';
    } else {
        for ($i = 0; $i < $quantity; $i++) {
            // Generate unique random code
            $code = strtoupper(bin2hex(random_bytes(8)));

            // Insert into DB
            $stmt = mysqli_prepare($conn,
                "INSERT INTO qr_codes (code, points_value) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'si', $code, $pointsValue);
            mysqli_stmt_execute($stmt);

            $generatedCodes[] = $code;
        }
        $success = count($generatedCodes) . ' QR codes generated successfully!';
    }
}

// Fetch recent QR codes
$recentQR = mysqli_query($conn,
    "SELECT q.code, q.points_value, q.is_used, q.used_at, c.name as used_by_name
     FROM qr_codes q
     LEFT JOIN customers c ON q.used_by = c.id
     ORDER BY q.created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate QR Codes — LoyalBox Admin</title>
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

        .gen-grid { display: grid; grid-template-columns: 360px 1fr; gap: 1.5rem; }

        .qr-preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .qr-item {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 0.75rem;
            text-align: center;
        }
        .qr-item img { width: 100%; max-width: 120px; height: auto; }
        .qr-code-text {
            font-size: 0.65rem;
            color: var(--text-muted);
            margin-top: 0.4rem;
            word-break: break-all;
            font-family: monospace;
        }
        .qr-url {
            font-size: 0.6rem;
            color: var(--green);
            word-break: break-all;
            margin-top: 0.2rem;
        }
        .btn-print {
            background: var(--gold);
            color: var(--green);
            padding: 0.6rem 1.5rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.875rem;
            border: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            transition: background 0.2s;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
        }
        .btn-print:hover { background: var(--gold-dark); color: #fff; }

        @media print {
            header, .gen-form-col, .page-title, .page-sub, .btn-print, footer { display: none !important; }
            .qr-preview-grid { grid-template-columns: repeat(4,1fr); }
        }
        @media(max-width:768px) { .gen-grid { grid-template-columns: 1fr; } }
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
        <a href="generate_qr.php" class="active">Generate QR</a>
        <a href="customers.php">Customers</a>
        <a href="rewards.php">Rewards</a>
        <a href="logout.php" class="btn-logout-nav">Logout</a>
    </nav>
</header>

<div class="page-wrap">
    <h1 class="page-title">Generate QR Codes</h1>
    <p class="page-sub">Create unique QR codes to place inside product boxes</p>

    <div class="gen-grid">

        <!-- Form -->
        <div class="gen-form-col">
            <div class="card">
                <div class="card-title">⚙️ QR Code Settings</div>

                <?php if ($error): ?>
                    <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Number of QR Codes</label>
                        <div class="input-wrap">
                            <span class="input-icon">🔢</span>
                            <input type="number" name="quantity" min="1" max="100"
                                   value="<?php echo htmlspecialchars($_POST['quantity'] ?? '10'); ?>"
                                   placeholder="e.g. 10" required>
                        </div>
                        <small style="color:var(--text-muted); font-size:0.78rem;">Max 100 at once</small>
                    </div>
                    <div class="form-group">
                        <label>Points Per Scan</label>
                        <div class="input-wrap">
                            <span class="input-icon">⭐</span>
                            <input type="number" name="points_value" min="1"
                                   value="<?php echo htmlspecialchars($_POST['points_value'] ?? '10'); ?>"
                                   placeholder="e.g. 10" required>
                        </div>
                        <small style="color:var(--text-muted); font-size:0.78rem;">Points customer earns per scan</small>
                    </div>
                    <button type="submit" class="btn-submit">Generate QR Codes →</button>
                </form>
            </div>

            <!-- Stats card -->
            <div class="card" style="margin-top:1rem;">
                <div class="card-title">📊 QR Code Stats</div>
                <?php
                $total  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM qr_codes"))['c'];
                $used   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM qr_codes WHERE is_used=1"))['c'];
                $unused = $total - $used;
                ?>
                <div style="display:flex; flex-direction:column; gap:0.75rem;">
                    <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                        <span style="color:var(--text-muted);">Total Generated</span>
                        <strong><?php echo $total; ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                        <span style="color:var(--text-muted);">Used</span>
                        <span class="badge badge-green"><?php echo $used; ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-size:0.9rem;">
                        <span style="color:var(--text-muted);">Unused</span>
                        <span class="badge badge-gold"><?php echo $unused; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR Preview -->
        <div>
            <?php if (!empty($generatedCodes)): ?>
                <div class="card">
                    <div class="card-title">🖨️ Generated QR Codes — Ready to Print</div>
                    <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:1rem;">
                        Print these and place inside product boxes. Each code can only be scanned once.
                    </p>
                    <div class="qr-preview-grid" id="qrGrid">
                        <?php foreach ($generatedCodes as $code): ?>
                            <?php
                            $scanUrl = 'http://localhost/LLM2/scan.php?code=' . $code;
                            $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($scanUrl);
                            ?>
                            <div class="qr-item">
                                <img src="<?php echo $qrApiUrl; ?>" alt="QR Code">
                                <div class="qr-code-text"><?php echo $code; ?></div>
                                <div class="qr-url">Scan to earn points!</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn-print" onclick="window.print()">🖨️ Print QR Codes</button>
                </div>
            <?php endif; ?>

            <!-- Recent QR Codes Table -->
            <div class="card" style="margin-top:1rem;">
                <div class="card-title">📋 Recent QR Codes</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Points</th>
                                <th>Status</th>
                                <th>Used By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($recentQR) === 0): ?>
                                <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No QR codes yet</td></tr>
                            <?php else: ?>
                                <?php while ($qr = mysqli_fetch_assoc($recentQR)): ?>
                                <tr>
                                    <td><code style="font-size:0.75rem; color:var(--green);"><?php echo htmlspecialchars($qr['code']); ?></code></td>
                                    <td><span class="badge badge-gold"><?php echo $qr['points_value']; ?> pts</span></td>
                                    <td>
                                        <?php if ($qr['is_used']): ?>
                                            <span class="badge badge-green">Used</span>
                                        <?php else: ?>
                                            <span class="badge badge-gray">Unused</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $qr['used_by_name'] ? htmlspecialchars($qr['used_by_name']) : '—'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<footer class="site-footer"><p>© <?php echo date('Y'); ?> LoyalBox Admin</p></footer>
</body>
</html>