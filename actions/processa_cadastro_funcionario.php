<?php
$conn = new mysqli("127.0.0.1", "root", "", "banco-eep");
$conn->set_charset("utf8mb4");

$nome     = $conn->real_escape_string($_POST['nome'] ?? '');
$cpf      = $conn->real_escape_string($_POST['cpf'] ?? '');
$cargo    = $conn->real_escape_string($_POST['cargo'] ?? 'geral');
$senha    = $conn->real_escape_string($_POST['senha'] ?? '');
$confirma = $_POST['confirma_senha'] ?? '';

if ($senha !== $confirma) {
    echo "<script>alert('As senhas não coincidem!'); history.back();</script>";
    exit;
}

$sql = "INSERT INTO funcionarios (nome, cpf, senha, cargo) VALUES ('$nome', '$cpf', '$senha', '$cargo')";

if ($conn->query($sql)) {
    echo "<script>alert('Cadastro realizado com sucesso!'); window.location.href='processa_login_funcionario.php';</script>";
} else {
    echo "<script>alert('Erro real do banco: " . addslashes($conn->error) . "'); history.back();</script>";
}
?>

