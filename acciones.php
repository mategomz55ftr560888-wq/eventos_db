<?php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'eventos_db';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("Error al conectar: " . $mysqli->connect_error);
}

$action = $_POST['action'] ?? '';

function redirect_with($msg, $type = 'ok') {
    $msg = urlencode($msg);
    header("Location: index.php?notice={$msg}&notice_type={$type}");
    exit;
}

if ($action === 'insert') {
    $nombre = $_POST['nombre_evento'] ?? '';
    $tipo = $_POST['tipo'] ?? '';
    $lugar = $_POST['lugar'] ?? '';
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $cupo = intval($_POST['cupo'] ?? 0);
    $responsable = $_POST['responsable'] ?? '';

    $stmt = $mysqli->prepare("INSERT INTO eventos_culturales (nombre_evento, tipo, lugar, fecha, hora, cupo, responsable) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssis', $nombre, $tipo, $lugar, $fecha, $hora, $cupo, $responsable);
    if ($stmt->execute()) {
        redirect_with("Evento insertado correctamente. ID: " . $stmt->insert_id);
    } else {
        redirect_with("Error al insertar: " . $stmt->error, 'error');
    }
    $stmt->close();
    $mysqli->close();
    exit;
}

if ($action === 'update') {
    $id = intval($_POST['id_evento'] ?? 0);
    if ($id <= 0) {
        redirect_with("ID inválido", 'error');
    }
    $fields = [];
    $params = [];
    $types = '';
    $map = ['nombre_evento','tipo','lugar','fecha','hora','cupo','responsable'];
    foreach ($map as $f) {
        if (isset($_POST[$f]) && $_POST[$f] !== '') {
            $fields[] = "$f = ?";
            $params[] = $_POST[$f];
            $types .= ($f === 'cupo') ? 'i' : 's';
        }
    }
    if (count($fields) === 0) {
        redirect_with("No enviaste campos para actualizar", 'error');
    }
    $types .= 'i';
    $params[] = $id;

    $sql = "UPDATE eventos_culturales SET " . implode(', ', $fields) . " WHERE id_evento = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        redirect_with("Evento actualizado correctamente. Filas afectadas: " . $stmt->affected_rows);
    } else {
        redirect_with("Error al actualizar: " . $stmt->error, 'error');
    }
    $stmt->close();
    $mysqli->close();
    exit;
}

if ($action === 'delete') {
    $id = intval($_POST['id_evento'] ?? 0);
    if ($id <= 0) {
        redirect_with("ID inválido", 'error');
    }
    $stmt = $mysqli->prepare("DELETE FROM eventos_culturales WHERE id_evento = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        redirect_with("Evento eliminado. Filas afectadas: " . $stmt->affected_rows);
    } else {
        redirect_with("Error al eliminar: " . $stmt->error, 'error');
    }
    $stmt->close();
    $mysqli->close();
    exit;
}

// acción no reconocida
redirect_with("Acción no reconocida", 'error');
