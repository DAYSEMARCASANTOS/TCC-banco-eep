<?php
$host = '://infinityfree.com';
$db   = 'if0_43575184_bancoeep';
$user = 'if0_43575184';
$pass = 'COLE_AQUI_SUA_SENHA_MYSQL'; // Clique no ícone de copiar/olho em MYSQL PASSWORD no painel

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
?>

