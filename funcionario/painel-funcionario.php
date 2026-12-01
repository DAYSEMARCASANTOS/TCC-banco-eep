<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login-funcionario.php");
    exit;
}

if (!isset($_SESSION['funcionario_id'])) {
    header("Location: login-funcionario.php");
    exit;
}

require_once '../config/conexao-funcionario.php';

$id_func = $_SESSION['funcionario_id'];
$nome = $_SESSION['funcionario_nome'] ?? 'Funcionário';
$cargo = $_SESSION['funcionario_cargo'] ?? 'Cantina / Estabelecimento';

// 1. Buscar saldo real e chave Pix do funcionário
$stmt = $pdo->prepare("SELECT saldo, chave_pix FROM funcionarios WHERE id = ?");
$stmt->execute([$id_func]);
$dados_func = $stmt->fetch(PDO::FETCH_ASSOC);

$saldo_numero = $dados_func['saldo'] ?? 0.00;
$saldo_disponivel = number_format($saldo_numero, 2, ',', '.');
$chave_pix_cadastrada = $dados_func['chave_pix'] ?? 'Não cadastrada';

// 2. Buscar total recebido hoje
$stmtHoje = $pdo->prepare("SELECT SUM(valor) as total_hoje FROM transacoes WHERE funcionario_id = ? AND tipo = 'entrada' AND DATE(data_hora) = CURDATE()");
$stmtHoje->execute([$id_func]);
$vendas_hoje = number_format($stmtHoje->fetchColumn() ?? 0.00, 2, ',', '.');

// 3. Buscar as 3 últimas movimentações
$stmtMov = $pdo->prepare("SELECT descricao, valor, tipo, data_hora FROM transacoes WHERE funcionario_id = ? ORDER BY data_hora DESC LIMIT 3");
$stmtMov->execute([$id_func]);
$ultimas_movimentacoes = $stmtMov->fetchAll(PDO::FETCH_ASSOC);

$aba_ativa = 'inicio';

// 4. Processar Saque / Transferência para conta do funcionário
$msg_saque = "";
$tipo_msg_saque = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'solicitar_saque') {
    $aba_ativa = 'transferir';
    $valor_saque = floatval(str_replace(',', '.', $_POST['valor_saque']));
    if ($chave_pix_cadastrada === 'Não cadastrada' || empty($chave_pix_cadastrada)) {
        $msg_saque = "Cadastre uma Chave Pix no seu Perfil antes de transferir.";
        $tipo_msg_saque = "erro";
    } elseif ($valor_saque <= 0) {
        $msg_saque = "Digite um valor válido para transferência.";
        $tipo_msg_saque = "erro";
    } elseif ($valor_saque > $saldo_numero) {
        $msg_saque = "Saldo insuficiente para este valor.";
        $tipo_msg_saque = "erro";
    } else {
        try {
            $pdo->beginTransaction();
            $stmtDesc = $pdo->prepare("UPDATE funcionarios SET saldo = saldo - ? WHERE id = ?");
            $stmtDesc->execute([$valor_saque, $id_func]);

            $desc_saque = "Transferência Pix (" . $chave_pix_cadastrada . ")";
            $stmtReg = $pdo->prepare("INSERT INTO transacoes (funcionario_id, descricao, valor, tipo, data_hora) VALUES (?, ?, ?, 'saida', NOW())");
            $stmtReg->execute([$id_func, $desc_saque, $valor_saque]);
            $pdo->commit();

            $saldo_numero -= $valor_saque;
            $saldo_disponivel = number_format($saldo_numero, 2, ',', '.');
            $msg_saque = "Transferência de R$ " . number_format($valor_saque, 2, ',', '.') . " realizada com sucesso!";
            $tipo_msg_saque = "sucesso";
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg_saque = "Erro ao processar transferência. Tente novamente.";
            $tipo_msg_saque = "erro";
        }
    }
}
// 5. Buscar Extrato Completo do Funcionário
$stmtExtrato = $pdo->prepare("SELECT descricao, valor, tipo, data_hora FROM transacoes WHERE funcionario_id = ? ORDER BY data_hora DESC LIMIT 50");
$stmtExtrato->execute([$id_func]);
$extrato_completo = $stmtExtrato->fetchAll(PDO::FETCH_ASSOC);

// 6. Processar atualização de Chave Pix ou Senha no Perfil
$msg_perfil = "";
$tipo_msg_perfil = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'atualizar_perfil') {
    $aba_ativa = 'perfil';
    $nova_chave = trim($_POST['nova_chave_pix'] ?? '');
    $nova_senha = $_POST['nova_senha'] ?? '';
    if (!empty($nova_chave)) {
        $pdo->prepare("UPDATE funcionarios SET chave_pix = ? WHERE id = ?")->execute([$nova_chave, $id_func]);
        $chave_pix_cadastrada = $nova_chave;
        $msg_perfil = "Chave Pix atualizada com sucesso!";
        $tipo_msg_perfil = "sucesso";
    }
    if (!empty($nova_senha)) {
        if (strlen($nova_senha) >= 4) {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE funcionarios SET senha = ? WHERE id = ?")->execute([$hash, $id_func]);
            $msg_perfil = "Dados e senha atualizados com sucesso!";
            $tipo_msg_perfil = "sucesso";
        } else {
            $msg_perfil = "A senha deve ter no mínimo 4 dígitos.";
            $tipo_msg_perfil = "erro";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Funcionário - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #eef1f6; color: #1e293b; display: flex; justify-content: center; }
        .app-wrapper { width: 100%; max-width: 480px; min-height: 100vh; background-color: #f4f6fb; padding-bottom: 85px; position: relative; box-shadow: 0 0 25px rgba(0,0,0,0.08); }
        .top-header { background: linear-gradient(160deg, #3b0764 0%, #581c87 60%, #6d28d9 100%); color: #fff; padding: 24px 20px 30px; border-bottom-left-radius: 26px; border-bottom-right-radius: 26px; }
        .user-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .user-info { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 44px; height: 44px; border-radius: 50%; background: #a855f7; border: 2px solid #e9d5ff; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; color: #fff; }
        .user-text h2 { font-size: 16px; font-weight: 600; }
        .user-text p { font-size: 12px; color: #e9d5ff; opacity: 0.9; }
        .btn-sair { background: rgba(255,255,255,0.15); color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .balance-card { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18); border-radius: 16px; padding: 18px; backdrop-filter: blur(6px); }
        .balance-top { display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #e9d5ff; text-transform: uppercase; }
        .eye-btn { background: rgba(255,255,255,0.15); border: none; color: #fff; padding: 4px 8px; border-radius: 12px; cursor: pointer; font-size: 12px; }
        .balance-value { font-size: 28px; font-weight: 700; margin: 6px 0; }
        .balance-sub { font-size: 12px; color: #d8b4fe; margin-bottom: 14px; }
        .header-footer-info { display: flex; justify-content: space-between; font-size: 12px; border-top: 1px solid rgba(255,255,255,0.15); padding-top: 10px; color: #f3e8ff; }
        .main-content { padding: 18px 16px; }
        .eep-card { background: linear-gradient(135deg, #4c1d95 0%, #7c3aed 100%); color: #fff; border-radius: 18px; padding: 20px; box-shadow: 0 8px 20px rgba(109,40,217,0.25); margin-bottom: 20px; }
        .eep-card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; font-size: 12px; font-weight: 700; }
        .badge-ativo { background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 12px; font-size: 11px; }
        .eep-card-name { font-size: 15px; font-weight: 700; text-transform: uppercase; }
        .eep-card-sub { font-size: 12px; color: #e9d5ff; margin-top: 4px; }
        .eep-card-bottom { display: flex; justify-content: space-between; margin-top: 18px; font-size: 11px; color: #e9d5ff; }
        .quick-actions { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 22px; }
        .action-item { background: #fff; border: none; border-radius: 14px; padding: 14px 6px; display: flex; flex-direction: column; align-items: center; gap: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); cursor: pointer; }
        .action-icon { width: 36px; height: 36px; border-radius: 10px; background: #f3e8ff; color: #6d28d9; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .action-item span { font-size: 11px; font-weight: 600; color: #334155; }
        .section-card { background: #fff; border-radius: 16px; padding: 18px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); margin-bottom: 16px; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .section-title { font-size: 15px; font-weight: 700; color: #1e293b; }
        .link-roxo { color: #6d28d9; font-size: 12px; font-weight: 600; background: none; border: none; cursor: pointer; }
        .tx-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .tx-item:last-child { border-bottom: none; padding-bottom: 0; }
        .tx-left { display: flex; align-items: center; gap: 12px; }
        .tx-icon { width: 38px; height: 38px; border-radius: 50%; background: #f3e8ff; color: #6d28d9; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .tx-title { font-size: 14px; font-weight: 600; color: #1e293b; }
        .tx-date { font-size: 11px; color: #94a3b8; margin-top: 2px; }
        .tx-in { color: #16a34a; font-weight: 700; font-size: 14px; }
        .tx-out { color: #dc2626; font-weight: 700; font-size: 14px; }
        .bottom-nav { position: fixed; bottom: 0; width: 100%; max-width: 480px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-around; padding: 10px 0; z-index: 100; }
        .nav-btn { background: none; border: none; display: flex; flex-direction: column; align-items: center; gap: 4px; color: #94a3b8; font-size: 11px; font-weight: 600; cursor: pointer; flex: 1; }
        .nav-btn.active { color: #6d28d9; }
        .nav-icon { font-size: 18px; }
        .tela { display: none; }
        .tela.active { display: block; }
        
    </style>
</head>
<body>
<div class="app-wrapper">
    <div class="top-header">
        <div class="user-bar">
            <div class="user-info">
                <div class="avatar"><?php echo strtoupper(substr($nome, 0, 1)); ?></div>
                <div class="user-text">
                    <h2>Olá, <?php echo htmlspecialchars($nome); ?> 👋</h2>
                    <p><?php echo htmlspecialchars(ucfirst($cargo)); ?> • Banco EEP</p>
                </div>
            </div>
            <a href="logout.php" class="btn-sair">Sair</a>
        </div>
        <div class="balance-card">
            <div class="balance-top">
                <span>Saldo Disponível</span>
                <button class="eye-btn" onclick="toggleSaldo()">👁️</button>
            </div>
            <div class="balance-value" id="valor-saldo">R$ <?php echo $saldo_disponivel; ?></div>
            <div class="balance-sub">ID Funcionário: #<?php echo $id_func; ?></div>
            <div class="header-footer-info">
                <span>Recebido hoje</span>
                <strong>R$ <?php echo $vendas_hoje; ?></strong>
            </div>
        </div>
    </div>

    <div class="main-content">
        <!-- TELA INÍCIO -->
        <div id="tela-inicio" class="tela <?php echo $aba_ativa === 'inicio' ? 'active' : ''; ?>">
            <div class="eep-card">
                <div class="eep-card-top">
                    <span>💳 BANCO EEP • CONTA OPERADOR</span>
                    <span class="badge-ativo">ATIVO</span>
                </div>
                <div class="eep-card-name"><?php echo htmlspecialchars($nome); ?></div>
                <div class="eep-card-sub">Chave Pix Saque: <?php echo htmlspecialchars($chave_pix_cadastrada); ?></div>
                <div class="eep-card-bottom">
                    <span>Uso Exclusivo Funcionário</span>
                    <span>Banco EEP</span>
                </div>
            </div>

            <div class="quick-actions">
                <button class="action-item" onclick="mudarTela('transferir')">
                    <div class="action-icon">💸</div>
                    <span>Transferir</span>
                </button>
                <button class="action-item" onclick="mudarTela('extrato')">
                    <div class="action-icon">📄</div>
                    <span>Extrato</span>
                </button>
                <button class="action-item" onclick="mudarTela('perfil')">
                    <div class="action-icon">👤</div>
                    <span>Perfil</span>
                </button>
            </div>

            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">Últimas movimentações</span>
                    <button class="link-roxo" onclick="mudarTela('extrato')">Ver tudo</button>
                </div>
                <?php if (count($ultimas_movimentacoes) > 0): ?>
                    <?php foreach ($ultimas_movimentacoes as $mov): ?>
                        <div class="tx-item">
                            <div class="tx-left">
                                <div class="tx-icon"><?php echo $mov['tipo'] === 'entrada' ? '↙️' : '↗️'; ?></div>
                                <div>
                                    <div class="tx-title"><?php echo htmlspecialchars($mov['descricao']); ?></div>
                                    <div class="tx-date"><?php echo date('d/m, H:i', strtotime($mov['data_hora'])); ?></div>
                                </div>
                            </div>
                            <div class="<?php echo $mov['tipo'] === 'entrada' ? 'tx-in' : 'tx-out'; ?>">
                                <?php echo ($mov['tipo'] === 'entrada' ? '+' : '-') . 'R$ ' . number_format($mov['valor'], 2, ',', '.'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="font-size:13px; color:#94a3b8; text-align:center; padding:10px 0;">Nenhuma movimentação registrada ainda.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- TELA SACAR / TRANSFERIR -->
        <div id="tela-transferir" class="tela <?php echo $aba_ativa === 'transferir' ? 'active' : ''; ?>">
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">💸 Transferir para Minha Conta</span>
                </div>
                <?php if (!empty($msg_saque)): ?>
                    <div style="padding:12px; border-radius:10px; margin-bottom:14px; font-size:13px; font-weight:600; 
                        background:<?php echo $tipo_msg_saque === 'sucesso' ? '#dcfce7' : '#fee2e2'; ?>; 
                        color:<?php echo $tipo_msg_saque === 'sucesso' ? '#166534' : '#991b1b'; ?>;">
                        <?php echo htmlspecialchars($msg_saque); ?>
                    </div>
                <?php endif; ?>
                <div style="background:#faf5ff; padding:14px; border-radius:12px; margin-bottom:16px; border:1px solid #e9d5ff;">
                    <span style="font-size:11px; color:#6b21a8; font-weight:700; display:block; text-transform:uppercase;">Chave Pix de Destino</span>
                    <strong style="font-size:14px; color:#1e293b; display:block; margin-top:4px;">
                        <?php echo htmlspecialchars($chave_pix_cadastrada); ?>
                    </strong>
                    <span style="font-size:11px; color:#64748b; display:block; margin-top:6px;">
                        Disponível para saque: <strong>R$ <?php echo $saldo_disponivel; ?></strong>
                    </span>
                </div>
                <form method="POST">
                    <input type="hidden" name="acao" value="solicitar_saque">
                    <label style="display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">Valor da Transferência (R$)</label>
                    <input type="number" name="valor_saque" id="input-saque" step="0.01" min="0.01" max="<?php echo $saldo_numero; ?>" required placeholder="Ex: 100,00"
                           style="width:100%; padding:13px; border:1px solid #cbd5e1; border-radius:10px; font-size:16px; margin-bottom:10px; outline:none;">
                    <button type="button" onclick="sacarTudo()" style="background:#f3e8ff; color:#6d28d9; border:none; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer; margin-bottom:16px;">
                        Transferir saldo total (R$ <?php echo $saldo_disponivel; ?>)
                    </button>
                    <button type="submit" style="width:100%; padding:14px; background:#581c87; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer;">
                        Confirmar Transferência Pix
                    </button>
                </form>
            </div>
        </div>
        <!-- TELA EXTRATO -->
        <div id="tela-extrato" class="tela <?php echo $aba_ativa === 'extrato' ? 'active' : ''; ?>">
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">📄 Extrato Completo</span>
                </div>
                <div style="display:flex; gap:8px; margin-bottom:16px;">
                    <button type="button" class="filtro-btn" onclick="filtrarExtrato('todos', this)" 
                            style="flex:1; padding:8px; border:none; border-radius:8px; background:#6d28d9; color:#fff; font-size:12px; font-weight:700; cursor:pointer;">
                        Todas
                    </button>
                    <button type="button" class="filtro-btn" onclick="filtrarExtrato('entrada', this)" 
                            style="flex:1; padding:8px; border:none; border-radius:8px; background:#f3e8ff; color:#6d28d9; font-size:12px; font-weight:700; cursor:pointer;">
                        Entradas
                    </button>
                    <button type="button" class="filtro-btn" onclick="filtrarExtrato('saida', this)" 
                            style="flex:1; padding:8px; border:none; border-radius:8px; background:#f3e8ff; color:#6d28d9; font-size:12px; font-weight:700; cursor:pointer;">
                        Saídas
                    </button>
                </div>
                <?php if (count($extrato_completo) > 0): ?>
                    <div id="lista-extrato-completo">
                        <?php foreach ($extrato_completo as $item): ?>
                            <div class="tx-item item-extrato" data-tipo="<?php echo $item['tipo']; ?>">
                                <div class="tx-left">
                                    <div class="tx-icon"><?php echo $item['tipo'] === 'entrada' ? '↙️' : '↗️'; ?></div>
                                    <div>
                                        <div class="tx-title"><?php echo htmlspecialchars($item['descricao']); ?></div>
                                        <div class="tx-date"><?php echo date('d/m/Y \à\s H:i', strtotime($item['data_hora'])); ?></div>
                                    </div>
                                </div>
                                <div class="<?php echo $item['tipo'] === 'entrada' ? 'tx-in' : 'tx-out'; ?>">
                                    <?php echo ($item['tipo'] === 'entrada' ? '+' : '-') . 'R$ ' . number_format($item['valor'], 2, ',', '.'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="font-size:13px; color:#94a3b8; text-align:center; padding:16px 0;">Nenhuma movimentação encontrada.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- TELA PERFIL -->
        <div id="tela-perfil" class="tela <?php echo $aba_ativa === 'perfil' ? 'active' : ''; ?>">
            <?php if (!empty($msg_perfil)): ?>
                <div style="padding:12px; border-radius:10px; margin-bottom:14px; font-size:13px; font-weight:600; 
                    background:<?php echo $tipo_msg_perfil === 'sucesso' ? '#dcfce7' : '#fee2e2'; ?>; 
                    color:<?php echo $tipo_msg_perfil === 'sucesso' ? '#166534' : '#991b1b'; ?>;">
                    <?php echo htmlspecialchars($msg_perfil); ?>
                </div>
            <?php endif; ?>
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">👤 Informações da Conta</span>
                </div>
                <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:700; margin-top:8px;">Nome Completo</div>
                <div style="font-size:14px; font-weight:600; color:#1e293b; margin-top:2px;"><?php echo htmlspecialchars($nome); ?></div>
                <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:700; margin-top:12px;">Função / Setor</div>
                <div style="font-size:14px; font-weight:600; color:#1e293b; margin-top:2px;"><?php echo htmlspecialchars(ucfirst($cargo)); ?></div>
                <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:700; margin-top:12px;">Chave Pix Atual para Saques</div>
                <div style="font-size:14px; font-weight:700; color:#6d28d9; margin-top:2px;"><?php echo htmlspecialchars($chave_pix_cadastrada); ?></div>
            </div>
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">⚙️ Configurar Chave Pix e Senha</span>
                </div>
                <form method="POST">
                    <input type="hidden" name="acao" value="atualizar_perfil">
                    <label style="display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">Alterar Chave Pix de Destino</label>
                    <input type="text" name="nova_chave_pix" placeholder="CPF, E-mail, Telefone ou Chave Aleatória" 
                           style="width:100%; padding:13px; border:1px solid #cbd5e1; border-radius:10px; font-size:14px; margin-bottom:14px; outline:none;">
                    <label style="display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase;">Alterar Senha de Acesso (Opcional)</label>
                    <input type="password" name="nova_senha" placeholder="Digite a nova senha (mín. 4 dígitos)" 
                           style="width:100%; padding:13px; border:1px solid #cbd5e1; border-radius:10px; font-size:14px; margin-bottom:16px; outline:none;">
                    <button type="submit" style="width:100%; padding:14px; background:#581c87; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer;">
                        Salvar Alterações
                    </button>

                </form>
        
                <!-- Botão Sair da Conta -->
<a href="?sair=1" 
   style="display:block; width:100%; text-align:center; padding:14px; margin-top:12px; background:#fee2e2; color:#dc2626; border-radius:12px; font-size:15px; font-weight:700; text-decoration:none;">
    🚪 Sair da conta
</a>

            </div>
        </div>
    </div>

    <!-- MENU INFERIOR -->
    <nav class="bottom-nav">
        <button class="nav-btn <?php echo $aba_ativa === 'inicio' ? 'active' : ''; ?>" id="nav-inicio" onclick="mudarTela('inicio')">
            <span class="nav-icon">🏠</span>
            <span>Início</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'transferir' ? 'active' : ''; ?>" id="nav-transferir" onclick="mudarTela('transferir')">
            <span class="nav-icon">💸</span>
            <span>Transferir</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'extrato' ? 'active' : ''; ?>" id="nav-extrato" onclick="mudarTela('extrato')">
            <span class="nav-icon">📄</span>
            <span>Extrato</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'perfil' ? 'active' : ''; ?>" id="nav-perfil" onclick="mudarTela('perfil')">
            <span class="nav-icon">👤</span>
            <span>Perfil</span>
        </button>
    </nav>
</div>

<script>
    let saldoVisivel = true;
    const saldoOriginal = "R$ <?php echo $saldo_disponivel; ?>";

    function toggleSaldo() {
        const el = document.getElementById('valor-saldo');
        saldoVisivel = !saldoVisivel;
        el.innerText = saldoVisivel ? saldoOriginal : "R$ •••••";
    }

    function mudarTela(nomeTela) {
        document.querySelectorAll('.tela').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tela-' + nomeTela).classList.add('active');
        document.getElementById('nav-' + nomeTela).classList.add('active');
    }

    function sacarTudo() {
        document.getElementById('input-saque').value = "<?php echo number_format($saldo_numero, 2, '.', ''); ?>";
    }

    function filtrarExtrato(tipo, botao) {
        document.querySelectorAll('.filtro-btn').forEach(btn => {
            btn.style.background = '#f3e8ff';
            btn.style.color = '#6d28d9';
        });
        botao.style.background = '#6d28d9';
        botao.style.color = '#ffffff';

        document.querySelectorAll('.item-extrato').forEach(item => {
            if (tipo === 'todos' || item.getAttribute('data-tipo') === tipo) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }
</script>
</body>
</html>

