<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: /LLM2/admin/login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';

$success = '';
$error   = '';

// Add new reward
if (isset($_POST['add_reward'])) {
    $name     = trim($_POST['name'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $pts      = (int)($_POST['points_required'] ?? 0);
    $stock    = (int)($_POST['stock'] ?? 0);

    if (empty($name) || $pts < 1 || $stock < 1) {
        $error = 'Please fill all fields correctly.';
    } else {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO rewards (name, description, points_required, stock) VALUES (?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'ssii', $name, $desc, $pts, $stock);
        mysqli_stmt_execute($stmt);
        $success = 'Reward added successfully!';
    }
}

// Toggle reward active/inactive
if (isset($_GET['toggle'])) {
    $rid = (int)$_GET['toggle'];
    mysqli_query($conn, "UPDATE rewards SET is_active = !is_active WHERE id = $rid");
    header('Location: rewards.php');
    exit;
}

// Delete reward
if (isset($_GET['delete'])) {
    $rid = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM rewards WHERE id = $rid");
    header('Location: rewards.php');
    exit;
}

$rewards = mysqli_query($conn, "SELECT * FROM rewards ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rewards — LoyalBox Admin</title>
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
        .manage-grid { display: grid; grid-template-columns: 360px 1fr; gap: 1.5rem; }
        .btn-sm {
            font-size: 0.75rem;
            padding: 0.3rem 0.75rem;
            border-radius: 999px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .btn-sm-red  { background:#fef2f2; color:var(--error); }
        .btn-sm-red:hover { background:#fee2e2; }
        .btn-sm-green { background:var(--green-light); color:var(--green); }
        .btn-sm-green:hover { background:#bbf7d0; }
        .btn-sm-gray  { background:#f1f5f9; color:var(--text-muted); }
        @media(max-width:768px) { .manage-grid { grid-template-columns: 1fr; } }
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
        <a href="customers.php">Customers</a>
        <a href="rewards.php" class="active">Rewards</a>
        <a href="logout.php" class="btn-logout-nav">Logout</a>
    </nav>
</header>

<div class="page-wrap">
    <h1 class="page-title">Manage Rewards</h1>
    <p class="page-sub">Add, edit and manage available rewards</p>

    <div class="manage-grid">

        <!-- Add Reward Form -->
        <div class="card" style="align-self:start;">
            <div class="card-title">➕ Add New Reward</div>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Reward Name</label>
                    <div class="input-wrap">
                        <span class="input-icon">🎁</span>
                        <input type="text" name="name" placeholder="e.g. Free Product Box" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <div class="input-wrap">
                        <span class="input-icon">📝</span>
                        <input type="text" name="description" placeholder="Short description">
                    </div>
                </div>
                <div class="form-group">
                    <label>Points Required</label>
                    <div class="input-wrap">
                        <span class="input-icon">⭐</span>
                        <input type="number" name="points_required" min="1" placeholder="e.g. 100" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <div class="input-wrap">
                        <span class="input-icon">📦</span>
                        <input type="number" name="stock" min="1" placeholder="e.g. 50" required>
                    </div>
                </div>
                <button type="submit" name="add_reward" class="btn-submit">Add Reward →</button>
            </form>
        </div>

        <!-- Rewards Table -->
        <div class="card">
            <div class="card-title">📋 All Rewards</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Points</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($rewards) === 0): ?>
                            <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">No rewards yet</td></tr>
                        <?php else: ?>
                            <?php while ($r = mysqli_fetch_assoc($rewards)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($r['name']); ?></strong></td>
                                <td><span class="badge badge-gold"><?php echo $r['points_required']; ?> pts</span></td>
                                <td><?php echo $r['stock']; ?></td>
                                <td>
                                    <?php if ($r['is_active']): ?>
                                        <span class="badge badge-green">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-gray">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                    <a href="?toggle=<?php echo $r['id']; ?>"
                                       class="btn-sm <?php echo $r['is_active'] ? 'btn-sm-gray' : 'btn-sm-green'; ?>">
                                        <?php echo $r['is_active'] ? 'Hide' : 'Show'; ?>
                                    </a>
                                    <a href="?delete=<?php echo $r['id']; ?>"
                                       class="btn-sm btn-sm-red"
                                       onclick="return confirm('Delete this reward?')">
                                        Delete
                                    </a>
                                </td>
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