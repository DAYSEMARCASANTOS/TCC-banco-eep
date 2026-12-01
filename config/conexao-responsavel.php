<?php
$host = "://infinityfree.com";
$usuario = "if0_43575184";
$senha = "COLE_AQUI_SUA_SENHA_MYSQL";
$banco = "if0_43575184_bancoeep";

$conn = new mysqli($host, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Falha na conexão com o banco de dados: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>

