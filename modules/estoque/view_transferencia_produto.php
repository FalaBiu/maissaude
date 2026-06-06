<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
$cd_unidade_origem = $_SESSION['cd_unidade'] ?? null;
$descricao_unidade_origem = $_SESSION['descricao_unidade'] ?? null;
$cd_usuario = $_SESSION['cd_usuario'] ?? null;
$data_hoje_servidor = date('Y-m-d');

if (!$cd_unidade_origem || !$descricao_unidade_origem || !$cd_usuario) {
    echo "Erro: Informações de sessão incompletas. Faça login novamente.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transferência de Produtos - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .disabled-field { background-color: #e9ecef; opacity: 0.7; pointer-events: none; }
        .form-group { margin-bottom: 0.5rem; }
        .form-group label { font-size: 0.875rem; margin-bottom: 0.25rem; font-weight: bold; }
        .form-control-sm { height: calc(1.5em + 0.5rem + 2px); padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table-sm { font-size: 0.875rem; }
        #sel_lote { background-color: #fff9c4; border: 1px solid #fbc02d; }
        .btn-sm { width: auto !important; }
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
    <div class="container-fluid p-4">
        <h2 id="formTitle">Transferência de Produtos</h2>
        <div class="mb-3 text-left">
            <button type="button" class="btn btn-success btn-sm" id="novaTransferencia"><i class="fas fa-plus"></i> Nova Transferência</button>
        </div>
        
        <form id="formTransferencia" method="post" autocomplete="off">
            <input type="hidden" name="acao" value="salvar_transferencia">
            <input type="hidden" id="cd_usuario" name="cd_usuario" value="<?php echo $cd_usuario; ?>">
            <input type="hidden" id="cd_unidade_origem" name="cd_unidade_origem" value="<?php echo $cd_unidade_origem; ?>">
            <input type="hidden" id="cd_trans_pro_hidden" name="cd_trans_pro" value="">

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-2">
                            <label>Código</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="cd_trans_pro" readonly>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" id="pesquisarTransferencia" data-toggle="modal" data-target="#modalPesquisarTransferencia">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-2">
                            <label>Data/Hora</label>
                            <input type="text" class="form-control form-control-sm" id="dt_transferencia" readonly>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Origem</label>
                            <input type="text" class="form-control form-control-sm disabled-field" value="<?php echo $descricao_unidade_origem; ?>" readonly>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Destino</label>
                            <div class="input-group input-group-sm">
                                <input type="hidden" id="cd_unidade_destino" name="cd_unidade_destino"> 
                                <input type="text" class="form-control" id="descricao_unidade_destino" placeholder="Selecione o destino..." readonly required>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" id="pesquisarUnidadeDestino" data-toggle="modal" data-target="#modalPesquisarUnidade">...</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-1">
                            <label>Cód</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="cd_produto">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" id="pesquisarProduto" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Descrição</label>
                            <input type="text" class="form-control form-control-sm" id="descricao_produto" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Lote / Validade / Saldo</label>
                            <select class="form-control form-control-sm" id="sel_lote">
                                <option value="">Selecione...</option>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label>Unid</label>
                            <input type="text" class="form-control form-control-sm" id="uni_con" readonly>
                        </div>
                        <div class="form-group col-md-2">
                            <label>Qtda</label>
                            <input type="number" class="form-control form-control-sm" id="quantidade">
                        </div>
                        <div class="form-group col-md-1">
                            <button type="button" class="btn btn-primary btn-sm btn-block" style="height: 31px;" id="adicionarItem"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <table class="table table-bordered table-sm table-hover bg-white">
                <thead class="thead-dark">
                    <tr><th class="text-center" width="60">Num</th><th width="80">Cód</th><th>Produto / Lote</th><th width="100">Unid</th><th class="text-center" width="100">Qtda</th><th class="text-center" width="80">Ação</th></tr>
                </thead>
                <tbody id="itensTransferencia"></tbody>
            </table>

            <div class="text-left mt-4">
                <button type="button" class="btn btn-primary btn-sm px-4 mr-2" id="btnSalvar" style="height: 40px;"><i class="fas fa-save"></i> Salvar</button>
                <button type="button" class="btn btn-warning btn-sm px-4 mr-2" id="btnConsolidar" style="height: 40px;"><i class="fas fa-check-circle"></i> Consolidar</button>
                <button type="button" class="btn btn-danger btn-sm px-4 mr-2" id="btnCancelarTransferencia" style="height: 40px;"><i class="fas fa-ban"></i> Cancelar</button>
                <button type="button" class="btn btn-info btn-sm px-4" id="btnImprimir" style="height: 40px;"><i class="fas fa-print"></i> Imprimir</button>
                <small id="statusTransferencia" class="ml-2 font-weight-bold text-muted">Status: PENDENTE</small>
            </div>
        </form>
    </div>

    <div class="modal fade" id="modalPesquisarUnidade" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Selecionar Unidade de Destino</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="buscarNomeUnidade" placeholder="Pesquise o nome da unidade...">
                    <table class="table table-sm table-bordered table-hover">
                        <thead class="bg-light"><tr><th width="100">Cód</th><th>Descrição</th><th width="120">Ação</th></tr></thead>
                        <tbody id="tabelaUnidades"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Pesquisar Produto</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="buscarNomeProduto" placeholder="Nome do produto...">
                    <table class="table table-sm table-bordered table-hover">
                        <thead class="bg-light"><tr><th width="100">Cód</th><th>Nome</th><th>Unid</th><th width="120">Ação</th></tr></thead>
                        <tbody id="tabelaProdutos"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarTransferencia" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Histórico de Transferências</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="form-row mb-3 align-items-end">
                        <div class="col-md-4">
                            <label class="small font-weight-bold">Filtrar por:</label>
                            <select class="form-control form-control-sm" id="tipoPesquisa">
                                <option value="data">Data</option>
                                <option value="destino">Destino</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="cont_pesquisa_data">
                            <div class="form-row">
                                <div class="col-6">
                                    <input type="date" class="form-control form-control-sm" id="pesquisarDataInicial" placeholder="Data Inicial">
                                </div>
                                <div class="col-6">
                                    <input type="date" class="form-control form-control-sm" id="pesquisarDataFinal" placeholder="Data Final">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6" id="cont_pesquisa_destino" style="display:none;"><select class="form-control form-control-sm" id="pesquisarTransferenciaDestino"></select></div>
                        <div class="col-md-2"><button class="btn btn-secondary btn-sm btn-block" id="btnFiltrarHistorico">Buscar</button></div>
                    </div>
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Código</th><th>Data</th><th>Destino</th><th>Status</th><th width="120">Ação</th></tr></thead>
                        <tbody id="listaTransferencias"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const BACKEND_URL = 'transferencia_produto.php'; 
        const CD_UNIDADE_ORIGEM = '<?php echo $cd_unidade_origem; ?>';
        const CD_USUARIO = '<?php echo $cd_usuario; ?>';
        const DATA_HOJE_SERVIDOR = '<?php echo $data_hoje_servidor; ?>';
        let estaSalvo = false;
        let snSalvoAtual = 'N';
        let snConsolidadoAtual = 'N';
        let snCanceladoAtual = 'N';

        function preencherDatasPesquisaHoje() {
            $('#pesquisarDataInicial').val(DATA_HOJE_SERVIDOR);
            $('#pesquisarDataFinal').val(DATA_HOJE_SERVIDOR);
        }

        function atualizarStatusVisual() {
            const statusEl = $('#statusTransferencia');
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

            $('#btnSalvar, #adicionarItem, #pesquisarUnidadeDestino, #pesquisarProduto').prop('disabled', !editavel);
            $('#cd_produto, #quantidade').prop('readonly', !editavel);
            $('#sel_lote').prop('disabled', !editavel);
            $('#descricao_unidade_destino').prop('readonly', true);
            $('#btnConsolidar').prop('disabled', !(snSalvoAtual === 'S' && snConsolidadoAtual === 'N' && snCanceladoAtual === 'N'));
            $('#btnCancelarTransferencia').prop('disabled', !($('#cd_trans_pro_hidden').val() || $('#cd_trans_pro').val()) || snCanceladoAtual === 'S');
            $('.remover-item').toggle(editavel);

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

        function atualizarGridItens() {
            const tbody = $('#itensTransferencia');
            const linhas = tbody.find('tr').get();

            linhas.sort(function(a, b) {
                const nomeA = String($(a).data('produto') || $(a).find('td:eq(2)').text() || '').toLocaleUpperCase('pt-BR');
                const nomeB = String($(b).data('produto') || $(b).find('td:eq(2)').text() || '').toLocaleUpperCase('pt-BR');
                return nomeA.localeCompare(nomeB, 'pt-BR');
            });

            tbody.append(linhas);
            tbody.find('tr').each(function(index) {
                $(this).find('td.col-num').text(index + 1);
            });
        }

        function resetarFormulario() {
            $('#formTransferencia')[0].reset();
            $('#cd_trans_pro_hidden').val('');
            $('#itensTransferencia').empty();
            $('#cd_trans_pro').val('');
            $('#dt_transferencia').val(new Date().toLocaleString('pt-BR'));
            $('#sel_lote').empty().append('<option value="">Selecione...</option>');
            estaSalvo = false;
            snSalvoAtual = 'N';
            snConsolidadoAtual = 'N';
            snCanceladoAtual = 'N';
            aplicarEstadoTelaPorStatus();
        }

        function carregarLotesProduto(cd_produto, sn_lote_val) {
            const select = $('#sel_lote');
            select.empty().append('<option value="">Buscando...</option>');
            if (sn_lote_val !== 'S') {
                select.append('<option value="null">SEM LOTE</option>').val('null').prop('disabled', true);
                return;
            }
            select.prop('disabled', false);
            $.get(BACKEND_URL, { action: 'listar_lotes_produto', cd_produto: cd_produto }, function(data) {
                select.empty().append('<option value="">Selecione o Lote...</option>');
                data.forEach(l => select.append(`<option value="${l.CD_LOTE}" data-saldo="${l.SALDO}">Lote: ${l.IDENTIFICADOR_LOTE} | Val: ${l.VALIDADE} (Saldo: ${l.SALDO})</option>`));
            }, 'json');
        }

        $(document).ready(function() {
            resetarFormulario();
            preencherDatasPesquisaHoje();
            $('#novaTransferencia').click(resetarFormulario);
            $('#modalPesquisarTransferencia').on('shown.bs.modal', preencherDatasPesquisaHoje);

            // Bloqueio Global do Enter para Submit
            $(window).keydown(function(e){ if(e.keyCode == 13) { e.preventDefault(); return false; } });

            // Enter no campo de código de produto
            $('#cd_produto').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    const cd = $(this).val();
                    if(!cd) return;
                    $.get(BACKEND_URL, { action: 'buscar_produto_por_codigo', cd_produto: cd }, function(r) {
                        if(r.CD_PRODUTO) {
                            $('#descricao_produto').val(r.NOME); $('#uni_con').val(r.UNI_CON);
                            carregarLotesProduto(r.CD_PRODUTO, r.SN_LOTE_VAL);
                        } else { Swal.fire('Erro', r.ERROR || r.error || 'Produto não encontrado', 'error'); }
                    }, 'json');
                }
            });

            // Enter no campo de quantidade
            $('#quantidade').on('keydown', function(e) { if (e.key === 'Enter') $('#adicionarItem').click(); });

            $('#tabelaProdutos').on('click', '.btn-selecionar-produto', function() {
                const btn = $(this);
                const codigo = btn.data('codigo');
                const nome = btn.data('nome');
                const unidade = btn.data('unidade');
                const snLote = btn.data('lote');

                $('#cd_produto').val(codigo);
                $('#descricao_produto').val(nome);
                $('#uni_con').val(unidade);
                carregarLotesProduto(codigo, snLote);
                $('#modalPesquisarProduto').modal('hide');
                $('#quantidade').focus();
            });

            $('#adicionarItem').click(function() {
                if (snConsolidadoAtual === 'S') return;
                const cd = $('#cd_produto').val(), qtda = parseInt($('#quantidade').val()), lote_id = $('#sel_lote').val(), saldo = parseInt($('#sel_lote option:selected').data('saldo')) || 0;
                const nomeProduto = $('#descricao_produto').val();
                if (!cd || !lote_id || isNaN(qtda) || qtda <= 0) { Swal.fire('Aviso', 'Preencha todos os campos', 'warning'); return; }
                if (lote_id !== 'null' && qtda > saldo) { Swal.fire('Saldo Insuficiente', '', 'error'); return; }
                
                $('#itensTransferencia').append(`<tr data-lote="${lote_id}" data-produto="${$('<div>').text(nomeProduto).html()}">
                    <td class="text-center col-num"></td><td>${cd}</td><td>${nomeProduto} <br><small>${$('#sel_lote option:selected').text()}</small></td>
                    <td>${$('#uni_con').val()}</td><td class="text-center font-weight-bold">${qtda}</td>
                    <td class="text-center"><button type="button" class="btn btn-danger btn-sm remover-item">X</button></td>
                </tr>`);
                marcarComoPendenteEdicao();
                atualizarGridItens();
                $('#cd_produto, #descricao_produto, #uni_con, #quantidade').val('');
                $('#sel_lote').empty().append('<option value="">Selecione...</option>');
                $('#cd_produto').focus();
            });

            $('#btnSalvar').click(function() {
                let itens = [];
                $('#itensTransferencia tr').each(function() {
                    itens.push({ CD_PRODUTO: $(this).find('td:eq(1)').text(), CD_LOTE: $(this).data('lote'), QUANTIDADE: $(this).find('td:eq(4)').text() });
                });
                if (!itens.length || !$('#cd_unidade_destino').val()) { Swal.fire('Erro', 'Verifique itens e destino', 'error'); return; }

                $.post(BACKEND_URL, {
                    acao: 'salvar_transferencia', cd_unidade_origem: CD_UNIDADE_ORIGEM, cd_unidade_destino: $('#cd_unidade_destino').val(),
                    cd_trans_pro: $('#cd_trans_pro_hidden').val(),
                    dt_transferencia: $('#dt_transferencia').val(), cd_usuario: CD_USUARIO, itens: JSON.stringify(itens)
                }, function(r) {
                    if (r.SUCCESS || r.success) {
                        const codigo = r.CD_TRANS_PRO || r.cd_trans_pro || '';
                        $('#cd_trans_pro').val(codigo);
                        $('#cd_trans_pro_hidden').val(codigo);
                        snSalvoAtual = r.SN_SALVO || r.sn_salvo || 'S';
                        snConsolidadoAtual = r.SN_CONSOLIDADO || r.sn_consolidado || 'N';
                        snCanceladoAtual = 'N';
                        estaSalvo = true;
                        aplicarEstadoTelaPorStatus();
                        Swal.fire('Sucesso', 'Transferência salva com sucesso.', 'success');
                    }
                    else { Swal.fire('Erro', r.ERROR || r.error || 'Falha ao salvar a transferência.', 'error'); }
                }, 'json');
            });

            $('#btnConsolidar').click(function() {
                const id = $('#cd_trans_pro_hidden').val() || $('#cd_trans_pro').val();
                if (!id) {
                    Swal.fire('Atenção', 'Salve a transferência antes de consolidar.', 'warning');
                    return;
                }

                if (!(snSalvoAtual === 'S' && snConsolidadoAtual === 'N')) {
                    Swal.fire('Atenção', 'A transferência já está consolidada ou ainda não foi salva.', 'warning');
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

                    $.post(BACKEND_URL, {
                        acao: 'consolidar_transferencia',
                        cd_trans_pro: id
                    }, function(r) {
                        if (r.SUCCESS || r.success) {
                            snSalvoAtual = r.SN_SALVO || r.sn_salvo || 'S';
                            snConsolidadoAtual = r.SN_CONSOLIDADO || r.sn_consolidado || 'S';
                            snCanceladoAtual = 'N';
                            estaSalvo = true;
                            aplicarEstadoTelaPorStatus();
                            Swal.fire('Sucesso', 'Transferência consolidada com sucesso.', 'success');
                        } else {
                            Swal.fire('Erro', r.ERROR || r.error || 'Falha ao consolidar.', 'error');
                        }
                    }, 'json');
                });
            });

            $('#btnImprimir').click(function() {
                const id = $('#cd_trans_pro').val();
                if (!estaSalvo) {
                    Swal.fire({ title: 'Não salvo!', text: 'Salvar e imprimir?', showCancelButton: true }).then((res) => {
                        if (res.isConfirmed) $('#btnSalvar').trigger('click'); // Simula clique no salvar
                    });
                } else { window.open('../relatorios/r_transferencia_estoque.php?id=' + id, '_blank'); }
            });

            $('#btnCancelarTransferencia').click(function() {
                const id = $('#cd_trans_pro_hidden').val() || $('#cd_trans_pro').val();
                if (!id) {
                    Swal.fire('Atenção', 'Selecione ou salve uma transferência antes de cancelar.', 'warning');
                    return;
                }

                Swal.fire({
                    title: 'Cancelar Transferência?',
                    text: snConsolidadoAtual === 'S'
                        ? 'A transferência está consolidada. O sistema vai reverter o movimento entre os estoques.'
                        : 'A transferência será inutilizada sem movimentar estoque.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, Cancelar Transferência',
                    cancelButtonText: 'Voltar'
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    $.post(BACKEND_URL, { acao: 'cancelar_transferencia', cd_trans_pro: id }, function(r) {
                        if (r.SUCCESS || r.success) {
                            snCanceladoAtual = 'S';
                            snSalvoAtual = 'N';
                            snConsolidadoAtual = 'N';
                            estaSalvo = true;
                            aplicarEstadoTelaPorStatus();
                            Swal.fire('Sucesso', 'Transferência cancelada com sucesso.', 'success');
                        } else {
                            Swal.fire('Erro', r.ERROR || r.error || 'Falha ao cancelar a transferência.', 'error');
                        }
                    }, 'json');
                });
            });

            // Resto dos Modais (Unidade / Histórico)
            $('#buscarNomeUnidade').on('input', function() {
                $.get(BACKEND_URL, { action: 'buscar_unidade', nome: $(this).val() }, function(r) {
                    const unidades = r.UNIDADES || r.unidades || [];
                    let h = '';
                    unidades.forEach(u => h += `<tr><td>${u.CD_UNIDADE}</td><td>${u.DESCRICAO}</td><td class="text-center"><button type="button" class="btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-unidade" data-codigo="${u.CD_UNIDADE}" data-descricao="${u.DESCRICAO}"><span class="icone-selecao" aria-hidden="true">&#10003;</span><span>Selecionar</span></button></td></tr>`);
                    if (!h) h = '<tr><td colspan="3" class="text-center text-muted">Nenhuma unidade encontrada.</td></tr>';
                    $('#tabelaUnidades').html(h);
                }, 'json');
            });
            $('#tabelaUnidades').on('click', '.btn-selecionar-unidade', function() {
                const btn = $(this);
                $('#cd_unidade_destino').val(btn.data('codigo'));
                $('#descricao_unidade_destino').val(btn.data('descricao'));
                marcarComoPendenteEdicao();
                $('#modalPesquisarUnidade').modal('hide');
            });
            $('#buscarNomeProduto').on('input', function() { $.get(BACKEND_URL, { action: 'buscar_produto', nome: $(this).val() }, function(h) { $('#tabelaProdutos').html(h); }); });
            $('#itensTransferencia').on('click', '.remover-item', function() {
                $(this).closest('tr').remove();
                marcarComoPendenteEdicao();
                atualizarGridItens();
            });
            
            // Histórico
            $('#tipoPesquisa').change(function() {
                if($(this).val() === 'data') { $('#cont_pesquisa_data').show(); $('#cont_pesquisa_destino').hide(); } 
                else { 
                    $('#cont_pesquisa_data').hide(); $('#cont_pesquisa_destino').show();
                    $.get(BACKEND_URL, { action: 'buscar_unidade', nome: '' }, function(r) {
                        let h = '<option value="">Selecione...</option>';
                        const unidades = r.UNIDADES || r.unidades || [];
                        unidades.forEach(u => h += `<option value="${u.CD_UNIDADE}">${u.DESCRICAO}</option>`);
                        $('#pesquisarTransferenciaDestino').html(h);
                    }, 'json');
                }
            });
            $('#btnFiltrarHistorico').click(function() {
                const tipo = $('#tipoPesquisa').val();
                let params = { action: 'buscar_transferencias', tipo: tipo };

                if (tipo === 'data') {
                    params.data_inicial = $('#pesquisarDataInicial').val();
                    params.data_final = $('#pesquisarDataFinal').val();
                    if (!params.data_inicial || !params.data_final) {
                        Swal.fire('Atenção', 'Por favor, preencha o intervalo de datas.', 'warning');
                        return;
                    }
                } else {
                    params.valor = $('#pesquisarTransferenciaDestino').val();
                }

                $.get(BACKEND_URL, params, function(res) {
                    const lista = Array.isArray(res) ? res : [];
                    if (!lista.length) {
                        $('#listaTransferencias').html('<tr><td colspan="5" class="text-center text-muted">Nenhuma transferência encontrada para o filtro informado.</td></tr>');
                        return;
                    }

                    let h = '';
                    lista.forEach(t => {
                        const status = t.STATUS_TRANSFERENCIA || 'PENDENTE';
                        let statusHtml = `<span class="font-weight-bold text-muted">${status}</span>`;
                        if (status === 'SALVO') {
                            statusHtml = '<span class="font-weight-bold text-danger">SALVO</span>';
                        } else if (status === 'CONSOLIDADO') {
                            statusHtml = '<span class="font-weight-bold text-primary">CONSOLIDADO</span>';
                        } else if (status === 'CANCELADO') {
                            statusHtml = '<span class="font-weight-bold text-danger">CANCELADO</span>';
                        }
                        h += `<tr><td>${t.CODIGO}</td><td>${t.DATA_TRANSFERENCIA}</td><td>${t.DESCRICAO_DESTINO}</td><td>${statusHtml}</td><td class="text-center"><button type="button" class="btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-transferencia" data-codigo="${t.CODIGO}"><span class="icone-selecao" aria-hidden="true">&#10003;</span><span>Selecionar</span></button></td></tr>`;
                    });
                    $('#listaTransferencias').html(h);
                }, 'json').fail(function(xhr) {
                    $('#listaTransferencias').html('<tr><td colspan="5" class="text-center text-danger">Erro ao buscar transferências.</td></tr>');
                    console.error('Erro buscar_transferencias:', xhr.responseText || xhr.statusText);
                });
            });
            $('#listaTransferencias').on('click', '.btn-selecionar-transferencia', function() {
                const id = $(this).data('codigo');
                $.get(BACKEND_URL, { action: 'buscar_transferencia', cd_trans_pro: id }, function(r) {
                    const transferencia = r.TRANSFERENCIA || r.transferencia || null;
                    const itens = r.ITENS || r.itens || [];
                    if (!transferencia) {
                        Swal.fire('Erro', 'Transferência não encontrada.', 'error');
                        return;
                    }
                    $('#itensTransferencia').empty();
                    $('#cd_trans_pro').val(transferencia.CD_TRANS_PRO);
                    $('#cd_trans_pro_hidden').val(transferencia.CD_TRANS_PRO);
                    $('#dt_transferencia').val(transferencia.DT_TRANSFERENCIA || '');
                    $('#cd_unidade_destino').val(transferencia.CD_UNIDADE_DESTINO || '');
                    $('#descricao_unidade_destino').val(transferencia.NOME_UNIDADE_DESTINO || transferencia.nome_unidade_destino || '');
                    let hItens = '';
                    itens.forEach(i => {
                        const nome = i.DESCRICAO_PRODUTO || i.descricao_produto || '';
                        hItens += `<tr data-lote="${i.CD_LOTE || ''}" data-produto="${$('<div>').text(nome).html()}"><td class="text-center col-num"></td><td>${i.CD_PRODUTO}</td><td>${nome} <br><small>${i.LOTE || i.lote || ''}</small></td><td>${i.UNI_CON}</td><td class="text-center">${i.QUANTIDADE}</td><td class="text-center"><button type="button" class="btn btn-danger btn-sm remover-item">X</button></td></tr>`;
                    });
                    $('#itensTransferencia').html(hItens);
                    atualizarGridItens();

                    snSalvoAtual = transferencia.SN_SALVO || transferencia.sn_salvo || 'N';
                    snConsolidadoAtual = transferencia.SN_CONSOLIDADO || transferencia.sn_consolidado || 'N';
                    snCanceladoAtual = transferencia.CANCELADO || transferencia.cancelado || 'N';
                    estaSalvo = (snSalvoAtual === 'S');
                    aplicarEstadoTelaPorStatus();

                    $('#modalPesquisarTransferencia').modal('hide');
                }, 'json');
            });
        });
    </script>
</body>
</html>