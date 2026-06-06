<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A', 'G', 'U', 'O']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Consulta Analitica de Entrada - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .table-responsive { max-height: 600px; overflow-y: auto; }
        .cursor-pointer { cursor: pointer; }
        @media print {
            body { background-color: #fff; }
            .d-print-none { display: none !important; }
            .card { box-shadow: none !important; }
            .container-fluid { padding: 0 !important; }
        }
    </style>
</head>
<body class="p-4">
    <div class="container-fluid">
        <h3><i class="fas fa-file-invoice"></i> Consulta Analitica de Entradas</h3>

        <div class="card shadow-sm my-3 d-print-none">
            <div class="card-body p-3">
                <form id="formConsulta" class="form-row align-items-end">
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Inicio</label>
                        <input type="date" name="DT_INICIO" class="form-control form-control-sm" value="<?= date('Y-m-01'); ?>" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Fim</label>
                        <input type="date" name="DT_FIM" class="form-control form-control-sm" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Tipo</label>
                        <select name="TP_ENTRADA" class="form-control form-control-sm">
                            <option value="">TODOS</option>
                            <option value="F">FISCAL (NOTA)</option>
                            <option value="A">AJUSTE</option>
                            <option value="E">EMPRESTIMO</option>
                            <option value="D">DOACAO</option>
                        </select>
                    </div>
                    <div class="col-md-1 mb-2">
                        <label class="mb-0 small font-weight-bold">Cod. Forn.</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="CD_FORNECEDOR" name="CD_FORNECEDOR" class="form-control" readonly>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" data-toggle="modal" data-target="#modalFornecedor">...</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mb-0 small font-weight-bold">Fornecedor</label>
                        <input type="text" id="NM_FORNECEDOR" class="form-control form-control-sm" readonly placeholder="Opcional">
                    </div>
                    <div class="col-md-1 mb-2">
                        <button type="submit" class="btn btn-primary btn-sm btn-block" title="Buscar"><i class="fas fa-search"></i></button>
                    </div>
                    <div class="col-md-1 mb-2">
                        <button type="button" class="btn btn-info btn-sm btn-block" id="BTN_IMPRIMIR" title="Imprimir"><i class="fas fa-print"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div id="grid-resultados" class="p-2">
                <div class="text-center text-muted p-4">Selecione os filtros e clique em buscar.</div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalFornecedor" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar Fornecedor</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="text" id="TERMO_FORNECEDOR" class="form-control mb-3" placeholder="Digite o nome ou codigo do fornecedor...">
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover table-sm table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>Codigo</th>
                                    <th>Nome</th>
                                    <th>CNPJ</th>
                                    <th>Acao</th>
                                </tr>
                            </thead>
                            <tbody id="LISTA_FORNECEDORES"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" id="BTN_LIMPAR_FORNECEDOR">Limpar filtro</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BACKEND = 'c_entrada_produto.php';

        $(document).ready(function() {
            $('#formConsulta').on('submit', function(e) {
                e.preventDefault();
                $('#grid-resultados').html('<div class="p-5 text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Consultando entradas...</div>');
                $.post(BACKEND, $(this).serialize(), function(html) {
                    $('#grid-resultados').html(html);
                });
            });

            $('#BTN_IMPRIMIR').on('click', function() {
                window.print();
            });

            $('#TERMO_FORNECEDOR').on('keyup', function() {
                const termo = $(this).val().trim();
                if (termo.length < 2) {
                    $('#LISTA_FORNECEDORES').html('');
                    return;
                }

                $.get(BACKEND, { action: 'buscar_fornecedor', termo: termo }, function(data) {
                    let html = '';
                    data.forEach(function(f) {
                        html += `<tr>
                            <td>${f.CD_FORNECEDOR}</td>
                            <td>${f.NOME}</td>
                            <td>${f.CNPJ || '-'}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary BTN_SELECT_FORNECEDOR"
                                    data-codigo="${f.CD_FORNECEDOR}"
                                    data-nome="${$('<div>').text(f.NOME).html()}">
                                    Selecionar
                                </button>
                            </td>
                        </tr>`;
                    });

                    $('#LISTA_FORNECEDORES').html(html || '<tr><td colspan="4" class="text-center text-muted">Nenhum fornecedor encontrado.</td></tr>');
                }, 'json');
            });

            $(document).on('click', '.BTN_SELECT_FORNECEDOR', function() {
                $('#CD_FORNECEDOR').val($(this).data('codigo'));
                $('#NM_FORNECEDOR').val($(this).data('nome'));
                $('#modalFornecedor').modal('hide');
            });

            $('#BTN_LIMPAR_FORNECEDOR').on('click', function() {
                $('#CD_FORNECEDOR').val('');
                $('#NM_FORNECEDOR').val('');
                $('#TERMO_FORNECEDOR').val('');
                $('#LISTA_FORNECEDORES').html('');
                $('#modalFornecedor').modal('hide');
            });

            $('#modalFornecedor').on('shown.bs.modal', function() {
                $('#TERMO_FORNECEDOR').focus();
            });
        });
    </script>
</body>
</html>
