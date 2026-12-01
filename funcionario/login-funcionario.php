<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banco EEP - Login Funcionário</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f3f4f8; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 16px; box-sizing: border-box; }
        .card { background: #fff; width: 100%; max-width: 400px; padding: 32px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); text-align: center; }
        .logo-box {
    width: 60px;
    height: 60px;
    border: 2.5px solid #6d28d9; /* Contorno roxo */
    border-radius: 16px;         /* Cantos arredondados iguais à referência */
    padding: 5px;                /* Espaço branco entre o logo e a borda roxa */
    background: #fff;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.logo-box img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: 10px;
}

        h2 { margin: 0; color: #1e293b; font-size: 22px; }
        .subtitle { color: #64748b; font-size: 13px; margin: 4px 0 20px; }
        .back-link { display: block; text-align: left; color: #64748b; text-decoration: none; font-size: 13px; margin-bottom: 14px; }
        .back-link:hover { color: #1e293b; }
        .perfil-box { background: #f8f7ff; border: 1px solid #ede9fe; border-radius: 12px; padding: 12px; display: flex; align-items: center; gap: 12px; text-align: left; margin-bottom: 20px; }
        .perfil-icon { width: 36px; height: 36px; background: #fff; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #6d28d9; font-weight: bold; }
        .form-group { text-align: left; margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .form-group input { width: 100%; box-sizing: border-box; padding: 12px 14px; background: #eef2ff; border: 1px solid transparent; border-radius: 10px; font-size: 15px; outline: none; }
        .form-group input:focus { border-color: #6d28d9; background: #fff; }
        .btn-entrar { width: 100%; padding: 14px; background: #6d28d9; color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 6px; }
        .btn-entrar:hover { background: #5b21b6; }
        .links-footer { margin-top: 20px; font-size: 13px; color: #64748b; line-height: 1.8; }
        .links-footer a { color: #6d28d9; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="card">
    <div class="logo-box">
        <img src="../assets/img/logotipo.jpeg" alt="Logo EEP" >
    </div>
    <h2>Banco EEP</h2>
    <p class="subtitle">O banco do ecossistema escolar</p>

    <a href="../login.php" class="back-link">← Trocar perfil</a>

    <div class="perfil-box">
        <div class="perfil-icon">F</div>
        <div>
            <strong style="font-size:14px; color:#1e293b;">Funcionários</strong><br>
            <span style="font-size:12px; color:#64748b;">Cantina, vendas e emissão de cartões</span>
        </div>
    </div>

    <form action="processa_login_funcionario.php" method="POST">
        <div class="form-group">
            <label>CPF do Funcionário</label>
            <input type="text" name="cpf" required placeholder="Digite seu CPF">
        </div>

        <div class="form-group">
            <label>Senha</label>
            <input type="password" name="senha" required placeholder="••••••">
        </div>

        <button type="submit" class="btn-entrar">Entrar</button>
    </form>

    <div class="links-footer">
        Não tem cadastro ainda? <a href="cadastro-funcionario.php">Faça cadastro aqui</a><br>
        Esqueceu senha? <a href="recuperar-senha-funcionario.php">Recupere Aqui</a>
    </div>
</div>

</body>
</html>

