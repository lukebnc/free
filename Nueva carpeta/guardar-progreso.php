<?php
// ============================================
// ARCHIVO: guardar-progreso.php
// ============================================
?>
<?php
require_once 'config.php';
requiereLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = $_SESSION['usuario_id'];
    $contenido_id = intval($_POST['contenido_id'] ?? 0);
    $tiempo_visto = intval($_POST['tiempo_visto'] ?? 0);
    $duracion_total = intval($_POST['duracion_total'] ?? 0);
    $episodio_id = intval($_POST['episodio_id'] ?? 0);
    
    $db = Database::getInstance()->getConnection();
    
    if ($episodio_id) {
        $stmt = $db->prepare("INSERT INTO progreso_visualizacion (usuario_id, contenido_id, episodio_id, tiempo_visto, duracion_total, completado) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE tiempo_visto = ?, duracion_total = ?, completado = ?, ultima_visualizacion = NOW()");
        $completado = ($tiempo_visto / $duracion_total) > 0.9 ? 1 : 0;
        $stmt->execute([$usuario_id, $contenido_id, $episodio_id, $tiempo_visto, $duracion_total, $completado, $tiempo_visto, $duracion_total, $completado]);
    } else {
        $stmt = $db->prepare("INSERT INTO progreso_visualizacion (usuario_id, contenido_id, tiempo_visto, duracion_total, completado) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE tiempo_visto = ?, duracion_total = ?, completado = ?, ultima_visualizacion = NOW()");
        $completado = ($tiempo_visto / $duracion_total) > 0.9 ? 1 : 0;
        $stmt->execute([$usuario_id, $contenido_id, $tiempo_visto, $duracion_total, $completado, $tiempo_visto, $duracion_total, $completado]);
    }
    
    echo json_encode(['success' => true]);
}
?>