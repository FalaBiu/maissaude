<?php
require_once '../../config/verifica_acesso.php';
require_once '../../config/db.php'; 
verificaAcesso(['A', 'G', 'U', 'O']);

$dt_inicio  = $_POST['DT_INICIO'];
$dt_fim     = $_POST['DT_FIM'];
$unidade    = $_POST['CD_UNIDADE'];
$tipo       = $_POST['TP_MOVIMENTACAO'];
$cd_produto = $_POST['CD_PRODUTO'] ?? '';
$cd_usuario = $_SESSION['cd_usuario'];

// 1. Validação de Segurança: O usuário tem acesso a essa unidade?
$sql_check = "SELECT 1 FROM USUARIO_UNIDADE WHERE CD_USUARIO = :CD_USUARIO AND CD_UNIDADE = :CD_UNIDADE";
$stmt_check = $pdo->prepare($sql_check);
$stmt_check->bindValue(':CD_USUARIO', $cd_usuario);
$stmt_check->bindValue(':CD_UNIDADE', $unidade);
$stmt_check->execute();

if (!$stmt_check->fetch()) {
    echo "<div class='alert alert-danger m-2'>Erro: Você não tem permissão para acessar esta unidade.</div>";
    exit;
}

// 2. Construção da Query
$sql = "SELECT M.DT_MOVIMENTO, 
               P.NOME AS NM_PRODUTO, 
               M.TP_MOVIMENTO, 
               M.QUANTIDADE, 
               U.DESCRICAO AS DS_UNIDADE,
               USR.NOME AS NM_USUARIO,
               M.SN_TRANSFERENCIA,
               CASE
                   WHEN M.TABELA_REF = 'IT_SAI_PRO' THEN
                       CASE
                           WHEN SP.TP_SAIDA = 'P' THEN CONCAT('PACIENTE: ', COALESCE(CP.NOME, 'N/A'))
                           WHEN SP.TP_SAIDA = 'C' THEN 'CONSUMO INTERNO'
                           ELSE 'SAIDA'
                       END
                   WHEN M.TABELA_REF = 'IT_TRANS_PRO' THEN
                       CASE
                           WHEN TP.CD_UNIDADE_ORIGEM = M.CD_UNIDADE THEN CONCAT('UNIDADE: ', COALESCE(UDEST.DESCRICAO, 'N/A'))
                           WHEN TP.CD_UNIDADE_DESTINO = M.CD_UNIDADE THEN CONCAT('TRANSFERIDO DE: ', COALESCE(UORIG.DESCRICAO, 'N/A'))
                           ELSE CONCAT('UNIDADE: ', COALESCE(UDEST.DESCRICAO, UORIG.DESCRICAO, 'N/A'))
                       END
                   WHEN M.TABELA_REF = 'IT_ENT_PRO' THEN 'ENTRADA EM ESTOQUE'
                   ELSE '-'
               END AS DS_DESTINO
        FROM MOV_EST M
        JOIN CAD_PRO P ON M.CD_PRODUTO = P.CD_PRODUTO
        JOIN UNIDADE U ON M.CD_UNIDADE = U.CD_UNIDADE
        LEFT JOIN USUARIOS USR ON M.CD_USUARIO = USR.CD_USUARIO
        LEFT JOIN IT_SAI_PRO ITS ON M.TABELA_REF = 'IT_SAI_PRO' AND ITS.CD_IT_SAI_PRO = M.CD_ITEM_REF
        LEFT JOIN SAI_PRO SP ON ITS.CD_SAI_PRO = SP.CD_SAI_PRO
        LEFT JOIN CAD_PAC CP ON SP.CD_PACIENTE = CP.CD_PACIENTE
        LEFT JOIN IT_TRANS_PRO ITP ON M.TABELA_REF = 'IT_TRANS_PRO' AND ITP.CD_IT_TRANS_PRO = M.CD_ITEM_REF
        LEFT JOIN TRANS_PRO TP ON ITP.CD_TRANS_PRO = TP.CD_TRANS_PRO
        LEFT JOIN UNIDADE UDEST ON TP.CD_UNIDADE_DESTINO = UDEST.CD_UNIDADE
        LEFT JOIN UNIDADE UORIG ON TP.CD_UNIDADE_ORIGEM = UORIG.CD_UNIDADE
        LEFT JOIN IT_ENT_PRO ITE ON M.TABELA_REF = 'IT_ENT_PRO' AND ITE.CD_IT_ENT_PRO = M.CD_ITEM_REF
        WHERE M.CD_UNIDADE = :CD_UNIDADE 
        AND M.DT_MOVIMENTO BETWEEN :DT_INICIO AND :DT_FIM";

if ($tipo !== 'T') {
    $sql .= " AND M.TP_MOVIMENTO = :TP_MOVIMENTO";
}

if (!empty($cd_produto)) {
    $sql .= " AND M.CD_PRODUTO = :CD_PRODUTO";
}

$sql .= " ORDER BY M.DT_MOVIMENTO DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':CD_UNIDADE', $unidade);
$stmt->bindValue(':DT_INICIO', $dt_inicio . ' 00:00:00');
$stmt->bindValue(':DT_FIM', $dt_fim . ' 23:59:59');

if ($tipo !== 'T') {
    $stmt->bindValue(':TP_MOVIMENTO', $tipo);
}

if (!empty($cd_produto)) {
    $stmt->bindValue(':CD_PRODUTO', $cd_produto);
}

$stmt->execute();
$dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$dados) {
    echo "<div class='p-4 text-center text-muted'>Nenhuma movimentação encontrada para o período/filtros selecionados.</div>";
    exit;
}
?>

<table class="table table-sm table-hover table-bordered mb-0">
    <thead class="thead-dark">
        <tr>
            <th>Data</th>
            <th>Produto</th>
            <th class="text-center">Tipo</th>
            <th class="text-right">Qtd</th>
            <th>Origem</th>
            <th>Usuario</th>
            <th>Destino</th>
            <th class="text-center">Transf?</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $formatarNomeCurto = static function (?string $nomeCompleto): string {
            $nomeCompleto = trim((string)$nomeCompleto);
            if ($nomeCompleto === '') {
                return '-';
            }

            $partes = preg_split('/\s+/u', $nomeCompleto, -1, PREG_SPLIT_NO_EMPTY);
            if (empty($partes)) {
                return '-';
            }

            return isset($partes[1]) ? ($partes[0] . ' ' . $partes[1]) : $partes[0];
        };

        $mapa_tipos = [
            'E' => ['txt' => 'ENTRADA', 'css' => 'badge-E'],
            'S' => ['txt' => 'SAÍDA',   'css' => 'badge-S'],
            'D' => ['txt' => 'DEVOL.',  'css' => 'badge-D'],
            'T' => ['txt' => 'TRANSF.', 'css' => 'badge-T']
        ];

        foreach ($dados as $row): 
            $tp = $mapa_tipos[$row['TP_MOVIMENTO']] ?? ['txt' => $row['TP_MOVIMENTO'], 'css' => 'badge-secondary'];
        ?>
        <tr>
            <td class="small align-middle"><?= date('d/m/Y H:i', strtotime($row['DT_MOVIMENTO'])) ?></td>
            <td class="align-middle"><?= htmlspecialchars($row['NM_PRODUTO']) ?></td>
            <td class="text-center align-middle">
                <span class="badge <?= $tp['css'] ?> shadow-sm" style="width: 75px;"><?= $tp['txt'] ?></span>
            </td>
            <td class="text-right font-weight-bold align-middle"><?= number_format($row['QUANTIDADE'], 0, ',', '.') ?></td>
            <td class="small text-muted align-middle"><?= htmlspecialchars($row['DS_UNIDADE']) ?></td>
            <td class="small align-middle"><?= htmlspecialchars($formatarNomeCurto($row['NM_USUARIO'])) ?></td>
            <td class="small align-middle"><?= htmlspecialchars($row['DS_DESTINO']) ?></td>
            <td class="text-center align-middle">
                <?= $row['SN_TRANSFERENCIA'] == 'S' ? '<i class="fas fa-check text-success"></i>' : '<span class="text-muted">-</span>' ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>