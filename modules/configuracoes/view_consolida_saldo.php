<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Consolida Saldo</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .card-status {
            border-left: 5px solid #17a2b8;
        }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid p-4">
    <h4><i class="fas fa-database"></i> Consolida Saldo</h4>
    <hr>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="form-row align-items-end">
                <div class="form-group col-md-7 mb-0">
                    <label class="mb-2">Escopo</label>
                    <div class="alert alert-info py-2 mb-0">
                        Consolidacao <strong>geral</strong> para todos os estoques/unidades.
                    </div>
                </div>
                <div class="form-group col-md-3 mb-0">
                    <button type="button" class="btn btn-success btn-sm btn-block" id="btnConsolidar">
                        <i class="fas fa-sync-alt"></i> Consolidar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3 card-status">
        <div class="card-body py-2">
            <strong>Ultima consolidacao:</strong>
            <span id="ultimaConsolidacao" class="text-muted">Nenhum registro</span>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header py-2"><strong>Ultimas consolidacoes</strong></div>
        <div class="card-body p-0">
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-light">
                <tr>
                    <th>Data consolidacao</th>
                    <th>Escopo</th>
                    <th>Usuario</th>
                    <th>Data snapshot</th>
                    <th>Registros snapshot</th>
                </tr>
                </thead>
                <tbody id="tbHistorico">
                <tr><td colspan="5" class="text-center">Sem registros</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const BACKEND = 'consolida_saldo.php';

    function fmtDataHora(v) {
        if (!v) return '-';
        const d = new Date(v.replace(' ', 'T'));
        if (isNaN(d.getTime())) return v;
        return d.toLocaleString('pt-BR');
    }

    function carregarHistorico() {
        $.get(BACKEND, { action: 'historico' }, function(res) {
            if (!res.success) {
                return;
            }

            const ultima = res.ultima;
            if (ultima) {
                $('#ultimaConsolidacao').text(`${fmtDataHora(ultima.DT_CONSOLIDACAO)} - ${ultima.NM_UNIDADE || 'GERAL'}`);
            } else {
                $('#ultimaConsolidacao').text('Nenhum registro');
            }

            const rows = res.data || [];
            if (!rows.length) {
                $('#tbHistorico').html('<tr><td colspan="5" class="text-center">Sem registros</td></tr>');
                return;
            }

            let html = '';
            rows.forEach(function(r) {
                html += `<tr>
                    <td>${fmtDataHora(r.DT_CONSOLIDACAO)}</td>
                    <td>${r.NM_UNIDADE || ('Unidade ' + r.CD_UNIDADE)}</td>
                    <td>${r.CD_USUARIO}</td>
                    <td>${fmtDataHora(r.DT_SNAPSHOT)}</td>
                    <td>${r.QT_REGISTROS_SNAPSHOT ?? '-'}</td>
                </tr>`;
            });
            $('#tbHistorico').html(html);
        }, 'json');
    }

    function executarConsolidacao() {
        $('#btnConsolidar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Consolidando...');

        $.post(BACKEND, { acao: 'consolidar' }, function(res) {
            $('#btnConsolidar').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Consolidar');
            if (!res.success) {
                Swal.fire('Erro', res.error || 'Falha ao consolidar', 'error');
                return;
            }
            const unidades = res.qt_unidades || 0;
            Swal.fire('Sucesso', `Consolidacao geral concluida para ${unidades} unidade(s).`, 'success');
            carregarHistorico();
        }, 'json').fail(function() {
            $('#btnConsolidar').prop('disabled', false).html('<i class="fas fa-sync-alt"></i> Consolidar');
            Swal.fire('Erro', 'Falha ao comunicar com o servidor.', 'error');
        });
    }

    $(function() {
        carregarHistorico();
        $('#btnConsolidar').on('click', executarConsolidacao);
    });
</script>
</body>
</html>
