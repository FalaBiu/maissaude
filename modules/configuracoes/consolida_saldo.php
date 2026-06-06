<?php
session_start();
require_once '../../config/db.php';

date_default_timezone_set('America/Sao_Paulo');

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'error' => 'Sessao expirada']);
    exit();
}

$action = $_GET['action'] ?? '';
$acao = $_POST['acao'] ?? '';

function garantirTabelaLog(PDO $pdo): void
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'LOG_CONSOLIDACAO_SALDO'");
    $stmt->execute();
    $existe = (int)$stmt->fetchColumn() > 0;

    if (!$existe) {
        throw new Exception('Tabela LOG_CONSOLIDACAO_SALDO nao encontrada. Solicite ao DBA a criacao da tabela para habilitar o historico de consolidacoes.');
    }
}

function executarConsolidacao(PDO $pdo, int $cdUnidade, int $cdUsuario): void
{
    try {
        $stmt = $pdo->prepare('CALL p_consolida_saldo(?, ?)');
        $stmt->execute([$cdUnidade, $cdUsuario]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare('CALL p_consolida_saldo(?)');
        $stmt->execute([$cdUnidade]);
    }

    while ($stmt->nextRowset()) {
    }
    $stmt->closeCursor();
}

function listarHistorico(PDO $pdo): array
{
    $sql = "SELECT l.CD_LOG_CONSOLIDACAO, l.CD_UNIDADE,
                   CASE WHEN l.CD_UNIDADE = 0 THEN 'GERAL' ELSE COALESCE(u.DESCRICAO, CONCAT('Unidade ', l.CD_UNIDADE)) END AS NM_UNIDADE,
                   l.CD_USUARIO,
                   l.DT_CONSOLIDACAO, l.DT_SNAPSHOT, l.QT_REGISTROS_SNAPSHOT
            FROM LOG_CONSOLIDACAO_SALDO l
            LEFT JOIN UNIDADE u ON u.CD_UNIDADE = l.CD_UNIDADE";
    $sql .= ' ORDER BY l.DT_CONSOLIDACAO DESC LIMIT 30';

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

try {
    garantirTabelaLog($pdo);

    if ($action === 'historico') {
        $historico = listarHistorico($pdo);
        $ultima = $historico[0] ?? null;
        echo json_encode(['success' => true, 'data' => $historico, 'ultima' => $ultima]);
        exit();
    }

    if ($acao === 'consolidar') {
        $cdUsuario = (int)($_SESSION['cd_usuario'] ?? 0);

        if ($cdUsuario <= 0) {
            throw new Exception('Usuario da sessao invalido');
        }

        $stmtUnidades = $pdo->query('SELECT CD_UNIDADE FROM UNIDADE ORDER BY CD_UNIDADE');
        $unidades = $stmtUnidades->fetchAll(PDO::FETCH_COLUMN);
        if (empty($unidades)) {
            throw new Exception('Nenhuma unidade encontrada para consolidacao');
        }

        $pdo->beginTransaction();

        foreach ($unidades as $cdUnidade) {
            executarConsolidacao($pdo, (int)$cdUnidade, $cdUsuario);
        }

        $stmtSnap = $pdo->query('SELECT MAX(DT_POSICAO) AS DT_SNAPSHOT FROM SALDO_EST');
        $dtSnapshot = $stmtSnap->fetchColumn();

        $qtSnapshot = 0;
        if ($dtSnapshot !== false && $dtSnapshot !== null) {
            $stmtQt = $pdo->prepare('SELECT COUNT(*) FROM SALDO_EST WHERE DT_POSICAO = ?');
            $stmtQt->execute([$dtSnapshot]);
            $qtSnapshot = (int)$stmtQt->fetchColumn();
        }

        $stmtLog = $pdo->prepare('INSERT INTO LOG_CONSOLIDACAO_SALDO (CD_UNIDADE, CD_USUARIO, DT_CONSOLIDACAO, DT_SNAPSHOT, QT_REGISTROS_SNAPSHOT)
                                  VALUES (?, ?, NOW(), ?, ?)');
        $stmtLog->execute([0, $cdUsuario, $dtSnapshot, $qtSnapshot]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Consolidacao geral executada com sucesso',
            'dt_snapshot' => $dtSnapshot,
            'qt_snapshot' => $qtSnapshot,
            'qt_unidades' => count($unidades)
        ]);
        exit();
    }

    echo json_encode(['success' => false, 'error' => 'Acao invalida']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
