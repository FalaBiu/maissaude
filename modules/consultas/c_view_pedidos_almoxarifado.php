<?php
require_once '../../config/verifica_acesso.php';
verificaAcesso(['A', 'D', 'G', 'U', 'O']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Consulta de Pedidos ao Almoxarifado</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        @media print {
            body { background-color: #fff; }
            .d-print-none { display: none !important; }
            .card { box-shadow: none !important; }
            .container-fluid { padding: 0 !important; }
        }
    </style>
</head>
<body class="p-4">
<div class="container-fluid">
    <h3><i class="fas fa-dolly-flatbed"></i> Consulta de Pedidos ao Almoxarifado</h3>

    <div class="card shadow-sm my-3 d-print-none">
        <div class="card-body p-3">
            <form id="formConsulta" class="form-row align-items-end">
                <div class="col-md-2 mb-2">
                    <label class="mb-0 small font-weight-bold">Início</label>
                    <input type="date" name="DT_INICIO" class="form-control form-control-sm" value="<?= date('Y-m-01'); ?>" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 small font-weight-bold">Fim</label>
                    <input type="date" name="DT_FIM" class="form-control form-control-sm" value="<?= date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mb-0 small font-weight-bold">Status</label>
                    <select name="STATUS" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="SOLICITADO">Solicitado</option>
                        <option value="ATENDIDO">Atendido</option>
                        <option value="CONSOLIDADO">Consolidado</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mb-0 small font-weight-bold">Tipo Solicitante</label>
                    <select name="TIPO" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        <option value="U">Unidade</option>
                        <option value="C">Centro de Custo</option>
                    </select>
                </div>
                <div class="col-md-1 mb-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block" title="Buscar"><i class="fas fa-search"></i></button>
                </div>
                <div class="col-md-1 mb-2">
                    <button type="button" class="btn btn-info btn-sm btn-block" id="BTN_IMPRIMIR" title="Imprimir"><i class="fas fa-print"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div id="grid-resultados" class="p-2">
            <div class="text-center text-muted p-4">Selecione os filtros e clique em buscar.</div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const BACKEND = 'c_pedidos_almoxarifado.php';

$(document).ready(function() {
    $('#formConsulta').on('submit', function(e) {
        e.preventDefault();
        $('#grid-resultados').html('<div class="p-5 text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Consultando pedidos...</div>');
        $.post(BACKEND, $(this).serialize(), function(html) {
            $('#grid-resultados').html(html);
        });
    });

    $('#BTN_IMPRIMIR').on('click', function() {
        window.print();
    });
});
</script>
</body>
</html>
