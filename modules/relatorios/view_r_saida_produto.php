<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$cd_unidade_sessao = $_SESSION['cd_unidade'] ?? '';
$descricao_unidade_sessao = $_SESSION['descricao_unidade'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Saída de Produtos - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom {
            width: auto;
            padding: 10px 20px;
        }
        .form-group label {
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Gerar Relatório de Saída de Produtos</h2>
        <form id="formRelatorioSaida" method="GET" action="r_saida_produto.php" target="_blank">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="dt_inicio">Data Inicial</label>
                    <input type="date" class="form-control" id="dt_inicio" name="dt_inicio" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="dt_fim">Data Final</label>
                    <input type="date" class="form-control" id="dt_fim" name="dt_fim" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_paciente">Paciente (Opcional)</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_paciente" name="cd_paciente">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarPaciente">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="nome_paciente">Nome do Paciente</label>
                    <input type="text" class="form-control" id="nome_paciente" readonly>
                </div>

                <div class="form-group col-md-2">
                    <label for="cd_unidade">Unidade (Opcional)</label>
                     <div class="input-group">
                        <input type="text" class="form-control" id="cd_unidade" name="cd_unidade">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarUnidade">...</button>
                        </div>
                    </div>
                </div>
                 <div class="form-group col-md-4">
                    <label for="descricao_unidade">Descrição da Unidade</label>
                    <input type="text" class="form-control" id="descricao_unidade" readonly>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_produto">Produto (Opcional)</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_produto" name="cd_produto">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="descricao_produto">Descrição do Produto</label>
                    <input type="text" class="form-control" id="descricao_produto" readonly>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-custom">Gerar Relatório</button>
        </form>
    </div>

    <!-- Modal Paciente -->
    <div class="modal fade" id="modalPesquisarPaciente" tabindex="-1" aria-labelledby="modalPesquisarPacienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarPacienteLabel">Buscar Paciente</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control" id="buscarNomePaciente" placeholder="Digite o nome do paciente...">
                    <table class="table table-bordered mt-2">
                        <thead><tr><th>Selecionar</th><th>Código</th><th>Nome</th></tr></thead>
                        <tbody id="tabelaPacientes"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="selecionarPaciente">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Unidade -->
    <div class="modal fade" id="modalPesquisarUnidade" tabindex="-1" aria-labelledby="modalPesquisarUnidadeLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarUnidadeLabel">Buscar Unidade</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control" id="buscarDescricaoUnidade" placeholder="Digite a descrição da unidade...">
                    <table class="table table-bordered mt-2">
                        <thead><tr><th>Selecionar</th><th>Código</th><th>Descrição</th></tr></thead>
                        <tbody id="tabelaUnidades"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="selecionarUnidade">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Produto -->
    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" aria-labelledby="modalPesquisarProdutoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarProdutoLabel">Buscar Produto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control" id="buscarNomeProduto" placeholder="Digite o nome do produto...">
                    <table class="table table-bordered mt-2">
                        <thead><tr><th>Selecionar</th><th>Código</th><th>Nome</th><th>Unidade</th></tr></thead>
                        <tbody id="tabelaProdutos"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="selecionarProduto">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var unidadeSessao = {
            codigo: <?php echo json_encode((string)$cd_unidade_sessao); ?>,
            descricao: <?php echo json_encode((string)$descricao_unidade_sessao); ?>
        };

        $(document).ready(function() {
            // Pré-carrega a unidade logada da sessão, mas mantém campo editável para troca.
            if (unidadeSessao.codigo) {
                $('#cd_unidade').val(unidadeSessao.codigo);
                $('#descricao_unidade').val(unidadeSessao.descricao || '');
            }

            $('#formRelatorioSaida').submit(function(event) {
                // Validação de período
                var dtInicio = new Date($('#dt_inicio').val());
                var dtFim = new Date($('#dt_fim').val());

                // Calcula a diferença em meses
                var diffEmMeses = (dtFim.getFullYear() - dtInicio.getFullYear()) * 12;
                diffEmMeses -= dtInicio.getMonth();
                diffEmMeses += dtFim.getMonth();

                if (diffEmMeses >= 3) { // Alterado para >= 3
                    // Apenas exibe o alerta, mas permite continuar
                    Swal.fire({
                        icon: 'warning',
                        title: 'Atenção',
                        text: 'Este é um período longo, o sistema pode ficar lento ao gerar o relatório.'
                    });
                }
            });

            // --- Lógica dos Modais ---

            // Busca Paciente
            $('#buscarNomePaciente').on('input', function() {
                var nome = $(this).val();
                if (nome.length >= 3) {
                    $.get('../usuarios/cadastro_paciente.php', { action: 'buscar', nome: nome }, function(data) {
                        $('#tabelaPacientes').html(data);
                    });
                }
            });
            $('#selecionarPaciente').on('click', function() {
                var selecionado = $('input[name="pacienteSelecionado"]:checked');
                if (selecionado.length > 0) {
                    var id = selecionado.val();
                    var nome = selecionado.closest('tr').find('td').eq(0).text().trim(); // Pega o texto
                    $('#cd_paciente').val(id);
                    $('#nome_paciente').val(nome);
                    $('#modalPesquisarPaciente').modal('hide');
                } else {
                    alert('Selecione um paciente.');
                }
            });

            // Pré-carrega todas as unidades ao abrir o modal
            $('#modalPesquisarUnidade').on('shown.bs.modal', function () {
                // Limpa o campo de busca para garantir que a lista completa seja mostrada
                $('#buscarDescricaoUnidade').val('');
                $.get('../usuarios/cadastro_unidade.php', { action: 'buscar', descricao: '' }, function(data) {
                    $('#tabelaUnidades').html(data);
                });
            });

            // Busca Unidade
            $('#buscarDescricaoUnidade').on('input', function() {
                var descricao = $(this).val();
                if (descricao.length >= 2) {
                    $.get('../usuarios/cadastro_unidade.php', { action: 'buscar', descricao: descricao }, function(data) {
                        $('#tabelaUnidades').html(data);
                    });
                }
            });
            $('#selecionarUnidade').on('click', function() {
                var selecionado = $('input[name="unidadeSelecionada"]:checked');
                if (selecionado.length > 0) {
                    var id = selecionado.val();
                    var descricao = (selecionado.data('descricao') || '').toString().trim();
                    $('#cd_unidade').val(id);
                    $('#descricao_unidade').val(descricao);
                    $('#modalPesquisarUnidade').modal('hide');
                } else {
                    alert('Selecione uma unidade.');
                }
            });

            // Busca Produto
            $('#buscarNomeProduto').on('input', function() {
                var nome = $(this).val();
                if (nome.length >= 3) {
                    $.get('../estoque/entrada_produto.php', { action: 'buscar_produto', nome: nome }, function(data) {
                        $('#tabelaProdutos').html(data);
                    });
                }
            });
            $('#selecionarProduto').on('click', function() {
                var selecionado = $('input[name="produtoSelecionado"]:checked');
                if (selecionado.length > 0) {
                    var id = selecionado.val();
                    var nome = selecionado.data('nome');
                    $('#cd_produto').val(id);
                    $('#descricao_produto').val(nome);
                    $('#modalPesquisarProduto').modal('hide');
                } else {
                    alert('Selecione um produto.');
                }
            });

            // Limpar campos de descrição se o código for apagado
            $('#cd_paciente').on('input', function() { if ($(this).val() === '') $('#nome_paciente').val(''); });
            $('#cd_unidade').on('input', function() { if ($(this).val() === '') $('#descricao_unidade').val(''); });
            $('#cd_produto').on('input', function() { if ($(this).val() === '') $('#descricao_produto').val(''); });
        });
    </script>
</body>
</html>