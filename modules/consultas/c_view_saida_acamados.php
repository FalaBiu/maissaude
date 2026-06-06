<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';
verificaAcesso(['A', 'G', 'U', 'O']);

$cd_usuario = $_SESSION['cd_usuario'];
$cd_unidade_sessao = $_SESSION['cd_unidade'];

$sql_unidades = "SELECT U.CD_UNIDADE, U.DESCRICAO
                 FROM USUARIO_UNIDADE UU
                 JOIN UNIDADE U ON U.CD_UNIDADE = UU.CD_UNIDADE
                 WHERE UU.CD_USUARIO = :CD_USUARIO
                 ORDER BY U.DESCRICAO ASC";
$stmt_unidades = $pdo->prepare($sql_unidades);
$stmt_unidades->bindValue(':CD_USUARIO', $cd_usuario);
$stmt_unidades->execute();
$unidades = $stmt_unidades->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Saída para Acamados - MaisSaude</title>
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
        <h3><i class="fas fa-procedures"></i> Consulta de Saída para Acamados</h3>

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
                        <label class="mb-0 small font-weight-bold">Unidade</label>
                        <select name="CD_UNIDADE" class="form-control form-control-sm" required>
                            <?php foreach ($unidades as $unidade): ?>
                                <option value="<?= $unidade['CD_UNIDADE']; ?>" <?= ((string)$unidade['CD_UNIDADE'] === (string)$cd_unidade_sessao) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($unidade['DESCRICAO'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Cód. Paciente</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="CD_PACIENTE" name="CD_PACIENTE" class="form-control" placeholder="Todos">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" data-toggle="modal" data-target="#modalPaciente">...</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mb-0 small font-weight-bold">Paciente</label>
                        <input type="text" id="NM_PACIENTE" class="form-control form-control-sm" readonly placeholder="Opcional">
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

    <div class="modal fade" id="modalPaciente" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar Paciente</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="text" id="TERMO_PACIENTE" class="form-control mb-3" placeholder="Digite no mínimo 3 caracteres...">
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover table-sm table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th>Código</th>
                                    <th>Nome</th>
                                    <th>CPF</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody id="LISTA_PACIENTES"></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" id="BTN_LIMPAR_PACIENTE">Limpar filtro</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BACKEND = 'c_saida_acamados.php';

        $(document).ready(function() {
            $('#formConsulta').on('submit', function(e) {
                e.preventDefault();
                $('#grid-resultados').html('<div class="p-5 text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Consultando saídas para acamados...</div>');
                $.post(BACKEND, $(this).serialize(), function(html) {
                    $('#grid-resultados').html(html);
                });
            });

            $('#BTN_IMPRIMIR').on('click', function() {
                window.print();
            });

            $('#TERMO_PACIENTE').on('keyup', function() {
                const termo = $(this).val().trim();
                if (termo.length < 3) {
                    $('#LISTA_PACIENTES').html('');
                    return;
                }

                $.get(BACKEND, { action: 'buscar_paciente', termo: termo }, function(data) {
                    let html = '';
                    data.forEach(function(p) {
                        html += `<tr>
                            <td>${p.CD_PACIENTE}</td>
                            <td>${p.NOME}</td>
                            <td>${p.CPF || '-'}</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-primary BTN_SELECT_PACIENTE"
                                    data-codigo="${p.CD_PACIENTE}"
                                    data-nome="${$('<div>').text(p.NOME).html()}">
                                    Selecionar
                                </button>
                            </td>
                        </tr>`;
                    });

                    $('#LISTA_PACIENTES').html(html || '<tr><td colspan="4" class="text-center text-muted">Nenhum paciente encontrado.</td></tr>');
                }, 'json');
            });

            $(document).on('click', '.BTN_SELECT_PACIENTE', function() {
                $('#CD_PACIENTE').val($(this).data('codigo'));
                $('#NM_PACIENTE').val($(this).data('nome'));
                $('#modalPaciente').modal('hide');
            });

            $('#BTN_LIMPAR_PACIENTE').on('click', function() {
                $('#CD_PACIENTE').val('');
                $('#NM_PACIENTE').val('');
                $('#TERMO_PACIENTE').val('');
                $('#LISTA_PACIENTES').html('');
                $('#modalPaciente').modal('hide');
            });

            $('#modalPaciente').on('shown.bs.modal', function() {
                $('#TERMO_PACIENTE').focus();
            });
        });
    </script>
</body>
</html>