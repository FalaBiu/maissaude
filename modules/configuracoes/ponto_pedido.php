<?php
session_start();
require_once '../../config/db.php'; 

date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['cd_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sessão expirada']);
    exit();
}

$action = $_GET['action'] ?? '';
$acao = $_POST['acao'] ?? '';

// --- PROCESSAMENTO GET (Buscas e Listagens) ---

if ($action === 'listar_unidades') {
    $stmt = $pdo->query("SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE ORDER BY DESCRICAO");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

// Busca por Nome (Usado em buscas textuais se necessário)
if ($action === 'buscar_produto') {
    $termo = $_GET['termo'] ?? '';
    $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 20");
    $stmt->execute(["%$termo%"]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

// NOVO: Busca por ID (Essencial para a Entrada Rápida via Código)
if ($action === 'buscar_produto_id') {
    $cd = $_GET['cd_produto'] ?? '';
    $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE CD_PRODUTO = ?");
    $stmt->execute([$cd]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($resultado ?: null);
    exit();
}

if ($action === 'listar_configuracao') {
    $unidade = $_GET['unidade'] ?? 0;
    $sql = "SELECT c.CD_PRODUTO, p.NOME, c.QUANTIDADE_MINIMA, c.QUANTIDADE_IDEAL 
            FROM CONFIG_EST_UNIDADE c
            JOIN CAD_PRO p ON c.CD_PRODUTO = p.CD_PRODUTO
            WHERE c.CD_UNIDADE = ?
            ORDER BY p.NOME";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$unidade]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

// --- PROCESSAMENTO POST (Gravação e Exclusão) ---

if ($acao === 'salvar_item') {
    try {
        $unidade = $_POST['unidade'];
        $produto = $_POST['produto'];
        $minimo  = $_POST['minimo'] ?: 0;
        $ideal   = $_POST['ideal'] ?: 0;

        // ON DUPLICATE KEY UPDATE: Se já existir para a unidade/produto, ele apenas atualiza
        $sql = "INSERT INTO CONFIG_EST_UNIDADE (CD_UNIDADE, CD_PRODUTO, QUANTIDADE_MINIMA, QUANTIDADE_IDEAL) 
                VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE QUANTIDADE_MINIMA = VALUES(QUANTIDADE_MINIMA), QUANTIDADE_IDEAL = VALUES(QUANTIDADE_IDEAL)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$unidade, $produto, $minimo, $ideal]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

if ($acao === 'excluir_item') {
    try {
        $unidade = $_POST['unidade'];
        $produto = $_POST['produto'];
        $stmt = $pdo->prepare("DELETE FROM CONFIG_EST_UNIDADE WHERE CD_UNIDADE = ? AND CD_PRODUTO = ?");
        $stmt->execute([$unidade, $produto]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}