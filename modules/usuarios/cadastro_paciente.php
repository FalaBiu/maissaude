<?php
require_once '../../config/db.php';
session_start();

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// --- FUNÇÕES UTILITÁRIAS ---

function limparString($string) {
    return $string !== null ? preg_replace('/[^0-9]/is', '', $string) : null;
}

function validaCPF($cpf) {
    $cpf = limparString($cpf);
    if (strlen($cpf) != 11) return false;
    if (preg_match('/(\d)\1{10}/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) { $d += $cpf[$c] * (($t + 1) - $c); }
        $d = ((10 * $d) % 11) % 10;
        if (!isset($cpf[$c]) || $cpf[$c] != $d) return false;
    }
    return true;
}

function validarDadosPaciente($dados) {
    $erros = [];
    if (empty($dados['NOME'])) $erros[] = 'O nome é obrigatório.';

    $cpfLimpo = limparString($dados['CPF']);
    if (empty($cpfLimpo)) {
        $erros[] = 'O CPF é obrigatório.';
    } elseif (!validaCPF($cpfLimpo)) {
        $erros[] = 'O CPF informado é inválido.';
    }

    $cdSusLimpo = limparString($dados['CD_SUS']);
    if (!empty($cdSusLimpo) && strlen($cdSusLimpo) != 15) {
        $erros[] = 'O código SUS deve conter exatamente 15 dígitos.';
    }

    if (empty($dados['DT_NASCIMENTO'])) $erros[] = 'A data de nascimento é obrigatória.';
    
    // Validação do campo SEXO (Novo)
    if (!empty($dados['SEXO']) && !in_array($dados['SEXO'], ['M', 'F'])) {
        $erros[] = 'Gênero inválido.';
    }

    return $erros;
}

// --- FUNÇÃO INSERIR PACIENTE ---
function inserirPaciente($dados) {
    global $pdo;
    $sql = "INSERT INTO CAD_PAC (NOME, CPF, RG, CD_SUS, DT_NASCIMENTO, RUA_AVENIDA, NUMERO, BAIRRO, TELEFONE, NOME_MAE, SEXO, CD_FAMILIA, AGENTE_SAUDE)
            VALUES (:nome, :cpf, :rg, :cd_sus, :dt_nascimento, :rua_avenida, :numero, :bairro, :telefone, :nome_mae, :sexo, :cd_familia, :agente_saude)";
    $stmt = $pdo->prepare($sql);
    
    $stmt->bindValue(':nome', $dados['NOME']);
    $stmt->bindValue(':cpf', $dados['CPF'] ?: null);
    $stmt->bindValue(':rg', $dados['RG']);
    $stmt->bindValue(':cd_sus', $dados['CD_SUS'] ?: null);
    $stmt->bindValue(':dt_nascimento', $dados['DT_NASCIMENTO']);
    $stmt->bindValue(':rua_avenida', $dados['RUA_AVENIDA']);
    $stmt->bindValue(':numero', $dados['NUMERO']);
    $stmt->bindValue(':bairro', $dados['BAIRRO']);
    $stmt->bindValue(':telefone', $dados['TELEFONE'] ?: null);
    $stmt->bindValue(':nome_mae', $dados['NOME_MAE']);
    $stmt->bindValue(':sexo', $dados['SEXO'] ?: null);
    $stmt->bindValue(':cd_familia', $dados['CD_FAMILIA'] ?: null, PDO::PARAM_INT);
    $stmt->bindValue(':agente_saude', $dados['AGENTE_SAUDE']);

    return $stmt->execute();
}

// --- FUNÇÃO ATUALIZAR PACIENTE ---
function atualizarPaciente($dados) {
    global $pdo;
    $sql = "UPDATE CAD_PAC SET
                NOME = :nome, CPF = :cpf, RG = :rg, CD_SUS = :cd_sus,
                DT_NASCIMENTO = :dt_nascimento, RUA_AVENIDA = :rua_avenida,
                NUMERO = :numero, BAIRRO = :bairro, TELEFONE = :telefone,
                NOME_MAE = :nome_mae, SEXO = :sexo, CD_FAMILIA = :cd_familia, 
                AGENTE_SAUDE = :agente_saude
            WHERE CD_PACIENTE = :cd_paciente";
    $stmt = $pdo->prepare($sql);
    
    $stmt->bindValue(':nome', $dados['NOME']);
    $stmt->bindValue(':cpf', $dados['CPF'] ?: null);
    $stmt->bindValue(':rg', $dados['RG']);
    $stmt->bindValue(':cd_sus', $dados['CD_SUS'] ?: null);
    $stmt->bindValue(':dt_nascimento', $dados['DT_NASCIMENTO']);
    $stmt->bindValue(':rua_avenida', $dados['RUA_AVENIDA']);
    $stmt->bindValue(':numero', $dados['NUMERO']);
    $stmt->bindValue(':bairro', $dados['BAIRRO']);
    $stmt->bindValue(':telefone', $dados['TELEFONE'] ?: null);
    $stmt->bindValue(':nome_mae', $dados['NOME_MAE']);
    $stmt->bindValue(':sexo', $dados['SEXO'] ?: null);
    $stmt->bindValue(':cd_familia', $dados['CD_FAMILIA'] ?: null, PDO::PARAM_INT);
    $stmt->bindValue(':agente_saude', $dados['AGENTE_SAUDE']);
    $stmt->bindValue(':cd_paciente', $dados['CD_PACIENTE'], PDO::PARAM_INT);

    return $stmt->execute();
}

// --- LÓGICA POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dadosBrutos = $_POST;
    
    $dados = [
        'CD_PACIENTE'   => $dadosBrutos['CD_PACIENTE'] ?? null,
        'NOME'          => trim($dadosBrutos['NOME']),
        'CPF'           => limparString($dadosBrutos['CPF']),
        'RG'            => trim($dadosBrutos['RG']),
        'CD_SUS'        => limparString($dadosBrutos['CD_SUS']),
        'DT_NASCIMENTO' => $dadosBrutos['DT_NASCIMENTO'],
        'RUA_AVENIDA'   => trim($dadosBrutos['RUA_AVENIDA']),
        'NUMERO'        => trim($dadosBrutos['NUMERO']),
        'BAIRRO'        => trim($dadosBrutos['BAIRRO']),
        'TELEFONE'      => limparString($dadosBrutos['TELEFONE']),
        'NOME_MAE'      => trim($dadosBrutos['NOME_MAE']),
        'SEXO'          => $dadosBrutos['SEXO'] ?? null,
        'CD_FAMILIA'    => limparString($dadosBrutos['CD_FAMILIA']),
        'AGENTE_SAUDE'  => trim($dadosBrutos['AGENTE_SAUDE'] ?? '')
    ];

    $erros = validarDadosPaciente($dados);
    
    if (empty($erros)) {
        try {
            if ($dados['CD_PACIENTE']) {
                atualizarPaciente($dados);
                header('Location: view_cadastro_paciente.php?update_success=true&load_id=' . $dados['CD_PACIENTE']);
            } else {
                inserirPaciente($dados);
                header('Location: view_cadastro_paciente.php?success=true&load_id=' . $pdo->lastInsertId());
            }
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $erros[] = 'CPF ou Cartão SUS já cadastrado para outro paciente.';
            } else {
                $erros[] = 'Erro ao salvar: ' . $e->getMessage();
            }
        }
    }

    if (!empty($erros)) {
        $_SESSION['form_data'] = $dadosBrutos;
        header("Location: view_cadastro_paciente.php?error=" . urlencode(implode('<br>', $erros)));
        exit;
    }
}

// --- LÓGICA GET (BUSCA/CARREGAR) ---
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'buscar') {
        $tipo = strtoupper(trim($_GET['tipo'] ?? 'NOME'));
        $termoRaw = trim($_GET['termo'] ?? ($_GET['nome'] ?? ''));
        $pagina = max(0, intval($_GET['pagina'] ?? 0));
        $limite = 10;
        $offset = $pagina * $limite;

        $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE NOME LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
        $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE NOME LIKE :valor_busca";
        $valorBusca = "%{$termoRaw}%";

        if ($tipo === 'CPF') {
            $cpf = limparString($termoRaw);
            $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE CPF LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
            $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE CPF LIKE :valor_busca";
            $valorBusca = "%{$cpf}%";
        } elseif ($tipo === 'SUS') {
            $sus = limparString($termoRaw);
            $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE CD_SUS LIKE :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
            $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE CD_SUS LIKE :valor_busca";
            $valorBusca = "%{$sus}%";
        } elseif ($tipo === 'DATA_NASCIMENTO') {
            $dt_nascimento = null;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $termoRaw)) {
                $dt_nascimento = $termoRaw;
            } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $termoRaw)) {
                $partes = explode('/', $termoRaw);
                $dt_nascimento = "{$partes[2]}-{$partes[1]}-{$partes[0]}";
            }
            if ($dt_nascimento === null) {
                header('Content-Type: application/json');
                echo json_encode(['html' => "<tr><td colspan='7'>Informe uma data válida no formato dd/mm/aaaa.</td></tr>", 'pagina' => 0, 'totalPaginas' => 0, 'totalRegistros' => 0]);
                exit;
            }
            $sql = "SELECT CD_PACIENTE, NOME, CPF, CD_SUS, DT_NASCIMENTO, NOME_MAE FROM CAD_PAC WHERE DT_NASCIMENTO = :valor_busca ORDER BY NOME LIMIT :limite OFFSET :offset";
            $sqlCount = "SELECT COUNT(*) FROM CAD_PAC WHERE DT_NASCIMENTO = :valor_busca";
            $valorBusca = $dt_nascimento;
        }

        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->bindValue(':valor_busca', $valorBusca);
        $stmtCount->execute();
        $totalRegistros = (int)$stmtCount->fetchColumn();
        $totalPaginas = (int)ceil($totalRegistros / $limite);

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':valor_busca', $valorBusca);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        $html = '';
        if (!$pacientes) {
            echo json_encode(['html' => "<tr><td colspan='7'>Nenhum paciente encontrado.</td></tr>", 'pagina' => $pagina, 'totalPaginas' => $totalPaginas, 'totalRegistros' => $totalRegistros]);
            exit;
        }

        foreach ($pacientes as $p) {
            $dt_nascimento_formatada = !empty($p['DT_NASCIMENTO']) ? date('d/m/Y', strtotime($p['DT_NASCIMENTO'])) : '';
            $cpf_formatado = $p['CPF'];
            if (!empty($cpf_formatado) && strlen($cpf_formatado) == 11) {
                $cpf_formatado = preg_replace("/(\d{3})(\d{3})(\d{3})(\d{2})/", "\$1.\$2.\$3-\$4", $cpf_formatado);
            }
            $nome_mae = $p['NOME_MAE'] ?? '';
            $nome = htmlspecialchars($p['NOME'] ?? '', ENT_QUOTES, 'UTF-8');
            $nome_mae_html = htmlspecialchars($nome_mae, ENT_QUOTES, 'UTF-8');
            $cpf_html = htmlspecialchars($cpf_formatado ?? '', ENT_QUOTES, 'UTF-8');
            $dt_html = htmlspecialchars($dt_nascimento_formatada ?? '', ENT_QUOTES, 'UTF-8');
            $cd_sus_html = htmlspecialchars($p['CD_SUS'] ?? '', ENT_QUOTES, 'UTF-8');
            $cd_paciente_html = htmlspecialchars($p['CD_PACIENTE'] ?? '', ENT_QUOTES, 'UTF-8');

            $html .= "<tr><td>{$cd_paciente_html}</td><td>{$nome}</td><td>{$cpf_html}</td><td>{$cd_sus_html}</td><td>{$dt_html}</td><td>{$nome_mae_html}</td><td><button type='button' class='btn btn-primary btn-sm selecionar-paciente' data-codigo='{$p['CD_PACIENTE']}' data-nome='{$nome}'>Selecionar</button></td></tr>";
        }

        echo json_encode(['html' => $html, 'pagina' => $pagina, 'totalPaginas' => $totalPaginas, 'totalRegistros' => $totalRegistros]);
        exit;
    }

    if ($_GET['action'] == 'carregar') {
        $stmt = $pdo->prepare("SELECT * FROM CAD_PAC WHERE CD_PACIENTE = ?");
        $stmt->execute([$_GET['id']]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        exit;
    }
}