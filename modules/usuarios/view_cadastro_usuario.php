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
    <title>Cadastro de Usuários - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
        .uppercase-input { text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="container">
        <h2 id="formTitle">Cadastro de Usuários</h2>

        <form id="formCadastro" method="post" action="cadastro_usuario.php" autocomplete="off">
            <input type="hidden" id="userId" name="userId" value="">

            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="cd_usuario">Código</label>
                    <input type="text" class="form-control" id="cd_usuario" name="cd_usuario" readonly>
                </div>
                <div class="form-group col-md-9">
                    <label for="nome">Nome</label>
                    <input type="text" class="form-control uppercase-input" id="nome" name="nome" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="senha">Senha</label>
                    <input type="password" class="form-control" id="senha" name="senha" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="telefone">Telefone</label>
                    <input type="text" class="form-control" id="telefone" name="telefone">
                </div>
                <div class="form-group col-md-4">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status">
                        <option value="A">Ativo</option>
                        <option value="I">Inativo</option>
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="nivel_acesso">Nível de Acesso</label>
                    <select class="form-control" id="nivel_acesso" name="nivel_acesso" required>
                        <option value="">Selecione...</option>
                        <option value="O">Operador</option>
                        <option value="G">Gerente UBS</option>
                        <option value="D">Dispensação</option>
                        <option value="A">Administrador</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="observacoes">Observações</label>
                <textarea class="form-control" id="observacoes" name="observacoes"></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-custom mr-2">Salvar</button>
            <button type="button" class="btn btn-secondary btn-custom" data-toggle="modal" data-target="#buscarModal">Buscar</button>
        </form>
    </div>

    <div class="modal fade" id="buscarModal" tabindex="-1" aria-labelledby="buscarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buscarModalLabel">Buscar Usuário</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="buscarNome">Nome</label>
                        <input type="text" class="form-control" id="buscarNome" name="buscarNome" placeholder="Digite o nome para buscar" autocomplete="off">
                    </div>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Telefone</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaUsuarios"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="selecionarUsuario">OK</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Sucesso</h5></div>
                <div class="modal-body">Usuário cadastrado com sucesso!</div>
                <div class="modal-footer"><button type="button" class="btn btn-primary" id="successModalOkButton">OK</button></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="updateSuccessModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Sucesso</h5></div>
                <div class="modal-body">Usuário atualizado com sucesso!</div>
                <div class="modal-footer"><button type="button" class="btn btn-primary" id="updateSuccessModalOkButton">OK</button></div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        if (window.location.search.includes('success=true')) $('#successModal').modal('show');
        if (window.location.search.includes('update_success=true')) $('#updateSuccessModal').modal('show');

        $('#successModalOkButton, #updateSuccessModalOkButton').on('click', function() {
            window.location.href = 'view_cadastro_usuario.php';
        });

        $('#buscarNome').on('input', function() {
            var nome = $(this).val();
            $.ajax({
                url: 'cadastro_usuario.php',
                method: 'GET',
                data: { action: 'buscar', nome: nome },
                success: function(data) { $('#tabelaUsuarios').html(data); }
            });
        });

        $('#selecionarUsuario').on('click', function() {
            var id = $('input[name="usuarioSelecionado"]:checked').val();
            if (id) {
                $.ajax({
                    url: 'cadastro_usuario.php',
                    method: 'GET',
                    data: { action: 'carregar', id: id },
                    success: function(data) {
                        if (data.status === 'error') return alert(data.message);
                        
                        $('#cd_usuario').val(data.CD_USUARIO);
                        $('#nome').val(data.NOME);
                        $('#email').val(data.EMAIL);
                        $('#senha').val(data.SENHA);
                        $('#status').val(data.STATUS);
                        $('#nivel_acesso').val(data.NIVEL_ACESSO); // Aqui carrega o box!
                        $('#observacoes').val(data.OBSERVACOES);

                        var tel = data.TELEFONE;
                        if (tel && tel.replace(/\D/g, '').length === 11) {
                            tel = tel.replace(/\D/g, '').replace(/^(\d{2})(\d{5})(\d{4})$/, '($1) $2-$3');
                        }
                        $('#telefone').val(tel);
                        $('#buscarModal').modal('hide');
                    }
                });
            }
        });

        $(document).ready(function() {
            $('.uppercase-input').on('input', function() {
                this.value = this.value.toUpperCase();
            });

            $('#formCadastro').on('submit', function() {
                var tel = $('#telefone');
                var clean = tel.val().replace(/\D/g, '');
                if (clean.length === 11) tel.val(clean.replace(/^(\d{2})(\d{5})(\d{4})$/, '$1-$2-$3'));
            });

            $('#telefone').on('input', function (e) {
                let v = e.target.value.replace(/\D/g, '').substring(0, 11);
                if (v.length > 10) e.target.value = v.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                else e.target.value = v.replace(/(\d{2})(\d{0,4})(\d{0,4})/, '($1) $2-$3').replace(/-$/, '');
            });
        });
    </script>
</body>
</html>