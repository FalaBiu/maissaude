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
    <title>Cadastro de Espécies - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
        /* Força o texto dos inputs para maiúsculo */
        .uppercase-input { text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2 id="formTitle">Cadastro de Espécie</h2>

        <div class="mb-3 mt-5">
            <button type="button" class="btn btn-success" id="btnNovo">Novo</button>
        </div>

        <!-- Formulário de cadastro -->
        <form id="formCadastro" autocomplete="off">
            <input type="hidden" id="acao" name="acao" value="salvar">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_especie">Código</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_especie" name="cd_especie" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-9">
                    <label for="descricao">Descrição</label>
                    <input type="text" class="form-control uppercase-input" id="descricao" name="descricao" required>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
                <button type="button" class="btn btn-danger btn-custom" id="btnExcluir" disabled>Excluir</button>                
            </div>
        </form>
    </div>

    <!-- Div para a lista de espécies cadastradas -->
    <div class="container mt-4">
        <h4>Espécies Cadastradas</h4>
        <div id="listaEspeciesContainer" style="max-height: 400px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: .25rem;">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                    <tr>
                        <th>Código</th>
                        <th>Descrição</th>
                    </tr>
                </thead>
                <tbody id="listaEspecies"></tbody>
            </table>
        </div>
    </div>

    <!-- Modal de busca -->
    <div class="modal fade" id="buscarModal" tabindex="-1" aria-labelledby="buscarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarModalLabel">Buscar Espécie</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarDescricao">Descrição</label>
                        <input type="text" class="form-control uppercase-input" id="buscarDescricao" placeholder="Digite a descrição para buscar">
                    </div>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descrição</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaResultados">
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
        const BACKEND_URL = 'cadastro_especie.php';

        function limparFormulario() {
            $('#formCadastro')[0].reset();
            $('#cd_especie').val('');
            $('#btnExcluir').prop('disabled', true);
            $('#descricao').focus();
        }

        function carregarTodasEspecies() {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'listar_todas' },
                dataType: 'json',
                success: function(data) {
                    var lista = $('#listaEspecies');
                    lista.empty();
                    if (data.length > 0) {
                        data.forEach(function(especie) {
                            lista.append(`<tr data-id="${especie.CD_ESPECIE}" style="cursor: pointer;"><td>${especie.CD_ESPECIE}</td><td>${especie.DESCRICAO}</td></tr>`);
                        });
                    } else {
                        lista.append('<tr><td colspan="2">Nenhuma espécie cadastrada.</td></tr>');
                    }
                }
            });
        }

        function carregarEspecie(cd_especie) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar', cd_especie: cd_especie },
                dataType: 'json',
                success: function(data) {
                    if (data.error) {
                        Swal.fire('Erro', data.error, 'error');
                        return;
                    }
                    $('#cd_especie').val(data.CD_ESPECIE);
                    $('#descricao').val(data.DESCRICAO);
                    $('#btnExcluir').prop('disabled', false);
                    $('#buscarModal').modal('hide');
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar os dados da espécie.', 'error');
                }
            });
        }

        $(document).ready(function() {
            limparFormulario();
            carregarTodasEspecies();

            $('#btnNovo').click(limparFormulario);

            $('#formCadastro').submit(function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                $.ajax({
                    url: BACKEND_URL,
                    method: 'POST',
                    data: formData + '&acao=salvar',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Sucesso!', response.message, 'success');
                            $('#cd_especie').val(response.cd_especie);
                            $('#btnExcluir').prop('disabled', false);
                            carregarTodasEspecies(); // Recarrega a lista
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
                const cd_especie = $('#cd_especie').val();
                if (!cd_especie) return;

                Swal.fire({
                    title: 'Tem certeza?',
                    text: "A exclusão de uma espécie pode afetar sub-espécies associadas. Esta ação não pode ser revertida!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(BACKEND_URL, { acao: 'excluir', cd_especie: cd_especie }, function(response) {
                            if (response.success) {
                                Swal.fire('Excluído!', response.message, 'success');
                                limparFormulario();
                                carregarTodasEspecies(); // Recarrega a lista
                            } else {
                                Swal.fire('Erro!', response.message, 'error');
                            }
                        }, 'json');
                    }
                });
            });

            $('#buscarDescricao').on('keyup', function() {
                const nome = $(this).val();
                if (nome.length < 2) {
                    $('#tabelaResultados').empty();
                    return;
                }
                $.get(BACKEND_URL, { action: 'buscar_lista', descricao: nome }, function(data) {
                    const tabela = $('#tabelaResultados');
                    tabela.empty();
                    if (data.length > 0) {
                        data.forEach(function(item) {
                            tabela.append(`<tr><td>${item.CD_ESPECIE}</td><td>${item.DESCRICAO}</td><td><button class="btn btn-primary btn-sm btn-selecionar" data-id="${item.CD_ESPECIE}">Selecionar</button></td></tr>`);
                        });
                    } else {
                        tabela.append('<tr><td colspan="3">Nenhuma espécie encontrada.</td></tr>');
                    }
                }, 'json');
            });

            $('#tabelaResultados').on('click', '.btn-selecionar', function() {
                const id = $(this).data('id');
                carregarEspecie(id);
            });

            // Carregar dados da espécie no formulário ao clicar na lista principal
            $('#listaEspecies').on('click', 'tr', function() {
                var especieId = $(this).data('id');
                if (especieId) {
                    carregarEspecie(especieId);
                }
            });
        });
    </script>
</body>
</html>