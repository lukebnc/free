<?php
// config.php - Configuración de la aplicación
session_start();

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'netflix_local');

// Rutas de la aplicación
define('BASE_PATH', __DIR__);
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('VIDEOS_PATH', UPLOAD_PATH . 'videos/');
define('PORTADAS_PATH', UPLOAD_PATH . 'portadas/');
define('BANNERS_PATH', UPLOAD_PATH . 'banners/');
define('MINIATURAS_PATH', UPLOAD_PATH . 'miniaturas/');

// URLs base
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
define('BASE_URL', $protocol . '://' . $host . dirname($_SERVER['SCRIPT_NAME']));
define('VIDEOS_URL', BASE_URL . '/uploads/videos/');
define('PORTADAS_URL', BASE_URL . '/uploads/portadas/');
define('BANNERS_URL', BASE_URL . '/uploads/banners/');

// Crear directorios si no existen
$directories = [UPLOAD_PATH, VIDEOS_PATH, PORTADAS_PATH, BANNERS_PATH, MINIATURAS_PATH];
foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Configuración de subida de archivos
ini_set('upload_max_filesize', '2048M');
ini_set('post_max_size', '2048M');
ini_set('max_execution_time', '0');
ini_set('max_input_time', '0');
set_time_limit(0);

// Conexión a la base de datos
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Error de conexión: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
}

// Funciones de utilidad
function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

function esAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

function requiereLogin() {
    if (!estaLogueado()) {
        header('Location: login.php');
        exit;
    }
}

function requiereAdmin() {
    requiereLogin();
    if (!esAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function sanitizar($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatearDuracion($minutos) {
    $horas = floor($minutos / 60);
    $mins = $minutos % 60;
    return $horas > 0 ? "{$horas}h {$mins}min" : "{$mins}min";
}

function obtenerExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

function generarNombreUnico($filename) {
    $ext = obtenerExtension($filename);
    return uniqid() . '_' . time() . '.' . $ext;
}

// Extensiones de video permitidas
$extensionesVideo = ['mp4', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'webm', 'm4v', 'mpg', 'mpeg'];
$extensionesImagen = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

// Función para subir archivos
function subirArchivo($file, $carpeta, $extensionesPermitidas) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Error al subir el archivo'];
    }
    
    $extension = obtenerExtension($file['name']);
    if (!in_array($extension, $extensionesPermitidas)) {
        return ['success' => false, 'error' => 'Tipo de archivo no permitido'];
    }
    
    $nombreUnico = generarNombreUnico($file['name']);
    $rutaDestino = $carpeta . $nombreUnico;
    
    if (move_uploaded_file($file['tmp_name'], $rutaDestino)) {
        return ['success' => true, 'filename' => $nombreUnico];
    }
    
    return ['success' => false, 'error' => 'Error al mover el archivo'];
}

// Timezone
date_default_timezone_set('America/Mexico_City');
?>