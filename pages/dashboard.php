<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

verificarLogin();

$pdo = conectarBanco();
$usuario_id = $_SESSION['usuario_id'];
$titulo_pagina = "Dashboard - Finanças Pessoais";

// Definir mês para exibição (atual ou selecionado)
$mes_atual = isset($_GET['mes']) ? $_GET['mes'] : date('Y-m');

// Validar formato do mês
if (!preg_match('/^\d{4}-\d{2}$/', $mes_atual)) {
    $mes_atual = date('Y-m');
}
$sql = "SELECT 
            SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as total_receitas,
            SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as total_despesas
        FROM contas 
        WHERE usuario_id = :usuario_id 
        AND DATE_FORMAT(data_conta, '%Y-%m') = :mes_atual";
$stmt = $pdo->prepare($sql);
$stmt->execute([':usuario_id' => $usuario_id, ':mes_atual' => $mes_atual]);
$estatisticas = $stmt->fetch();

$total_receitas = $estatisticas['total_receitas'] ?? 0;
$total_despesas = $estatisticas['total_despesas'] ?? 0;
$saldo = $total_receitas - $total_despesas;

// Buscar contas recentes
$sql = "SELECT c.*, cat.nome as categoria_nome, cat.cor as categoria_cor
        FROM contas c
        INNER JOIN categorias cat ON c.categoria_id = cat.id
        WHERE c.usuario_id = :usuario_id
        ORDER BY c.data_conta DESC, c.id DESC
        LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute([':usuario_id' => $usuario_id]);
$contas = $stmt->fetchAll();

// Buscar categorias do usuário
$sql = "SELECT * FROM categorias WHERE usuario_id = :usuario_id ORDER BY tipo, nome";
$stmt = $pdo->prepare($sql);
$stmt->execute([':usuario_id' => $usuario_id]);
$categorias = $stmt->fetchAll();

// Verificar se há pedido de edição via GET (PHP controlando o processo de editar)
$showModalConta = false;
$showModalCategoria = false;
$editConta = null;
$editCategoria = null;

if (isset($_GET['editar_conta'])) {
    $editar_id = (int) $_GET['editar_conta'];
    $sql = "SELECT * FROM contas WHERE id = :id AND usuario_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $editar_id, ':usuario_id' => $usuario_id]);
    $editConta = $stmt->fetch();
    if ($editConta) {
        $showModalConta = true;
    }
}

if (isset($_GET['editar_categoria'])) {
    $editar_cat_id = (int) $_GET['editar_categoria'];
    $sql = "SELECT * FROM categorias WHERE id = :id AND usuario_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $editar_cat_id, ':usuario_id' => $usuario_id]);
    $editCategoria = $stmt->fetch();
    if ($editCategoria) {
        $showModalCategoria = true;
    }
}

include '../includes/header.php';
?>

<div class="container mt-4 mb-5">
    <?php
    // Exibir mensagens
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
    
    <!-- Título do Mês Atual -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h4 class="mb-0">
            <i class="bi bi-calendar3"></i>
            <?php echo formatarMesAno($mes_atual); ?>
        </h4>
        <div class="btn-group btn-group-sm">
            <?php 
            $mes_anterior = date('Y-m', strtotime($mes_atual . ' -1 month'));
            $proximo_mes = date('Y-m', strtotime($mes_atual . ' +1 month'));
            ?>
            <a href="?mes=<?php echo $mes_anterior; ?>" class="btn btn-outline-primary">
                <i class="bi bi-chevron-left"></i> Mês Anterior
            </a>
            <a href="?mes=<?php echo $proximo_mes; ?>" class="btn btn-outline-primary">
                Próximo Mês <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>

    <!-- Cards de Estatísticas -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card stat-card receita h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Receitas do Mês</h6>
                            <h3 class="text-success mb-0"><?php echo formatarReal($total_receitas); ?></h3>
                        </div>
                        <div class="stat-icon text-success">
                            <i class="bi bi-arrow-up-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card stat-card despesa h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Despesas do Mês</h6>
                            <h3 class="text-danger mb-0"><?php echo formatarReal($total_despesas); ?></h3>
                        </div>
                        <div class="stat-icon text-danger">
                            <i class="bi bi-arrow-down-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card stat-card saldo h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Saldo do Mês</h6>
                            <h3 class="<?php echo $saldo >= 0 ? 'text-primary' : 'text-danger'; ?> mb-0">
                                <?php echo formatarReal($saldo); ?>
                            </h3>
                        </div>
                        <div class="stat-icon <?php echo $saldo >= 0 ? 'text-primary' : 'text-danger'; ?>">
                            <i class="bi bi-wallet2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Botões de Ação -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalConta">
                    <i class="bi bi-plus-circle"></i> Nova Conta
                </button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                    <i class="bi bi-tag"></i> Gerenciar Categorias
                </button>
            </div>
        </div>
    </div>
    
    <!-- Tabela de Contas -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-ul"></i> Últimas Movimentações</h5>
        </div>
        <div class="card-body">
            <?php if (count($contas) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Tipo</th>
                            <th class="text-end">Valor</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contas as $conta): ?>
                        <tr>
                            <td><?php echo formatarDataBR($conta['data_conta']); ?></td>
                            <td>
                                <strong><?php echo $conta['descricao']; ?></strong>
                                <?php if (!empty($conta['observacao'])): ?>
                                    <br><small class="text-muted"><?php echo $conta['observacao']; ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-categoria" style="background-color: <?php echo $conta['categoria_cor']; ?>">
                                    <?php echo $conta['categoria_nome']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($conta['tipo'] == 'receita'): ?>
                                    <span class="badge bg-success"><i class="bi bi-arrow-up"></i> Receita</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-arrow-down"></i> Despesa</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <strong class="<?php echo $conta['tipo'] == 'receita' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo formatarReal($conta['valor']); ?>
                                </strong>
                            </td>
                            <td class="text-center">
                                <a href="dashboard.php?editar_conta=<?php echo $conta['id']; ?>" class="btn btn-sm btn-outline-primary btn-action">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="../actions/contas.php?excluir=<?php echo $conta['id']; ?>" 
                                   class="btn btn-sm btn-outline-danger btn-action" 
                                   onclick="return confirmarExclusao('Tem certeza que deseja excluir esta conta?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                <h5 class="text-muted mt-3">Nenhuma movimentação cadastrada</h5>
                <p class="text-muted">Clique em "Nova Conta" para adicionar sua primeira movimentação.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal para Adicionar/Editar Conta -->
<div class="modal fade" id="modalConta" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="tituloModalConta"><?php echo $editConta ? 'Editar Conta' : 'Nova Conta'; ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <form action="../actions/contas.php" method="POST" id="formConta">
            <input type="hidden" name="conta_id" id="conta_id" value="<?php echo $editConta ? $editConta['id'] : ''; ?>">
            
            <div class="mb-3">
                <label for="categoria_id" class="form-label">Categoria *</label>
                <select class="form-select" id="categoria_id" name="categoria_id" required>
                    <option value="">Selecione...</option>
                    <?php 
                    $categorias_receita = array_filter($categorias, function($c) { return $c['tipo'] == 'receita'; });
                    $categorias_despesa = array_filter($categorias, function($c) { return $c['tipo'] == 'despesa'; });
                    ?>
                    <?php if (count($categorias_receita) > 0): ?>
                    <optgroup label="Receitas">
                        <?php foreach ($categorias_receita as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" data-tipo="receita" <?php echo ($editConta && $editConta['categoria_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo $cat['nome']; ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                    <?php if (count($categorias_despesa) > 0): ?>
                    <optgroup label="Despesas">
                        <?php foreach ($categorias_despesa as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" data-tipo="despesa" <?php echo ($editConta && $editConta['categoria_id'] == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo $cat['nome']; ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="descricao" class="form-label">Descrição *</label>
                <input type="text" class="form-control" id="descricao" name="descricao" 
                       placeholder="Ex: Salário, Supermercado..." required value="<?php echo $editConta ? htmlspecialchars($editConta['descricao'], ENT_QUOTES) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="valor" class="form-label">Valor *</label>
                <input type="text" class="form-control moeda" id="valor" name="valor" 
                       placeholder="R$ 0,00" required value="<?php echo $editConta ? 'R$ ' . number_format($editConta['valor'], 2, ',', '.') : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="tipo" class="form-label">Tipo *</label>
                <select class="form-select" id="tipo" name="tipo" required>
                    <option value="receita" <?php echo ($editConta && $editConta['tipo'] == 'receita') ? 'selected' : ''; ?>>Receita</option>
                    <option value="despesa" <?php echo ($editConta && $editConta['tipo'] == 'despesa') ? 'selected' : ''; ?>>Despesa</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="data_conta" class="form-label">Data *</label>
                <input type="date" class="form-control" id="data_conta" name="data_conta" 
                       value="<?php echo $editConta ? $editConta['data_conta'] : date('Y-m-d'); ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="observacao" class="form-label">Observação</label>
                <textarea class="form-control" id="observacao" name="observacao" rows="3" 
                          placeholder="Observações adicionais (opcional)"><?php echo $editConta ? htmlspecialchars($editConta['observacao'], ENT_QUOTES) : ''; ?></textarea>
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" name="salvar_conta" class="btn btn-primary" id="btnSubmit">
                    <i class="bi bi-save"></i> <?php echo $editConta ? 'Atualizar' : 'Salvar'; ?>
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                    Cancelar
                </button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Modal para Gerenciar Categorias -->
<div class="modal fade" id="modalCategoria" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title" id="tituloModalCategoria">Gerenciar Categorias</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <!-- Formulário de Nova/Editar Categoria -->
        <form action="../actions/categorias.php" method="POST" id="formCategoria" class="mb-4">
            <input type="hidden" name="categoria_id" id="categoria_id_edit" value="<?php echo $editCategoria ? $editCategoria['id'] : ''; ?>">
            
            <div class="mb-3">
                <label for="nome_categoria" class="form-label">Nome *</label>
                <input type="text" class="form-control" id="nome_categoria" name="nome" 
                       placeholder="Ex: Alimentação" required value="<?php echo $editCategoria ? htmlspecialchars($editCategoria['nome'], ENT_QUOTES) : ''; ?>">
            </div>
            
            <div class="mb-3">
                <label for="tipo_categoria" class="form-label">Tipo *</label>
                <select class="form-select" id="tipo_categoria" name="tipo" required>
                    <option value="receita" <?php echo ($editCategoria && $editCategoria['tipo'] == 'receita') ? 'selected' : ''; ?>>Receita</option>
                    <option value="despesa" <?php echo ($editCategoria && $editCategoria['tipo'] == 'despesa') ? 'selected' : ''; ?>>Despesa</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="cor_categoria" class="form-label">Cor</label>
                <input type="color" class="form-control form-control-color" id="cor_categoria" 
                       name="cor" value="<?php echo $editCategoria ? $editCategoria['cor'] : '#0d6efd'; ?>">
            </div>
            
            <div class="d-grid gap-2">
                <button type="submit" name="salvar_categoria" class="btn btn-success" id="btnSubmitCategoria">
                    <i class="bi bi-save"></i> <?php echo $editCategoria ? 'Atualizar' : 'Salvar Categoria'; ?>
                </button>
            </div>
        </form>
        
        <hr>
        
        <!-- Lista de Categorias -->
        <h6 class="mb-3">Minhas Categorias</h6>
        <div class="list-group">
            <?php if (count($categorias) > 0): ?>
                <?php foreach ($categorias as $cat): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="color-preview me-2" style="background-color: <?php echo $cat['cor']; ?>"></span>
                        <div>
                            <strong><?php echo $cat['nome']; ?></strong>
                            <br>
                            <small class="text-muted">
                                <?php echo ucfirst($cat['tipo']); ?>
                            </small>
                        </div>
                    </div>
                    <div>
                        <a href="dashboard.php?editar_categoria=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="../actions/categorias.php?excluir=<?php echo $cat['id']; ?>" 
                           class="btn btn-sm btn-outline-danger" 
                           onclick="return confirmarExclusao('Tem certeza? Esta ação não pode ser desfeita.')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted text-center">Nenhuma categoria cadastrada.</p>
            <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($showModalConta || $showModalCategoria): ?>
<script>
// Aguarda o carregamento do Bootstrap antes de abrir modais (evita erros se o bundle estiver no footer)
(function() {
    function showModals() {
        <?php if ($showModalConta): ?>
        var modalConta = new bootstrap.Modal(document.getElementById('modalConta'));
        modalConta.show();
        <?php endif; ?>
        <?php if ($showModalCategoria): ?>
        var modalCategoria = new bootstrap.Modal(document.getElementById('modalCategoria'));
        modalCategoria.show();
        <?php endif; ?>
    }

    if (window.bootstrap) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', showModals);
        } else {
            showModals();
        }
    } else {
        window.addEventListener('load', function() {
            // after full load bootstrap should be available
            if (window.bootstrap) showModals();
        });
    }
})();
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>