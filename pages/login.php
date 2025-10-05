<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

redirecionarSeLogado();

$titulo_pagina = "Login - Finanças Pessoais";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-sm-11 col-md-8 col-lg-6 col-xl-5">
                    <div class="card auth-card">
                        <div class="card-header text-center">
                            <h3 class="mb-0"><i class="bi bi-cash-coin"></i> Finanças Pessoais</h3>
                            <p class="mb-0 mt-2">Controle suas finanças de forma simples</p>
                        </div>
                        <div class="card-body">
                            <?php
                            // Exibir mensagens de sucesso
                            if (isset($_SESSION['mensagem'])) {
                                echo mensagemAlerta($_SESSION['tipo_mensagem'], $_SESSION['mensagem']);
                                unset($_SESSION['mensagem']);
                                unset($_SESSION['tipo_mensagem']);
                            }
                            
                            // Exibir erros
                            if (isset($_SESSION['erros'])) {
                                foreach ($_SESSION['erros'] as $erro) {
                                    echo mensagemAlerta('danger', $erro);
                                }
                                unset($_SESSION['erros']);
                            }
                            ?>
                            
                            <form action="../actions/auth.php" method="POST">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="seu@email.com" required 
                                               value="<?php echo isset($_SESSION['dados_form']['email']) ? $_SESSION['dados_form']['email'] : ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="senha" class="form-label">Senha</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" class="form-control" id="senha" name="senha" 
                                               placeholder="Sua senha" required>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" name="login" class="btn btn-primary btn-lg">
                                        <i class="bi bi-box-arrow-in-right"></i> Entrar
                                    </button>
                                </div>
                                
                                <div class="text-center">
                                    <p class="mb-0">Não tem uma conta? 
                                        <a href="cadastro.php" class="text-decoration-none">Cadastre-se</a>
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Limpar dados do formulário
if (isset($_SESSION['dados_form'])) {
    unset($_SESSION['dados_form']);
}
?>