// Formatar campo de valor monetário
function formatarMoeda(input) {
    let valor = input.value.replace(/\D/g, '');
    valor = (valor / 100).toFixed(2);
    valor = valor.replace('.', ',');
    valor = valor.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
    input.value = 'R$ ' + valor;
}

// Limpar formatação de moeda para envio
function limparMoeda(valor) {
    return valor.replace('R$', '').replace(/\./g, '').replace(',', '.').trim();
}

// Aplicar máscara de moeda nos campos
document.addEventListener('DOMContentLoaded', function() {
    // Máscara de moeda
    const camposMoeda = document.querySelectorAll('.moeda');
    camposMoeda.forEach(campo => {
        campo.addEventListener('input', function(e) {
            formatarMoeda(e.target);
        });
        
        // Formatar valor inicial se existir
        if (campo.value) {
            formatarMoeda(campo);
        }
    });
    
    // Limpar moeda antes de enviar formulário
    const formularios = document.querySelectorAll('form');
    formularios.forEach(form => {
        form.addEventListener('submit', function(e) {
            const camposMoeda = this.querySelectorAll('.moeda');
            camposMoeda.forEach(campo => {
                // Criar campo oculto com valor limpo
                const campoLimpo = document.createElement('input');
                campoLimpo.type = 'hidden';
                campoLimpo.name = campo.name;
                campoLimpo.value = limparMoeda(campo.value);
                
                // Desabilitar campo original e adicionar campo limpo
                campo.disabled = true;
                this.appendChild(campoLimpo);
            });
        });
    });
    
    // Atualizar tipo de conta ao mudar categoria
    const selectCategoria = document.getElementById('categoria_id');
    const selectTipo = document.getElementById('tipo');
    
    if (selectCategoria && selectTipo) {
        selectCategoria.addEventListener('change', function() {
            const opcaoSelecionada = this.options[this.selectedIndex];
            const tipoCat = opcaoSelecionada.getAttribute('data-tipo');
            if (tipoCat) {
                selectTipo.value = tipoCat;
            }
        });
    }
});

// Função para confirmar exclusão
function confirmarExclusao(mensagem) {
    return confirm(mensagem || 'Tem certeza que deseja excluir este item?');
}

// Preencher formulário de edição de conta
// A edição agora é controlada via PHP; links levam a dashboard.php?editar_conta=ID


// Edição de categoria também é controlada via PHP; links levam a dashboard.php?editar_categoria=ID

// Limpar formulário ao fechar modais
document.addEventListener('DOMContentLoaded', function() {
    const modalConta = document.getElementById('modalConta');
    if (modalConta) {
        modalConta.addEventListener('hidden.bs.modal', function() {
            const form = document.getElementById('formConta');
            if (form) form.reset();
            const contaId = document.getElementById('conta_id'); if (contaId) contaId.value = '';
            const titulo = document.getElementById('tituloModalConta'); if (titulo) titulo.textContent = 'Nova Conta';
            const btn = document.getElementById('btnSubmit'); if (btn) btn.textContent = 'Salvar';
        });
    }

    const modalCategoria = document.getElementById('modalCategoria');
    if (modalCategoria) {
        modalCategoria.addEventListener('hidden.bs.modal', function() {
            const form = document.getElementById('formCategoria');
            if (form) form.reset();
            const catId = document.getElementById('categoria_id_edit'); if (catId) catId.value = '';
            const titulo = document.getElementById('tituloModalCategoria'); if (titulo) titulo.textContent = 'Gerenciar Categorias';
            const btn = document.getElementById('btnSubmitCategoria'); if (btn) btn.textContent = 'Salvar Categoria';
        });
    }
});

// Função para imprimir relatório
function imprimirRelatorio() {
    window.print();
}