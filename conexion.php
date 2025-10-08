<?php
header('Content-Type: application/json; charset=utf-8');

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';   // si root tiene contraseña, colócala aquí
$DB_NAME = 'eventos_db';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    echo json_encode(['status' => 'error', 'message' => $mysqli->connect_error]);
    exit;
}
echo json_encode(['status' => 'ok', 'message' => 'Conexión exitosa']);
$mysqli->close();
