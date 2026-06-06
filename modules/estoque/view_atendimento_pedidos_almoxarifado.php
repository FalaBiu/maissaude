<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';
verificaAcesso(['A', 'D']);

$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_sessao = $_SESSION['cd_unidade'] ?? '';

$stmt_unidades = $pdo->query("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE ORDER BY DESCRICAO ASC");
$unidades = $stmt_unidades ? $stmt_unidades->fetchAll(PDO::FETCH_ASSOC) : [];

$descricao_unidade_atendimento = '';
if ($cd_unidade_sessao !== '') {
    $stmt_unidade_logada = $pdo->prepare("SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?");
    $stmt_unidade_logada->execute([$cd_unidade_sessao]);
    $descricao_unidade_atendimento = (string)($stmt_unidade_logada->fetchColumn() ?: '');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atendimento de Pedidos ao Almoxarifado</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <style>
        .status-solicitado { background-color: #fff3cd; color: #856404; font-weight: bold; }
        .status-atendido { background-color: #d4edda; color: #155724; font-weight: bold; }
        .status-consolidado { background-color: #cce5ff; color: #004085; font-weight: bold; }
        .autocomplete-wrap { position: relative; }
        .autocomplete-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 1060;
            background: #fff;
            border: 1px solid #ced4da;
            border-top: 0;
            max-height: 220px;
            overflow-y: auto;
            display: none;
        }
        .autocomplete-item {
            padding: 0.45rem 0.65rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
            font-size: 0.875rem;
        }
        .autocomplete-item:hover { background: #f8f9fa; }
    </style>
</head>
<body>
<div class="container mt-4">
    <h2>Atendimento de Pedidos ao Almoxarifado</h2>
    <div class="alert alert-info py-2 mt-3 mb-0">
        Atendendo pedidos do estoque logado:
        <strong><?php echo htmlspecialchars((string)$cd_unidade_sessao . ' - ' . $descricao_unidade_atendimento, ENT_QUOTES, 'UTF-8'); ?></strong>
    </div>

    <div class="card mt-4">
        <div class="card-header">Filtros</div>
        <div class="card-body">
            <form id="filtroForm">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-2"><label>Data Inicial</label><input type="date" id="data_inicial" class="form-control" required></div>
                    <div class="form-group col-md-2"><label>Data Final</label><input type="date" id="data_final" class="form-control" required></div>
                    <div class="form-group col-md-3"><label>Unidade Solicitante</label>
                        <select class="form-control" id="filtro_unidade">
                            <option value="">Todas</option>
                            <?php foreach ($unidades as $u): ?>
                                <option value="<?php echo htmlspecialchars($u['CD_UNIDADE']); ?>">
                                    <?php echo htmlspecialchars($u['CD_UNIDADE'] . ' - ' . $u['DESCRICAO']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2"><label>Status</label>
                        <select class="form-control" id="filtro_status">
                            <option value="">Todos</option>
                            <option value="SOLICITADO">Solicitado</option>
                            <option value="ATENDIDO">Atendido</option>
                            <option value="CONSOLIDADO">Consolidado</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <button class="btn btn-primary" type="submit">Buscar</button>
                        <button class="btn btn-outline-secondary" type="button" id="btnImprimirBusca">Imprimir</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="mt-4">
        <h4>Solicitações</h4>
        <div style="max-height: 500px; overflow-y: auto;">
            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Código</th>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Solicitante</th>
                        <th>Observações</th>
                        <th>Status</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody id="tabelaSolicitacoes"><tr><td colspan="7" class="text-center">Use o filtro para carregar solicitações.</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="atenderModal" tabindex="-1">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="atenderModalLabel">Atender Pedido Nº <span id="modalSolicitacaoId"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <h6>Solicitante: <span id="modalSolicitanteNome"></span></h6>
                <div class="card mb-3" id="cardAdicionarItemModal">
                    <div class="card-header py-2"><strong>Adicionar Item no Atendimento</strong></div>
                    <div class="card-body py-2">
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-4 mb-2">
                                <label class="mb-1">Produto</label>
                                <div class="autocomplete-wrap">
                                    <input type="text" class="form-control form-control-sm" id="novo_item_produto_nome" placeholder="Digite código ou nome do produto..." autocomplete="off">
                                    <input type="hidden" id="novo_item_cd_produto">
                                    <input type="hidden" id="novo_item_sn_lote">
                                    <div class="autocomplete-results" id="autocomplete_produtos"></div>
                                </div>
                            </div>
                            <div class="form-group col-md-1 mb-2">
                                <label class="mb-1">Unid.</label>
                                <input type="text" class="form-control form-control-sm" id="novo_item_unidade" readonly>
                            </div>
                            <div class="form-group col-md-4 mb-2">
                                <label class="mb-1">Lote Disponível</label>
                                <select class="form-control form-control-sm" id="novo_item_lote"></select>
                            </div>
                            <div class="form-group col-md-2 mb-2">
                                <label class="mb-1">Qt. Atendida</label>
                                <input type="number" min="0" step="1" class="form-control form-control-sm" id="novo_item_qt">
                            </div>
                            <div class="form-group col-md-1 mb-2">
                                <button type="button" class="btn btn-success btn-sm btn-block" id="btnAdicionarItemModal">+</button>
                            </div>
                        </div>
                    </div>
                </div>
                <form id="formAtendimentoItens">
                    <input type="hidden" id="cd_solicitacao_atender" name="cd_solicitacao">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th>Cód. Produto</th>
                                <th>Descrição</th>
                                <th>Unidade</th>
                                <th>Qt. Solicitada</th>
                                <th>Lote Disponível</th>
                                <th>Qt. Atendida</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaItensAtendimento"></tbody>
                    </table>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnAcaoModal">Salvar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const BACKEND_URL = 'atendimento_pedidos_almoxarifado.php';
const CD_UNIDADE_ESTOQUE = <?php echo json_encode((string)$cd_unidade_sessao); ?>;
let ultimoResultadoAutocomplete = [];

function toIntDisplay(valor) {
    const n = parseInt(valor, 10);
    return Number.isNaN(n) ? 0 : n;
}

function limparNovoItemModal() {
    $('#novo_item_produto_nome').val('');
    $('#novo_item_cd_produto').val('');
    $('#novo_item_sn_lote').val('');
    $('#novo_item_unidade').val('');
    $('#novo_item_lote').html('');
    $('#novo_item_qt').val('');
    $('#autocomplete_produtos').hide().empty();
    ultimoResultadoAutocomplete = [];
}

function buscarProdutosAutocomplete(termo) {
    $.get(BACKEND_URL, { action: 'buscar_produto_atendimento', termo: termo }, function(produtos) {
        ultimoResultadoAutocomplete = Array.isArray(produtos) ? produtos : [];
        const box = $('#autocomplete_produtos');
        box.empty();

        if (!ultimoResultadoAutocomplete.length) {
            box.hide();
            return;
        }

        ultimoResultadoAutocomplete.forEach(function(p, idx) {
            const nomeSeguro = $('<div>').text(p.NOME || '').html();
            box.append(`<div class="autocomplete-item" data-idx="${idx}"><strong>${p.CD_PRODUTO}</strong> - ${nomeSeguro}</div>`);
        });
        box.show();
    }, 'json');
}

function selecionarProdutoAutocomplete(produto) {
    if (!produto) return;
    $('#novo_item_produto_nome').val(`${produto.CD_PRODUTO} - ${produto.NOME}`);
    $('#novo_item_cd_produto').val(produto.CD_PRODUTO);
    $('#novo_item_sn_lote').val(produto.SN_LOTE_VAL || 'N');
    $('#novo_item_unidade').val(produto.UNI_CON || '');
    $('#autocomplete_produtos').hide().empty();

    if ((produto.SN_LOTE_VAL || 'N') === 'S') {
        carregarLotesProduto(produto.CD_PRODUTO, 'novo_item_lote', '', false);
        $('#novo_item_lote').prop('disabled', false);
    } else {
        carregarSaldoTotalProduto(produto.CD_PRODUTO, 'novo_item_lote', false);
    }
}

function carregarLotesProduto(cdProduto, selectId, loteSelecionado, readonly) {
    const select = $('#' + selectId);
    select.html('<option value="">Carregando...</option>');
    $.get(BACKEND_URL, { action: 'buscar_lotes_produto', cd_produto: cdProduto, cd_lote_atual: loteSelecionado || '' }, function(res) {
        let options = '<option value="">Selecione...</option>';
        if (Array.isArray(res) && res.length > 0) {
            res.forEach(function(l) {
                const selected = String(l.CD_LOTE) === String(loteSelecionado) ? 'selected' : '';
                const validade = l.VALIDADE ? ` - Val: ${l.VALIDADE}` : '';
                options += `<option value="${l.CD_LOTE}" data-saldo="${l.SALDO}" ${selected}>Lote: ${l.IDENTIFICADOR_LOTE}${validade} (Saldo: ${l.SALDO})</option>`;
            });
        } else {
            options = '<option value="">Nenhum lote disponível</option>';
        }
        select.html(options).prop('disabled', !!readonly);
    }, 'json');
}

function carregarSaldoTotalProduto(cdProduto, selectId, readonly) {
    const select = $('#' + selectId);
    select.html('<option value="">Carregando saldo...</option>');
    $.get(BACKEND_URL, { action: 'saldo_total_produto', cd_produto: cdProduto }, function(resp) {
        const saldo = parseFloat(resp.SALDO || 0);
        select.html(`<option value="null" data-saldo="${saldo}" selected>SEM LOTE (Saldo: ${saldo})</option>`);
        select.prop('disabled', true);
    }, 'json');
}

function abrirModalAcao(id, solicitanteNome, mode = 'atender') {
    const modal = $('#atenderModal');
    const isConsolidar = mode === 'consolidar';
    const isVer = mode === 'ver';
    const titulo = isVer ? 'Visualizar Pedido Consolidado' : (isConsolidar ? 'Consolidar Pedido' : 'Atender Pedido');
    const btnText = isConsolidar ? 'Consolidar Atendimento' : 'Salvar Atendimento';
    const action = isConsolidar ? 'consolidar_solicitacao' : 'salvar_atendimento';

    modal.find('#atenderModalLabel').html(`${titulo} Nº <span id="modalSolicitacaoId">${id}</span>`);
    modal.find('#modalSolicitanteNome').text(solicitanteNome);
    modal.find('#cd_solicitacao_atender').val(id);
    modal.find('#btnAcaoModal').text(btnText).data('action', action).toggle(!isVer);
    $('#cardAdicionarItemModal').toggle(!isVer);
    limparNovoItemModal();

    $.get(BACKEND_URL, { action: 'buscar_itens', cd_solicitacao: id }, function(itens) {
        const tabela = $('#tabelaItensAtendimento').empty();
        if (!Array.isArray(itens) || !itens.length) {
            Swal.fire('Atenção', 'Sem itens para atendimento.', 'warning');
            return;
        }

        itens.forEach(function(item, idx) {
            const readonly = isVer ? 'readonly' : '';
            const qtSolicitada = toIntDisplay(item.QT_SOLICITADA);
            const valorInicial = (isConsolidar || isVer) ? toIntDisplay(item.QT_ATENDIDA) : 0;
            const selectId = `sel_lote_${item.CD_PRODUTO}_${idx}`;
            const cdItem = item.CD_ITEM_SOL_ALMOX;

            tabela.append(`
                <tr data-sn-lote="${item.SN_LOTE_VAL || 'N'}" data-adicional="N">
                    <td>${item.CD_PRODUTO}</td>
                    <td>${item.descricao_produto}</td>
                    <td>${item.UNI_CON}</td>
                    <td>${qtSolicitada}</td>
                    <td><select class="form-control form-control-sm" id="${selectId}" name="cd_lote[${cdItem}]" ${isVer ? 'disabled' : ''}></select></td>
                    <td><input type="number" class="form-control form-control-sm" min="0" step="1" name="qt_atendida[${cdItem}]" value="${valorInicial}" ${readonly}></td>
                    <td></td>
                </tr>
            `);

            if ((item.SN_LOTE_VAL || 'N') === 'S') {
                carregarLotesProduto(item.CD_PRODUTO, selectId, item.CD_LOTE || '', isVer);
            } else {
                carregarSaldoTotalProduto(item.CD_PRODUTO, selectId, isVer);
            }
        });

        modal.modal('show');
    }, 'json');
}

function buscarSolicitacoes() {
    $.get(BACKEND_URL, {
        action: 'listar_solicitacoes',
        data_inicial: $('#data_inicial').val(),
        data_final: $('#data_final').val(),
        status: $('#filtro_status').val(),
        cd_unidade: $('#filtro_unidade').val()
    }, function(rows) {
        const tabela = $('#tabelaSolicitacoes').empty();
        if (!Array.isArray(rows) || !rows.length) {
            tabela.append('<tr><td colspan="7" class="text-center">Nenhuma solicitação encontrada.</td></tr>');
            return;
        }

        rows.forEach(function(sol) {
            const statusClass = `status-${String(sol.STATUS || '').toLowerCase()}`;
            const solicitante = sol.TP_SOLICITANTE === 'U'
                ? (`Unidade: ${sol.CD_UNIDADE_SOL || ''} - ${sol.DESCRICAO_UNIDADE_SOL || '-'}`)
                : (`Centro Custo: ${sol.CD_CEN_CUSTO_SOL || ''} - ${sol.DESCRICAO_CEN_CUSTO || '-'}`);

            let acao = '';
            if (sol.STATUS === 'SOLICITADO') {
                acao = `<button class="btn btn-primary btn-sm btn-atender" data-id="${sol.CD_SOL_ALMOX}" data-solicitante="${$('<div>').text(solicitante).html()}">Atender</button>`;
            } else if (sol.STATUS === 'ATENDIDO') {
                acao = `<button class="btn btn-info btn-sm btn-consolidar" data-id="${sol.CD_SOL_ALMOX}" data-solicitante="${$('<div>').text(solicitante).html()}">Consolidar</button>`;
            } else {
                acao = `<button class="btn btn-secondary btn-sm btn-ver" data-id="${sol.CD_SOL_ALMOX}" data-solicitante="${$('<div>').text(solicitante).html()}">Ver</button>`;
            }

            tabela.append(`
                <tr>
                    <td>${sol.CD_SOL_ALMOX}</td>
                    <td>${sol.DT_SOLICITACAO_FORMATADA}</td>
                    <td>${sol.TP_SOLICITANTE === 'U' ? 'Unidade' : 'Centro Custo'}</td>
                    <td>${solicitante}</td>
                    <td>${sol.OBSERVACOES || ''}</td>
                    <td class="${statusClass}">${sol.STATUS}</td>
                    <td>${acao}</td>
                </tr>
            `);
        });
    }, 'json').fail(function() {
        Swal.fire('Erro', 'Falha ao buscar solicitações.', 'error');
    });
}

$(document).ready(function() {
    const hoje = new Date();
    const first = new Date(hoje.getFullYear(), hoje.getMonth(), 1).toISOString().split('T')[0];
    const last = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0).toISOString().split('T')[0];
    $('#data_inicial').val(first);
    $('#data_final').val(last);

    $('#filtroForm').submit(function(e){ e.preventDefault(); buscarSolicitacoes(); });
    $('#filtroForm').trigger('submit');

    $('#btnImprimirBusca').click(function(){
        const params = $.param({
            data_inicial: $('#data_inicial').val(),
            data_final: $('#data_final').val(),
            status: $('#filtro_status').val(),
            cd_unidade: $('#filtro_unidade').val()
        });
        window.open('../relatorios/r_atendimento_pedidos_almoxarifado.php?' + params, '_blank');
    });

    $(document).on('click', '.btn-atender', function(){ abrirModalAcao($(this).data('id'), $(this).data('solicitante'), 'atender'); });
    $(document).on('click', '.btn-consolidar', function(){ abrirModalAcao($(this).data('id'), $(this).data('solicitante'), 'consolidar'); });
    $(document).on('click', '.btn-ver', function(){ abrirModalAcao($(this).data('id'), $(this).data('solicitante'), 'ver'); });

    $('#novo_item_produto_nome').on('input', function() {
        const termo = $(this).val().trim();
        $('#novo_item_cd_produto').val('');
        $('#novo_item_sn_lote').val('');
        $('#novo_item_unidade').val('');
        $('#novo_item_lote').html('');
        if (termo.length >= 2) {
            buscarProdutosAutocomplete(termo);
        } else {
            $('#autocomplete_produtos').hide().empty();
        }
    });

    $('#autocomplete_produtos').on('click', '.autocomplete-item', function() {
        const idx = parseInt($(this).data('idx'), 10);
        selecionarProdutoAutocomplete(ultimoResultadoAutocomplete[idx]);
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.autocomplete-wrap').length) {
            $('#autocomplete_produtos').hide();
        }
    });

    $('#btnAdicionarItemModal').on('click', function() {
        const cdProduto = $('#novo_item_cd_produto').val();
        const nomeProduto = $('#novo_item_produto_nome').val();
        const unidade = $('#novo_item_unidade').val();
        const snLote = $('#novo_item_sn_lote').val() || 'N';
        const cdLote = $('#novo_item_lote').val();
        const saldo = parseFloat($('#novo_item_lote option:selected').data('saldo')) || 0;
        const qtd = parseInt($('#novo_item_qt').val(), 10) || 0;

        if (!cdProduto) {
            Swal.fire('Aviso', 'Selecione um produto válido na lista.', 'warning');
            return;
        }
        if (qtd <= 0) {
            Swal.fire('Aviso', 'Informe uma quantidade atendida maior que zero.', 'warning');
            return;
        }
        if (snLote === 'S' && !cdLote) {
            Swal.fire('Aviso', 'Produto exige lote. Selecione um lote.', 'warning');
            return;
        }
        if (qtd > saldo) {
            Swal.fire('Saldo insuficiente', `Saldo disponível: ${saldo}`, 'error');
            return;
        }

        const loteTexto = $('#novo_item_lote option:selected').text() || 'SEM LOTE';
        const rowHtml = `
            <tr data-adicional="S" data-sn-lote="${snLote}" data-cd-lote="${cdLote || ''}" data-saldo="${saldo}">
                <td>${cdProduto}</td>
                <td>${nomeProduto} <small class="text-info">(adicional)</small></td>
                <td>${unidade}</td>
                <td class="qt-solicitada">0</td>
                <td>${loteTexto}</td>
                <td>
                    <input type="number" class="form-control form-control-sm qt-atendida" value="${qtd}" min="0" step="1">
                    <input type="hidden" name="adicional_cd_produto[]" value="${cdProduto}">
                    <input type="hidden" name="adicional_cd_lote[]" value="${cdLote || 'null'}">
                    <input type="hidden" name="adicional_qt_atendida[]" value="${qtd}">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm btn-remover-adicional">Remover</button>
                </td>
            </tr>
        `;

        $('#tabelaItensAtendimento').append(rowHtml);
        limparNovoItemModal();
    });

    $('#tabelaItensAtendimento').on('click', '.btn-remover-adicional', function() {
        $(this).closest('tr').remove();
    });

    $('#tabelaItensAtendimento').on('input', 'tr[data-adicional="S"] .qt-atendida', function() {
        const val = parseInt($(this).val(), 10) || 0;
        $(this).siblings('input[name="adicional_qt_atendida[]"]').val(val);
    });

    $('#btnAcaoModal').click(function(){
        const action = $(this).data('action');
        let qtdInvalida = false;
        $('#tabelaItensAtendimento .qt-atendida').each(function(){
            const valor = $(this).val();
            if (valor === '') {
                $(this).val('0');
                return;
            }
            const num = Number(valor);
            if (!Number.isInteger(num) || num < 0) {
                qtdInvalida = true;
                $(this).focus();
                return false;
            }
            $(this).val(String(parseInt(valor, 10)));
        });

        if (qtdInvalida) {
            Swal.fire('Atenção', 'Informe somente quantidades inteiras (sem vírgula/ponto).', 'warning');
            return;
        }

        const dados = $('#formAtendimentoItens').serialize() + '&action=' + action;
        $.post(BACKEND_URL, dados, function(resp){
            if (resp.success) {
                Swal.fire('Sucesso', action === 'consolidar_solicitacao' ? 'Pedido consolidado com sucesso.' : 'Atendimento salvo com sucesso.', 'success');
                $('#atenderModal').modal('hide');
                buscarSolicitacoes();
            } else {
                Swal.fire('Erro', resp.error || 'Falha na operação.', 'error');
            }
        }, 'json');
    });
});
</script>
</body>
</html>
