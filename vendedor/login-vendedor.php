<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login-vendedor.php");
    exit;
}

if (isset($_SESSION['vendedor_id'])) {
    header("Location: painel-vendedor.php");
    exit;
}

require_once '../config/conexao-funcionario.php'; // Usa a mesma conexão do banco-eep

$erro = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($cpf) || empty($senha)) {
        $erro = "Preencha o CPF e a senha.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM vendedores WHERE REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? LIMIT 1");
        $stmt->execute([$cpf]);
        $vend = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vend && (password_verify($senha, $vend['senha']) || $senha === $vend['senha'])) {
            $_SESSION['vendedor_id'] = $vend['id'];
            $_SESSION['vendedor_nome'] = $vend['nome'];
            $_SESSION['vendedor_loja'] = $vend['estabelecimento'];
            header("Location: painel-vendedor.php");
            exit;
        } else {
            $erro = "CPF ou senha incorretos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Vendedor / Cantina - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 16px; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; padding: 32px 26px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); text-align: center; }
        .logo-box {
    width: 64px;
    height: 64px;
    margin: 0 auto 14px;
    border: 3px solid #ea580c;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #fff;
}

.logo-box img {
    width: 80%;
    height: 80%;
    object-fit: contain;
}

        h1 { font-size: 22px; color: #0f172a; font-weight: 800; }
        .subtitle { font-size: 13px; color: #64748b; margin-top: 4px; margin-bottom: 20px; }
        .back-link { display: block; text-align: left; font-size: 13px; color: #64748b; text-decoration: none; margin-bottom: 14px; }
        .profile-badge { background: #fff7ed; border: 1px solid #ffedd5; border-radius: 12px; padding: 12px 14px; display: flex; align-items: center; gap: 12px; text-align: left; margin-bottom: 20px; }
        .profile-icon { width: 38px; height: 38px; background: #ffedd5; color: #ea580c; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; }
        .profile-info strong { display: block; font-size: 14px; color: #0f172a; }
        .profile-info span { font-size: 12px; color: #64748b; }
        .form-group { text-align: left; margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        input { width: 100%; padding: 13px 14px; background: #eef4fb; border: 1px solid #dbeafe; border-radius: 10px; font-size: 15px; color: #0f172a; outline: none; }
        input:focus { border-color: #ea580c; background: #fff; }
        .btn-laranja { width: 100%; padding: 14px; background: #ea580c; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 6px; transition: 0.2s; }
        .btn-laranja:hover { background: #c2410c; }
        .links-footer { margin-top: 20px; font-size: 13px; color: #64748b; line-height: 1.8; }
        .links-footer a { color: #ea580c; font-weight: 700; text-decoration: none; }
        .erro-msg { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="card">
<div class="login-container">
        <div class="logo-box">
            <img src="../assets/img/logotipo.jpeg" alt="Logo EEP">
        </div>

    <h1>Banco EEP</h1>
    <p class="subtitle">O banco do ecossistema escolar</p>

    <a href="../index.php" class="back-link">← Trocar perfil</a>

    <div class="profile-badge">
        <div class="profile-icon">V</div>
        <div class="profile-info">
            <strong>Vendedor / Cantina</strong>
            <span>Gerencie vendas e produtos</span>
        </div>
    </div>

    <?php if (!empty($erro)): ?>
        <div class="erro-msg"><?php echo htmlspecialchars($erro); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>CPF do Vendedor</label>
            <input type="text" name="cpf" placeholder="Digite seu CPF (somente números)" required>
        </div>
        <div class="form-group">
            <label>Senha</label>
            <input type="password" name="senha" placeholder="••••••" required>
        </div>
        <button type="submit" class="btn-laranja">Entrar</button>
    </form>

    <div class="links-footer">
        Não tem cadastro ainda? <a href="cadastro-vendedor.php">Faça cadastro aqui</a><br>
        Esqueceu senha? <a href="recuperar-vendedor.php">Recupere Aqui</a>
    </div>
</div>
</body>
</html>
