<?php
session_start();
if (!isset($_SESSION['cd_unidade'])) { exit("Erro: Sessão inválida."); }
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Saída de Produtos - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .disabled-field { background-color: #e9ecef; opacity: 0.7; pointer-events: none; }
        .form-control-sm { font-size: 0.85rem; }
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
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between mb-3">
            <h3>Saída de Produtos</h3>
            <button class="btn btn-success btn-sm" id="btnNovaSaida"><i class="fas fa-plus"></i> Nova Saída</button>
        </div>

        <form id="formSaida" autocomplete="off">
            <input type="hidden" id="cd_sai_pro_hidden" value="">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-2">
                            <label>Código</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control form-control-sm" id="cd_sai_pro" readonly>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalPesquisarSaida">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Data</label>
                            <input type="text" class="form-control form-control-sm" id="dt_saida" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Tipo</label>
                            <select class="form-control form-control-sm" id="tp_saida">
                                <option value="P">Paciente</option>
                                <option value="C">Consumo</option>
                                <option value="D">Departamento</option>
                                <option value="Q">Perda por Quebra</option>
                                <?php if ($nivel_acesso === 'A'): ?>
                                <option value="V">Perda por Validade</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Unidade</label>
                            <select class="form-control form-control-sm" id="cd_unidade_select">
                                <option value="">Carregando...</option>
                            </select>
                            <input type="hidden" id="cd_unidade" value="<?php echo $_SESSION['cd_unidade']; ?>">
                        </div>
                    </div>

                    <div class="form-row" id="rowPaciente">
                        <div class="form-group col-md-3">
                            <label>Cód. Paciente</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="cd_paciente">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarPaciente">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-9">
                            <label>Nome do Paciente</label>
                            <input type="text" class="form-control form-control-sm" id="nome_paciente" readonly>
                        </div>
                    </div>

                    <div class="form-row" id="rowDepartamento" style="display: none;">
                        <div class="form-group col-md-3">
                            <label>Cód. Departamento</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="cd_departamento">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarDepartamento">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-9">
                            <label>Nome do Departamento</label>
                            <input type="text" class="form-control form-control-sm" id="nome_departamento" readonly>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-12">
                            <label>Observação (Opcional)</label>
                            <textarea class="form-control form-control-sm" id="observacao" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-3 border-primary">
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-2">
                            <label>Cód. Produto</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="cd_produto">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Descrição</label>
                            <input type="text" class="form-control form-control-sm" id="desc_produto" readonly>
                            <input type="hidden" id="sn_lote_val">
                        </div>
                        <div class="form-group col-md-1">
                            <label>Unid</label>
                            <input type="text" class="form-control form-control-sm" id="uni_con" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Lote Disponível</label>
                            <select class="form-control form-control-sm" id="sel_lote"></select>
                        </div>
                        <div class="form-group col-md-1">
                            <label>Qtd</label>
                            <input type="number" class="form-control form-control-sm" id="quantidade">
                        </div>
                        <div class="form-group col-md-2">
                            <button type="button" class="btn btn-primary btn-sm btn-block" id="btnAdicionar">Adicionar</button>
                        </div>
                    </div>
                </div>
            </div>

            <table class="table table-sm table-bordered bg-white shadow-sm">
                <thead><tr><th>Cód</th><th>Produto / Lote</th><th>Unidade</th><th>Qtd</th><th>Ação</th></tr></thead>
                <tbody id="itensSaida"></tbody>
            </table>
            <div class="text-left mt-4">
                <button type="button" class="btn btn-success btn-sm px-4 mr-2" id="btnSalvar" style="height: 40px;"><i class="fas fa-save"></i> Salvar</button>
                <button type="button" class="btn btn-warning btn-sm px-4 mr-2" id="btnConsolidar" style="height: 40px;"><i class="fas fa-check-circle"></i> Consolidar</button>
                <button type="button" class="btn btn-danger btn-sm px-4 mr-2" id="btnCancelarSaida" style="height: 40px;"><i class="fas fa-ban"></i> Cancelar</button>
                <button type="button" class="btn btn-info btn-sm px-4" id="btnImprimir" style="height: 40px;"><i class="fas fa-print"></i> Imprimir</button>
                <small id="statusSaida" class="ml-2 font-weight-bold text-muted">Status: PENDENTE</small>
            </div>
        </form>
    </div>

    <div class="modal fade" id="modalPesquisarPaciente" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Buscar Paciente</h5></div>
                <div class="modal-body">
                    <div class="form-row mb-3">
                        <div class="col-md-4">
                            <select class="form-control form-control-sm" id="tipoBuscaPaciente">
                                <option value="nome" selected>Nome</option>
                                <option value="cpf">CPF</option>
                                <option value="sus">Cód. SUS</option>
                                <option value="data_nascimento">Data de Nascimento</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <input type="text" class="form-control form-control-sm" id="inputBuscaPaciente" placeholder="Digite o nome do paciente...">
                        </div>
                    </div>
                    <table class="table table-sm table-bordered">
                        <thead><tr>
                            <th>Cód</th>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Cartão SUS</th>
                            <th>Data Nasc.</th>
                            <th>Nome da Mãe</th>
                            <th>Ação</th>
                        </tr></thead>
                        <tbody id="resultadoPaciente"></tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoPaciente" style="display:none;">
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="btnPacienteAnterior">&larr;</button>
                            <span id="paginasPaciente" class="mx-2"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnPacienteProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnPacienteUltima">Ultima</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Buscar Produto</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="inputBuscaProduto" placeholder="Nome do produto...">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Cód</th><th>Nome</th><th>Unidade</th><th>Ação</th></tr></thead>
                        <tbody id="resultadoProduto"></tbody>
                    </table>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Fechar</button></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarDepartamento" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Buscar Departamento</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="inputBuscaDepartamento" placeholder="Nome do departamento...">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Cód</th><th>Nome</th><th>Ação</th></tr></thead>
                        <tbody id="resultadoDepartamento"></tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="btnPaginaAnterior" disabled>← Anterior</button>
                            <span id="infoPaginacao" class="mx-2">Página 1</span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnProximaPagina">Próxima →</button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Fechar</button></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarSaida" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Buscar Saída de Produtos</h5></div>
                <div class="modal-body">
                    <div class="form-row mb-2">
                        <div class="form-group col-md-6">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroData" checked class="mr-2">
                                <label class="mb-0" for="chkFiltroData">Filtrar por Data</label>
                            </div>
                            <div class="form-row">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <input type="date" class="form-control form-control-sm" id="filtroDataInicio">
                                </div>
                                <div class="col-md-6">
                                    <input type="date" class="form-control form-control-sm" id="filtroDataFim">
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroTipo" class="mr-2">
                                <label class="mb-0" for="chkFiltroTipo">Filtrar por Tipo</label>
                            </div>
                            <select class="form-control form-control-sm" id="filtroTipoSaida" disabled>
                                <option value="">Selecione</option>
                                <option value="P">Paciente</option>
                                <option value="A">Acamados</option>
                                <option value="C">Consumo</option>
                                <option value="D">Departamento</option>
                                <option value="Q">Perda por Quebra</option>
                                <option value="V">Perda por Validade</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row mb-3">
                        <div class="form-group col-md-6">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroDestino" class="mr-2">
                                <label class="mb-0" for="chkFiltroDestino">Filtrar por Destino</label>
                            </div>
                            <input type="text" class="form-control form-control-sm" id="filtroDestinoSaida" placeholder="Paciente, departamento ou unidade de origem" disabled>
                        </div>
                        <div class="form-group col-md-3">
                            <div class="d-flex align-items-center mb-1">
                                <input type="checkbox" id="chkFiltroStatus" class="mr-2">
                                <label class="mb-0" for="chkFiltroStatus">Filtrar por Status</label>
                            </div>
                            <select class="form-control form-control-sm" id="filtroStatusSaida" disabled>
                                <option value="">Selecione</option>
                                <option value="PENDENTE">Pendente</option>
                                <option value="SALVO">Salvo</option>
                                <option value="CONSOLIDADO">Consolidado</option>
                                <option value="CANCELADO">Cancelado</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3 d-flex align-items-end">
                            <button type="button" class="btn btn-primary btn-sm btn-block" id="btnBuscarSaidas">Buscar</button>
                        </div>
                    </div>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Código</th><th>Tipo</th><th id="thPacienteSaida" style="display:none;">Paciente</th><th>Destino</th><th>Data</th><th>Status</th><th>Ação</th></tr></thead>
                        <tbody id="resultadoSaida"></tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoSaida" style="display:none;">
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="btnSaidaAnterior">&larr;</button>
                            <span id="paginasSaida" class="mx-2"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnSaidaProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnSaidaUltima">Ultima</button>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Fechar</button></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const BACKEND = 'saida_produto.php';
        let estaSalvo = false;

        function debounce(fn, delay) {
            let timer;
            return function() {
                const ctx = this, args = arguments;
                clearTimeout(timer);
                timer = setTimeout(function() { fn.apply(ctx, args); }, delay);
            };
        }
        let snSalvoAtual = 'N';
        let snConsolidadoAtual = 'N';
        let snCanceladoAtual = 'N';
        let navegarPorEnter = false;

        function atualizarStatusVisual() {
            const statusEl = $('#statusSaida');
            if (snCanceladoAtual === 'S') {
                statusEl.text('Status: CANCELADO').removeClass('text-success text-primary text-muted').addClass('text-danger');
            } else if (snConsolidadoAtual === 'S') {
                statusEl.text('Status: CONSOLIDADO').removeClass('text-success text-muted').addClass('text-primary');
            } else if (snSalvoAtual === 'S') {
                statusEl.text('Status: SALVO').removeClass('text-primary text-danger text-muted').addClass('text-success');
            } else {
                statusEl.text('Status: PENDENTE').removeClass('text-success text-primary text-danger').addClass('text-muted');
            }
        }

        function aplicarEstadoTelaPorStatus() {
            const editavel = (snConsolidadoAtual !== 'S' && snCanceladoAtual !== 'S');

            $('#btnSalvar, #btnAdicionar').prop('disabled', !editavel);
            $('#cd_produto, #quantidade, #tp_saida, #cd_paciente, #cd_departamento, #cd_unidade_select, #observacao').prop('disabled', !editavel);
            $('button[data-target="#modalPesquisarPaciente"], button[data-target="#modalPesquisarDepartamento"], button[data-target="#modalPesquisarProduto"]').prop('disabled', !editavel);
            $('#sel_lote').prop('disabled', !editavel || $('#sel_lote').hasClass('disabled-field'));
            $('#btnConsolidar').prop('disabled', !(snSalvoAtual === 'S' && snConsolidadoAtual === 'N' && snCanceladoAtual === 'N'));
            $('#btnCancelarSaida').prop('disabled', !($('#cd_sai_pro_hidden').val() || $('#cd_sai_pro').val()) || snCanceladoAtual === 'S');
            $('#itensSaida tr').find('button').toggle(editavel);

            atualizarStatusVisual();
        }

        function marcarComoPendenteEdicao() {
            if (snConsolidadoAtual === 'S' || snCanceladoAtual === 'S') return;
            if (snSalvoAtual === 'S') {
                snSalvoAtual = 'N';
                estaSalvo = false;
                aplicarEstadoTelaPorStatus();
            }
        }

        function resetarFormulario() {
            $('#formSaida')[0].reset();
            $('#itensSaida').empty();
            $('#cd_sai_pro').val('');
            $('#cd_sai_pro_hidden').val('');
            $('#dt_saida').val(new Date().toLocaleDateString('pt-BR'));
            $('#tp_saida, #cd_paciente, #cd_produto, #sel_lote, #quantidade, #btnAdicionar').prop('disabled', false).removeClass('disabled-field');
            $('#itensSaida tr').find('button').show();
            $('.card.shadow-sm.mb-3.border-primary').removeClass('disabled-field').find('input, select, button').prop('disabled', false);
            snSalvoAtual = 'N';
            snConsolidadoAtual = 'N';
            snCanceladoAtual = 'N';
            estaSalvo = false;
            aplicarEstadoTelaPorStatus();
            $('#tp_saida').trigger('change');
            $('#cd_produto').focus();
        }

        function carregarLotes(cd, onComplete) {
            $.get(BACKEND, { action: 'buscar_lotes_produto', cd_produto: cd }, function(res) {
                let options = '<option value="">Selecione o lote...</option>';
                if (Array.isArray(res) && res.length > 0) {
                    res.forEach(l => {
                        options += `<option value="${l.CD_LOTE}" data-nome="${l.IDENTIFICADOR_LOTE}" data-saldo="${l.SALDO}">Lote: ${l.IDENTIFICADOR_LOTE} (Saldo: ${l.SALDO})</option>`;
                    });
                    $('#sel_lote').html(options).prop('disabled', false).removeClass('disabled-field');
                } else {
                    $('#sel_lote').html('<option value="">Nenhum lote disponível</option>').prop('disabled', true).addClass('disabled-field');
                }
                if (typeof onComplete === 'function') onComplete();
            }, 'json');
        }

        $(document).ready(function() {
            // Carregar lista de unidades
            $.get(BACKEND, { action: 'listar_unidades' }, function(res) {
                if (Array.isArray(res)) {
                    let options = '';
                    res.forEach(u => {
                        options += `<option value="${u.CD_UNIDADE}" ${u.CD_UNIDADE == <?php echo $_SESSION['cd_unidade']; ?> ? 'selected' : ''}>${u.DESCRICAO}</option>`;
                    });
                    $('#cd_unidade_select').html(options);
                }
            }, 'json');

            // Atualizar cd_unidade hidden quando mudar select
            $('#cd_unidade_select').on('change', function() {
                $('#cd_unidade').val($(this).val());
            });

                        // Função para mostrar erro de produto não permitido
                        function mostrarErroProduto(msg) {
                            $('#desc_produto').addClass('is-invalid');
                            if ($('#erroProduto').length === 0) {
                                $('#desc_produto').after(`
                                    <div id="erroProduto" class="invalid-feedback d-flex align-items-center" style="display:block">
                                        <span>${msg}</span>
                                        <button type="button" id="closeErroProduto" style="background:none;border:none;font-size:18px;line-height:1;margin-left:8px;cursor:pointer;">&times;</button>
                                    </div>
                                `);
                            } else {
                                $('#erroProduto span').text(msg);
                                $('#erroProduto').show();
                            }
                            $('#closeErroProduto').off('click').on('click', function() {
                                limparErroProduto();
                            });
                        }
                        function limparErroProduto() {
                            $('#desc_produto').removeClass('is-invalid');
                            $('#erroProduto').hide();
                        }
                        // Remove erro ao digitar codigo ou descricao (bind unico)
                        $('#cd_produto, #desc_produto').on('input', function() {
                            limparErroProduto();
                        });
            // Define data de hoje e data de 30 dias atrás por padrão nos filtros
            const hoje = new Date();
            const treintaDiasAtras = new Date(hoje.getTime() - 30 * 24 * 60 * 60 * 1000);
            const formatarData = (d) => d.toISOString().split('T')[0];
            $('#filtroDataInicio').val(formatarData(treintaDiasAtras));
            $('#filtroDataFim').val(formatarData(hoje));

            function atualizarEstadoFiltrosSaida() {
                $('#filtroDataInicio, #filtroDataFim').prop('disabled', !$('#chkFiltroData').is(':checked'));
                $('#filtroTipoSaida').prop('disabled', !$('#chkFiltroTipo').is(':checked'));
                $('#filtroDestinoSaida').prop('disabled', !$('#chkFiltroDestino').is(':checked'));
                $('#filtroStatusSaida').prop('disabled', !$('#chkFiltroStatus').is(':checked'));
            }

            $('#chkFiltroData, #chkFiltroTipo, #chkFiltroDestino, #chkFiltroStatus').on('change', atualizarEstadoFiltrosSaida);
            $('#modalPesquisarSaida').on('show.bs.modal', atualizarEstadoFiltrosSaida);
            atualizarEstadoFiltrosSaida();

            resetarFormulario();
            $('#btnNovaSaida').click(resetarFormulario);

            // Lógica de tipo de saída
            $('#tp_saida').change(function() {
                const tp = $(this).val();
                $('#cd_paciente, #nome_paciente, #cd_departamento, #nome_departamento').val('');
                
                if (tp === 'P') { // Paciente
                    $('#rowPaciente').show().removeClass('disabled-field').find('input').prop('disabled', false);
                    $('#rowDepartamento').hide().addClass('disabled-field').find('input').prop('disabled', true);
                } else if (tp === 'D') { // Departamento
                    $('#rowPaciente').hide().addClass('disabled-field').find('input').prop('disabled', true);
                    $('#rowDepartamento').show().removeClass('disabled-field').find('input').prop('disabled', false);
                } else { // C, Q, V
                    $('#rowPaciente').hide().addClass('disabled-field').find('input').prop('disabled', true);
                    $('#rowDepartamento').hide().addClass('disabled-field').find('input').prop('disabled', true);
                }
                marcarComoPendenteEdicao();
            }).trigger('change');

            // --- BUSCAS NOS MODAIS ---
            let paginaPacienteAtual = 0;
            let totalPaginasPaciente = 0;
            let paginaSaidaAtual = 0;
            let totalPaginasSaida = 0;

            function renderPaginacaoPaciente() {
                const container = $('#paginasPaciente');
                container.empty();

                if (totalPaginasPaciente <= 1) {
                    $('#paginacaoPaciente').hide();
                    return;
                }

                $('#paginacaoPaciente').show();

                const inicio = Math.max(0, paginaPacienteAtual - 2);
                const fim = Math.min(totalPaginasPaciente - 1, inicio + 4);

                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaPacienteAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-paciente" data-pagina="${i}">${i + 1}</button>`);
                }

                $('#btnPacienteAnterior').prop('disabled', paginaPacienteAtual === 0);
                $('#btnPacienteProxima').prop('disabled', paginaPacienteAtual >= totalPaginasPaciente - 1);
                $('#btnPacienteUltima').prop('disabled', paginaPacienteAtual >= totalPaginasPaciente - 1);
            }

            function configurarCampoBuscaPaciente() {
                const tipo = $('#tipoBuscaPaciente').val();
                const input = $('#inputBuscaPaciente');

                input.val('');
                paginaPacienteAtual = 0;
                totalPaginasPaciente = 0;

                if (tipo === 'data_nascimento') {
                    input.attr('type', 'date');
                    input.attr('placeholder', '');
                } else {
                    input.attr('type', 'text');
                    if (tipo === 'nome') input.attr('placeholder', 'Digite o nome do paciente...');
                    if (tipo === 'cpf') input.attr('placeholder', 'Digite o CPF...');
                    if (tipo === 'sus') input.attr('placeholder', 'Digite o código SUS...');
                }

                $('#resultadoPaciente').empty();
                $('#paginacaoPaciente').hide();
            }

            function obterFiltrosBuscaSaida() {
                return {
                    usarFiltroData: $('#chkFiltroData').is(':checked'),
                    usarFiltroTipo: $('#chkFiltroTipo').is(':checked'),
                    usarFiltroDestino: $('#chkFiltroDestino').is(':checked'),
                    usarFiltroStatus: $('#chkFiltroStatus').is(':checked'),
                    dataInicio: $('#filtroDataInicio').val(),
                    dataFim: $('#filtroDataFim').val(),
                    tipo: $('#filtroTipoSaida').val(),
                    destino: ($('#filtroDestinoSaida').val() || '').trim(),
                    status: $('#filtroStatusSaida').val()
                };
            }

            function renderPaginacaoSaida() {
                const container = $('#paginasSaida');
                container.empty();

                if (totalPaginasSaida <= 1) {
                    $('#paginacaoSaida').hide();
                    return;
                }

                $('#paginacaoSaida').show();

                const inicio = Math.max(0, paginaSaidaAtual - 2);
                const fim = Math.min(totalPaginasSaida - 1, inicio + 4);

                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaSaidaAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-saida" data-pagina="${i}">${i + 1}</button>`);
                }

                $('#btnSaidaAnterior').prop('disabled', paginaSaidaAtual === 0);
                $('#btnSaidaProxima').prop('disabled', paginaSaidaAtual >= totalPaginasSaida - 1);
                $('#btnSaidaUltima').prop('disabled', paginaSaidaAtual >= totalPaginasSaida - 1);
            }

            function executarBuscaSaidas(pagina = 0) {
                const filtros = obterFiltrosBuscaSaida();

                if (filtros.usarFiltroData && (!filtros.dataInicio || !filtros.dataFim)) {
                    return Swal.fire('Aviso', 'Preencha as datas de início e fim', 'warning');
                }
                if (filtros.usarFiltroTipo && !filtros.tipo) {
                    return Swal.fire('Aviso', 'Selecione um tipo para filtrar', 'warning');
                }
                if (filtros.usarFiltroDestino && !filtros.destino) {
                    return Swal.fire('Aviso', 'Informe um destino para filtrar', 'warning');
                }
                if (filtros.usarFiltroStatus && !filtros.status) {
                    return Swal.fire('Aviso', 'Selecione um status para filtrar', 'warning');
                }

                $.get(BACKEND, {
                    action: 'listar_saidas_por_periodo',
                    usar_filtro_data: filtros.usarFiltroData ? 'S' : 'N',
                    data_inicio: filtros.dataInicio,
                    data_fim: filtros.dataFim,
                    usar_filtro_tipo: filtros.usarFiltroTipo ? 'S' : 'N',
                    tipo_saida: filtros.tipo,
                    usar_filtro_destino: filtros.usarFiltroDestino ? 'S' : 'N',
                    destino: filtros.destino,
                    usar_filtro_status: filtros.usarFiltroStatus ? 'S' : 'N',
                    status_saida: filtros.status,
                    pagina: pagina
                }, function(res) {
                    $('#resultadoSaida').html(res.html || '');
                    paginaSaidaAtual = Number(res.pagina || 0);
                    totalPaginasSaida = Number(res.totalPaginas || 0);

                    if (res.mostrarPacienteAcamado) {
                        $('#thPacienteSaida').show();
                    } else {
                        $('#thPacienteSaida').hide();
                    }

                    renderPaginacaoSaida();
                }, 'json').fail(function() {
                    $('#resultadoSaida').html('<tr><td colspan="6">Erro ao buscar saídas. Tente novamente.</td></tr>');
                    $('#thPacienteSaida').hide();
                    $('#paginacaoSaida').hide();
                });
            }

            function executarBuscaPaciente(pagina = 0) {
                const tipo = $('#tipoBuscaPaciente').val();
                const termo = ($('#inputBuscaPaciente').val() || '').trim();

                if (!termo) {
                    $('#resultadoPaciente').empty();
                    $('#paginacaoPaciente').hide();
                    return;
                }

                if (tipo !== 'data_nascimento' && termo.length < 3) {
                    $('#paginacaoPaciente').hide();
                    return;
                }

                $.get(BACKEND, { action: 'buscar_paciente', tipo: tipo, termo: termo, pagina: pagina }, function(res) {
                    $('#resultadoPaciente').html(res.html || '');
                    paginaPacienteAtual = Number(res.pagina || 0);
                    totalPaginasPaciente = Number(res.totalPaginas || 0);
                    renderPaginacaoPaciente();
                }, 'json');
            }

            $('#tipoBuscaPaciente').on('change', configurarCampoBuscaPaciente);
            $('#inputBuscaPaciente').on('input', debounce(function() {
                executarBuscaPaciente(0);
            }, 300));
            $('#inputBuscaPaciente').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    executarBuscaPaciente(0);
                }
            });
            $('#modalPesquisarPaciente').on('show.bs.modal', function() {
                configurarCampoBuscaPaciente();
            });
            $('#btnPacienteAnterior').on('click', function() {
                if (paginaPacienteAtual > 0) {
                    executarBuscaPaciente(paginaPacienteAtual - 1);
                }
            });
            $('#btnPacienteProxima').on('click', function() {
                if (paginaPacienteAtual < totalPaginasPaciente - 1) {
                    executarBuscaPaciente(paginaPacienteAtual + 1);
                }
            });
            $('#btnPacienteUltima').on('click', function() {
                if (totalPaginasPaciente > 0) {
                    executarBuscaPaciente(totalPaginasPaciente - 1);
                }
            });
            $('#paginasPaciente').on('click', '.btn-pagina-paciente', function() {
                const pagina = Number($(this).data('pagina'));
                executarBuscaPaciente(pagina);
            });
            // Novo handler para botão selecionar paciente
            $('#resultadoPaciente').on('click', '.selecionar-paciente', function() {
                const codigo = $(this).data('codigo');
                const nome = $(this).data('nome');
                $('#cd_paciente').val(codigo);
                $('#nome_paciente').val(nome);
                marcarComoPendenteEdicao();
                $('#modalPesquisarPaciente').modal('hide');
            });

            function buscarPacientePorCodigo(exibirMensagemNaoEncontrado = true) {
                const tpSaida = $('#tp_saida').val();
                const cdPaciente = ($('#cd_paciente').val() || '').trim();

                if (tpSaida !== 'P') return;

                if (!cdPaciente) {
                    $('#nome_paciente').val('');
                    return;
                }

                $.get(BACKEND, { action: 'buscar_paciente_por_codigo', cd_paciente: cdPaciente }, function(resp) {
                    if (resp && resp.success && resp.paciente) {
                        $('#cd_paciente').val(resp.paciente.CD_PACIENTE);
                        $('#nome_paciente').val(resp.paciente.NOME || '');
                        marcarComoPendenteEdicao();
                        return;
                    }

                    $('#nome_paciente').val('');
                    if (exibirMensagemNaoEncontrado) {
                        Swal.fire('Aviso', 'Paciente não encontrado.', 'warning');
                    }
                }, 'json').fail(function() {
                    $('#nome_paciente').val('');
                    Swal.fire('Erro', 'Não foi possível buscar o paciente.', 'error');
                });
            }

            $('#cd_paciente').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    buscarPacientePorCodigo(true);
                }
            });

            $('#cd_paciente').on('change', function() {
                buscarPacientePorCodigo(false);
            });

            // Busca de departamentos
            let paginaDeptAtual = 0;
            let termoBuscaDept = '';

            function carregarDepartamentos(pagina = 0) {
                const nome = $('#inputBuscaDepartamento').val();
                $.get(BACKEND, { action: 'buscar_departamento', nome: nome, pagina: pagina }, function(res) {
                    if (res.html) {
                        $('#resultadoDepartamento').html(res.html);
                        paginaDeptAtual = pagina;
                        termoBuscaDept = nome;
                        
                        // Atualizar estado dos botões
                        $('#btnPaginaAnterior').prop('disabled', res.pagina === 0);
                        $('#btnProximaPagina').prop('disabled', !res.temProxima);
                        $('#infoPaginacao').text(`Página ${res.pagina + 1}`);
                        
                        // Re-vincular evento dos botões de seleção
                        $('#resultadoDepartamento').off('click').on('click', '.selecionar-departamento', function() {
                            const codigo = $(this).data('codigo');
                            const nome = $(this).data('nome');
                            $('#cd_departamento').val(codigo);
                            $('#nome_departamento').val(nome);
                            marcarComoPendenteEdicao();
                            $('#modalPesquisarDepartamento').modal('hide');
                        });
                    }
                }, 'json');
            }

            // Ao abrir modal de departamento
            $('#modalPesquisarDepartamento').on('show.bs.modal', function() {
                if ($('#resultadoDepartamento').html() === '') {
                    carregarDepartamentos(0);
                }
            });

            // Eventos de busca e paginação
            $('#inputBuscaDepartamento').on('input', debounce(function() {
                carregarDepartamentos(0);
            }, 300));

            $('#btnProximaPagina').on('click', function() {
                carregarDepartamentos(paginaDeptAtual + 1);
            });

            $('#btnPaginaAnterior').on('click', function() {
                if (paginaDeptAtual > 0) {
                    carregarDepartamentos(paginaDeptAtual - 1);
                }
            });

            // Limpar modal ao fechar
            $('#modalPesquisarDepartamento').on('hidden.bs.modal', function() {
                $('#inputBuscaDepartamento').val('');
                paginaDeptAtual = 0;
            });

            $('#inputBuscaProduto').on('input', debounce(function() {
                if($(this).val().length >= 3) {
                    $.get(BACKEND, { action: 'buscar_produto', nome: $(this).val() }, h => $('#resultadoProduto').html(h));
                }
            }, 300));
            $('#resultadoProduto').on('click', '.selecionar-produto', function() {
                const cdProduto = $(this).data('codigo');
                const nomeProd  = $(this).data('nome');
                const unidade   = $(this).data('unidade');
                const snLote    = $(this).data('sn-lote') || 'N';
                $.get(BACKEND, { action: 'buscar_produto_por_codigo', cd_produto: cdProduto }, function(r) {
                    if ($('#tp_saida').val() === 'C' && typeof r.SN_CONSUMO !== 'undefined' && r.SN_CONSUMO !== 'S') {
                        Swal.fire('Atenção', 'Esse produto não pode ser dispensado para consumo, apenas para paciente. Selecione outro produto.', 'warning');
                        $('#cd_produto, #desc_produto, #uni_con, #sn_lote_val').val('');
                        $('#sel_lote').html('<option value="">N/A</option>').prop('disabled', true).addClass('disabled-field');
                        $('#modalPesquisarProduto').modal('hide');
                        $('#cd_produto').focus();
                        return;
                    }
                    $('#cd_produto').val(cdProduto);
                    $('#desc_produto').val(nomeProd);
                    $('#uni_con').val(unidade);
                    $('#sn_lote_val').val(snLote);
                    if (snLote === 'S') {
                        $('#sel_lote').prop('disabled', false).removeClass('disabled-field');
                        carregarLotes(cdProduto);
                    } else {
                        $('#sel_lote').prop('disabled', true).addClass('disabled-field').html('<option value="">Buscando...</option>');
                        $.get(BACKEND, { action: 'saldo_total_produto', cd_produto: cdProduto }, function(resp) {
                            const saldo = resp.SALDO ?? 0;
                            $('#sel_lote').html(`<option value="null" data-nome="SEM LOTE" data-saldo="${saldo}">SEM LOTE (Saldo: ${saldo})</option>`);
                        }, 'json');
                    }
                    $('#modalPesquisarProduto').modal('hide');
                }, 'json');
            });

            // --- BUSCA SAÍDAS POR PERÍODO ---
            $('#btnBuscarSaidas').click(function() {
                executarBuscaSaidas(0);
            });

            $('#btnSaidaAnterior').on('click', function() {
                if (paginaSaidaAtual > 0) {
                    executarBuscaSaidas(paginaSaidaAtual - 1);
                }
            });

            $('#btnSaidaProxima').on('click', function() {
                if (paginaSaidaAtual < totalPaginasSaida - 1) {
                    executarBuscaSaidas(paginaSaidaAtual + 1);
                }
            });

            $('#btnSaidaUltima').on('click', function() {
                if (totalPaginasSaida > 0) {
                    executarBuscaSaidas(totalPaginasSaida - 1);
                }
            });

            $('#paginasSaida').on('click', '.btn-pagina-saida', function() {
                const pagina = Number($(this).data('pagina'));
                executarBuscaSaidas(pagina);
            });
            function carregarSaidaSelecionada(cdSaidaPro) {
                $('#modalPesquisarSaida').modal('hide');

                $.get(BACKEND, { action: 'buscar_saida_por_codigo', cd_sai_pro: cdSaidaPro }, function(res) {
                    if(res.error) { Swal.fire('Erro', res.error, 'error'); return; }

                    const saida = res.saida;
                    const itens = res.itens;

                    $('#cd_sai_pro').val(saida.CD_SAI_PRO);
                    $('#cd_sai_pro_hidden').val(saida.CD_SAI_PRO);
                    $('#dt_saida').val(new Date(saida.DT_SAIDA).toLocaleDateString('pt-BR'));
                    $('#tp_saida').val(saida.TP_SAIDA).trigger('change');
                    $('#cd_paciente').val(saida.CD_PACIENTE);
                    $('#nome_paciente').val(saida.NOME_PACIENTE || '');
                    $('#cd_departamento').val(saida.CD_CEN_CUSTO);
                    $('#nome_departamento').val(saida.NOME_DEPARTAMENTO || '');
                    $('#cd_unidade_select').val(saida.CD_UNIDADE);
                    $('#cd_unidade').val(saida.CD_UNIDADE);
                    $('#observacao').val(saida.OBSERVACAO || '');

                    $('#itensSaida').empty();
                    let htmlItens = '';
                    itens.forEach(item => {
                        htmlItens += `
                            <tr data-cd_lote="${item.CD_LOTE}" data-codigo="${item.CD_PRODUTO}">
                                <td>${item.CD_PRODUTO}</td>
                                <td>${item.NOME} <br><small class="text-primary">Lote: ${item.IDENTIFICADOR_LOTE || 'SEM LOTE'}</small></td>
                                <td>${item.UNI_CON}</td>
                                <td class="item-qtd">${item.QUANTIDADE}</td>
                                <td><button type="button" class="btn btn-danger btn-sm remover-item">X</button></td>
                            </tr>
                        `;
                    });
                    $('#itensSaida').html(htmlItens);

                    snSalvoAtual = saida.SN_SALVO || 'N';
                    snConsolidadoAtual = saida.SN_CONSOLIDADO || 'N';
                    snCanceladoAtual = saida.CANCELADO || 'N';
                    estaSalvo = (snSalvoAtual === 'S');
                    aplicarEstadoTelaPorStatus();
                }, 'json');
            }

            $('#resultadoSaida').on('click', '.btn-selecionar-saida', function() {
                carregarSaidaSelecionada($(this).data('codigo'));
            });

            // --- TECLADO ---
            $('#formSaida').on('keydown', e => { if (e.keyCode == 13) e.preventDefault(); });

            $('#cd_produto').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    if (!$(this).val()) return;
                    navegarPorEnter = true;
                    $(this).trigger('change');
                }
            });

            $('#sel_lote').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    $('#quantidade').focus().select();
                }
            });

            $('#quantidade').on('keydown', e => { if (e.keyCode == 13) { e.preventDefault(); $('#btnAdicionar').click(); } });

            $('#cd_produto').on('change', function() {
                let cd = $(this).val();
                if(!cd) return;
                $.get(BACKEND, { action: 'buscar_produto_por_codigo', cd_produto: cd }, function(r) {
                    if(r.CD_PRODUTO) {
                        if ($('#tp_saida').val() === 'C' && typeof r.SN_CONSUMO !== 'undefined' && r.SN_CONSUMO !== 'S') {
                            Swal.fire('Atenção', 'Esse produto não pode ser dispensado para consumo, apenas para paciente. Selecione outro produto.', 'warning');
                            $('#cd_produto, #desc_produto, #uni_con, #sn_lote_val').val('');
                            $('#sel_lote').html('<option value="">N/A</option>').prop('disabled', true).addClass('disabled-field');
                            navegarPorEnter = false;
                            $('#cd_produto').focus();
                            return;
                        }
                        $('#desc_produto').val(r.NOME); $('#uni_con').val(r.UNI_CON);
                        const sn = r.SN_LOTE_VAL ? r.SN_LOTE_VAL : 'N';
                        $('#sn_lote_val').val(sn);
                        if(sn === 'S') {
                            $('#sel_lote').prop('disabled', false).removeClass('disabled-field');
                            carregarLotes(cd, function() {
                                if (navegarPorEnter) { navegarPorEnter = false; $('#sel_lote').focus(); }
                            });
                        } else {
                            $('#sel_lote').prop('disabled', true).addClass('disabled-field').html('<option value="">Buscando...</option>');
                            $.get(BACKEND, { action: 'saldo_total_produto', cd_produto: cd }, function(resp) {
                                const saldo = resp.SALDO ?? 0;
                                $('#sel_lote').html(`<option value="null" data-nome="SEM LOTE" data-saldo="${saldo}">SEM LOTE (Saldo: ${saldo})</option>`);
                                if (navegarPorEnter) { navegarPorEnter = false; $('#quantidade').focus().select(); }
                            }, 'json');
                        }
                    }
                    else { Swal.fire('Erro', 'Não encontrado', 'error'); navegarPorEnter = false; $('#cd_produto').val('').focus(); }
                }, 'json');
            });

            $('#btnAdicionar').click(function() {
                limparErroProduto();
                const sn = $('#sn_lote_val').val() || 'N';
                const cd_lote = $('#sel_lote').val();
                const qtd = parseFloat($('#quantidade').val()) || 0;
                const cd_produto = $('#cd_produto').val();
                if (qtd <= 0) return Swal.fire('Aviso', 'Quantidade inválida!', 'warning');

                // Validação Consumo Interno
                if ($('#tp_saida').val() === 'C') {
                    $.get('cadastro_produto.php', { action: 'buscar', cd_produto: cd_produto }, function(r) {
                        if (!r.CD_PRODUTO) {
                            mostrarErroProduto('Produto não encontrado.');
                            return;
                        }
                        if (typeof r.SN_CONSUMO !== 'undefined' && r.SN_CONSUMO !== 'S') {
                            mostrarErroProduto('Produto não permitido para saída de consumo interno.');
                            return;
                        }
                        // Se permitido, prossegue com a adição
                        adicionarItemSaida();
                    }, 'json');
                    return;
                }
                adicionarItemSaida();

                function adicionarItemSaida() {
                    if (sn === 'S') {
                        if (!cd_lote || cd_lote === '') return Swal.fire('Aviso', 'Produto exige lote. Selecione um lote!', 'warning');
                        const saldoLote = parseFloat($('#sel_lote option:selected').data('saldo')) || 0;
                        if (qtd > saldoLote) return Swal.fire('Saldo insuficiente no lote (Disponível: ' + saldoLote + ')', '', 'error');
                    } else {
                        // Produto sem controle de lote — pegamos o saldo disponível no option (preenchido ao carregar)
                        const saldoTotal = parseFloat($('#sel_lote option:selected').data('saldo')) || 0;
                        if (qtd > saldoTotal) return Swal.fire('Saldo insuficiente (Disponível: ' + saldoTotal + ')', '', 'error');
                    }

                    $('#itensSaida').append(`
                        <tr data-cd_lote="${cd_lote}" data-codigo="${$('#cd_produto').val()}">
                            <td>${$('#cd_produto').val()}</td>
                            <td>${$('#desc_produto').val()} <br><small class="text-primary">Lote: ${$('#sel_lote option:selected').data('nome') || $('#sel_lote option:selected').text()}</small></td>
                            <td>${$('#uni_con').val()}</td>
                            <td class="item-qtd">${qtd}</td>
                            <td><button type="button" class="btn btn-danger btn-sm remover-item">X</button></td>
                        </tr>
                    `);
                    marcarComoPendenteEdicao();
                    // Limpa campos e desabilita lote por padrão
                    $('#desc_produto, #quantidade').val('');
                    $('#sel_lote').html('');
                    $('#cd_produto').val('').focus();
                    $('#sn_lote_val').val('');
                    $('#sel_lote').prop('disabled', true).addClass('disabled-field').html('<option value="">N/A</option>');
                }
            });

            $('#itensSaida').on('click', '.remover-item', function() {
                $(this).closest('tr').remove();
                marcarComoPendenteEdicao();
            });

            function coletarItensSaida() {
                let itens = [];
                $('#itensSaida tr').each(function() {
                    itens.push({
                        codigo: $(this).data('codigo'),
                        cd_lote: $(this).data('cd_lote'),
                        unidade: $(this).find('td:eq(2)').text(),
                        quantidade: $(this).find('.item-qtd').text()
                    });
                });
                return itens;
            }

            function montarMensagemRetirada30Dias(retiradas) {
                if (!Array.isArray(retiradas) || retiradas.length === 0) {
                    return '';
                }

                const linhas = retiradas.map(function(r) {
                    const itensTxt = Array.isArray(r.itens) ? r.itens.join(', ') : '';
                    return `Este paciente retirou os itens ${itensTxt} na unidade ${r.cd_unidade} (${r.descricao_unidade}) no dia ${r.dt_saida}. Menos de 30 dias.`;
                });

                return `${linhas.join('<br><br>')}<br><br>Deseja confirmar a movimentação?`;
            }

            function executarSalvarSaida(tp_saida, itens) {
                $('#btnSalvar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');
                $.post(BACKEND, {
                    acao: 'salvar_saida',
                    cd_sai_pro: $('#cd_sai_pro_hidden').val(),
                    cd_usuario: '<?php echo $_SESSION['cd_usuario']; ?>',
                    dt_saida: $('#dt_saida').val(),
                    tp_saida: tp_saida,
                    cd_paciente: $('#cd_paciente').val() || null,
                    cd_departamento: $('#cd_departamento').val() || null,
                    cd_unidade: $('#cd_unidade').val(),
                    observacao: $('#observacao').val(),
                    itens: JSON.stringify(itens)
                }, r => {
                    $('#btnSalvar').prop('disabled', false).html('<i class="fas fa-save"></i> Salvar');
                    if(r.success) {
                        const codigo = r.cd_sai_pro || '';
                        $('#cd_sai_pro').val(codigo);
                        $('#cd_sai_pro_hidden').val(codigo);
                        snSalvoAtual = r.SN_SALVO || 'S';
                        snConsolidadoAtual = r.SN_CONSOLIDADO || 'N';
                        snCanceladoAtual = 'N';
                        estaSalvo = true;
                        aplicarEstadoTelaPorStatus();
                        Swal.fire('Sucesso!', 'Saída Nº ' + codigo + ' salva com sucesso.', 'success');
                    }
                    else Swal.fire('Erro', r.error, 'error');
                }, 'json').fail(function() {
                    $('#btnSalvar').prop('disabled', false).html('<i class="fas fa-save"></i> Salvar');
                    Swal.fire('Erro', 'Falha ao comunicar com o servidor.', 'error');
                });
            }

            $('#btnSalvar').click(function() {
                const tp_saida = $('#tp_saida').val();
                
                // Validações obrigatórias conforme tipo
                if (tp_saida === 'P' && !$('#cd_paciente').val()) {
                    return Swal.fire('Aviso', 'Informe o código do paciente para saída tipo Paciente', 'warning');
                }
                if (tp_saida === 'D' && !$('#cd_departamento').val()) {
                    return Swal.fire('Aviso', 'Informe o departamento para saída tipo Departamento', 'warning');
                }

                const itens = coletarItensSaida();
                if(!itens.length) return Swal.fire('Aviso', 'Adicione itens!', 'warning');

                if (tp_saida === 'P') {
                    $.get(BACKEND, {
                        action: 'validar_paciente_30_dias',
                        cd_paciente: $('#cd_paciente').val(),
                        dt_saida: $('#dt_saida').val(),
                        cd_sai_pro: $('#cd_sai_pro_hidden').val(),
                        itens: JSON.stringify(itens)
                    }, function(resp) {
                        if (!resp || resp.success === false) {
                            Swal.fire('Erro', (resp && resp.error) ? resp.error : 'Falha ao validar histórico de saída do paciente.', 'error');
                            return;
                        }

                        if (resp.possui_retirada_30_dias) {
                            Swal.fire({
                                title: 'Atenção',
                                html: montarMensagemRetirada30Dias(resp.retiradas),
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Sim',
                                cancelButtonText: 'Não'
                            }).then((res) => {
                                if (res.isConfirmed) {
                                    executarSalvarSaida(tp_saida, itens);
                                }
                            });
                            return;
                        }

                        executarSalvarSaida(tp_saida, itens);
                    }, 'json');
                    return;
                }

                executarSalvarSaida(tp_saida, itens);
            });

            $('#btnConsolidar').click(function() {
                const id = $('#cd_sai_pro_hidden').val() || $('#cd_sai_pro').val();
                if (!id) {
                    Swal.fire('Atenção', 'Salve a saída antes de consolidar.', 'warning');
                    return;
                }
                if (!(snSalvoAtual === 'S' && snConsolidadoAtual === 'N')) {
                    Swal.fire('Atenção', 'A saída já está consolidada ou ainda não foi salva.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Confirmar consolidação?',
                    text: 'Após consolidar, não será mais possível editar os itens.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Consolidar',
                    cancelButtonText: 'Cancelar'
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    $('#btnConsolidar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Consolidando...');
                    $.post(BACKEND, { acao: 'consolidar_saida', cd_sai_pro: id }, function(r) {
                        $('#btnConsolidar').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Consolidar');
                        if (r.success) {
                            snSalvoAtual = r.SN_SALVO || 'S';
                            snConsolidadoAtual = r.SN_CONSOLIDADO || 'S';
                            snCanceladoAtual = 'N';
                            estaSalvo = true;
                            aplicarEstadoTelaPorStatus();
                            Swal.fire('Sucesso', 'Saída consolidada com sucesso.', 'success');
                        } else {
                            Swal.fire('Erro', r.error || 'Falha ao consolidar.', 'error');
                        }
                    }, 'json').fail(function() {
                        $('#btnConsolidar').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Consolidar');
                        Swal.fire('Erro', 'Falha ao comunicar com o servidor.', 'error');
                    });
                });
            });

            $('#btnCancelarSaida').click(function() {
                const id = $('#cd_sai_pro_hidden').val() || $('#cd_sai_pro').val();
                if (!id) {
                    Swal.fire('Atenção', 'Selecione ou salve uma saída antes de cancelar.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Cancelar Saída?',
                    text: snConsolidadoAtual === 'S'
                        ? 'A saída está consolidada. O sistema vai devolver os itens ao estoque.'
                        : 'A saída será inutilizada sem movimentar estoque.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, Cancelar Saída',
                    cancelButtonText: 'Voltar'
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    $.post(BACKEND, { acao: 'cancelar_saida', cd_sai_pro: id }, function(r) {
                        if (r.success) {
                            snCanceladoAtual = 'S';
                            snSalvoAtual = 'N';
                            snConsolidadoAtual = 'N';
                            estaSalvo = true;
                            aplicarEstadoTelaPorStatus();
                            Swal.fire('Sucesso', 'Saída cancelada com sucesso.', 'success');
                        } else {
                            Swal.fire('Erro', r.error || 'Falha ao cancelar a saída.', 'error');
                        }
                    }, 'json');
                });
            });

            $('#btnImprimir').click(function() {
                const id = $('#cd_sai_pro_hidden').val() || $('#cd_sai_pro').val();
                if (!id) {
                    Swal.fire('Atenção', 'Selecione ou salve uma saída antes de imprimir.', 'warning');
                    return;
                }
                window.open('../relatorios/r_saida_documento.php?id=' + id, '_blank');
            });

            $('#formSaida').on('submit', function(e) {
                e.preventDefault();
                $('#btnSalvar').click();
            });

            $('#cd_unidade_select, #observacao').on('change', function() {
                marcarComoPendenteEdicao();
            });
        });
    </script>
</body>
</html>