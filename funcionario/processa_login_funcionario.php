<?php
session_start();
require_once '../config/conexao-funcionario.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpa pontos e traços do CPF caso o usuário digite formatado
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? $_POST['usuario'] ?? $_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($cpf) || empty($senha)) {
        header("Location: login-funcionario.php?erro=campos_vazios");
        exit;
    }

    // Busca pelo CPF (tanto limpo quanto formatado)
    $stmt = $pdo->prepare("SELECT * FROM funcionarios WHERE REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? LIMIT 1");
    $stmt->execute([$cpf]);
    $func = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($func) {
        if (password_verify($senha, $func['senha']) || $senha === $func['senha']) {
            $_SESSION['funcionario_id'] = $func['id'];
            $_SESSION['funcionario_nome'] = $func['nome'];
            $_SESSION['funcionario_cargo'] = $func['cargo'] ?? 'geral';

            header("Location: painel-funcionario.php");
            exit;
        }
    }

    header("Location: login-funcionario.php?erro=invalido");
    exit;
} else {
    header("Location: login-funcionario.php");
    exit;
}

