<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de Consumo por Período</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        .container {
            width: 100%;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .table th {
            background-color: #f2f2f2;
        }
        /* Força a repetição do cabeçalho da tabela em cada página de impressão */
        thead {
            display: table-header-group;
        }
        .report-filters {
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #eee;
            font-size: 11px;
        }
        .report-footer {
            margin-top: 20px;
            text-align: right;
            font-size: 10px;
        }
        @page {
            size: A4 portrait;
            margin: 20mm;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Relatório de Saida por Período</h2>
        </div>
        <?php
        // Sessão e conexão já iniciadas no topo do arquivo.

        $dt_inicio_raw = $_GET['dt_inicio'] ?? null;
        $dt_fim_raw = $_GET['dt_fim'] ?? null;
        $cd_paciente = $_GET['cd_paciente'] ?? null;
        $cd_unidade = $_GET['cd_unidade'] ?? null;
        $cd_produto = $_GET['cd_produto'] ?? null;

        // Formata datas para exibição
        $dt_inicio_formatada = $dt_inicio_raw ? date('d/m/Y', strtotime($dt_inicio_raw)) : '-';
        $dt_fim_formatada = $dt_fim_raw ? date('d/m/Y', strtotime($dt_fim_raw)) : '-';

        // Ajusta intervalo para incluir o dia inteiro (início 00:00:00 / fim 23:59:59)
        $dt_inicio_sql = $dt_inicio_raw ? date('Y-m-d 00:00:00', strtotime($dt_inicio_raw)) : null;
        $dt_fim_sql = $dt_fim_raw ? date('Y-m-d 23:59:59', strtotime($dt_fim_raw)) : null;

        // Busca nomes dos filtros para o cabeçalho
        $nome_paciente_filtro = '';
        if ($cd_paciente) {
            $stmt = $pdo->prepare("SELECT NOME FROM CAD_PAC WHERE CD_PACIENTE = ?");
            $stmt->execute([$cd_paciente]);
            $nome_paciente_filtro = $stmt->fetchColumn();
        }

        $nome_unidade_filtro = '';
        if ($cd_unidade) {
            $stmt = $pdo->prepare("SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?");
            $stmt->execute([$cd_unidade]);
            $nome_unidade_filtro = $stmt->fetchColumn();
        }

        $nome_produto_filtro = '';
        if ($cd_produto) {
            $stmt = $pdo->prepare("SELECT NOME FROM CAD_PRO WHERE CD_PRODUTO = ?");
            $stmt->execute([$cd_produto]);
            $nome_produto_filtro = $stmt->fetchColumn();
        }
        ?>

        <div class="report-filters">
            <strong>Filtros Aplicados:</strong><br>
            - <strong>Período:</strong> de <?php echo $dt_inicio_formatada; ?> até <?php echo $dt_fim_formatada; ?><br>
            <?php if ($nome_paciente_filtro): ?>- <strong>Paciente:</strong> <?php echo htmlspecialchars($cd_paciente . ' - ' . $nome_paciente_filtro); ?><br><?php endif; ?>
            <?php if ($nome_unidade_filtro): ?>- <strong>Unidade:</strong> <?php echo htmlspecialchars($cd_unidade . ' - ' . $nome_unidade_filtro); ?><br><?php endif; ?>
            <?php if ($nome_produto_filtro): ?>- <strong>Produto:</strong> <?php echo htmlspecialchars($cd_produto . ' - ' . $nome_produto_filtro); ?><br><?php endif; ?>
        </div>

        <?php
        $sql = "SELECT sp.CD_SAI_PRO, DATE_FORMAT(sp.DT_SAIDA, '%d/%m/%Y %H:%i') AS DT_SAIDA_FORMATADA, 
                   cp.NOME AS nome_paciente, u.DESCRICAO AS descricao_unidade,
                   cadpro.NOME AS nome_produto, isp.QUANTIDADE, usu.NOME as nome_usuario

            FROM SAI_PRO sp
            LEFT JOIN CAD_PAC cp ON sp.CD_PACIENTE = cp.CD_PACIENTE
            LEFT JOIN UNIDADE u ON sp.CD_UNIDADE = u.CD_UNIDADE
            LEFT JOIN IT_SAI_PRO isp ON sp.CD_SAI_PRO = isp.CD_SAI_PRO
            LEFT JOIN CAD_PRO cadpro ON isp.CD_PRODUTO = cadpro.CD_PRODUTO
            LEFT JOIN USUARIOS usu ON sp.CD_USUARIO = usu.CD_USUARIO 
            WHERE sp.DT_SAIDA BETWEEN ? AND ?";

        $params = [$dt_inicio_sql, $dt_fim_sql];

        if ($cd_paciente) {
            $sql .= " AND sp.CD_PACIENTE = ?";
            $params[] = $cd_paciente;
        }
        if ($cd_unidade) {
            $sql .= " AND sp.CD_UNIDADE = ?";
            $params[] = $cd_unidade;
        }
        if ($cd_produto) {
            $sql .= " AND isp.CD_PRODUTO = ?";
            $params[] = $cd_produto;
        }
        
        $sql .= " ORDER BY sp.DT_SAIDA, sp.CD_SAI_PRO";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items_per_page = 15;
        if ($resultados) {
            $current_sai_pro = null;
            echo '<table class="table">';
            // Cabeçalho principal da tabela
            echo "<thead><tr><th>Cód. Saída</th><th>Data</th><th>Paciente / Produto</th><th>Unidade / Qtd.</th><th>Usuário</th></tr></thead>";
            echo '<tbody>'; // Início do corpo da tabela principal
            foreach ($resultados as $resultado) {
                if ($resultado['CD_SAI_PRO'] !== $current_sai_pro) {
                    $current_sai_pro = $resultado['CD_SAI_PRO'];

                    // Linha principal para a nova saída
                    echo '<tr style="background-color: #f2f2f2; font-weight: bold;">';
                    echo '<td>' . htmlspecialchars($resultado['CD_SAI_PRO']) . '</td>';
                    echo '<td>' . htmlspecialchars($resultado['DT_SAIDA_FORMATADA']) . '</td>';
                    echo '<td>' . ($resultado['nome_paciente'] ?? 'N/A') . '</td>';
                    echo '<td>' . htmlspecialchars($resultado['descricao_unidade']) . '</td>';
                    echo '<td>' . htmlspecialchars($resultado['nome_usuario']) . '</td>';
                    echo '</tr>';
                }

                // Linha do produto
                echo '<tr>';
                echo '<td></td>'; // Coluna Cód. Saída vazia
                echo '<td></td>'; // Coluna Data vazia
                echo '<td style="padding-left: 25px;">' . htmlspecialchars($resultado['nome_produto']) . '</td>'; // Nome do produto na 3ª coluna
                echo '<td>' . htmlspecialchars($resultado['QUANTIDADE']) . '</td>'; // Quantidade na 4ª coluna
                echo '<td></td>'; // Coluna Usuário vazia
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>Nenhum resultado encontrado.</p>';
        }
        ?>


        <div class="report-footer">
            Impresso por: <?php echo isset($_SESSION['usuario']) ? htmlspecialchars($_SESSION['usuario']) : 'Usuário Desconhecido'; ?><br>
            Data de Impressão: <?php echo date('d/m/Y H:i:s'); ?>
        </div>
    </div>
</body>
</html>