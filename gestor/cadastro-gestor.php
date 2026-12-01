<?php
session_start();
require_once '../config/conexao-funcionario.php';

$msg = "";
$tipo = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
    $escola = trim($_POST['escola'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirma = $_POST['confirma_senha'] ?? '';

    if (empty($nome) || strlen($cpf) < 11 || empty($escola) || strlen($senha) < 4) {
        $msg = "Preencha todos os campos corretamente (CPF válido e senha mín. 4 dígitos).";
        $tipo = "erro";
    } elseif ($senha !== $confirma) {
        $msg = "As senhas digitadas não coincidem.";
        $tipo = "erro";
    } else {
        $check = $pdo->prepare("SELECT id FROM gestores WHERE cpf = ?");
        $check->execute([$cpf]);
        if ($check->fetch()) {
            $msg = "Este CPF já está cadastrado na Gestão Escolar.";
            $tipo = "erro";
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO gestores (nome, escola, cpf, senha) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nome, $escola, $cpf, $hash]);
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
    <title>Cadastro Gestão Escolar - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 16px; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; padding: 32px 26px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; }
        .logo-box { width: 52px; height: 52px; margin: 0 auto 12px; border: 2px solid #1e3a8a; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 800; color: #1e3a8a; }
        h1 { font-size: 20px; color: #0f172a; font-weight: 800; }
        .subtitle { font-size: 12px; color: #64748b; margin-top: 3px; margin-bottom: 18px; }
        .profile-badge { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 11px 14px; display: flex; align-items: center; gap: 12px; text-align: left; margin-bottom: 18px; }
        .profile-icon { width: 34px; height: 34px; background: #eff6ff; color: #1e3a8a; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; }
        .profile-info strong { display: block; font-size: 13px; color: #0f172a; }
        .profile-info span { font-size: 11px; color: #64748b; }
        .form-group { text-align: left; margin-bottom: 13px; }
        label { display: block; font-size: 12px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        input { width: 100%; padding: 12px 14px; background: #eef4fb; border: 1px solid #dbeafe; border-radius: 10px; font-size: 14px; color: #0f172a; outline: none; }
        input:focus { border-color: #1e3a8a; background: #fff; }
        .btn-azul { width: 100%; padding: 14px; background: #1e3a8a; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; }
        .links-footer { margin-top: 18px; font-size: 13px; color: #64748b; }
        .links-footer a { color: #1e3a8a; font-weight: 700; text-decoration: none; }
        .alert { padding: 11px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
        .erro { background: #fee2e2; color: #b91c1c; }
        .sucesso { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo-box">G</div>
    <h1>Banco EEP</h1>
    <p class="subtitle">O banco do ecossistema escolar</p>

    <div class="profile-badge">
        <div class="profile-icon">G</div>
        <div class="profile-info">
            <strong>Novo Gestor / Direção</strong>
            <span>Crie sua conta para administrar a escola</span>
        </div>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nome Completo</label>
            <input type="text" name="nome" placeholder="Ex: Diretora Fernanda Alves" required>
        </div>
        <div class="form-group">
            <label>CPF</label>
            <input type="text" name="cpf" placeholder="000.000.000-00" required>
        </div>
        <div class="form-group">
            <label>Nome da Escola / Instituição</label>
            <input type="text" name="escola" value="E.E. Prof. Roberto Alves dos Santos" required>
        </div>
        <div class="form-group">
            <label>Crie uma Senha</label>
            <input type="password" name="senha" placeholder="••••••" required>
        </div>
        <div class="form-group">
            <label>Confirme a Senha</label>
            <input type="password" name="confirma_senha" placeholder="Repita a senha" required>
        </div>
        <button type="submit" class="btn-azul">Finalizar Cadastro</button>
    </form>

    <div class="links-footer">
        Já possui cadastro? <a href="login-gestor.php">Faça login aqui</a>
    </div>
</div>
</body>
</html>
