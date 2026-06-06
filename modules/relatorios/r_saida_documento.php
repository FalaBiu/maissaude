<?php
require_once '../../config/db.php';
session_start();

$id = $_GET['id'] ?? null;

if (!$id) {
    echo "Erro: ID da saída não informado.";
    exit();
}

$sql = "SELECT s.CD_SAI_PRO,
               s.DT_SAIDA,
               s.TP_SAIDA,
               s.CD_PACIENTE,
               s.CD_CEN_CUSTO,
               s.OBSERVACAO,
               u.DESCRICAO AS UNIDADE,
               us.NOME AS USUARIO,
               p.NOME AS PACIENTE,
               c.DESCRICAO AS DEPARTAMENTO
        FROM SAI_PRO s
        JOIN UNIDADE u ON s.CD_UNIDADE = u.CD_UNIDADE
        JOIN USUARIOS us ON s.CD_USUARIO = us.CD_USUARIO
        LEFT JOIN CAD_PAC p ON s.CD_PACIENTE = p.CD_PACIENTE
        LEFT JOIN CEN_CUSTO c ON s.CD_CEN_CUSTO = c.CD_CEN_CUSTO
        WHERE s.CD_SAI_PRO = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$saida = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$saida) {
    echo "Erro: Saída #$id não encontrada no banco de dados.";
    exit();
}

$sqlItens = "SELECT i.CD_PRODUTO,
                    i.QUANTIDADE,
                    i.UNI_CON,
                    p.NOME AS PRODUTO,
                    l.IDENTIFICADOR_LOTE AS LOTE
             FROM IT_SAI_PRO i
             JOIN CAD_PRO p ON i.CD_PRODUTO = p.CD_PRODUTO
             LEFT JOIN CAD_LOTE l ON i.CD_LOTE = l.CD_LOTE
             WHERE i.CD_SAI_PRO = ?
             ORDER BY p.NOME";
$stmtItens = $pdo->prepare($sqlItens);
$stmtItens->execute([$id]);
$itens = $stmtItens->fetchAll(PDO::FETCH_ASSOC);

$totalItens = count($itens);
$tipoSaida = $saida['TP_SAIDA'] ?? '';
$tipoDescricao = [
    'P' => 'Paciente',
    'C' => 'Consumo',
    'D' => 'Departamento',
    'Q' => 'Perda por Quebra',
    'V' => 'Perda por Validade'
][$tipoSaida] ?? $tipoSaida;

$destino = 'N/A';
if ($tipoSaida === 'P') {
    $destino = $saida['PACIENTE'] ?: 'N/A';
} elseif ($tipoSaida === 'D') {
    $destino = $saida['DEPARTAMENTO'] ?: 'N/A';
} else {
    $destino = $tipoDescricao;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Protocolo de Saída #<?php echo $id; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; margin: 16px; color: #333; line-height: 1.15; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; font-size: 20px; line-height: 1.1; }
        .header h3 { margin: 0; font-size: 14px; line-height: 1.1; }
        .info-container { display: flex; justify-content: space-between; margin-bottom: 10px; padding: 6px; border: 1px solid #eee; background: #fafafa; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .items-table th, .items-table td { padding: 3px 5px; border: 1px solid #333; font-size: 10px; line-height: 1.15; }
        .items-table th { background: #444; color: #fff; text-align: left; }
        .assinaturas { margin-top: 42px; width: 100%; display: table; }
        .campo-assinatura { display: table-cell; border-top: 1px solid #000; width: 45%; text-align: center; padding-top: 5px; font-size: 11px; }
        .espaco { display: table-cell; width: 10%; }
        .observacao { margin-top: 10px; border: 1px solid #ddd; padding: 6px; font-size: 10px; background: #fafafa; }
        @media print {
            .no-print { display: none; }
            body { margin: 6mm; }
            @page { margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer; background: #28a745; color: white; border: none; border-radius: 5px;">
            CONFIRMAR IMPRESSAO
        </button>
    </div>

    <div class="header">
        <h1>MaisSaude - Sistema de Gestao</h1>
        <h3>PROTOCOLO DE SAIDA - N <?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></h3>
    </div>

    <div class="info-container">
        <div>
            <strong>UNIDADE:</strong> <?php echo htmlspecialchars($saida['UNIDADE']); ?><br>
            <strong>DATA/HORA:</strong> <?php echo date('d/m/Y H:i:s', strtotime($saida['DT_SAIDA'])); ?><br>
            <strong>TIPO:</strong> <?php echo htmlspecialchars($tipoDescricao); ?>
        </div>
        <div style="text-align: right;">
            <strong>DESTINO:</strong> <?php echo htmlspecialchars($destino); ?><br>
            <strong>EMITIDO POR:</strong> <?php echo htmlspecialchars($saida['USUARIO']); ?>
        </div>
    </div>

    <div style="margin-bottom: 6px; font-size: 10px;">
        <strong>ITENS:</strong> <?php echo $totalItens; ?>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="80">CODIGO</th>
                <th>DESCRICAO DO PRODUTO / LOTE</th>
                <th width="80">UNID</th>
                <th width="100" style="text-align: center;">QUANTIDADE</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($itens as $i): ?>
            <tr>
                <td><?php echo $i['CD_PRODUTO']; ?></td>
                <td><strong><?php echo htmlspecialchars($i['PRODUTO']); ?><?php echo $i['LOTE'] ? ' - Lote: ' . htmlspecialchars($i['LOTE']) : ''; ?></strong></td>
                <td><?php echo htmlspecialchars($i['UNI_CON']); ?></td>
                <td style="text-align: center;"><strong><?php echo htmlspecialchars($i['QUANTIDADE']); ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="observacao">
        <strong>OBSERVACAO:</strong> <?php echo nl2br(htmlspecialchars($saida['OBSERVACAO'] ?? '')); ?>
    </div>

    <div class="assinaturas">
        <div class="campo-assinatura">Responsavel pela Saida</div>
        <div class="espaco"></div>
        <div class="campo-assinatura">Responsavel pelo Recebimento</div>
    </div>

    <div style="margin-top: 16px; text-align: center; font-size: 9px; color: #999; line-height: 1;">
        Documento gerado automaticamente pelo Sistema MaisSaude em <?php echo date('d/m/Y H:i:s'); ?>
    </div>
</body>
</html>
