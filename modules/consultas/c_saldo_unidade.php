<?php
ob_start();
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

function debug_log($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, '../../logs/debug.log');
}

if (!isset($_SESSION['cd_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sessão expirada']);
    exit();
}

$cd_usuario = $_SESSION['cd_usuario'];
$action = $_GET['action'] ?? '';

ob_clean();
header('Content-Type: application/json');

try {
    if ($action === 'listar_unidades') {
        $stmt = $pdo->prepare("SELECT u.CD_UNIDADE, u.DESCRICAO 
                               FROM UNIDADE u 
                               JOIN USUARIO_UNIDADE uu ON u.CD_UNIDADE = uu.CD_UNIDADE 
                               WHERE uu.CD_USUARIO = ?");
        $stmt->execute([$cd_usuario]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    if ($action === 'buscar_produto') {
        $termo = $_GET['termo'] ?? '';
        $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 50");
        $stmt->execute(["%$termo%"]);
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);
        debug_log("BUSCA PRODUTO - Termo: $termo | Resultados encontrados: " . count($resultado));
        echo json_encode($resultado);
        exit();
    }

    if ($action === 'consultar_saldo') {
        $unidade      = (int)($_GET['unidade'] ?? 0);
        $paciente     = $_GET['paciente'] ?? 'N';
        $consumo      = $_GET['consumo']  ?? 'N';
        $sn_ubs       = $_GET['sn_ubs'] ?? 'N';
        $lote_val     = $_GET['lote_val'] ?? '';
        $zerado       = $_GET['zerado'] ?? '';
        $abaixo_ideal = $_GET['abaixo_ideal'] ?? 'N';
        $cd_produto   = $_GET['cd_produto'] ?? '';

        debug_log("CONSULTA SALDO TOTAL - Unidade: $unidade");

        // SQL REVISADO: Agrupamento por produto e soma de saldos de todos os lotes
        $sql = "SELECT 
                    p.CD_PRODUTO,
                    p.NOME AS PRODUTO,
                    p.SN_LOTE_VAL AS CONTROLA_LOTE,
                    IFNULL(cfg.QUANTIDADE_MINIMA, 0) AS QT_MINIMA,
                    IFNULL(cfg.QUANTIDADE_IDEAL, 0) AS QT_IDEAL,
                    -- Calculamos o saldo total somando a movimentação de todos os lotes do produto na unidade
                    (SELECT IFNULL(SUM(m.QUANTIDADE * CASE WHEN m.TP_MOVIMENTO = 'E' THEN 1 ELSE -1 END), 0)
                     FROM MOV_EST m 
                     WHERE m.CD_PRODUTO = p.CD_PRODUTO 
                     AND m.CD_UNIDADE = :UNID_FUNC) AS SALDO
                FROM CAD_PRO p
                LEFT JOIN CONFIG_EST_UNIDADE cfg ON p.CD_PRODUTO = cfg.CD_PRODUTO AND cfg.CD_UNIDADE = :UNID_CFG
                WHERE 1=1";

        // Filtros de Tipo
        $condicoes = [];
        if ($paciente === 'S') $condicoes[] = "p.SN_PACIENTE = 'S'";
        if ($consumo === 'S')  $condicoes[] = "p.SN_CONSUMO = 'S'";
        if ($sn_ubs === 'S')   $condicoes[] = "p.SN_UBS = 'S'";
        if (count($condicoes) > 0) {
            $sql .= " AND (" . implode(" OR ", $condicoes) . ")";
        }

        if ($lote_val !== '') {
            $sql .= " AND p.SN_LOTE_VAL = :LOTE_VAL";
        }
        
        if ($cd_produto !== '') {
            $sql .= " AND p.CD_PRODUTO = :CD_PRODUTO";
        }

        // Agrupamento para garantir linha única por produto
        $sql .= " GROUP BY p.CD_PRODUTO, p.NOME, p.SN_LOTE_VAL, cfg.QUANTIDADE_MINIMA, cfg.QUANTIDADE_IDEAL";
        
        $having_condicoes = [];
        if ($abaixo_ideal === 'S') {
            $having_condicoes[] = "SALDO < QT_IDEAL";
        }
        if ($zerado === 'N') {
            $having_condicoes[] = "SALDO > 0";
        } elseif ($zerado === 'S') {
            $having_condicoes[] = "SALDO = 0";
        }
        
        if (count($having_condicoes) > 0) {
            $sql .= " HAVING " . implode(" AND ", $having_condicoes);
        }
        $sql .= " ORDER BY p.NOME ASC";

        $stmt = $pdo->prepare($sql);
        
        // Bind dos parâmetros
        $stmt->bindValue(':UNID_FUNC', $unidade, PDO::PARAM_INT);
        $stmt->bindValue(':UNID_CFG', $unidade, PDO::PARAM_INT);
        if ($lote_val !== '') {
            $stmt->bindValue(':LOTE_VAL', $lote_val, PDO::PARAM_STR);
        }
        if ($cd_produto !== '') {
            $stmt->bindValue(':CD_PRODUTO', $cd_produto, PDO::PARAM_INT);
        }

        $stmt->execute();
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Busca nome da unidade para o frontend
        $stmtU = $pdo->prepare("SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?");
        $stmtU->execute([$unidade]);
        $nomeUnidade = $stmtU->fetchColumn() ?: "Unidade $unidade";

        foreach ($resultados as &$r) { 
            $r['NOME_UNIDADE'] = $nomeUnidade; 
            $r['LOTE'] = 'TOTALIZADO'; // Informativo para o front
            $r['VALIDADE'] = '---';    // Informativo para o front
        }

        echo json_encode($resultados);
        exit();
    }
} catch (Exception $e) {
    debug_log("ERRO CRÍTICO SALDO: " . $e->getMessage());
    echo json_encode(['error' => $e->getMessage()]);
    exit();
}