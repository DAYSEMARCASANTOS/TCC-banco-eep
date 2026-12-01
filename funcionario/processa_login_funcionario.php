<?php
session_start();

$conn = new mysqli("127.0.0.1", "root", "", "banco-eep");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

$cpfDigitado = $_POST['cpf'] ?? '';
$cpfLimpo    = preg_replace('/[^0-9]/', '', $cpfDigitado);

$cpfDigitado = $conn->real_escape_string($cpfDigitado);
$cpfLimpo    = $conn->real_escape_string($cpfLimpo);
$senha       = $_POST['senha'] ?? '';

if (empty($cpfLimpo) || empty($senha)) {
    echo "<script>alert('Preencha o CPF e a senha!'); history.back();</script>";
    exit;
}

$sql = "SELECT * FROM funcionarios WHERE cpf = '$cpfDigitado' OR cpf = '$cpfLimpo' LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $funcionario = $result->fetch_assoc();

    if ($senha === $funcionario['senha'] || password_verify($senha, $funcionario['senha'])) {
        $_SESSION['funcionario_id']    = $funcionario['id'];
        $_SESSION['funcionario_nome']  = $funcionario['nome'];
        $_SESSION['funcionario_cargo'] = $funcionario['cargo'];

        // Nome exato do seu arquivo na pasta: painel-funcionario.php
        header("Location: painel-funcionario.php");
        exit;
    } else {
        echo "<script>alert('Senha incorreta!'); history.back();</script>";
        exit;
    }
} else {
    echo "<script>alert('CPF não encontrado! Verifique se já fez o cadastro.'); history.back();</script>";
    exit;
}
?>



