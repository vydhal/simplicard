<?php
// config/database.php
// NENHUMA LINHA VAZIA OU ESPAÇO ACIMA DESTA LINHA

define('DB_HOST', 'localhost');
define('DB_USER', 'u324919422_cardAdmin');
define('DB_PASS', 'Vydhal@112358');
define('DB_NAME', 'u324919422_card');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Falha na conexão com o banco de dados: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
