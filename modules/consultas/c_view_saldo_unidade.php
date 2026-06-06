<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Consulta de Saldo - MaisSaúde</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .estoque-critico { color: #dc3545; font-weight: bold; background-color: #fff5f5 !important; }
        .col-conferencia { display: none; } 
        @media print {
            .d-print-none { display: none !important; }
            .col-conferencia { display: table-cell !important; width: 100px; }
            .print-header { display: block !important; border-bottom: 2px solid #000; margin-bottom: 20px; }
        }
        .print-header { display: none; }
    </style>
</head>
<body class="p-4">
    <div class="container-fluid">
        <div class="print-header">
            <h4>MaisSaúde - Relatório de Conferência</h4>
            <p>Unidade: <span id="unidadePrint">---</span> | Data: <?= date('d/m/Y H:i') ?></p>
        </div>

        <h3 class="d-print-none"><i class="fas fa-boxes"></i> Saldo por Unidade</h3>
        
        <div class="card shadow-sm my-2 d-print-none">
            <div class="card-body p-2">
                <form id="formFiltro" class="form-row align-items-end">
                    <div class="col-md-3 mb-1">
                        <label class="mb-0 small">Unidade</label>
                        <select id="selectUnidade" class="form-control form-control-sm" required>
                            <option value="">Selecione...</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-1">
                        <label class="mb-0 small">Produto</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="cd_produto" class="form-control" placeholder="Cód.">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" data-toggle="modal" data-target="#modalProduto">...</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-auto mb-1">
                        <label class="mb-0 small">Filtros</label>
                        <div class="d-flex align-items-center" style="height: calc(1.5em + 0.5rem + 2px);">
                            <div class="form-check form-check-inline mr-2">
                                <input type="checkbox" id="chkPaciente" class="form-check-input">
                                <label class="form-check-label small" for="chkPaciente">Paciente</label>
                            </div>
                            <div class="form-check form-check-inline mr-2">
                                <input type="checkbox" id="chkConsumo" class="form-check-input">
                                <label class="form-check-label small" for="chkConsumo">Consumo</label>
                            </div>
                            <div class="form-check form-check-inline mr-2">
                                <input type="checkbox" id="chkUbs" class="form-check-input">
                                <label class="form-check-label small" for="chkUbs">UBS</label>
                            </div>
                            <div class="form-check form-check-inline mr-0">
                                <input type="checkbox" id="chkAbaixoIdeal" class="form-check-input">
                                <label class="form-check-label small" for="chkAbaixoIdeal">Baixo</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-auto mb-1">
                        <label class="mb-0 small">Lote</label>
                        <select id="selLote" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="S">Sim</option>
                            <option value="N">Não</option>
                        </select>
                    </div>
                    <div class="col-md-auto mb-1">
                        <label class="mb-0 small">Zerado</label>
                        <select id="selZerado" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="S">Sim</option>
                            <option value="N">Não</option>
                        </select>
                    </div>
                    <div class="col-md-auto mb-1">
                        <button type="submit" class="btn btn-primary btn-sm" title="Consultar"><i class="fas fa-search"></i></button>
                        <button type="button" class="btn btn-info btn-sm" onclick="window.print()" title="Imprimir"><i class="fas fa-print"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>Cód</th>
                        <th>Produto</th>
                        <th class="text-center">Mín</th>
                        <th class="text-center">Ideal</th>
                        <th class="text-center">Saldo</th>
                        <th class="col-conferencia">Conferência</th>
                    </tr>
                </thead>
                <tbody id="resultadoSaldo">
                    <tr><td colspan="6" class="text-center">Selecione os filtros.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal de Busca de Produto -->
    <div class="modal fade" id="modalProduto" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar Produto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="text" id="termoProduto" class="form-control mb-3" placeholder="Digite o nome do produto...">
                    <table class="table table-hover table-sm table-bordered">
                        <thead><tr><th>Cód</th><th>Nome</th><th>Ação</th></tr></thead>
                        <tbody id="listaProdutos"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            $.get('c_saldo_unidade.php', { action: 'listar_unidades' }, function(data) {
                data.forEach(u => $('#selectUnidade').append(`<option value="${u.CD_UNIDADE}">${u.DESCRICAO}</option>`));
            });

            $('#formFiltro').on('submit', function(e) {
                e.preventDefault();
                const params = {
                    action: 'consultar_saldo',
                    unidade: $('#selectUnidade').val(),
                    paciente: $('#chkPaciente').is(':checked') ? 'S' : 'N',
                    consumo: $('#chkConsumo').is(':checked') ? 'S' : 'N',
                    sn_ubs: $('#chkUbs').is(':checked') ? 'S' : 'N',
                    lote_val: $('#selLote').val(),
                    zerado: $('#selZerado').val(),
                    abaixo_ideal: $('#chkAbaixoIdeal').is(':checked') ? 'S' : 'N',
                    cd_produto: $('#cd_produto').val()
                };

                $('#resultadoSaldo').html('<tr><td colspan="6" class="text-center">Carregando...</td></tr>');

                $.get('c_saldo_unidade.php', params, function(data) {
                    if(data.error) { alert(data.error); return; }
                    let html = '';
                    if(data.length > 0) $('#unidadePrint').text(data[0].NOME_UNIDADE);
                    
                    data.forEach(i => {
                        let saldo = parseFloat(i.SALDO) || 0;
                        let minima = parseFloat(i.QT_MINIMA) || 0;
                        let classeCritica = (saldo < minima) ? 'estoque-critico' : '';
                        
                        html += `<tr>
                            <td>${i.CD_PRODUTO}</td>
                            <td>${i.PRODUTO}</td>
                            <td class="text-center">${i.QT_MINIMA}</td>
                            <td class="text-center">${i.QT_IDEAL}</td>
                            <td class="text-center ${classeCritica}">${saldo}</td>
                            <td class="col-conferencia"></td>
                        </tr>`;
                    });
                    $('#resultadoSaldo').html(html || '<tr><td colspan="6" class="text-center">Sem dados.</td></tr>');
                });
            });

            // Busca de produto no modal
            $('#termoProduto').on('keyup', function() {
                var termo = $(this).val();
                if(termo.length >= 3) {
                    $.get('c_saldo_unidade.php', { action: 'buscar_produto', termo: termo }, function(data) {
                        if(data.error) {
                            $('#listaProdutos').html('<tr><td colspan="3" class="text-danger">ERRO: ' + data.error + '</td></tr>');
                            console.error("Erro na busca de produto:", data.error);
                            return;
                        }
                        let html = '';
                        data.forEach(p => {
                            html += `<tr>
                                <td>${p.CD_PRODUTO}</td>
                                <td>${p.NOME}</td>
                                <td><button class="btn btn-sm btn-primary btn-selecionar-prod" data-id="${p.CD_PRODUTO}">Selecionar</button></td>
                            </tr>`;
                        });
                        $('#listaProdutos').html(html || '<tr><td colspan="3">Nenhum produto encontrado.</td></tr>');
                    }, 'json').fail(function(xhr, status, error) {
                        $('#listaProdutos').html('<tr><td colspan="3" class="text-danger">ERRO na requisição: ' + error + '</td></tr>');
                        console.error("Erro na requisição:", xhr.responseText);
                    });
                }
            });

            $(document).on('click', '.btn-selecionar-prod', function() {
                $('#cd_produto').val($(this).data('id'));
                $('#modalProduto').modal('hide');
            });
        });
    </script>
</body>
</html>