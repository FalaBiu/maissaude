<?php
require_once '../../config/db.php';

// Função para inserir associação usuário-unidade com validação
function inserirUsuarioUnidade($cd_usuario, $cd_unidade) {
    global $pdo;
    
    // Verificar se já existe
    $sqlCheck = "SELECT COUNT(*) FROM USUARIO_UNIDADE WHERE CD_USUARIO = ? AND CD_UNIDADE = ?";
    $stmtCheck = $pdo->prepare($sqlCheck);
    $stmtCheck->execute([$cd_usuario, $cd_unidade]);
    if ((int)$stmtCheck->fetchColumn() > 0) {
        return ['status' => 'duplicate', 'message' => ''];
    }
    
    // Tentar inserir
    $sql = "INSERT INTO USUARIO_UNIDADE (CD_USUARIO, CD_UNIDADE) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    try {
        if ($stmt->execute([$cd_usuario, $cd_unidade])) {
            return ['status' => 'success', 'message' => 'Associação salva com sucesso!'];
        } else {
            error_log(date('[Y-m-d H:i:s] ') . "Erro ao inserir usuario_unidade: " . implode(" - ", $stmt->errorInfo()) . PHP_EOL, 3, '../../logs/debug.log');
            return ['status' => 'error', 'message' => 'Erro ao salvar associação.'];
        }
    } catch (PDOException $e) {
        error_log(date('[Y-m-d H:i:s] ') . "Exception ao inserir usuario_unidade: " . $e->getMessage() . PHP_EOL, 3, '../../logs/debug.log');
        return ['status' => 'error', 'message' => 'Erro ao salvar associação.'];
    }
}

function excluirUsuarioUnidade($cd_usuario, $cd_unidade) {
    global $pdo;

    $sql = "DELETE FROM USUARIO_UNIDADE WHERE CD_USUARIO = ? AND CD_UNIDADE = ?";
    $stmt = $pdo->prepare($sql);

    try {
        $stmt->execute([$cd_usuario, $cd_unidade]);

        if ($stmt->rowCount() > 0) {
            return ['status' => 'success', 'message' => 'Associação excluída com sucesso!'];
        }

        return ['status' => 'error', 'message' => 'Associação não encontrada para exclusão.'];
    } catch (PDOException $e) {
        error_log(date('[Y-m-d H:i:s] ') . "Exception ao excluir usuario_unidade: " . $e->getMessage() . PHP_EOL, 3, '../../logs/debug.log');
        return ['status' => 'error', 'message' => 'Erro ao excluir associação.'];
    }
}

// Função para buscar usuários
function buscarUsuarios($nome) {
    global $pdo;
    $sql = "SELECT CD_USUARIO, NOME FROM USUARIOS WHERE NOME LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$nome%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para carregar dados de usuário
function carregarUsuario($cd_usuario) {
    global $pdo;
    $sql = "SELECT CD_USUARIO, NOME FROM USUARIOS WHERE CD_USUARIO = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_usuario]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Função para buscar unidades
function buscarUnidades($descricao) {
    global $pdo;
    $sql = "SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE DESCRICAO LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$descricao%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Função para carregar dados da unidade
function carregarUnidade($cd_unidade) {
    global $pdo;
    $sql = "SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_unidade]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Função para buscar associações (Novo)
function buscarAssociacoes($termo) {
    global $pdo;
    $sql = "SELECT uu.CD_USUARIO, u.NOME AS NOME_USUARIO, uu.CD_UNIDADE, un.DESCRICAO AS NOME_UNIDADE 
            FROM USUARIO_UNIDADE uu 
            JOIN USUARIOS u ON uu.CD_USUARIO = u.CD_USUARIO 
            JOIN UNIDADE un ON uu.CD_UNIDADE = un.CD_UNIDADE 
            WHERE u.NOME LIKE ? OR un.DESCRICAO LIKE ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["%$termo%", "%$termo%"]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Lógica de busca de usuários (paginado)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_usuarios') {
    $nome = trim($_GET['nome'] ?? '');
    $pagina = max(0, intval($_GET['pagina'] ?? 0));
    $limite = 10;
    $offset = $pagina * $limite;

    $sqlCount = "SELECT COUNT(*) FROM USUARIOS WHERE NOME LIKE ?";
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute(["%$nome%"]);
    $total = (int)$stmtCount->fetchColumn();
    $totalPaginas = (int)ceil($total / $limite);

    $sql = "SELECT CD_USUARIO, NOME FROM USUARIOS WHERE NOME LIKE ? ORDER BY NOME LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, "%$nome%");
    $stmt->bindValue(2, $limite, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    $html = '';
    if ($usuarios) {
        foreach ($usuarios as $u) {
            $nome_esc = htmlspecialchars($u['NOME'], ENT_QUOTES, 'UTF-8');
            $html .= "<tr class='linha-usuario' data-cd='{$u['CD_USUARIO']}' data-nome='{$nome_esc}' style='cursor:pointer;'>
                        <td>{$u['CD_USUARIO']}</td>
                        <td>{$nome_esc}</td>
                      </tr>";
        }
    } else {
        $html = "<tr><td colspan='2'>Nenhum usuário encontrado</td></tr>";
    }
    echo json_encode(['html' => $html, 'pagina' => $pagina, 'totalPaginas' => $totalPaginas]);
    exit;
}

// Lógica de carregar dados de usuário
if (isset($_GET['action']) && $_GET['action'] == 'carregar_usuario') {
    $cd_usuario = $_GET['id'];
    $usuario = carregarUsuario($cd_usuario);
    header('Content-Type: application/json');
    if ($usuario) {
        echo json_encode($usuario);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Usuário não encontrado.']);
    }
    exit;
}

// Lógica de buscar usuário por código (ação para formulário)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_usuario_por_codigo') {
    $cd_usuario = trim($_GET['cd_usuario'] ?? '');
    header('Content-Type: application/json');
    
    $sql = "SELECT CD_USUARIO, NOME FROM USUARIOS WHERE CD_USUARIO = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($usuario) {
        echo json_encode($usuario);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Usuário não encontrado.']);
    }
    exit;
}

// Lógica de buscar unidades (paginado)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_unidades') {
    $descricao = trim($_GET['descricao'] ?? '');
    $pagina = max(0, intval($_GET['pagina'] ?? 0));
    $limite = 10;
    $offset = $pagina * $limite;

    $sqlCount = "SELECT COUNT(*) FROM UNIDADE WHERE DESCRICAO LIKE ?";
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute(["%$descricao%"]);
    $total = (int)$stmtCount->fetchColumn();
    $totalPaginas = (int)ceil($total / $limite);

    $sql = "SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE DESCRICAO LIKE ? ORDER BY DESCRICAO LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, "%$descricao%");
    $stmt->bindValue(2, $limite, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $unidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    $html = '';
    if ($unidades) {
        foreach ($unidades as $u) {
            $desc = htmlspecialchars($u['DESCRICAO'], ENT_QUOTES, 'UTF-8');
            $html .= "<tr class='linha-unidade' data-cd='{$u['CD_UNIDADE']}' data-desc='{$desc}' style='cursor:pointer;'>
                        <td>{$u['CD_UNIDADE']}</td>
                        <td>{$desc}</td>
                      </tr>";
        }
    } else {
        $html = "<tr><td colspan='2'>Nenhuma unidade encontrada</td></tr>";
    }
    echo json_encode(['html' => $html, 'pagina' => $pagina, 'totalPaginas' => $totalPaginas]);
    exit;
}

// Lógica de carregar dados da unidade
if (isset($_GET['action']) && $_GET['action'] == 'carregar_unidade') {
    $cd_unidade = $_GET['id'];
    $unidade = carregarUnidade($cd_unidade);
    header('Content-Type: application/json');
    if ($unidade) {
        echo json_encode($unidade);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Unidade não encontrada.']);
    }
    exit;
}

// Lógica de buscar unidade por código (ação para formulário)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_unidade_por_codigo') {
    $cd_unidade = trim($_GET['cd_unidade'] ?? '');
    header('Content-Type: application/json');
    
    $sql = "SELECT CD_UNIDADE, DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$cd_unidade]);
    $unidade = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($unidade) {
        echo json_encode($unidade);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Unidade não encontrada.']);
    }
    exit;
}

// Lógica de buscar associações (paginado)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_associacoes') {
    $termo = trim($_GET['termo'] ?? '');
    $pagina = max(0, intval($_GET['pagina'] ?? 0));
    $limite = 10;
    $offset = $pagina * $limite;

    $sqlCount = "SELECT COUNT(*) FROM USUARIO_UNIDADE uu
                 JOIN USUARIOS u ON uu.CD_USUARIO = u.CD_USUARIO
                 JOIN UNIDADE un ON uu.CD_UNIDADE = un.CD_UNIDADE
                 WHERE u.NOME LIKE ? OR un.DESCRICAO LIKE ?";
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute(["%$termo%", "%$termo%"]);
    $total = (int)$stmtCount->fetchColumn();
    $totalPaginas = (int)ceil($total / $limite);

    $sql = "SELECT uu.CD_USUARIO, u.NOME AS NOME_USUARIO, uu.CD_UNIDADE, un.DESCRICAO AS NOME_UNIDADE
            FROM USUARIO_UNIDADE uu
            JOIN USUARIOS u ON uu.CD_USUARIO = u.CD_USUARIO
            JOIN UNIDADE un ON uu.CD_UNIDADE = un.CD_UNIDADE
            WHERE u.NOME LIKE ? OR un.DESCRICAO LIKE ?
            ORDER BY u.NOME, un.DESCRICAO
            LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, "%$termo%");
    $stmt->bindValue(2, "%$termo%");
    $stmt->bindValue(3, $limite, PDO::PARAM_INT);
    $stmt->bindValue(4, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $associacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    $html = '';
    if ($associacoes) {
        foreach ($associacoes as $assoc) {
            $nome_u = htmlspecialchars($assoc['NOME_USUARIO'], ENT_QUOTES, 'UTF-8');
            $nome_un = htmlspecialchars($assoc['NOME_UNIDADE'], ENT_QUOTES, 'UTF-8');
            $html .= "<tr class='linha-associacao' style='cursor:pointer;'
                          data-cd-usuario='{$assoc['CD_USUARIO']}'
                          data-nome-usuario='{$nome_u}'
                          data-cd-unidade='{$assoc['CD_UNIDADE']}'
                          data-nome-unidade='{$nome_un}'>
                        <td>{$assoc['CD_USUARIO']}</td>
                        <td>{$nome_u}</td>
                        <td>{$assoc['CD_UNIDADE']}</td>
                        <td>{$nome_un}</td>
                      </tr>";
        }
    } else {
        $html = "<tr><td colspan='4'>Nenhuma associação encontrada</td></tr>";
    }
    echo json_encode(['html' => $html, 'pagina' => $pagina, 'totalPaginas' => $totalPaginas]);
    exit;
}

// Lógica de buscar associações do usuário selecionado (paginado)
if (isset($_GET['action']) && $_GET['action'] == 'buscar_associacoes_do_usuario') {
    $cd_usuario = trim($_GET['cd_usuario'] ?? '');
    $pagina = max(0, intval($_GET['pagina'] ?? 0));
    $limite = 10;
    $offset = $pagina * $limite;

    $sqlCount = "SELECT COUNT(*) FROM USUARIO_UNIDADE uu
                 JOIN UNIDADE un ON uu.CD_UNIDADE = un.CD_UNIDADE
                 WHERE uu.CD_USUARIO = ?";
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute([$cd_usuario]);
    $total = (int)$stmtCount->fetchColumn();
    $totalPaginas = (int)ceil($total / $limite);

    $sql = "SELECT uu.CD_USUARIO, u.NOME AS NOME_USUARIO, uu.CD_UNIDADE, un.DESCRICAO AS NOME_UNIDADE
            FROM USUARIO_UNIDADE uu
            JOIN USUARIOS u ON uu.CD_USUARIO = u.CD_USUARIO
            JOIN UNIDADE un ON uu.CD_UNIDADE = un.CD_UNIDADE
            WHERE uu.CD_USUARIO = ?
            ORDER BY un.DESCRICAO
            LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $cd_usuario);
    $stmt->bindValue(2, $limite, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $associacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    $html = '';
    if ($associacoes) {
        foreach ($associacoes as $assoc) {
            $nome_usuario = htmlspecialchars($assoc['NOME_USUARIO'], ENT_QUOTES, 'UTF-8');
            $nome_unidade = htmlspecialchars($assoc['NOME_UNIDADE'], ENT_QUOTES, 'UTF-8');
            $nome_unidade_attr = htmlspecialchars($assoc['NOME_UNIDADE'], ENT_QUOTES, 'UTF-8');
            $html .= "<tr>
                        <td>{$assoc['CD_USUARIO']}</td>
                        <td>{$nome_usuario}</td>
                        <td>{$assoc['CD_UNIDADE']}</td>
                        <td>{$nome_unidade}</td>
                        <td>
                            <button type='button' class='btn btn-danger btn-sm btn-excluir-associacao' data-cd-unidade='{$assoc['CD_UNIDADE']}' data-nome-unidade='{$nome_unidade_attr}'>Excluir</button>
                        </td>
                      </tr>";
        }
    } else {
        $html = "<tr><td colspan='5'>Nenhuma associação encontrada para este usuário.</td></tr>";
    }
    echo json_encode(['html' => $html, 'pagina' => $pagina, 'totalPaginas' => $totalPaginas]);
    exit;
}

// Lógica de salvar associação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = trim($_POST['action'] ?? '');
    $cd_usuario = trim($_POST['cd_usuario'] ?? '');
    $cd_unidade = trim($_POST['cd_unidade'] ?? '');

    if ($action === 'excluir_associacao') {
        if (!$cd_usuario || !$cd_unidade) {
            echo json_encode(['status' => 'error', 'message' => 'Dados incompletos para exclusão.']);
            exit;
        }

        echo json_encode(excluirUsuarioUnidade($cd_usuario, $cd_unidade));
        exit;
    }

    if (!$cd_usuario || !$cd_unidade) {
        echo json_encode(['status' => 'error', 'message' => 'Dados incompletos.']);
        exit;
    }

    $resultado = inserirUsuarioUnidade($cd_usuario, $cd_unidade);
    
    if ($resultado['status'] === 'duplicate') {
        // Buscar nomes para mensagem customizada
        $sqlUser = "SELECT NOME FROM USUARIOS WHERE CD_USUARIO = ?";
        $stmtUser = $pdo->prepare($sqlUser);
        $stmtUser->execute([$cd_usuario]);
        $usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);
        
        $sqlUn = "SELECT DESCRICAO FROM UNIDADE WHERE CD_UNIDADE = ?";
        $stmtUn = $pdo->prepare($sqlUn);
        $stmtUn->execute([$cd_unidade]);
        $unidade = $stmtUn->fetch(PDO::FETCH_ASSOC);
        
        $nome_usuario = $usuario ? htmlspecialchars($usuario['NOME'], ENT_QUOTES, 'UTF-8') : 'Desconhecido';
        $nome_unidade = $unidade ? htmlspecialchars($unidade['DESCRICAO'], ENT_QUOTES, 'UTF-8') : 'Desconhecida';
        
        echo json_encode(['status' => 'error', 'message' => "O usuário \"$nome_usuario\" já está associado à unidade \"$nome_unidade\"."]);
    } elseif ($resultado['status'] === 'success') {
        echo json_encode(['status' => 'success', 'message' => 'Associação salva com sucesso!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $resultado['message']]);
    }
    exit;
}
?>
