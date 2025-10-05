<?php
// Iniciar sessão se ainda não foi iniciada
function iniciarSessao() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Verificar se o usuário está logado
function verificarLogin() {
    iniciarSessao();
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../pages/login.php');
        exit;
    }
}

// Redirecionar se já estiver logado
function redirecionarSeLogado() {
    iniciarSessao();
    if (isset($_SESSION['usuario_id'])) {
        header('Location: dashboard.php');
        exit;
    }
}

// Limpar dados de entrada
function limparDados($dados) {
    return htmlspecialchars(strip_tags(trim($dados)));
}

// Validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Formatar valor em real
function formatarReal($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function formatarMesAno($data) {
    $meses = array(
        '01' => 'Janeiro',
        '02' => 'Fevereiro',
        '03' => 'Março',
        '04' => 'Abril',
        '05' => 'Maio',
        '06' => 'Junho',
        '07' => 'Julho',
        '08' => 'Agosto',
        '09' => 'Setembro',
        '10' => 'Outubro',
        '11' => 'Novembro',
        '12' => 'Dezembro'
    );
    $mes = substr($data, 5, 2);
    $ano = substr($data, 0, 4);
    return $meses[$mes] . ' de ' . $ano;
}

// Formatar data brasileira
function formatarDataBR($data) {
    return date('d/m/Y', strtotime($data));
}

// Converter data BR para MySQL
function dataParaMySQL($data) {
    $partes = explode('/', $data);
    if (count($partes) == 3) {
        return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
    }
    return $data;
}

// Gerar mensagem de alerta
function mensagemAlerta($tipo, $mensagem) {
    $icones = [
        'success' => 'check-circle-fill',
        'danger' => 'exclamation-triangle-fill',
        'warning' => 'exclamation-triangle-fill',
        'info' => 'info-circle-fill'
    ];
    
    $icone = isset($icones[$tipo]) ? $icones[$tipo] : 'info-circle-fill';
    
    return '
    <div class="alert alert-' . $tipo . ' alert-dismissible fade show d-flex align-items-center" role="alert">
        <svg class="bi flex-shrink-0 me-2" width="24" height="24" role="img" aria-label="' . ucfirst($tipo) . ':">
            <use xlink:href="#' . $icone . '"/>
        </svg>
        <div>' . $mensagem . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
}

// Criar categorias padrão para novo usuário
function criarCategoriasePadrao($pdo, $usuario_id) {
    $categorias_padrao = [
        ['nome' => 'Salário', 'tipo' => 'receita', 'cor' => '#28a745'],
        ['nome' => 'Freelance', 'tipo' => 'receita', 'cor' => '#17a2b8'],
        ['nome' => 'Investimentos', 'tipo' => 'receita', 'cor' => '#20c997'],
        ['nome' => 'Alimentação', 'tipo' => 'despesa', 'cor' => '#dc3545'],
        ['nome' => 'Transporte', 'tipo' => 'despesa', 'cor' => '#fd7e14'],
        ['nome' => 'Moradia', 'tipo' => 'despesa', 'cor' => '#6610f2'],
        ['nome' => 'Lazer', 'tipo' => 'despesa', 'cor' => '#e83e8c'],
        ['nome' => 'Saúde', 'tipo' => 'despesa', 'cor' => '#6f42c1'],
    ];
    
    $sql = "INSERT INTO categorias (usuario_id, nome, tipo, cor) VALUES (:usuario_id, :nome, :tipo, :cor)";
    $stmt = $pdo->prepare($sql);
    
    foreach ($categorias_padrao as $categoria) {
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':nome' => $categoria['nome'],
            ':tipo' => $categoria['tipo'],
            ':cor' => $categoria['cor']
        ]);
    }
}
?>