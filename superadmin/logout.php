<?php
// superadmin/logout.php - Logout do superadmin
session_start();

// Destroi a sessão
session_destroy();

// Redireciona para a página de login
header('Location: index.php');
exit();
?>

