<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

date_default_timezone_set('America/Sao_Paulo');

$dataInicialRaw = $_GET['data_inicial'] ?? date('Y-m-01');
$dataFinalRaw = $_GET['data_final'] ?? date('Y-m-t');
$status = trim((string)($_GET['status'] ?? ''));
$cdUnidade = trim((string)($_GET['cd_unidade'] ?? ''));

$dataInicial = date('Y-m-d', strtotime($dataInicialRaw));
$dataFinal = date('Y-m-d', strtotime($dataFinalRaw));

$filtrosSql = ['DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?'];
$params = [$dataInicial, $dataFinal];

if ($status !== '') {
    $filtrosSql[] = 's.STATUS = ?';
    $params[] = $status;
}
if ($cdUnidade !== '') {
    $filtrosSql[] = 's.CD_UNIDADE_SOL = ?';
    $params[] = $cdUnidade;
}

$sql = "SELECT s.CD_SOL_ALMOX, s.DT_SOLICITACAO, s.STATUS, s.OBSERVACOES, s.TP_SOLICITANTE,
               s.CD_UNIDADE_SOL, u.DESCRICAO AS DESCRICAO_UNIDADE,
               s.CD_CEN_CUSTO_SOL, cc.DESCRICAO AS DESCRICAO_CEN_CUSTO,
               i.CD_PRODUTO, p.NOME AS NOME_PRODUTO, i.UNI_CON, i.QT_SOLICITADA, i.QT_ATENDIDA
        FROM SOL_ALMOX s
        JOIN IT_SOL_ALMOX i ON i.CD_SOL_ALMOX = s.CD_SOL_ALMOX
        JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
        LEFT JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE_SOL
        LEFT JOIN CEN_CUSTO cc ON cc.CD_CEN_CUSTO = s.CD_CEN_CUSTO_SOL
        WHERE " . implode(' AND ', $filtrosSql) . "
        ORDER BY s.CD_SOL_ALMOX ASC, p.NOME ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$agrupado = [];
foreach ($rows as $r) {
    $id = $r['CD_SOL_ALMOX'];
    if (!isset($agrupado[$id])) {
        $agrupado[$id] = [
            'cab' => [
                'CD_SOL_ALMOX' => $r['CD_SOL_ALMOX'],
                'DT_SOLICITACAO' => $r['DT_SOLICITACAO'],
                'STATUS' => $r['STATUS'],
                'OBSERVACOES' => $r['OBSERVACOES'],
                'TP_SOLICITANTE' => $r['TP_SOLICITANTE'],
                'CD_UNIDADE_SOL' => $r['CD_UNIDADE_SOL'],
                'DESCRICAO_UNIDADE' => $r['DESCRICAO_UNIDADE'],
                'CD_CEN_CUSTO_SOL' => $r['CD_CEN_CUSTO_SOL'],
                'DESCRICAO_CEN_CUSTO' => $r['DESCRICAO_CEN_CUSTO']
            ],
            'itens' => []
        ];
    }

    $agrupado[$id]['itens'][] = [
        'CD_PRODUTO' => $r['CD_PRODUTO'],
        'NOME_PRODUTO' => $r['NOME_PRODUTO'],
        'UNI_CON' => $r['UNI_CON'],
        'QT_SOLICITADA' => $r['QT_SOLICITADA'],
        'QT_ATENDIDA' => $r['QT_ATENDIDA']
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Relatório de Atendimento de Pedidos ao Almoxarifado</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 12px; }
        .toolbar { text-align: right; margin-bottom: 10px; }
        .toolbar button { padding: 8px 14px; border: 1px solid #666; background: #f3f3f3; cursor: pointer; }
        .titulo { text-align: center; margin-bottom: 10px; }
        .filtros { border: 1px solid #000; padding: 6px 8px; margin-bottom: 10px; }
        .pedido { margin-bottom: 10px; page-break-inside: avoid; }
        .cabecalho { border: 1px solid #000; padding: 5px 7px; font-weight: bold; margin-bottom: 4px; }
        .meta { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-weight: normal; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 3px 4px; }
        th { background: #efefef; text-align: left; }
        .rodape { margin-top: 14px; text-align: right; }
        .sem-registros { border: 1px solid #000; padding: 10px; text-align: center; }
        @media print { .toolbar { display: none; } @page { size: A4 portrait; margin: 8mm; } }
    </style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
<div class="titulo"><h3>Relatório de Atendimento de Pedidos ao Almoxarifado</h3></div>
<div class="filtros">
    <strong>Período:</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($dataInicial))); ?> até <?php echo htmlspecialchars(date('d/m/Y', strtotime($dataFinal))); ?>
    <strong> | Status:</strong> <?php echo htmlspecialchars($status !== '' ? $status : 'Todos'); ?>
    <strong> | Unidade:</strong> <?php echo htmlspecialchars($cdUnidade !== '' ? $cdUnidade : 'Todas'); ?>
</div>

<?php if (empty($agrupado)): ?>
    <div class="sem-registros">Nenhum pedido encontrado para os filtros informados.</div>
<?php else: ?>
    <?php foreach ($agrupado as $p): $c = $p['cab']; ?>
        <?php $solicitante = ($c['TP_SOLICITANTE'] === 'U')
            ? ($c['CD_UNIDADE_SOL'] . ' - ' . ($c['DESCRICAO_UNIDADE'] ?? '-'))
            : ($c['CD_CEN_CUSTO_SOL'] . ' - ' . ($c['DESCRICAO_CEN_CUSTO'] ?? '-')); ?>
        <div class="pedido">
            <div class="cabecalho">
                SOLICITANTE: <?php echo htmlspecialchars($solicitante); ?>
                <div class="meta">
                    <span>Pedido: <?php echo (int)$c['CD_SOL_ALMOX']; ?></span>
                    <span>Data: <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($c['DT_SOLICITACAO']))); ?></span>
                    <span>Status: <?php echo htmlspecialchars($c['STATUS']); ?></span>
                    <span>Tipo: <?php echo $c['TP_SOLICITANTE'] === 'U' ? 'Unidade' : 'Centro de Custo'; ?></span>
                </div>
                <?php if (!empty($c['OBSERVACOES'])): ?><div style="margin-top:3px;font-weight:normal;">Observações: <?php echo nl2br(htmlspecialchars($c['OBSERVACOES'])); ?></div><?php endif; ?>
            </div>

            <table>
                <thead>
                <tr><th>Cód.</th><th>Item</th><th>Unid.</th><th>Qtd. Solicitada</th><th>Qtd. Atendida</th></tr>
                </thead>
                <tbody>
                <?php foreach ($p['itens'] as $i): ?>
                    <tr>
                        <td><?php echo (int)$i['CD_PRODUTO']; ?></td>
                        <td><?php echo htmlspecialchars($i['NOME_PRODUTO']); ?></td>
                        <td><?php echo htmlspecialchars($i['UNI_CON']); ?></td>
                        <td><?php echo htmlspecialchars((string)$i['QT_SOLICITADA']); ?></td>
                        <td><?php echo htmlspecialchars((string)$i['QT_ATENDIDA']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="rodape">Impresso em: <?php echo date('d/m/Y H:i:s'); ?></div>
</body>
</html>
