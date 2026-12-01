<?php
session_start();

if (isset($_GET['sair'])) {
    session_unset();
    session_destroy();
    header("Location: login-vendedor.php");
    exit;
}

if (!isset($_SESSION['vendedor_id'])) {
    header("Location: login-vendedor.php");
    exit;
}

require_once '../config/conexao-funcionario.php';

$id_vend = $_SESSION['vendedor_id'];
$nome = $_SESSION['vendedor_nome'] ?? 'Vendedor';
$loja = $_SESSION['vendedor_loja'] ?? 'Cantina Escolar';

$aba_ativa = 'inicio';
$msg_alerta = "";
$tipo_alerta = "";

// Buscar dados atuais do vendedor
$stmtVend = $pdo->prepare("SELECT * FROM vendedores WHERE id = ?");
$stmtVend->execute([$id_vend]);
$vendedor = $stmtVend->fetch(PDO::FETCH_ASSOC);
$saldo_total = $vendedor['saldo'] ?? 0.00;
// Pasta para salvar as fotos reais dos produtos
$pasta_uploads = '../uploads/produtos/';
if (!is_dir($pasta_uploads)) {
    mkdir($pasta_uploads, 0777, true);
}

// 1. CADASTRAR PRODUTO (COM FOTO REAL OU TIRADA PELA CÂMERA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cadastrar_produto') {
    $aba_ativa = 'produtos';
    $p_nome = trim($_POST['prod_nome'] ?? '');
    $p_cat = trim($_POST['prod_categoria'] ?? 'Lanche');
    $p_preco = floatval(str_replace(',', '.', $_POST['prod_preco'] ?? 0));
    $p_estoque = intval($_POST['prod_estoque'] ?? 0);
    $caminho_foto = null;

    // Caso 1: Enviou arquivo ou tirou foto pelo input file/camera
    if (!empty($_FILES['prod_foto']['name']) && $_FILES['prod_foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['prod_foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $novo_nome = 'prod_' . $id_vend . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['prod_foto']['tmp_name'], $pasta_uploads . $novo_nome)) {
                $caminho_foto = 'uploads/produtos/' . $novo_nome;
            }
        }
    }
    // Caso 2: Tirou foto ao vivo pela webcam do PC (base64)
    elseif (!empty($_POST['foto_webcam_base64'])) {
        $img_data = $_POST['foto_webcam_base64'];
        if (preg_match('/^data:image\/(\w+);base64,/', $img_data, $type)) {
            $img_data = substr($img_data, strpos($img_data, ',') + 1);
            $img_data = base64_decode($img_data);
            $novo_nome = 'prod_' . $id_vend . '_' . uniqid() . '.png';
            if (file_put_contents($pasta_uploads . $novo_nome, $img_data)) {
                $caminho_foto = 'uploads/produtos/' . $novo_nome;
            }
        }
    }

    if (!empty($p_nome) && $p_preco > 0) {
        $stmt = $pdo->prepare("INSERT INTO produtos_vendedor (vendedor_id, nome, categoria, preco, estoque, foto) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_vend, $p_nome, $p_cat, $p_preco, $p_estoque, $caminho_foto]);
        $msg_alerta = "Produto cadastrado com sucesso!";
        $tipo_alerta = "sucesso";
    } else {
        $msg_alerta = "Informe o nome e um preço válido.";
        $tipo_alerta = "erro";
    }
}

// 2. EXCLUIR PRODUTO
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir_produto') {
    $aba_ativa = 'produtos';
    $id_prod = intval($_POST['id_produto'] ?? 0);
    $pdo->prepare("DELETE FROM produtos_vendedor WHERE id = ? AND vendedor_id = ?")->execute([$id_prod, $id_vend]);
    $msg_alerta = "Produto removido.";
    $tipo_alerta = "sucesso";
}

// 3. FINALIZAR VENDA VIA QR CODE (ATUALIZA VENDEDOR, ESTUDANTE E RESPONSÁVEL)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'finalizar_venda_qr') {
    $aba_ativa = 'inicio';
    $codigo_lido = trim($_POST['codigo_aluno'] ?? '');
    $valor_venda = floatval(str_replace(',', '.', $_POST['valor_total_venda'] ?? 0));
    $itens_desc = trim($_POST['resumo_itens'] ?? 'Compra na Cantina');
    if (empty($itens_desc)) $itens_desc = 'Compra na Cantina';
    $ids_produtos = json_decode($_POST['ids_produtos_json'] ?? '[]', true);

    if (empty($codigo_lido) || $valor_venda <= 0) {
        $msg_alerta = "Leia o QR Code do cartão e informe o valor da venda.";
        $tipo_alerta = "erro";
    } else {
        $codigo_limpo = preg_replace('/[^0-9]/', '', $codigo_lido);
        $stmtAluno = $pdo->prepare("SELECT * FROM estudantes WHERE ra = ? OR REPLACE(REPLACE(cpf, '.', ''), '-', '') = ? OR id = ? LIMIT 1");
        $stmtAluno->execute([$codigo_lido, $codigo_limpo, $codigo_lido]);
        $aluno = $stmtAluno->fetch(PDO::FETCH_ASSOC);

        if (!$aluno) {
            $msg_alerta = "Cartão/Estudante não encontrado (" . htmlspecialchars($codigo_lido) . ").";
            $tipo_alerta = "erro";
        } elseif ($aluno['saldo'] < $valor_venda) {
            $msg_alerta = "Saldo insuficiente de " . $aluno['nome_completo'] . " (Saldo: R$ " . number_format($aluno['saldo'], 2, ',', '.') . ").";
            $tipo_alerta = "erro";
        } elseif ($aluno['limite_diario'] > 0 && $valor_venda > $aluno['limite_diario']) {
            $msg_alerta = "Valor acima do limite diário de R$ " . number_format($aluno['limite_diario'], 2, ',', '.') . ".";
            $tipo_alerta = "erro";
        } else {
            try {
                $pdo->beginTransaction();

                // Desconta do estudante e credita no vendedor
                $pdo->prepare("UPDATE estudantes SET saldo = saldo - ? WHERE id = ?")->execute([$valor_venda, $aluno['id']]);
                $pdo->prepare("UPDATE vendedores SET saldo = saldo + ? WHERE id = ?")->execute([$valor_venda, $id_vend]);

                // Baixa estoque dos produtos vendidos
                if (is_array($ids_produtos)) {
                    $stmtEst = $pdo->prepare("UPDATE produtos_vendedor SET estoque = GREATEST(0, estoque - 1) WHERE id = ? AND vendedor_id = ?");
                    foreach ($ids_produtos as $pid) {
                        $stmtEst->execute([intval($pid), $id_vend]);
                    }
                }

                // Busca responsável vinculado ao estudante
                $stmtResp = $pdo->prepare("SELECT responsavel_id FROM responsavel_filhos WHERE estudante_id = ? LIMIT 1");
                $stmtResp->execute([$aluno['id']]);
                $resp_id = $stmtResp->fetchColumn() ?: null;

                // Grava no extrato (aparece no extrato do Estudante, do Responsável e do Vendedor)
                $desc_final = $itens_desc . " • " . $loja;
                $stmtTx = $pdo->prepare("INSERT INTO transacoes (estudante_id, responsavel_id, vendedor_id, descricao, valor, tipo, data_hora) VALUES (?, ?, ?, ?, ?, 'saida', NOW())");
                $stmtTx->execute([$aluno['id'], $resp_id, $id_vend, $desc_final, $valor_venda]);

                $pdo->commit();
                $saldo_total += $valor_venda;
                $msg_alerta = "✅ Venda de R$ " . number_format($valor_venda, 2, ',', '.') . " paga por " . $aluno['nome_completo'] . "!";
                $tipo_alerta = "sucesso";
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg_alerta = "Erro ao processar venda: " . $e->getMessage();
                $tipo_alerta = "erro";
            }
        }
    }
}
// 4. SALVAR CONFIGURAÇÕES DA LOJA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar_config') {
    $aba_ativa = 'config';
    $novo_estab = trim($_POST['estabelecimento'] ?? $loja);
    $nova_chave = trim($_POST['chave_pix'] ?? '');
    $pdo->prepare("UPDATE vendedores SET estabelecimento = ?, chave_pix = ? WHERE id = ?")->execute([$novo_estab, $nova_chave, $id_vend]);
    $loja = $_SESSION['vendedor_loja'] = $novo_estab;
    $vendedor['chave_pix'] = $nova_chave;
    $msg_alerta = "Configurações da loja salvas com sucesso!";
    $tipo_alerta = "sucesso";
}

// 5. CONSULTAS PARA EXIBIÇÃO NAS TELAS
$hoje = $pdo->query("SELECT COUNT(*) qtd, COALESCE(SUM(valor),0) total FROM transacoes WHERE vendedor_id = $id_vend AND DATE(data_hora) = CURDATE()")->fetch(PDO::FETCH_ASSOC);
$semana = $pdo->query("SELECT COALESCE(SUM(valor),0) FROM transacoes WHERE vendedor_id = $id_vend AND YEARWEEK(data_hora, 1) = YEARWEEK(CURDATE(), 1)")->fetchColumn();
$mes = $pdo->query("SELECT COALESCE(SUM(valor),0) FROM transacoes WHERE vendedor_id = $id_vend AND MONTH(data_hora) = MONTH(CURDATE()) AND YEAR(data_hora) = YEAR(CURDATE())")->fetchColumn();

$produtos = $pdo->query("SELECT * FROM produtos_vendedor WHERE vendedor_id = $id_vend ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$estoque_baixo = array_filter($produtos, fn($p) => $p['estoque'] <= 5);

$ultimas_vendas = $pdo->query("SELECT t.*, e.nome_completo FROM transacoes t LEFT JOIN estudantes e ON t.estudante_id = e.id WHERE t.vendedor_id = $id_vend ORDER BY t.data_hora DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);

// Dados para gráficos da semana
$dias_semana = ['Mon'=>'Seg', 'Tue'=>'Ter', 'Wed'=>'Qua', 'Thu'=>'Qui', 'Fri'=>'Sex'];
$vendas_dias = ['Seg'=>0, 'Ter'=>0, 'Qua'=>0, 'Thu'=>0, 'Fri'=>0];
$resDias = $pdo->query("SELECT DATE_FORMAT(data_hora, '%a') dia, SUM(valor) total FROM transacoes WHERE vendedor_id = $id_vend AND YEARWEEK(data_hora, 1) = YEARWEEK(CURDATE(), 1) GROUP BY dia")->fetchAll(PDO::FETCH_ASSOC);
foreach ($resDias as $rd) {
    if (isset($dias_semana[$rd['dia']])) {
        $vendas_dias[$dias_semana[$rd['dia']]] = floatval($rd['total']);
    }
}
$max_dia = max(1, max($vendas_dias));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Vendedor - Banco EEP</title>
    <script src="https://unpkg.com"></script>

    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Roboto, Arial, sans-serif; margin: 0; padding: 0; }
        body { background-color: #eef1f6; color: #0f172a; display: flex; justify-content: center; }
        .app-wrapper { width: 100%; max-width: 480px; min-height: 100vh; background-color: #f8fafc; padding-bottom: 85px; position: relative; box-shadow: 0 0 25px rgba(0,0,0,0.08); }
        .top-orange { background: linear-gradient(160deg, #c2410c 0%, #ea580c 60%, #f97316 100%); color: #fff; padding: 22px 18px 26px; }
        .top-title-bar { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; }
        .top-title-bar h1 { font-size: 17px; font-weight: 700; }
        .top-title-bar p { font-size: 12px; color: #ffedd5; margin-top: 2px; }
        .btn-sair { background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; padding: 5px 12px; border-radius: 16px; font-size: 12px; font-weight: 600; }
        .two-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .glass-box { background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.22); border-radius: 14px; padding: 14px; }
        .glass-box small { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #ffedd5; font-weight: 700; }
        .glass-box strong { display: block; font-size: 21px; font-weight: 800; margin: 4px 0; }
        .glass-box span { font-size: 11px; color: #fed7aa; }
        .content { padding: 16px; }
        .btn-nova-venda { width: 100%; background: linear-gradient(135deg, #ea580c 0%, #f97316 100%); color: #fff; border: none; border-radius: 16px; padding: 16px 18px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 6px 16px rgba(234, 88, 12, 0.28); cursor: pointer; margin-bottom: 16px; text-align: left; }
        .nv-left { display: flex; align-items: center; gap: 14px; }
        .nv-icon { width: 42px; height: 42px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .nv-left strong { display: block; font-size: 16px; font-weight: 700; }
        .nv-left span { font-size: 12px; color: #ffedd5; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
        .stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px 8px; text-align: center; }
        .stat-icon { width: 28px; height: 28px; margin: 0 auto 6px; border-radius: 8px; background: #fff7ed; color: #ea580c; display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .stat-card strong { display: block; font-size: 13px; font-weight: 800; color: #0f172a; }
        .stat-card span { font-size: 11px; color: #64748b; }
        .alert-stock { background: #fefce8; border: 1px solid #fde047; border-radius: 14px; padding: 12px 14px; margin-bottom: 18px; font-size: 12px; color: #854d0e; }
        .alert-stock strong { display: block; font-size: 13px; margin-bottom: 4px; }
        .sec-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .sec-head h3 { font-size: 16px; font-weight: 800; color: #0f172a; }
        .sec-head button { background: none; border: none; color: #ea580c; font-size: 12px; font-weight: 700; cursor: pointer; }
        .sale-row { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px 14px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .sale-left { display: flex; align-items: center; gap: 12px; }
        .initials { width: 38px; height: 38px; border-radius: 50%; background: #ffedd5; color: #c2410c; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; }
        .sale-info strong { display: block; font-size: 14px; color: #0f172a; }
        .sale-info span { font-size: 11px; color: #64748b; }
        .sale-val { color: #16a34a; font-weight: 800; font-size: 14px; }
        .card-white { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px; margin-bottom: 14px; }
        .lbl { display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        .inp { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 15px; margin-bottom: 12px; outline: none; background: #f8fafc; }
        .inp:focus { border-color: #ea580c; background: #fff; }
        .btn-orange { width: 100%; padding: 14px; background: #ea580c; color: #fff; border: none; border-radius: 12px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .bottom-nav { position: fixed; bottom: 0; width: 100%; max-width: 480px; background: #fff; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-around; padding: 8px 0; z-index: 100; }
        .nav-btn { background: none; border: none; display: flex; flex-direction: column; align-items: center; gap: 3px; color: #94a3b8; font-size: 11px; font-weight: 600; cursor: pointer; flex: 1; }
        .nav-btn.active { color: #ea580c; }
        .nav-btn span.ico { font-size: 18px; }
        .tela { display: none; }
        .tela.active { display: block; }
    </style>
</head>
<body>
<div class="app-wrapper">

    <?php if (!empty($msg_alerta)): ?>
        <div style="padding:12px 16px; font-size:13px; font-weight:700; text-align:center;
            background:<?php echo $tipo_alerta === 'sucesso' ? '#dcfce7' : '#fee2e2'; ?>;
            color:<?php echo $tipo_alerta === 'sucesso' ? '#166534' : '#b91c1c'; ?>;">
            <?php echo htmlspecialchars($msg_alerta); ?>
        </div>
    <?php endif; ?>

    <!-- TELA 1: INÍCIO (IGUAL À FOTO 1 EM LARANJA) -->
    <div id="tela-inicio" class="tela <?php echo $aba_ativa === 'inicio' ? 'active' : ''; ?>">
        <div class="top-orange">
            <div class="top-title-bar">
                <div>
                    <h1><?php echo htmlspecialchars($loja); ?></h1>
                    <p>Operador: <?php echo htmlspecialchars($nome); ?></p>
                </div>
                <a href="?sair=1" class="btn-sair">Sair</a>
            </div>
            <div class="two-cards">
                <div class="glass-box">
                    <small>HOJE</small>
                    <strong>R$ <?php echo number_format($hoje['total'], 2, ',', '.'); ?></strong>
                    <span><?php echo $hoje['qtd']; ?> vendas</span>
                </div>
                <div class="glass-box">
                    <small>SALDO TOTAL</small>
                    <strong>R$ <?php echo number_format($saldo_total, 2, ',', '.'); ?></strong>
                    <span>disponível</span>
                </div>
            </div>
        </div>

        <div class="content">
            <button class="btn-nova-venda" onclick="mudarTela('venda')">
                <div class="nv-left">
                    <div class="nv-icon">🛒</div>
                    <div>
                        <strong>Nova Venda</strong>
                        <span>Abrir PDV e ler QR Code</span>
                    </div>
                </div>
                <span style="font-size:20px;">→</span>
            </button>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📈</div>
                    <strong>R$ <?php echo number_format($semana, 2, ',', '.'); ?></strong>
                    <span>Semana</span>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💲</div>
                    <strong>R$ <?php echo number_format($mes, 2, ',', '.'); ?></strong>
                    <span>Mês</span>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <strong><?php echo count($produtos); ?></strong>
                    <span>Produtos</span>
                </div>
            </div>

            <?php if (count($estoque_baixo) > 0): ?>
                <div class="alert-stock">
                    <strong>⚠️ Estoque baixo</strong>
                    <?php foreach ($estoque_baixo as $eb): ?>
                        <div>🔸 <?php echo htmlspecialchars($eb['nome']); ?>: apenas <?php echo $eb['estoque']; ?> unidades</div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="sec-head">
                <h3>Últimas vendas</h3>
                <button onclick="mudarTela('relatorios')">Ver relatórios</button>
            </div>

            <?php if (count($ultimas_vendas) > 0): ?>
                <?php foreach ($ultimas_vendas as $uv): 
                    $nome_al = $uv['nome_completo'] ?? 'Estudante';
                    $iniciais = strtoupper(substr($nome_al, 0, 2));
                ?>
                    <div class="sale-row">
                        <div class="sale-left">
                            <div class="initials"><?php echo $iniciais; ?></div>
                            <div class="sale-info">
                                <strong><?php echo htmlspecialchars($nome_al); ?></strong>
                                <span><?php echo htmlspecialchars($uv['descricao']); ?> • <?php echo date('H:i', strtotime($uv['data_hora'])); ?></span>
                            </div>
                        </div>
                        <div class="sale-val">+R$ <?php echo number_format($uv['valor'], 2, ',', '.'); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; color:#94a3b8; font-size:13px; padding:16px 0;">Nenhuma venda registrada ainda.</p>
            <?php endif; ?>
        </div>
    </div>
    <!-- TELA 2: NOVA VENDA / PDV (IGUAL À FOTO 2 EM LARANJA) -->
    <div id="tela-venda" class="tela <?php echo $aba_ativa === 'venda' ? 'active' : ''; ?>">
        <div class="top-orange" style="padding-bottom:20px;">
            <div class="top-title-bar" style="margin-bottom:14px;">
                <button type="button" onclick="mudarTela('inicio')" style="background:none; border:none; color:#fff; font-size:16px; font-weight:700; cursor:pointer;">
                    ← Nova Venda
                </button>
                <button type="button" onclick="limparCarrinho()" style="background:rgba(255,255,255,0.2); border:none; color:#fff; padding:4px 10px; border-radius:12px; font-size:11px; cursor:pointer;">
                    Limpar
                </button>
            </div>
            <div class="glass-box" style="text-align:center;">
                <small>TOTAL DA VENDA</small>
                <strong id="display-total-venda" style="font-size:32px;">R$ 0,00</strong>
                <span id="display-itens-resumo">Nenhum item selecionado</span>
            </div>
        </div>

        <div class="content">
            <div style="font-size:11px; font-weight:800; color:#64748b; text-transform:uppercase; margin-bottom:10px;">CARDÁPIO RÁPIDO</div>

            <?php if (count($produtos) > 0): ?>
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:10px; margin-bottom:16px;">
                    <?php foreach ($produtos as $p): ?>
                        <button type="button" onclick="adicionarItem(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars(addslashes($p['nome'])); ?>', <?php echo $p['preco']; ?>)"
                                style="background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:10px 6px; text-align:center; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.03);">
                            <?php if (!empty($p['foto'])): ?>
                                <img src="../<?php echo htmlspecialchars($p['foto']); ?>" alt="" style="width:42px; height:42px; object-fit:cover; border-radius:10px; margin:0 auto 6px; display:block;">
                            <?php else: ?>
                                <div style="width:42px; height:42px; background:#fff7ed; color:#ea580c; border-radius:10px; margin:0 auto 6px; display:flex; align-items:center; justify-content:center; font-size:20px;">🍔</div>
                            <?php endif; ?>
                            <strong style="display:block; font-size:12px; color:#0f172a; line-height:1.2;"><?php echo htmlspecialchars($p['nome']); ?></strong>
                            <span style="font-size:11px; color:#ea580c; font-weight:700;">R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card-white" style="text-align:center; font-size:13px; color:#64748b;">
                    Nenhum produto cadastrado ainda. Você pode digitar um valor manual abaixo ou cadastrar produtos na aba <strong>Produtos</strong>.
                </div>
            <?php endif; ?>

            <div class="card-white">
                <label class="lbl">Ou digite um valor manualmente (R$)</label>
                <input type="number" id="input-valor-manual" class="inp" step="0.01" min="0" placeholder="R$ 0,00" oninput="atualizarValorManual()">
            </div>

            <button type="button" class="btn-orange" onclick="abrirScannerQR()" style="margin-top:8px; font-size:16px;">
                📷 Ler QR Code do Estudante →
            </button>
        </div>
    </div>

    <!-- TELA MODAL: SCANNER DE CÂMERA QR CODE (IGUAL À FOTO 6) -->
    <div id="tela-scanner" style="display:none; position:fixed; inset:0; background:#0f172a; color:#fff; z-index:999; flex-direction:column; justify-content:space-between; padding:20px; max-width:480px; margin:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <button type="button" onclick="fecharScannerQR()" style="background:rgba(255,255,255,0.12); border:none; color:#fff; width:38px; height:38px; border-radius:50%; font-size:18px; cursor:pointer;">←</button>
            <strong style="font-size:17px;">Cobrar por QR Code</strong>
            <button type="button" onclick="trocarCamera()" title="Trocar Câmera" style="background:rgba(255,255,255,0.12); border:none; color:#fff; width:38px; height:38px; border-radius:50%; font-size:16px; cursor:pointer;">🔄</button>
        </div>

        <div style="text-align:center; margin:10px 0;">
            <span style="font-size:12px; color:#94a3b8;">Valor a cobrar do cartão:</span>
            <div id="scanner-valor-display" style="font-size:26px; font-weight:800; color:#fb923c;">R$ 0,00</div>
        </div>

        <!-- Área onde a câmera real abre -->
        <div style="position:relative; width:100%; height:260px; border-radius:18px; overflow:hidden; border:2px solid #ea580c; background:#1e293b; display:flex; align-items:center; justify-content:center;">
            <video id="video-scanner" autoplay playsinline muted style="width:100%; height:100%; object-fit:cover;"></video>
            <div style="position:absolute; width:180px; height:180px; border:2px solid #fb923c; border-radius:16px; box-shadow:0 0 0 9999px rgba(15,23,42,0.45); pointer-events:none;"></div>
            <p id="msg-cam-scanner" style="position:absolute; color:#fb923c; font-size:12px; text-align:center; padding:16px; display:none;"></p>
        </div>

        <p style="text-align:center; font-size:12px; color:#cbd5e1; margin:10px 0;">
            Aponte a câmera do celular ou computador para o QR Code do cartão do estudante
        </p>

        <!-- Formulário oculto que envia a venda ao ler o QR Code -->
        <form id="form-finalizar-venda" method="POST">
            <input type="hidden" name="acao" value="finalizar_venda_qr">
            <input type="hidden" name="codigo_aluno" id="hidden-codigo-aluno">
            <input type="hidden" name="valor_total_venda" id="hidden-valor-venda">
            <input type="hidden" name="resumo_itens" id="hidden-resumo-itens">
            <input type="hidden" name="ids_produtos_json" id="hidden-ids-produtos">

            <!-- Opção rápida para digitar RA/CPF ou simular leitura no PC -->
            <div style="display:flex; gap:8px; margin-bottom:10px;">
                <input type="text" id="input-ra-manual" placeholder="Ou digite o RA / CPF do aluno" 
                       style="flex:1; padding:12px; border-radius:10px; border:1px solid #334155; background:#1e293b; color:#fff; font-size:13px; outline:none;">
                <button type="button" onclick="confirmarPorTexto()" style="padding:0 16px; background:#ea580c; color:#fff; border:none; border-radius:10px; font-weight:700; font-size:13px; cursor:pointer;">
                    Cobrar
                </button>
            </div>
        </form>
    </div>
    <!-- TELA 3: PRODUTOS (COM FOTO REAL E TIRAR FOTO PELA CÂMERA - IGUAL À FOTO 3 EM LARANJA) -->
    <div id="tela-produtos" class="tela <?php echo $aba_ativa === 'produtos' ? 'active' : ''; ?>">
        <div class="top-orange" style="padding-bottom:20px;">
            <div class="top-title-bar" style="margin-bottom:0;">
                <div>
                    <h1>📦 Produtos</h1>
                    <p><?php echo count($produtos); ?> produtos cadastrados</p>
                </div>
                <button type="button" onclick="toggleFormProduto()" style="background:rgba(255,255,255,0.22); border:none; color:#fff; width:36px; height:36px; border-radius:50%; font-size:22px; font-weight:700; cursor:pointer;">
                    +
                </button>
            </div>
        </div>

        <div class="content">
            <!-- Formulário de Novo Produto (abre ao clicar no + ou se não houver produtos) -->
            <div id="box-novo-produto" class="card-white" style="display:<?php echo count($produtos) === 0 ? 'block' : 'none'; ?>; border:2px solid #fdba74;">
                <h3 style="font-size:15px; margin-bottom:12px; color:#c2410c;">➕ Cadastrar Novo Produto</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="cadastrar_produto">
                    <input type="hidden" name="foto_webcam_base64" id="foto_webcam_base64">

                    <label class="lbl">Nome do Produto</label>
                    <input type="text" name="prod_nome" class="inp" placeholder="Ex: Salgado Assado" required>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div>
                            <label class="lbl">Preço (R$)</label>
                            <input type="number" name="prod_preco" class="inp" step="0.01" min="0.01" placeholder="6,00" required>
                        </div>
                        <div>
                            <label class="lbl">Estoque Inicial</label>
                            <input type="number" name="prod_estoque" class="inp" value="20" min="0" required>
                        </div>
                    </div>

                    <label class="lbl">Categoria</label>
                    <input type="text" name="prod_categoria" class="inp" placeholder="Ex: Lanche, Bebida, Doce" value="Lanche">

                    <label class="lbl">Foto Real do Produto</label>
                    <div style="display:flex; gap:8px; margin-bottom:12px;">
                        <label style="flex:1; background:#fff7ed; border:1px dashed #ea580c; color:#ea580c; padding:10px; border-radius:10px; text-align:center; font-size:12px; font-weight:700; cursor:pointer;">
                            🖼️ Escolher Imagem
                            <input type="file" name="prod_foto" accept="image/*" capture="environment" style="display:none;" onchange="previewArquivo(this)">
                        </label>
                        <button type="button" onclick="abrirCameraProduto()" style="flex:1; background:#ea580c; border:none; color:#fff; padding:10px; border-radius:10px; font-size:12px; font-weight:700; cursor:pointer;">
                            📷 Tirar Foto Agora
                        </button>
                    </div>

                    <!-- Área da Câmera ao Vivo para Foto do Produto (PC e Celular) -->
                    <div id="area-cam-produto" style="display:none; text-align:center; margin-bottom:12px; background:#0f172a; padding:10px; border-radius:12px;">
                        <video id="video-produto" autoplay playsinline style="width:100%; border-radius:8px; max-height:220px; object-fit:cover;"></video>
                        <canvas id="canvas-produto" style="display:none;"></canvas>
                        <div style="display:flex; gap:8px; margin-top:8px;">
                            <button type="button" onclick="capturarFotoProduto()" style="flex:1; padding:10px; background:#16a34a; color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">📸 Capturar Foto</button>
                            <button type="button" onclick="fecharCameraProduto()" style="padding:10px 14px; background:#dc2626; color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">X</button>
                        </div>
                    </div>

                    <!-- Prévia da foto escolhida ou tirada -->
                    <div id="preview-box" style="display:none; text-align:center; margin-bottom:12px;">
                        <img id="img-preview" src="" style="width:90px; height:90px; object-fit:cover; border-radius:12px; border:2px solid #ea580c;">
                        <div style="font-size:11px; color:#16a34a; font-weight:700; margin-top:4px;">✅ Foto pronta!</div>
                    </div>

                    <button type="submit" class="btn-orange">Salvar Produto</button>
                </form>
            </div>

            <!-- Lista de Produtos Cadastrados -->
            <?php foreach ($produtos as $p): ?>
                <div class="sale-row">
                    <div class="sale-left">
                        <?php if (!empty($p['foto'])): ?>
                            <img src="../<?php echo htmlspecialchars($p['foto']); ?>" alt="" style="width:46px; height:46px; object-fit:cover; border-radius:12px; border:1px solid #e2e8f0;">
                        <?php else: ?>
                            <div style="width:46px; height:46px; border-radius:12px; background:#fff7ed; color:#ea580c; display:flex; align-items:center; justify-content:center; font-size:20px;">🍔</div>
                        <?php endif; ?>
                        <div class="sale-info">
                            <strong><?php echo htmlspecialchars($p['nome']); ?></strong>
                            <span><?php echo htmlspecialchars($p['categoria']); ?> • Estoque: <?php echo $p['estoque']; ?></span>
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="color:#ea580c; font-weight:800; font-size:14px;">R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?></span>
                        <form method="POST" style="margin:0;" onsubmit="return confirm('Remover este produto?');">
                            <input type="hidden" name="acao" value="excluir_produto">
                            <input type="hidden" name="id_produto" value="<?php echo $p['id']; ?>">
                            <button type="submit" style="background:#fee2e2; color:#dc2626; border:none; width:28px; height:28px; border-radius:50%; font-weight:700; cursor:pointer;">✕</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- TELA 4: RELATÓRIOS (IGUAL À FOTO 4 EM LARANJA) -->
    <div id="tela-relatorios" class="tela <?php echo $aba_ativa === 'relatorios' ? 'active' : ''; ?>">
        <div class="top-orange">
            <div class="top-title-bar" style="margin-bottom:14px;">
                <h1>📊 Relatórios</h1>
            </div>
            <div class="two-cards">
                <div class="glass-box">
                    <small>ESTA SEMANA</small>
                    <strong>R$ <?php echo number_format($semana, 2, ',', '.'); ?></strong>
                </div>
                <div class="glass-box">
                    <small>ESTE MÊS</small>
                    <strong>R$ <?php echo number_format($mes, 2, ',', '.'); ?></strong>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="card-white">
                <h3 style="font-size:14px; font-weight:800; margin-bottom:16px;">Vendas por dia (semana atual)</h3>
                <div style="display:flex; justify-content:space-around; align-items:flex-end; height:130px; padding-top:10px;">
                    <?php foreach ($vendas_dias as $dia => $val): 
                        $altura = max(18, round(($val / $max_dia) * 100));
                    ?>
                        <div style="text-align:center; width:16%;">
                            <div style="font-size:10px; color:#64748b; margin-bottom:4px;">R$<?php echo number_format($val, 0); ?></div>
                            <div style="height:<?php echo $altura; ?>px; background:linear-gradient(180deg, #f97316, #ea580c); border-radius:8px; width:100%;"></div>
                            <div style="font-size:11px; font-weight:700; color:#475569; margin-top:6px;"><?php echo $dia; ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card-white">
                <h3 style="font-size:14px; font-weight:800; margin-bottom:12px;">Histórico completo de vendas</h3>
                <?php foreach ($ultimas_vendas as $uv): ?>
                    <div class="tx-item" style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f1f5f9;">
                        <div>
                            <strong style="font-size:13px; display:block;"><?php echo htmlspecialchars($uv['nome_completo'] ?? 'Estudante'); ?></strong>
                            <span style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($uv['descricao']); ?> • <?php echo date('d/m H:i', strtotime($uv['data_hora'])); ?></span>
                        </div>
                        <strong style="color:#16a34a; font-size:13px;">+R$ <?php echo number_format($uv['valor'], 2, ',', '.'); ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- TELA 5: CONFIGURAÇÕES DA LOJA (IGUAL À FOTO 5 EM LARANJA) -->
    <div id="tela-config" class="tela <?php echo $aba_ativa === 'config' ? 'active' : ''; ?>">
        <div class="top-orange">
            <div class="top-title-bar" style="margin-bottom:0;">
                <h1>⚙️ Configurações da Loja</h1>
            </div>
        </div>

        <div class="content">
            <form method="POST">
                <input type="hidden" name="acao" value="salvar_config">

                <div class="card-white">
                    <h3 style="font-size:14px; font-weight:800; margin-bottom:12px;">Informações da loja</h3>
                    <label class="lbl">Nome do estabelecimento</label>
                    <input type="text" name="estabelecimento" class="inp" value="<?php echo htmlspecialchars($loja); ?>" required>

                    <label class="lbl">Chave Pix para recebimentos/saques</label>
                    <input type="text" name="chave_pix" class="inp" value="<?php echo htmlspecialchars($vendedor['chave_pix'] ?? ''); ?>" placeholder="CPF, E-mail ou Telefone">
                </div>

                <div class="card-white">
                    <h3 style="font-size:14px; font-weight:800; margin-bottom:12px;">Preferências</h3>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid #f1f5f9;">
                        <div>
                            <strong style="font-size:13px; display:block;">Aceitar pagamentos por QR Code</strong>
                            <span style="font-size:11px; color:#64748b;">Leitura do cartão escolar do estudante</span>
                        </div>
                        <input type="checkbox" checked style="width:18px; height:18px; accent-color:#ea580c;">
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:10px;">
                        <div>
                            <strong style="font-size:13px; display:block;">Atualizar extrato do responsável</strong>
                            <span style="font-size:11px; color:#64748b;">Notificar compras automaticamente</span>
                        </div>
                        <input type="checkbox" checked style="width:18px; height:18px; accent-color:#ea580c;">
                    </div>
                </div>

                <button type="submit" class="btn-orange">Salvar configurações</button>
            </form>

            <a href="?sair=1" style="display:block; text-align:center; padding:14px; margin-top:12px; background:#fee2e2; color:#dc2626; border-radius:12px; font-size:14px; font-weight:700; text-decoration:none;">
                🚪 Sair da conta
            </a>
        </div>
    </div>

    <!-- MENU INFERIOR FIXO (5 ABAS IGUAL À REFERÊNCIA EM LARANJA) -->
    <nav class="bottom-nav">
        <button class="nav-btn <?php echo $aba_ativa === 'inicio' ? 'active' : ''; ?>" id="nav-inicio" onclick="mudarTela('inicio')">
            <span class="ico">⊞</span>
            <span>Início</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'venda' ? 'active' : ''; ?>" id="nav-venda" onclick="mudarTela('venda')">
            <span class="ico">🛒</span>
            <span>Venda</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'produtos' ? 'active' : ''; ?>" id="nav-produtos" onclick="mudarTela('produtos')">
            <span class="ico">📦</span>
            <span>Produtos</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'relatorios' ? 'active' : ''; ?>" id="nav-relatorios" onclick="mudarTela('relatorios')">
            <span class="ico">📊</span>
            <span>Relatórios</span>
        </button>
        <button class="nav-btn <?php echo $aba_ativa === 'config' ? 'active' : ''; ?>" id="nav-config" onclick="mudarTela('config')">
            <span class="ico">⚙️</span>
            <span>Config.</span>
        </button>
    </nav>
</div>
<script>
    // NAVEGAÇÃO ENTRE ABAS
    function mudarTela(nome) {
        document.querySelectorAll('.tela').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tela-' + nome).classList.add('active');
        const nav = document.getElementById('nav-' + nome);
        if (nav) nav.classList.add('active');
    }

    // LÓGICA DO CARRINHO / PDV (TELA VENDA)
    let carrinho = [];
    let totalVenda = 0;

    function adicionarItem(id, nome, preco) {
        carrinho.push({ id, nome, preco });
        document.getElementById('input-valor-manual').value = '';
        recalcularVenda();
    }

    function atualizarValorManual() {
        carrinho = [];
        const val = parseFloat(document.getElementById('input-valor-manual').value) || 0;
        totalVenda = val;
        document.getElementById('display-total-venda').innerText = 'R$ ' + totalVenda.toFixed(2).replace('.', ',');
        document.getElementById('display-itens-resumo').innerText = val > 0 ? 'Valor avulso digitado' : 'Nenhum item selecionado';
    }

    function limparCarrinho() {
        carrinho = [];
        totalVenda = 0;
        document.getElementById('input-valor-manual').value = '';
        recalcularVenda();
    }

    function recalcularVenda() {
        totalVenda = carrinho.reduce((acc, item) => acc + item.preco, 0);
        document.getElementById('display-total-venda').innerText = 'R$ ' + totalVenda.toFixed(2).replace('.', ',');
        if (carrinho.length > 0) {
            const nomes = carrinho.map(i => i.nome).join(' + ');
            document.getElementById('display-itens-resumo').innerText = nomes;
        } else {
            document.getElementById('display-itens-resumo').innerText = 'Nenhum item selecionado';
        }
    }

    // SCANNER DE QR CODE REAL (CELULAR E COMPUTADOR)
        // SCANNER DE QR CODE NATIVO (FUNCIONA NO CELULAR E NO PC)
        let streamScanner = null;
    let intervaloLeitura = null;
    let usarCameraFrontal = false;

    function abrirScannerQR() {
        if (totalVenda <= 0) {
            alert("Selecione pelo menos um produto ou digite o valor da venda.");
            return;
        }
        document.getElementById('scanner-valor-display').innerText = 'R$ ' + totalVenda.toFixed(2).replace('.', ',');
        document.getElementById('tela-scanner').style.display = 'flex';
        iniciarLeitorQR();
    }

    async function iniciarLeitorQR() {
        const video = document.getElementById('video-scanner');
        const msg = document.getElementById('msg-cam-scanner');
        msg.style.display = 'none';

        try {
            const restricoes = usarCameraFrontal 
                ? { video: { facingMode: "user" }, audio: false }
                : { video: true, audio: false };

            streamScanner = await navigator.mediaDevices.getUserMedia(restricoes);
            video.srcObject = streamScanner;

            // Leitor nativo de QR Code do Chrome / Edge / Android
            if ('BarcodeDetector' in window) {
                const detector = new BarcodeDetector({ formats: ['qr_code'] });
                intervaloLeitura = setInterval(async () => {
                    if (video.readyState === video.HAVE_ENOUGH_DATA) {
                        try {
                            const codes = await detector.detect(video);
                            if (codes.length > 0 && codes[0].rawValue) {
                                const codigoLido = codes[0].rawValue;
                                fecharScannerQR();
                                enviarVenda(codigoLido);
                            }
                        } catch (e) {}
                    }
                }, 400);
            }
        } catch (err) {
            msg.innerText = "Câmera indisponível ou bloqueada. Digite o RA ou CPF do aluno abaixo.";
            msg.style.display = 'block';
        }
    }

    function trocarCamera() {
        usarCameraFrontal = !usarCameraFrontal;
        if (streamScanner) {
            streamScanner.getTracks().forEach(t => t.stop());
        }
        clearInterval(intervaloLeitura);
        iniciarLeitorQR();
    }

    function fecharScannerQR() {
        document.getElementById('tela-scanner').style.display = 'none';
        clearInterval(intervaloLeitura);
        if (streamScanner) {
            streamScanner.getTracks().forEach(track => track.stop());
            streamScanner = null;
        }
    }


    function confirmarPorTexto() {
        const codigo = document.getElementById('input-ra-manual').value.trim();
        if (!codigo) {
            alert("Digite o RA ou CPF do estudante.");
            return;
        }
        fecharScannerQR();
        enviarVenda(codigo);
    }

    function enviarVenda(codigoAluno) {
        document.getElementById('hidden-codigo-aluno').value = codigoAluno;
        document.getElementById('hidden-valor-venda').value = totalVenda.toFixed(2);
        document.getElementById('hidden-resumo-itens').value = document.getElementById('display-itens-resumo').innerText;
        document.getElementById('hidden-ids-produtos').value = JSON.stringify(carrinho.map(i => i.id));
        document.getElementById('form-finalizar-venda').submit();
    }

    // CÂMERA AO VIVO PARA FOTO DO PRODUTO (CELULAR E PC)
    let streamProduto = null;

    function toggleFormProduto() {
        const box = document.getElementById('box-novo-produto');
        box.style.display = (box.style.display === 'none') ? 'block' : 'none';
    }

    function previewArquivo(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                document.getElementById('img-preview').src = e.target.result;
                document.getElementById('preview-box').style.display = 'block';
                document.getElementById('foto_webcam_base64').value = '';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    async function abrirCameraProduto() {
        const area = document.getElementById('area-cam-produto');
        const video = document.getElementById('video-produto');
        area.style.display = 'block';
        try {
            streamProduto = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
            video.srcObject = streamProduto;
        } catch (e) {
            alert("Não foi possível acessar a câmera. Verifique a permissão do navegador.");
            area.style.display = 'none';
        }
    }

    function capturarFotoProduto() {
        const video = document.getElementById('video-produto');
        const canvas = document.getElementById('canvas-produto');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);

        const dataUrl = canvas.toDataURL('image/png');
        document.getElementById('foto_webcam_base64').value = dataUrl;
        document.getElementById('img-preview').src = dataUrl;
        document.getElementById('preview-box').style.display = 'block';
        fecharCameraProduto();
    }

    function fecharCameraProduto() {
        document.getElementById('area-cam-produto').style.display = 'none';
        if (streamProduto) {
            streamProduto.getTracks().forEach(track => track.stop());
        }
    }
</script>
</body>
</html>
