<?php
session_start();
if (!isset($_SESSION['funcionario_id'])) {
    header("Location: login_funcionario.php"); // volte para sua tela de login se não estiver logado
    exit;
}
$nome = $_SESSION['funcionario_nome'];
$cargo = $_SESSION['funcionario_cargo'] ?? 'geral';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Funcionário - Banco EEP</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6fb; margin: 0; padding: 20px; color: #1e293b; }
        .container { max-width: 480px; margin: auto; background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 16px; }
        .badge { background: #ede9fe; color: #6d28d9; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .tabs { display: flex; gap: 8px; margin-bottom: 20px; }
        .tab-btn { flex: 1; padding: 10px; border: none; border-radius: 10px; background: #e2e8f0; font-weight: bold; cursor: pointer; }
        .tab-btn.active { background: #6d28d9; color: #fff; }
        .card-box { background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; }
        input { width: 100%; box-sizing: border-box; padding: 12px; margin: 8px 0 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 16px; }
        .btn-roxo { width: 100%; padding: 14px; background: #6d28d9; color: #fff; border: none; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <strong>Olá, <?php echo htmlspecialchars($nome); ?></strong><br>
            <span class="badge">Perfil: <?php echo strtoupper($cargo); ?></span>
        </div>
        <a href="logout.php" style="color:#ef4444; text-decoration:none; font-size:14px;">Sair</a>
    </div>

    <!-- Abas para alternar entre Vendedor e Gestão -->
    <div class="tabs">
        <button class="tab-btn active" onclick="mostrarAba('vendedor', this)">🛒 Vendedor (Cantina)</button>
        <button class="tab-btn" onclick="mostrarAba('gestao', this)">🪪 Gestão (Cartões)</button>
    </div>

    <!-- ABA 1: VENDEDOR / CANTINA -->
    <div id="aba-vendedor" class="card-box">
        <h3 style="margin-top:0;">Nova Venda</h3>
        <label>Valor da Compra (R$):</label>
        <input type="number" id="valorVenda" step="0.01" placeholder="Ex: 7,50">

        <label>Descrição do Item:</label>
        <input type="text" id="descVenda" placeholder="Ex: Salgado + Suco">

        <button class="btn-roxo" onclick="alert('Aqui abre a câmera para ler o QR Code do cartão!')">
            📷 Ler QR Code do Aluno
        </button>
    </div>

    <!-- ABA 2: GESTÃO / GERAR CARTÃO -->
    <div id="aba-gestao" class="card-box" style="display:none;">
        <h3 style="margin-top:0;">Emitir Cartão Escolar</h3>
        <p style="font-size:14px; color:#64748b;">Selecione um aluno cadastrado para gerar o cartão com QR Code:</p>
        <!-- Aqui listaremos os alunos do banco de dados -->
        <div style="padding:10px; background:#fff; border-radius:8px; border:1px solid #cbd5e1; margin-bottom:10px;">
            <strong>Exemplo:</strong> Maria Silva (RA: 123456)
            <button style="float:right; background:#0b2545; color:#fff; border:none; padding:4px 10px; border-radius:6px; cursor:pointer;">Gerar Cartão</button>
        </div>
    </div>
</div>

<script>
function mostrarAba(aba, botao) {
    document.getElementById('aba-vendedor').style.display = aba === 'vendedor' ? 'block' : 'none';
    document.getElementById('aba-gestao').style.display = aba === 'gestao' ? 'block' : 'none';
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    botao.classList.add('active');
}
</script>

</body>
</html>
