<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Configuração Ponto de Pedido - Entrada Rápida</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .input-rapido { background-color: #f8f9fa; border: 2px solid #dee2e6; }
        .input-rapido:focus { border-color: #28a745; box-shadow: none; }
        .bg-dark-light { background-color: #e9ecef; }
        .table-scroll { height: 60vh; overflow-y: auto; }
        thead th { position: sticky; top: 0; background: white; z-index: 10; }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid p-4">
        <h4><i class="fas fa-shipping-fast"></i> Ponto de Pedido - Entrada Rápida</h4>
        <hr>

        <div class="card mb-3 shadow-sm">
            <div class="card-body py-2">
                <div class="form-row align-items-center">
                    <div class="form-group col-md-4 mb-0">
                        <label class="small font-weight-bold">Unidade de Destino:</label>
                        <select id="sel_unidade" class="form-control form-control-sm border-primary"></select>
                    </div>
                    <div class="col-md-8 text-right pt-4">
                        <span class="badge badge-info p-2" id="info_status">Selecione a unidade para operar</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3 shadow-sm border-success">
            <div class="card-header bg-success text-white py-1 small text-uppercase font-weight-bold">
                Inserir / Editar Produto
            </div>
            <div class="card-body py-2">
                <div class="form-row">
                    <div class="form-group col-md-1 mb-0">
                        <label class="small">Código</label>
                        <input type="number" id="ins_codigo" class="form-control form-control-sm input-rapido" placeholder="Cód">
                    </div>
                    <div class="form-group col-md-5 mb-0">
                        <label class="small">Descrição do Produto</label>
                        <input type="text" id="ins_nome" class="form-control form-control-sm bg-dark-light" readonly placeholder="Nome do Produto">
                    </div>
                    <div class="form-group col-md-2 mb-0">
                        <label class="small">Qtd Mínima</label>
                        <input type="number" id="ins_minimo" class="form-control form-control-sm input-rapido" placeholder="0">
                    </div>
                    <div class="form-group col-md-2 mb-0">
                        <label class="small">Qtd Ideal</label>
                        <input type="number" id="ins_ideal" class="form-control form-control-sm input-rapido" placeholder="0">
                    </div>
                    <div class="form-group col-md-2 mb-0 pt-4">
                        <button class="btn btn-success btn-sm btn-block" id="btn_salvar_direto">
                            <i class="fas fa-save"></i> SALVAR
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-scroll">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-dark">
                            <tr>
                                <th width="10%">Código</th>
                                <th width="50%">Descrição</th>
                                <th width="15%" class="text-center">Mínima</th>
                                <th width="15%" class="text-center">Ideal</th>
                                <th width="10%" class="text-center">Ação</th>
                            </tr>
                        </thead>
                        <tbody id="lista_config">
                            <tr><td colspan="5" class="text-center p-4">Selecione uma unidade.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const BACKEND = 'ponto_pedido.php';

        function carregarConfiguracao() {
            const unid = $('#sel_unidade').val();
            if(!unid) return;
            $.get(BACKEND, { action: 'listar_configuracao', unidade: unid }, function(res) {
                let html = '';
                res.forEach(i => {
                    html += `<tr>
                        <td>${i.CD_PRODUTO}</td>
                        <td>${i.NOME}</td>
                        <td class="text-center font-weight-bold text-danger">${i.QUANTIDADE_MINIMA}</td>
                        <td class="text-center font-weight-bold text-primary">${i.QUANTIDADE_IDEAL}</td>
                        <td class="text-center">
                            <button class="btn btn-xs btn-link text-info" onclick="editarDireto(${i.CD_PRODUTO}, '${i.NOME}', ${i.QUANTIDADE_MINIMA}, ${i.QUANTIDADE_IDEAL})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-xs btn-link text-danger" onclick="excluirItem(${i.CD_PRODUTO})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
                $('#lista_config').html(html || '<tr><td colspan="5" class="text-center p-4">Vazio.</td></tr>');
            }, 'json');
        }

        // BUSCA PRODUTO PELO CÓDIGO (AO DAR ENTER NO CÓDIGO)
        function buscarProdutoPorCodigo(codigo) {
            if(!codigo) return;
            $.get(BACKEND, { action: 'buscar_produto_id', cd_produto: codigo }, function(p) {
                if(p) {
                    $('#ins_nome').val(p.NOME);
                    $('#ins_minimo').focus();
                } else {
                    Swal.fire('Não encontrado', 'Código de produto inexistente.', 'error');
                    $('#ins_codigo').val('').focus();
                    $('#ins_nome').val('');
                }
            }, 'json');
        }

        function editarDireto(cd, nome, min, ideal) {
            $('#ins_codigo').val(cd);
            $('#ins_nome').val(nome);
            $('#ins_minimo').val(min).focus();
            $('#ins_ideal').val(ideal);
        }

        function salvarItem() {
            const unid = $('#sel_unidade').val();
            const prod = $('#ins_codigo').val();
            if(!unid || !prod) { Swal.fire('Erro', 'Selecione a unidade e o produto.', 'warning'); return; }

            const dados = {
                acao: 'salvar_item',
                unidade: unid,
                produto: prod,
                minimo: $('#ins_minimo').val(),
                ideal: $('#ins_ideal').val()
            };

            $.post(BACKEND, dados, function(r) {
                if(r.success) {
                    carregarConfiguracao();
                    // Limpa e foca no código para o próximo
                    $('#ins_codigo').val('').focus();
                    $('#ins_nome').val('');
                    $('#ins_minimo').val('');
                    $('#ins_ideal').val('');
                }
            }, 'json');
        }

        function excluirItem(cd) {
            if(confirm('Remover configuração?')) {
                $.post(BACKEND, { acao: 'excluir_item', unidade: $('#sel_unidade').val(), produto: cd }, function() {
                    carregarConfiguracao();
                });
            }
        }

        $(document).ready(function() {
            // Carrega Unidades
            $.get(BACKEND, { action: 'listar_unidades' }, function(res) {
                $('#sel_unidade').html('<option value="">Selecione...</option>');
                res.forEach(u => $('#sel_unidade').append(`<option value="${u.CD_UNIDADE}">${u.DESCRICAO}</option>`));
            }, 'json');

            $('#sel_unidade').change(function() {
                $('#info_status').text('Operando na Unidade: ' + $("#sel_unidade option:selected").text());
                carregarConfiguracao();
                $('#ins_codigo').focus();
            });

            // GESTÃO DE TECLAS (ENTER)
            $('#ins_codigo').on('keypress', function(e) {
                if(e.which == 13) buscarProdutoPorCodigo($(this).val());
            });

            $('#ins_minimo').on('keypress', function(e) {
                if(e.which == 13) $('#ins_ideal').focus();
            });

            $('#ins_ideal').on('keypress', function(e) {
                if(e.which == 13) salvarItem();
            });

            $('#btn_salvar_direto').click(salvarItem);
        });
    </script>
</body>
</html>