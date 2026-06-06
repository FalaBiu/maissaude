<?php
// 1. O verifica_acesso DEVE ter o session_start() dentro dele.
require_once '../../config/verifica_acesso.php';

// 2. Valida o nível 'A'. Se não for 'A', o script morre aqui e redireciona.
verificaAcesso(['A','D']); 

// 3. Verificações específicas da Unidade (Regra de negócio do Mais Saúde)
if (!isset($_SESSION['cd_unidade']) || !isset($_SESSION['descricao_unidade'])) {
    echo "Erro: Dados da unidade não encontrados. Por favor, selecione uma unidade.";
    exit();
}

// 4. Atribuição de variáveis para uso posterior
$cd_unidade        = $_SESSION['cd_unidade'];
$descricao_unidade = $_SESSION['descricao_unidade'];
$cd_usuario        = $_SESSION['cd_usuario'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrada de Produtos - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .disabled-field {
            background-color: #e9ecef;
            opacity: 0.7;
            pointer-events: none;
        }
        .form-group {
            margin-bottom: 0.5rem;
        }
        .form-group label {
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }
        .form-control-sm {
            height: calc(1.5em + 0.5rem + 2px);
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        /* Mantem a paginação do modal no padrão da tela de saída (sem herdar botão 100% global). */
        #modalPesquisarEntrada .btn {
            width: auto;
            margin-top: 0;
        }
        #modalPesquisarEntrada #btnBuscarEntradas {
            width: 100%;
        }
        #modalPesquisarEntrada #paginacaoEntrada .btn {
            min-width: 38px;
        }
        #modalPesquisarEntrada #paginasEntrada {
            display: inline-flex;
            align-items: center;
            flex-wrap: nowrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Entrada de Produtos <span id="badgeStatus" class="badge" style="font-size:0.8rem;"></span></h2>
        <button type="button" class="btn btn-success btn-sm mb-3" id="novaEntrada" style="width: auto;">Nova Entrada</button>
        <form id="formEntrada" method="post" action="entrada_produto.php" autocomplete="off">
            <input type="hidden" name="acao" value="salvar_entrada">
            <input type="hidden" id="cd_usuario" name="cd_usuario" value="<?php echo $cd_usuario; ?>">
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="cd_ent_pro">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_ent_pro" name="cd_ent_pro" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarEntrada" data-toggle="modal" data-target="#modalPesquisarEntrada">
                                ...
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="dt_entrada">Data</label>
                    <input type="text" class="form-control form-control-sm" id="dt_entrada" name="dt_entrada" readonly>
                </div>
                <div class="form-group col-md-4">
                    <label for="tp_entrada">Tipo</label>
                    <select class="form-control form-control-sm" id="tp_entrada" name="tp_entrada" required>
                        <option value="F">Fiscal (Nota)</option>
                        <option value="A">Ajuste (Acerto)</option>
                        <option value="E">Empréstimo</option>
                        <option value="D">Doação</option>
                        <option value="R">Devolução</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="cd_unidade">Código da Unidade</label>
                    <input type="text" class="form-control form-control-sm disabled-field" id="cd_unidade" name="cd_unidade" readonly value="<?php echo $cd_unidade; ?>">
                </div>
                <div class="form-group col-md-8">
                    <label for="descricao_unidade">Unidade</label>
                    <input type="text" class="form-control form-control-sm disabled-field" id="descricao_unidade" name="descricao_unidade" readonly value="<?php echo $descricao_unidade; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="nr_documento">Nº Documento <span id="req_doc" class="text-danger" style="display:none">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="nr_documento" name="nr_documento" maxlength="50">
                </div>
                <div class="form-group col-md-2">
                    <label for="cd_fornecedor">Cód. Fornecedor <span id="req_forn" class="text-danger" style="display:none">*</span></label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_fornecedor" name="cd_fornecedor" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarFornecedor" onclick="abrirModalFornecedor()">
                                ...
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label for="nome_fornecedor">Razão Social do Fornecedor</label>
                    <input type="text" class="form-control form-control-sm disabled-field" id="nome_fornecedor" name="nome_fornecedor" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-12">
                    <label for="observacao">Observação</label>
                    <textarea class="form-control form-control-sm" id="observacao" name="observacao" rows="2" oninput="this.value = this.value.toUpperCase()"></textarea>
                </div>
            </div>

            <div class="form-row justify-content-end mt-2">
                <div class="form-group col-md-3">
                    <label for="valor_total_nota" class="font-weight-bold">Valor Total da Nota</label>
                    <input type="text" class="form-control form-control-sm font-weight-bold text-right disabled-field" id="valor_total_nota" readonly style="font-size: 1.1rem; color: #333; background-color: #e9ecef;">
                </div>
            </div>
            
            <h3 class="mt-4">Itens da Entrada</h3>
            <div class="form-row">
                <div class="form-group col-md-1">
                    <label for="cd_produto">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_produto" name="cd_produto">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" id="pesquisarProduto" data-toggle="modal" data-target="#modalPesquisarProduto">
                                ...
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <label for="descricao_produto">Descrição</label>
                    <input type="text" class="form-control form-control-sm" id="descricao_produto" name="descricao_produto" readonly>
                </div>
                <div class="form-group col-md-1">
                    <label for="uni_con">Unidade</label>
                    <input type="text" class="form-control form-control-sm" id="uni_con" name="uni_con" readonly>
                </div>
                <div class="form-group col-md-2">
                    <label for="lote">Lote <span id="req_lote" class="text-danger" style="display:none">*</span></label>
                    <input type="text" class="form-control form-control-sm" id="lote" name="lote" disabled>
                </div>
                <div class="form-group col-md-2">
                    <label for="validade">Validade <span id="req_validade" class="text-danger" style="display:none">*</span></label>
                    <input type="date" class="form-control form-control-sm" id="validade" name="validade" disabled>
                </div>
                <div class="form-group col-md-1">
                    <label for="quantidade">Quantidade</label>
                    <input type="number" class="form-control form-control-sm" id="quantidade" name="quantidade" min="1">
                </div>
                <div class="form-group col-md-1">
                    <label for="vl_unitario">Vl. Unitário</label>
                    <input type="number" step="0.0001" class="form-control form-control-sm" id="vl_unitario" name="vl_unitario" min="0">
                </div>
                <div class="form-group col-md-1">
                    <label>&nbsp;</label>
                    <button type="button" class="btn btn-primary btn-sm btn-block" id="adicionarItem">Adicionar</button>
                </div>
            </div>

            <table class="table table-bordered table-sm mt-3">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descrição</th>
                        <th>Unidade</th>
                        <th>Lote</th>
                        <th>Validade</th>
                        <th>Quantidade</th>
                        <th>Vl. Unitário</th>
                        <th>Vl. Total</th>
                        <th id="acoesHeader">Ações</th>
                    </tr>
                </thead>
                <tbody id="itensEntrada"> </tbody>
            </table>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnSalvarEntrada" style="width: auto;">Salvar Entrada</button>
                    <button type="button" class="btn btn-success btn-sm ml-2" id="btnConsolidar" style="width: auto; display:none;">Consolidar Entrada</button>
                    <button type="button" class="btn btn-warning btn-sm ml-2" id="btnDesconsolidar" style="width: auto; display:none;">Desconsolidar</button>
                    <button type="button" class="btn btn-danger btn-sm ml-2" id="btnCancelarEntrada" style="width: auto; display:none;">Cancelar Entrada</button>
                    <button type="button" class="btn btn-info btn-sm ml-2" id="btnImprimir" style="width: auto;" disabled>Imprimir</button>
                </div>
                <div class="text-right">
                    <span class="mr-2 font-weight-bold">Status:</span>
                    <span id="badgeStatusBottom" class="badge" style="font-size:0.8rem;"></span>
                </div>
            </div>
        </form>
    </div>

    <div class="modal fade" id="modalPesquisarEntrada" tabindex="-1" role="dialog" aria-labelledby="modalPesquisarEntradaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarEntradaLabel">Buscar Entrada</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-row mb-2">
                        <div class="form-group col-md-6">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroDataEntrada" checked class="mr-2">
                                <label class="mb-0" for="chkFiltroDataEntrada">Filtrar por Data</label>
                            </div>
                            <div class="form-row">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <input type="date" id="filtroDataInicio" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <input type="date" id="filtroDataFim" class="form-control form-control-sm">
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-3">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroTipoEntrada" class="mr-2">
                                <label class="mb-0" for="chkFiltroTipoEntrada">Filtrar por Tipo</label>
                            </div>
                            <select id="filtroTipoEntrada" class="form-control form-control-sm" disabled>
                                <option value="">Selecione</option>
                                <option value="F">Fiscal (Nota)</option>
                                <option value="A">Ajuste</option>
                                <option value="E">Empréstimo</option>
                                <option value="D">Doação</option>
                                <option value="R">Devolução</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroStatusEntrada" class="mr-2">
                                <label class="mb-0" for="chkFiltroStatusEntrada">Filtrar por Status</label>
                            </div>
                            <select id="filtroStatusEntrada" class="form-control form-control-sm" disabled>
                                <option value="">Selecione</option>
                                <option value="SALVO">Salvo</option>
                                <option value="CONSOLIDADO">Consolidado</option>
                                <option value="CANCELADO">Cancelado</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row mb-3">
                        <div class="form-group col-md-4">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroFornecedorEntrada" class="mr-2">
                                <label class="mb-0" for="chkFiltroFornecedorEntrada">Filtrar por Fornecedor</label>
                            </div>
                            <input type="text" id="filtroFornecedorEntrada" class="form-control form-control-sm" placeholder="Nome do fornecedor" disabled>
                        </div>
                        <div class="form-group col-md-5">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroDocumentoEntrada" class="mr-2">
                                <label class="mb-0" for="chkFiltroDocumentoEntrada">Filtrar por Nº Documento</label>
                            </div>
                            <input type="text" id="filtroDocumentoEntrada" class="form-control form-control-sm" placeholder="Número do documento" disabled>
                        </div>
                        <div class="form-group col-md-3 d-flex align-items-end">
                            <button type="button" id="btnBuscarEntradas" class="btn btn-primary btn-sm btn-block">Buscar</button>
                        </div>
                    </div>

                    <table class="table table-bordered table-sm table-hover">
                        <thead>
                            <tr>
                                <th>Código / Documento / Fornecedor</th>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Status</th>
                                <th>Unidade</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="listaEntradas"></tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoEntrada" style="display:none;">
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="btnEntradaAnterior">&larr;</button>
                            <span id="paginasEntrada" class="mx-2"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnEntradaProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnEntradaUltima">Ultima</button>
                    </div>
                    <div class="small text-muted mt-1" id="infoPaginacaoEntrada">Pagina 0 de 0</div>
                </div>
                <div class="modal-footer d-flex justify-content-start">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarFornecedor" tabindex="-1" aria-labelledby="modalPesquisarFornecedorLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarFornecedorLabel">Buscar Fornecedor</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarNomeFornecedor">Nome do Fornecedor</label>
                        <input type="text" class="form-control" id="buscarNomeFornecedor" placeholder="Digite o nome para buscar">
                    </div>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>Código</th>
                                    <th>Nome</th>
                                    <th>CNPJ</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody id="tabelaFornecedores"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" aria-labelledby="modalPesquisarProdutoLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarProdutoLabel">Buscar Produto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarNomeProduto">Nome do Produto</label>
                        <input type="text" class="form-control" id="buscarNomeProduto" name="buscarNomeProduto" placeholder="Digite o nome do produto para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nome</th>
                                <th>Unidade</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaProdutos"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const CD_UNIDADE_LOGADA = '<?php echo $cd_unidade; ?>';
        const CD_USUARIO_LOGADO = '<?php echo $cd_usuario; ?>';
        const BACKEND_URL = 'entrada_produto.php';
        const BACKEND_FORNECEDOR_URL = 'cadastro_fornecedor.php';
        let produtoControlaLote = false;
        let paginaEntradaAtual = 0;
        let totalPaginasEntrada = 0;
        const limiteEntrada = 10;

        function debug_log(message, type = 'log') {
            const timestamp = new Date().toISOString();
            console[type in console ? type : 'log'](`[${timestamp}] FE - ${message}`);
        }

        // Função para calcular valor total da nota
        function atualizarValorTotalNota() {
            let totalNota = 0;
            $('#itensEntrada tr').each(function () {
                const valorTotalItem = parseFloat($(this).find('td.vl-total').text());
                if (!isNaN(valorTotalItem)) totalNota += valorTotalItem;
            });
            $('#valor_total_nota').val('R$ ' + totalNota.toFixed(2).replace('.', ','));
        }

        // NOVA FUNÇÃO: BUSCAR PREÇO SUGERIDO
        function buscarSugestaoPreco(cd_produto) {
            const tp = $('#tp_entrada').val();
            // Se for FISCAL (F), não busca. Limpa para digitação manual.
            if (tp === 'F') {
                $('#vl_unitario').val('').attr('placeholder', 'Digite o Valor');
                return;
            }

            $.getJSON(BACKEND_URL, { action: 'buscar_ultimo_valor', CD_PRODUTO: cd_produto }, function(res) {
                if (res.valor && res.valor > 0) {
                    $('#vl_unitario').val(res.valor);
                    const Toast = Swal.mixin({toast: true, position: 'top-end', showConfirmButton: false, timer: 3000});
                    Toast.fire({icon: 'success', title: 'Preço sugerido via: ' + res.origem});
                } else {
                    // Hint/Aviso sem limpar a tela
                    Swal.fire({
                        icon: 'info',
                        title: 'Atenção',
                        text: 'Histórico de preço não encontrado. Favor informar o valor unitário manualmente.',
                        timer: 4000
                    });
                    $('#vl_unitario').val('');
                }
            });
        }

        function bloquearFormularioEntrada(status) {
            $('#tp_entrada, #nr_documento, #pesquisarFornecedor, #observacao, #cd_produto, #quantidade, #vl_unitario, #pesquisarProduto, #adicionarItem, #btnSalvarEntrada').prop('disabled', true).addClass('disabled-field');
            $('#lote, #validade').prop('disabled', true).addClass('disabled-field');
            $('#itensEntrada .remover-item').prop('disabled', true).addClass('disabled-field').hide();
            $('#btnImprimir').prop('disabled', false).removeClass('disabled-field');
            $('table.table-bordered thead #acoesHeader').hide();

            // Exibir badge de status
            const badge = $('#badgeStatus, #badgeStatusBottom');
            badge.removeClass('badge-warning badge-success badge-danger badge-secondary');
            if (status === 'CONSOLIDADO') {
                badge.addClass('badge-success').text('CONSOLIDADO');
                $('#btnConsolidar').hide();
                $('#btnDesconsolidar').show();
                $('#btnCancelarEntrada').show();
            } else if (status === 'CANCELADO') {
                badge.addClass('badge-danger').text('CANCELADO');
                $('#btnConsolidar, #btnDesconsolidar, #btnCancelarEntrada').hide();
            } else {
                // SALVO mas não consolidado
                badge.addClass('badge-warning').text('SALVO');
                $('#btnConsolidar').show();
                $('#btnDesconsolidar').hide();
                $('#btnCancelarEntrada').show();
            }
        }

        function habilitarFormularioEntrada() {
            $('#tp_entrada, #pesquisarEntrada, #nr_documento, #pesquisarFornecedor, #observacao, #cd_produto, #quantidade, #vl_unitario, #pesquisarProduto, #adicionarItem, #btnSalvarEntrada').prop('disabled', false).removeClass('disabled-field');
            $('#itensEntrada .remover-item').prop('disabled', false).removeClass('disabled-field').show();
            $('table.table-bordered thead #acoesHeader').show();
        }

        function carregarEntrada(cd_ent_pro) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar_entrada', cd_ent_pro: cd_ent_pro },
                success: function (response) {
                    try {
                        var json = JSON.parse(response);
                        if (json.error) { Swal.fire('Erro', json.error, 'error'); return; }

                        var e = json.entrada;
                        var status = e.STATUS || 'SALVO';
                        $('#cd_ent_pro').val(e.CD_ENT_PRO);
                        $('#dt_entrada').val(e.DT_ENTRADA.substring(0, 10).split('-').reverse().join('/'));
                        $('#tp_entrada').val(e.TP_ENTRADA);
                        $('#cd_unidade').val(e.CD_UNIDADE);
                        $('#descricao_unidade').val(e.nome_unidade);
                        $('#nr_documento').val(e.NR_DOCUMENTO);
                        $('#cd_fornecedor').val(e.CD_FORNECEDOR);
                        $('#nome_fornecedor').val(e.nome_fornecedor);
                        $('#observacao').val(e.OBSERVACAO);

                        var tabela = $('#itensEntrada').empty();
                        var permitirRemover = (status === 'SALVO');
                        json.itens.forEach(function (i) {
                            const total = (parseFloat(i.QUANTIDADE) * parseFloat(i.VL_UNITARIO || 0)).toFixed(2);
                            const acaoItem = permitirRemover
                                ? '<button type="button" class="btn btn-danger btn-sm remover-item">Remover</button>'
                                : '';
                            tabela.append(`
                                <tr>
                                    <td>${i.CD_PRODUTO}</td>
                                    <td>${i.descricao_produto}</td>
                                    <td>${i.UNI_CON}</td>
                                    <td>${i.IDENTIFICADOR_LOTE || ''}</td>
                                    <td>${i.DT_VALIDADE ? i.DT_VALIDADE.split('-').reverse().join('/') : ''}</td>
                                    <td>${i.QUANTIDADE}</td>
                                    <td class="vl-unitario">${i.VL_UNITARIO}</td>
                                    <td class="vl-total">${total}</td>
                                    <td>${acaoItem}</td>
                                </tr>`);
                        });
                        atualizarValorTotalNota();

                        if (status === 'SALVO') {
                            // Permite reedição quando apenas salvo (não consolidado)
                            $('#formTitle').text('Entrada de Produtos (Edição)');
                            habilitarFormularioEntrada();
                            const badge = $('#badgeStatus, #badgeStatusBottom');
                            badge.removeClass('badge-warning badge-success badge-danger badge-secondary');
                            badge.addClass('badge-warning').text('SALVO');
                            $('#btnConsolidar').show();
                            $('#btnDesconsolidar').hide();
                            $('#btnCancelarEntrada').show();
                            $('#btnSalvarEntrada').prop('disabled', false).removeClass('disabled-field');
                        } else {
                            $('#formTitle').text('Entrada de Produtos (Visualização)');
                            bloquearFormularioEntrada(status);
                        }
                    } catch (err) { Swal.fire('Erro', 'Falha ao processar dados.', 'error'); }
                }
            });
        }

        function resetarFormulario() {
            var today = new Date();
            var fmt = ('0' + today.getDate()).slice(-2) + '/' + ('0' + (today.getMonth() + 1)).slice(-2) + '/' + today.getFullYear();
            $('#formEntrada')[0].reset();
            $('#itensEntrada').empty();
            $('#formTitle').text('Entrada de Produtos');
            $('#cd_unidade').val(CD_UNIDADE_LOGADA);
            $('#dt_entrada').val(fmt);
            $('#cd_ent_pro').val('');
            habilitarFormularioEntrada();
            $('#lote, #validade, #btnImprimir').prop('disabled', true).val('');
            $('#badgeStatus, #badgeStatusBottom').removeClass('badge-warning badge-success badge-danger badge-secondary').text('');
            $('#btnConsolidar, #btnDesconsolidar, #btnCancelarEntrada').hide();
            $('#tp_entrada').trigger('change');
            atualizarValorTotalNota();
        }

        window.abrirModalFornecedor = function() {
            $('#buscarNomeFornecedor').val(''); $('#tabelaFornecedores').empty(); $('#modalPesquisarFornecedor').modal('show');
            setTimeout(() => $('#buscarNomeFornecedor').focus(), 500);
        };

        window.selecionarFornecedor = function(id, nome) {
            $('#cd_fornecedor').val(id); $('#nome_fornecedor').val(nome); $('#modalPesquisarFornecedor').modal('hide');
        };

        $(document).ready(function() {
            resetarFormulario();
            $('#novaEntrada').click(resetarFormulario);

            function formatarDataISO(data) {
                return data.toISOString().split('T')[0];
            }

            function preCarregarPeriodoEntrada() {
                const hoje = new Date();
                const primeiroDiaMes = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
                $('#filtroDataInicio').val(formatarDataISO(primeiroDiaMes));
                $('#filtroDataFim').val(formatarDataISO(hoje));
            }

            function atualizarEstadoFiltrosEntrada() {
                $('#filtroDataInicio, #filtroDataFim').prop('disabled', !$('#chkFiltroDataEntrada').is(':checked'));
                $('#filtroTipoEntrada').prop('disabled', !$('#chkFiltroTipoEntrada').is(':checked'));
                $('#filtroStatusEntrada').prop('disabled', !$('#chkFiltroStatusEntrada').is(':checked'));
                $('#filtroFornecedorEntrada').prop('disabled', !$('#chkFiltroFornecedorEntrada').is(':checked'));
                $('#filtroDocumentoEntrada').prop('disabled', !$('#chkFiltroDocumentoEntrada').is(':checked'));
            }

            function obterFiltrosEntrada() {
                return {
                    usarFiltroData: $('#chkFiltroDataEntrada').is(':checked'),
                    usarFiltroTipo: $('#chkFiltroTipoEntrada').is(':checked'),
                    usarFiltroStatus: $('#chkFiltroStatusEntrada').is(':checked'),
                    usarFiltroFornecedor: $('#chkFiltroFornecedorEntrada').is(':checked'),
                    usarFiltroDocumento: $('#chkFiltroDocumentoEntrada').is(':checked'),
                    dataInicio: $('#filtroDataInicio').val(),
                    dataFim: $('#filtroDataFim').val(),
                    tipoEntrada: $('#filtroTipoEntrada').val(),
                    statusEntrada: $('#filtroStatusEntrada').val(),
                    fornecedor: ($('#filtroFornecedorEntrada').val() || '').trim(),
                    documento: ($('#filtroDocumentoEntrada').val() || '').trim()
                };
            }

            function renderPaginacaoEntrada() {
                const container = $('#paginasEntrada');
                container.empty();

                if (totalPaginasEntrada <= 1) {
                    $('#paginacaoEntrada').hide();
                    return;
                }

                $('#paginacaoEntrada').show();

                const inicio = Math.max(0, paginaEntradaAtual - 2);
                const fim = Math.min(totalPaginasEntrada - 1, inicio + 4);

                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaEntradaAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-entrada" data-pagina="${i}">${i + 1}</button>`);
                }

                $('#btnEntradaAnterior').prop('disabled', paginaEntradaAtual === 0);
                $('#btnEntradaProxima').prop('disabled', paginaEntradaAtual >= totalPaginasEntrada - 1);
                $('#btnEntradaUltima').prop('disabled', paginaEntradaAtual >= totalPaginasEntrada - 1);
            }

            function carregarEntradasPaginadas(pagina) {
                const filtros = obterFiltrosEntrada();

                if (filtros.usarFiltroData && (!filtros.dataInicio || !filtros.dataFim)) {
                    return Swal.fire('Aviso', 'Preencha as datas de início e fim.', 'warning');
                }
                if (filtros.usarFiltroTipo && !filtros.tipoEntrada) {
                    return Swal.fire('Aviso', 'Selecione o tipo para filtrar.', 'warning');
                }
                if (filtros.usarFiltroStatus && !filtros.statusEntrada) {
                    return Swal.fire('Aviso', 'Selecione o status para filtrar.', 'warning');
                }
                if (filtros.usarFiltroFornecedor && !filtros.fornecedor) {
                    return Swal.fire('Aviso', 'Informe o fornecedor para filtrar.', 'warning');
                }
                if (filtros.usarFiltroDocumento && !filtros.documento) {
                    return Swal.fire('Aviso', 'Informe o número do documento para filtrar.', 'warning');
                }

                $.ajax({
                    url: BACKEND_URL,
                    method: 'GET',
                    dataType: 'json',
                    data: {
                        action: 'listar_entradas_paginadas',
                        page: pagina + 1,
                        limit: limiteEntrada,
                        usar_filtro_data: filtros.usarFiltroData ? 'S' : 'N',
                        date_from: filtros.dataInicio,
                        date_to: filtros.dataFim,
                        usar_filtro_tipo: filtros.usarFiltroTipo ? 'S' : 'N',
                        tp_entrada_filter: filtros.tipoEntrada,
                        usar_filtro_status: filtros.usarFiltroStatus ? 'S' : 'N',
                        status_filter: filtros.statusEntrada,
                        usar_filtro_fornecedor: filtros.usarFiltroFornecedor ? 'S' : 'N',
                        fornecedor_filter: filtros.fornecedor,
                        usar_filtro_documento: filtros.usarFiltroDocumento ? 'S' : 'N',
                        documento_filter: filtros.documento
                    },
                    success: function (res) {
                        $('#listaEntradas').empty();
                        const entradas = res.rows || [];

                        if (!entradas.length) {
                            $('#listaEntradas').append('<tr><td colspan="6">Nenhuma entrada encontrada.</td></tr>');
                        }

                        entradas.forEach(e => {
                            const documento = e.nr_documento ? e.nr_documento : 'Sem documento';
                            const fornecedorNome = e.nome_fornecedor ? e.nome_fornecedor : 'Sem fornecedor';
                            const fornecedorCodigo = e.cd_fornecedor ? e.cd_fornecedor : '-';
                            const codigoComposto = `${e.codigo} | Doc: ${documento} | Forn: ${fornecedorCodigo} - ${fornecedorNome}`;
                            const statusClass = e.status === 'CONSOLIDADO' ? 'badge-success' : (e.status === 'CANCELADO' ? 'badge-danger' : 'badge-warning');
                            const statusBadge = `<span class="badge ${statusClass}">${e.status}</span>`;

                            $('#listaEntradas').append(`<tr><td>${codigoComposto}</td><td>${e.data_entrada}</td><td>${e.tipo_entrada_desc}</td><td>${statusBadge}</td><td>${e.descricao_unidade}</td><td><button type="button" class="btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-entrada" data-codigo="${e.codigo}"><span class="icone-selecao" aria-hidden="true">&#10003;</span><span>Selecionar</span></button></td></tr>`);
                        });

                        paginaEntradaAtual = Number(res.pagina || 0);
                        totalPaginasEntrada = Number(res.totalPaginas || 0);
                        const paginaAtualVisual = totalPaginasEntrada > 0 ? (paginaEntradaAtual + 1) : 0;
                        $('#infoPaginacaoEntrada').text(`Pagina ${paginaAtualVisual} de ${totalPaginasEntrada}`);
                        renderPaginacaoEntrada();
                    },
                    error: function () {
                        $('#listaEntradas').html('<tr><td colspan="6">Erro ao buscar entradas.</td></tr>');
                        $('#paginacaoEntrada').hide();
                        $('#infoPaginacaoEntrada').text('Pagina 0 de 0');
                    }
                });
            }

            preCarregarPeriodoEntrada();
            atualizarEstadoFiltrosEntrada();
            $('#chkFiltroDataEntrada, #chkFiltroTipoEntrada, #chkFiltroStatusEntrada, #chkFiltroFornecedorEntrada, #chkFiltroDocumentoEntrada').on('change', atualizarEstadoFiltrosEntrada);

            $('#tp_entrada').change(function() {
                const t = $(this).val();
                if (t === 'F') { $('#req_doc, #req_forn').show(); $('#nr_documento').prop('required', true); }
                else { $('#req_doc, #req_forn').hide(); $('#nr_documento').prop('required', false); }
                // Se mudar o tipo com produto já preenchido, revalida o preço
                if($('#cd_produto').val()) buscarSugestaoPreco($('#cd_produto').val());
            });

            $('#buscarNomeFornecedor').on('keyup', function() {
                var n = $(this).val(); if (n.length < 3) return;
                $.getJSON(BACKEND_FORNECEDOR_URL, { action: 'buscar_lista', nome: n }, function(data) {
                    var t = $('#tabelaFornecedores').empty();
                    data.forEach(f => t.append(`<tr><td>${f.CD_FORNECEDOR}</td><td>${f.NOME}</td><td>${f.CNPJ}</td><td><button class="btn btn-primary btn-sm" onclick="selecionarFornecedor(${f.CD_FORNECEDOR},'${f.NOME}')">OK</button></td></tr>`));
                });
            });

            $('#adicionarItem').click(function() {
                var cd = $('#cd_produto').val(), ds = $('#descricao_produto').val(), un = $('#uni_con').val();
                var qt = $('#quantidade').val(), vl = $('#vl_unitario').val(), lt = $('#lote').val(), vd = $('#validade').val();

                if (!cd || !qt || qt <= 0 || !vl || vl < 0) {
                    Swal.fire('Aviso', 'Produto, Quantidade e Valor Unitário são obrigatórios.', 'warning');
                    return;
                }
                if (produtoControlaLote && (!lt || !vd)) {
                    Swal.fire('Aviso', 'Lote e Validade são obrigatórios para este produto.', 'warning');
                    return;
                }

                var total = (parseFloat(qt) * parseFloat(vl)).toFixed(2);
                var row = `<tr>
                    <td>${cd}</td><td>${ds}</td><td>${un}</td><td>${lt}</td><td>${vd ? vd.split('-').reverse().join('/') : ''}</td>
                    <td>${qt}</td><td class="vl-unitario">${vl}</td><td class="vl-total">${total}</td>
                    <td><button type="button" class="btn btn-danger btn-sm remover-item">Remover</button></td>
                </tr>`;
                $('#itensEntrada').append(row);
                atualizarValorTotalNota();
                $('#cd_produto, #descricao_produto, #uni_con, #quantidade, #lote, #validade, #vl_unitario').val('');
                $('#lote, #validade').prop('disabled', true);
                $('#cd_produto').focus();
            });

            // allow pressing Enter on item-related fields to add the item
            $('#lote, #validade, #quantidade, #vl_unitario').on('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#adicionarItem').click();
                }
            });

            $('#itensEntrada').on('click', '.remover-item', function() { $(this).closest('tr').remove(); atualizarValorTotalNota(); });

            $('#cd_produto').on('keydown', function(e) {
                if (e.key === 'Enter' || e.key === 'Tab') {
                    e.preventDefault();
                    var cd = $(this).val();
                    if (cd) {
                        $.getJSON(BACKEND_URL, { action: 'buscar_produto_por_codigo', cd_produto: cd }, function(p) {
                            if (p.error) { Swal.fire('Erro', 'Produto não encontrado', 'error'); }
                            else {
                                $('#descricao_produto').val(p.NOME); $('#uni_con').val(p.UNI_CON);
                                produtoControlaLote = (p.SN_LOTE_VAL === 'S');
                                $('#lote, #validade').prop('disabled', !produtoControlaLote);
                                buscarSugestaoPreco(p.CD_PRODUTO);
                                produtoControlaLote ? $('#lote').focus() : $('#quantidade').focus();
                            }
                        });
                    }
                }
            });

            $('#listaEntradas').on('click', '.btn-selecionar-entrada', function () {
                carregarEntrada($(this).data('codigo'));
                $('#modalPesquisarEntrada').modal('hide');
            });

            $('#modalPesquisarEntrada').on('shown.bs.modal', function () {
                paginaEntradaAtual = 0;
                carregarEntradasPaginadas(0);
            });
            $('#btnBuscarEntradas').click(() => {
                paginaEntradaAtual = 0;
                carregarEntradasPaginadas(0);
            });

            $('#btnEntradaAnterior').on('click', function() {
                if (paginaEntradaAtual > 0) carregarEntradasPaginadas(paginaEntradaAtual - 1);
            });
            $('#btnEntradaProxima').on('click', function() {
                if (paginaEntradaAtual < totalPaginasEntrada - 1) carregarEntradasPaginadas(paginaEntradaAtual + 1);
            });
            $('#btnEntradaUltima').on('click', function() {
                if (totalPaginasEntrada > 0) carregarEntradasPaginadas(totalPaginasEntrada - 1);
            });
            $('#paginasEntrada').on('click', '.btn-pagina-entrada', function() {
                const pagina = Number($(this).data('pagina'));
                carregarEntradasPaginadas(pagina);
            });

            $('#tabelaProdutos').on('click', '.btn-selecionar-produto', function() {
                const btn = $(this);
                const codigo = btn.data('codigo');
                $('#cd_produto').val(codigo);
                $('#descricao_produto').val(btn.data('nome'));
                $('#uni_con').val(btn.data('unidade'));
                produtoControlaLote = (btn.data('sn-lote') === 'S');
                $('#lote, #validade').prop('disabled', !produtoControlaLote);
                buscarSugestaoPreco(codigo);
                $('#modalPesquisarProduto').modal('hide');
                $('#quantidade').focus();
            });

            $('#buscarNomeProduto').on('input', function() {
                var n = $(this).val(); if (n.length < 3) return;
                $.get(BACKEND_URL, { action: 'buscar_produto', nome: n }, d => $('#tabelaProdutos').html(d));
            });

            $('#formEntrada').on('submit', function (e) {
                e.preventDefault();
                var itens = [];
                $('#itensEntrada tr').each(function () {
                    itens.push({
                        codigo: $(this).find('td:eq(0)').text(), unidade: $(this).find('td:eq(2)').text(),
                        lote: $(this).find('td:eq(3)').text(), validade: $(this).find('td:eq(4)').text().split('/').reverse().join('-'),
                        quantidade: $(this).find('td:eq(5)').text(), vl_unitario: $(this).find('td:eq(6)').text()
                    });
                });

                if (!itens.length) { Swal.fire('Erro', 'Adicione itens à entrada.', 'error'); return; }

                $.post(BACKEND_URL, {
                    acao: 'salvar_entrada', itens: JSON.stringify(itens), tp_entrada: $('#tp_entrada').val(),
                    dt_entrada: $('#dt_entrada').val(), cd_usuario: CD_USUARIO_LOGADO, nr_documento: $('#nr_documento').val(),
                    cd_fornecedor: $('#cd_fornecedor').val(), observacao: $('#observacao').val(),
                    cd_ent_pro: $('#cd_ent_pro').val()
                }, function (r) {
                    var res = JSON.parse(r);
                    if (res.success) {
                        Swal.fire('Sucesso', 'Entrada ' + res.cd_ent_pro + ' salva.', 'success');
                        $('#cd_ent_pro').val(res.cd_ent_pro);
                        // Manter formulário editável (status SALVO)
                        const badge = $('#badgeStatus, #badgeStatusBottom');
                        badge.removeClass('badge-warning badge-success badge-danger badge-secondary');
                        badge.addClass('badge-warning').text('SALVO');
                        $('#btnConsolidar').show();
                        $('#btnDesconsolidar').hide();
                        $('#btnCancelarEntrada').show();
                        $('#formTitle').text('Entrada de Produtos (Edição)');
                    } else { Swal.fire('Erro', res.error, 'error'); }
                });
            });

            $('#btnImprimir').click(() => {
                var id = $('#cd_ent_pro').val();
                if (id) window.open('../relatorios/r_entrada_produto.php?id=' + id, '_blank');
            });

            $('#btnConsolidar').click(function() {
                var id = $('#cd_ent_pro').val();
                if (!id) { Swal.fire('Aviso', 'Nenhuma entrada carregada.', 'warning'); return; }
                Swal.fire({
                    title: 'Consolidar Entrada?',
                    text: 'O saldo será gerado no estoque. Essa ação não poderá ser desfeita sem desconsolidar.',
                    icon: 'question', showCancelButton: true,
                    confirmButtonText: 'Sim, Consolidar', cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.post(BACKEND_URL, { acao: 'consolidar_entrada', cd_ent_pro: id, cd_usuario: CD_USUARIO_LOGADO }, function(r) {
                        var res = JSON.parse(r);
                        if (res.success) {
                            Swal.fire('Sucesso', 'Entrada consolidada! Saldo gerado no estoque.', 'success');
                            bloquearFormularioEntrada('CONSOLIDADO');
                            $('#formTitle').text('Entrada de Produtos (Visualização)');
                        } else { Swal.fire('Erro', res.error, 'error'); }
                    });
                });
            });

            $('#btnDesconsolidar').click(function() {
                var id = $('#cd_ent_pro').val();
                if (!id) { Swal.fire('Aviso', 'Nenhuma entrada carregada.', 'warning'); return; }
                Swal.fire({
                    title: 'Desconsolidar Entrada?',
                    text: 'O saldo gerado será revertido no estoque. A entrada voltará ao status SALVO e poderá ser editada.',
                    icon: 'warning', showCancelButton: true,
                    confirmButtonText: 'Sim, Desconsolidar', cancelButtonText: 'Cancelar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.post(BACKEND_URL, { acao: 'desconsolidar_entrada', cd_ent_pro: id, cd_usuario: CD_USUARIO_LOGADO }, function(r) {
                        var res = JSON.parse(r);
                        if (res.success) {
                            Swal.fire('Sucesso', 'Entrada desconsolidada. Saldo revertido.', 'success');
                            // Volta para status SALVO editável
                            habilitarFormularioEntrada();
                            const badge = $('#badgeStatus, #badgeStatusBottom');
                            badge.removeClass('badge-warning badge-success badge-danger badge-secondary');
                            badge.addClass('badge-warning').text('SALVO');
                            $('#btnConsolidar').show();
                            $('#btnDesconsolidar').hide();
                            $('#btnCancelarEntrada').show();
                            $('#formTitle').text('Entrada de Produtos (Edição)');
                            $('#btnImprimir').prop('disabled', false);
                        } else { Swal.fire('Erro', res.error, 'error'); }
                    });
                });
            });

            $('#btnCancelarEntrada').click(function() {
                var id = $('#cd_ent_pro').val();
                if (!id) { Swal.fire('Aviso', 'Nenhuma entrada carregada.', 'warning'); return; }
                Swal.fire({
                    title: 'Cancelar Entrada?',
                    text: 'O saldo será revertido (se consolidado). Essa ação é irreversível.',
                    icon: 'warning', showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Sim, Cancelar Entrada', cancelButtonText: 'Voltar'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.post(BACKEND_URL, { acao: 'cancelar_entrada', cd_ent_pro: id, cd_usuario: CD_USUARIO_LOGADO }, function(r) {
                        var res = JSON.parse(r);
                        if (res.success) {
                            Swal.fire('Cancelada', 'Entrada cancelada com sucesso.', 'success');
                            bloquearFormularioEntrada('CANCELADO');
                            $('#formTitle').text('Entrada de Produtos (Visualização)');
                        } else { Swal.fire('Erro', res.error, 'error'); }
                    });
                });
            });

            $('#formEntrada').on('keypress', e => { if (e.key === 'Enter' && e.target.type !== 'submit') e.preventDefault(); });
        });
    </script>
</body>
</html>