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
    <title>Ajuste de Lotes - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .form-group label { font-weight: bold; font-size: 0.9rem; }
        .table-lotes input { font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="container-fluid p-4">
        <h3>Ajuste de Lotes</h3>
        <hr>

        <div class="card mb-3 shadow-sm">
            <div class="card-body">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-2">
                        <label>Cód. Produto</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="cd_produto">
                            <div class="input-group-append">
                                <button class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Produto</label>
                        <input type="text" class="form-control form-control-sm" id="nome_produto" readonly placeholder="Busque pelo código ou modal">
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-light"><strong>Lotes Registrados</strong></div>
            <div class="card-body p-0">
                <table class="table table-sm table-hover table-lotes mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th width="70">ID</th>
                            <th>Fornecedor</th>
                            <th>Identificador (Lote)</th>
                            <th width="180">Validade</th>
                            <th width="100" class="text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody id="listaLotes">
                        <tr><td colspan="5" class="text-center p-4 text-muted">Aguardando busca de produto...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalPesquisarProduto" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5>Pesquisar Produto</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control mb-3" id="inputBuscaModal" placeholder="Digite o nome do produto...">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th width="50">Sel</th><th>Cód</th><th>Nome</th></tr></thead>
                        <tbody id="resultadoBuscaModal"></tbody>
                    </table>
                </div>
                <div class="modal-footer"><button class="btn btn-primary" id="btnConfirmarProduto">Confirmar</button></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const BACKEND = 'ajusta_lote.php';

        function carregarTabelaLotes() {
            const cd = $('#cd_produto').val();
            if (!cd) return;

            $.get(BACKEND, { action: 'listar_lotes', cd_produto: cd }, function(res) {
                let html = '';
                if (res.length > 0) {
                    res.forEach(l => {
                        html += `
                        <tr data-id="${l.CD_LOTE}">
                            <td>${l.CD_LOTE}</td>
                            <td><small>${l.NOME_FORNECEDOR}</small></td>
                            <td><input type="text" class="form-control form-control-sm lote-val" value="${l.IDENTIFICADOR_LOTE}"></td>
                            <td><input type="date" class="form-control form-control-sm validade-val" value="${l.DT_VALIDADE}"></td>
                            <td class="text-center">
                                <button class="btn btn-success btn-sm btn-salvar" title="Salvar"><i class="fas fa-save"></i></button>
                            </td>
                        </tr>`;
                    });
                } else { html = '<tr><td colspan="5" class="text-center">Sem lotes para este produto.</td></tr>'; }
                $('#listaLotes').html(html);
            }, 'json');
        }

        $(document).ready(function() {
            // Busca por Código (Enter)
            $('#cd_produto').on('keydown', function(e) {
                if (e.key === 'Enter') {
                    $.get(BACKEND, { action: 'buscar_produto_por_codigo', cd_produto: $(this).val() }, function(r) {
                        if (r.CD_PRODUTO) {
                            $('#nome_produto').val(r.NOME);
                            carregarTabelaLotes();
                        } else { Swal.fire('Erro', 'Produto não encontrado', 'error'); }
                    }, 'json');
                }
            });

            // Modal: Busca ao digitar
            $('#inputBuscaModal').on('input', function() {
                if ($(this).val().length >= 3) {
                    $.get(BACKEND, { action: 'buscar_produto', nome: $(this).val() }, function(html) {
                        $('#resultadoBuscaModal').html(html);
                    });
                }
            });

            // Modal: Confirmar
            $('#btnConfirmarProduto').click(function() {
                let s = $('input[name="produtoSelecionado"]:checked');
                if (s.length) {
                    $('#cd_produto').val(s.val());
                    $('#nome_produto').val(s.data('nome'));
                    $('#modalPesquisarProduto').modal('hide');
                    carregarTabelaLotes();
                }
            });

            // Ação de Salvar
            $(document).on('click', '.btn-salvar', function() {
                const tr = $(this).closest('tr');
                $.post(BACKEND, {
                    acao: 'editar_lote',
                    cd_lote: tr.data('id'),
                    identificador_lote: tr.find('.lote-val').val(),
                    dt_validade: tr.find('.validade-val').val()
                }, function(r) {
                    if (r.success) {
                        Swal.fire({ icon: 'success', title: 'Salvo!', timer: 1000, showConfirmButton: false });
                    } else { Swal.fire('Erro', r.error, 'error'); }
                }, 'json');
            });
        });
    </script>
</body>
</html>