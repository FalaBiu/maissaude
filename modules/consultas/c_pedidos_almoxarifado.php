<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';
verificaAcesso(['A', 'D', 'G', 'U', 'O']);

date_default_timezone_set('America/Sao_Paulo');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo 'Requisição inválida.';
    exit;
}

$dtInicio = $_POST['DT_INICIO'] ?? '';
$dtFim = $_POST['DT_FIM'] ?? '';
$status = trim($_POST['STATUS'] ?? '');
$tipo = trim($_POST['TIPO'] ?? '');

if ($dtInicio === '' || $dtFim === '') {
    echo "<div class='alert alert-warning m-2'>Informe período inicial e final.</div>";
    exit;
}

$sql = "SELECT s.CD_SOL_ALMOX,
               s.DT_SOLICITACAO,
               s.STATUS,
               s.TP_SOLICITANTE,
               s.OBSERVACOES,
               s.CD_UNIDADE_SOL,
               u.DESCRICAO AS NM_UNIDADE_SOL,
               s.CD_CEN_CUSTO_SOL,
               cc.DESCRICAO AS NM_CEN_CUSTO,
               i.CD_ITEM_SOL_ALMOX,
               i.CD_PRODUTO,
               p.NOME AS NM_PRODUTO,
               i.UNI_CON,
               i.QT_SOLICITADA,
               i.QT_ATENDIDA,
               l.IDENTIFICADOR_LOTE,
               l.DT_VALIDADE
        FROM SOL_ALMOX s
        JOIN IT_SOL_ALMOX i ON i.CD_SOL_ALMOX = s.CD_SOL_ALMOX
        JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO
        LEFT JOIN CAD_LOTE l ON l.CD_LOTE = i.CD_LOTE
        LEFT JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE_SOL
        LEFT JOIN CEN_CUSTO cc ON cc.CD_CEN_CUSTO = s.CD_CEN_CUSTO_SOL
        WHERE DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?";
$params = [$dtInicio, $dtFim];

if ($status !== '') {
    $sql .= " AND s.STATUS = ?";
    $params[] = $status;
}
if ($tipo !== '') {
    $sql .= " AND s.TP_SOLICITANTE = ?";
    $params[] = $tipo;
}

$sql .= " ORDER BY s.DT_SOLICITACAO DESC, s.CD_SOL_ALMOX DESC, p.NOME ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "<div class='p-4 text-center text-muted'>Nenhum pedido encontrado para os filtros informados.</div>";
    exit;
}

$agrupado = [];
foreach ($rows as $r) {
    $id = $r['CD_SOL_ALMOX'];
    if (!isset($agrupado[$id])) {
        $agrupado[$id] = [
            'cab' => [
                'CD_SOL_ALMOX' => $r['CD_SOL_ALMOX'],
                'DT_SOLICITACAO' => $r['DT_SOLICITACAO'],
                'STATUS' => $r['STATUS'],
                'TP_SOLICITANTE' => $r['TP_SOLICITANTE'],
                'OBSERVACOES' => $r['OBSERVACOES'],
                'CD_UNIDADE_SOL' => $r['CD_UNIDADE_SOL'],
                'NM_UNIDADE_SOL' => $r['NM_UNIDADE_SOL'],
                'CD_CEN_CUSTO_SOL' => $r['CD_CEN_CUSTO_SOL'],
                'NM_CEN_CUSTO' => $r['NM_CEN_CUSTO']
            ],
            'itens' => []
        ];
    }
    $agrupado[$id]['itens'][] = $r;
}

function formatarQuantidadeInteira($valor) {
    return (string)((int)round((float)$valor));
}
?>

<style>
    .pedido-wrap { font-family: Arial, sans-serif; font-size: 10px; }
    .pedido-topo { border: 1px solid #000; padding: 6px 8px; margin-bottom: 10px; }
    .pedido-card { margin-bottom: 10px; page-break-inside: avoid; }
    .pedido-head { border: 1px solid #000; padding: 5px 7px; font-weight: bold; margin-bottom: 4px; }
    .pedido-meta { display: flex; justify-content: space-between; gap: 12px; margin-top: 3px; flex-wrap: wrap; font-weight: normal; }
    .pedido-table { width: 100%; border-collapse: collapse; }
    .pedido-table th, .pedido-table td { border: 1px solid #000; padding: 3px 4px; }
    .pedido-table th { background: #efefef; text-align: left; }
</style>

<div class="pedido-wrap">
    <div class="pedido-topo">
        <strong>Período:</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($dtInicio))); ?> até <?= htmlspecialchars(date('d/m/Y', strtotime($dtFim))); ?>
        <strong> | Status:</strong> <?= htmlspecialchars($status !== '' ? $status : 'Todos'); ?>
        <strong> | Tipo:</strong> <?= htmlspecialchars($tipo === 'U' ? 'Unidade' : ($tipo === 'C' ? 'Centro de Custo' : 'Todos')); ?>
    </div>

    <?php foreach ($agrupado as $pedido): $c = $pedido['cab']; ?>
        <?php $solicitante = $c['TP_SOLICITANTE'] === 'U'
            ? ($c['CD_UNIDADE_SOL'] . ' - ' . ($c['NM_UNIDADE_SOL'] ?? '-'))
            : ($c['CD_CEN_CUSTO_SOL'] . ' - ' . ($c['NM_CEN_CUSTO'] ?? '-')); ?>
        <div class="pedido-card">
            <div class="pedido-head">
                SOLICITANTE: <?= htmlspecialchars($solicitante); ?>
                <div class="pedido-meta">
                    <span>Pedido: <?= (int)$c['CD_SOL_ALMOX']; ?></span>
                    <span>Data: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($c['DT_SOLICITACAO']))); ?></span>
                    <span>Status: <?= htmlspecialchars($c['STATUS']); ?></span>
                    <span>Tipo: <?= $c['TP_SOLICITANTE'] === 'U' ? 'Unidade' : 'Centro Custo'; ?></span>
                </div>
                <?php if (!empty($c['OBSERVACOES'])): ?>
                    <div style="margin-top:3px;font-weight:normal;">Observações: <?= nl2br(htmlspecialchars($c['OBSERVACOES'])); ?></div>
                <?php endif; ?>
            </div>

            <table class="pedido-table">
                <thead>
                    <tr>
                        <th>Cód.</th>
                        <th>Produto</th>
                        <th>Unid.</th>
                        <th>Qtd. Solicitada</th>
                        <th>Qtd. Atendida</th>
                        <th>Lote</th>
                        <th>Validade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedido['itens'] as $i): ?>
                        <tr>
                            <td><?= (int)$i['CD_PRODUTO']; ?></td>
                            <td><?= htmlspecialchars($i['NM_PRODUTO']); ?></td>
                            <td><?= htmlspecialchars($i['UNI_CON']); ?></td>
                            <td><?= htmlspecialchars(formatarQuantidadeInteira($i['QT_SOLICITADA'])); ?></td>
                            <td><?= htmlspecialchars(formatarQuantidadeInteira($i['QT_ATENDIDA'])); ?></td>
                            <td><?= htmlspecialchars((string)($i['IDENTIFICADOR_LOTE'] ?? 'SEM LOTE')); ?></td>
                            <td><?= $i['DT_VALIDADE'] ? date('d/m/Y', strtotime($i['DT_VALIDADE'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</div>
