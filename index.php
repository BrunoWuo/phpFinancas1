<?php
require_once 'includes/functions.php';

iniciarSessao();

// Se o usuário estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

// Se não estiver logado, redireciona para o login
header('Location: pages/login.php');
exit;
?>