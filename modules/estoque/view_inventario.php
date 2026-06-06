<?php 
session_start(); 
require_once '../../config/db.php';

// Busca unidades permitidas
$stmt_un = $pdo->prepare("SELECT u.CD_UNIDADE, u.DESCRICAO FROM UNIDADE u 
                         INNER JOIN USUARIO_UNIDADE uu ON u.CD_UNIDADE = uu.CD_UNIDADE 
                         WHERE uu.CD_USUARIO = ?");
$stmt_un->execute([$_SESSION['cd_usuario']]); 
$unidades = $stmt_un->fetchAll(); 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Inventário - MaisSaúde</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        .table-scroll { height: 500px; overflow-y: auto; border: 1px solid #dee2e6; background: #fff; position: relative; }
        .table-scroll thead th { position: sticky; top: 0; background: #f8f9fa; z-index: 10; border-bottom: 2px solid #dee2e6; box-shadow: inset 0 -1px 0 #dee2e6; }
        .input-fisico { width: 100px; font-weight: bold; text-align: center; border-color: #ced4da; }
        .input-fisico:focus { border-color: #80bdff; box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25); }
        .dif-negativa { color: #dc3545; font-weight: bold; background-color: #fff5f5; }
        .dif-positiva { color: #28a745; font-weight: bold; background-color: #f6fff6; }
        .bg-filtros { background: #fff; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .btn-xs { padding: 0.1rem 0.4rem; font-size: 0.75rem; }
        #loader { display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 9999; }
    </style>
</head>
<body>

<div id="loader"><div class="spinner-border text-primary" role="status"></div></div>

<div class="container-fluid py-4">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-boxes"></i> Módulo de Inventário de Estoque</h5>
            <div class="d-flex align-items-center bg-white text-dark rounded px-3 py-1">
                <span class="small font-weight-bold mr-2">Código de Inventário:</span>
                <span id="exibe_codigo" class="h6 mb-0 text-primary">---</span>
                <button class="btn btn-outline-primary btn-xs ml-2" onclick="listarInventarios()" title="Localizar outro inventário">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
            </div>
        </div>
        
        <div class="card-body">
            <div class="row mb-4 p-3 bg-filtros mx-0 align-items-end">
                <div class="col-md-2">
                    <label class="small font-weight-bold"><i class="fas fa-hospital"></i> Unidade:</label>
                    <select id="cd_unidade" class="form-control form-control-sm">
                        <?php foreach($unidades as $u): ?>
                            <option value="<?= $u['CD_UNIDADE'] ?>"><?= $u['DESCRICAO'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Uso Paciente:</label>
                    <select id="flt_paciente" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="S">Sim</option>
                        <option value="N">Não</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Uso Consumo:</label>
                    <select id="flt_consumo" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="S">Sim</option>
                        <option value="N">Não</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Controla Lote:</label>
                    <select id="flt_lote" class="form-control form-control-sm">
                        <option value="S">Sim</option>
                        <option value="N">Não</option>
                        <option value="">Ambos</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Movimentação:</label>
                    <select id="flt_movimentacao" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="S">Com Movimentação</option>
                        <option value="N">Sem Movimentação</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Zerados:</label>
                    <select id="flt_zerados" class="form-control form-control-sm">
                        <option value="N">Não (Com Saldo)</option>
                        <option value="S">Sim (Zerados)</option>
                        <option value="">Ambos</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small font-weight-bold">Espécie:</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="flt_especie_desc" placeholder="Todas" readonly>
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" data-toggle="modal" data-target="#modalEspecie" title="Selecionar Espécie">
                                <i class="fas fa-ellipsis-h"></i>
                            </button>
                        </div>
                    </div>
                    <input type="hidden" id="flt_especie">
                </div>
                <div class="col-md-3 text-right">
                    <div class="btn-group btn-group-sm shadow-sm">
                        <button class="btn btn-success" onclick="promptTipoInventario()"><i class="fas fa-plus-circle"></i> Gerar Inventário</button>
                        <button class="btn btn-info" id="btnImprimir" style="display:none;" onclick="imprimirContagem()"><i class="fas fa-print"></i></button>
                    </div>
                    <button class="btn btn-danger btn-sm shadow-sm ml-2" id="btnFinalizar" style="display:none;" onclick="finalizarInventario()"><i class="fas fa-check-double"></i> Finalizar</button>
                </div>
            </div>

            <div id="area_adicionar_item" class="card shadow-sm mb-4" style="display:none;">
                <div class="card-header bg-light font-weight-bold">
                    <i class="fas fa-plus"></i> Adicionar Item Não Listado
                </div>
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-1">
                            <label class="small">Cód.</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="add_cd_produto">
                                <div class="input-group-append">
                                    <button class="btn btn-secondary" data-toggle="modal" data-target="#modalPesquisarProduto">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label class="small">Produto</label>
                            <input type="text" class="form-control form-control-sm" id="add_nome_produto" readonly>
                            <input type="hidden" id="add_sn_lote_val">
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small">Lote</label>
                            <input type="text" class="form-control form-control-sm" id="add_lote" disabled>
                            <datalist id="lista_lotes_produto"></datalist>
                        </div>
                        <div class="form-group col-md-2">
                            <label class="small">Validade</label>
                            <input type="date" class="form-control form-control-sm" id="add_validade" disabled>
                        </div>
                        <div class="form-group col-md-1">
                            <label class="small">Qtd. Física</label>
                            <input type="number" class="form-control form-control-sm" id="add_qtde_fisica" min="0">
                        </div>
                        <div class="form-group col-md-2">
                            <button class="btn btn-primary btn-sm btn-block" onclick="adicionarItemManual()">Adicionar à Lista</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-scroll shadow-sm rounded">
                <table class="table table-sm table-hover table-bordered mb-0">
                    <thead>
                        <tr class="text-center text-uppercase small font-weight-bold">
                            <th class="text-left" style="width: 80px;">Cód. Produto</th>
                            <th class="text-left">Produto</th>
                            <th>Lote</th>
                            <th>Validade</th>
                            <th>Saldo Sistema</th>
                            <th>Contagem Física</th>
                            <th>Diferença</th>
                        </tr>
                    </thead>
                    <tbody id="lista_itens">
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-search fa-2x mb-2"></i><br>Selecione os filtros e inicie a contagem.
                        </td></tr>
                    </tbody>
                </table>
            </div>

            <div class="row mt-3">
                <div class="col-md-4">
                    <div class="alert alert-light p-2 border mb-0">
                        <small>Total de Lotes em Contagem: <b id="total_registros" class="text-primary">0</b></small>
                    </div>
                </div>
                <div class="col-md-8 d-flex justify-content-end">
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item" id="btnAnterior"><button class="page-link" onclick="mudarPagina(-1)"><i class="fas fa-chevron-left"></i> Anterior</button></li>
                            <li class="page-item disabled"><span class="page-link bg-light">Página <b id="pag_atual">1</b> de <b id="pag_total">1</b></span></li>
                            <li class="page-item" id="btnProximo"><button class="page-link" onclick="mudarPagina(1)">Próximo <i class="fas fa-chevron-right"></i></button></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalBusca" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg shadow-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title small">Histórico de Inventários</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>ID</th>
                            <th>Data/Hora Abertura</th>
                            <th>Unidade</th>
                            <th>Situação</th>
                            <th class="text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody id="lista_busca"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPesquisarProduto" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar Produto</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control mb-3" id="inputBuscaProduto" placeholder="Digite o nome do produto...">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Selecionar</th><th>Cód</th><th>Nome</th><th>Unid.</th></tr></thead>
                    <tbody id="resultadoBuscaProduto"></tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="btnConfirmarProduto">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEspecie" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h5 class="modal-title">Selecionar Espécie</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <button class="btn btn-outline-secondary btn-sm btn-block mb-2" onclick="selecionarEspecie(null, 'Todas')">
                    <i class="fas fa-cube"></i> TODAS AS ESPÉCIES
                </button>
                <hr>
                <div id="listaEspecies" class="list-group" style="max-height: 400px; overflow-y: auto;"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

<script>
    let cd_inv_ativo = null;
    let pagina_atual = 1;
    let lotesProdutoAtual = [];
    let lotesCarregadosParaProduto = null;

    function loader(show) { $('#loader').css('display', show ? 'block' : 'none'); }

    function resetarCamposLote() {
        $('#add_lote').val('').removeAttr('list');
        $('#add_validade').val('');
        $('#lista_lotes_produto').empty();
        lotesProdutoAtual = [];
        lotesCarregadosParaProduto = null;
    }

    function configurarCampoLoteParaProduto(snLoteVal) {
        const controlaLote = snLoteVal === 'S';
        if (controlaLote) {
            $('#add_lote, #add_validade').prop('disabled', false);
            $('#add_lote').focus();
        } else {
            $('#add_lote, #add_validade').prop('disabled', true).val('');
            $('#add_qtde_fisica').focus();
        }
    }

    function preencherLotesDatalist(lotes) {
        const datalist = $('#lista_lotes_produto').empty();
        lotes.forEach(lote => {
            const saldo = Number(lote.SALDO || 0);
            const validade = lote.VALIDADE || '';
            const label = `Val: ${validade || '---'} | Saldo: ${saldo}`;
            datalist.append(`<option value="${lote.IDENTIFICADOR_LOTE}" label="${label}"></option>`);
        });
        $('#add_lote').attr('list', 'lista_lotes_produto');
    }

    function carregarLotesProdutoInventario(cdProduto) {
        if (!cdProduto) return;
        if (lotesCarregadosParaProduto === cdProduto) return;

        $.get('inventario.php?action=listar_lotes_produto', { cd_produto: cdProduto }, function(lotes) {
            lotesProdutoAtual = Array.isArray(lotes) ? lotes : [];
            lotesCarregadosParaProduto = cdProduto;
            preencherLotesDatalist(lotesProdutoAtual);
        }, 'json');
    }

    function aplicarLoteSelecionadoOuDigitado() {
        const loteDigitado = ($('#add_lote').val() || '').trim().toUpperCase();
        if (!loteDigitado) {
            $('#add_validade').val('');
            return;
        }

        const loteEncontrado = lotesProdutoAtual.find(l => (l.IDENTIFICADOR_LOTE || '').toUpperCase() === loteDigitado);
        if (loteEncontrado) {
            $('#add_validade').val(loteEncontrado.DT_VALIDADE || '');
        }
    }

    function promptTipoInventario() {
        Swal.fire({
            title: 'Qual tipo de inventário?',
            text: 'Você pode pré-carregar itens com saldo ou iniciar uma contagem em branco.',
            icon: 'question',
            showDenyButton: true,
            confirmButtonText: '<i class="fas fa-tasks"></i> Com Itens do Estoque',
            denyButtonText: '<i class="fas fa-clipboard"></i> Contagem em Branco',
            confirmButtonColor: '#28a745',
            denyButtonColor: '#17a2b8',
        }).then((result) => {
            if (result.isConfirmed) {
                gerarInventario('com_itens');
            } else if (result.isDenied) {
                gerarInventario('sem_itens');
            }
        });
    }

    function gerarInventario(tipo) {
        let dados = {
            cd_unidade: $('#cd_unidade').val(),
            flt_paciente: $('#flt_paciente').val(),
            flt_consumo: $('#flt_consumo').val(),
            flt_lote: $('#flt_lote').val(),
            flt_movimentacao: $('#flt_movimentacao').val(),
            flt_zerados: $('#flt_zerados').val(),
            flt_especie: $('#flt_especie').val(),
            tipo_geracao: tipo
        };

        const texto = tipo === 'com_itens' ? 'O sistema capturará o saldo atual de todos os itens conforme os filtros.' : 'Será criado um inventário em branco para contagem manual.';

        Swal.fire({
            title: 'Gerar Novo Inventário?',
            text: texto,
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            confirmButtonText: 'Sim, Gerar Agora!',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                loader(true);
                $.post('inventario.php?action=gerar_inventario', dados, function(res) {
                    loader(false);
                    if(res.success) {
                        cd_inv_ativo = res.cd_inventario;
                        $('#exibe_codigo').text(cd_inv_ativo);
                        $('#btnFinalizar, #btnImprimir').fadeIn();
                        $('#area_adicionar_item').slideDown();
                        carregarItens(1);
                        let msg = 'Inventário #' + cd_inv_ativo + ' gerado com sucesso.';
                        if (res.tipo_geracao === 'com_itens') {
                            msg += ' Itens carregados: ' + (res.itens_inseridos || 0) + '.';
                        }
                        Swal.fire('Sucesso!', msg, 'success');
                    } else {
                        Swal.fire('Erro', res.error, 'error');
                    }
                }, 'json');
            }
        });
    }

    function carregarItens(pag) {
        if(!cd_inv_ativo) return;
        loader(true);
        $.get('inventario.php?action=listar_itens', { cd_inventario: cd_inv_ativo, pagina: pag }, function(res) {
            loader(false);
            let html = '';
            if(res.itens.length > 0) {
                res.itens.forEach(i => {
                    let corDif = i.DIFERENCA < 0 ? 'dif-negativa' : (i.DIFERENCA > 0 ? 'dif-positiva' : '');
                    const loteLabel = i.IDENTIFICADOR_LOTE ? i.IDENTIFICADOR_LOTE : 'SEM LOTE';
                    const validadeLabel = i.VALIDADE ? i.VALIDADE : '-';
                    html += `<tr class="text-center align-middle">
                        <td class="text-left font-weight-bold small">${i.CD_PRODUTO}</td>
                        <td class="text-left font-weight-bold small">${i.NOME_PRODUTO}</td>
                        <td><span class="badge badge-secondary">${loteLabel}</span></td>
                        <td><small>${validadeLabel}</small></td>
                        <td class="text-muted font-italic">${i.QT_ESTOQUE_SISTEMA}</td>
                        <td>
                            <input type="number" class="form-control form-control-sm input-fisico mx-auto" 
                                   value="${i.QT_ESTOQUE_FISICO}" 
                                   onchange="salvarItem(${i.CD_IT_INVENTARIO}, this.value)">
                        </td>
                        <td id="dif_${i.CD_IT_INVENTARIO}" class="${corDif}">${i.DIFERENCA}</td>
                    </tr>`;
                });
            } else {
                html = '<tr><td colspan="7" class="text-center py-4">Nenhum registro nesta página.</td></tr>';
            }
            
            $('#lista_itens').html(html);
            $('#pag_atual').text(res.pagina_atual);
            $('#pag_total').text(res.total_paginas);
            $('#total_registros').text(res.total_registros);
            pagina_atual = res.pagina_atual;
            
            // Controle de botões de página
            $('#btnAnterior').toggleClass('disabled', pagina_atual === 1);
            $('#btnProximo').toggleClass('disabled', pagina_atual >= res.total_paginas);

        }, 'json').fail(function() { loader(false); Swal.fire('Erro', 'Falha ao carregar itens.', 'error'); });
    }

    function salvarItem(id, valor) {
        $.post('inventario.php?action=atualizar_item', { id: id, fisico: valor }, function(res) {
            if(res.success) {
                let celula = $('#dif_' + id);
                celula.text(res.diferenca).removeClass('dif-negativa dif-positiva');
                if(res.diferenca < 0) celula.addClass('dif-negativa');
                if(res.diferenca > 0) celula.addClass('dif-positiva');
            }
        }, 'json');
    }

    function adicionarItemManual() {
        const dados = {
            cd_inventario: cd_inv_ativo,
            cd_produto: $('#add_cd_produto').val(),
            identificador_lote: $('#add_lote').val(),
            dt_validade: $('#add_validade').val(),
            qt_fisica: $('#add_qtde_fisica').val(),
            sn_lote_val: $('#add_sn_lote_val').val()
        };

        if (!dados.cd_produto || !dados.qt_fisica || dados.qt_fisica <= 0) {
            Swal.fire('Atenção', 'Produto e Quantidade Física (maior que zero) são obrigatórios.', 'warning');
            return;
        }

        if (dados.sn_lote_val === 'S' && (!dados.identificador_lote || !dados.dt_validade)) {
            Swal.fire('Atenção', 'Lote e Validade são obrigatórios para este produto.', 'warning');
            return;
        }

        loader(true);
        $.post('inventario.php?action=adicionar_item_manual', dados, function(res) {
            loader(false);
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Item Adicionado!', showConfirmButton: false, timer: 1500 });
                $('#add_cd_produto, #add_nome_produto, #add_lote, #add_validade, #add_qtde_fisica, #add_sn_lote_val').val('');
                $('#add_lote, #add_validade').prop('disabled', true);
                $('#lista_lotes_produto').empty();
                lotesProdutoAtual = [];
                lotesCarregadosParaProduto = null;
                carregarItens(pagina_atual);
            } else {
                Swal.fire('Erro', res.error, 'error');
            }
        }, 'json');
    }

    function mudarPagina(dir) {
        let n = pagina_atual + dir;
        let total = parseInt($('#pag_total').text());
        if(n > 0 && n <= total) carregarItens(n);
    }

    function listarInventarios() {
        let un = $('#cd_unidade').val();
        loader(true);
        $.get('inventario.php?action=buscar_inventarios', { cd_unidade: un }, function(res) {
            loader(false);
            let html = '';
            res.forEach(i => {
                let badge = i.SITUACAO == 'A' ? 'badge-warning' : (i.SITUACAO == 'F' ? 'badge-success' : 'badge-danger');
                let texto = i.SITUACAO == 'A' ? 'Aberto' : (i.SITUACAO == 'F' ? 'Fechado' : 'Cancelado');
                let acoes = `<button class="btn btn-primary btn-xs" onclick="selecionarInv(${i.CD_INVENTARIO}, '${i.SITUACAO}')">
                                <i class="fas fa-folder-open"></i> Abrir
                             </button>`;
                if (i.SITUACAO === 'A') {
                    acoes += ` <button class="btn btn-danger btn-xs ml-1" onclick="excluirInventario(${i.CD_INVENTARIO});">
                                  <i class="fas fa-trash"></i> Excluir
                               </button>`;
                }
                html += `<tr>
                    <td class="font-weight-bold">#${i.CD_INVENTARIO}</td>
                    <td>${i.DATA}</td>
                    <td>${i.UNIDADE || '-'}</td>
                    <td><span class="badge ${badge}">${texto}</span></td>
                    <td class="text-center">
                        ${acoes}
                    </td>
                </tr>`;
            });
            $('#lista_busca').html(html);
            $('#modalBusca').modal('show');
        }, 'json');
    }

    function excluirInventario(cdInventario) {
        const cdUnidade = $('#cd_unidade').val();
        Swal.fire({
            title: 'Excluir inventário?',
            text: `O inventário #${cdInventario} será removido junto com todos os itens lançados.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sim, excluir',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            loader(true);
            $.post('inventario.php?action=excluir_inventario', {
                cd_inventario: cdInventario,
                cd_unidade: cdUnidade
            }, function(res) {
                loader(false);
                if (res.success) {
                    if (String(cd_inv_ativo) === String(cdInventario)) {
                        cd_inv_ativo = null;
                        $('#exibe_codigo').text('---');
                        $('#btnFinalizar, #btnImprimir').hide();
                        $('#area_adicionar_item').slideUp();
                        $('#lista_itens').html('<tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-search fa-2x mb-2"></i><br>Selecione os filtros e inicie a contagem.</td></tr>');
                        $('#pag_atual').text('1');
                        $('#pag_total').text('1');
                        $('#total_registros').text('0');
                    }
                    Swal.fire('Excluído!', 'Inventário removido com sucesso.', 'success');
                    listarInventarios();
                } else {
                    Swal.fire('Erro', res.error || 'Falha ao excluir inventário.', 'error');
                }
            }, 'json').fail(function() {
                loader(false);
                Swal.fire('Erro', 'Falha de comunicação ao excluir inventário.', 'error');
            });
        });
    }

    function selecionarInv(id, situacao) {
        cd_inv_ativo = id;
        $('#exibe_codigo').text(id);
        $('#modalBusca').modal('hide');
        if (situacao === 'A') {
            $('#btnFinalizar, #btnImprimir').fadeIn();
            $('#area_adicionar_item').slideDown();
        } else {
            $('#btnFinalizar').hide();
            $('#btnImprimir').fadeIn();
            $('#area_adicionar_item').slideUp();
        }
        carregarItens(1);
    }

    function imprimirContagem() {
        if(!cd_inv_ativo) return;
        window.open('relatorio_inventario.php?cd_inventario=' + cd_inv_ativo, '_blank');
    }

    function finalizarInventario() {
        Swal.fire({
            title: 'Deseja Finalizar?',
            text: "O sistema irá gerar notas de Entrada/Saída para ajustar o estoque físico ao sistema. Esta ação não pode ser desfeita.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sim, Finalizar Ajustes!'
        }).then((result) => {
            if (result.isConfirmed) {
                loader(true);
                $.post('inventario.php?action=finalizar_inventario', { cd_inventario: cd_inv_ativo }, function(res) {
                    loader(false);
                    if(res.success) {
                        Swal.fire('Finalizado!', 'Estoque atualizado com sucesso.', 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Erro', res.error, 'error');
                    }
                }, 'json');
            }
        });
    }

    function selecionarEspecie(cd_especie, descricao) {
        $('#flt_especie').val(cd_especie || '');
        $('#flt_especie_desc').val(descricao || 'Todas');
        $('#modalEspecie').modal('hide');
    }

    function carregarEspecies() {
        $.get('cadastro_especie.php?action=listar_todas', function(especies) {
            let html = '';
            if (Array.isArray(especies)) {
                especies.forEach(esp => {
                    html += `<button class="list-group-item list-group-item-action" type="button" onclick="selecionarEspecie(${esp.CD_ESPECIE}, '${esp.DESCRICAO}')">
                        <i class="fas fa-cube"></i> ${esp.DESCRICAO}
                    </button>`;
                });
            }
            $('#listaEspecies').html(html);
        }, 'json');
    }

    $(document).ready(function() {
        $('#modalEspecie').on('show.bs.modal', function() {
            carregarEspecies();
        });

        $('#add_cd_produto').on('keydown', function(e) {
            if (e.key === 'Enter' || e.key === 'Tab') {
                e.preventDefault();
                const cd_produto = $(this).val();
                if (!cd_produto) return;
                $.get('inventario.php?action=buscar_produto_por_codigo', { cd_produto: cd_produto }, function(res) {
                    if (res && !res.error) {
                        $('#add_nome_produto').val(res.NOME);
                        $('#add_sn_lote_val').val(res.SN_LOTE_VAL);
                        resetarCamposLote();
                        configurarCampoLoteParaProduto(res.SN_LOTE_VAL);
                    } else {
                        Swal.fire('Erro', 'Produto não encontrado.', 'error');
                        $('#add_nome_produto, #add_sn_lote_val').val('');
                        resetarCamposLote();
                        $('#add_lote, #add_validade').prop('disabled', true);
                    }
                }, 'json');
            }
        });

        $('#add_lote').on('click', function() {
            const cdProduto = $('#add_cd_produto').val();
            const snLoteVal = $('#add_sn_lote_val').val();
            if (snLoteVal === 'S') {
                carregarLotesProdutoInventario(cdProduto);
            }
        });

        $('#add_lote').on('input change blur', function() {
            aplicarLoteSelecionadoOuDigitado();
        });

        $('#inputBuscaProduto').on('input', function() {
            if ($(this).val().length >= 3) {
                $.get('inventario.php?action=buscar_produto', { nome: $(this).val() }, function(html) {
                    $('#resultadoBuscaProduto').html(html);
                });
            }
        });

        $('#btnConfirmarProduto').click(function() {
            let sel = $('input[name="produtoSelecionado"]:checked');
            if (sel.length) {
                $('#add_cd_produto').val(sel.val());
                $('#add_nome_produto').val(sel.data('nome'));
                const sn_lote = sel.data('sn-lote');
                $('#add_sn_lote_val').val(sn_lote);
                resetarCamposLote();
                configurarCampoLoteParaProduto(sn_lote);
                $('#modalPesquisarProduto').modal('hide');
            }
        });
    });
</script>
</body>
</html>