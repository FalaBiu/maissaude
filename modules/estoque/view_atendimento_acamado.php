<?php
// 1. Importa a configuração de segurança
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';

// 2. CHAMA A FUNÇÃO (Isso é o que bloqueia o acesso!)
// Se o nível não for 'A', a função dentro do config vai exibir o card e dar exit;
verificaAcesso(['A','D']);

// 3. Se chegou aqui, o usuário é Admin
$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_sessao = $_SESSION['cd_unidade'] ?? '';

$stmt_unidades = $pdo->query("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE ORDER BY DESCRICAO ASC");
$unidades = $stmt_unidades ? $stmt_unidades->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atendimento a Acamados - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/styles.css">
    
    <style>
        .status-solicitado { background-color: #fff3cd; color: #856404; font-weight: bold; }
        .status-atendido { background-color: #d4edda; color: #155724; font-weight: bold; }
        .status-clickable {
            text-decoration: underline;
            cursor: pointer;
        }
        .status-consolidado { background-color: #cce5ff; color: #004085; font-weight: bold; }
        .status-cancelado { background-color: #f8d7da; color: #721c24; font-weight: bold; }
        .table-hover tbody tr:hover { background-color: #f1f1f1; cursor: pointer; }
        .filtros-acamados .form-group {
            margin-bottom: 0.75rem;
        }
        .filtros-acamados .acoes-filtro {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .autocomplete-wrap {
            position: relative;
        }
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
        .autocomplete-item:hover {
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2>Atendimento a Solicitações de Acamados</h2>

        <!-- Filtro por Data -->
        <div class="card mt-4">
            <div class="card-header">
                Filtros
            </div>
            <div class="card-body">
                <form id="filtroForm" class="filtros-acamados">
                    <div class="form-row align-items-end">
                    <div class="form-group col-md-2">
                        <label for="data_inicial">Data Inicial:</label>
                        <input type="date" class="form-control" id="data_inicial" name="data_inicial" required>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="data_final">Data Final:</label>
                        <input type="date" class="form-control" id="data_final" name="data_final" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="filtro_unidade">Unidade:</label>
                        <select class="form-control" id="filtro_unidade" name="cd_unidade">
                            <option value="">Todas</option>
                            <?php foreach ($unidades as $unidade): ?>
                                <option value="<?php echo htmlspecialchars($unidade['CD_UNIDADE']); ?>" <?php echo (string)$cd_unidade_sessao === (string)$unidade['CD_UNIDADE'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($unidade['CD_UNIDADE'] . ' - ' . $unidade['DESCRICAO']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="filtro_status">Status:</label>
                        <select class="form-control" id="filtro_status" name="filtro_status">
                            <option value="">Todos</option>
                            <option value="SOLICITADO">Solicitado</option>
                            <option value="ATENDIDO">Atendido</option>                            <option value="CONSOLIDADO">Consolidado</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <div class="acoes-filtro">
                            <button type="submit" class="btn btn-primary">Buscar</button>
                            <button type="button" class="btn btn-outline-secondary" id="btnImprimirBusca">Imprimir</button>
                        </div>
                    </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabela de Solicitações -->
        <div class="mt-4">
            <h4>Solicitações</h4>
            <div style="max-height: 500px; overflow-y: auto;">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Código</th>
                            <th>Data</th>
                            <th>Paciente</th>
                            <th>Unidade</th>
                            <th>Observações</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody id="tabelaSolicitacoes">
                        <tr>
                            <td colspan="7" class="text-center">Use o filtro de datas para carregar as solicitações.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Atendimento de Itens -->
    <div class="modal fade" id="atenderModal" tabindex="-1" role="dialog" aria-labelledby="atenderModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="atenderModalLabel">Atender Solicitação Nº <span id="modalSolicitacaoId"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <h6>Paciente: <span id="modalPacienteNome"></span></h6>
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
                                    <input type="number" min="0" step="0.01" class="form-control form-control-sm" id="novo_item_qt">
                                </div>
                                <div class="form-group col-md-1 mb-2">
                                    <button type="button" class="btn btn-success btn-sm btn-block" id="btnAdicionarItemModal">+</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <form id="formAtendimentoItens">
                        <input type="hidden" id="cd_solicitacao_atender" name="cd_solicitacao">
                        <input type="hidden" id="cd_usuario_atender" name="cd_usuario" value="<?php echo $cd_usuario; ?>">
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
                            <tbody id="tabelaItensAtendimento">
                                <!-- Itens serão carregados aqui via JS -->
                            </tbody>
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
        const BACKEND_URL = 'atendimento_acamado.php';
        const CD_UNIDADE_ESTOQUE = <?php echo json_encode((string)$cd_unidade_sessao); ?>;
        let ultimoResultadoAutocomplete = [];

        function carregarLotesProduto(cdProduto, cdUnidade, selectId, loteSelecionado, readonly) {
            const select = $('#' + selectId);
            select.html('<option value="">Carregando lotes...</option>');

            $.get(BACKEND_URL, {
                action: 'buscar_lotes_produto',
                cd_produto: cdProduto,
                cd_unidade: cdUnidade,
                cd_lote_atual: loteSelecionado || ''
            }, function(res) {
                let options = '<option value="">Selecione o lote...</option>';

                if (Array.isArray(res) && res.length > 0) {
                    res.forEach(function(l) {
                        const selected = String(l.CD_LOTE) === String(loteSelecionado) ? 'selected' : '';
                        const validade = l.VALIDADE ? ` - Val: ${l.VALIDADE}` : '';
                        options += `<option value="${l.CD_LOTE}" data-saldo="${l.SALDO}" ${selected}>Lote: ${l.IDENTIFICADOR_LOTE}${validade} (Saldo: ${l.SALDO})</option>`;
                    });
                } else {
                    options = '<option value="">Nenhum lote disponível</option>';
                }

                select.html(options);
                select.prop('disabled', !!readonly);
            }, 'json').fail(function() {
                select.html('<option value="">Erro ao carregar lotes</option>');
                select.prop('disabled', true);
            });
        }

        function carregarSaldoTotalProduto(cdProduto, cdUnidade, selectId, readonly) {
            const select = $('#' + selectId);
            select.html('<option value="">Carregando saldo...</option>');

            $.get(BACKEND_URL, {
                action: 'saldo_total_produto',
                cd_produto: cdProduto,
                cd_unidade: cdUnidade
            }, function(resp) {
                const saldo = parseFloat(resp.SALDO || 0);
                select.html(`<option value="null" data-saldo="${saldo}" selected>SEM LOTE (Saldo: ${saldo})</option>`);
                select.prop('disabled', true).addClass('disabled-field');
            }, 'json').fail(function() {
                select.html('<option value="null" data-saldo="0" selected>SEM LOTE (Saldo: 0)</option>');
                select.prop('disabled', true).addClass('disabled-field');
            });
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
                carregarLotesProduto(produto.CD_PRODUTO, CD_UNIDADE_ESTOQUE, 'novo_item_lote', '', false);
                $('#novo_item_lote').prop('disabled', false).removeClass('disabled-field');
            } else {
                carregarSaldoTotalProduto(produto.CD_PRODUTO, CD_UNIDADE_ESTOQUE, 'novo_item_lote', false);
            }
        }

        // Função refatorada para abrir o modal de atendimento/consolidação
        function abrirModalAcao(id, nomePaciente, mode = 'atender') { // mode: 'atender', 'consolidar', 'ver'
            const modal = $('#atenderModal');
            const isConsolidar = mode === 'consolidar';
            const isVer = mode === 'ver';

            let modalTitle = 'Atender Solicitação';
            if (isConsolidar) modalTitle = 'Consolidar Solicitação';
            if (isVer) modalTitle = 'Visualizar Solicitação Consolidada';

            const btnText = isConsolidar ? 'Consolidar Atendimento' : 'Salvar Atendimento';
            const action = isConsolidar ? 'consolidar_solicitacao' : 'salvar_atendimento';

            modal.find('#atenderModalLabel').html(`${modalTitle} Nº <span id="modalSolicitacaoId">${id}</span>`);
            modal.find('#modalPacienteNome').text(nomePaciente);
            modal.find('#cd_solicitacao_atender').val(id);
            modal.find('#btnAcaoModal').text(btnText).data('action', action);

            $('#btnAcaoModal').toggle(!isVer); // Esconde o botão de ação se for apenas para ver
            $('#cardAdicionarItemModal').toggle(!isVer);
            limparNovoItemModal();
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar_itens', cd_solicitacao: id },
                dataType: 'json',
                success: function(itens) {
                    const tabelaItens = $('#tabelaItensAtendimento');
                    tabelaItens.empty();
                    if (itens && itens.length > 0) {
                        itens.forEach(function(item, index) {
                            // Se já houver atendimento salvo, reaproveita a quantidade ao reabrir para edição.
                            const qtAtendidaItem = parseFloat(item.QT_ATENDIDA || 0) || 0;
                            const valorInicial = (isConsolidar || isVer || qtAtendidaItem > 0) ? qtAtendidaItem : 0;
                            const readonly = isVer ? 'readonly' : '';
                            const snLote = item.SN_LOTE_VAL || 'N';
                            const cdUnidade = CD_UNIDADE_ESTOQUE;
                            const cdItem = item.CD_ITEM;
                            const selectId = `sel_lote_${item.CD_PRODUTO}_${index}`;
                            tabelaItens.append(`
                                <tr data-sn-lote="${snLote}" data-cd-unidade="${cdUnidade}" data-cd-item="${cdItem}">
                                    <td>${item.CD_PRODUTO}</td>
                                    <td>${item.descricao_produto}</td>
                                    <td>${item.UNI_CON}</td>
                                    <td class="qt-solicitada">${item.QT_SOLICITADA}</td>
                                    <td>
                                        <select class="form-control form-control-sm sel-lote" id="${selectId}" name="cd_lote[${cdItem}]" ${isVer ? 'disabled' : ''}></select>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm qt-atendida" ${readonly}
                                               name="qt_atendida[${cdItem}]" 
                                               min="0" step="0.01" value="${valorInicial}">
                                    </td>
                                    <td></td>
                                </tr>
                            `);

                            if (snLote === 'S') {
                                carregarLotesProduto(item.CD_PRODUTO, cdUnidade, selectId, item.CD_LOTE || '', isVer);
                            } else {
                                carregarSaldoTotalProduto(item.CD_PRODUTO, cdUnidade, selectId, isVer);
                            }
                        });
                        modal.modal('show');
                    } else {
                        Swal.fire('Atenção', 'Esta solicitação não possui itens.', 'warning');
                    }
                }
            });
        }

        // Função para buscar as solicitações com base no filtro de data
        function buscarSolicitacoes(data_inicial, data_final, status, cd_unidade) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: {
                    action: 'listar_solicitacoes',
                    data_inicial: data_inicial,
                    data_final: data_final,
                    status: status,
                    cd_unidade: cd_unidade
                },
                dataType: 'json',
                success: function(solicitacoes) {
                    const tabela = $('#tabelaSolicitacoes');
                    tabela.empty();
                    if (solicitacoes && solicitacoes.length > 0) {
                        solicitacoes.forEach(function(sol) {
                            const statusClass = `status-${sol.STATUS.toLowerCase()}`;
                            const obs = sol.OBSERVACOES || '';
                            let acaoBtn = '';

                            if (sol.STATUS === 'SOLICITADO') {
                                acaoBtn = `<button class="btn btn-primary btn-sm btn-atender" data-id="${sol.CD_SOLICITACAO}" data-paciente="${sol.NOME_PACIENTE}">Atender</button>`;
                            } else if (sol.STATUS === 'ATENDIDO') {
                                acaoBtn = `<button class="btn btn-info btn-sm btn-consolidar" data-id="${sol.CD_SOLICITACAO}" data-paciente="${sol.NOME_PACIENTE}">Consolidar</button>`;
                            } else if (sol.STATUS === 'CONSOLIDADO') {
                                acaoBtn = `<button class="btn btn-secondary btn-sm btn-ver" data-id="${sol.CD_SOLICITACAO}" data-paciente="${sol.NOME_PACIENTE}">Ver</button>`;
                            } 
 
                            const statusHtml = sol.STATUS === 'ATENDIDO'
                                ? `<span class="status-clickable btn-status-atendido" data-id="${sol.CD_SOLICITACAO}" data-paciente="${sol.NOME_PACIENTE}">${sol.STATUS}</span>`
                                : `${sol.STATUS}`;

                            tabela.append(`
                                <tr>
                                    <td>${sol.CD_SOLICITACAO}</td>
                                    <td>${sol.DT_SOLICITACAO_FORMATADA}</td>
                                    <td>${sol.NOME_PACIENTE}</td>
                                    <td>${sol.DESCRICAO_UNIDADE}</td>
                                    <td>${obs}</td>
                                    <td class="${statusClass}">${statusHtml}</td>
                                    <td>${acaoBtn}</td>
                                </tr>
                            `);
                        });
                    } else {
                        tabela.append('<tr><td colspan="7" class="text-center">Nenhuma solicitação encontrada para o período.</td></tr>');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar as solicitações.', 'error');
                    $('#tabelaSolicitacoes').html('<tr><td colspan="7" class="text-center">Erro ao carregar dados.</td></tr>');
                }
            });
        }

        $(document).ready(function() {
            // Define as datas padrão (início e fim do mês atual)
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            $('#data_inicial').val(firstDay.toISOString().split('T')[0]);
            $('#data_final').val(lastDay.toISOString().split('T')[0]);

            // Submissão do formulário de filtro
            $('#filtroForm').submit(function(e) {
                e.preventDefault();
                const data_inicial = $('#data_inicial').val();
                const data_final = $('#data_final').val();
                const status = $('#filtro_status').val();
                const cd_unidade = $('#filtro_unidade').val();
                buscarSolicitacoes(data_inicial, data_final, status, cd_unidade);
            });

            $('#btnImprimirBusca').click(function() {
                const params = $.param({
                    data_inicial: $('#data_inicial').val(),
                    data_final: $('#data_final').val(),
                    status: $('#filtro_status').val(),
                    cd_unidade: $('#filtro_unidade').val()
                });

                window.open(`../relatorios/r_atendimento_acamado.php?${params}`, '_blank');
            });

            // Dispara a busca inicial ao carregar a página
            $('#filtroForm').submit();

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
                const qtd = parseFloat($('#novo_item_qt').val()) || 0;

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
                            <input type="number" class="form-control form-control-sm qt-atendida" value="${qtd}" min="0" step="0.01">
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
                const val = parseFloat($(this).val()) || 0;
                $(this).siblings('input[name="adicional_qt_atendida[]"]').val(val);
            });

            // Abrir modal de atendimento
            $('#tabelaSolicitacoes').on('click', '.btn-atender', function() {
                abrirModalAcao($(this).data('id'), $(this).data('paciente'), 'atender');
            });

            // Ação do botão principal do modal (Salvar/Consolidar)
            $('#btnAcaoModal').click(function() {
                const linhas = $('#tabelaItensAtendimento tr');
                for (let i = 0; i < linhas.length; i++) {
                    const linha = $(linhas[i]);
                    const snLote = linha.data('sn-lote') || 'N';
                    const isAdicional = linha.data('adicional') === 'S';
                    const inputQtd = linha.find('.qt-atendida');
                    const selectLote = linha.find('.sel-lote');
                    const qtdAtendida = parseFloat(inputQtd.val()) || 0;
                    const codigoProduto = linha.find('td').eq(0).text().trim();

                    if (qtdAtendida < 0) {
                        Swal.fire('Aviso', `Não é permitido valor negativo para o produto ${codigoProduto}.`, 'warning');
                        inputQtd.focus();
                        return;
                    }

                    const saldoSelecionado = isAdicional
                        ? (parseFloat(linha.data('saldo')) || 0)
                        : (parseFloat(selectLote.find('option:selected').data('saldo')) || 0);
                    if (qtdAtendida > saldoSelecionado) {
                        Swal.fire('Saldo insuficiente', `Produto ${codigoProduto} com saldo disponível de ${saldoSelecionado}.`, 'error');
                        inputQtd.focus();
                        return;
                    }

                    if (snLote === 'S' && qtdAtendida > 0) {
                        const cdLote = isAdicional ? (linha.data('cd-lote') || '') : selectLote.val();
                        if (!cdLote) {
                            Swal.fire('Aviso', `Produto ${codigoProduto} exige lote. Selecione o lote.`, 'warning');
                            selectLote.focus();
                            return;
                        }
                    }
                }

                const formData = $('#formAtendimentoItens').serializeArray();
                const action = $(this).data('action');
                formData.push({ name: 'action', value: action });

                $.ajax({
                    url: BACKEND_URL,
                    method: 'POST',
                    data: $.param(formData),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            const successMsg = action === 'consolidar_solicitacao' ? 'Solicitação consolidada com sucesso!' : 'Atendimento salvo com sucesso!';
                            Swal.fire('Sucesso!', successMsg, 'success');
                            $('#atenderModal').modal('hide');
                            $('#filtroForm').submit(); // Recarrega a lista
                        } else {
                            Swal.fire('Erro!', response.error || 'Ocorreu um erro ao processar a solicitação.', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Erro de Comunicação', 'Não foi possível conectar ao servidor.', 'error');
                    }
                });
            });

            // Consolidar solicitação
            $('#tabelaSolicitacoes').on('click', '.btn-consolidar', function() {
                abrirModalAcao($(this).data('id'), $(this).data('paciente'), 'consolidar');
            });

            // Reabrir atendimento ao clicar no status ATENDIDO
            $('#tabelaSolicitacoes').on('click', '.btn-status-atendido', function() {
                abrirModalAcao($(this).data('id'), $(this).data('paciente'), 'atender');
            });

            // Ver solicitação consolidada
            $('#tabelaSolicitacoes').on('click', '.btn-ver', function() {
                abrirModalAcao($(this).data('id'), $(this).data('paciente'), 'ver');
            });
        });
    </script>
</body>
</html>