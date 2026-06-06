<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A']);

$cd_usuario = $_SESSION['cd_usuario'];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centro de Custo - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
        .uppercase-input { text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2 id="formTitle">Centro de Custo</h2>

        <div class="mb-3 mt-5">
            <button type="button" class="btn btn-success" id="btnNovo">Novo</button>
        </div>

        <form id="formCadastro" autocomplete="off">
            <input type="hidden" id="acao" name="acao" value="salvar">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_cen_custo">Código</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_cen_custo" name="cd_cen_custo" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-9">
                    <label for="descricao">Descrição</label>
                    <input type="text" class="form-control uppercase-input" id="descricao" name="descricao" maxlength="200" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="ativo_sn">Situação</label>
                    <select class="form-control" id="ativo_sn" name="ativo_sn">
                        <option value="S">ATIVO</option>
                        <option value="N">INATIVO</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
                <button type="button" class="btn btn-danger btn-custom" id="btnExcluir" disabled>Excluir</button>
            </div>
        </form>
    </div>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h4 class="mb-0">Centros de Custo Cadastrados</h4>
            <div class="form-inline">
                <label for="filtroLista" class="mr-2">Pesquisar</label>
                <input type="text" class="form-control form-control-sm uppercase-input" id="filtroLista" placeholder="Descrição">
            </div>
        </div>

        <div id="listaCentroCustoContainer" style="max-height: 420px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: .25rem;">
            <table class="table table-bordered table-hover table-sm mb-0">
                <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                    <tr>
                        <th style="width: 120px;">Código</th>
                        <th>Descrição</th>
                        <th style="width: 140px;">Situação</th>
                    </tr>
                </thead>
                <tbody id="listaCentroCusto"></tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <small id="infoPaginacao" class="text-muted">Página 1 de 1</small>
            <div>
                <button type="button" class="btn btn-outline-secondary btn-sm mr-2" id="btnPaginaAnterior">Retornar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPaginaProxima">Avançar</button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="buscarModal" tabindex="-1" aria-labelledby="buscarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarModalLabel">Buscar Centro de Custo</h5>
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
                                <th style="width: 120px;">Código</th>
                                <th>Descrição</th>
                                <th style="width: 140px;">Situação</th>
                                <th style="width: 120px;">Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaResultados"></tbody>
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
        const BACKEND_URL = 'centro_custo.php';
        let paginaAtual = 1;
        let totalPaginas = 1;

        function limparFormulario() {
            $('#formCadastro')[0].reset();
            $('#cd_cen_custo').val('');
            $('#ativo_sn').val('S');
            $('#btnExcluir').prop('disabled', true);
            $('#descricao').focus();
        }

        function atualizarBotoesPaginacao() {
            $('#btnPaginaAnterior').prop('disabled', paginaAtual <= 1);
            $('#btnPaginaProxima').prop('disabled', paginaAtual >= totalPaginas);
            $('#infoPaginacao').text(`Página ${paginaAtual} de ${totalPaginas}`);
        }

        function carregarListaPaginada(pagina = 1) {
            const descricao = $('#filtroLista').val().trim();
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'listar_paginado', pagina: pagina, descricao: descricao },
                dataType: 'json',
                success: function(response) {
                    const lista = $('#listaCentroCusto');
                    lista.empty();

                    if (!response.success) {
                        lista.append('<tr><td colspan="3">Erro ao carregar lista.</td></tr>');
                        return;
                    }

                    const dados = response.dados || [];
                    paginaAtual = response.paginacao?.pagina_atual || 1;
                    totalPaginas = response.paginacao?.total_paginas || 1;

                    if (dados.length > 0) {
                        dados.forEach(function(item) {
                            const situacao = item.ATIVO_SN === 'N' ? 'INATIVO' : 'ATIVO';
                            lista.append(`<tr data-id="${item.CD_CEN_CUSTO}" style="cursor: pointer;"><td>${item.CD_CEN_CUSTO}</td><td>${item.DESCRICAO}</td><td>${situacao}</td></tr>`);
                        });
                    } else {
                        lista.append('<tr><td colspan="3">Nenhum centro de custo cadastrado.</td></tr>');
                    }

                    atualizarBotoesPaginacao();
                },
                error: function() {
                    $('#listaCentroCusto').html('<tr><td colspan="3">Erro de comunicação ao carregar lista.</td></tr>');
                }
            });
        }

        function carregarCentroCusto(cd_cen_custo) {
            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: { action: 'buscar', cd_cen_custo: cd_cen_custo },
                dataType: 'json',
                success: function(data) {
                    if (data.error) {
                        Swal.fire('Erro', data.error, 'error');
                        return;
                    }
                    $('#cd_cen_custo').val(data.CD_CEN_CUSTO);
                    $('#descricao').val(data.DESCRICAO);
                    $('#ativo_sn').val(data.ATIVO_SN || 'S');
                    $('#btnExcluir').prop('disabled', false);
                    $('#buscarModal').modal('hide');
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar os dados do centro de custo.', 'error');
                }
            });
        }

        $(document).ready(function() {
            limparFormulario();
            carregarListaPaginada(1);

            $('#btnNovo').click(function() {
                limparFormulario();
            });

            $('#formCadastro').submit(function(e) {
                e.preventDefault();
                const payload = {
                    acao: 'salvar',
                    cd_cen_custo: $('#cd_cen_custo').val().trim(),
                    descricao: $('#descricao').val().trim(),
                    ativo_sn: $('#ativo_sn').val()
                };

                $.ajax({
                    url: BACKEND_URL,
                    method: 'POST',
                    data: payload,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Sucesso!', response.message, 'success');
                            $('#cd_cen_custo').val(response.cd_cen_custo);
                            $('#btnExcluir').prop('disabled', false);
                            carregarListaPaginada(paginaAtual);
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
                const cd_cen_custo = $('#cd_cen_custo').val();
                if (!cd_cen_custo) {
                    return;
                }

                Swal.fire({
                    title: 'Tem certeza?',
                    text: 'Esta ação não pode ser revertida!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, excluir!',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(BACKEND_URL, { acao: 'excluir', cd_cen_custo: cd_cen_custo }, function(response) {
                            if (response.success) {
                                Swal.fire('Excluído!', response.message, 'success');
                                limparFormulario();
                                carregarListaPaginada(paginaAtual);
                            } else {
                                Swal.fire('Erro!', response.message, 'error');
                            }
                        }, 'json');
                    }
                });
            });

            $('#buscarDescricao').on('keyup', function() {
                const descricao = $(this).val();
                if (descricao.length < 2) {
                    $('#tabelaResultados').empty();
                    return;
                }

                $.get(BACKEND_URL, { action: 'buscar_lista', descricao: descricao }, function(data) {
                    const tabela = $('#tabelaResultados');
                    tabela.empty();

                    if (data.length > 0) {
                        data.forEach(function(item) {
                            const situacao = item.ATIVO_SN === 'N' ? 'INATIVO' : 'ATIVO';
                            tabela.append(`<tr><td>${item.CD_CEN_CUSTO}</td><td>${item.DESCRICAO}</td><td>${situacao}</td><td><button class="btn btn-primary btn-sm btn-selecionar" data-id="${item.CD_CEN_CUSTO}">Selecionar</button></td></tr>`);
                        });
                    } else {
                        tabela.append('<tr><td colspan="4">Nenhum centro de custo encontrado.</td></tr>');
                    }
                }, 'json');
            });

            $('#tabelaResultados').on('click', '.btn-selecionar', function() {
                const id = $(this).data('id');
                carregarCentroCusto(id);
            });

            $('#listaCentroCusto').on('click', 'tr', function() {
                const id = $(this).data('id');
                if (id) {
                    carregarCentroCusto(id);
                }
            });

            $('#filtroLista').on('keyup', function() {
                paginaAtual = 1;
                carregarListaPaginada(1);
            });

            $('#btnPaginaAnterior').on('click', function() {
                if (paginaAtual > 1) {
                    carregarListaPaginada(paginaAtual - 1);
                }
            });

            $('#btnPaginaProxima').on('click', function() {
                if (paginaAtual < totalPaginas) {
                    carregarListaPaginada(paginaAtual + 1);
                }
            });

            $('#buscarModal').on('shown.bs.modal', function () {
                $('#buscarDescricao').val('');
                $('#tabelaResultados').empty();
                $('#buscarDescricao').focus();
            });
        });
    </script>
</body>
</html>