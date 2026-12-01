<?php
session_start();
require_once '../config/conexao-funcionario.php';

$etapa = 1;
$cpf_verificado = "";
$nome_encontrado = "";
$msg = "";
$tipo = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'verificar';

    if ($acao === 'verificar') {
        $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf'] ?? '');
        if (strlen($cpf) < 11) {
            $msg = "Digite um CPF válido com 11 números.";
            $tipo = "erro";
        } else {
            $stmt = $pdo->prepare("SELECT id, nome, cpf FROM gestores WHERE REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? LIMIT 1");
            $stmt->execute([$cpf]);
            $gestor = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($gestor) {
                $etapa = 2;
                $cpf_verificado = $cpf;
                $nome_encontrado = $gestor['nome'];
            } else {
                $msg = "CPF não encontrado nos registros da Gestão Escolar.";
                $tipo = "erro";
            }
        }
    } elseif ($acao === 'redefinir') {
        $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf_confirmado'] ?? '');
        $nova_senha = $_POST['nova_senha'] ?? '';
        $confirma = $_POST['confirma_senha'] ?? '';

        if (strlen($nova_senha) < 4) {
            $etapa = 2;
            $cpf_verificado = $cpf;
            $msg = "A nova senha deve ter no mínimo 4 dígitos.";
            $tipo = "erro";
        } elseif ($nova_senha !== $confirma) {
            $etapa = 2;
            $cpf_verificado = $cpf;
            $msg = "As senhas não coincidem.";
            $tipo = "erro";
        } else {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE gestores SET senha = ? WHERE REPLACE(REPLACE(cpf, '.', ''), '-', '') = ?")->execute([$hash, $cpf]);
            $msg = "Senha atualizada com sucesso! Volte para o login.";
            $tipo = "sucesso";
            $etapa = 1;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha Gestão - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 16px; }
        .card { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; padding: 38px 28px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center; }
        .lock-icon { font-size: 32px; color: #1e3a8a; margin-bottom: 12px; }
        h1 { font-size: 22px; color: #0f172a; font-weight: 800; }
        .subtitle { font-size: 13px; color: #64748b; margin-top: 6px; margin-bottom: 24px; }
        .form-group { text-align: left; margin-bottom: 18px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        input { width: 100%; padding: 13px 14px; background: #eef4fb; border: 1px solid #dbeafe; border-radius: 10px; font-size: 15px; color: #0f172a; outline: none; }
        input:focus { border-color: #1e3a8a; background: #fff; }
        .btn-azul { width: 100%; padding: 14px; background: #1e3a8a; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .back-link { display: inline-block; margin-top: 20px; font-size: 13px; color: #1e3a8a; font-weight: 700; text-decoration: none; }
        .alert { padding: 11px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 16px; }
        .erro { background: #fee2e2; color: #b91c1c; }
        .sucesso { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
<div class="card">
    <div class="lock-icon">🔒</div>
    <h1>Recuperar Senha</h1>
    <p class="subtitle">
        <?php echo $etapa === 1 ? "Informe seu CPF cadastrado para criar uma nova senha" : "Olá, " . htmlspecialchars($nome_encontrado) . "! Crie sua nova senha abaixo"; ?>
    </p>

    <?php if (!empty($msg)): ?>
        <div class="alert <?php echo $tipo; ?>"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <?php if ($etapa === 1): ?>
        <form method="POST">
            <input type="hidden" name="acao" value="verificar">
            <div class="form-group">
                <label>CPF Cadastrado</label>
                <input type="text" name="cpf" placeholder="000.000.000-00" required>
            </div>
            <button type="submit" class="btn-azul">Verificar CPF</button>
        </form>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="acao" value="redefinir">
            <input type="hidden" name="cpf_confirmado" value="<?php echo htmlspecialchars($cpf_verificado); ?>">
            <div class="form-group">
                <label>Nova Senha</label>
                <input type="password" name="nova_senha" placeholder="Mínimo 4 dígitos" required>
            </div>
            <div class="form-group">
                <label>Confirme a Nova Senha</label>
                <input type="password" name="confirma_senha" placeholder="Repita a nova senha" required>
            </div>
            <button type="submit" class="btn-azul">Salvar Nova Senha</button>
        </form>
    <?php endif; ?>

    <a href="login-gestor.php" class="back-link">← Voltar para o Login</a>
</div>
</body>
</html>
