<?php
session_start();
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Paciente - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
        .uppercase-input { text-transform: uppercase; }
        .card { border-radius: 10px; }
    </style>
</head>
<body class="bg-light">
    <div class="container-fluid p-4">
        <h3>Cadastro de Paciente</h3>

        <form id="formCadastroPaciente" method="post" action="cadastro_paciente.php" autocomplete="off">
            <input type="hidden" id="cd_paciente" name="CD_PACIENTE">
            
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-start mb-3">
                        <button type="button" class="btn btn-info btn-sm" id="novoPaciente"><i class="fas fa-plus"></i> Novo</button>
                    </div>
                    
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger mb-3"><?php echo urldecode($_GET['error']); ?></div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group col-md-2">
                            <label>Código</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="cd_pac_display" readonly>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-secondary" data-toggle="modal" data-target="#buscarPacienteModal">...</button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label>Nome Completo</label>
                            <input type="text" class="form-control uppercase-input" id="nome" name="NOME" required value="<?php echo htmlspecialchars($form_data['NOME'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>CPF</label>
                            <input type="text" class="form-control" id="cpf" name="CPF" required value="<?php echo htmlspecialchars($form_data['CPF'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label>RG</label>
                            <input type="text" class="form-control uppercase-input" id="rg" name="RG" value="<?php echo htmlspecialchars($form_data['RG'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Cartão SUS</label>
                            <input type="text" class="form-control" id="cd_sus" name="CD_SUS" maxlength="15" value="<?php echo htmlspecialchars($form_data['CD_SUS'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-5">
                            <label>Data de Nascimento</label>
                            <input type="date" class="form-control" id="dt_nascimento" name="DT_NASCIMENTO" required value="<?php echo htmlspecialchars($form_data['DT_NASCIMENTO'] ?? ''); ?>">
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Rua/Avenida</label>
                            <input type="text" class="form-control uppercase-input" id="rua_avenida" name="RUA_AVENIDA" value="<?php echo htmlspecialchars($form_data['RUA_AVENIDA'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-2">
                            <label>Número</label>
                            <input type="text" class="form-control" id="numero" name="NUMERO" value="<?php echo htmlspecialchars($form_data['NUMERO'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Bairro</label>
                            <input type="text" class="form-control uppercase-input" id="bairro" name="BAIRRO" value="<?php echo htmlspecialchars($form_data['BAIRRO'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label>Telefone</label>
                            <input type="text" class="form-control" id="telefone" name="TELEFONE" value="<?php echo htmlspecialchars($form_data['TELEFONE'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label>Nome da Mãe</label>
                            <input type="text" class="form-control uppercase-input" id="nome_mae" name="NOME_MAE" value="<?php echo htmlspecialchars($form_data['NOME_MAE'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label>Sexo</label>
                            <select class="form-control" id="sexo" name="SEXO">
                                <option value="">Selecione</option>
                                <option value="M" <?php echo (($form_data['SEXO'] ?? '') == 'M') ? 'selected' : ''; ?>>Masculino</option>
                                <option value="F" <?php echo (($form_data['SEXO'] ?? '') == 'F') ? 'selected' : ''; ?>>Feminino</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Código da Família</label>
                            <input type="number" class="form-control" id="cd_familia" name="CD_FAMILIA" value="<?php echo htmlspecialchars($form_data['CD_FAMILIA'] ?? ''); ?>">
                        </div>
                        <div class="form-group col-md-8">
                            <label>Agente de Saúde</label>
                            <input type="text" class="form-control uppercase-input" id="agente_saude" name="AGENTE_SAUDE" value="<?php echo htmlspecialchars($form_data['AGENTE_SAUDE'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-sm px-4"><i class="fas fa-save"></i> Salvar</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="modal fade" id="buscarPacienteModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar Paciente</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-row mb-3">
                        <div class="col-md-4">
                            <select class="form-control form-control-sm" id="tipoBuscaPaciente">
                                <option value="NOME" selected>Nome</option>
                                <option value="CPF">CPF</option>
                                <option value="SUS">Cód. SUS</option>
                                <option value="DATA_NASCIMENTO">Data de Nascimento</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <input type="text" class="form-control form-control-sm" id="inputBuscaPaciente" placeholder="Digite o nome do paciente...">
                        </div>
                    </div>
                    <table class="table table-sm table-bordered">
                        <thead><tr>
                            <th>Cód</th>
                            <th>Nome</th>
                            <th>CPF</th>
                            <th>Cartão SUS</th>
                            <th>Data Nasc.</th>
                            <th>Nome da Mãe</th>
                            <th>Ação</th>
                        </tr></thead>
                        <tbody id="resultadoPaciente"></tbody>
                    </table>
                    <div class="d-flex justify-content-between align-items-center mt-2" id="paginacaoPacienteCadastro" style="display:none;">
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="btnPacCadAnterior">&larr;</button>
                            <span id="paginasPacienteCadastro" class="mx-2"></span>
                            <button type="button" class="btn btn-primary btn-sm" id="btnPacCadProxima">&rarr;</button>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnPacCadUltima">Ultima</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="successModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white"><h5 class="modal-title">Sucesso</h5></div>
                <div class="modal-body text-center" id="msgSucesso">Registro salvo com sucesso!</div>
                <div class="modal-footer"><button type="button" class="btn btn-primary" data-dismiss="modal" id="successModalOkButton">OK</button></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        function limparNaoDigitos(v) { return v ? v.replace(/\D/g, '') : ''; }
        function formatarCPF(v) {
            v = limparNaoDigitos(v).substring(0, 11);
            return v.length === 11 ? v.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4') : v;
        }
        function formatarTelefone(v) {
            v = limparNaoDigitos(v).substring(0, 11);
            if (v.length === 11) return v.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
            if (v.length === 10) return v.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
            return v;
        }

        function carregarPaciente(id) {
            $.get('cadastro_paciente.php', { action: 'carregar', id: id }, function(data) {
                if (data.CD_PACIENTE) {
                    $('#cd_paciente').val(data.CD_PACIENTE);
                    $('#cd_pac_display').val(data.CD_PACIENTE);
                    $('#nome').val(data.NOME);
                    $('#cpf').val(formatarCPF(data.CPF));
                    $('#rg').val(data.RG || '');
                    $('#cd_sus').val(data.CD_SUS);
                    $('#dt_nascimento').val(data.DT_NASCIMENTO);
                    $('#rua_avenida').val(data.RUA_AVENIDA || '');
                    $('#numero').val(data.NUMERO || '');
                    $('#bairro').val(data.BAIRRO || '');
                    $('#telefone').val(formatarTelefone(data.TELEFONE));
                    $('#nome_mae').val(data.NOME_MAE || '');
                    $('#sexo').val(data.SEXO || '');
                    $('#cd_familia').val(data.CD_FAMILIA || '');
                    $('#agente_saude').val(data.AGENTE_SAUDE || '');
                    $('#buscarPacienteModal').modal('hide');
                }
            }, 'json');
        }

        $(document).ready(function() {
            $('#cpf').on('input', function() { $(this).val(formatarCPF($(this).val())); });
            $('#telefone').on('input', function() { $(this).val(formatarTelefone($(this).val())); });
            $('#cd_sus').on('input', function() { $(this).val(limparNaoDigitos($(this).val()).substring(0, 15)); });
            
            $('.uppercase-input').on('input', function() { 
                let pos = this.selectionStart;
                $(this).val($(this).val().toUpperCase());
                this.setSelectionRange(pos, pos);
            });

            $('#novoPaciente').on('click', function() { 
                $('#formCadastroPaciente')[0].reset();
                $('#cd_paciente').val('');
                $('#cd_pac_display').val('');
            });

            let paginaPacienteCadAtual = 0;
            let totalPaginasPacienteCad = 0;

            function renderPaginacaoPacienteCad() {
                const container = $('#paginasPacienteCadastro');
                container.empty();
                if (totalPaginasPacienteCad <= 1) {
                    $('#paginacaoPacienteCadastro').hide();
                    return;
                }
                $('#paginacaoPacienteCadastro').show();
                const inicio = Math.max(0, paginaPacienteCadAtual - 2);
                const fim = Math.min(totalPaginasPacienteCad - 1, inicio + 4);
                for (let i = inicio; i <= fim; i++) {
                    const ativo = i === paginaPacienteCadAtual ? 'btn-primary' : 'btn-outline-primary';
                    container.append(`<button type="button" class="btn ${ativo} btn-sm mx-1 btn-pagina-pac-cad" data-pagina="${i}">${i + 1}</button>`);
                }
                $('#btnPacCadAnterior').prop('disabled', paginaPacienteCadAtual === 0);
                $('#btnPacCadProxima').prop('disabled', paginaPacienteCadAtual >= totalPaginasPacienteCad - 1);
                $('#btnPacCadUltima').prop('disabled', paginaPacienteCadAtual >= totalPaginasPacienteCad - 1);
            }

            function executarBuscaPacienteCad(pagina = 0) {
                const tipoBusca = $('#tipoBuscaPaciente').val();
                let termo = ($('#inputBuscaPaciente').val() || '').trim();

                if (!termo) {
                    $('#resultadoPaciente').empty();
                    $('#paginacaoPacienteCadastro').hide();
                    return;
                }

                if (tipoBusca !== 'DATA_NASCIMENTO' && termo.length < 3) {
                    $('#paginacaoPacienteCadastro').hide();
                    return;
                }

                $.get('cadastro_paciente.php', { action: 'buscar', tipo: tipoBusca, termo: termo, pagina: pagina }, function(res) {
                    if (typeof res === 'object') {
                        $('#resultadoPaciente').html(res.html || '');
                        paginaPacienteCadAtual = Number(res.pagina || 0);
                        totalPaginasPacienteCad = Number(res.totalPaginas || 0);
                        renderPaginacaoPacienteCad();
                    } else {
                        $('#resultadoPaciente').html(res);
                        $('#paginacaoPacienteCadastro').hide();
                    }
                }, 'json');
            }

            $('#inputBuscaPaciente').on('input', function() {
                const tipoBusca = $('#tipoBuscaPaciente').val();
                let termo = $(this).val();

                if (tipoBusca === 'CPF') {
                    termo = limparNaoDigitos(termo);
                    $(this).val(formatarCPF(termo));
                }

                executarBuscaPacienteCad(0);
            });

            $('#inputBuscaPaciente').on('keydown', function(e) {
                if (e.key === 'Enter' || e.keyCode === 13) {
                    e.preventDefault();
                    executarBuscaPacienteCad(0);
                }
            });

            $('#tipoBuscaPaciente').on('change', function() {
                const tipoBusca = $(this).val();
                const input = $('#inputBuscaPaciente');
                
                input.val('');
                paginaPacienteCadAtual = 0;
                totalPaginasPacienteCad = 0;
                $('#resultadoPaciente').empty();
                $('#paginacaoPacienteCadastro').hide();

                if (tipoBusca === 'CPF') {
                    input.attr('type', 'text').attr('placeholder', 'Digite o CPF...');
                } else if (tipoBusca === 'SUS') {
                    input.attr('type', 'text').attr('placeholder', 'Digite o código SUS...');
                } else if (tipoBusca === 'DATA_NASCIMENTO') {
                    input.attr('type', 'date').attr('placeholder', '');
                } else {
                    input.attr('type', 'text').attr('placeholder', 'Digite o nome do paciente...');
                }
                input.focus();
            });

            $('#btnPacCadAnterior').on('click', function() {
                if (paginaPacienteCadAtual > 0) {
                    executarBuscaPacienteCad(paginaPacienteCadAtual - 1);
                }
            });

            $('#btnPacCadProxima').on('click', function() {
                if (paginaPacienteCadAtual < totalPaginasPacienteCad - 1) {
                    executarBuscaPacienteCad(paginaPacienteCadAtual + 1);
                }
            });

            $('#btnPacCadUltima').on('click', function() {
                if (totalPaginasPacienteCad > 0) {
                    executarBuscaPacienteCad(totalPaginasPacienteCad - 1);
                }
            });

            $('#paginasPacienteCadastro').on('click', '.btn-pagina-pac-cad', function() {
                const pagina = Number($(this).data('pagina'));
                executarBuscaPacienteCad(pagina);
            });

            $('#resultadoPaciente').on('click', '.selecionar-paciente', function() {
                const codigo = $(this).data('codigo');
                carregarPaciente(codigo);
            });

            // Lógica de retorno da URL
            const params = new URLSearchParams(window.location.search);
            if (params.get('success') || params.get('update_success')) {
                if (params.get('update_success')) $('#msgSucesso').text('Registro atualizado com sucesso!');
                $('#successModal').modal('show');
                if (params.get('load_id')) carregarPaciente(params.get('load_id'));
            }
        });
    </script>
</body>
</html>