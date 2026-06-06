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
    <title>Cadastro de Unidades - MaisSaude</title>
    <link rel="stylesheet" href="/maissaude/assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom {
            width: auto;
            padding: 10px 20px;
        }
        #listaUnidades tr:hover {
            background-color: #f5f5f5;
            cursor: pointer;
        }
        .form-check-input {
            margin-left: 0;
        }
        .form-check-label {
            margin-left: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Cadastro de Unidades</h2>

        <form id="formCadastro" method="post" action="cadastro_unidade.php" autocomplete="off">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_unidade">Código</label>
                    <input type="text" class="form-control" id="cd_unidade" name="cd_unidade" readonly>
                </div>
                <div class="form-group col-md-6">
                    <label for="descricao">Descrição</label>
                    <input type="text" class="form-control" id="descricao" name="descricao" required autocomplete="off">
                </div>
                <div class="form-group col-md-3">
                    <label for="master">Master</label>
                    <select class="form-control" id="master" name="master" required>
                        <option value="N">Não</option>
                        <option value="S">Sim</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_ubs" name="sn_ubs">
                        <label class="form-check-label" for="sn_ubs">
                            UBS
                        </label>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="sn_transferencia" name="sn_transferencia">
                        <label class="form-check-label" for="sn_transferencia">
                            Permite Transferência
                        </label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
            <button type="button" class="btn btn-secondary btn-custom" data-toggle="modal" data-target="#buscarUnidadeModal">Buscar</button>
        </form>

        <div class="mt-4">
            <h4>Unidades Cadastradas</h4>
            <div id="listaUnidadesContainer" style="max-height: 400px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: .25rem;">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                        <tr>
                            <th>Código</th>
                            <th>Descrição</th>
                            <th>Master</th>
                            <th>UBS</th> <th>Transf.</th> </tr>
                    </thead>
                    <tbody id="listaUnidades"></tbody>
                </table>
            </div>
        </div>
    </div>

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
                        <label for="buscarDescricao">Descrição</label>
                        <input type="text" class="form-control" id="buscarDescricao" name="buscarDescricao" placeholder="Digite a descrição para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Selecionar</th>
                                <th>Código</th>
                                <th>Descrição</th>
                                <th>Master</th>
                                <th>UBS</th> <th>Transf.</th> </tr>
                        </thead>
                        <tbody id="tabelaUnidades">
                            </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="selecionarUnidade">OK</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="sucessoModal" tabindex="-1" aria-labelledby="sucessoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sucessoModalLabel">Sucesso</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Operação realizada com sucesso!
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Função para resetar o formulário
        function resetFormulario() {
            $('#formCadastro')[0].reset();
            $('#cd_unidade').val('');
            $('#formTitle').text('Cadastro de Unidades');
            // Garante que os checkboxes estão desmarcados
            $('#sn_ubs').prop('checked', false);
            $('#sn_transferencia').prop('checked', false);
        }

        // Função para carregar todas as unidades na lista principal
        function carregarTodasUnidades() {
            $.ajax({
                url: 'cadastro_unidade.php',
                method: 'GET',
                data: { action: 'listar_todas' },
                dataType: 'json',
                success: function(data) {
                    var lista = $('#listaUnidades');
                    lista.empty();
                    if (data && data.length > 0) {
                        data.forEach(function(unidade) {
                            const ubs = unidade.SN_UBS === 'S' ? 'Sim' : 'Não';
                            const transf = unidade.SN_TRANSFERENCIA === 'S' ? 'Sim' : 'Não';
                            lista.append(`<tr data-id="${unidade.CD_UNIDADE}" style="cursor: pointer;">
                                <td>${unidade.CD_UNIDADE}</td>
                                <td>${unidade.DESCRICAO}</td>
                                <td>${unidade.MASTER === 'S' ? 'Sim' : 'Não'}</td>
                                <td>${ubs}</td>
                                <td>${transf}</td>
                                </tr>`);
                        });
                    } else {
                        lista.append('<tr><td colspan="5">Nenhuma unidade cadastrada.</td></tr>');
                    }
                },
                error: function() {
                    $('#listaUnidades').html('<tr><td colspan="5">Erro ao carregar unidades.</td></tr>');
                }
            });
        }

        // Função para carregar uma unidade por ID (para edição/seleção)
        function carregarUnidadePorId(unidadeId) {
            $.ajax({
                url: 'cadastro_unidade.php',
                method: 'GET',
                data: { action: 'carregar', id: unidadeId },
                dataType: 'json',
                success: function(data) {
                    if (data.CD_UNIDADE) {
                        $('#cd_unidade').val(data.CD_UNIDADE);
                        $('#descricao').val(data.DESCRICAO);
                        $('#master').val(data.MASTER || 'N');
                        
                        // NOVOS CAMPOS: Define o estado do checkbox
                        $('#sn_ubs').prop('checked', data.SN_UBS === 'S');
                        $('#sn_transferencia').prop('checked', data.SN_TRANSFERENCIA === 'S');
                        
                        $('#formTitle').text(`Edição de Unidade: ${data.CD_UNIDADE}`);
                        $('#buscarUnidadeModal').modal('hide'); 
                    } else {
                        alert(data.message || 'Unidade não encontrada.');
                    }
                },
                error: function() {
                    alert('Erro ao carregar os dados da unidade.');
                }
            });
        }


        $(document).ready(function() {
            carregarTodasUnidades();

            // 1. Busca de unidades no MODAL (Busca AJAX)
            $('#buscarDescricao').on('input', function() {
                var descricao = $(this).val();
                if (descricao.length >= 2 || descricao.length === 0) {
                    $.ajax({
                        url: 'cadastro_unidade.php',
                        method: 'GET',
                        data: { action: 'buscar', descricao: descricao },
                        success: function(data) {
                            $('#tabelaUnidades').html(data);
                        },
                        error: function(xhr, status, error) {
                            console.error('Erro na busca:', status, error);
                        }
                    });
                } else {
                     $('#tabelaUnidades').empty();
                }
            });

            // 2. Carregar dados da unidade no formulário ao clicar na lista principal
            $('#listaUnidades').on('click', 'tr', function() {
                var unidadeId = $(this).data('id');
                if (unidadeId) {
                    carregarUnidadePorId(unidadeId);
                }
            });

            // 3. Selecionar unidade do Modal para Edição
            $('#selecionarUnidade').on('click', function() {
                var radioSelecionado = $('#tabelaUnidades input[name="unidadeSelecionada"]:checked');
                
                if (radioSelecionado.length > 0) {
                    var unidadeId = radioSelecionado.val();
                    
                    carregarUnidadePorId(unidadeId);
                } else {
                    alert('Por favor, selecione uma unidade.');
                }
            });

            // 4. Mostrar o modal de sucesso (Retorno do POST)
            <?php if (isset($_GET['success']) && $_GET['success'] == 'true'): ?>
                $('#sucessoModal').modal('show');
            <?php elseif (isset($_GET['error'])): ?>
                alert('Erro na operação: <?php echo htmlspecialchars($_GET['error']); ?>');
            <?php endif; ?>

             // Recarregar a lista após o modal de sucesso ser fechado
            $('#sucessoModal').on('hidden.bs.modal', function () {
                resetFormulario();
                carregarTodasUnidades();
            });
        });
    </script>
</body>
</html>