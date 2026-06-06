<?php
session_start();
require_once '../../config/db.php';
date_default_timezone_set('America/Sao_Paulo');

$cd_usuario = $_SESSION['cd_usuario'] ?? null;
$cd_unidade_sessao = $_SESSION['cd_unidade'] ?? null;
$nivel_acesso = $_SESSION['nivel_acesso'] ?? '';

if (!$cd_usuario) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Sessão expirada.']);
    exit();
}

function podeVerTodasSolicitacoes($nivel) {
    return in_array($nivel, ['A', 'D'], true);
}

function validarSolicitante($pdo, $tp_solicitante, $cd_unidade_sol, $cd_cen_custo_sol) {
    if (!in_array($tp_solicitante, ['U', 'C'], true)) {
        throw new Exception('Tipo de solicitante inválido.');
    }

    if ($tp_solicitante === 'U') {
        if (empty($cd_unidade_sol) || !is_numeric($cd_unidade_sol)) {
            throw new Exception('Unidade solicitante é obrigatória.');
        }
        $stmt = $pdo->prepare("SELECT 1 FROM UNIDADE WHERE CD_UNIDADE = ?");
        $stmt->execute([(int)$cd_unidade_sol]);
        if (!$stmt->fetchColumn()) throw new Exception('Unidade solicitante não encontrada.');
        return [(int)$cd_unidade_sol, null];
    }

    if (empty($cd_cen_custo_sol) || !is_numeric($cd_cen_custo_sol)) {
        throw new Exception('Centro de custo solicitante é obrigatório.');
    }
    $stmt = $pdo->prepare("SELECT 1 FROM CEN_CUSTO WHERE CD_CEN_CUSTO = ?");
    $stmt->execute([(int)$cd_cen_custo_sol]);
    if (!$stmt->fetchColumn()) throw new Exception('Centro de custo não encontrado.');
    return [null, (int)$cd_cen_custo_sol];
}

function validarEstoqueDestino($pdo, $cd_estoque_dest) {
    if (empty($cd_estoque_dest) || !is_numeric($cd_estoque_dest)) {
        throw new Exception('Estoque destino é obrigatório.');
    }

    $stmt = $pdo->prepare("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ? AND MASTER = 'S'");
    $stmt->execute([(int)$cd_estoque_dest]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new Exception('Estoque destino inválido. Selecione um estoque master (Almoxarifado Central/CAF).');
    }
    return (int)$row['CD_UNIDADE'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar_solicitacao') {
        try {
            $itens = json_decode($_POST['itens'] ?? '[]', true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Exception('JSON de itens inválido.');
            if (empty($itens)) throw new Exception('A solicitação deve conter ao menos um item.');

            $tp_solicitante = $_POST['tp_solicitante'] ?? 'U';
            $cd_unidade_sol = $_POST['cd_unidade_sol'] ?? $cd_unidade_sessao;
            $cd_cen_custo_sol = $_POST['cd_cen_custo_sol'] ?? null;
            $cd_estoque_dest = $_POST['cd_estoque_dest'] ?? null;
            $observacoes = trim((string)($_POST['observacoes'] ?? '')) ?: null;
            [$cd_unidade_sol_ok, $cd_cen_custo_sol_ok] = validarSolicitante($pdo, $tp_solicitante, $cd_unidade_sol, $cd_cen_custo_sol);
            $cd_estoque_dest_ok = validarEstoqueDestino($pdo, $cd_estoque_dest);

            $dt = date('Y-m-d H:i:s');
            $pdo->beginTransaction();

            $stmtSol = $pdo->prepare("INSERT INTO SOL_ALMOX (TP_SOLICITANTE, CD_UNIDADE_SOL, CD_CEN_CUSTO_SOL, CD_ESTOQUE_DEST, CD_USUARIO, DT_SOLICITACAO, OBSERVACOES, STATUS) VALUES (?, ?, ?, ?, ?, ?, ?, 'SOLICITADO')");
            $stmtSol->execute([$tp_solicitante, $cd_unidade_sol_ok, $cd_cen_custo_sol_ok, $cd_estoque_dest_ok, $cd_usuario, $dt, $observacoes]);
            $cd_sol = $pdo->lastInsertId();

            $stmtProd = $pdo->prepare("SELECT CD_PRODUTO, UNI_CON FROM CAD_PRO WHERE CD_PRODUTO = ?");
            $stmtItem = $pdo->prepare("INSERT INTO IT_SOL_ALMOX (CD_SOL_ALMOX, CD_PRODUTO, UNI_CON, QT_SOLICITADA, QT_ATENDIDA, CD_USUARIO, DT_SOLICITACAO) VALUES (?, ?, ?, ?, 0, ?, ?)");

            foreach ($itens as $item) {
                $cd_produto = (int)($item['codigo'] ?? 0);
                $qt = (float)($item['quantidade'] ?? 0);
                if ($cd_produto <= 0 || $qt <= 0) throw new Exception('Item inválido na solicitação.');

                $stmtProd->execute([$cd_produto]);
                $prod = $stmtProd->fetch(PDO::FETCH_ASSOC);
                if (!$prod) throw new Exception("Produto {$cd_produto} não encontrado.");

                $stmtItem->execute([$cd_sol, $cd_produto, $prod['UNI_CON'] ?? 'UN', $qt, $cd_usuario, $dt]);
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'cd_solicitacao' => (int)$cd_sol]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit();
    }

    echo json_encode(['success' => false, 'error' => 'Ação POST inválida.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'novo_codigo') {
        $stmt = $pdo->query("SELECT IFNULL(MAX(CD_SOL_ALMOX),0)+1 AS NOVO FROM SOL_ALMOX");
        echo (int)$stmt->fetchColumn();
        exit();
    }

    if ($action === 'buscar_produto') {
        header('Content-Type: text/html; charset=utf-8');
        $nome = trim($_GET['nome_produto'] ?? '');
        $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON FROM CAD_PRO WHERE NOME LIKE ? ORDER BY NOME LIMIT 40");
        $stmt->execute(["%{$nome}%"]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $html = '';
        foreach ($rows as $p) {
            $nomeProduto = htmlspecialchars($p['NOME'], ENT_QUOTES, 'UTF-8');
            $html .= "<tr><td>{$p['CD_PRODUTO']}</td><td>{$p['NOME']}</td><td>{$p['UNI_CON']}</td><td class='text-center'><button type='button' class='btn btn-primary btn-sm btn-selecionar-modal btn-selecionar-produto' data-codigo='{$p['CD_PRODUTO']}' data-nome='{$nomeProduto}' data-unidade='{$p['UNI_CON']}'><span class='icone-selecao' aria-hidden='true'>&#10003;</span><span>Selecionar</span></button></td></tr>";
        }
        echo $html ?: "<tr><td colspan='4'>Nenhum produto encontrado.</td></tr>";
        exit();
    }

    if ($action === 'buscar_produto_por_codigo') {
        header('Content-Type: application/json; charset=utf-8');
        $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME, UNI_CON FROM CAD_PRO WHERE CD_PRODUTO = ?");
        $stmt->execute([(int)($_GET['cd_produto'] ?? 0)]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($prod ?: ['error' => 'Produto não encontrado.']);
        exit();
    }

    if ($action === 'buscar_unidade') {
        header('Content-Type: application/json; charset=utf-8');
        $termo = trim($_GET['nome_unidade'] ?? '');
        $stmt = $pdo->prepare("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE DESCRICAO LIKE ? ORDER BY DESCRICAO LIMIT 30");
        $stmt->execute(["%{$termo}%"]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    if ($action === 'buscar_centro_custo') {
        header('Content-Type: application/json; charset=utf-8');
        $termo = trim($_GET['nome_centro_custo'] ?? '');
        $stmt = $pdo->prepare("SELECT CD_CEN_CUSTO, DESCRICAO FROM CEN_CUSTO WHERE DESCRICAO LIKE ? AND ATIVO_SN = 'S' ORDER BY DESCRICAO LIMIT 30");
        $stmt->execute(["%{$termo}%"]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    if ($action === 'buscar_estoques_master') {
        header('Content-Type: application/json; charset=utf-8');
        $stmt = $pdo->query("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE MASTER = 'S' ORDER BY DESCRICAO");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit();
    }

    if ($action === 'listar_solicitacoes') {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $tipo = $_GET['tipoPesquisa'] ?? 'data';
            $where = [];
            $params = [];

            if (!podeVerTodasSolicitacoes($nivel_acesso)) {
                $where[] = 's.CD_USUARIO = ?';
                $params[] = $cd_usuario;
            }

            if ($tipo === 'data') {
                $di = $_GET['data_inicial'] ?? date('Y-m-01');
                $df = $_GET['data_final'] ?? date('Y-m-t');
                $where[] = 'DATE(s.DT_SOLICITACAO) BETWEEN ? AND ?';
                $params[] = $di;
                $params[] = $df;
            } else {
                $valor = trim($_GET['valorPesquisa'] ?? '');
                $where[] = '(u.DESCRICAO LIKE ? OR cc.DESCRICAO LIKE ?)';
                $params[] = "%{$valor}%";
                $params[] = "%{$valor}%";
            }

            $sql = "SELECT s.CD_SOL_ALMOX AS codigo,
                           DATE_FORMAT(s.DT_SOLICITACAO, '%d/%m/%Y') AS data_solicitacao,
                           s.STATUS AS status,
                           s.TP_SOLICITANTE,
                          s.CD_ESTOQUE_DEST,
                           u.DESCRICAO AS unidade_solicitante,
                          cc.DESCRICAO AS centro_custo_solicitante,
                          ue.DESCRICAO AS estoque_destino
                    FROM SOL_ALMOX s
                    LEFT JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE_SOL
                    LEFT JOIN CEN_CUSTO cc ON cc.CD_CEN_CUSTO = s.CD_CEN_CUSTO_SOL
                      LEFT JOIN UNIDADE ue ON ue.CD_UNIDADE = s.CD_ESTOQUE_DEST
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY s.CD_SOL_ALMOX DESC
                    LIMIT 200";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }

    if ($action === 'buscar_solicitacao') {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $cd_sol = (int)($_GET['cd_solicitacao'] ?? 0);
            if ($cd_sol <= 0) throw new Exception('Solicitação inválida.');

                $sql = "SELECT s.*, u.DESCRICAO AS nome_unidade_solicitante, cc.DESCRICAO AS nome_centro_custo, ue.DESCRICAO AS nome_estoque_destino
                    FROM SOL_ALMOX s
                    LEFT JOIN UNIDADE u ON u.CD_UNIDADE = s.CD_UNIDADE_SOL
                    LEFT JOIN CEN_CUSTO cc ON cc.CD_CEN_CUSTO = s.CD_CEN_CUSTO_SOL
                    LEFT JOIN UNIDADE ue ON ue.CD_UNIDADE = s.CD_ESTOQUE_DEST
                    WHERE s.CD_SOL_ALMOX = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$cd_sol]);
            $sol = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sol) throw new Exception('Solicitação não encontrada.');

            if (!podeVerTodasSolicitacoes($nivel_acesso) && (int)$sol['CD_USUARIO'] !== (int)$cd_usuario) {
                throw new Exception('Sem permissão para visualizar esta solicitação.');
            }

            $stmtItens = $pdo->prepare("SELECT i.*, p.NOME AS descricao_produto FROM IT_SOL_ALMOX i JOIN CAD_PRO p ON p.CD_PRODUTO = i.CD_PRODUTO WHERE i.CD_SOL_ALMOX = ? ORDER BY i.CD_ITEM_SOL_ALMOX");
            $stmtItens->execute([$cd_sol]);

            echo json_encode(['solicitacao' => $sol, 'itens' => $stmtItens->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit();
    }

    echo json_encode(['success' => false, 'error' => 'Ação GET inválida.']);
    exit();
}

echo json_encode(['success' => false, 'error' => 'Método inválido.']);
exit();
?>