<?php
// Sobe dois níveis (sai de usuarios, sai de modules) e entra em config
require_once '../../config/verifica_acesso.php';

// Todos os usuários podem acessar esta tela
verificaAcesso(['O', 'G', 'D', 'A']);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alteração de Senha - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        .btn-custom { width: auto; padding: 10px 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Alteração de Senha</h2>

        <form id="formAlterarSenha" method="post" autocomplete="off">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="nova_senha">Nova Senha</label>
                    <input type="password" class="form-control" id="nova_senha" name="nova_senha" required>
                </div>
                <div class="form-group col-md-6">
                    <label for="confirmar_senha">Confirmar Nova Senha</label>
                    <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-custom">Salvar</button>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $('#formAlterarSenha').submit(function(e) {
            e.preventDefault();

            const novaSenha = $('#nova_senha').val().trim();
            const confirmarSenha = $('#confirmar_senha').val().trim();

            if (!novaSenha || !confirmarSenha) {
                Swal.fire('Erro', 'Preencha todos os campos.', 'error');
                return;
            }

            if (novaSenha !== confirmarSenha) {
                Swal.fire('Erro', 'As senhas digitadas não são iguais.', 'error');
                return;
            }

            $.post('alterar_senha.php', {
                acao: 'alterar_senha',
                nova_senha: novaSenha,
                confirmar_senha: confirmarSenha
            }, function(response) {
                if (response.status === 'success') {
                    Swal.fire('Sucesso', response.message, 'success');
                    $('#nova_senha').val('');
                    $('#confirmar_senha').val('');
                } else {
                    Swal.fire('Erro', response.message, 'error');
                }
            }, 'json').fail(function() {
                Swal.fire('Erro', 'Falha na comunicação com o servidor.', 'error');
            });
        });
    </script>
</body>
</html>