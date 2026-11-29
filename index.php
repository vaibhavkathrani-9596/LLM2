<?php
session_start();
$isLoggedIn = isset($_SESSION['customer_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LoyalBox — Customer Rewards</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- HEADER -->
    <header class="site-header">
        <div class="header-inner">
            <div class="logo">
                <span class="logo-icon">🎁</span>
                <span class="logo-text">LoyalBox</span>
            </div>
            <nav class="header-nav">
                <?php if ($isLoggedIn): ?>
                    <a href="dashboard.php" class="btn-nav">My Dashboard</a>
                    <a href="logout.php" class="btn-nav-outline">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn-nav-outline">Login</a>
                    <a href="register.php" class="btn-nav">Get Started</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-inner">
            <div class="hero-content">
                <div class="hero-badge">🏆 Rewards Program</div>
                <h1 class="hero-title">Every box you buy<br>earns you rewards</h1>
                <p class="hero-subtitle">Scan the QR code inside your product box, collect points, and redeem amazing rewards.</p>
                <div class="hero-actions">
                    <a href="register.php" class="btn-primary">Start Earning Free →</a>
                    <a href="rewards.php" class="btn-ghost">View Rewards</a>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-num">1 Scan</span>
                        <span class="stat-label">= 10 Points</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-num">30 Points</span>
                        <span class="stat-label">= Free Delivery</span>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat">
                        <span class="stat-num">100 Points</span>
                        <span class="stat-label">= Free Box</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="box-card">
                    <div class="box-icon">📦</div>
                    <div class="box-label">Scan QR inside box</div>
                    <div class="box-arrow">↓</div>
                    <div class="points-badge">+10 Points!</div>
                </div>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="how-section">
        <div class="container">
            <h2 class="section-title">How it works</h2>
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">01</div>
                    <div class="step-icon">📦</div>
                    <h3>Buy a Box</h3>
                    <p>Purchase any product box from our factory store or authorized dealers.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">02</div>
                    <div class="step-icon">📱</div>
                    <h3>Scan QR Code</h3>
                    <p>Open the box and scan the unique QR code inside with your phone camera.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">03</div>
                    <div class="step-icon">⭐</div>
                    <h3>Earn Points</h3>
                    <p>Points are instantly added to your account. Each box gives you 10 points.</p>
                </div>
                <div class="step-card">
                    <div class="step-num">04</div>
                    <div class="step-icon">🎁</div>
                    <h3>Redeem Rewards</h3>
                    <p>Use your points to claim free products, discounts, and exclusive gifts.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <p>© <?php echo date('Y'); ?> LoyalBox &nbsp;|&nbsp; <a href="admin/login.php">Admin</a></p>
    </footer>

</body>
</html>