<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login-gestor.php");
    exit;
}

if (isset($_SESSION['gestor_id'])) {
    header("Location: painel-gestor.php");
    exit;
}

require_once '../config/conexao-funcionario.php';

$erro = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($cpf) || empty($senha)) {
        $erro = "Preencha o CPF e a senha.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM gestores WHERE REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? LIMIT 1");
        $stmt->execute([$cpf]);
        $gestor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($gestor && (password_verify($senha, $gestor['senha']) || $senha === $gestor['senha'])) {
            $_SESSION['gestor_id'] = $gestor['id'];
            $_SESSION['gestor_nome'] = $gestor['nome'];
            $_SESSION['gestor_escola'] = $gestor['escola'];
            header("Location: painel-gestor.php");
            exit;
        } else {
            $erro = "CPF ou senha de gestor incorretos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Gestão Escolar - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 16px; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; padding: 34px 28px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; }
        .logo-box { width: 58px; height: 58px; margin: 0 auto 14px; border: 2.5px solid #1e3a8a; border-radius: 14px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #fff; font-size: 24px; font-weight: 800; color: #1e3a8a; }
        .logo-box img { width: 85%; height: 85%; object-fit: contain; }
        h1 { font-size: 22px; color: #0f172a; font-weight: 800; }
        .subtitle { font-size: 13px; color: #64748b; margin-top: 4px; margin-bottom: 20px; }
        .back-link { display: block; text-align: left; font-size: 13px; color: #64748b; text-decoration: none; margin-bottom: 14px; }
        .profile-badge { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; display: flex; align-items: center; gap: 12px; text-align: left; margin-bottom: 20px; }
        .profile-icon { width: 38px; height: 38px; background: #eff6ff; color: #1e3a8a; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 16px; }
        .profile-info strong { display: block; font-size: 14px; color: #0f172a; }
        .profile-info span { font-size: 12px; color: #64748b; }
        .form-group { text-align: left; margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        input { width: 100%; padding: 13px 14px; background: #eef4fb; border: 1px solid #dbeafe; border-radius: 10px; font-size: 15px; color: #0f172a; outline: none; }
        input:focus { border-color: #1e3a8a; background: #fff; }
        .btn-azul { width: 100%; padding: 14px; background: #1e3a8a; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 6px; transition: 0.2s; }
        .btn-azul:hover { background: #172554; }
        .links-footer { margin-top: 20px; font-size: 13px; color: #64748b; line-height: 1.9; }
        .links-footer a { color: #1e3a8a; font-weight: 700; text-decoration: none; }
        .erro-msg { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo-box">
        <img src="../assets/img/logotipo.jpeg" alt="Logo EEP" >
    </div>
    <h1>Banco EEP</h1>
    <p class="subtitle">O banco do ecossistema escolar</p>

    <a href="../login.php" class="back-link">← Trocar perfil</a>

    <div class="profile-badge">
        <div class="profile-icon">G</div>
        <div class="profile-info">
            <strong>Gestão Escolar</strong>
            <span>Emita cartões e gerencie o sistema</span>
        </div>
    </div>

    <?php if (!empty($erro)): ?>
        <div class="erro-msg"><?php echo htmlspecialchars($erro); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>CPF do Gestor</label>
            <input type="text" name="cpf" placeholder="000.000.000-00" required>
        </div>
        <div class="form-group">
            <label>Senha</label>
            <input type="password" name="senha" placeholder="••••••" required>
        </div>
        <button type="submit" class="btn-azul">Entrar</button>
    </form>

    <div class="links-footer">
        Não tem cadastro ainda? <a href="cadastro-gestor.php">Faça cadastro aqui</a><br>
        Esqueceu senha? <a href="recuperar-gestor.php">Recupere Aqui</a>
    </div>
</div>
</body>
</html>
