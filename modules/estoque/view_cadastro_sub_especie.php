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
    <title>Cadastro de Sub-espécies - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
        /* Força o texto dos inputs para maiúsculo */
        .uppercase-input { text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2 id="formTitle">Cadastro de Sub-espécie</h2>

        <div class="mb-3 mt-5">
            <button type="button" class="btn btn-success" id="btnNovo">Novo</button>
        </div>

        <!-- Formulário de cadastro -->
        <form id="formCadastro" autocomplete="off">
            <input type="hidden" id="acao" name="acao" value="salvar">
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_sub_especie">Código</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_sub_especie" name="cd_sub_especie" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarSubEspecieModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-9">
                    <label for="descricao">Descrição da Sub-espécie</label>
                    <input type="text" class="form-control uppercase-input" id="descricao" name="descricao" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_especie">Cód. Espécie</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_especie" name="cd_especie" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarEspecieModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-9">
                    <label for="descricao_especie">Descrição da Espécie</label>
                    <input type="text" class="form-control" id="descricao_especie" readonly>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
                <button type="button" class="btn btn-danger btn-custom" id="btnExcluir" disabled>Excluir</button>                
            </div>
        </form>
    </div>

    <!-- Modal de busca de ESPÉCIE -->
    <div class="modal fade" id="buscarEspecieModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Buscar Espécie</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control uppercase-input" id="buscarDescricaoEspecie" placeholder="Digite a descrição da espécie para buscar">
                    <table class="table table-bordered table-hover mt-2">
                        <thead><tr><th>Código</th><th>Descrição</th><th>Ação</th></tr></thead>
                        <tbody id="tabelaEspecies"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de busca de SUB-ESPÉCIE -->
    <div class="modal fade" id="buscarSubEspecieModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Buscar Sub-espécie</h5></div>
                <div class="modal-body">
                    <input type="text" class="form-control uppercase-input" id="buscarDescricaoSubEspecie" placeholder="Digite a descrição da sub-espécie para buscar">
                    <table class="table table-bordered table-hover mt-2">
                        <thead><tr><th>Código</th><th>Descrição</th><th>Ação</th></tr></thead>
                        <tbody id="tabelaSubEspecies"></tbody>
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
        const BACKEND_URL = 'cadastro_sub_especie.php';

        function limparFormulario() {
            $('#formCadastro')[0].reset();
            $('#cd_sub_especie').val('');
            $('#btnExcluir').prop('disabled', true);
            $('#descricao').focus();
        }

        function carregarSubEspecie(id) {
            $.get(BACKEND_URL, { action: 'buscar', cd_sub_especie: id }, function(data) {
                if (data.error) { Swal.fire('Erro', data.error, 'error'); return; }
                $('#cd_sub_especie').val(data.CD_SUB_ESPECIE);
                $('#descricao').val(data.DESCRICAO);
                $('#cd_especie').val(data.CD_ESPECIE);
                $('#descricao_especie').val(data.DESCRICAO_ESPECIE);
                $('#btnExcluir').prop('disabled', false);
                $('#buscarSubEspecieModal').modal('hide');
            }, 'json');
        }

        function selecionarEspecie(id, descricao) {
            $('#cd_especie').val(id);
            $('#descricao_especie').val(descricao);
            $('#buscarEspecieModal').modal('hide');
        }

        $(document).ready(function() {
            limparFormulario();

            $('#btnNovo').click(limparFormulario);

            $('#formCadastro').submit(function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                $.post(BACKEND_URL, formData + '&acao=salvar', function(response) {
                    if (response.success) {
                        Swal.fire('Sucesso!', response.message, 'success');
                        $('#cd_sub_especie').val(response.cd_sub_especie);
                        $('#btnExcluir').prop('disabled', false);
                    } else {
                        Swal.fire('Erro!', response.message, 'error');
                    }
                }, 'json');
            });

            $('#btnExcluir').click(function() {
                const id = $('#cd_sub_especie').val();
                if (!id) return;
                Swal.fire({
                    title: 'Tem certeza?', text: "Esta ação não pode ser revertida!", icon: 'warning',
                    showCancelButton: true, confirmButtonText: 'Sim, excluir!', cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(BACKEND_URL, { acao: 'excluir', cd_sub_especie: id }, function(response) {
                            if (response.success) {
                                Swal.fire('Excluído!', response.message, 'success');
                                limparFormulario();
                            } else { Swal.fire('Erro!', response.message, 'error'); }
                        }, 'json');
                    }
                });
            });

            // Busca de Espécie (no modal de espécie)
            $('#buscarDescricaoEspecie').on('keyup', function() {
                const nome = $(this).val();
                if (nome.length < 2) { $('#tabelaEspecies').empty(); return; }
                // Reutiliza o backend de espécie para a busca
                $.get('cadastro_especie.php', { action: 'buscar_lista', descricao: nome }, function(data) {
                    const tabela = $('#tabelaEspecies');
                    tabela.empty();
                    if (data.length > 0) {
                        data.forEach(function(item) {
                            tabela.append(`<tr><td>${item.CD_ESPECIE}</td><td>${item.DESCRICAO}</td><td><button class="btn btn-primary btn-sm btn-selecionar-especie" data-id="${item.CD_ESPECIE}" data-descricao="${item.DESCRICAO}">Selecionar</button></td></tr>`);
                        });
                    } else {
                        tabela.append('<tr><td colspan="3">Nenhuma espécie encontrada.</td></tr>');
                    }
                }, 'json');
            });

            // Pré-carrega a lista de espécies quando o modal é aberto
            $('#buscarEspecieModal').on('shown.bs.modal', function () {
                // Limpa o campo de busca para não confundir o usuário
                $('#buscarDescricaoEspecie').val('');

                // Reutiliza o backend de espécie para buscar todas
                $.get('cadastro_especie.php', { action: 'listar_todas' }, function(data) {
                    const tabela = $('#tabelaEspecies');
                    tabela.empty();
                    if (data.length > 0) {
                        data.forEach(function(item) {
                            tabela.append(`<tr><td>${item.CD_ESPECIE}</td><td>${item.DESCRICAO}</td><td><button class="btn btn-primary btn-sm btn-selecionar-especie" data-id="${item.CD_ESPECIE}" data-descricao="${item.DESCRICAO}">Selecionar</button></td></tr>`);
                        });
                    } else {
                        tabela.append('<tr><td colspan="3">Nenhuma espécie encontrada.</td></tr>');
                    }
                }, 'json').fail(function() {
                    $('#tabelaEspecies').html('<tr><td colspan="3">Erro ao carregar espécies.</td></tr>');
                });
            });

            $('#tabelaEspecies').on('click', '.btn-selecionar-especie', function() {
                const id = $(this).data('id');
                const descricao = $(this).data('descricao');
                selecionarEspecie(id, descricao);
            });

            // Busca de Sub-espécie (no modal de sub-espécie)
            $('#buscarDescricaoSubEspecie').on('keyup', function() {
                const nome = $(this).val();
                if (nome.length < 2) { $('#tabelaSubEspecies').empty(); return; }
                $.get(BACKEND_URL, { action: 'buscar_lista', descricao: nome }, function(data) {
                    const tabela = $('#tabelaSubEspecies');
                    tabela.empty();
                    if (data.length > 0) {
                        data.forEach(function(item) {
                            tabela.append(`<tr><td>${item.CD_SUB_ESPECIE}</td><td>${item.DESCRICAO}</td><td><button class="btn btn-primary btn-sm btn-selecionar-sub" data-id="${item.CD_SUB_ESPECIE}">Selecionar</button></td></tr>`);
                        });
                    } else {
                        tabela.append('<tr><td colspan="3">Nenhuma sub-espécie encontrada.</td></tr>');
                    }
                }, 'json');
            });

            $('#tabelaSubEspecies').on('click', '.btn-selecionar-sub', function() {
                const id = $(this).data('id');
                carregarSubEspecie(id);
            });

            // Carregar espécie ao digitar código e sair do campo
            $('#cd_especie').on('blur', function() {
                const id = $(this).val();
                if(id) {
                    $.get('cadastro_especie.php', { action: 'buscar', cd_especie: id }, function(data) {
                        if (data && !data.error) {
                            $('#descricao_especie').val(data.DESCRICAO);
                        } else {
                            $('#descricao_especie').val('Espécie não encontrada');
                        }
                    }, 'json');
                } else {
                    $('#descricao_especie').val('');
                }
            });
        });
    </script>
</body>
</html>