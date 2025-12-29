<?php
// ============================================
// ARCHIVO: buscar.php
// ============================================
?>
<?php
require_once 'config.php';
requiereLogin();

header('Content-Type: application/json');

$query = sanitizar($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT id, titulo, tipo, año, portada FROM contenido WHERE titulo LIKE ? AND activo = 1 LIMIT 20");
$stmt->execute(["%$query%"]);
$resultados = $stmt->fetchAll();

echo json_encode($resultados);
?>