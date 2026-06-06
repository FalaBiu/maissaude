<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A', 'D', 'G', 'U', 'O']);

$cd_unidade = $_SESSION['cd_unidade'] ?? '';
$descricao_unidade = $_SESSION['descricao_unidade'] ?? '';
$cd_usuario = $_SESSION['cd_usuario'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos ao Almoxarifado - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .form-group { margin-bottom: 0.5rem; }
        .form-group label { font-size: 0.875rem; margin-bottom: 0.25rem; }
        .form-control-sm { height: calc(1.5em + 0.5rem + 2px); padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .btn-selecionar-modal { min-width: 110px; padding: 0.2rem 0.55rem; font-size: 0.78rem; font-weight: 600; }
        .disabled-field { background-color: #e9ecef; opacity: 0.75; pointer-events: none; }
    </style>
</head>
<body>
<div class="container">
    <h2 id="formTitle">Pedidos ao Almoxarifado</h2>
    <button type="button" class="btn btn-success btn-sm mb-3" id="novoPedido" style="width:auto;">Novo Pedido</button>

    <form id="formPedido" autocomplete="off">
        <input type="hidden" name="acao" value="salvar_solicitacao">

        <div class="form-row">
            <div class="form-group col-md-3">
                <label for="cd_solicitacao">Código</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control form-control-sm" id="cd_solicitacao" readonly>
                    <div class="input-group-append">
                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalPesquisarSolicitacao">...</button>
                    </div>
                </div>
            </div>
            <div class="form-group col-md-3">
                <label for="dt_solicitacao">Data</label>
                <input type="text" class="form-control form-control-sm" id="dt_solicitacao" readonly>
            </div>
            <div class="form-group col-md-3">
                <label for="status_solicitacao">Status</label>
                <input type="text" class="form-control form-control-sm" id="status_solicitacao" value="SOLICITADO" readonly>
            </div>
            <div class="form-group col-md-3">
                <label for="tp_solicitante">Tipo do Solicitante</label>
                <select class="form-control form-control-sm" id="tp_solicitante" required>
                    <option value="U">Unidade (Sub-estoque)</option>
                    <option value="C">Centro de Custo / Setor</option>
                </select>
            </div>
        </div>

        <div class="form-row" id="bloco_unidade">
            <div class="form-group col-md-3">
                <label for="cd_unidade_sol">Cód. Unidade Solicitante</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control form-control-sm" id="cd_unidade_sol">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalUnidade">...</button>
                    </div>
                </div>
            </div>
            <div class="form-group col-md-5">
                <label for="nome_unidade_sol">Unidade Solicitante</label>
                <input type="text" class="form-control form-control-sm" id="nome_unidade_sol" readonly>
            </div>
            <div class="form-group col-md-4">
                <label for="cd_estoque_dest">Estoque de Destino do Pedido (Master)</label>
                <select class="form-control form-control-sm" id="cd_estoque_dest" required>
                    <option value="">Selecione o estoque...</option>
                </select>
            </div>
        </div>

        <div class="form-row" id="bloco_centro" style="display:none;">
            <div class="form-group col-md-3">
                <label for="cd_cen_custo_sol">Cód. Centro de Custo</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control form-control-sm" id="cd_cen_custo_sol">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalCentro">...</button>
                    </div>
                </div>
            </div>
            <div class="form-group col-md-9">
                <label for="nome_cen_custo_sol">Centro de Custo / Setor</label>
                <input type="text" class="form-control form-control-sm" id="nome_cen_custo_sol" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group col-md-12">
                <label for="observacoes">Observações</label>
                <textarea class="form-control form-control-sm" id="observacoes" rows="2"></textarea>
            </div>
        </div>

        <h3 class="mt-3">Itens Solicitados</h3>
        <div class="form-row">
            <div class="form-group col-md-2">
                <label for="cd_produto">Código</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control form-control-sm" id="cd_produto">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#modalProduto">...</button>
                    </div>
                </div>
            </div>
            <div class="form-group col-md-5">
                <label for="descricao_produto">Descrição</label>
                <input type="text" class="form-control form-control-sm" id="descricao_produto" readonly>
            </div>
            <div class="form-group col-md-2">
                <label for="uni_con">Unidade</label>
                <input type="text" class="form-control form-control-sm" id="uni_con" readonly>
            </div>
            <div class="form-group col-md-2">
                <label for="quantidade">Qt. Solicitada</label>
                <input type="number" class="form-control form-control-sm" id="quantidade" min="0.0001" step="0.0001">
            </div>
            <div class="form-group col-md-1 d-flex align-items-end">
                <button type="button" class="btn btn-primary btn-sm btn-block" id="adicionarItem">Adicionar</button>
            </div>
        </div>

        <table class="table table-bordered table-sm mt-3">
            <thead>
            <tr>
                <th>Código</th>
                <th>Descrição</th>
                <th>Unidade</th>
                <th>Qt. Solicitada</th>
                <th id="thAcoes">Ações</th>
            </tr>
            </thead>
            <tbody id="itensPedido"></tbody>
        </table>

        <button type="submit" class="btn btn-primary btn-sm" id="btnSalvarPedido" style="width:auto;">Salvar Pedido</button>
    </form>
</div>

<div class="modal fade" id="modalPesquisarSolicitacao" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Buscar Pedido</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <div class="form-row mb-2">
                <div class="col-md-3"><input type="date" id="data_inicial" class="form-control form-control-sm"></div>
                <div class="col-md-3"><input type="date" id="data_final" class="form-control form-control-sm"></div>
                <div class="col-md-3"><input type="text" id="valorPesquisa" class="form-control form-control-sm" placeholder="Unidade/Centro"></div>
                <div class="col-md-3"><button type="button" class="btn btn-primary btn-sm" id="btnBuscarPedidos">Buscar</button></div>
            </div>
            <table class="table table-bordered table-sm">
                <thead><tr><th>Código</th><th>Data</th><th>Solicitante</th><th>Estoque</th><th>Status</th><th>Ação</th></tr></thead>
                <tbody id="listaSolicitacoes"></tbody>
            </table>
        </div>
    </div></div>
</div>

<div class="modal fade" id="modalProduto" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Buscar Produto</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <input type="text" id="buscarNomeProduto" class="form-control mb-2" placeholder="Digite o nome do produto...">
            <table class="table table-bordered"><thead><tr><th>Código</th><th>Nome</th><th>Unidade</th><th>Ação</th></tr></thead><tbody id="tabelaProdutos"></tbody></table>
        </div>
    </div></div>
</div>

<div class="modal fade" id="modalUnidade" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Buscar Unidade</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <input type="text" id="buscarUnidade" class="form-control mb-2" placeholder="Digite a unidade...">
            <table class="table table-bordered table-sm"><thead><tr><th>Código</th><th>Descrição</th><th>Ação</th></tr></thead><tbody id="tabelaUnidades"></tbody></table>
        </div>
    </div></div>
</div>

<div class="modal fade" id="modalCentro" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Buscar Centro de Custo</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <input type="text" id="buscarCentro" class="form-control mb-2" placeholder="Digite o centro de custo...">
            <table class="table table-bordered table-sm"><thead><tr><th>Código</th><th>Descrição</th><th>Ação</th></tr></thead><tbody id="tabelaCentros"></tbody></table>
        </div>
    </div></div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const ENDPOINT = 'pedido_almoxarifado.php';

function hojeBr() {
    const d = new Date();
    return String(d.getDate()).padStart(2,'0') + '/' + String(d.getMonth()+1).padStart(2,'0') + '/' + d.getFullYear();
}

function resetarFormulario() {
    $('#formPedido')[0].reset();
    $('#itensPedido').empty();
    $('#cd_solicitacao').val('');
    $('#status_solicitacao').val('SOLICITADO');
    $('#dt_solicitacao').val(hojeBr());
    $('#cd_unidade_sol').val('<?php echo htmlspecialchars((string)$cd_unidade, ENT_QUOTES, 'UTF-8'); ?>');
    $('#nome_unidade_sol').val('<?php echo htmlspecialchars((string)$descricao_unidade, ENT_QUOTES, 'UTF-8'); ?>');
    $('#nome_cen_custo_sol, #cd_cen_custo_sol').val('');
    $('#cd_estoque_dest').val('');
    $('#formTitle').text('Pedidos ao Almoxarifado');
    $('#formPedido input, #formPedido textarea, #formPedido select, #formPedido button').prop('disabled', false).removeClass('disabled-field');
    $('#thAcoes').show();
}

function carregarEstoquesMaster() {
    $.getJSON(ENDPOINT, { action: 'buscar_estoques_master' }, function(rows){
        const sel = $('#cd_estoque_dest');
        sel.html('<option value="">Selecione o estoque...</option>');
        (rows || []).forEach(r => {
            sel.append(`<option value="${r.CD_UNIDADE}" data-nome="${$('<div>').text(r.DESCRICAO).html()}">${r.CD_UNIDADE} - ${r.DESCRICAO}</option>`);
        });
    });
}

function alternarTipoSolicitante() {
    const t = $('#tp_solicitante').val();
    if (t === 'U') {
        $('#bloco_unidade').show();
        $('#bloco_centro').hide();
    } else {
        $('#bloco_unidade').hide();
        $('#bloco_centro').show();
    }
}

function carregarSolicitacao(codigo) {
    $.getJSON(ENDPOINT, { action: 'buscar_solicitacao', cd_solicitacao: codigo }, function(res) {
        if (res.error) { Swal.fire('Erro', res.error, 'error'); return; }
        const s = res.solicitacao;
        $('#cd_solicitacao').val(s.CD_SOL_ALMOX);
        $('#dt_solicitacao').val((s.DT_SOLICITACAO || '').substring(0,10).split('-').reverse().join('/'));
        $('#status_solicitacao').val(s.STATUS);
        $('#tp_solicitante').val(s.TP_SOLICITANTE);
        alternarTipoSolicitante();
        $('#cd_unidade_sol').val(s.CD_UNIDADE_SOL || '');
        $('#nome_unidade_sol').val(s.nome_unidade_solicitante || '');
        $('#cd_cen_custo_sol').val(s.CD_CEN_CUSTO_SOL || '');
        $('#nome_cen_custo_sol').val(s.nome_centro_custo || '');
        $('#cd_estoque_dest').val(s.CD_ESTOQUE_DEST || '');
        $('#observacoes').val(s.OBSERVACOES || '');

        const tb = $('#itensPedido').empty();
        (res.itens || []).forEach(i => {
            tb.append(`<tr><td>${i.CD_PRODUTO}</td><td>${i.descricao_produto}</td><td>${i.UNI_CON}</td><td>${i.QT_SOLICITADA}</td><td></td></tr>`);
        });

        $('#formTitle').text('Pedido (Visualização)');
        $('#formPedido input, #formPedido textarea, #formPedido select, #formPedido button').prop('disabled', true).addClass('disabled-field');
        $('#thAcoes').hide();
    });
}

function adicionarItemNoGrid() {
    const cd = $('#cd_produto').val();
    const ds = $('#descricao_produto').val();
    const un = $('#uni_con').val();
    const qt = $('#quantidade').val();

    if (!cd || !ds || !qt || parseFloat(qt) <= 0) {
        Swal.fire('Atenção','Informe produto e quantidade válidos.','warning');
        return;
    }

    $('#itensPedido').append(`<tr><td>${cd}</td><td>${ds}</td><td>${un}</td><td>${qt}</td><td><button type='button' class='btn btn-danger btn-sm remover-item'>Remover</button></td></tr>`);
    $('#cd_produto,#descricao_produto,#uni_con,#quantidade').val('');
    $('#cd_produto').focus();
}

$(document).ready(function(){
    carregarEstoquesMaster();
    resetarFormulario();
    $('#novoPedido').click(resetarFormulario);
    $('#tp_solicitante').change(alternarTipoSolicitante);

    // Evita que Enter salve o pedido por submit implícito do form.
    $('#formPedido').on('keydown', function(e){
        if (e.key === 'Enter' && !$(e.target).is('textarea')) {
            e.preventDefault();
        }
    });

    $('#adicionarItem').click(function(){
        adicionarItemNoGrid();
    });

    $('#cd_produto, #quantidade').on('keydown', function(e){
        if (e.key !== 'Enter') return;
        e.preventDefault();

        const produtoPreenchido = $('#cd_produto').val() && $('#descricao_produto').val();
        if (this.id === 'cd_produto') {
            return;
        }

        if (!produtoPreenchido) {
            Swal.fire('Atenção','Informe um produto válido antes de adicionar.','warning');
            $('#cd_produto').focus();
            return;
        }

        adicionarItemNoGrid();
    });

    $('#itensPedido').on('click','.remover-item', function(){ $(this).closest('tr').remove(); });

    $('#buscarNomeProduto').on('input', function(){
        const nome = $(this).val(); if (nome.length < 2) return;
        $.get(ENDPOINT, { action:'buscar_produto', nome_produto:nome }, html => $('#tabelaProdutos').html(html))
            .fail(function(xhr){
                Swal.fire('Erro', 'Falha ao buscar produtos no modal.', 'error');
                $('#tabelaProdutos').html('<tr><td colspan="4">Erro ao carregar produtos.</td></tr>');
            });
    });

    $('#tabelaProdutos').on('click','.btn-selecionar-produto', function(){
        $('#cd_produto').val($(this).data('codigo'));
        $('#descricao_produto').val($(this).data('nome'));
        $('#uni_con').val($(this).data('unidade'));
        $('#modalProduto').modal('hide');
    });

    $('#cd_produto').on('keydown', function(e){
        if (e.key !== 'Enter' && e.key !== 'Tab') return;
        e.preventDefault();
        const cd = $(this).val();
        if (!cd) return;
        $.getJSON(ENDPOINT, { action:'buscar_produto_por_codigo', cd_produto: cd }, function(p){
            if (p.error) { Swal.fire('Erro', p.error, 'error'); return; }
            $('#descricao_produto').val(p.NOME);
            $('#uni_con').val(p.UNI_CON);
            $('#quantidade').focus();
        });
    });

    $('#buscarUnidade').on('input', function(){
        const t = $(this).val(); if (t.length < 2) return;
        $.getJSON(ENDPOINT, { action:'buscar_unidade', nome_unidade:t }, function(rows){
            let html='';
            rows.forEach(r => html += `<tr><td>${r.CD_UNIDADE}</td><td>${r.DESCRICAO}</td><td><button class='btn btn-primary btn-sm btnSelUni' data-cd='${r.CD_UNIDADE}' data-nm='${$('<div>').text(r.DESCRICAO).html()}'>Selecionar</button></td></tr>`);
            $('#tabelaUnidades').html(html || '<tr><td colspan="3">Nenhuma unidade encontrada.</td></tr>');
        });
    });

    $('#tabelaUnidades').on('click', '.btnSelUni', function(){
        $('#cd_unidade_sol').val($(this).data('cd'));
        $('#nome_unidade_sol').val($(this).data('nm'));
        $('#modalUnidade').modal('hide');
    });

    $('#buscarCentro').on('input', function(){
        const t = $(this).val(); if (t.length < 2) return;
        $.getJSON(ENDPOINT, { action:'buscar_centro_custo', nome_centro_custo:t }, function(rows){
            let html='';
            rows.forEach(r => html += `<tr><td>${r.CD_CEN_CUSTO}</td><td>${r.DESCRICAO}</td><td><button class='btn btn-primary btn-sm btnSelCC' data-cd='${r.CD_CEN_CUSTO}' data-nm='${$('<div>').text(r.DESCRICAO).html()}'>Selecionar</button></td></tr>`);
            $('#tabelaCentros').html(html || '<tr><td colspan="3">Nenhum centro de custo encontrado.</td></tr>');
        });
    });

    $('#tabelaCentros').on('click', '.btnSelCC', function(){
        $('#cd_cen_custo_sol').val($(this).data('cd'));
        $('#nome_cen_custo_sol').val($(this).data('nm'));
        $('#modalCentro').modal('hide');
    });

    $('#formPedido').submit(function(e){
        e.preventDefault();
        const itens = [];
        $('#itensPedido tr').each(function(){
            itens.push({ codigo: $(this).find('td:eq(0)').text(), unidade: $(this).find('td:eq(2)').text(), quantidade: $(this).find('td:eq(3)').text() });
        });
        if (!itens.length) { Swal.fire('Atenção','Adicione ao menos um item.','warning'); return; }

        const tp = $('#tp_solicitante').val();
        if (tp === 'U' && !$('#cd_unidade_sol').val()) { Swal.fire('Atenção','Informe a unidade solicitante.','warning'); return; }
        if (tp === 'C' && !$('#cd_cen_custo_sol').val()) { Swal.fire('Atenção','Informe o centro de custo solicitante.','warning'); return; }
        if (!$('#cd_estoque_dest').val()) { Swal.fire('Atenção','Informe o estoque de destino do pedido.','warning'); return; }

        $.post(ENDPOINT, {
            acao: 'salvar_solicitacao',
            itens: JSON.stringify(itens),
            tp_solicitante: tp,
            cd_unidade_sol: $('#cd_unidade_sol').val(),
            cd_cen_custo_sol: $('#cd_cen_custo_sol').val(),
            cd_estoque_dest: $('#cd_estoque_dest').val(),
            observacoes: $('#observacoes').val()
        }, function(resp){
            let r = resp;
            if (typeof r === 'string') { try { r = JSON.parse(r); } catch(e) {} }
            if (r.success) {
                $('#cd_solicitacao').val(r.cd_solicitacao);
                Swal.fire('Sucesso','Pedido salvo: ' + r.cd_solicitacao,'success');
                $('#formTitle').text('Pedido Salvo (Visualização)');
                $('#formPedido input, #formPedido textarea, #formPedido select, #formPedido button').prop('disabled', true).addClass('disabled-field');
                $('#thAcoes').hide();
            } else {
                Swal.fire('Erro', r.error || 'Falha ao salvar.', 'error');
            }
        }, 'json');
    });

    $('#btnBuscarPedidos').click(function(){
        $.getJSON(ENDPOINT, {
            action:'listar_solicitacoes',
            tipoPesquisa:'data',
            data_inicial: $('#data_inicial').val(),
            data_final: $('#data_final').val(),
            valorPesquisa: $('#valorPesquisa').val()
        }, function(rows){
            if (rows.error) { Swal.fire('Erro', rows.error, 'error'); return; }
            let html = '';
            rows.forEach(s => {
                const solicitante = s.TP_SOLICITANTE === 'U' ? (s.unidade_solicitante || '-') : (s.centro_custo_solicitante || '-');
                const estoque = `${s.CD_ESTOQUE_DEST || ''} - ${s.estoque_destino || '-'}`;
                html += `<tr><td>${s.codigo}</td><td>${s.data_solicitacao}</td><td>${solicitante}</td><td>${estoque}</td><td>${s.status}</td><td><button class='btn btn-primary btn-sm btnSelPedido' data-cd='${s.codigo}'>Selecionar</button></td></tr>`;
            });
            $('#listaSolicitacoes').html(html || '<tr><td colspan="6">Nenhum pedido encontrado.</td></tr>');
        });
    });

    $('#listaSolicitacoes').on('click','.btnSelPedido', function(){
        carregarSolicitacao($(this).data('cd'));
        $('#modalPesquisarSolicitacao').modal('hide');
    });
});
</script>
</body>
</html>
