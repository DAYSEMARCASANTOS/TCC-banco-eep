<?php
session_start();
require_once '../config/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../responsavel/cadastro-responsavel.php");
    exit();
}

function limparNumeros(string $valor): string {
    return preg_replace('/\D/', '', $valor);
}

// Função oficial de validação matemática de CPF
function validarCPF(string $cpf): bool {
    if (strlen($cpf) !== 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;
}

function exibirAlertaEVoltar(string $mensagem): void {
    echo "<script>alert(" . json_encode($mensagem) . "); history.back();</script>";
    exit();
}

$nome            = trim($_POST['nome'] ?? '');
$cpf             = limparNumeros($_POST['cpf'] ?? '');
$telefone        = limparNumeros($_POST['telefone'] ?? '');
$senha           = $_POST['senha'] ?? '';
$confirmar_senha = $_POST['confirmar_senha'] ?? '';

$filhos_nomes = is_array($_POST['filho_nome'] ?? null) ? $_POST['filho_nome'] : [];
$filhos_cpfs  = is_array($_POST['filho_cpf'] ?? null) ? $_POST['filho_cpf'] : [];

// 1. Validações básicas e matemáticas
if (empty($nome) || !validarCPF($cpf) || strlen($telefone) < 10 || strlen($telefone) > 11 || strlen($senha) < 6) {
    exibirAlertaEVoltar('Verifique os dados: insira um CPF válido, telefone com DDD e senha de no mínimo 6 caracteres.');
}

if ($senha !== $confirmar_senha) {
    exibirAlertaEVoltar('As senhas não coincidem!');
}

// 2. Validação e filtragem dos filhos
$filhosValidos = [];
$cpfsVistos = [];
$totalEntradas = min(count($filhos_nomes), count($filhos_cpfs));

for ($i = 0; $i < $totalEntradas; $i++) {
    $nomeFilho = trim($filhos_nomes[$i] ?? '');
    $cpfFilho  = limparNumeros($filhos_cpfs[$i] ?? '');

    if (!empty($nomeFilho) || !empty($cpfFilho)) {
        if (empty($nomeFilho) || !validarCPF($cpfFilho)) {
            exibirAlertaEVoltar("Dados inválidos para o filho #" . ($i + 1) . ". Verifique o nome e o CPF.");
        }
        if ($cpfFilho === $cpf) {
            exibirAlertaEVoltar('O CPF do filho não pode ser igual ao do responsável.');
        }
        if (!in_array($cpfFilho, $cpfsVistos)) {
            $cpfsVistos[] = $cpfFilho;
            $filhosValidos[] = ['nome' => $nomeFilho, 'cpf' => $cpfFilho];
        }
    }
}

if (empty($filhosValidos)) {
    exibirAlertaEVoltar('Adicione pelo menos 1 filho com nome e CPF válidos.');
}

try {
    // 3. Verifica se o responsável já existe
    $stmtVerifica = $pdo->prepare("SELECT id FROM responsaveis WHERE cpf = ? LIMIT 1");
    $stmtVerifica->execute([$cpf]);

    if ($stmtVerifica->fetch()) {
        echo "<script>alert('Este CPF já possui cadastro! Faça login.'); window.location.href='../responsavel/login-responsavel.php';</script>";
        exit();
    }

    // 4. Gravação em transação
    $pdo->beginTransaction();

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    $stmtResp = $pdo->prepare("INSERT INTO responsaveis (nome_completo, cpf, telefone, senha) VALUES (?, ?, ?, ?)");
    $stmtResp->execute([$nome, $cpf, $telefone, $senhaHash]);
    $responsavel_id = $pdo->lastInsertId();

    $stmtFilho = $pdo->prepare("INSERT INTO responsavel_filhos (responsavel_id, nome_filho, cpf_filho) VALUES (?, ?, ?)");
    foreach ($filhosValidos as $filho) {
        $stmtFilho->execute([$responsavel_id, $filho['nome'], $filho['cpf']]);
    }

    $pdo->commit();

    // Proteção contra Session Fixation
    session_regenerate_id(true);
    $_SESSION['responsavel_id']   = $responsavel_id;
    $_SESSION['responsavel_nome'] = $nome;

    $msgSucesso = "Conta criada com " . count($filhosValidos) . " filho(s) vinculado(s)!";
    echo "<script>
        alert(" . json_encode($msgSucesso) . ");
        window.location.href = '../responsavel/painel-responsavel.php';
    </script>";
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    // Erro 23000 indica violação de chave única (ex: CPF de filho já cadastrado em outro responsável)
    if ($e->getCode() == 23000) {
        exibirAlertaEVoltar('Um dos CPFs informados (responsável ou filho) já está cadastrado no sistema.');
    }

    // Loga o erro real no servidor e mostra mensagem limpa ao usuário
    error_log("Erro no cadastro de responsável: " . $e->getMessage());
    exibirAlertaEVoltar('Ocorreu um erro interno ao salvar seu cadastro. Tente novamente mais tarde.');
}




