<?php
session_start();
require_once '../config/db.php';

date_default_timezone_set('America/Sao_Paulo');

// Verifica se há unidade na sessão para calcular o saldo corretamente
$cd_unidade = $_SESSION['cd_unidade'] ?? null;

// Inicializa contadores
$vence30 = 0;
$vence60 = 0;
$vence90 = 0;

if ($cd_unidade) {
    try {
        // Prepara a query base para reutilização
        // Filtra lotes com validade no intervalo E com saldo positivo na unidade logada
        $sql = "SELECT COUNT(*) 
                FROM CAD_LOTE l 
                WHERE l.DT_VALIDADE BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                AND fn_calcular_saldo_atual(l.CD_PRODUTO, ?, l.CD_LOTE) > 0";
        
        $stmt = $pdo->prepare($sql);

        // 30 Dias
        $stmt->execute([30, $cd_unidade]);
        $vence30 = $stmt->fetchColumn();

        // 60 Dias
        $stmt->execute([60, $cd_unidade]);
        $vence60 = $stmt->fetchColumn();

        // 90 Dias
        $stmt->execute([90, $cd_unidade]);
        $vence90 = $stmt->fetchColumn();

    } catch (Exception $e) {
        // Em caso de erro, apenas loga para não quebrar o painel visualmente
        error_log("Erro ao buscar indicadores do painel: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Controle</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
            height: 100vh;
            box-sizing: border-box;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 20px;
            height: 100%;
        }
        .dash-card {
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            transition: transform 0.2s;
            padding: 20px;
            border-left: 5px solid #007bff; /* Default color */
        }
        .dash-card[data-dias]:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            cursor: pointer;
        }
        .dash-card h3 {
            font-size: 1.1rem;
            color: #6c757d;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .dash-card .number {
            font-size: 3.5rem;
            font-weight: 700;
            color: #343a40;
            line-height: 1;
        }
        .dash-card .icon {
            font-size: 2rem;
            margin-bottom: 10px;
            opacity: 0.2;
        }
        
        /* Cores específicas para os indicadores de validade */
        .card-danger { border-left-color: #dc3545; }
        .card-danger .number { color: #dc3545; }
        
        .card-warning { border-left-color: #ffc107; }
        .card-warning .number { color: #ffc107; }
        
        .card-info { border-left-color: #17a2b8; }
        .card-info .number { color: #17a2b8; }

        .card-empty { border-left-color: #e9ecef; background-color: #f8f9fa; }
        .card-empty h3 { color: #adb5bd; }
    </style>
</head>
<body>
    <div class="dashboard-grid">
        <!-- Linha 1, Coluna 1: 30 Dias -->
        <div class="dash-card card-danger" data-dias="30">
            <div class="icon"><i class="fas fa-exclamation-circle text-danger"></i></div>
            <h3>A Vencer (30 Dias)</h3>
            <div class="number"><?php echo $vence30; ?></div>
            <small class="text-muted">Lotes com saldo</small>
        </div>

        <!-- Linha 1, Coluna 2: 60 Dias -->
        <div class="dash-card card-warning" data-dias="60">
            <div class="icon"><i class="fas fa-exclamation-triangle text-warning"></i></div>
            <h3>A Vencer (60 Dias)</h3>
            <div class="number"><?php echo $vence60; ?></div>
            <small class="text-muted">Lotes com saldo</small>
        </div>

        <!-- Linha 1, Coluna 3: 90 Dias -->
        <div class="dash-card card-info" data-dias="90">
            <div class="icon"><i class="fas fa-clock text-info"></i></div>
            <h3>A Vencer (90 Dias)</h3>
            <div class="number"><?php echo $vence90; ?></div>
            <small class="text-muted">Lotes com saldo</small>
        </div>

        <!-- Linha 2, Coluna 1: Placeholder -->
        <div class="dash-card card-empty">
            <div class="icon"><i class="fas fa-chart-bar"></i></div>
            <h3>Indicador Futuro</h3>
            <div class="number">-</div>
        </div>

        <!-- Linha 2, Coluna 2: Placeholder -->
        <div class="dash-card card-empty">
            <div class="icon"><i class="fas fa-chart-pie"></i></div>
            <h3>Indicador Futuro</h3>
            <div class="number">-</div>
        </div>

        <!-- Linha 2, Coluna 3: Placeholder -->
        <div class="dash-card card-empty">
            <div class="icon"><i class="fas fa-chart-line"></i></div>
            <h3>Indicador Futuro</h3>
            <div class="number">-</div>
        </div>
    </div>

    <!-- Modal para Detalhes -->
    <div class="modal fade" id="detalhesModal" tabindex="-1" role="dialog" aria-labelledby="detalhesModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="detalhesModalLabel">Produtos a Vencer</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body" id="modalBodyContent">
            <!-- Tabela com resultados será inserida aqui -->
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.dash-card[data-dias]').on('click', function() {
            const dias = $(this).data('dias');
            const titulo = $(this).find('h3').text();
            const modal = $('#detalhesModal');
            
            modal.find('.modal-title').text(titulo);
            modal.find('#modalBodyContent').html('<div class="text-center p-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Buscando dados...</p></div>');
            modal.modal('show');

            $.ajax({
                url: 'painel_detalhes.php',
                type: 'GET',
                data: { dias: dias },
                dataType: 'json',
                success: function(data) {
                    let tableHtml = '<table class="table table-sm table-bordered table-hover"><thead><tr><th>Produto</th><th>Lote</th><th>Validade</th><th class="text-center">Saldo Atual</th></tr></thead><tbody>';
                    if (data && data.length > 0) {
                        data.forEach(function(item) {
                            tableHtml += `<tr><td>${item.nome_produto}</td><td>${item.lote}</td><td>${item.validade}</td><td class="text-center font-weight-bold">${item.saldo}</td></tr>`;
                        });
                    } else {
                        tableHtml += '<tr><td colspan="4" class="text-center">Nenhum produto encontrado nesta condição.</td></tr>';
                    }
                    tableHtml += '</tbody></table>';
                    modal.find('#modalBodyContent').html(tableHtml);
                },
                error: function() {
                    modal.find('#modalBodyContent').html('<div class="alert alert-danger">Ocorreu um erro ao buscar os detalhes. Tente novamente.</div>');
                }
            });
        });
    });
    </script>
</body>
</html>