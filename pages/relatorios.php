<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

verificarLogin();

$pdo = conectarBanco();
$usuario_id = $_SESSION['usuario_id'];
$titulo_pagina = "Relatórios - Finanças Pessoais";

// Definir período padrão (mês atual)
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-t');

// Buscar estatísticas do período
$sql = "SELECT 
            SUM(CASE WHEN tipo = 'receita' THEN valor ELSE 0 END) as total_receitas,
            SUM(CASE WHEN tipo = 'despesa' THEN valor ELSE 0 END) as total_despesas,
            COUNT(*) as total_transacoes
        FROM contas 
        WHERE usuario_id = :usuario_id 
        AND data_conta BETWEEN :data_inicio AND :data_fim";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':usuario_id' => $usuario_id, 
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$estatisticas = $stmt->fetch();

$total_receitas = $estatisticas['total_receitas'] ?? 0;
$total_despesas = $estatisticas['total_despesas'] ?? 0;
$saldo = $total_receitas - $total_despesas;
$total_transacoes = $estatisticas['total_transacoes'] ?? 0;

// Buscar contas do período
$sql = "SELECT c.*, cat.nome as categoria_nome, cat.cor as categoria_cor
        FROM contas c
        INNER JOIN categorias cat ON c.categoria_id = cat.id
        WHERE c.usuario_id = :usuario_id
        AND c.data_conta BETWEEN :data_inicio AND :data_fim
        ORDER BY c.data_conta DESC, c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':usuario_id' => $usuario_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$contas = $stmt->fetchAll();

// Buscar totais por categoria
$sql = "SELECT 
            cat.nome as categoria,
            cat.cor as cor,
            c.tipo,
            SUM(c.valor) as total
        FROM contas c
        INNER JOIN categorias cat ON c.categoria_id = cat.id
        WHERE c.usuario_id = :usuario_id
        AND c.data_conta BETWEEN :data_inicio AND :data_fim
        GROUP BY cat.id, cat.nome, cat.cor, c.tipo
        ORDER BY c.tipo, total DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':usuario_id' => $usuario_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$totais_categorias = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="container mt-4 mb-5">
    <div class="row mb-4 no-print">
        <div class="col-12">
            <h2><i class="bi bi-file-earmark-bar-graph"></i> Relatório Financeiro</h2>
        </div>
    </div>
    
    <!-- Filtros -->
    <div class="filtro-periodo mb-4 no-print">
        <form action="" method="GET">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="data_inicio" class="form-label">Data Início</label>
                    <input type="date" class="form-control" id="data_inicio" name="data_inicio" 
                           value="<?php echo $data_inicio; ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="data_fim" class="form-label">Data Fim</label>
                    <input type="date" class="form-control" id="data_fim" name="data_fim" 
                           value="<?php echo $data_fim; ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-filter"></i> Filtrar
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Botão Imprimir -->
    <div class="mb-3 no-print">
        <button onclick="imprimirRelatorio()" class="btn btn-success">
            <i class="bi bi-printer"></i> Imprimir Relatório
        </button>
    </div>
    
    <!-- Cabeçalho do Relatório (visível na impressão) -->
    <div class="text-center mb-4 d-none d-print-block">
        <h3>Relatório Financeiro</h3>
        <p>Período: <?php echo formatarDataBR($data_inicio); ?> a <?php echo formatarDataBR($data_fim); ?></p>
        <p>Gerado em: <?php echo date('d/m/Y H:i'); ?></p>
        <hr>
    </div>
    
    <!-- Cards de Resumo -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card receita h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Total Receitas</h6>
                    <h4 class="text-success mb-0"><?php echo formatarReal($total_receitas); ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card stat-card despesa h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Total Despesas</h6>
                    <h4 class="text-danger mb-0"><?php echo formatarReal($total_despesas); ?></h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card stat-card saldo h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Saldo do Período</h6>
                    <h4 class="<?php echo $saldo >= 0 ? 'text-primary' : 'text-danger'; ?> mb-0">
                        <?php echo formatarReal($saldo); ?>
                    </h4>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Transações</h6>
                    <h4 class="text-secondary mb-0"><?php echo $total_transacoes; ?></h4>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Totais por Categoria -->
    <?php if (count($totais_categorias) > 0): ?>
    <div class="card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Totais por Categoria</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-success mb-3">Receitas</h6>
                    <?php 
                    $receitas_cat = array_filter($totais_categorias, function($t) { return $t['tipo'] == 'receita'; });
                    if (count($receitas_cat) > 0):
                    ?>
                    <div class="list-group mb-3">
                        <?php foreach ($receitas_cat as $cat): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <span class="color-preview me-2" style="background-color: <?php echo $cat['cor']; ?>"></span>
                                <span><?php echo $cat['categoria']; ?></span>
                            </div>
                            <strong class="text-success"><?php echo formatarReal($cat['total']); ?></strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">Nenhuma receita no período.</p>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6">
                    <h6 class="text-danger mb-3">Despesas</h6>
                    <?php 
                    $despesas_cat = array_filter($totais_categorias, function($t) { return $t['tipo'] == 'despesa'; });
                    if (count($despesas_cat) > 0):
                    ?>
                    <div class="list-group mb-3">
                        <?php foreach ($despesas_cat as $cat): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <span class="color-preview me-2" style="background-color: <?php echo $cat['cor']; ?>"></span>
                                <span><?php echo $cat['categoria']; ?></span>
                            </div>
                            <strong class="text-danger"><?php echo formatarReal($cat['total']); ?></strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">Nenhuma despesa no período.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Detalhamento das Transações -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-list-check"></i> Detalhamento das Transações</h5>
        </div>
        <div class="card-body">
            <?php if (count($contas) > 0): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Descrição</th>
                            <th>Categoria</th>
                            <th>Tipo</th>
                            <th class="text-end">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contas as $conta): ?>
                        <tr>
                            <td><?php echo formatarDataBR($conta['data_conta']); ?></td>
                            <td>
                                <?php echo $conta['descricao']; ?>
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
                                    <span class="badge bg-success">Receita</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Despesa</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <strong class="<?php echo $conta['tipo'] == 'receita' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo formatarReal($conta['valor']); ?>
                                </strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-secondary">
                            <th colspan="4" class="text-end">TOTAL:</th>
                            <th class="text-end">
                                <span class="<?php echo $saldo >= 0 ? 'text-primary' : 'text-danger'; ?>">
                                    <?php echo formatarReal($saldo); ?>
                                </span>
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                <h5 class="text-muted mt-3">Nenhuma transação encontrada</h5>
                <p class="text-muted">Tente selecionar outro período.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>