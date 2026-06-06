<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';
verificaAcesso(['A', 'G', 'U', 'O']);

date_default_timezone_set('America/Sao_Paulo');

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'buscar_paciente') {
    header('Content-Type: application/json; charset=utf-8');
    $termo = trim($_GET['termo'] ?? '');

    if (mb_strlen($termo) < 3) {
        echo json_encode([]);
        exit;
    }

    $sqlPaciente = "SELECT CD_PACIENTE, NOME, CPF
                    FROM CAD_PAC
                    WHERE NOME LIKE :TERMO OR CAST(CD_PACIENTE AS CHAR) LIKE :TERMO
                    ORDER BY NOME ASC
                    LIMIT 50";
    $stmtPaciente = $pdo->prepare($sqlPaciente);
    $stmtPaciente->bindValue(':TERMO', '%' . $termo . '%');
    $stmtPaciente->execute();
    echo json_encode($stmtPaciente->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo 'Requisicao invalida.';
    exit;
}

$dtInicio = $_POST['DT_INICIO'] ?? '';
$dtFim = $_POST['DT_FIM'] ?? '';
$cdUnidade = trim($_POST['CD_UNIDADE'] ?? '');
$cdPaciente = trim($_POST['CD_PACIENTE'] ?? '');
$cdUsuario = $_SESSION['cd_usuario'];

if ($dtInicio === '' || $dtFim === '' || $cdUnidade === '') {
    echo "<div class='alert alert-warning m-2'>Informe período inicial, final e unidade.</div>";
    exit;
}

$sqlCheck = "SELECT 1 FROM USUARIO_UNIDADE WHERE CD_USUARIO = :CD_USUARIO AND CD_UNIDADE = :CD_UNIDADE";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->bindValue(':CD_USUARIO', $cdUsuario);
$stmtCheck->bindValue(':CD_UNIDADE', $cdUnidade);
$stmtCheck->execute();

if (!$stmtCheck->fetch()) {
    echo "<div class='alert alert-danger m-2'>Erro: Você não tem permissão para acessar esta unidade.</div>";
    exit;
}

$sql = "SELECT
            sa.CD_SOLICITACAO,
            sa.DT_SOLICITACAO,
            sa.OBSERVACOES,
            sa.STATUS,
            sa.CD_PACIENTE,
            sa.CD_UNIDADE,
            p.NOME AS NM_PACIENTE,
            u.DESCRICAO AS NM_UNIDADE,
            sp.CD_SAI_PRO,
            sp.DT_SAIDA,
            isp.CD_IT_SAI_PRO,
            isp.CD_ITEM_SOL_ACAMADO,
            isp.CD_PRODUTO,
            isp.CD_LOTE,
            isp.QUANTIDADE,
            isp.UNI_CON,
            isa.QT_SOLICITADA,
            isa.QT_ATENDIDA,
            pr.NOME AS NM_PRODUTO,
            l.IDENTIFICADOR_LOTE,
            l.DT_VALIDADE
        FROM SAI_PRO sp
        JOIN SOL_ACAMADO sa ON sa.CD_SOLICITACAO = sp.CD_SOLICITACAO
        JOIN IT_SAI_PRO isp ON isp.CD_SAI_PRO = sp.CD_SAI_PRO
        JOIN IT_SOL_ACAMADO isa ON isa.CD_ITEM = isp.CD_ITEM_SOL_ACAMADO
        JOIN CAD_PAC p ON p.CD_PACIENTE = sa.CD_PACIENTE
        JOIN UNIDADE u ON u.CD_UNIDADE = sa.CD_UNIDADE
        JOIN CAD_PRO pr ON pr.CD_PRODUTO = isp.CD_PRODUTO
        LEFT JOIN CAD_LOTE l ON l.CD_LOTE = isp.CD_LOTE
        WHERE sp.ACAMADO = 'S'
                    AND sa.CD_UNIDADE = :CD_UNIDADE
          AND sp.DT_SAIDA BETWEEN :DT_INICIO AND :DT_FIM";

$params = [
    ':CD_UNIDADE' => $cdUnidade,
    ':DT_INICIO' => $dtInicio . ' 00:00:00',
    ':DT_FIM' => $dtFim . ' 23:59:59'
];

if ($cdPaciente !== '') {
    $sql .= " AND sa.CD_PACIENTE = :CD_PACIENTE";
    $params[':CD_PACIENTE'] = $cdPaciente;
}

$sql .= " ORDER BY sp.DT_SAIDA DESC, sp.CD_SAI_PRO DESC, pr.NOME ASC";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "<div class='p-4 text-center text-muted'>Nenhuma saída para acamados encontrada para os filtros informados.</div>";
    exit;
}

$agrupado = [];
foreach ($rows as $row) {
    $id = $row['CD_SAI_PRO'];
    if (!isset($agrupado[$id])) {
        $agrupado[$id] = [
            'cabecalho' => [
                'CD_SAI_PRO' => $row['CD_SAI_PRO'],
                'DT_SAIDA' => $row['DT_SAIDA'],
                'CD_SOLICITACAO' => $row['CD_SOLICITACAO'],
                'DT_SOLICITACAO' => $row['DT_SOLICITACAO'],
                'OBSERVACOES' => $row['OBSERVACOES'],
                'STATUS' => $row['STATUS'],
                'CD_PACIENTE' => $row['CD_PACIENTE'],
                'NM_PACIENTE' => $row['NM_PACIENTE'],
                'CD_UNIDADE' => $row['CD_UNIDADE'],
                'NM_UNIDADE' => $row['NM_UNIDADE']
            ],
            'itens' => []
        ];
    }

    $agrupado[$id]['itens'][] = $row;
}

$unidadeDescricao = '';
if (!empty($rows[0]['NM_UNIDADE'])) {
    $unidadeDescricao = $rows[0]['NM_UNIDADE'];
}
?>

<style>
    .saida-acamado-wrap {
        font-family: Arial, sans-serif;
        font-size: 10px;
        color: #000;
    }
    .saida-acamado-topo {
        border: 1px solid #000;
        padding: 6px 8px;
        margin-bottom: 10px;
        background: #fff;
    }
    .saida-acamado-card {
        margin-bottom: 10px;
        page-break-inside: avoid;
        background: #fff;
    }
    .saida-acamado-head {
        border: 1px solid #000;
        padding: 5px 7px;
        font-weight: bold;
        margin-bottom: 4px;
    }
    .saida-acamado-meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-weight: normal;
        margin-top: 3px;
        flex-wrap: wrap;
    }
    .saida-acamado-obs {
        font-weight: normal;
        margin-top: 3px;
    }
    .saida-acamado-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }
    .saida-acamado-table th,
    .saida-acamado-table td {
        border: 1px solid #000;
        padding: 3px 4px;
        vertical-align: middle;
    }
    .saida-acamado-table th {
        text-align: left;
        background: #efefef;
    }
    .saida-acamado-col-codigo { width: 8%; }
    .saida-acamado-col-unidade { width: 8%; }
    .saida-acamado-col-qtd { width: 10%; text-align: center; }
    .saida-acamado-col-lote { width: 18%; }
    .saida-acamado-rodape {
        margin-top: 14px;
        text-align: right;
    }
    @media print {
        .saida-acamado-wrap {
            font-size: 10px;
        }
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
    }
</style>

<div class="saida-acamado-wrap">
    <div class="saida-acamado-topo">
        <strong>Período:</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($dtInicio)), ENT_QUOTES, 'UTF-8'); ?> até <?= htmlspecialchars(date('d/m/Y', strtotime($dtFim)), ENT_QUOTES, 'UTF-8'); ?>
        <strong> | Unidade:</strong> <?= htmlspecialchars($cdUnidade . ' - ' . $unidadeDescricao, ENT_QUOTES, 'UTF-8'); ?>
        <?php if ($cdPaciente !== '' && !empty($rows[0]['NM_PACIENTE'])): ?>
            <strong> | Paciente:</strong> <?= htmlspecialchars($cdPaciente . ' - ' . $rows[0]['NM_PACIENTE'], ENT_QUOTES, 'UTF-8'); ?>
        <?php endif; ?>
    </div>

    <?php foreach ($agrupado as $saida): ?>
        <?php $c = $saida['cabecalho']; ?>
        <div class="saida-acamado-card">
            <div class="saida-acamado-head">
                PACIENTE: <?= htmlspecialchars($c['NM_PACIENTE'], ENT_QUOTES, 'UTF-8'); ?>
                <div class="saida-acamado-meta">
                    <span>Saída: <?= (int)$c['CD_SAI_PRO']; ?></span>
                    <span>Pedido: <?= (int)$c['CD_SOLICITACAO']; ?></span>
                    <span>Data Saída: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($c['DT_SAIDA'])), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>Data Pedido: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($c['DT_SOLICITACAO'])), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span>Unidade: <?= htmlspecialchars($c['CD_UNIDADE'] . ' - ' . $c['NM_UNIDADE'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <?php if (!empty($c['OBSERVACOES'])): ?>
                    <div class="saida-acamado-obs">Observações: <?= nl2br(htmlspecialchars($c['OBSERVACOES'], ENT_QUOTES, 'UTF-8')); ?></div>
                <?php endif; ?>
            </div>

            <table class="saida-acamado-table">
                <thead>
                    <tr>
                        <th class="saida-acamado-col-codigo">Cód.</th>
                        <th>Item</th>
                        <th class="saida-acamado-col-unidade">Unid.</th>
                        <th class="saida-acamado-col-qtd">Qtd. Solicitada</th>
                        <th class="saida-acamado-col-qtd">Qtd. Atendida</th>
                        <th class="saida-acamado-col-qtd">Qtd. Dispensada</th>
                        <th class="saida-acamado-col-lote">Lote</th>
                        <th class="saida-acamado-col-lote">Validade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($saida['itens'] as $item): ?>
                        <tr>
                            <td><?= (int)$item['CD_PRODUTO']; ?></td>
                            <td><?= htmlspecialchars($item['NM_PRODUTO'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= htmlspecialchars($item['UNI_CON'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="saida-acamado-col-qtd"><?= number_format((float)$item['QT_SOLICITADA'], 0, ',', '.'); ?></td>
                            <td class="saida-acamado-col-qtd"><?= number_format((float)$item['QT_ATENDIDA'], 0, ',', '.'); ?></td>
                            <td class="saida-acamado-col-qtd"><?= number_format((float)$item['QUANTIDADE'], 0, ',', '.'); ?></td>
                            <td><?= htmlspecialchars((string)($item['IDENTIFICADOR_LOTE'] ?? 'SEM LOTE'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= $item['DT_VALIDADE'] ? date('d/m/Y', strtotime($item['DT_VALIDADE'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>

    <div class="saida-acamado-rodape">
        Impresso em: <?= date('d/m/Y H:i:s'); ?>
    </div>
</div>