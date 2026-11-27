<?php
session_start();

// Conexão com o banco exato do seu phpMyAdmin ('banco-eep')
$conn = new mysqli("localhost", "root", "", "banco-eep");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$cpf = $conn->real_escape_string($_POST['cpf'] ?? '');
$senha = $_POST['senha'] ?? '';

$sql = $conn->query("SELECT id, nome, senha, cargo FROM funcionarios WHERE cpf = '$cpf'");

if ($sql && $sql->num_rows > 0) {
    $func = $sql->fetch_assoc();

    if (password_verify($senha, $func['senha']) || $senha === $func['senha']) {
        $_SESSION['funcionario_id'] = $func['id'];
        $_SESSION['funcionario_nome'] = $func['nome'];
        $_SESSION['funcionario_cargo'] = $func['cargo'];

        header("Location: painel_funcionario.php");
        exit;
    } else {
        echo "<script>alert('Senha incorreta!'); history.back();</script>";
    }
} else {
    echo "<script>alert('CPF não encontrado!'); history.back();</script>";
}
?>
