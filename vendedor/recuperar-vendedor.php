<?php
session_start();
require_once '../config/conexao-funcionario.php';

$msg = "";
$tipo = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
    $nome_confirma = trim($_POST['nome'] ?? '');
    $nova_senha = $_POST['nova_senha'] ?? '';

    if (empty($cpf) || empty($nome_confirma) || strlen($nova_senha) < 4) {
        $msg = "Preencha todos os campos (nova senha com mínimo 4 dígitos).";
        $tipo = "erro";
    } else {
        $stmt = $pdo->prepare("SELECT id, nome FROM vendedores WHERE cpf = ? LIMIT 1");
        $stmt->execute([$cpf]);
        $vend = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vend && stripos($vend['nome'], $nome_confirma) !== false) {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE vendedores SET senha = ? WHERE id = ?")->execute([$hash, $vend['id']]);
            $msg = "Senha redefinida com sucesso! Faça login com a nova senha.";
            $tipo = "sucesso";
        } else {
            $msg = "CPF ou nome não conferem com nossos registros.";
            $tipo = "erro";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha Vendedor - Banco EEP</title>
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
        <h2>🔑 Recuperar Senha</h2>
        <p>Confirme seus dados de vendedor para criar uma nova senha</p>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>CPF Cadastrado</label>
            <input type="text" name="cpf" placeholder="Digite seu CPF" required>
        </div>
        <div class="form-group">
            <label>Primeiro Nome (para confirmação)</label>
            <input type="text" name="nome" placeholder="Ex: Jorge" required>
        </div>
        <div class="form-group">
            <label>Nova Senha</label>
            <input type="password" name="nova_senha" placeholder="Digite a nova senha" required>
        </div>
        <button type="submit" class="btn-laranja">Redefinir Senha</button>
    </form>

    <div class="footer-link">
        Lembrou a senha? <a href="login-vendedor.php">Voltar para o Login</a>
    </div>
</div>
</body>
</html>
