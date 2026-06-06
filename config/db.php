<?php

// Desativar exibição de erros para evitar saída indesejada
ini_set('display_errors', 0);
error_reporting(0);

$host = 'localhost';
$port = '3306';
$dbname = 'dev_maissaudedb';
$username = 'criar';
$password = 'criar';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
    
    // CORREÇÃO DE FUSO HORÁRIO: Define a sessão MySQL para Horário de Brasília (GMT-03:00)
    $pdo->exec("SET time_zone = '-03:00'");
    
} catch (PDOException $e) {
    // Manter mensagem de erro comentada para evitar saída inesperada
    // error_log("Erro na conexão com o banco de dados: " . $e->getMessage()); 
}