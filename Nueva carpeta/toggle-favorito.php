<?php
// ============================================
// ARCHIVO: toggle-favorito.php
// ============================================
?>
<?php
require_once 'config.php';
requiereLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario_id = $_SESSION['usuario_id'];
    $contenido_id = intval($_POST['contenido_id'] ?? 0);
    
    $db = Database::getInstance()->getConnection();
    
    // Verificar si ya está en favoritos
    $stmt = $db->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND contenido_id = ?");
    $stmt->execute([$usuario_id, $contenido_id]);
    
    if ($stmt->fetch()) {
        // Eliminar de favoritos
        $stmt = $db->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND contenido_id = ?");
        $stmt->execute([$usuario_id, $contenido_id]);
        echo json_encode(['success' => true, 'esFavorito' => false]);
    } else {
        // Agregar a favoritos
        $stmt = $db->prepare("INSERT INTO favoritos (usuario_id, contenido_id) VALUES (?, ?)");
        $stmt->execute([$usuario_id, $contenido_id]);
        echo json_encode(['success' => true, 'esFavorito' => true]);
    }
}
?>

<?php