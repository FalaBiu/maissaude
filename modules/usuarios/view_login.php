<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MaisSaude</title>
    <link rel="stylesheet" href="../../assets/css/styles.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(to right, #1e3c72, #2a5298); /* Degradê entre tons de azul */
            height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
        }
        .login-form {
            width: 100%;
            max-width: 400px;
            padding: 30px;
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
            margin-left: 100px; /* Afastar o formulário da logo */
        }
        .login-form h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #333;
        }
        .login-form .form-group label {
            color: #333;
        }
        .login-form .btn-primary {
            background-color: #1e3c72;
            border-color: #1e3c72;
        }
        .logo {
            width: 200px;
            height: 200px;
            margin-right: 50px; /* Ajuste conforme necessário */
            margin-left: -200px; /* Ajuste conforme necessário */
        }
    </style>
</head>
<body>
    <div class="login-container">
        <img src="../../assets/images/logopmtf.png" alt="Logo" class="logo">
        <div class="login-form">
            <h2>Login</h2>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="post">
                <div class="form-group">
                    <label for="cd_usuario">Código do Usuário</label>
                    <input type="text" class="form-control" id="cd_usuario" name="cd_usuario" required>
                </div>
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" class="form-control" id="senha" name="senha" required>
                </div>
                <div class="form-group">
                    <label for="cd_unidade">Unidade</label>
                    <select class="form-control" id="cd_unidade" name="cd_unidade" required>
                        <!-- As opções serão carregadas via JavaScript -->
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Entrar</button>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#cd_usuario').blur(function() {
                var cd_usuario = $(this).val();
                if (cd_usuario) {
                    $.ajax({
                        url: 'login.php',
                        method: 'GET',
                        data: { cd_usuario: cd_usuario },
                        success: function(response) {
                            var unidades = JSON.parse(response);
                            var unidadeSelect = $('#cd_unidade');
                            unidadeSelect.empty();
                            if (unidades.length === 1) {
                                unidadeSelect.append('<option value="' + unidades[0].CD_UNIDADE + '" selected>' + unidades[0].DESCRICAO + '</option>');
                            } else {
                                unidades.forEach(function(unidade) {
                                    unidadeSelect.append('<option value="' + unidade.CD_UNIDADE + '">' + unidade.DESCRICAO + '</option>');
                                });
                            }
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>