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

            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_especie">Cód. Espécie</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_especie" name="cd_especie">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalPesquisarEspecie">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="nm_especie">Espécie</label>
                    <input type="text" class="form-control form-control-sm" id="nm_especie" readonly>
                </div>
                <div class="form-group col-md-2">
                    <label for="cd_sub_especie">Cód. Sub-Espécie</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control form-control-sm" id="cd_sub_especie" name="cd_sub_especie" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalPesquisarSubEspecie">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="nm_sub_especie">Sub-Espécie</label>
                    <input type="text" class="form-control form-control-sm" id="nm_sub_especie" readonly>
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
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_lote_val" name="sn_lote_val">
                        <label class="form-check-label" for="sn_lote_val">
                            Controla Lote e Validade
                        </label>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_ubs" name="sn_ubs">
                        <label class="form-check-label" for="sn_ubs">
                            UBS
                        </label>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <label for="sn_ativo">Status</label>
                    <select class="form-control form-control-sm" id="sn_ativo" name="sn_ativo">
                        <option value="S">Ativo</option>
                        <option value="N">Inativo</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" form="formProduto" class="btn btn-primary mr-2" id="btnSalvar">Salvar</button>
                <button type="button" class="btn btn-danger mr-2" id="btnExcluir">Excluir</button>
                <button type="button" class="btn btn-outline-secondary mr-2" id="btnRetornar" title="Voltar" aria-label="Voltar">&larr;</button>
                <button type="button" class="btn btn-outline-secondary" id="btnAvancar" title="Avançar" aria-label="Avançar">&rarr;</button>
            </div>
        </form>
    </div>

    <!-- Modal de Pesquisa de Espécie -->
    <div class="modal fade" id="modalPesquisarEspecie" tabindex="-1" aria-labelledby="modalPesquisarEspecieLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarEspecieLabel">Buscar Espécie</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarDescricaoEspecie">Descrição da Espécie</label>
                        <input type="text" class="form-control" id="buscarDescricaoEspecie" placeholder="Digite a descrição para buscar">
                    </div>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descrição</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaEspecies"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Pesquisa de Sub-Espécie -->
    <div class="modal fade" id="modalPesquisarSubEspecie" tabindex="-1" aria-labelledby="modalPesquisarSubEspecieLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPesquisarSubEspecieLabel">Buscar Sub-Espécie</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarDescricaoSubEspecie">Descrição da Sub-Espécie</label>
                        <input type="text" class="form-control" id="buscarDescricaoSubEspecie" placeholder="Digite a descrição para buscar">
                    </div>
                    <table class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descrição</th>
                                <th>Espécie</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaSubEspecies"></tbody>
                    </table>
                </div>
            </div>
        </div>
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
            // Limpa o campo de código do produto. Essencial para diferenciar INSERT de UPDATE.
            $('#cd_produto').val(''); 
            $('#cd_especie').val('');
            $('#nm_especie').val('');
            $('#cd_sub_especie').val('');
            $('#nm_sub_especie').val('');
            // Limpa também o valor do campo hidden 'acao', se necessário, ou o redefine.
            $('#acao').val('salvar');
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
                    preencherFormularioProduto(produto);
                    $('#modalPesquisarProduto').modal('hide');
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar os dados do produto.', 'error');
                }
            });
        }

        function carregarEspeciePorCodigo(cdEspecie) {
            if (!cdEspecie) {
                $('#nm_especie').val('');
                $('#cd_sub_especie').val('');
                $('#nm_sub_especie').val('');
                return;
            }

            $.ajax({
                url: 'cadastro_especie.php',
                method: 'GET',
                data: { action: 'buscar', cd_especie: cdEspecie },
                dataType: 'json',
                success: function(especie) {
                    if (especie.error) {
                        Swal.fire('Atenção', 'Espécie não encontrada para o código informado.', 'warning');
                        $('#cd_especie').val('');
                        $('#nm_especie').val('');
                        $('#cd_sub_especie').val('');
                        $('#nm_sub_especie').val('');
                        $('#cd_especie').focus();
                        return;
                    }

                    const especieAtual = $('#cd_especie').val();
                    $('#cd_especie').val(especie.CD_ESPECIE);
                    $('#nm_especie').val(especie.DESCRICAO || '');

                    if (String(especieAtual) !== String(especie.CD_ESPECIE)) {
                        $('#cd_sub_especie').val('');
                        $('#nm_sub_especie').val('');
                    }
                },
                error: function() {
                    Swal.fire('Erro', 'Não foi possível buscar a espécie informada.', 'error');
                }
            });
        }

        function preencherTabelaEspecies(especies) {
            var tabela = $('#tabelaEspecies');
            tabela.empty();
            if (especies.length > 0) {
                especies.forEach(function(e) {
                    tabela.append(
                        `<tr>
                            <td>${e.CD_ESPECIE}</td>
                            <td>${e.DESCRICAO}</td>
                            <td><button class="btn btn-primary btn-sm btn-selecionar-especie" data-id="${e.CD_ESPECIE}" data-descricao="${e.DESCRICAO}">Selecionar</button></td>
                        </tr>`
                    );
                });
            } else {
                tabela.append('<tr><td colspan="3">Nenhuma espécie encontrada.</td></tr>');
            }
        }

        function carregarListaEspecies() {
            $.ajax({
                url: 'cadastro_especie.php',
                method: 'GET',
                data: { action: 'listar_todas' },
                dataType: 'json',
                success: function(especies) {
                    preencherTabelaEspecies(especies || []);
                },
                error: function() {
                    $('#tabelaEspecies').html('<tr><td colspan="3">Erro ao carregar espécies.</td></tr>');
                }
            });
        }

        function preencherFormularioProduto(produto) {
            $('#cd_produto').val(produto.CD_PRODUTO);
            $('#nome').val(produto.NOME);
            $('#uni_con').val(produto.UNI_CON);
            $('#custo').val(produto.CUSTO);
            $('#data').val(produto.DATA ? new Date(produto.DATA).toLocaleDateString('pt-BR') : '');
            $('#sn_paciente').prop('checked', produto.SN_PACIENTE === 'S');
            $('#sn_consumo').prop('checked', produto.SN_CONSUMO === 'S');
            $('#sn_lote_val').prop('checked', produto.SN_LOTE_VAL === 'S');
            $('#sn_ubs').prop('checked', produto.SN_UBS === 'S');
            $('#sn_ativo').val(produto.SN_ATIVO || 'S');
            $('#cd_especie').val(produto.CD_ESPECIE || '');
            $('#nm_especie').val(produto.DS_ESPECIE || '');
            $('#cd_sub_especie').val(produto.CD_SUB_ESPECIE || '');
            $('#nm_sub_especie').val(produto.DS_SUB_ESPECIE || '');

            if (produto.has_movimento) {
                $('#btnExcluir').prop('disabled', true).attr('title', 'Este produto não pode ser excluído pois possui movimentações.');
            } else {
                $('#btnExcluir').prop('disabled', false).attr('title', '');
            }

            $('#btnRetornar').prop('disabled', produto.has_prev === false);
            $('#btnAvancar').prop('disabled', produto.has_next === false);
        }

        function carregarPorNavegacao(action, cdAtual, exibirAlerta = true) {
            const payload = { action: action };
            if (cdAtual) payload.cd_produto_atual = cdAtual;

            $.ajax({
                url: BACKEND_URL,
                method: 'GET',
                data: payload,
                dataType: 'json',
                success: function(produto) {
                    if (produto.error) {
                        if (exibirAlerta) {
                            Swal.fire('Atenção', produto.error, 'info');
                        }
                        return;
                    }
                    preencherFormularioProduto(produto);
                },
                error: function() {
                    if (exibirAlerta) {
                        Swal.fire('Erro', 'Não foi possível navegar entre os produtos.', 'error');
                    }
                }
            });
        }

        $(document).ready(function() {
            limparFormulario();
            carregarPorNavegacao('buscar_primeiro', null, false);

            // Botão Novo
            $('#btnNovo').click(function() {
                // Apenas limpa o formulário. O campo 'cd_produto' ficará vazio,
                // indicando ao backend que é uma nova inserção.
                limparFormulario(); 
                $('#btnRetornar').prop('disabled', false);
                $('#btnAvancar').prop('disabled', false);
            });

            $('#btnRetornar').click(function() {
                const atual = $('#cd_produto').val();
                if (!atual) {
                    carregarPorNavegacao('buscar_primeiro', null, true);
                    return;
                }
                carregarPorNavegacao('buscar_anterior', atual, true);
            });

            $('#btnAvancar').click(function() {
                const atual = $('#cd_produto').val();
                if (!atual) {
                    carregarPorNavegacao('buscar_primeiro', null, true);
                    return;
                }
                carregarPorNavegacao('buscar_proximo', atual, true);
            });

            // Atalho de teclado: seta esquerda/direita para navegar entre cadastros.
            $(document).on('keydown', function(e) {
                const modalAberto = $('.modal.show').length > 0;
                if (modalAberto) {
                    return;
                }

                const tag = (e.target.tagName || '').toLowerCase();
                const ehCampoDigitavel = (tag === 'input' || tag === 'textarea') && !$(e.target).prop('readonly');
                if (ehCampoDigitavel || tag === 'select') {
                    return;
                }

                if (e.key === 'ArrowLeft') {
                    if (!$('#btnRetornar').prop('disabled')) {
                        e.preventDefault();
                        $('#btnRetornar').trigger('click');
                    }
                } else if (e.key === 'ArrowRight') {
                    if (!$('#btnAvancar').prop('disabled')) {
                        e.preventDefault();
                        $('#btnAvancar').trigger('click');
                    }
                }
            });

            // Salvar (Submit do formulário)
            $('#formProduto').submit(function(e) {
                e.preventDefault();
                
                var formData = $(this).serializeArray();
                // Adiciona valores dos checkboxes
                formData.push({name: 'sn_paciente', value: $('#sn_paciente').is(':checked') ? 'S' : 'N'});
                formData.push({name: 'sn_consumo', value: $('#sn_consumo').is(':checked') ? 'S' : 'N'});
                formData.push({name: 'sn_lote_val', value: $('#sn_lote_val').is(':checked') ? 'S' : 'N'});
                formData.push({name: 'sn_ubs', value: $('#sn_ubs').is(':checked') ? 'S' : 'N'});
                formData.push({name: 'sn_ativo', value: $('#sn_ativo').val()});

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

            // Busca de espécie no modal
            $('#buscarDescricaoEspecie').on('keyup', function() {
                var descricao = $(this).val();
                if (descricao.length < 2) {
                    carregarListaEspecies();
                    return;
                }
                $.ajax({
                    url: 'cadastro_especie.php',
                    method: 'GET',
                    data: { action: 'buscar_lista', descricao: descricao },
                    dataType: 'json',
                    success: function(especies) {
                        preencherTabelaEspecies(especies || []);
                    }
                });
            });

            $('#modalPesquisarEspecie').on('shown.bs.modal', function() {
                $('#buscarDescricaoEspecie').val('');
                carregarListaEspecies();
            });

            $('#cd_especie').on('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    carregarEspeciePorCodigo($(this).val());
                }
            });

            $('#cd_especie').on('blur', function() {
                carregarEspeciePorCodigo($(this).val());
            });

            // Selecionar espécie
            $('#tabelaEspecies').on('click', '.btn-selecionar-especie', function() {
                $('#cd_especie').val($(this).data('id'));
                $('#nm_especie').val($(this).data('descricao'));
                // Troca de espécie limpa a sub-espécie para evitar inconsistência.
                $('#cd_sub_especie').val('');
                $('#nm_sub_especie').val('');
                $('#modalPesquisarEspecie').modal('hide');
            });

            // Busca de sub-espécie no modal
            $('#buscarDescricaoSubEspecie').on('keyup', function() {
                var descricao = $(this).val();
                if (descricao.length < 2) {
                    $('#tabelaSubEspecies').empty();
                    return;
                }

                $.ajax({
                    url: 'cadastro_sub_especie.php',
                    method: 'GET',
                    data: {
                        action: 'buscar_lista',
                        descricao: descricao,
                        cd_especie: $('#cd_especie').val()
                    },
                    dataType: 'json',
                    success: function(subEspecies) {
                        var tabela = $('#tabelaSubEspecies');
                        tabela.empty();
                        if (subEspecies.length > 0) {
                            subEspecies.forEach(function(s) {
                                tabela.append(
                                    `<tr>
                                        <td>${s.CD_SUB_ESPECIE}</td>
                                        <td>${s.DESCRICAO}</td>
                                        <td>${s.DESCRICAO_ESPECIE || ''}</td>
                                        <td><button class="btn btn-primary btn-sm btn-selecionar-sub-especie" data-id="${s.CD_SUB_ESPECIE}" data-descricao="${s.DESCRICAO}">Selecionar</button></td>
                                    </tr>`
                                );
                            });
                        } else {
                            tabela.append('<tr><td colspan="4">Nenhuma sub-espécie encontrada.</td></tr>');
                        }
                    }
                });
            });

            // Selecionar sub-espécie
            $('#tabelaSubEspecies').on('click', '.btn-selecionar-sub-especie', function() {
                $('#cd_sub_especie').val($(this).data('id'));
                $('#nm_sub_especie').val($(this).data('descricao'));
                $('#modalPesquisarSubEspecie').modal('hide');
            });
        });
    </script>
</body>
</html>