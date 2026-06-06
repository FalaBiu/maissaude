<?php
session_start();
if (!isset($_SESSION['cd_usuario'])) {
    // Redirecionar para o login se não estiver logado
    header('Location: ../../login.php');
    exit();
}
$cd_usuario = $_SESSION['cd_usuario'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Produtos - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .form-group { margin-bottom: 0.5rem; }
        .form-group label { font-size: 0.875rem; margin-bottom: 0.25rem; }
        .form-control-sm { height: calc(1.5em + 0.5rem + 2px); padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2 id="formTitle">Cadastro de Produto</h2>
        
        <div class="mb-3 mt-5">
            <button type="button" class="btn btn-success" id="btnNovo">Novo</button>
        </div>

        <form id="formProduto" autocomplete="off">
            <input type="hidden" id="acao" name="acao" value="salvar">
            <input type="hidden" id="cd_usuario" name="cd_usuario" value="<?php echo $cd_usuario; ?>">

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_produto">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_produto" name="cd_produto" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-9">
                    <label for="nome">Nome do Produto</label>
                    <input type="text" class="form-control form-control-sm" id="nome" name="nome" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="uni_con">Unidade de Consumo</label>
                    <input type="text" class="form-control form-control-sm" id="uni_con" name="uni_con">
                </div>
                <div class="form-group col-md-3">
                    <label for="custo">Custo</label>
                    <input type="number" step="0.0000001" class="form-control form-control-sm" id="custo" name="custo">
                </div>
                <div class="form-group col-md-3">
                    <label for="data">Data Cadastro</label>
                    <input type="text" class="form-control form-control-sm" id="data" name="data" readonly>
                </div>
            </div>

            <div class="form-row mt-3">
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_paciente" name="sn_paciente">
                        <label class="form-check-label" for="sn_paciente">
                            Uso Paciente
                        </label>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_consumo" name="sn_consumo">
                        <label class="form-check-label" for="sn_consumo">
                            Uso Consumo
                        </label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" form="formProduto" class="btn btn-primary mr-2" id="btnSalvar">Salvar</button>
                <button type="button" class="btn btn-danger" id="btnExcluir">Excluir</button>
            </div>
        </form>
    </div>

    <!-- Modal de Pesquisa de Produto -->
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
                        <input type="text" class="form-control" id="buscarNomeProduto" placeholder="Digite o nome do produto para buscar">
                    </div>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nome</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaProdutos">
                            <!-- Resultados da busca -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const BACKEND_URL = 'cadastro_produto.php';

        function limparFormulario() {
            $('#formProduto')[0].reset();
            $('#cd_produto').val('');
            $('#data').val(new Date().toLocaleDateString('pt-BR'));
            $('#btnExcluir').prop('disabled', true);
            $('#nome').focus();
        }

        function carregarProduto(cd_produto) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar', cd_produto: cd_produto },
                dataType: 'json',
                success: function(produto) {
                    if (produto.error) {
                        Swal.fire('Erro', produto.error, 'error');
                        return;
                    }
                    $('#cd_produto').val(produto.CD_PRODUTO);
                    $('#nome').val(produto.NOME);
                    $('#uni_con').val(produto.UNI_CON);
                    $('#custo').val(produto.CUSTO);
                    $('#data').val(new Date(produto.DATA).toLocaleDateString('pt-BR'));
                    $('#sn_paciente').prop('checked', produto.SN_PACIENTE === 'S');
                    $('#sn_consumo').prop('checked', produto.SN_CONSUMO === 'S');

                    // Habilita o botão de excluir apenas se não houver movimentação
                    if (produto.has_movimento) {
                        $('#btnExcluir').prop('disabled', true).attr('title', 'Este produto não pode ser excluído pois possui movimentações.');
                    } else {
                        $('#btnExcluir').prop('disabled', false).attr('title', '');
                    }
                    $('#modalPesquisarProduto').modal('hide');
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar os dados do produto.', 'error');
                }
            });
        }

        $(document).ready(function() {
            limparFormulario();

            // Botão Novo
            $('#btnNovo').click(function() {
                limparFormulario();
                $.ajax({
                    url: BACKEND_URL,
                    method: 'GET',
                    data: { action: 'novo_codigo' },
                    success: function(novo_codigo) {
                        $('#cd_produto').val(novo_codigo);
                    }
                });
            });

            // Salvar (Submit do formulário)
            $('#formProduto').submit(function(e) {
                e.preventDefault();
                
                var formData = $(this).serializeArray();
                // Adiciona valores dos checkboxes
                formData.push({name: 'sn_paciente', value: $('#sn_paciente').is(':checked') ? 'S' : 'N'});
                formData.push({name: 'sn_consumo', value: $('#sn_consumo').is(':checked') ? 'S' : 'N'});

                $.ajax({
                    url: BACKEND_URL,
                    method: 'POST',
                    data: $.param(formData),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Sucesso!', response.message, 'success');
                            if (response.cd_produto) {
                                $('#cd_produto').val(response.cd_produto);
                            }
                            $('#btnExcluir').prop('disabled', false);
                        } else {
                            Swal.fire('Erro!', response.message, 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Erro', 'Ocorreu um erro de comunicação.', 'error');
                    }
                });
            });

            // Excluir
            $('#btnExcluir').click(function() {
                var cd_produto = $('#cd_produto').val();
                if (!cd_produto) return;

                Swal.fire({
                    title: 'Tem certeza?',
                    text: "Você não poderá reverter isso!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: BACKEND_URL,
                            method: 'POST',
                            data: { acao: 'excluir', cd_produto: cd_produto },
                            dataType: 'json',
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire('Excluído!', response.message, 'success');
                                    limparFormulario();
                                } else {
                                    Swal.fire('Erro!', response.message, 'error');
                                }
                            }
                        });
                    }
                });
            });

            // Busca no Modal
            $('#buscarNomeProduto').on('keyup', function() {
                var nome = $(this).val();
                if (nome.length < 3) {
                    $('#tabelaProdutos').empty();
                    return;
                }
                $.ajax({
                    url: BACKEND_URL,
                    method: 'GET',
                    data: { action: 'buscar_lista', nome: nome },
                    dataType: 'json',
                    success: function(produtos) {
                        var tabela = $('#tabelaProdutos');
                        tabela.empty();
                        if (produtos.length > 0) {
                            produtos.forEach(function(p) {
                                tabela.append(
                                    `<tr>
                                        <td>${p.CD_PRODUTO}</td>
                                        <td>${p.NOME}</td>
                                        <td><button class="btn btn-primary btn-sm btn-selecionar" data-id="${p.CD_PRODUTO}">Selecionar</button></td>
                                    </tr>`
                                );
                            });
                        } else {
                            tabela.append('<tr><td colspan="3">Nenhum produto encontrado.</td></tr>');
                        }
                    }
                });
            });

            // Selecionar item do modal
            $('#tabelaProdutos').on('click', '.btn-selecionar', function() {
                var cd_produto = $(this).data('id');
                carregarProduto(cd_produto);
            });
        });
    </script>
</body>
</html>