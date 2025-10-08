<?php
// index.php — interfaz con tu diseño + lógica para mostrar tabla de resultados

// Conexión a BD
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';   // si tu root tiene contraseña, ponla aquí
$DB_NAME = 'eventos_db';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("Error al conectar a la base de datos: " . $mysqli->connect_error);
}

// Obtener acción de consulta (opcional filtros)
$action_q = $_GET['action'] ?? 'all';
$q = $_GET['q'] ?? '';

if ($action_q === 'tipo' && $q !== '') {
    $like = "%{$q}%";
    $stmt = $mysqli->prepare("SELECT * FROM eventos_culturales WHERE tipo LIKE ? ORDER BY fecha DESC LIMIT 1000");
    $stmt->bind_param('s', $like);
} elseif ($action_q === 'buscar' && $q !== '') {
    $like = "%{$q}%";
    $stmt = $mysqli->prepare("SELECT * FROM eventos_culturales WHERE responsable LIKE ? OR nombre_evento LIKE ? ORDER BY fecha DESC LIMIT 1000");
    $stmt->bind_param('ss', $like, $like);
} else {
    $stmt = $mysqli->prepare("SELECT * FROM eventos_culturales ORDER BY fecha DESC LIMIT 1000");
}

$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$mysqli->close();

// Notificación de operaciones (alta, baja, modificación)
$notice = $_GET['notice'] ?? '';
$notice_type = $_GET['notice_type'] ?? 'ok';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Eventos Culturales — Dashboard</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header class="topbar">
    <div class="logo-area">
      <div class="logo-glow">
        <img src="https://images.unsplash.com/photo-1511765224389-37f0e77cf0eb?auto=format&fit=crop&w=300&q=60" alt="danza" />
        <img src="https://images.unsplash.com/photo-1506157786151-b8491531f063?auto=format&fit=crop&w=300&q=60" alt="teatro" />
        <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=300&q=60" alt="música" />
        <div class="logo-text">EVENTOS <span>CULTURALES</span></div>
      </div>
    </div>

    <nav class="nav">
      <button class="btn neon" id="btn-conectar">Conectar BD</button>
      <button class="btn" id="btn-mostrar">Consultar</button>
      <button class="btn" id="btn-insert-toggle">Insertar</button>
      <button class="btn" id="btn-edit-toggle">Modificar</button>
      <button class="btn" id="btn-delete-toggle">Eliminar</button>
    </nav>
  </header>

  <main class="main">
    <section class="hero">
      <h1>Panel Eventos Culturales</h1>
      <p class="lead">Administra eventos, revisa asistentes y controla todo desde aquí. Diseño moderno con neones.</p>

      <?php if ($notice): ?>
        <p class="notice <?php echo $notice_type === 'error' ? 'notice-error' : 'notice-ok'; ?>">
          <?php echo htmlspecialchars(urldecode($notice)); ?>
        </p>
      <?php endif; ?>

      <div id="status" class="status">Estado: <span class="dot dot-unknown">—</span> <span id="status-text">Sin conectar</span></div>
    </section>

    <!-- FORMULARIO INSERT -->
    <section id="form-insert" class="card hidden">
      <h2>Insertar nuevo evento</h2>
      <form action="acciones.php" method="post">
        <input type="hidden" name="action" value="insert">
        <div class="row">
          <input name="nombre_evento" placeholder="Nombre del evento" required />
          <input name="tipo" placeholder="Tipo (danza / teatro / música)" required />
        </div>
        <div class="row">
          <input name="lugar" placeholder="Lugar / sede" required />
          <input name="fecha" type="date" required />
        </div>
        <div class="row">
          <input name="hora" type="time" placeholder="HH:MM" required />
          <input name="cupo" type="number" min="1" placeholder="Cupo" required />
        </div>
        <div class="row">
          <input name="responsable" placeholder="Responsable/organizador" required />
        </div>
        <div class="row">
          <button class="btn submit neon" type="submit">Insertar evento</button>
        </div>
      </form>
    </section>

    <!-- FORMULARIO EDIT -->
    <section id="form-edit" class="card hidden">
      <h2>Modificar evento</h2>
      <form action="acciones.php" method="post">
        <input type="hidden" name="action" value="update">
        <div class="row">
          <input name="id_evento" type="number" placeholder="ID del evento a modificar" required />
        </div>
        <div class="row">
          <input name="nombre_evento" placeholder="Nombre del evento" />
          <input name="tipo" placeholder="Tipo (danza / teatro / música)" />
        </div>
        <div class="row">
          <input name="lugar" placeholder="Lugar / sede" />
          <input name="fecha" type="date" />
        </div>
        <div class="row">
          <input name="hora" type="time" />
          <input name="cupo" type="number" min="1" placeholder="Cupo" />
        </div>
        <div class="row">
          <input name="responsable" placeholder="Responsable/organizador" />
        </div>
        <div class="row">
          <button class="btn submit neon" type="submit">Actualizar evento</button>
        </div>
      </form>
    </section>

    <!-- FORMULARIO DELETE -->
    <section id="form-delete" class="card hidden">
      <h2>Eliminar evento</h2>
      <form action="acciones.php" method="post" onsubmit="return confirm('¿Seguro que quieres eliminar este evento?');">
        <input type="hidden" name="action" value="delete">
        <div class="row">
          <input name="id_evento" type="number" placeholder="ID del evento a eliminar" required />
        </div>
        <div class="row">
          <button class="btn danger neon" type="submit">Eliminar evento</button>
        </div>
      </form>
    </section>

    <!-- SECCIÓN CONSULTA / TABLA -->
    <section id="tabla-resultados" class="card">
      <h2>Resultados (<?php echo count($rows); ?>)</h2>
      <?php if (count($rows) === 0): ?>
        <p class="muted">No se encontraron registros.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr>
                <th>ID</th><th>Nombre</th><th>Tipo</th><th>Lugar</th><th>Fecha</th><th>Hora</th><th>Cupo</th><th>Responsable</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?php echo htmlspecialchars($r['id_evento']); ?></td>
                  <td><?php echo htmlspecialchars($r['nombre_evento']); ?></td>
                  <td><?php echo htmlspecialchars($r['tipo']); ?></td>
                  <td><?php echo htmlspecialchars($r['lugar']); ?></td>
                  <td><?php echo htmlspecialchars($r['fecha']); ?></td>
                  <td><?php echo htmlspecialchars($r['hora']); ?></td>
                  <td><?php echo htmlspecialchars($r['cupo']); ?></td>
                  <td><?php echo htmlspecialchars($r['responsable']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="info">
      <p class="muted">Usa los botones Insertar, Modificar o Eliminar para cambiar datos.</p>
    </section>
  </main>

  <footer class="footer">
    <small>Eventos Culturales · Demo · Estilo neón</small>
  </footer>

<script>
/* UI toggles y conexión */
document.getElementById('btn-insert-toggle').addEventListener('click', function(){
  toggle('#form-insert');
});
document.getElementById('btn-edit-toggle').addEventListener('click', function(){
  toggle('#form-edit');
});
document.getElementById('btn-delete-toggle').addEventListener('click', function(){
  toggle('#form-delete');
});
document.getElementById('btn-mostrar').addEventListener('click', function(){
  toggle('#tabla-resultados');
});

function toggle(selector){
  document.querySelectorAll('.card').forEach(c => c.classList.add('hidden'));
  const el = document.querySelector(selector);
  if (el) el.classList.toggle('hidden');
}

/* Botón conectar BD AJAX */
document.getElementById('btn-conectar').addEventListener('click', function(){
  const statusText = document.getElementById('status-text');
  const dot = document.querySelector('.dot');
  statusText.textContent = 'Conectando...';
  dot.className = 'dot dot-loading';
  fetch('conexion.php')
    .then(r => r.json())
    .then(j => {
      if (j.status === 'ok') {
        statusText.textContent = 'Conectado ✓';
        dot.className = 'dot dot-ok';
      } else {
        statusText.textContent = 'Error: ' + j.message;
        dot.className = 'dot dot-error';
      }
    })
    .catch(err => {
      statusText.textContent = 'Error de conexión';
      dot.className = 'dot dot-error';
    });
});
</script>
</body>
</html>
