<?php
session_start();
require_once '../../config/db.php';

// Fuso horário
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['cd_usuario'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Sessão expirada']);
    exit();
}

$action = $_GET['action'] ?? '';
$acao = $_POST['acao'] ?? '';

// --- PROCESSAMENTO GET ---

// 1. Busca para o Modal (Retorna HTML)
if ($action === 'buscar_produto') {
    $nome = $_GET['nome'] ?? '';
    $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE NOME LIKE ? LIMIT 20");
    $stmt->execute(["%$nome%"]);
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($produtos) {
        foreach ($produtos as $p) {
            echo "<tr>
                    <td><input type='radio' name='produtoSelecionado' value='{$p['CD_PRODUTO']}' data-nome='{$p['NOME']}'></td>
                    <td>{$p['CD_PRODUTO']}</td>
                    <td>{$p['NOME']}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='3'>Nenhum produto encontrado</td></tr>";
    }
    exit();
}

// 2. Busca por Código (Retorna JSON)
if ($action === 'buscar_produto_por_codigo') {
    $cd = $_GET['cd_produto'] ?? '';
    $stmt = $pdo->prepare("SELECT CD_PRODUTO, NOME FROM CAD_PRO WHERE CD_PRODUTO = ?");
    $stmt->execute([$cd]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($res ?: ['error' => 'Produto não encontrado']);
    exit();
}

// 3. Listar Lotes do Produto (Retorna JSON)
if ($action === 'listar_lotes') {
    $cd_p = $_GET['cd_produto'] ?? '';
    $sql = "SELECT l.CD_LOTE, l.IDENTIFICADOR_LOTE, l.DT_VALIDADE, f.NOME as NOME_FORNECEDOR 
            FROM CAD_LOTE l
            JOIN CAD_FORNECEDOR f ON l.CD_FORNECEDOR = f.CD_FORNECEDOR
            WHERE l.CD_PRODUTO = ?
            ORDER BY l.DT_VALIDADE DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_p]);
    header('Content-Type: application/json');
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit();
}

// --- PROCESSAMENTO POST ---

// 4. Salvar Edição do Lote
if ($acao === 'editar_lote') {
    try {
        $cd_lote = $_POST['cd_lote'];
        $identificador = $_POST['identificador_lote'];
        $validade = $_POST['dt_validade'];

        $stmt = $pdo->prepare("UPDATE CAD_LOTE SET IDENTIFICADOR_LOTE = ?, DT_VALIDADE = ? WHERE CD_LOTE = ?");
        $stmt->execute([$identificador, $validade, $cd_lote]);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Lote atualizado com sucesso!']);
    } catch (Exception $e) {
        header('Content-Type: application/json');
        $msg = ($e->getCode() == '23000') ? "Erro: Esse nome de lote já existe para este fornecedor." : $e->getMessage();
        echo json_encode(['success' => false, 'error' => $msg]);
    }
    exit();
}