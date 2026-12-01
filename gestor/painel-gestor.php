<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login-gestor.php");
    exit;
}

if (!isset($_SESSION['gestor_id'])) {
    header("Location: login-gestor.php");
    exit;
}

require_once '../config/conexao-funcionario.php';

$id_gestor = $_SESSION['gestor_id'];
$nome_gestor = $_SESSION['gestor_nome'] ?? 'Direção Escolar';
$escola_nome = $_SESSION['gestor_escola'] ?? 'E.E. Prof. Roberto Alves dos Santos';

$aba_ativa = 'dashboard';
$msg = "";
$tipo_msg = "";

// 1. APROVAR OU RECUSAR VENDEDOR / CANTINA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'status_vendedor') {
    $aba_ativa = 'vendedores';
    $id_v = intval($_POST['vendedor_id'] ?? 0);
    $novo_st = $_POST['novo_status'] === 'ativo' ? 'ativo' : 'recusado';
    $pdo->prepare("UPDATE vendedores SET status = ? WHERE id = ?")->execute([$novo_st, $id_v]);
    $msg = $novo_st === 'ativo' ? "Vendedor aprovado com sucesso!" : "Solicitação de vendedor recusada.";
    $tipo_msg = "sucesso";
}

// 2. ATUALIZAR DADOS DA ESCOLA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_escola') {
    $aba_ativa = 'config';
    $nova_escola = trim($_POST['escola'] ?? $escola_nome);
    $pdo->prepare("UPDATE gestores SET escola = ? WHERE id = ?")->execute([$nova_escola, $id_gestor]);
    $escola_nome = $_SESSION['gestor_escola'] = $nova_escola;
    $msg = "Informações da escola atualizadas!";
    $tipo_msg = "sucesso";
}

// 3. CONSULTAS DO PAINEL
// Lista de Estudantes (com nome do responsável se houver vínculo)
$sqlAlunos = "SELECT e.*, r.nome_completo AS nome_responsavel 
              FROM estudantes e 
              LEFT JOIN responsavel_filhos rf ON rf.estudante_id = e.id 
              LEFT JOIN responsaveis r ON r.id = rf.responsavel_id 
              ORDER BY e.id DESC";
try {
    $alunos = $pdo->query($sqlAlunos)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {
    // Fallback caso a tabela responsaveis tenha outra coluna de nome
    $alunos = $pdo->query("SELECT * FROM estudantes ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

// Lista de Vendedores e vendas de hoje por vendedor
$vendedores = $pdo->query("SELECT v.*, 
    (SELECT COALESCE(SUM(valor),0) FROM transacoes t WHERE t.vendedor_id = v.id AND DATE(t.data_hora) = CURDATE()) as vendas_hoje 
    FROM vendedores v ORDER BY v.id DESC")->fetchAll(PDO::FETCH_ASSOC);

$vendedores_ativos = array_filter($vendedores, fn($v) => ($v['status'] ?? 'ativo') === 'ativo');
$vendedores_pendentes = array_filter($vendedores, fn($v) => ($v['status'] ?? 'ativo') === 'pendente');

// Totais Gerais
$total_alunos = count($alunos);
$saldo_circulacao = array_sum(array_column($alunos, 'saldo'));
$movimentado_hoje = $pdo->query("SELECT COALESCE(SUM(valor),0) FROM transacoes WHERE DATE(data_hora) = CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Gestão Escolar - Banco EEP</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #f4f7fa; color: #0f172a; display: flex; min-height: 100vh; }

        /* Menu Lateral Azul Marinho (Igual às referências) */
        .sidebar {
            width: 240px; background: #1e3a8a; color: #fff;
            display: flex; flex-direction: column; justify-content: space-between;
            padding: 22px 14px; position: fixed; top: 0; bottom: 0; left: 0; z-index: 100;
        }
        .brand { display: flex; align-items: center; gap: 10px; padding: 0 8px 20px; border-bottom: 1px solid rgba(255,255,255,0.12); margin-bottom: 18px; }
        .brand-icon { width: 34px; height: 34px; background: #fff; color: #1e3a8a; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 16px; }
        .brand-text strong { display: block; font-size: 15px; }
        .brand-text span { font-size: 11px; color: #bfdbfe; }

        .menu-list { list-style: none; display: flex; flex-direction: column; gap: 6px; }
        .menu-btn {
            width: 100%; background: none; border: none; color: #dbeafe;
            padding: 11px 14px; border-radius: 10px; font-size: 14px; font-weight: 600;
            display: flex; align-items: center; justify-content: space-between;
            cursor: pointer; transition: 0.2s; text-align: left;
        }
        .menu-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .menu-btn.active { background: #2563eb; color: #fff; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35); }
        .menu-left { display: flex; align-items: center; gap: 10px; }

        .btn-logout-side {
            display: flex; align-items: center; gap: 10px; color: #bfdbfe; text-decoration: none;
            padding: 12px 14px; border-radius: 10px; font-size: 14px; font-weight: 600;
        }
        .btn-logout-side:hover { background: rgba(255,255,255,0.1); color: #fff; }

        /* Área Principal */
        .main-area { margin-left: 240px; flex: 1; padding: 32px 36px; max-width: 1250px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .page-header h1 { font-size: 24px; font-weight: 800; color: #0f172a; }
        .page-header p { font-size: 13px; color: #64748b; margin-top: 3px; }

        /* Cards Dashboard */
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .kpi-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; }
        .kpi-ico { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; margin-bottom: 12px; }
        .kpi-card strong { display: block; font-size: 24px; font-weight: 800; color: #0f172a; }
        .kpi-card span { font-size: 12px; color: #64748b; }

        .quick-links { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 20px; }
        .q-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: 0.2s; }
        .q-card:hover { border-color: #2563eb; transform: translateY(-2px); }

        /* Tabela Alunos */
        .search-bar { width: 100%; padding: 13px 16px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 14px; margin-bottom: 18px; outline: none; }
        .search-bar:focus { border-color: #2563eb; }
        .table-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 14px 18px; font-size: 11px; text-transform: uppercase; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: 14px; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }

        .avatar-sm { width: 38px; height: 38px; border-radius: 50%; background: #dbeafe; color: #1d4ed8; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; object-fit: cover; }
        .btn-cartao { background: #1e3a8a; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-cartao:hover { background: #2563eb; }

        .tela { display: none; }
        .tela.active { display: block; }

        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; flex-direction: row; padding: 12px; }
            .main-area { margin-left: 0; padding: 18px; }
            .kpi-grid, .quick-links { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<!-- MENU LATERAL AZUL MARINHO -->
<aside class="sidebar">
    <div>
        <div class="brand">
            <div class="brand-icon">E</div>
            <div class="brand-text">
                <strong>Banco EEP</strong>
                <span>Painel Escolar</span>
            </div>
        </div>

        <ul class="menu-list">
            <li>
                <button class="menu-btn <?php echo $aba_ativa === 'dashboard' ? 'active' : ''; ?>" id="btn-dashboard" onclick="abrirAba('dashboard')">
                    <span class="menu-left">⊞ Dashboard</span>
                    <span>›</span>
                </button>
            </li>
            <li>
                <button class="menu-btn <?php echo $aba_ativa === 'alunos' ? 'active' : ''; ?>" id="btn-alunos" onclick="abrirAba('alunos')">
                    <span class="menu-left">🎓 Alunos & Cartões</span>
                </button>
            </li>
            <li>
                <button class="menu-btn <?php echo $aba_ativa === 'vendedores' ? 'active' : ''; ?>" id="btn-vendedores" onclick="abrirAba('vendedores')">
                    <span class="menu-left">🏪 Vendedores</span>
                </button>
            </li>
            <li>
                <button class="menu-btn <?php echo $aba_ativa === 'config' ? 'active' : ''; ?>" id="btn-config" onclick="abrirAba('config')">
                    <span class="menu-left">⚙️ Configurações</span>
                </button>
            </li>
        </ul>
    </div>

    <a href="?sair=1" class="btn-logout-side">🚪 Sair</a>
</aside>

<!-- ÁREA DE CONTEÚDO PRINCIPAL -->
<main class="main-area">

    <?php if (!empty($msg)): ?>
        <div style="padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:13px; font-weight:700;
            background:<?php echo $tipo_msg === 'sucesso' ? '#dcfce7' : '#fee2e2'; ?>;
            color:<?php echo $tipo_msg === 'sucesso' ? '#166534' : '#b91c1c'; ?>;">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <!-- ABA 1: DASHBOARD -->
    <div id="aba-dashboard" class="tela <?php echo $aba_ativa === 'dashboard' ? 'active' : ''; ?>">
        <div class="page-header">
            <div>
                <h1>Dashboard</h1>
                <p><?php echo htmlspecialchars($escola_nome); ?> • Guarulhos – SP</p>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-ico" style="background:#eff6ff; color:#1d4ed8;">🎓</div>
                <strong><?php echo $total_alunos; ?></strong>
                <span>Alunos cadastrados</span>
            </div>
            <div class="kpi-card">
                <div class="kpi-ico" style="background:#ecfdf5; color:#059669;">🏪</div>
                <strong><?php echo count($vendedores_ativos); ?></strong>
                <span>Vendedores ativos / <?php echo count($vendedores); ?></span>
            </div>
            <div class="kpi-card">
                <div class="kpi-ico" style="background:#f3e8ff; color:#7c3aed;">💳</div>
                <strong><?php echo $total_alunos; ?></strong>
                <span>Cartões disponíveis</span>
            </div>
            <div class="kpi-card">
                <div class="kpi-ico" style="background:#fff7ed; color:#ea580c;">💲</div>
                <strong>R$ <?php echo number_format($movimentado_hoje, 2, ',', '.'); ?></strong>
                <span>Movimentado hoje</span>
            </div>
        </div>

        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:22px; margin-bottom:20px;">
            <span style="font-size:12px; color:#64748b; font-weight:700;">↗ Saldo total em contas estudantis</span>
            <h2 style="font-size:28px; font-weight:800; color:#0f172a; margin-top:4px;">
                R$ <?php echo number_format($saldo_circulacao, 2, ',', '.'); ?>
            </h2>
        </div>

        <div class="quick-links">
            <div class="q-card" onclick="abrirAba('alunos')">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:10px; background:#eff6ff; color:#1d4ed8; display:flex; align-items:center; justify-content:center; font-size:18px;">🪪</div>
                    <div>
                        <strong style="display:block; font-size:14px;">Emitir Cartões (SUS)</strong>
                        <span style="font-size:12px; color:#64748b;"><?php echo $total_alunos; ?> estudantes prontos</span>
                    </div>
                </div>
                <span>→</span>
            </div>

            <div class="q-card" onclick="abrirAba('vendedores')">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:10px; background:#ecfdf5; color:#059669; display:flex; align-items:center; justify-content:center; font-size:18px;">🏪</div>
                    <div>
                        <strong style="display:block; font-size:14px;">Vendedores / Cantinas</strong>
                        <span style="font-size:12px; color:#64748b;"><?php echo count($vendedores); ?> cadastrados</span>
                    </div>
                </div>
                <span>→</span>
            </div>

            <div class="q-card" onclick="abrirAba('config')">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div style="width:40px; height:40px; border-radius:10px; background:#f8fafc; color:#334155; display:flex; align-items:center; justify-content:center; font-size:18px;">⚙️</div>
                    <div>
                        <strong style="display:block; font-size:14px;">Dados da Escola</strong>
                        <span style="font-size:12px; color:#64748b;">Configurações institucionais</span>
                    </div>
                </div>
                <span>→</span>
            </div>
        </div>
    </div>
    <!-- ABA 2: GESTÃO DE ALUNOS & IMPRESSÃO DE CARTÃO -->
    <div id="aba-alunos" class="tela <?php echo $aba_ativa === 'alunos' ? 'active' : ''; ?>">
        <div class="page-header">
            <div>
                <h1>Gestão de Alunos</h1>
                <p><?php echo $total_alunos; ?> estudantes cadastrados • Clique em <strong>Imprimir Cartão</strong> para gerar a folha sulfite com QR Code</p>
            </div>
        </div>

        <input type="text" id="busca-aluno" class="search-bar" placeholder="🔍 Buscar por nome, RA ou CPF..." onkeyup="filtrarAlunos()">

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>CPF</th>
                        <th>Responsável</th>
                        <th>Saldo</th>
                        <th>Cartão Escolar</th>
                    </tr>
                </thead>
                <tbody id="tabela-alunos">
                    <?php if ($total_alunos > 0): ?>
                        <?php foreach ($alunos as $al): 
                            $nome_a = $al['nome_completo'] ?? 'Estudante';
                            $iniciais = strtoupper(substr($nome_a, 0, 2));
                        ?>
                            <tr class="linha-aluno">
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <?php if (!empty($al['foto'])): ?>
                                            <img src="../<?php echo htmlspecialchars($al['foto']); ?>" class="avatar-sm" alt="">
                                        <?php else: ?>
                                            <div class="avatar-sm"><?php echo $iniciais; ?></div>
                                        <?php endif; ?>
                                        <div>
                                            <strong style="display:block; color:#0f172a;"><?php echo htmlspecialchars($nome_a); ?></strong>
                                            <span style="font-size:12px; color:#64748b;">RA: <?php echo htmlspecialchars($al['ra'] ?? $al['id']); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:#475569;"><?php echo htmlspecialchars($al['cpf'] ?? '-'); ?></td>
                                <td style="color:#475569;"><?php echo htmlspecialchars($al['nome_responsavel'] ?? 'Vinculado no app'); ?></td>
                                <td style="font-weight:700; color:#0f172a;">R$ <?php echo number_format($al['saldo'] ?? 0, 2, ',', '.'); ?></td>
                                <td>
                                    <a href="imprimir-cartao.php?id=<?php echo $al['id']; ?>" target="_blank" class="btn-cartao">
                                        🪪 Imprimir Cartão
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding:30px; color:#94a3b8;">Nenhum estudante cadastrado ainda.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ABA 3: VENDEDORES / CANTINAS -->
    <div id="aba-vendedores" class="tela <?php echo $aba_ativa === 'vendedores' ? 'active' : ''; ?>">
        <div class="page-header">
            <div>
                <h1>Vendedores / Cantinas</h1>
                <p><?php echo count($vendedores_ativos); ?> ativos • <?php echo count($vendedores_pendentes); ?> aguardando aprovação</p>
            </div>
        </div>

        <?php foreach ($vendedores as $v): 
            $st = $v['status'] ?? 'ativo';
        ?>
            <div style="background:<?php echo $st === 'pendente' ? '#fefce8' : '#fff'; ?>; border:1px solid <?php echo $st === 'pendente' ? '#fde047' : '#e2e8f0'; ?>; border-radius:16px; padding:18px 20px; margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div style="display:flex; align-items:center; gap:14px;">
                        <div style="width:42px; height:42px; border-radius:12px; background:#ecfdf5; color:#059669; display:flex; align-items:center; justify-content:center; font-size:20px;">🏪</div>
                        <div>
                            <strong style="font-size:15px; color:#0f172a;"><?php echo htmlspecialchars($v['estabelecimento']); ?></strong>
                            <span style="margin-left:8px; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:700;
                                background:<?php echo $st === 'ativo' ? '#dcfce7' : ($st === 'pendente' ? '#fef08a' : '#fee2e2'); ?>;
                                color:<?php echo $st === 'ativo' ? '#166534' : ($st === 'pendente' ? '#854d0e' : '#b91c1c'); ?>;">
                                <?php echo ucfirst($st); ?>
                            </span>
                            <div style="font-size:12px; color:#64748b; margin-top:3px;">
                                Responsável: <?php echo htmlspecialchars($v['nome']); ?> • CPF: <?php echo htmlspecialchars($v['cpf']); ?>
                            </div>
                        </div>
                    </div>

                    <div style="text-align:right;">
                        <span style="font-size:11px; color:#64748b; display:block;">Hoje</span>
                        <strong style="font-size:16px; color:#059669;">R$ <?php echo number_format($v['vendas_hoje'], 2, ',', '.'); ?></strong>
                    </div>
                </div>

                <?php if ($st === 'pendente'): ?>
                    <div style="display:flex; gap:10px; margin-top:14px; border-top:1px solid #fef08a; padding-top:12px;">
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="acao" value="status_vendedor">
                            <input type="hidden" name="vendedor_id" value="<?php echo $v['id']; ?>">
                            <input type="hidden" name="novo_status" value="recusado">
                            <button type="submit" style="width:100%; padding:10px; background:#fff; border:1px solid #fecaca; color:#dc2626; border-radius:10px; font-weight:700; cursor:pointer;">✕ Recusar</button>
                        </form>
                        <form method="POST" style="flex:1;">
                            <input type="hidden" name="acao" value="status_vendedor">
                            <input type="hidden" name="vendedor_id" value="<?php echo $v['id']; ?>">
                            <input type="hidden" name="novo_status" value="ativo">
                            <button type="submit" style="width:100%; padding:10px; background:#16a34a; border:none; color:#fff; border-radius:10px; font-weight:700; cursor:pointer;">✓ Aprovar</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ABA 4: CONFIGURAÇÕES -->
    <div id="aba-config" class="tela <?php echo $aba_ativa === 'config' ? 'active' : ''; ?>">
        <div class="page-header">
            <div>
                <h1>Configurações Institucionais</h1>
                <p>Dados da escola e configurações do ecossistema Banco EEP</p>
            </div>
        </div>

        <div style="background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:24px; max-width:650px;">
            <form method="POST">
                <input type="hidden" name="acao" value="salvar_escola">
                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Nome da Escola</label>
                <input type="text" name="escola" value="<?php echo htmlspecialchars($escola_nome); ?>" required
                       style="width:100%; padding:12px; border:1px solid #cbd5e1; border-radius:10px; font-size:14px; margin-bottom:16px; outline:none;">

                <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:6px;">Diretor(a) / Gestor Responsável</label>
                <input type="text" value="<?php echo htmlspecialchars($nome_gestor); ?>" disabled
                       style="width:100%; padding:12px; border:1px solid #e2e8f0; border-radius:10px; font-size:14px; margin-bottom:20px; background:#f8fafc; color:#64748b;">

                <button type="submit" style="width:100%; padding:14px; background:#1e3a8a; color:#fff; border:none; border-radius:12px; font-size:15px; font-weight:700; cursor:pointer;">
                    Salvar configurações
                </button>
            </form>
        </div>
    </div>

</main>

<script>
    function abrirAba(nome) {
        document.querySelectorAll('.tela').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.menu-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('aba-' + nome).classList.add('active');
        const btn = document.getElementById('btn-' + nome);
        if (btn) btn.classList.add('active');
    }

    function filtrarAlunos() {
        const termo = document.getElementById('busca-aluno').value.toLowerCase();
        document.querySelectorAll('.linha-aluno').forEach(tr => {
            tr.style.display = tr.innerText.toLowerCase().includes(termo) ? '' : 'none';
        });
    }
</script>
</body>
</html>
