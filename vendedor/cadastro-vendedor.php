<?php
session_start();
require_once '../config/conexao-funcionario.php';

$msg = "";
$tipo = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $loja = trim($_POST['estabelecimento'] ?? '');
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($nome) || empty($loja) || strlen($cpf) < 11 || strlen($senha) < 4) {
        $msg = "Preencha todos os campos corretamente (CPF válido e senha mín. 4 dígitos).";
        $tipo = "erro";
    } else {
        $check = $pdo->prepare("SELECT id FROM vendedores WHERE cpf = ?");
        $check->execute([$cpf]);
        if ($check->fetch()) {
            $msg = "Este CPF já está cadastrado como vendedor.";
            $tipo = "erro";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO vendedores (nome, estabelecimento, cpf, senha) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nome, $loja, $cpf, $hash]);
            $msg = "Cadastro realizado com sucesso! Você já pode fazer login.";
            $tipo = "sucesso";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro Vendedor - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 16px; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; padding: 30px 26px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); }
        .top-title { text-align: center; margin-bottom: 20px; }
        .top-title h2 { font-size: 20px; color: #0f172a; }
        .top-title p { font-size: 13px; color: #64748b; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        input { width: 100%; padding: 12px 14px; background: #eef4fb; border: 1px solid #dbeafe; border-radius: 10px; font-size: 14px; outline: none; }
        input:focus { border-color: #ea580c; background: #fff; }
        .btn-laranja { width: 100%; padding: 14px; background: #ea580c; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; }
        .alert { padding: 12px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 16px; text-align: center; }
        .erro { background: #fee2e2; color: #b91c1c; }
        .sucesso { background: #dcfce7; color: #166534; }
        .footer-link { text-align: center; margin-top: 18px; font-size: 13px; color: #64748b; }
        .footer-link a { color: #ea580c; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <div class="top-title">
        <h2>🏪 Cadastro de Vendedor</h2>
        <p>Crie sua conta para vender na cantina ou eventos</p>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nome Completo do Responsável</label>
            <input type="text" name="nome" placeholder="Ex: Seu Jorge" required>
        </div>
        <div class="form-group">
            <label>Nome da Cantina / Loja</label>
            <input type="text" name="estabelecimento" placeholder="Ex: Cantina Central" required>
        </div>
        <div class="form-group">
            <label>CPF (somente números)</label>
            <input type="text" name="cpf" placeholder="Ex: 11221195130" required>
        </div>
        <div class="form-group">
            <label>Crie uma Senha</label>
            <input type="password" name="senha" placeholder="Mínimo 4 dígitos" required>
        </div>
        <button type="submit" class="btn-laranja">Concluir Cadastro</button>
    </form>

    <div class="footer-link">
        Já tem conta? <a href="login-vendedor.php">Voltar para o Login</a>
    </div>
</div>
</body>
</html>
