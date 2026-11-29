<?php
// ============================================
// Project  : Customer Loyalty Rewards System
// File     : config/auth.php
// Purpose  : Check if customer is logged in
//            Include this on all protected pages
// ============================================

session_start();

if (!isset($_SESSION['customer_id'])) {
    header('Location: /LLM2/login.php');
    exit;
}
?>