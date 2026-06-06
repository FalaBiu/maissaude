<?php
session_start();
if (!isset($_SESSION['cd_usuario'])) {
    header('Location: ../../modules/usuarios/view_login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Consulta Saldo por Lote - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container-fluid p-4">
        <h4 class="mb-4 text-secondary"><i class="fas fa-search-plus"></i> Consulta de Saldo por Lote</h4>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Unidade de Estoque</label>
                        <select id="select_unidade" class="form-control"></select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Produto</label>
                        <select id="select_produto" class="form-control" style="width: 100%;">
                            <option value="">Selecione ou digite o nome do produto...</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2 align-self-end">
                        <button class="btn btn-primary btn-block" id="btn_consultar">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white"><strong>Resultados (Saldo Positivo)</strong></div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Identificador do Lote</th>
                            <th>Data de Validade</th>
                            <th>Fornecedor</th>
                            <th class="text-right">Saldo na Unidade</th>
                        </tr>
                    </thead>
                    <tbody id="tabela_lotes">
                        <tr><td colspan="4" class="text-center p-5 text-muted">Utilize os filtros acima para visualizar o saldo detalhado.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        const BACKEND = 'c_saldo_lote.php';

        $(document).ready(function() {
            // Carrega Unidades permitidas
            $.get(BACKEND, { action: 'listar_unidades' }, function(res) {
                res.forEach(u => $('#select_unidade').append(`<option value="${u.CD_UNIDADE}">${u.DESCRICAO}</option>`));
            }, 'json');

            // Select2 para busca de produtos
            $('#select_produto').select2({
                ajax: {
                    url: BACKEND,
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ action: 'buscar_produto', termo: params.term }),
                    processResults: data => ({
                        results: data.map(p => ({ id: p.CD_PRODUTO, text: `${p.CD_PRODUTO} - ${p.NOME}` }))
                    }),
                    cache: true
                },
                minimumInputLength: 3,
                language: { inputTooShort: () => "Digite 3 ou mais caracteres..." }
            });

            $('#btn_consultar').click(function() {
                const unid = $('#select_unidade').val();
                const prod = $('#select_produto').val();

                if (!prod) {
                    $('#tabela_lotes').html('<tr><td colspan="4" class="text-center text-danger">Por favor, selecione um produto.</td></tr>');
                    return;
                }

                $('#tabela_lotes').html('<tr><td colspan="4" class="text-center p-5"><i class="fas fa-spinner fa-spin fa-2x"></i></td></tr>');

                $.get(BACKEND, { action: 'consultar_lotes', unidade: unid, cd_produto: prod }, function(res) {
                    let html = '';
                    if (res.length > 0) {
                        res.forEach(l => {
                            html += `
                                <tr>
                                    <td><span class="badge badge-info">${l.IDENTIFICADOR_LOTE}</span></td>
                                    <td>${l.VALIDADE}</td>
                                    <td><small class="text-muted">${l.FORNECEDOR}</small></td>
                                    <td class="text-right font-weight-bold text-primary">${l.SALDO}</td>
                                </tr>`;
                        });
                    } else {
                        html = '<tr><td colspan="4" class="text-center p-5">Nenhum lote com saldo positivo encontrado para este produto nesta unidade.</td></tr>';
                    }
                    $('#tabela_lotes').html(html);
                }, 'json');
            });
        });
    </script>
</body>
</html>