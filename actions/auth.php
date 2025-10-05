<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

iniciarSessao();
$pdo = conectarBanco();

// Processar Cadastro
if (isset($_POST['cadastrar'])) {
    $nome = limparDados($_POST['nome']);
    $email = limparDados($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    $erros = [];
    
    // Validações
    if (empty($nome)) {
        $erros[] = "O nome é obrigatório.";
    }
    
    if (empty($email) || !validarEmail($email)) {
        $erros[] = "Email inválido.";
    }
    
    if (strlen($senha) < 6) {
        $erros[] = "A senha deve ter no mínimo 6 caracteres.";
    }
    
    if ($senha !== $confirmar_senha) {
        $erros[] = "As senhas não coincidem.";
    }
    
    // Verificar se o email já existe
    if (empty($erros)) {
        $sql = "SELECT id FROM usuarios WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        
        if ($stmt->fetch()) {
            $erros[] = "Este email já está cadastrado.";
        }
    }
    
    // Se não houver erros, cadastrar
    if (empty($erros)) {
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        
        try {
            $pdo->beginTransaction();
            
            $sql = "INSERT INTO usuarios (nome, email, senha) VALUES (:nome, :email, :senha)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':senha' => $senha_hash
            ]);
            
            $usuario_id = $pdo->lastInsertId();
            
            // Criar categorias padrão
            criarCategoriasePadrao($pdo, $usuario_id);
            
            $pdo->commit();
            
            $_SESSION['mensagem'] = "Cadastro realizado com sucesso! Faça login para continuar.";
            $_SESSION['tipo_mensagem'] = "success";
            header('Location: ../pages/login.php');
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $erros[] = "Erro ao cadastrar usuário: " . $e->getMessage();
        }
    }
    
    // Se houver erros, armazenar na sessão
    if (!empty($erros)) {
        $_SESSION['erros'] = $erros;
        $_SESSION['dados_form'] = $_POST;
        header('Location: ../pages/cadastro.php');
        exit;
    }
}

// Processar Login
if (isset($_POST['login'])) {
    $email = limparDados($_POST['email']);
    $senha = $_POST['senha'];
    
    $erros = [];
    
    // Validações básicas
    if (empty($email) || !validarEmail($email)) {
        $erros[] = "Email inválido.";
    }
    
    if (empty($senha)) {
        $erros[] = "A senha é obrigatória.";
    }
    
    // Se não houver erros de validação, verificar credenciais
    if (empty($erros)) {
        $sql = "SELECT id, nome, email, senha FROM usuarios WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        
        $usuario = $stmt->fetch();
        
        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Login bem-sucedido
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            
            header('Location: ../pages/dashboard.php');
            exit;
        } else {
            $erros[] = "Email ou senha incorretos.";
        }
    }
    
    // Se houver erros, armazenar na sessão
    if (!empty($erros)) {
        $_SESSION['erros'] = $erros;
        $_SESSION['dados_form'] = $_POST;
        header('Location: ../pages/login.php');
        exit;
    }
}

// Se nenhuma ação foi processada, redirecionar
header('Location: ../pages/login.php');
exit;
?>