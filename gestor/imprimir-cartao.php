<?php
session_start();
if (!isset($_SESSION['gestor_id'])) {
    header("Location: login-gestor.php");
    exit;
}

require_once '../config/conexao-funcionario.php';

$id_aluno = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM estudantes WHERE id = ? LIMIT 1");
$stmt->execute([$id_aluno]);
$aluno = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$aluno) {
    die("Estudante não encontrado.");
}

$escola = $_SESSION['gestor_escola'] ?? 'E.E. Prof. Roberto Alves dos Santos';
$codigo_qr = !empty($aluno['ra']) ? $aluno['ra'] : $aluno['id'];

// Busca a foto na pasta estudante/uploads/ (tanto pelo nome no banco quanto pelo RA)
$caminho_foto = '';
$foto_db = basename($aluno['foto'] ?? '');

if (!empty($foto_db) && file_exists('../estudante/uploads/' . $foto_db)) {
    $caminho_foto = '../estudante/uploads/' . $foto_db;
} elseif (!empty($foto_db) && file_exists('../uploads/' . $foto_db)) {
    $caminho_foto = '../uploads/' . $foto_db;
} else {
    $arquivos_encontrados = glob('../estudante/uploads/aluno_' . $codigo_qr . '_*');
    if (!empty($arquivos_encontrados)) {
        $caminho_foto = end($arquivos_encontrados);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cartão Escolar - <?php echo htmlspecialchars($aluno['nome_completo']); ?></title>
    <script src="../js/qrcode.min.js"></script>

    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; margin: 0; padding: 0; }
        body { background: #e2e8f0; display: flex; flex-direction: column; align-items: center; padding: 30px 16px; }

        .no-print {
            background: #fff; padding: 14px 22px; border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-bottom: 28px;
            display: flex; align-items: center; gap: 14px;
        }
        .btn-print {
            background: #1e3a8a; color: #fff; border: none; padding: 11px 20px;
            border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer;
        }
        .btn-voltar { color: #475569; text-decoration: none; font-size: 14px; font-weight: 600; }

        .folha-impressao {
            background: #fff; padding: 30px; border-radius: 8px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            display: flex; flex-direction: column; align-items: center;
        }
        .instrucao-corte { font-size: 11px; color: #64748b; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; }

        .cartao-sus-container {
            display: flex; flex-direction: row; border: 2px dashed #94a3b8; padding: 4px; background: #fff;
        }

        .face-cartao {
            width: 340px; height: 215px;
            border: 1.5px solid #1e3a8a;
            display: flex; flex-direction: column; justify-content: space-between;
            overflow: hidden;
        }

        /* FRENTE */
        .frente { background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-right: 1.5px dashed #64748b; }
        .frente-header { background: #1e3a8a; color: #fff; padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; }
        .frente-header strong { font-size: 13px; }
        .frente-header span { font-size: 10px; background: #2563eb; padding: 2px 8px; border-radius: 10px; }

        .frente-body { padding: 12px 14px; display: flex; gap: 12px; align-items: center; flex: 1; }
        .foto-aluno {
            width: 72px; height: 88px; border-radius: 8px; border: 2px solid #1e3a8a;
            object-fit: cover; background: #fff; display: flex; align-items: center; justify-content: center; font-size: 28px; flex-shrink: 0;
        }
        .dados-aluno { flex: 1; text-align: left; }
        .campo-lbl { font-size: 9px; text-transform: uppercase; color: #475569; font-weight: 700; margin-top: 6px; }
        .campo-val { font-size: 12px; font-weight: 800; color: #0f172a; line-height: 1.2; }

        .frente-footer { background: #1d4ed8; color: #fff; font-size: 9px; padding: 6px 14px; display: flex; justify-content: space-between; }

        /* VERSO */
        .verso { background: #ffffff; padding: 12px 16px; align-items: center; text-align: center; }
        .verso-titulo { font-size: 11px; font-weight: 800; color: #1e3a8a; text-transform: uppercase; }
        .qr-box { padding: 6px; border: 2px solid #1e3a8a; border-radius: 10px; background: #fff; margin: 4px 0; display: flex; align-items: center; justify-content: center; }
        .codigo-texto { font-size: 12px; font-weight: 800; color: #0f172a; letter-spacing: 1px; }
        .verso-aviso { font-size: 9px; color: #64748b; line-height: 1.3; }

        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none; }
            .folha-impressao { box-shadow: none; padding: 10px; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <a href="painel-gestor.php" class="btn-voltar">← Voltar ao Painel</a>
    <button onclick="window.print()" class="btn-print">🖨️ Imprimir Cartão em Papel Sulfite</button>
</div>

<div class="folha-impressao">
    <div class="instrucao-corte">✂️ Recorte na linha pontilhada, dobre ao meio e plastifique (Padrão Cartão Escolar)</div>

    <div class="cartao-sus-container">
        <!-- FRENTE -->
        <div class="face-cartao frente">
            <div class="frente-header">
                <strong>💳 BANCO DIGITAL EEP</strong>
                <span>CARTÃO ESTUDANTIL</span>
            </div>

            <div class="frente-body">
                <?php if (!empty($caminho_foto)): ?>
                    <img src="<?php echo htmlspecialchars($caminho_foto); ?>" class="foto-aluno" alt="Foto">
                <?php else: ?>
                    <div class="foto-aluno">🎓</div>
                <?php endif; ?>

                <div class="dados-aluno">
                    <div class="campo-lbl" style="margin-top:0;">Nome do Estudante</div>
                    <div class="campo-val"><?php echo htmlspecialchars(strtoupper($aluno['nome_completo'])); ?></div>

                    <div class="campo-lbl">RA / Matrícula</div>
                    <div class="campo-val"><?php echo htmlspecialchars($codigo_qr); ?></div>

                    <div class="campo-lbl">CPF</div>
                    <div class="campo-val"><?php echo htmlspecialchars($aluno['cpf'] ?? 'Não informado'); ?></div>
                </div>
            </div>

            <div class="frente-footer">
                <span><?php echo htmlspecialchars($escola); ?></span>
                <span>VÁLIDO 2026</span>
            </div>
        </div>

        <!-- VERSO -->
        <div class="face-cartao verso">
            <div class="verso-titulo">Apresente este QR Code na Cantina</div>
            <div class="qr-box" id="qr-container"></div>
            <div class="codigo-texto">CÓD: <?php echo htmlspecialchars($codigo_qr); ?></div>
            <div class="verso-aviso">
                Cartão pessoal e intransferível para compras no ecossistema escolar Banco EEP.
            </div>
        </div>
    </div>
</div>

<script>
    new QRCode(document.getElementById("qr-container"), {
        text: "<?php echo addslashes($codigo_qr); ?>",
        width: 105,
        height: 105,
        colorDark: "#0f172a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
</script>

</body>
</html>
