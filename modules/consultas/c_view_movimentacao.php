<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php'; 
verificaAcesso(['A', 'G', 'U', 'O']);

$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_sessao = $_SESSION['cd_unidade'];

// Busca as unidades vinculadas ao usuário na tabela USUARIO_UNIDADE
$sql_unid = "SELECT U.CD_UNIDADE, U.DESCRICAO 
             FROM USUARIO_UNIDADE UU
             JOIN UNIDADE U ON UU.CD_UNIDADE = U.CD_UNIDADE
             WHERE UU.CD_USUARIO = :CD_USUARIO
             ORDER BY U.DESCRICAO ASC";
$stmt_unid = $pdo->prepare($sql_unid);
$stmt_unid->bindValue(':CD_USUARIO', $cd_usuario);
$stmt_unid->execute();
$minhas_unidades = $stmt_unid->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Movimentações - MaisSaúde</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .badge-E { background-color: #28a745; color: white; } 
        .badge-S { background-color: #dc3545; color: white; } 
        .badge-D { background-color: #ffc107; color: black; } 
        .badge-T { background-color: #17a2b8; color: white; }
        .table-responsive { max-height: 600px; overflow-y: auto; }
    </style>
</head>
<body class="p-4">
    <div class="container-fluid">
        <h3><i class="fas fa-exchange-alt"></i> Consulta de Movimentação de Estoque</h3>
        
        <div class="card shadow-sm my-3">
            <div class="card-body p-3">
                <form id="formConsulta" class="form-row align-items-end">
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Início</label>
                        <input type="date" name="DT_INICIO" class="form-control form-control-sm" value="<?= date('Y-m-01'); ?>" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Fim</label>
                        <input type="date" name="DT_FIM" class="form-control form-control-sm" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="mb-0 small font-weight-bold">Unidade</label>
                        <select name="CD_UNIDADE" class="form-control form-control-sm" required>
                            <?php foreach ($minhas_unidades as $unid): ?>
                                <option value="<?= $unid['CD_UNIDADE']; ?>" <?= ($unid['CD_UNIDADE'] == $cd_unidade_sessao) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($unid['DESCRICAO']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Produto</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="cd_produto" name="CD_PRODUTO" class="form-control" placeholder="Todos">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" data-toggle="modal" data-target="#modalProduto">...</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Tipo</label>
                        <select name="TP_MOVIMENTACAO" class="form-control form-control-sm">
                            <option value="T">TODOS</option>
                            <option value="E">ENTRADA</option>
                            <option value="S">SAÍDA</option>
                            <option value="D">DEVOLUÇÃO</option>
                        </select>
                    </div>
                    <div class="col-md-1 mb-2">
                        <button type="submit" class="btn btn-primary btn-sm btn-block"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div id="grid-resultados" class="table-responsive">
                <table class="table table-sm table-hover table-bordered mb-0">
                    <thead class="thead-dark">
                        <tr>
                            <th>Data</th>
                            <th>Produto</th>
                            <th class="text-center">Tipo</th>
                            <th class="text-right">Qtd</th>
                            <th>Origem</th>
                            <th>Usuario</th>
                            <th>Destino</th>
                            <th class="text-center">Transf?</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td colspan="8" class="text-center text-muted p-4">Selecione os filtros e clique em buscar.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalProduto" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar Produto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close text-white">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="text" id="termoProduto" class="form-control mb-3" placeholder="Digite no mínimo 3 caracteres...">
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover table-sm table-bordered">
                            <thead class="thead-light"><tr><th>Cód</th><th>Nome</th><th>Ação</th></tr></thead>
                            <tbody id="listaProdutos"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#formConsulta').submit(function(e) {
                e.preventDefault();
                $('#grid-resultados').html('<div class="p-5 text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Consultando banco de dados...</div>');
                $.post('c_movimentacao.php', $(this).serialize(), function(data) {
                    $('#grid-resultados').html(data);
                });
            });

            $('#termoProduto').on('keyup', function() {
                var termo = $(this).val();
                if(termo.length >= 3) {
                    $.get('c_saldo_unidade.php', { action: 'buscar_produto', termo: termo }, function(data) {
                        let html = '';
                        data.forEach(p => {
                            html += `<tr>
                                <td>${p.CD_PRODUTO}</td>
                                <td>${p.NOME}</td>
                                <td><button class="btn btn-sm btn-primary btn-selecionar-prod" data-id="${p.CD_PRODUTO}">Selecionar</button></td>
                            </tr>`;
                        });
                        $('#listaProdutos').html(html || '<tr><td colspan="3" class="text-center">Nenhum produto encontrado.</td></tr>');
                    }, 'json');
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