<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

iniciarSessao();
verificarLogin();

$pdo = conectarBanco();
$usuario_id = $_SESSION['usuario_id'];

// Criar ou Atualizar Categoria
if (isset($_POST['salvar_categoria'])) {
    $categoria_id = isset($_POST['categoria_id']) && !empty($_POST['categoria_id']) ? $_POST['categoria_id'] : null;
    $nome = limparDados($_POST['nome']);
    $tipo = limparDados($_POST['tipo']);
    $cor = limparDados($_POST['cor']);
    
    $erros = [];
    
    // Validações
    if (empty($nome)) {
        $erros[] = "O nome da categoria é obrigatório.";
    }
    
    if (!in_array($tipo, ['receita', 'despesa'])) {
        $erros[] = "Tipo inválido.";
    }
    
    if (empty($cor) || !preg_match('/^#[a-f0-9]{6}$/i', $cor)) {
        $erros[] = "Cor inválida.";
    }
    
    // Verificar se já existe categoria com o mesmo nome
    if (empty($erros)) {
        if ($categoria_id) {
            $sql = "SELECT id FROM categorias WHERE nome = :nome AND usuario_id = :usuario_id AND id != :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':nome' => $nome, ':usuario_id' => $usuario_id, ':id' => $categoria_id]);
        } else {
            $sql = "SELECT id FROM categorias WHERE nome = :nome AND usuario_id = :usuario_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':nome' => $nome, ':usuario_id' => $usuario_id]);
        }
        
        if ($stmt->fetch()) {
            $erros[] = "Já existe uma categoria com este nome.";
        }
    }
    
    if (empty($erros)) {
        try {
            if ($categoria_id) {
                // Atualizar categoria existente
                $sql = "UPDATE categorias SET nome = :nome, tipo = :tipo, cor = :cor
                        WHERE id = :id AND usuario_id = :usuario_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nome' => $nome,
                    ':tipo' => $tipo,
                    ':cor' => $cor,
                    ':id' => $categoria_id,
                    ':usuario_id' => $usuario_id
                ]);
                
                $_SESSION['mensagem'] = "Categoria atualizada com sucesso!";
            } else {
                // Criar nova categoria
                $sql = "INSERT INTO categorias (usuario_id, nome, tipo, cor) VALUES (:usuario_id, :nome, :tipo, :cor)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':usuario_id' => $usuario_id,
                    ':nome' => $nome,
                    ':tipo' => $tipo,
                    ':cor' => $cor
                ]);
                
                $_SESSION['mensagem'] = "Categoria cadastrada com sucesso!";
            }
            
            $_SESSION['tipo_mensagem'] = "success";
            
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = "Erro ao salvar categoria: " . $e->getMessage();
            $_SESSION['tipo_mensagem'] = "danger";
        }
    } else {
        $_SESSION['erros'] = $erros;
    }
    
    header('Location: ../pages/dashboard.php');
    exit;
}

// Excluir Categoria
if (isset($_GET['excluir']) && !empty($_GET['excluir'])) {
    $categoria_id = limparDados($_GET['excluir']);
    
    try {
        // Verificar se existem contas com esta categoria
        $sql = "SELECT COUNT(*) as total FROM contas WHERE categoria_id = :categoria_id AND usuario_id = :usuario_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':categoria_id' => $categoria_id, ':usuario_id' => $usuario_id]);
        $resultado = $stmt->fetch();
        
        if ($resultado['total'] > 0) {
            $_SESSION['mensagem'] = "Não é possível excluir esta categoria pois existem contas vinculadas a ela.";
            $_SESSION['tipo_mensagem'] = "warning";
        } else {
            $sql = "DELETE FROM categorias WHERE id = :id AND usuario_id = :usuario_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':id' => $categoria_id, ':usuario_id' => $usuario_id]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['mensagem'] = "Categoria excluída com sucesso!";
                $_SESSION['tipo_mensagem'] = "success";
            } else {
                $_SESSION['mensagem'] = "Categoria não encontrada.";
                $_SESSION['tipo_mensagem'] = "warning";
            }
        }
        
    } catch (PDOException $e) {
        $_SESSION['mensagem'] = "Erro ao excluir categoria: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "danger";
    }
    
    header('Location: ../pages/dashboard.php');
    exit;
}

// Redirecionar se nenhuma ação foi processada
header('Location: ../pages/dashboard.php');
exit;
?>