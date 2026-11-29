<?php
session_start();
session_destroy();
header('Location: /LLM2/admin/login.php');
exit;
?>