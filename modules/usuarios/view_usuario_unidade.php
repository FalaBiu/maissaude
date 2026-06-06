<?php
// Sobe dois níveis (sai de usuarios, sai de modules) e entra em config
require_once '../../config/verifica_acesso.php';

// Somente Administradores podem acessar esta tela
verificaAcesso(['A']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associação Usuário-Unidade - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom {
            width: auto;
            padding: 10px 20px;
        }

        #confirmDeleteModal .modal-footer {
            justify-content: center;
            flex-wrap: nowrap;
        }

        #confirmDeleteModal .modal-footer .btn {
            min-width: 110px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Usuários por Unidade</h2>

        <!-- Formulário de associação -->
        <form id="formAssociacao" method="post" action="usuario_unidade.php" autocomplete="off">
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_usuario">Código do Usuário</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_usuario" name="cd_usuario" maxlength="10" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarUsuarioModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="nome_usuario">Nome do Usuário</label>
                    <input type="text" class="form-control" id="nome_usuario" name="nome_usuario" readonly maxlength="140" style="text-align: left; overflow: hidden; text-overflow: ellipsis;">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label for="cd_unidade">Código da Unidade</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cd_unidade" name="cd_unidade" maxlength="10" required>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarUnidadeModal">...</button>
                        </div>
                    </div>
                </div>
                <div class="form-group col-md-4">
                    <label for="descricao_unidade">Descrição da Unidade</label>
                    <input type="text" class="form-control" id="descricao_unidade" name="descricao_unidade" readonly maxlength="140" style="text-align: left; overflow: hidden; text-overflow: ellipsis;">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
            <button type="button" class="btn btn-secondary btn-custom" data-toggle="modal" data-target="#buscarAssociacaoModal">Buscar</button>
        </form>

        <!-- Associações do usuário selecionado -->
        <div id="secaoAssociacoes" class="mt-4" style="display:none;">
            <h5>Associações de: <span id="nomeUsuarioAssoc" class="font-weight-bold"></span></h5>
            <table class="table table-bordered table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Cód. Usuário</th>
                        <th>Usuário</th>
                        <th>Cód. Unidade</th>
                        <th>Unidade</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="tabelaAssociacoesUsuario"></tbody>
            </table>
            <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoAssocUsuario" style="display:none;">
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-primary btn-sm" id="btnAssocAnterior">&larr;</button>
                    <span id="paginasAssocUsuario" class="d-flex align-items-center mx-1"></span>
                    <button type="button" class="btn btn-primary btn-sm" id="btnAssocProxima">&rarr;</button>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm w-auto" id="btnAssocUltima">Última</button>
            </div>
        </div>
    </div>

    <!-- Modal de busca de usuário -->
    <div class="modal fade" id="buscarUsuarioModal" tabindex="-1" aria-labelledby="buscarUsuarioModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarUsuarioModalLabel">Buscar Usuário</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarNomeUsuario">Nome do Usuário</label>
                        <input type="text" class="form-control" id="buscarNomeUsuario" name="buscarNomeUsuario" placeholder="Digite o nome do usuário para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nome</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaUsuarios">
                            <!-- Dados de usuários carregados aqui -->
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoUsuario" style="display:none;">
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-primary btn-sm" id="btnUsuarioAnterior">&larr;</button>
                            <span id="paginasUsuario" class="d-flex align-items-center mx-1"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnUsuarioProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm w-auto" id="btnUsuarioUltima">Última</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de busca de unidade -->
    <div class="modal fade" id="buscarUnidadeModal" tabindex="-1" aria-labelledby="buscarUnidadeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarUnidadeModalLabel">Buscar Unidade</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarDescricaoUnidade">Descrição da Unidade</label>
                        <input type="text" class="form-control" id="buscarDescricaoUnidade" name="buscarDescricaoUnidade" placeholder="Digite a descrição da unidade para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descrição</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaUnidades">
                            <!-- Dados de unidades carregados aqui -->
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoUnidade" style="display:none;">
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-primary btn-sm" id="btnUnidadeAnterior">&larr;</button>
                            <span id="paginasUnidade" class="d-flex align-items-center mx-1"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnUnidadeProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm w-auto" id="btnUnidadeUltima">Última</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de busca de associação -->
    <div class="modal fade" id="buscarAssociacaoModal" tabindex="-1" aria-labelledby="buscarAssociacaoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarAssociacaoModalLabel">Buscar Associação</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarDescricao">Descrição</label>
                        <input type="text" class="form-control" id="buscarDescricao" name="buscarDescricao" placeholder="Digite o nome do usuário ou a descrição da unidade para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Cód. Usuário</th>
                                <th>Usuário</th>
                                <th>Cód. Unidade</th>
                                <th>Unidade</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaAssociacoes">
                            <!-- Dados das associações carregados aqui -->
                        </tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoAssociacao" style="display:none;">
                        <div class="d-flex align-items-center">
                            <button type="button" class="btn btn-primary btn-sm" id="btnAssociacaoAnterior">&larr;</button>
                            <span id="paginasAssociacao" class="d-flex align-items-center mx-1"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnAssociacaoProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm w-auto" id="btnAssociacaoUltima">Última</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de sucesso -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="successModalLabel">Sucesso</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="successModalMessage">
                    Associação realizada com sucesso!
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal" id="successModalOkButton">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de erro -->
    <div class="modal fade" id="errorModal" tabindex="-1" aria-labelledby="errorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="errorModalLabel">Erro</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="errorModalMessage">
                    Erro ao cadastrar, verifique os campos! <!-- Mensagem de erro será inserida aqui -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal" id="errorModalOkButton">OK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmação de exclusão -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">Confirmar Exclusão</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="confirmDeleteModalMessage">
                    Deseja realmente excluir esta associação?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Não</button>
                    <button type="button" class="btn btn-danger" id="btnConfirmarExclusao">Sim, excluir</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {

            // =====================================================
            // BUSCA DE USUÁRIO (modal com paginação, seleção por linha)
            // =====================================================
            let paginaUsuarioAtual = 0;
            let totalPaginasUsuario = 0;
            let cdUsuarioAtualAssoc = null;

            function renderPaginacaoUsuario() {
                const container = $('#paginasUsuario');
                container.empty();
                if (totalPaginasUsuario <= 1) {
                    $('#paginacaoUsuario').hide();
                    return;
                }
                mostrarFlex('#paginacaoUsuario');
                const inicio = Math.max(0, paginaUsuarioAtual - 2);
                const fim = Math.min(totalPaginasUsuario - 1, inicio + 4);
                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaUsuarioAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-usuario" data-pagina="${i}">${i + 1}</button>`);
                }
                $('#btnUsuarioAnterior').prop('disabled', paginaUsuarioAtual === 0);
                $('#btnUsuarioProxima').prop('disabled', paginaUsuarioAtual >= totalPaginasUsuario - 1);
                $('#btnUsuarioUltima').prop('disabled', paginaUsuarioAtual >= totalPaginasUsuario - 1);
            }

            // helper para exibir div flex de paginação
            function mostrarFlex(id) { $(id).css('display', 'flex'); }

            function executarBuscaUsuarios(pagina = 0) {
                const nome = ($('#buscarNomeUsuario').val() || '').trim();
                if (!nome) {
                    $('#tabelaUsuarios').empty();
                    $('#paginacaoUsuario').hide();
                    return;
                }
                $.get('usuario_unidade.php', { action: 'buscar_usuarios', nome: nome, pagina: pagina }, function(res) {
                    $('#tabelaUsuarios').html(res.html || '');
                    paginaUsuarioAtual = Number(res.pagina || 0);
                    totalPaginasUsuario = Number(res.totalPaginas || 0);
                    renderPaginacaoUsuario();
                }, 'json').fail(function() {
                    $('#tabelaUsuarios').html('<tr><td colspan="2">Erro ao buscar usuários.</td></tr>');
                    $('#paginacaoUsuario').hide();
                });
            }

            $('#buscarNomeUsuario').on('input', function() {
                executarBuscaUsuarios(0);
            });

            $('#buscarUsuarioModal').on('show.bs.modal', function() {
                $('#buscarNomeUsuario').val('');
                $('#tabelaUsuarios').empty();
                $('#paginacaoUsuario').hide();
                paginaUsuarioAtual = 0;
                totalPaginasUsuario = 0;
            });

            // Clique direto na linha seleciona o usuário e fecha o modal
            $('#tabelaUsuarios').on('click', '.linha-usuario', function() {
                const cd = $(this).data('cd');
                const nome = $(this).data('nome');
                $('#cd_usuario').val(cd);
                $('#nome_usuario').val(nome);
                $('#buscarUsuarioModal').modal('hide');
                cdUsuarioAtualAssoc = cd;
                carregarAssociacoesDoUsuario(0);
            });

            $('#btnUsuarioAnterior').on('click', function() {
                if (paginaUsuarioAtual > 0) executarBuscaUsuarios(paginaUsuarioAtual - 1);
            });
            $('#btnUsuarioProxima').on('click', function() {
                if (paginaUsuarioAtual < totalPaginasUsuario - 1) executarBuscaUsuarios(paginaUsuarioAtual + 1);
            });
            $('#btnUsuarioUltima').on('click', function() {
                if (totalPaginasUsuario > 0) executarBuscaUsuarios(totalPaginasUsuario - 1);
            });
            $('#paginasUsuario').on('click', '.btn-pagina-usuario', function() {
                executarBuscaUsuarios(Number($(this).data('pagina')));
            });

            // Carregar usuário ao digitar código na tela principal
            function buscarUsuarioPorCodigo() {
                const cd = ($('#cd_usuario').val() || '').trim();
                if (!cd) {
                    $('#nome_usuario').val('');
                    return;
                }
                $.get('usuario_unidade.php', { action: 'buscar_usuario_por_codigo', cd_usuario: cd }, function(res) {
                    if (res && res.status !== 'error') {
                        $('#nome_usuario').val(res.NOME || '');
                    } else {
                        $('#nome_usuario').val('Não encontrado');
                    }
                }, 'json').fail(function() {
                    $('#nome_usuario').val('');
                });
            }

            $('#cd_usuario').on('blur', buscarUsuarioPorCodigo);
            $('#cd_usuario').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    buscarUsuarioPorCodigo();
                    $('#cd_unidade').focus();
                }
            });

            // =====================================================
            // BUSCA DE UNIDADE (paginado, seleção por linha)
            // =====================================================
            let paginaUnidadeAtual = 0;
            let totalPaginasUnidade = 0;

            function renderPaginacaoUnidade() {
                const container = $('#paginasUnidade');
                container.empty();
                if (totalPaginasUnidade <= 1) {
                    $('#paginacaoUnidade').hide();
                    return;
                }
                mostrarFlex('#paginacaoUnidade');
                const inicio = Math.max(0, paginaUnidadeAtual - 2);
                const fim = Math.min(totalPaginasUnidade - 1, inicio + 4);
                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaUnidadeAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-unidade" data-pagina="${i}">${i + 1}</button>`);
                }
                $('#btnUnidadeAnterior').prop('disabled', paginaUnidadeAtual === 0);
                $('#btnUnidadeProxima').prop('disabled', paginaUnidadeAtual >= totalPaginasUnidade - 1);
                $('#btnUnidadeUltima').prop('disabled', paginaUnidadeAtual >= totalPaginasUnidade - 1);
            }

            function executarBuscaUnidades(pagina = 0) {
                const descricao = ($('#buscarDescricaoUnidade').val() || '').trim();
                if (!descricao) {
                    $('#tabelaUnidades').empty();
                    $('#paginacaoUnidade').hide();
                    return;
                }
                $.get('usuario_unidade.php', { action: 'buscar_unidades', descricao: descricao, pagina: pagina }, function(res) {
                    $('#tabelaUnidades').html(res.html || '');
                    paginaUnidadeAtual = Number(res.pagina || 0);
                    totalPaginasUnidade = Number(res.totalPaginas || 0);
                    renderPaginacaoUnidade();
                }, 'json').fail(function() {
                    $('#tabelaUnidades').html('<tr><td colspan="2">Erro ao buscar unidades.</td></tr>');
                    $('#paginacaoUnidade').hide();
                });
            }

            $('#buscarDescricaoUnidade').on('input', function() {
                executarBuscaUnidades(0);
            });

            $('#buscarUnidadeModal').on('show.bs.modal', function() {
                $('#buscarDescricaoUnidade').val('');
                $('#tabelaUnidades').empty();
                $('#paginacaoUnidade').hide();
                paginaUnidadeAtual = 0;
                totalPaginasUnidade = 0;
            });

            $('#tabelaUnidades').on('click', '.linha-unidade', function() {
                $('#cd_unidade').val($(this).data('cd'));
                $('#descricao_unidade').val($(this).data('desc'));
                $('#buscarUnidadeModal').modal('hide');
            });

            $('#btnUnidadeAnterior').on('click', function() {
                if (paginaUnidadeAtual > 0) executarBuscaUnidades(paginaUnidadeAtual - 1);
            });
            $('#btnUnidadeProxima').on('click', function() {
                if (paginaUnidadeAtual < totalPaginasUnidade - 1) executarBuscaUnidades(paginaUnidadeAtual + 1);
            });
            $('#btnUnidadeUltima').on('click', function() {
                if (totalPaginasUnidade > 0) executarBuscaUnidades(totalPaginasUnidade - 1);
            });
            $('#paginasUnidade').on('click', '.btn-pagina-unidade', function() {
                executarBuscaUnidades(Number($(this).data('pagina')));
            });

            // Carregar unidade ao digitar código na tela principal
            function buscarUnidadePorCodigo() {
                const cd = ($('#cd_unidade').val() || '').trim();
                if (!cd) {
                    $('#descricao_unidade').val('');
                    return;
                }
                $.get('usuario_unidade.php', { action: 'buscar_unidade_por_codigo', cd_unidade: cd }, function(res) {
                    if (res && res.status !== 'error') {
                        $('#descricao_unidade').val(res.DESCRICAO || '');
                    } else {
                        $('#descricao_unidade').val('Não encontrada');
                    }
                }, 'json').fail(function() {
                    $('#descricao_unidade').val('');
                });
            }

            $('#cd_unidade').on('blur', buscarUnidadePorCodigo);
            $('#cd_unidade').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    buscarUnidadePorCodigo();
                }
            });

            // =====================================================
            // BUSCA DE ASSOCIAÇÃO (paginado, seleção por linha)
            // =====================================================
            let paginaAssocModalAtual = 0;
            let totalPaginasAssocModal = 0;

            function renderPaginacaoAssocModal() {
                const container = $('#paginasAssociacao');
                container.empty();
                if (totalPaginasAssocModal <= 1) {
                    $('#paginacaoAssociacao').hide();
                    return;
                }
                mostrarFlex('#paginacaoAssociacao');
                const inicio = Math.max(0, paginaAssocModalAtual - 2);
                const fim = Math.min(totalPaginasAssocModal - 1, inicio + 4);
                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaAssocModalAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-assoc-modal" data-pagina="${i}">${i + 1}</button>`);
                }
                $('#btnAssociacaoAnterior').prop('disabled', paginaAssocModalAtual === 0);
                $('#btnAssociacaoProxima').prop('disabled', paginaAssocModalAtual >= totalPaginasAssocModal - 1);
                $('#btnAssociacaoUltima').prop('disabled', paginaAssocModalAtual >= totalPaginasAssocModal - 1);
            }

            function executarBuscaAssociacoes(pagina = 0) {
                const termo = ($('#buscarDescricao').val() || '').trim();
                if (termo.length < 2) {
                    $('#tabelaAssociacoes').empty();
                    $('#paginacaoAssociacao').hide();
                    return;
                }
                $.get('usuario_unidade.php', { action: 'buscar_associacoes', termo: termo, pagina: pagina }, function(res) {
                    $('#tabelaAssociacoes').html(res.html || '');
                    paginaAssocModalAtual = Number(res.pagina || 0);
                    totalPaginasAssocModal = Number(res.totalPaginas || 0);
                    renderPaginacaoAssocModal();
                }, 'json').fail(function() {
                    $('#tabelaAssociacoes').html('<tr><td colspan="4">Erro ao buscar associações.</td></tr>');
                    $('#paginacaoAssociacao').hide();
                });
            }

            $('#buscarDescricao').on('input', function() {
                executarBuscaAssociacoes(0);
            });

            $('#buscarAssociacaoModal').on('show.bs.modal', function() {
                $('#buscarDescricao').val('');
                $('#tabelaAssociacoes').empty();
                $('#paginacaoAssociacao').hide();
                paginaAssocModalAtual = 0;
                totalPaginasAssocModal = 0;
            });

            $('#tabelaAssociacoes').on('click', '.linha-associacao', function() {
                const cd = $(this).data('cd-usuario');
                const nomeUsr = $(this).data('nome-usuario');
                $('#cd_usuario').val(cd);
                $('#nome_usuario').val(nomeUsr);
                $('#cd_unidade').val($(this).data('cd-unidade'));
                $('#descricao_unidade').val($(this).data('nome-unidade'));
                $('#buscarAssociacaoModal').modal('hide');
                cdUsuarioAtualAssoc = cd;
                carregarAssociacoesDoUsuario(0);
            });

            $('#btnAssociacaoAnterior').on('click', function() {
                if (paginaAssocModalAtual > 0) executarBuscaAssociacoes(paginaAssocModalAtual - 1);
            });
            $('#btnAssociacaoProxima').on('click', function() {
                if (paginaAssocModalAtual < totalPaginasAssocModal - 1) executarBuscaAssociacoes(paginaAssocModalAtual + 1);
            });
            $('#btnAssociacaoUltima').on('click', function() {
                if (totalPaginasAssocModal > 0) executarBuscaAssociacoes(totalPaginasAssocModal - 1);
            });
            $('#paginasAssociacao').on('click', '.btn-pagina-assoc-modal', function() {
                executarBuscaAssociacoes(Number($(this).data('pagina')));
            });

            // =====================================================
            // SALVAR FORMULÁRIO
            // =====================================================
            $('#formAssociacao').submit(function(e) {
                e.preventDefault();
                var cd_usuario = $('#cd_usuario').val();
                var cd_unidade = $('#cd_unidade').val();
                $.post('usuario_unidade.php', { cd_usuario: cd_usuario, cd_unidade: cd_unidade }, function(response) {
                    if (response.status === 'success') {
                        $('#successModalMessage').text(response.message || 'Associação realizada com sucesso!');
                        $('#successModal').modal('show');
                    } else {
                        $('#errorModalMessage').text(response.message);
                        $('#errorModal').modal('show');
                    }
                }, 'json').fail(function(xhr, status, error) {
                    $('#errorModalMessage').text('Erro ao salvar a associação: ' + error);
                    $('#errorModal').modal('show');
                });
            });

            $('#successModalOkButton').on('click', function() {
                $('#formAssociacao')[0].reset();
                // Recarrega as associações para refletir a nova inclusão
                if (cdUsuarioAtualAssoc) carregarAssociacoesDoUsuario(0);
            });

            // =====================================================
            // ASSOCIAÇÕES DO USUÁRIO SELECIONADO (tabela paginada)
            // =====================================================
            let paginaAssocAtual = 0;
            let totalPaginasAssoc = 0;
            let exclusaoPendente = null;

            function renderPaginacaoAssoc() {
                const container = $('#paginasAssocUsuario');
                container.empty();
                if (totalPaginasAssoc <= 1) {
                    $('#paginacaoAssocUsuario').hide();
                    return;
                }
                mostrarFlex('#paginacaoAssocUsuario');
                const inicio = Math.max(0, paginaAssocAtual - 2);
                const fim = Math.min(totalPaginasAssoc - 1, inicio + 4);
                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaAssocAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-assoc" data-pagina="${i}">${i + 1}</button>`);
                }
                $('#btnAssocAnterior').prop('disabled', paginaAssocAtual === 0);
                $('#btnAssocProxima').prop('disabled', paginaAssocAtual >= totalPaginasAssoc - 1);
                $('#btnAssocUltima').prop('disabled', paginaAssocAtual >= totalPaginasAssoc - 1);
            }

            function carregarAssociacoesDoUsuario(pagina = 0) {
                if (!cdUsuarioAtualAssoc) return;
                $.get('usuario_unidade.php', { action: 'buscar_associacoes_do_usuario', cd_usuario: cdUsuarioAtualAssoc, pagina: pagina }, function(res) {
                    $('#tabelaAssociacoesUsuario').html(res.html || '');
                    paginaAssocAtual = Number(res.pagina || 0);
                    totalPaginasAssoc = Number(res.totalPaginas || 0);
                    $('#nomeUsuarioAssoc').text($('#nome_usuario').val());
                    $('#secaoAssociacoes').show();
                    renderPaginacaoAssoc();
                }, 'json').fail(function() {
                    $('#tabelaAssociacoesUsuario').html('<tr><td colspan="5">Erro ao carregar associações.</td></tr>');
                    $('#secaoAssociacoes').show();
                    $('#paginacaoAssocUsuario').hide();
                });
            }

            function executarExclusaoAssociacao(cdUnidade, quantidadeLinhas) {
                $.post('usuario_unidade.php', {
                    action: 'excluir_associacao',
                    cd_usuario: cdUsuarioAtualAssoc,
                    cd_unidade: cdUnidade
                }, function(response) {
                    if (response.status === 'success') {
                        const paginaDestino = paginaAssocAtual > 0 && quantidadeLinhas === 1
                            ? paginaAssocAtual - 1
                            : paginaAssocAtual;
                        carregarAssociacoesDoUsuario(paginaDestino);
                    } else {
                        $('#errorModalMessage').text(response.message || 'Erro ao excluir a associação.');
                        $('#errorModal').modal('show');
                    }
                }, 'json').fail(function(xhr, status, error) {
                    $('#errorModalMessage').text('Erro ao excluir a associação: ' + error);
                    $('#errorModal').modal('show');
                });
            }

            $('#tabelaAssociacoesUsuario').on('click', '.btn-excluir-associacao', function() {
                const botao = $(this);
                const cdUnidade = botao.data('cd-unidade');
                const nomeUnidade = botao.data('nome-unidade');
                const quantidadeLinhas = $('#tabelaAssociacoesUsuario .btn-excluir-associacao').length;

                exclusaoPendente = {
                    cdUnidade: cdUnidade,
                    quantidadeLinhas: quantidadeLinhas
                };

                $('#confirmDeleteModalMessage').text(`Deseja realmente excluir a associação do usuário com a unidade "${nomeUnidade}"?`);
                $('#confirmDeleteModal').modal('show');
            });

            $('#btnConfirmarExclusao').on('click', function() {
                if (!exclusaoPendente) {
                    $('#confirmDeleteModal').modal('hide');
                    return;
                }

                const dadosExclusao = exclusaoPendente;
                exclusaoPendente = null;
                $('#confirmDeleteModal').modal('hide');
                executarExclusaoAssociacao(dadosExclusao.cdUnidade, dadosExclusao.quantidadeLinhas);
            });

            $('#confirmDeleteModal').on('hidden.bs.modal', function() {
                exclusaoPendente = null;
            });

            $('#btnAssocAnterior').on('click', function() {
                if (paginaAssocAtual > 0) carregarAssociacoesDoUsuario(paginaAssocAtual - 1);
            });
            $('#btnAssocProxima').on('click', function() {
                if (paginaAssocAtual < totalPaginasAssoc - 1) carregarAssociacoesDoUsuario(paginaAssocAtual + 1);
            });
            $('#btnAssocUltima').on('click', function() {
                if (totalPaginasAssoc > 0) carregarAssociacoesDoUsuario(totalPaginasAssoc - 1);
            });
            $('#paginasAssocUsuario').on('click', '.btn-pagina-assoc', function() {
                carregarAssociacoesDoUsuario(Number($(this).data('pagina')));
            });
        });
    </script>
</body>
</html>
