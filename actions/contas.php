<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

iniciarSessao();
verificarLogin();

$pdo = conectarBanco();
$usuario_id = $_SESSION['usuario_id'];

// Criar ou Atualizar Conta
if (isset($_POST['salvar_conta'])) {
    $conta_id = isset($_POST['conta_id']) && !empty($_POST['conta_id']) ? $_POST['conta_id'] : null;
    $categoria_id = limparDados($_POST['categoria_id']);
    $descricao = limparDados($_POST['descricao']);
    $valor = str_replace(',', '.', limparDados($_POST['valor']));
    $tipo = limparDados($_POST['tipo']);
    $data_conta = limparDados($_POST['data_conta']);
    $observacao = limparDados($_POST['observacao']);
    
    $erros = [];
    
    // Validações
    if (empty($categoria_id)) {
        $erros[] = "Selecione uma categoria.";
    }
    
    if (empty($descricao)) {
        $erros[] = "A descrição é obrigatória.";
    }
    
    if (empty($valor) || $valor <= 0) {
        $erros[] = "O valor deve ser maior que zero.";
    }
    
    if (empty($data_conta)) {
        $erros[] = "A data é obrigatória.";
    }
    
    if (!in_array($tipo, ['receita', 'despesa'])) {
        $erros[] = "Tipo inválido.";
    }
    
    // Verificar se a categoria pertence ao usuário
    if (empty($erros)) {
        $sql = "SELECT id FROM categorias WHERE id = :categoria_id AND usuario_id = :usuario_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':categoria_id' => $categoria_id, ':usuario_id' => $usuario_id]);
        
        if (!$stmt->fetch()) {
            $erros[] = "Categoria inválida.";
        }
    }
    
    if (empty($erros)) {
        try {
            if ($conta_id) {
                // Atualizar conta existente
                $sql = "UPDATE contas SET categoria_id = :categoria_id, descricao = :descricao, 
                        valor = :valor, tipo = :tipo, data_conta = :data_conta, observacao = :observacao
                        WHERE id = :id AND usuario_id = :usuario_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':categoria_id' => $categoria_id,
                    ':descricao' => $descricao,
                    ':valor' => $valor,
                    ':tipo' => $tipo,
                    ':data_conta' => $data_conta,
                    ':observacao' => $observacao,
                    ':id' => $conta_id,
                    ':usuario_id' => $usuario_id
                ]);
                
                $_SESSION['mensagem'] = "Conta atualizada com sucesso!";
            } else {
                // Criar nova conta
                $sql = "INSERT INTO contas (usuario_id, categoria_id, descricao, valor, tipo, data_conta, observacao)
                        VALUES (:usuario_id, :categoria_id, :descricao, :valor, :tipo, :data_conta, :observacao)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':usuario_id' => $usuario_id,
                    ':categoria_id' => $categoria_id,
                    ':descricao' => $descricao,
                    ':valor' => $valor,
                    ':tipo' => $tipo,
                    ':data_conta' => $data_conta,
                    ':observacao' => $observacao
                ]);
                
                $_SESSION['mensagem'] = "Conta cadastrada com sucesso!";
            }
            
            $_SESSION['tipo_mensagem'] = "success";
            
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = "Erro ao salvar conta: " . $e->getMessage();
            $_SESSION['tipo_mensagem'] = "danger";
        }
    } else {
        $_SESSION['erros'] = $erros;
    }
    
    header('Location: ../pages/dashboard.php');
    exit;
}

// Excluir Conta
if (isset($_GET['excluir']) && !empty($_GET['excluir'])) {
    $conta_id = limparDados($_GET['excluir']);
    
    try {
        $sql = "DELETE FROM contas WHERE id = :id AND usuario_id = :usuario_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $conta_id, ':usuario_id' => $usuario_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['mensagem'] = "Conta excluída com sucesso!";
            $_SESSION['tipo_mensagem'] = "success";
        } else {
            $_SESSION['mensagem'] = "Conta não encontrada.";
            $_SESSION['tipo_mensagem'] = "warning";
        }
        
    } catch (PDOException $e) {
        $_SESSION['mensagem'] = "Erro ao excluir conta: " . $e->getMessage();
        $_SESSION['tipo_mensagem'] = "danger";
    }
    
    header('Location: ../pages/dashboard.php');
    exit;
}

// Redirecionar se nenhuma ação foi processada
header('Location: ../pages/dashboard.php');
exit;
?>