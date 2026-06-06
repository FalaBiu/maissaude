<?php
// 1. Importa a configuração de segurança
require_once '../../config/verifica_acesso.php';

// 2. CHAMA A FUNÇÃO (Isso é o que bloqueia o acesso!)
// Se o nível não for 'A', a função dentro do config vai exibir o card e dar exit;
verificaAcesso(['A','D']);

// 3. Se chegou aqui, o usuário é Admin
$cd_usuario = $_SESSION['cd_usuario'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Fornecedor - MaisSaude</title>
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
        <h2 id="formTitle">Cadastro de Fornecedor</h2>
        
        <div class="mb-3 mt-5">
            <button type="button" class="btn btn-success" id="btnNovo">Novo</button>
        </div>

        <form id="formFornecedor" autocomplete="off">
            <input type="hidden" id="acao" name="acao" value="salvar">
            
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_fornecedor">Código</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_fornecedor" name="cd_fornecedor" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="abrirModalBusca('nome')" title="Pesquisar Fornecedor">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label for="nome">Razão Social</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="nome" name="nome" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="abrirModalBusca('nome')" title="Pesquisar por Nome">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="cnpj">CNPJ</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cnpj" name="cnpj" required maxlength="14" placeholder="Somente números">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="abrirModalBusca('cnpj')" title="Pesquisar por CNPJ">...</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="nome_fantasia">Nome Fantasia</label>
                    <input type="text" class="form-control form-control-sm" id="nome_fantasia" name="nome_fantasia">
                </div>
                <div class="form-group col-md-6">
                    <label for="atividade">Ramo de Atividade</label>
                    <input type="text" class="form-control form-control-sm" id="atividade" name="atividade">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="endereco">Endereço</label>
                    <input type="text" class="form-control form-control-sm" id="endereco" name="endereco">
                </div>
                <div class="form-group col-md-4">
                    <label for="bairro">Bairro</label>
                    <input type="text" class="form-control form-control-sm" id="bairro" name="bairro">
                </div>
                <div class="form-group col-md-2">
                    <label for="telefone">Telefone</label>
                    <input type="text" class="form-control form-control-sm" id="telefone" name="telefone">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-5">
                    <label for="cidade">Cidade</label>
                    <input type="text" class="form-control form-control-sm" id="cidade" name="cidade">
                </div>
                <div class="form-group col-md-2">
                    <label for="uf">UF</label>
                    <input type="text" class="form-control form-control-sm" id="uf" name="uf" maxlength="2" style="text-transform: uppercase;">
                </div>
                <div class="form-group col-md-3">
                    <label for="dt_cadastro">Data Cadastro</label>
                    <input type="text" class="form-control form-control-sm" id="dt_cadastro" name="dt_cadastro" readonly>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" form="formFornecedor" class="btn btn-primary mr-2" id="btnSalvar">Salvar</button>
                <button type="button" class="btn btn-danger" id="btnExcluir">Excluir</button>
            </div>
        </form>
    </div>

    <!-- Modal de Pesquisa de Fornecedor -->
    <div class="modal fade" id="modalPesquisarFornecedor" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalLabel">Buscar Fornecedor</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label id="labelBusca" for="termoBusca">Termo de Busca</label>
                        <input type="text" class="form-control" id="termoBusca" placeholder="">
                        <small class="form-text text-muted">Digite pelo menos 3 caracteres para buscar.</small>
                    </div>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nome</th>
                                <th>CNPJ</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaFornecedores">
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
        const BACKEND_URL = 'cadastro_fornecedor.php';
        let tipoBuscaAtual = 'nome'; // 'nome' ou 'cnpj'

        function limparFormulario() {
            $('#formFornecedor')[0].reset();
            $('#cd_fornecedor').val('');
            $('#acao').val('salvar');
            $('#dt_cadastro').val(new Date().toLocaleDateString('pt-BR'));
            $('#btnExcluir').prop('disabled', true);
            $('#nome').focus();
        }

        function abrirModalBusca(tipo) {
            tipoBuscaAtual = tipo;
            $('#termoBusca').val('');
            $('#tabelaFornecedores').empty();
            
            if (tipo === 'nome') {
                $('#modalLabel').text('Buscar Fornecedor por Nome');
                $('#labelBusca').text('Nome do Fornecedor');
                $('#termoBusca').attr('placeholder', 'Digite o nome para buscar');
            } else {
                $('#modalLabel').text('Buscar Fornecedor por CNPJ');
                $('#labelBusca').text('CNPJ do Fornecedor');
                $('#termoBusca').attr('placeholder', 'Digite o CNPJ para buscar (apenas números)');
            }
            
            $('#modalPesquisarFornecedor').modal('show');
            setTimeout(() => $('#termoBusca').focus(), 500);
        }

        function carregarFornecedor(cd_fornecedor) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar', cd_fornecedor: cd_fornecedor },
                dataType: 'json',
                success: function(fornecedor) {
                    if (fornecedor.error) {
                        Swal.fire('Erro', fornecedor.error, 'error');
                        return;
                    }
                    $('#cd_fornecedor').val(fornecedor.CD_FORNECEDOR);
                    $('#nome').val(fornecedor.NOME);
                    $('#nome_fantasia').val(fornecedor.NOME_FANTASIA);
                    $('#cnpj').val(fornecedor.CNPJ);
                    $('#endereco').val(fornecedor.ENDERECO);
                    $('#bairro').val(fornecedor.BAIRRO);
                    $('#cidade').val(fornecedor.CIDADE);
                    $('#uf').val(fornecedor.UF);
                    $('#telefone').val(fornecedor.TELEFONE);
                    $('#atividade').val(fornecedor.ATIVIDADE);
                    
                    if(fornecedor.DT_CADASTRO) {
                        $('#dt_cadastro').val(new Date(fornecedor.DT_CADASTRO).toLocaleDateString('pt-BR'));
                    }

                    $('#btnExcluir').prop('disabled', false);
                    $('#modalPesquisarFornecedor').modal('hide');
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar os dados do fornecedor.', 'error');
                }
            });
        }

        $(document).ready(function() {
            limparFormulario();

            $('#btnNovo').click(function() {
                limparFormulario();
            });

            $('#formFornecedor').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();
                $.ajax({
                    url: BACKEND_URL,
                    method: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Sucesso!', response.message, 'success');
                            if (response.cd_fornecedor) {
                                $('#cd_fornecedor').val(response.cd_fornecedor);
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

            $('#btnExcluir').click(function() {
                var cd_fornecedor = $('#cd_fornecedor').val();
                if (!cd_fornecedor) return;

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
                            data: { acao: 'excluir', cd_fornecedor: cd_fornecedor },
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
            $('#termoBusca').on('keyup', function() {
                var termo = $(this).val();
                if (termo.length < 3) {
                    $('#tabelaFornecedores').empty();
                    return;
                }

                var data = { action: 'buscar_lista' };
                if (tipoBuscaAtual === 'nome') {
                    data.nome = termo;
                } else {
                    data.cnpj = termo;
                }

                $.ajax({
                    url: BACKEND_URL,
                    method: 'GET',
                    data: data,
                    dataType: 'json',
                    success: function(fornecedores) {
                        var tabela = $('#tabelaFornecedores');
                        tabela.empty();
                        if (fornecedores.length > 0) {
                            fornecedores.forEach(function(f) {
                                tabela.append(
                                    `<tr>
                                        <td>${f.CD_FORNECEDOR}</td>
                                        <td>${f.NOME}</td>
                                        <td>${f.CNPJ}</td>
                                        <td><button class="btn btn-primary btn-sm btn-selecionar" data-id="${f.CD_FORNECEDOR}">Selecionar</button></td>
                                    </tr>`
                                );
                            });
                        } else {
                            tabela.append('<tr><td colspan="4">Nenhum fornecedor encontrado.</td></tr>');
                        }
                    }
                });
            });

            // Selecionar item do modal
            $('#tabelaFornecedores').on('click', '.btn-selecionar', function() {
                var cd_fornecedor = $(this).data('id');
                carregarFornecedor(cd_fornecedor);
            });
        });
    </script>
</body>
</html>