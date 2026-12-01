<?php
$host = "://infinityfree.com";
$dbname = "if0_43575184_bancoeep";
$user = "if0_43575184";
$pass = "COLE_AQUI_SUA_SENHA";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro ao conectar: " . $e->getMessage());
}
?>

