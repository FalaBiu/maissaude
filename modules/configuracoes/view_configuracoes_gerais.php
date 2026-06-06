<?php
session_start();
require_once '../../config/db.php';
require_once '../../config/verifica_acesso.php';

// Apenas admins podem acessar configurações gerais
verificaAcesso(['A']);

// Ler configuração atual
$config_file = '../../config/settings.json';
$current_timeout = 15; // Padrão

if (file_exists($config_file)) {
    $config = json_decode(file_get_contents($config_file), true);
    if (isset($config['session_timeout_minutes'])) {
        $current_timeout = $config['session_timeout_minutes'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurações Gerais - MaisSaude</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }
        .config-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
        }
        .config-section {
            margin-bottom: 30px;
        }
        .config-section h5 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #3498db;
        }
        .form-group label {
            font-weight: 600;
            color: #34495e;
            margin-bottom: 10px;
        }
        .form-control {
            border: 1px solid #bdc3c7;
            border-radius: 4px;
            padding: 10px;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        .help-text {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
        }
        .button-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }
        .btn-salvar {
            background-color: #27ae60;
            border: none;
            color: white;
            padding: 10px 30px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
        .btn-salvar:hover {
            background-color: #229954;
            color: white;
            text-decoration: none;
        }
        .btn-cancelar {
            background-color: #95a5a6;
            border: none;
            color: white;
            padding: 10px 30px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }
        .btn-cancelar:hover {
            background-color: #7f8c8d;
            color: white;
            text-decoration: none;
        }
        .alert {
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .spinner {
            display: none;
        }
        .loading {
            display: inline-block !important;
            width: 16px;
            height: 16px;
            margin-left: 8px;
        }
    </style>
</head>
<body>
    <div class="config-card">
        <h3 class="mb-4">⚙️ Configurações Gerais do Sistema</h3>
        
        <div id="mensagem-container"></div>

        <form id="formConfiguracoes" method="POST">
            <div class="config-section">
                <h5>Expiração de Sessão</h5>
                <div class="form-group">
                    <label for="timeout_minutes">Tempo de Inatividade (minutos)</label>
                    <input 
                        type="number" 
                        class="form-control" 
                        id="timeout_minutes" 
                        name="timeout_minutes" 
                        value="<?php echo htmlspecialchars($current_timeout); ?>"
                        min="1"
                        max="1440"
                        required
                    >
                    <div class="help-text">
                        ⓘ Tempo máximo de inatividade antes de expirar a sessão do usuário por segurança.
                        <br>Intervalo permitido: 1 a 1440 minutos (24 horas)
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="button" class="btn btn-cancelar" onclick="limparFormulario()">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-salvar" id="btnSalvar">
                    Salvar Configurações
                    <span class="spinner" id="spinner"></span>
                </button>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script>
    function mostrarMensagem(tipo, mensagem) {
        const container = document.getElementById('mensagem-container');
        const alertClass = tipo === 'sucesso' ? 'alert-success' : (tipo === 'erro' ? 'alert-danger' : 'alert-warning');
        const icon = tipo === 'sucesso' ? '✓' : (tipo === 'erro' ? '✕' : '!');
        
        container.innerHTML = `<div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${icon} ${mensagem}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>`;
        
        container.scrollIntoView({ behavior: 'smooth' });
    }

    function limparFormulario() {
        location.reload();
    }

    document.getElementById('formConfiguracoes').addEventListener('submit', function(e) {
        e.preventDefault();

        const timeout = parseInt(document.getElementById('timeout_minutes').value);

        // Validações
        if (isNaN(timeout) || timeout < 1 || timeout > 1440) {
            mostrarMensagem('erro', 'Por favor, insira um valor entre 1 e 1440 minutos.');
            return;
        }

        // Confirmação
        if (!confirm(`Você tem certeza que deseja alterar o tempo de expiração para ${timeout} minutos?\n\nEsta ação afetará todos os usuários do sistema.`)) {
            return;
        }

        // Enviar requisição
        const btnSalvar = document.getElementById('btnSalvar');
        const spinner = document.getElementById('spinner');
        btnSalvar.disabled = true;
        spinner.style.display = 'inline-block';

        fetch('configuracoes_gerais.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=salvar_timeout&timeout=' + encodeURIComponent(timeout)
        })
        .then(response => response.json())
        .then(data => {
            btnSalvar.disabled = false;
            spinner.style.display = 'none';

            if (data.sucesso) {
                mostrarMensagem('sucesso', '✓ Configurações salvas com sucesso!');
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                mostrarMensagem('erro', '✕ Erro ao salvar: ' + (data.mensagem || 'Tente novamente'));
            }
        })
        .catch(error => {
            btnSalvar.disabled = false;
            spinner.style.display = 'none';
            mostrarMensagem('erro', '✕ Erro de conexão: ' + error.message);
        });
    });
    </script>
</body>
</html>
