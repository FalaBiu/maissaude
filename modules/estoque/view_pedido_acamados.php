<?php
session_start();
// Verifica a sessão
if (!isset($_SESSION['cd_unidade']) || !isset($_SESSION['descricao_unidade']) || !isset($_SESSION['cd_usuario'])) {
    // Redirecionamento de sessão (ou mensagem de erro)
    exit('Erro: Informações de sessão (Unidade/Usuário) não definidas.');
}
// Variáveis de sessão para uso no JS
$cd_unidade = $_SESSION['cd_unidade'];
$descricao_unidade = $_SESSION['descricao_unidade'];
$cd_usuario = $_SESSION['cd_usuario'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitação para Acamados - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .form-group { margin-bottom: 0.5rem; }
        .form-group label { font-size: 0.875rem; margin-bottom: 0.25rem; }
        .form-control-sm { height: calc(1.5em + 0.5rem + 2px); padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .btn-selecionar-modal {
            min-width: 110px;
            padding: 0.2rem 0.55rem;
            font-size: 0.78rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
        }
        .btn-selecionar-modal .icone-selecao {
            font-size: 0.74rem;
            line-height: 1;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Solicitação para Acamados</h2>
        
        <button type="button" class="btn btn-success btn-sm mb-3" id="novaSolicitacao" style="width: auto;">Nova Solicitação</button>
        
        <form id="formSolicitacao" method="post" action="proc_solicitacao_acamados.php" autocomplete="off">
            <input type="hidden" name="acao" value="salvar_solicitacao">
            <input type="hidden" id="cd_usuario_logado" value="<?php echo $cd_usuario; ?>">

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="cd_solicitacao">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_solicitacao" name="cd_solicitacao" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarSolicitacao" data-toggle="modal" data-target="#modalPesquisarSolicitacao">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="dt_solicitacao">Data da Solicitação</label>
                    <input type="text" class="form-control form-control-sm" id="dt_solicitacao" name="dt_solicitacao" readonly>
                </div>
                <div class="form-group col-md-4">
                    <label for="status_solicitacao">Status</label>
                    <input type="text" class="form-control form-control-sm" id="status_solicitacao" name="status_solicitacao" value="SOLICITADO" readonly style="font-weight: bold;">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="cd_unidade">Código da Unidade</label>
                    <input type="text" class="form-control form-control-sm" id="cd_unidade" name="cd_unidade" readonly value="<?php echo $cd_unidade; ?>">
                </div>
                <div class="form-group col-md-8">
                    <label for="descricao_unidade">Unidade</label>
                    <input type="text" class="form-control form-control-sm" id="descricao_unidade" name="descricao_unidade" readonly value="<?php echo $descricao_unidade; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4" id="pacienteGroup">
                    <label for="cd_paciente">Código do Paciente <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_paciente" name="cd_paciente" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarPaciente" data-toggle="modal" data-target="#modalPesquisarPaciente">
                                ...
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-8">
                    <label for="nome_paciente">Nome do Paciente</label>
                    <input type="text" class="form-control form-control-sm" id="nome_paciente" name="nome_paciente" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacoes">Observações da Solicitação (Opcional)</label>
                    <textarea class="form-control form-control-sm" id="observacoes" name="observacoes" rows="2"></textarea>
                </div>
            </div>

            <h3 class="mt-4">Itens Solicitados</h3>
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_produto">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_produto" name="cd_produto" maxlength="6">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarProduto" data-toggle="modal" data-target="#modalPesquisarProduto">
                                ...
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-5">
                    <label for="descricao_produto">Descrição</label>
                    <input type="text" class="form-control form-control-sm" id="descricao_produto" name="descricao_produto" readonly>
                </div>
                <div class="form-group col-md-2">
                    <label for="uni_con">Unidade</label>
                    <input type="text" class="form-control form-control-sm" id="uni_con" name="uni_con" readonly>
                </div>
                <div class="form-group col-md-2">
                    <label for="quantidade">Qt. Solicitada</label>
                    <input type="number" class="form-control form-control-sm" id="quantidade" name="quantidade" min="1">
                </div>
                <div class="form-group col-md-1 d-flex align-items-end">
                    <button type="button" class="btn btn-primary btn-sm btn-block" id="adicionarItem">Adicionar</button>
                </div>
            </div>

            <table class="table table-bordered table-sm mt-3">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descrição</th>
                        <th>Unidade</th>
                        <th>Qt. Solicitada</th>
                        <th class="coluna-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody id="itensSolicitacao">
                </tbody>
            </table>

            <button type="submit" class="btn btn-primary btn-sm" style="width: auto;">Salvar Solicitação</button>
        </form>
    </div>

    <!-- Modal de Pesquisa de Solicitação (Copiado e adaptado da tela de Saída) -->
    <div class="modal fade" id="modalPesquisarSolicitacao" tabindex="-1" role="dialog" aria-labelledby="modalPesquisarSolicitacaoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarSolicitacaoLabel">Buscar Solicitação</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="filtroUnidadeSol">Unidade</label>
                        <select class="form-control" id="filtroUnidadeSol">
                            <option value="">-- Todas unidades --</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Buscar por Período</label>
                        <div class="form-row">
                            <div class="col-md-5">
                                <input type="date" class="form-control" id="pesquisarSolDataInicial" placeholder="Data Inicial">
                            </div>
                            <div class="col-md-5">
                                <input type="date" class="form-control" id="pesquisarSolDataFinal" placeholder="Data Final">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary btn-sm btn-block" id="btnBuscarPeriodoSol">Buscar</button>
                            </div>
                        </div>
                    </div>
                    <table class="table table-bordered mt-3">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Data</th>
                                <th>Paciente</th>
                                <th>Status</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="listaSolicitacoes"></tbody>
                    </table>
                </div>
                <div class="modal-footer d-flex justify-content-start"><button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarPaciente" tabindex="-1" aria-labelledby="modalPesquisarPacienteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarPacienteLabel">Buscar Paciente</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="inputBuscaPaciente" placeholder="Nome do paciente...">
                    <table class="table table-sm table-bordered">
                        <thead><tr>
                            <th>Cód</th>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Data Nasc.</th>
                            <th>Nome da Mãe</th>
                            <th>Ação</th>
                        </tr></thead>
                        <tbody id="resultadoPaciente"></tbody>
                    </table>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button></div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" aria-labelledby="modalPesquisarProdutoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarProdutoLabel">Buscar Produto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarNomeProduto">Nome do Produto</label>
                        <input type="text" class="form-control" id="buscarNomeProduto" placeholder="Digite o nome do produto para buscar">
                    </div>
                    <table class="table table-bordered">
                        <thead><tr><th>Código</th><th>Nome</th><th>Unidade</th><th>Ação</th></tr></thead>
                        <tbody id="tabelaProdutos"></tbody>
                    </table>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button></div>
            </div>
        </div>
    </div>


    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const ENDPOINT_SOLICITACAO = 'pedido_acamados.php';
        const CD_USUARIO = '<?php echo $cd_usuario; ?>';

        function limparFormularioSolicitacao() {
            // ... (Função idêntica à do item 1.2 do backend) ...
            $('#formSolicitacao')[0].reset();
            $('#itensSolicitacao').empty();

            var today = new Date();
            var formattedDate = ('0' + today.getDate()).slice(-2) + '/' + ('0' + (today.getMonth() + 1)).slice(-2) + '/' + today.getFullYear();
            $('#dt_solicitacao').val(formattedDate);
            $('#cd_unidade').val('<?php echo $cd_unidade; ?>');
            $('#descricao_unidade').val('<?php echo $descricao_unidade; ?>');
            $('#status_solicitacao').val('SOLICITADO'); 
            $('#cd_solicitacao').val('');

            $('#formSolicitacao input, #formSolicitacao select, #formSolicitacao textarea, #formSolicitacao button').prop('disabled', false).removeClass('disabled-field');
            $('.coluna-acoes').show();
            $('#formTitle').text('Solicitação para Acamados');
            $('#cd_paciente, #cd_produto, #quantidade').val('');
        }

        function carregarSolicitacao(cd_solicitacao) {
            $.ajax({
                url: ENDPOINT_SOLICITACAO,
                method: 'GET',
                data: { action: 'buscar_solicitacao', cd_solicitacao: cd_solicitacao },
                success: function (response) {
                    try {
                        var jsonResponse = JSON.parse(response);
                        if (jsonResponse.error) {
                            Swal.fire('Erro', jsonResponse.error, 'error');
                            return;
                        }

                        // Preencher cabeçalho
                        var solicitacao = jsonResponse.solicitacao;
                        $('#cd_solicitacao').val(solicitacao.CD_SOLICITACAO);
                        var dt_solicitacao_formatada = solicitacao.DT_SOLICITACAO.substring(0, 10).split('-').reverse().join('/');
                        $('#dt_solicitacao').val(dt_solicitacao_formatada);
                        $('#status_solicitacao').val(solicitacao.STATUS);
                        $('#cd_paciente').val(solicitacao.CD_PACIENTE);
                        $('#nome_paciente').val(solicitacao.nome_paciente);
                        $('#observacoes').val(solicitacao.OBSERVACOES);

                        // Preencher itens
                        var itens = jsonResponse.itens;
                        var tabelaItens = $('#itensSolicitacao');
                        tabelaItens.empty();

                        itens.forEach(function (item) {
                            var linha = `
                                <tr>
                                    <td>${item.CD_PRODUTO}</td>
                                    <td>${item.descricao_produto}</td>
                                    <td>${item.UNI_CON}</td>
                                    <td>${item.QT_SOLICITADA}</td>
                                    <td class="coluna-acoes"></td>
                                </tr>`;
                            tabelaItens.append(linha);
                        });

                        // Colocar tela em modo de visualização
                        $('#formTitle').text('Solicitação (Visualização)');
                        $('#cd_paciente, #pesquisarPaciente, #observacoes').prop('disabled', true).addClass('disabled-field');
                        $('#cd_produto, #quantidade, #pesquisarProduto, #adicionarItem').prop('disabled', true).addClass('disabled-field');
                        $('.remover-item').hide();
                        $('button[type="submit"]').prop('disabled', true).addClass('disabled-field');
                        $('.coluna-acoes').hide();

                    } catch (e) {
                        console.error("Erro ao processar resposta:", e, response);
                        Swal.fire('Erro', 'Ocorreu um erro ao carregar os dados da solicitação.', 'error');
                    }
                },
                error: function (xhr, status, error) {
                    console.error("Erro na requisição AJAX:", status, error);
                    Swal.fire('Erro de Comunicação', 'Não foi possível se comunicar com o servidor.', 'error');
                }
            });
        }

        $(document).ready(function() {
            limparFormularioSolicitacao();

            $('#novaSolicitacao').click(limparFormularioSolicitacao);
            
            // ##########################################
            // Lógica de Itens (Adicionar/Remover)
            // ##########################################

            $('#adicionarItem').click(function() {
                var cd_produto = $('#cd_produto').val();
                var descricao_produto = $('#descricao_produto').val();
                var uni_con = $('#uni_con').val();
                var quantidade = $('#quantidade').val();
                
                // Validação mais robusta
                if (!cd_produto || !descricao_produto) {
                     Swal.fire('Atenção', 'Código do produto inválido ou não encontrado. Use a busca ou digite um código válido.', 'warning');
                     $('#cd_produto').focus();
                     return;
                }

                if (!quantidade || parseInt(quantidade) <= 0) {
                     Swal.fire('Atenção', 'Informe o produto e a quantidade solicitada (mínimo 1).', 'warning');
                     $('#quantidade').focus();
                     return;
                }

                var itemHtml = '<tr>' +
                    '<td>' + cd_produto + '</td>' +
                    '<td>' + descricao_produto + '</td>' +
                    '<td>' + uni_con + '</td>' +
                    '<td>' + quantidade + '</td>' + // QT_SOLICITADA
                    '<td class="coluna-acoes"><button type="button" class="btn btn-danger btn-sm remover-item">Remover</button></td>' +
                    '</tr>';

                $('#itensSolicitacao').append(itemHtml);
                $('#cd_produto, #descricao_produto, #uni_con, #quantidade').val('');
                $('#cd_produto').focus();
            });

            $('#itensSolicitacao').on('click', '.remover-item', function() {
                $(this).closest('tr').remove();
            });
            
            // ##########################################
            // Lógica de Submissão (Salvar)
            // ##########################################

            $('#formSolicitacao').on('submit', function(e) {
                e.preventDefault();

                // Validação mais robusta para o paciente
                if (!$('#cd_paciente').val() || !$('#nome_paciente').val()) {
                    Swal.fire('Erro', 'Código do paciente inválido ou não encontrado. Use a busca ou digite um código válido.', 'error');
                    $('#cd_paciente').focus();
                    return;
                }
                
                var itens = [];
                $('#itensSolicitacao tr').each(function () {
                    itens.push({
                        codigo: $(this).find('td:eq(0)').text(),
                        unidade: $(this).find('td:eq(2)').text(),
                        quantidade: $(this).find('td:eq(3)').text() 
                    });
                });

                if (itens.length === 0) {
                    Swal.fire('Atenção', 'Adicione itens à solicitação para prosseguir.', 'warning');
                    return;
                }
                
                // Envia os dados para o novo backend
                $.ajax({
                    url: ENDPOINT_SOLICITACAO, 
                    method: 'POST',
                    data: {
                        acao: 'salvar_solicitacao',
                        itens: JSON.stringify(itens),
                        cd_paciente: $('#cd_paciente').val(),
                        cd_unidade: $('#cd_unidade').val(),
                        observacoes: $('#observacoes').val(),
                        cd_usuario: CD_USUARIO,
                        STATUS: $('#status_solicitacao').val() // Corrigido para maiúsculas (STATUS)
                    },
                    success: function (response) {
                        try {
                            var jsonResponse = JSON.parse(response);
                            if (jsonResponse.success) {
                                $('#cd_solicitacao').val(jsonResponse.cd_solicitacao);
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Solicitação salva com sucesso!',
                                    text: 'Nº ' + jsonResponse.cd_solicitacao,
                                }).then(() => {
                                    // Em vez de limpar, desabilita a tela para modo de visualização.
                                    $('#formTitle').text('Solicitação Salva (Visualização)');

                                    // Desabilita campos do cabeçalho
                                    $('#cd_paciente, #pesquisarPaciente, #observacoes').prop('disabled', true).addClass('disabled-field');

                                    // Desabilita a área de inserção de itens
                                    $('#cd_produto, #quantidade, #pesquisarProduto, #adicionarItem').prop('disabled', true).addClass('disabled-field');

                                    // Esconde os botões de remover e desabilita o botão de salvar
                                    $('.remover-item').hide();
                                    $('button[type="submit"]').prop('disabled', true).addClass('disabled-field');
                                });
                            } else {
                                Swal.fire('Erro', jsonResponse.error || 'Erro desconhecido ao salvar a solicitação.', 'error');
                            }
                        } catch (e) {
                            Swal.fire('Erro', 'Erro ao processar a resposta do servidor.', 'error');
                        }
                    }
                });
            });

            // ##########################################
            // Lógica de Pacientes (CÓDIGO QUE FALTAVA)
            // ##########################################

            // Buscar pacientes ao digitar no campo de busca do MODAL
            $('#inputBuscaPaciente').on('input', function() {
                var nome = $(this).val();
                if (nome.length >= 3) {
                    $.ajax({
                        url: ENDPOINT_SOLICITACAO,
                        method: 'GET',
                        data: { action: 'buscar_paciente', nome_paciente: nome },
                        success: function(data) {
                            $('#resultadoPaciente').html(data);
                        }
                    });
                } else {
                    $('#resultadoPaciente').empty();
                }
            });

            // Adicionado: Validação ao sair do campo do código do paciente
            $('#cd_paciente').on('blur', function() {
                var cd_paciente = $(this).val();
                if (cd_paciente && isNaN(parseInt(cd_paciente))) {
                    Swal.fire('Atenção', 'O código do paciente deve ser um número.', 'warning');
                    $(this).val('');
                    $('#nome_paciente').val('');
                } else if (!cd_paciente) {
                    // Se o campo for limpo manualmente, limpa o nome também
                    $('#nome_paciente').val('');
                }
                // Se for um número, a busca pelo modal ou a submissão fará a validação final.
            });


            $('#resultadoPaciente').on('click', '.selecionar-paciente', function() {
                $('#cd_paciente').val($(this).data('codigo'));
                $('#nome_paciente').val($(this).data('nome'));
                $('#modalPesquisarPaciente').modal('hide');
            });

            $('#modalPesquisarPaciente').on('hidden.bs.modal', function() {
                $('#inputBuscaPaciente').val('');
                $('#resultadoPaciente').empty();
            });

            $('#tabelaProdutos').on('click', '.btn-selecionar-produto', function() {
                $('#cd_produto').val($(this).data('codigo'));
                $('#descricao_produto').val($(this).data('nome'));
                $('#uni_con').val($(this).data('unidade'));
                $('#modalPesquisarProduto').modal('hide');
                $('#buscarNomeProduto').val('');
                $('#tabelaProdutos').empty();
                setTimeout(function() { $('#quantidade').focus(); }, 200);
            });
            // ##########################################
            // Lógica de Lookups (Adaptada para o novo Endpoint)
            // ##########################################
            
            // Buscar produtos ao digitar no campo de busca do MODAL
            $('#buscarNomeProduto').on('input', function() {
                var nome = $(this).val();
                if (nome.length >= 3) {
                    // Endpoint: proc_solicitacao_acamados.php (já com o filtro SN_PACIENTE = 'S')
                    $.ajax({
                        url: ENDPOINT_SOLICITACAO,
                        method: 'GET',
                        data: { action: 'buscar_produto', nome_produto: nome },
                        success: function(data) {
                            $('#tabelaProdutos').html(data);
                        }
                    });
                } else {
                    $('#tabelaProdutos').empty();
                }
            });

            // Buscar produto por código/Enter no campo de código
            $('#cd_produto').on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === 'Tab') {
                    e.preventDefault();
                    var cd_produto = $(this).val();
                    if (cd_produto) {
                        $.ajax({
                            url: ENDPOINT_SOLICITACAO,
                            method: 'GET',
                            data: { action: 'buscar_produto_por_codigo', cd_produto: cd_produto },
                            success: function(response) {
                                // Verifica se a resposta é um JSON válido antes de tentar o parse.
                                // Isso evita o erro "Erro ao buscar o produto por código" se o servidor retornar um erro (ex: HTML).
                                if (typeof response !== 'object') {
                                    try {
                                        response = JSON.parse(response);
                                    } catch (e) {
                                        console.error("Resposta inválida do servidor:", response);
                                        Swal.fire('Erro', 'Ocorreu um problema ao buscar o produto. Verifique o console para mais detalhes.', 'error');
                                        return;
                                    }
                                }

                                try {
                                    if (response.error) {
                                        Swal.fire('Produto não encontrado', response.error, 'warning');
                                        $('#descricao_produto, #uni_con').val('');
                                        // Limpa o campo de código se o produto não for encontrado
                                        $('#cd_produto').val('');
                                    } else {
                                        // Preenche os campos e move o foco para a quantidade
                                        $('#descricao_produto').val(response.NOME);
                                        $('#uni_con').val(response.UNI_CON);
                                        $('#quantidade').focus(); // Move o foco para o campo de quantidade
                                    }
                                } catch (e) {
                                    Swal.fire('Erro', 'Erro inesperado ao processar os dados do produto.', 'error');
                                }
                            }
                        });
                    }
                }
            });

            // A lógica de Paciente e selecionarProduto/selecionarPaciente é copiada do seu código original
            // e deve funcionar se o endpoint de paciente for o mesmo que o seu proc_saida_produtos.php
            
            // Adiciona o item ao pressionar Enter no campo de quantidade
            $('#quantidade').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#adicionarItem').click();
                    $('#cd_produto').focus();
                }
            });

            // ##########################################
            // Lógica do Modal de Busca de Solicitação
            // ##########################################

            function carregarUnidadesModal() {
                $.ajax({
                    url: ENDPOINT_SOLICITACAO,
                    method: 'GET',
                    data: { action: 'buscar_unidades_usuario' },
                    success: function (response) {
                        try {
                            var unidades = JSON.parse(response);
                            var sel = $('#filtroUnidadeSol');
                            sel.find('option:not(:first)').remove();
                            unidades.forEach(function (u) {
                                sel.append('<option value="' + u.CD_UNIDADE + '">' + u.CD_UNIDADE + ' - ' + u.DESCRICAO + '</option>');
                            });
                        } catch (e) {}
                    }
                });
            }

            function buscarSolicitacoes(params) {
                $.ajax({
                    url: ENDPOINT_SOLICITACAO,
                    method: 'GET',
                    data: Object.assign({ action: 'listar_solicitacoes' }, params),
                    success: function (response) {
                        try {
                            var solicitacoes = JSON.parse(response);
                            var tabela = $('#listaSolicitacoes');
                            tabela.empty();
                            if (solicitacoes.length > 0) {
                                solicitacoes.forEach(function (sol) {
                                    tabela.append(`
                                        <tr>
                                            <td>${sol.codigo}</td>
                                            <td>${sol.data_solicitacao}</td>
                                            <td>${sol.nome_paciente || ''}</td>
                                            <td>${sol.status}</td>
                                            <td><button type="button" class="btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-solicitacao" data-codigo="${sol.codigo}"><span class="icone-selecao" aria-hidden="true">&#10003;</span><span>Selecionar</span></button></td>
                                        </tr>`);
                                });
                            } else {
                                tabela.html('<tr><td colspan="5">Nenhuma solicitação encontrada.</td></tr>');
                            }
                        } catch (e) {
                            tabela.html('<tr><td colspan="5">Erro ao carregar resultados.</td></tr>');
                        }
                    }
                });
            }

            $('#modalPesquisarSolicitacao').on('shown.bs.modal', function () {
                carregarUnidadesModal();
            });

            $('#btnBuscarPeriodoSol').on('click', function () {
                var dataInicial = $('#pesquisarSolDataInicial').val();
                var dataFinal = $('#pesquisarSolDataFinal').val();

                if (!dataInicial || !dataFinal) {
                    Swal.fire('Atenção', 'Informe data inicial e data final.', 'warning');
                    return;
                }

                if (dataInicial > dataFinal) {
                    Swal.fire('Atenção', 'A data inicial não pode ser maior que a data final.', 'warning');
                    return;
                }

                var params = { data_inicial: dataInicial, data_final: dataFinal };
                var cdUnidade = $('#filtroUnidadeSol').val();
                if (cdUnidade) { params.cd_unidade = cdUnidade; }
                buscarSolicitacoes(params);
            });

            $('#listaSolicitacoes').on('click', '.btn-selecionar-solicitacao', function () {
                carregarSolicitacao($(this).data('codigo'));
                $('#modalPesquisarSolicitacao').modal('hide');
            });

            // Foca no campo de busca ao abrir o modal de produtos
            $('#modalPesquisarProduto').on('shown.bs.modal', function () {
                $('#buscarNomeProduto').focus();
            });

        });
    </script>
</body>
</html>