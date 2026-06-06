<?php
session_start();
require_once '../../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['cd_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado.']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'buscar' && isset($_GET['cd_cen_custo'])) {
            $stmt = $pdo->prepare("SELECT CD_CEN_CUSTO, DESCRICAO, ATIVO_SN FROM CEN_CUSTO WHERE CD_CEN_CUSTO = ?");
            $stmt->execute([$_GET['cd_cen_custo']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($result ?: ['error' => 'Centro de custo não encontrado.']);
        }

        elseif ($action === 'buscar_lista' && isset($_GET['descricao'])) {
            $stmt = $pdo->prepare("SELECT CD_CEN_CUSTO, DESCRICAO, ATIVO_SN FROM CEN_CUSTO WHERE DESCRICAO LIKE ? ORDER BY CD_CEN_CUSTO LIMIT 20");
            $stmt->execute(['%' . trim($_GET['descricao']) . '%']);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($results);
        }

        elseif ($action === 'listar_paginado') {
            $pagina = isset($_GET['pagina']) ? (int) $_GET['pagina'] : 1;
            $pagina = max(1, $pagina);
            $limite = 20;
            $offset = ($pagina - 1) * $limite;

            $descricao = trim($_GET['descricao'] ?? '');
            $temFiltro = $descricao !== '';

            if ($temFiltro) {
                $sqlTotal = "SELECT COUNT(*) FROM CEN_CUSTO WHERE DESCRICAO LIKE ?";
                $stmtTotal = $pdo->prepare($sqlTotal);
                $stmtTotal->execute(['%' . $descricao . '%']);

                $sqlLista = "SELECT CD_CEN_CUSTO, DESCRICAO, ATIVO_SN
                            FROM CEN_CUSTO
                            WHERE DESCRICAO LIKE ?
                            ORDER BY CD_CEN_CUSTO 
                            LIMIT ? OFFSET ?";
                $stmtLista = $pdo->prepare($sqlLista);
                $stmtLista->bindValue(1, '%' . $descricao . '%', PDO::PARAM_STR);
                $stmtLista->bindValue(2, $limite, PDO::PARAM_INT);
                $stmtLista->bindValue(3, $offset, PDO::PARAM_INT);
                $stmtLista->execute();
            } else {
                $sqlTotal = "SELECT COUNT(*) FROM CEN_CUSTO";
                $stmtTotal = $pdo->prepare($sqlTotal);
                $stmtTotal->execute();

                $sqlLista = "SELECT CD_CEN_CUSTO, DESCRICAO, ATIVO_SN
                            FROM CEN_CUSTO
                            ORDER BY CD_CEN_CUSTO 
                            LIMIT ? OFFSET ?";
                $stmtLista = $pdo->prepare($sqlLista);
                $stmtLista->bindValue(1, $limite, PDO::PARAM_INT);
                $stmtLista->bindValue(2, $offset, PDO::PARAM_INT);
                $stmtLista->execute();
            }

            $totalRegistros = (int) $stmtTotal->fetchColumn();
            $totalPaginas = max(1, (int) ceil($totalRegistros / $limite));
            $itens = $stmtLista->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'dados' => $itens,
                'paginacao' => [
                    'pagina_atual' => $pagina,
                    'total_paginas' => $totalPaginas,
                    'total_registros' => $totalRegistros,
                    'limite' => $limite,
                    'tem_anterior' => $pagina > 1,
                    'tem_proxima' => $pagina < $totalPaginas
                ]
            ]);
        }
    }

    elseif ($method === 'POST') {
        $acao = $_POST['acao'] ?? '';

        if ($acao === 'salvar') {
            $cd_cen_custo = $_POST['cd_cen_custo'] ?? null;
            if ($cd_cen_custo === '' || $cd_cen_custo === null) {
                $cd_cen_custo = null;
            } elseif (ctype_digit((string) $cd_cen_custo)) {
                $cd_cen_custo = (int) $cd_cen_custo;
            } else {
                $cd_cen_custo = null;
            }

            $descricao = mb_strtoupper(trim($_POST['descricao'] ?? ''), 'UTF-8');
            $ativo_sn = mb_strtoupper(trim($_POST['ativo_sn'] ?? 'S'), 'UTF-8');

            if (empty($descricao)) {
                throw new Exception("A descrição é obrigatória.");
            }

            if (!in_array($ativo_sn, ['S', 'N'], true)) {
                throw new Exception("Situação inválida para ATIVO_SN.");
            }

            // Fallback: se o código não vier no POST, tenta identificar o registro pela descrição
            // para manter o comportamento de update no cadastro já existente.
            if ($cd_cen_custo === null) {
                $stmtByDescricao = $pdo->prepare("SELECT CD_CEN_CUSTO FROM CEN_CUSTO WHERE DESCRICAO = ? ORDER BY CD_CEN_CUSTO LIMIT 2");
                $stmtByDescricao->execute([$descricao]);
                $encontrados = $stmtByDescricao->fetchAll(PDO::FETCH_COLUMN);

                if (count($encontrados) === 1) {
                    $cd_cen_custo = (int) $encontrados[0];
                } elseif (count($encontrados) > 1) {
                    throw new Exception("Existem múltiplos centros de custo com esta descrição. Ajuste a descrição para continuar.");
                }
            }

            if ($cd_cen_custo !== null) {
                $stmtAtual = $pdo->prepare("SELECT DESCRICAO FROM CEN_CUSTO WHERE CD_CEN_CUSTO = ?");
                $stmtAtual->execute([$cd_cen_custo]);
                $registroAtual = $stmtAtual->fetch(PDO::FETCH_ASSOC);

                if (!$registroAtual) {
                    throw new Exception("Centro de custo não encontrado para atualização.");
                }

                // Só valida duplicidade se a descrição foi alterada.
                if (($registroAtual['DESCRICAO'] ?? '') !== $descricao) {
                    $sqlCheck = "SELECT CD_CEN_CUSTO FROM CEN_CUSTO WHERE DESCRICAO = ? AND CD_CEN_CUSTO <> ?";
                    $stmtCheck = $pdo->prepare($sqlCheck);
                    $stmtCheck->execute([$descricao, $cd_cen_custo]);

                    if ($stmtCheck->fetch()) {
                        throw new Exception("Já existe um centro de custo com esta descrição.");
                    }
                }

                $stmt = $pdo->prepare("UPDATE CEN_CUSTO SET DESCRICAO = ?, ATIVO_SN = ? WHERE CD_CEN_CUSTO = ?");
                $stmt->execute([$descricao, $ativo_sn, $cd_cen_custo]);
                echo json_encode(['success' => true, 'message' => 'Centro de custo atualizado com sucesso!', 'cd_cen_custo' => $cd_cen_custo]);
            } else {
                $sqlCheck = "SELECT CD_CEN_CUSTO FROM CEN_CUSTO WHERE DESCRICAO = ?";
                $stmtCheck = $pdo->prepare($sqlCheck);
                $stmtCheck->execute([$descricao]);

                if ($stmtCheck->fetch()) {
                    throw new Exception("Já existe um centro de custo com esta descrição.");
                }

                $stmt = $pdo->prepare("INSERT INTO CEN_CUSTO (DESCRICAO, ATIVO_SN) VALUES (?, ?)");
                $stmt->execute([$descricao, $ativo_sn]);
                $novo_id = $pdo->lastInsertId();
                echo json_encode(['success' => true, 'message' => 'Centro de custo cadastrado com sucesso!', 'cd_cen_custo' => $novo_id]);
            }
        }

        elseif ($acao === 'excluir') {
            $cd_cen_custo = $_POST['cd_cen_custo'] ?? null;

            if (empty($cd_cen_custo)) {
                throw new Exception("Código do centro de custo não fornecido.");
            }

            $stmt = $pdo->prepare("DELETE FROM CEN_CUSTO WHERE CD_CEN_CUSTO = ?");
            $stmt->execute([$cd_cen_custo]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Centro de custo excluído com sucesso.']);
            } else {
                throw new Exception("Nenhum centro de custo encontrado com o código fornecido.");
            }
        }
    }
} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        echo json_encode(['success' => false, 'message' => 'Não é possível excluir. O centro de custo está em uso em outras partes do sistema.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>