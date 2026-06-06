<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php';
verificaAcesso(['A', 'G', 'U', 'O']);

date_default_timezone_set('America/Sao_Paulo');

function mapTipoEntrada($tipo) {
    switch ($tipo) {
        case 'F': return 'FISCAL (NOTA)';
        case 'A': return 'AJUSTE';
        case 'E': return 'EMPRESTIMO';
        case 'D': return 'DOACAO';
        default: return 'NAO INFORMADO';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'buscar_fornecedor') {
    header('Content-Type: application/json; charset=utf-8');
    $termo = trim($_GET['termo'] ?? '');

    if (mb_strlen($termo) < 2) {
        echo json_encode([]);
        exit;
    }

    $sqlForn = "SELECT CD_FORNECEDOR, NOME, CNPJ
                FROM CAD_FORNECEDOR
                WHERE NOME LIKE :TERMO OR CAST(CD_FORNECEDOR AS CHAR) LIKE :TERMO
                ORDER BY NOME ASC
                LIMIT 50";
    $stmtForn = $pdo->prepare($sqlForn);
    $stmtForn->bindValue(':TERMO', '%' . $termo . '%');
    $stmtForn->execute();
    echo json_encode($stmtForn->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo "Requisicao invalida.";
    exit;
}

$dtInicio = $_POST['DT_INICIO'] ?? '';
$dtFim = $_POST['DT_FIM'] ?? '';
$tpEntrada = $_POST['TP_ENTRADA'] ?? '';
$cdFornecedor = trim($_POST['CD_FORNECEDOR'] ?? '');

if ($dtInicio === '' || $dtFim === '') {
    echo "<div class='alert alert-warning m-2'>Informe periodo inicial e final.</div>";
    exit;
}

$sql = "SELECT
            EP.CD_ENT_PRO,
            EP.DT_ENTRADA,
            EP.TP_ENTRADA,
            EP.NR_DOCUMENTO,
            EP.CD_FORNECEDOR,
            EP.OBSERVACAO,
            U.DESCRICAO AS NM_UNIDADE,
            CF.NOME AS NM_FORNECEDOR,
            IEP.CD_IT_ENT_PRO,
            IEP.CD_PRODUTO,
            CP.NOME AS NM_PRODUTO,
            IEP.UNI_CON,
            IEP.QUANTIDADE,
            IEP.VL_UNITARIO,
            (IEP.QUANTIDADE * IEP.VL_UNITARIO) AS VL_TOTAL_ITEM,
            CL.IDENTIFICADOR_LOTE,
            CL.DT_VALIDADE
        FROM ENT_PRO EP
        JOIN IT_ENT_PRO IEP ON IEP.CD_ENT_PRO = EP.CD_ENT_PRO
        LEFT JOIN CAD_PRO CP ON CP.CD_PRODUTO = IEP.CD_PRODUTO
        LEFT JOIN CAD_FORNECEDOR CF ON CF.CD_FORNECEDOR = EP.CD_FORNECEDOR
        LEFT JOIN UNIDADE U ON U.CD_UNIDADE = EP.CD_UNIDADE
        LEFT JOIN CAD_LOTE CL ON CL.CD_LOTE = IEP.CD_LOTE
        WHERE EP.DT_ENTRADA BETWEEN :DT_INICIO AND :DT_FIM";

$params = [
    ':DT_INICIO' => $dtInicio . ' 00:00:00',
    ':DT_FIM' => $dtFim . ' 23:59:59'
];

if ($tpEntrada !== '') {
    $sql .= " AND EP.TP_ENTRADA = :TP_ENTRADA";
    $params[':TP_ENTRADA'] = $tpEntrada;
}

if ($cdFornecedor !== '') {
    $sql .= " AND EP.CD_FORNECEDOR = :CD_FORNECEDOR";
    $params[':CD_FORNECEDOR'] = $cdFornecedor;
}

$sql .= " ORDER BY EP.DT_ENTRADA DESC, EP.CD_ENT_PRO DESC, IEP.CD_IT_ENT_PRO ASC";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "<div class='p-4 text-center text-muted'>Nenhuma entrada encontrada para os filtros informados.</div>";
    exit;
}

$agrupado = [];
foreach ($rows as $r) {
    $id = $r['CD_ENT_PRO'];
    if (!isset($agrupado[$id])) {
        $agrupado[$id] = [
            'cabecalho' => [
                'CD_ENT_PRO' => $r['CD_ENT_PRO'],
                'DT_ENTRADA' => $r['DT_ENTRADA'],
                'TP_ENTRADA' => $r['TP_ENTRADA'],
                'NR_DOCUMENTO' => $r['NR_DOCUMENTO'],
                'CD_FORNECEDOR' => $r['CD_FORNECEDOR'],
                'NM_FORNECEDOR' => $r['NM_FORNECEDOR'],
                'NM_UNIDADE' => $r['NM_UNIDADE'],
                'OBSERVACAO' => $r['OBSERVACAO']
            ],
            'itens' => [],
            'VL_TOTAL_ENTRADA' => 0
        ];
    }

    $agrupado[$id]['itens'][] = $r;
    $agrupado[$id]['VL_TOTAL_ENTRADA'] += (float)$r['VL_TOTAL_ITEM'];
}
?>

<style>
    .entrada-head-line {
        font-size: 10pt;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .entrada-head-line strong {
        margin-right: 2px;
    }
    .entrada-head-line .sep {
        color: #666;
        margin: 0 8px;
    }
    .table-entrada-itens thead th,
    .table-entrada-itens tbody td {
        font-size: 10pt;
    }
    @media print {
        .entrada-head-line {
            font-size: 10pt;
            line-height: 1.25;
            white-space: normal;
            overflow: visible;
            text-overflow: clip;
        }
        .table-entrada-itens thead th,
        .table-entrada-itens tbody td {
            font-size: 10pt;
        }
        .entrada-head-line .sep {
            margin: 0 6px;
        }
    }
</style>

<?php foreach ($agrupado as $entrada): ?>
    <?php
        $c = $entrada['cabecalho'];
        $doc = $c['NR_DOCUMENTO'] !== null && $c['NR_DOCUMENTO'] !== '' ? $c['NR_DOCUMENTO'] : 'SEM DOCUMENTO';
        $fornCd = $c['CD_FORNECEDOR'] !== null && $c['CD_FORNECEDOR'] !== '' ? $c['CD_FORNECEDOR'] : '-';
        $fornNm = $c['NM_FORNECEDOR'] !== null && $c['NM_FORNECEDOR'] !== '' ? $c['NM_FORNECEDOR'] : 'SEM FORNECEDOR';
        $obs = $c['OBSERVACAO'] !== null && $c['OBSERVACAO'] !== '' ? $c['OBSERVACAO'] : '-';
        $tpDesc = mapTipoEntrada($c['TP_ENTRADA']);
    ?>
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-light py-2">
            <div class="entrada-head-line">
                <strong>Entrada:</strong> <?= (int)$c['CD_ENT_PRO'] ?>
                <span class="sep">|</span>
                <strong>Data:</strong> <?= date('d/m/Y H:i', strtotime($c['DT_ENTRADA'])) ?>
                <span class="sep">|</span>
                <strong>Tipo:</strong> <?= htmlspecialchars($tpDesc, ENT_QUOTES, 'UTF-8') ?>
                <span class="sep">|</span>
                <strong>Documento:</strong> <?= htmlspecialchars($doc, ENT_QUOTES, 'UTF-8') ?>
                <span class="sep">|</span>
                <strong>Fornecedor:</strong> <?= htmlspecialchars($fornCd . ' - ' . $fornNm, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="entrada-head-line mt-1">
                <strong>Unidade:</strong> <?= htmlspecialchars((string)$c['NM_UNIDADE'], ENT_QUOTES, 'UTF-8') ?>
                <span class="sep">|</span>
                <strong>Observacao:</strong> <?= htmlspecialchars($obs, ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover mb-0 table-entrada-itens">
                    <thead class="thead-dark">
                        <tr>
                            <th>Item</th>
                            <th>Cod. Produto</th>
                            <th>Produto</th>
                            <th>Unid.</th>
                            <th>Lote</th>
                            <th>Validade</th>
                            <th class="text-right">Quantidade</th>
                            <th class="text-right">Vl. Unitario</th>
                            <th class="text-right">Vl. Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entrada['itens'] as $it): ?>
                            <tr>
                                <td><?= (int)$it['CD_IT_ENT_PRO'] ?></td>
                                <td><?= (int)$it['CD_PRODUTO'] ?></td>
                                <td><?= htmlspecialchars((string)$it['NM_PRODUTO'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)$it['UNI_CON'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string)($it['IDENTIFICADOR_LOTE'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $it['DT_VALIDADE'] ? date('d/m/Y', strtotime($it['DT_VALIDADE'])) : '-' ?></td>
                                <td class="text-right"><?= number_format((float)$it['QUANTIDADE'], 0, ',', '.') ?></td>
                                <td class="text-right">R$ <?= number_format((float)$it['VL_UNITARIO'], 4, ',', '.') ?></td>
                                <td class="text-right">R$ <?= number_format((float)$it['VL_TOTAL_ITEM'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer text-right py-2">
            <strong>Total da Entrada:</strong>
            <span class="text-primary">R$ <?= number_format((float)$entrada['VL_TOTAL_ENTRADA'], 2, ',', '.') ?></span>
        </div>
    </div>
<?php endforeach; ?>
