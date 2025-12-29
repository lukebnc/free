<?php
require_once '../config.php';
requiereAdmin();

$db = Database::getInstance()->getConnection();
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = sanitizar($_POST['tipo']);
    $titulo = sanitizar($_POST['titulo']);
    $titulo_original = sanitizar($_POST['titulo_original'] ?? '');
    $descripcion = sanitizar($_POST['descripcion']);
    $año = intval($_POST['año'] ?? 0);
    $duracion = intval($_POST['duracion'] ?? 0);
    $categoria_id = intval($_POST['categoria_id']);
    $calidad = sanitizar($_POST['calidad'] ?? 'HD');
    $idioma = sanitizar($_POST['idioma'] ?? 'Español');
    $director = sanitizar($_POST['director'] ?? '');
    $reparto = sanitizar($_POST['reparto'] ?? '');
    $destacado = isset($_POST['destacado']) ? 1 : 0;
    
    // Subir portada
    $portada = '';
    if (isset($_FILES['portada']) && $_FILES['portada']['error'] === UPLOAD_ERR_OK) {
        $result = subirArchivo($_FILES['portada'], PORTADAS_PATH, $GLOBALS['extensionesImagen']);
        if ($result['success']) {
            $portada = $result['filename'];
        } else {
            $error = $result['error'];
        }
    }
    
    // Subir banner
    $banner = '';
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $result = subirArchivo($_FILES['banner'], BANNERS_PATH, $GLOBALS['extensionesImagen']);
        if ($result['success']) {
            $banner = $result['filename'];
        }
    }
    
    // Subir video (solo para películas)
    $archivo_video = '';
    if ($tipo === 'pelicula' && isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
        $result = subirArchivo($_FILES['video'], VIDEOS_PATH, $GLOBALS['extensionesVideo']);
        if ($result['success']) {
            $archivo_video = $result['filename'];
        } else {
            $error = $result['error'];
        }
    }
    
    if (empty($error)) {
        try {
            $stmt = $db->prepare("INSERT INTO contenido (tipo, titulo, titulo_original, descripcion, año, duracion, categoria_id, portada, banner, archivo_video, calidad, idioma, director, reparto, destacado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $tipo, $titulo, $titulo_original, $descripcion, $año, $duracion, $categoria_id,
                $portada, $banner, $archivo_video, $calidad, $idioma, $director, $reparto, $destacado
            ]);
            
            $contenido_id = $db->lastInsertId();
            
            // Si es serie, crear temporada y episodios
            if ($tipo === 'serie' && isset($_POST['temporadas'])) {
                $num_temporadas = intval($_POST['num_temporadas']);
                for ($t = 1; $t <= $num_temporadas; $t++) {
                    $stmt = $db->prepare("INSERT INTO temporadas (contenido_id, numero_temporada, titulo) VALUES (?, ?, ?)");
                    $stmt->execute([$contenido_id, $t, "Temporada $t"]);
                }
            }
            
            $mensaje = 'Contenido subido exitosamente';
        } catch (PDOException $e) {
            $error = 'Error al guardar: ' . $e->getMessage();
        }
    }
}

$categorias = $db->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Contenido - NetflixLocal Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #1a1a1a;
            color: #e5e5e5;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .header {
            margin-bottom: 40px;
        }
        
        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .breadcrumb {
            color: #b3b3b3;
        }
        
        .breadcrumb a {
            color: #e50914;
            text-decoration: none;
        }
        
        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: rgba(75, 192, 192, 0.2);
            border: 1px solid #4bc0c0;
            color: #4bc0c0;
        }
        
        .alert-error {
            background: rgba(229, 9, 20, 0.2);
            border: 1px solid #e50914;
            color: #ff6b6b;
        }
        
        .form-card {
            background: #222;
            border: 1px solid #333;
            border-radius: 8px;
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #e50914;
            border-bottom: 1px solid #333;
            padding-bottom: 10px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #b3b3b3;
        }
        
        input[type="text"],
        input[type="number"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            background: #333;
            border: 1px solid #444;
            border-radius: 4px;
            color: white;
            font-size: 14px;
            transition: border 0.3s;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #e50914;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
            font-family: inherit;
        }
        
        .file-input-wrapper {
            position: relative;
            background: #333;
            border: 2px dashed #666;
            border-radius: 4px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-input-wrapper:hover {
            border-color: #e50914;
            background: #3a3a3a;
        }
        
        .file-input-wrapper input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
            padding: 0;
        }
        
        .file-icon {
            font-size: 40px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .file-text {
            color: #999;
            font-size: 14px;
        }
        
        .file-name {
            margin-top: 10px;
            color: #e50914;
            font-weight: bold;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #e50914;
            color: white;
        }
        
        .btn-primary:hover {
            background: #f40612;
        }
        
        .btn-secondary {
            background: #333;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #444;
        }
        
        .tipo-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .tipo-option {
            padding: 20px;
            background: #333;
            border: 2px solid #444;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .tipo-option:hover {
            border-color: #e50914;
        }
        
        .tipo-option.active {
            background: rgba(229, 9, 20, 0.2);
            border-color: #e50914;
        }
        
        .tipo-option input[type="radio"] {
            display: none;
        }
        
        .tipo-option i {
            font-size: 40px;
            margin-bottom: 10px;
            display: block;
        }
        
        #serieOptions {
            display: none;
        }
        
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #333;
            border-radius: 4px;
            overflow: hidden;
            display: none;
            margin-top: 20px;
        }
        
        .progress-fill {
            height: 100%;
            background: #e50914;
            transition: width 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-upload"></i> Subir Nuevo Contenido</h1>
            <div class="breadcrumb">
                <a href="index.php">Dashboard</a> / Subir Contenido
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="form-card">
                <div class="form-section">
                    <h3>Tipo de Contenido</h3>
                    <div class="tipo-selector">
                        <label class="tipo-option active">
                            <input type="radio" name="tipo" value="pelicula" checked onchange="cambiarTipo()">
                            <i class="fas fa-film"></i>
                            <div>Película</div>
                        </label>
                        <label class="tipo-option">
                            <input type="radio" name="tipo" value="serie" onchange="cambiarTipo()">
                            <i class="fas fa-tv"></i>
                            <div>Serie</div>
                        </label>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Información Básica</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Título *</label>
                            <input type="text" name="titulo" required>
                        </div>
                        <div class="form-group">
                            <label>Título Original</label>
                            <input type="text" name="titulo_original">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Descripción *</label>
                        <textarea name="descripcion" required></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Año</label>
                            <input type="number" name="año" min="1900" max="2100" value="2024">
                        </div>
                        <div class="form-group" id="duracionGroup">
                            <label>Duración (minutos)</label>
                            <input type="number" name="duracion" min="1">
                        </div>
                        <div class="form-group">
                            <label>Categoría *</label>
                            <select name="categoria_id" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['nombre']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Calidad</label>
                            <select name="calidad">
                                <option value="HD">HD</option>
                                <option value="Full HD">Full HD</option>
                                <option value="4K">4K</option>
                                <option value="SD">SD</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Idioma</label>
                            <input type="text" name="idioma" value="Español">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Director</label>
                            <input type="text" name="director">
                        </div>
                        <div class="form-group">
                            <label>Reparto (separado por comas)</label>
                            <input type="text" name="reparto">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h3>Archivos Multimedia</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Portada (JPG, PNG) *</label>
                            <div class="file-input-wrapper">
                                <i class="fas fa-image file-icon"></i>
                                <div class="file-text">Click para seleccionar portada</div>
                                <div class="file-name" id="portadaName"></div>
                                <input type="file" name="portada" accept="image/*" onchange="mostrarNombre(this, 'portadaName')" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Banner (JPG, PNG)</label>
                            <div class="file-input-wrapper">
                                <i class="fas fa-panorama file-icon"></i>
                                <div class="file-text">Click para seleccionar banner</div>
                                <div class="file-name" id="bannerName"></div>
                                <input type="file" name="banner" accept="image/*" onchange="mostrarNombre(this, 'bannerName')">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group" id="videoGroup">
                        <label>Archivo de Video (.mkv, .mp4, .avi, etc.) *</label>
                        <div class="file-input-wrapper">
                            <i class="fas fa-video file-icon"></i>
                            <div class="file-text">Click para seleccionar video (Todos los formatos soportados)</div>
                            <div class="file-name" id="videoName"></div>
                            <input type="file" name="video" accept="video/*,.mkv" onchange="mostrarNombre(this, 'videoName')">
                        </div>
                        <small style="color: #999; display: block; margin-top: 10px;">
                            Formatos soportados: MP4, MKV, AVI, MOV, WMV, FLV, WEBM, M4V, MPG, MPEG
                        </small>
                    </div>
                    
                    <div id="serieOptions">
                        <div class="form-group">
                            <label>Número de Temporadas</label>
                            <input type="number" name="num_temporadas" min="1" value="1">
                            <small style="color: #999; display: block; margin-top: 5px;">
                                Los episodios se pueden subir después desde "Gestionar Contenido"
                            </small>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="checkbox-group">
                        <input type="checkbox" name="destacado" id="destacado">
                        <label for="destacado" style="margin: 0;">Destacar en página principal</label>
                    </div>
                </div>

                <div class="progress-bar" id="progressBar">
                    <div class="progress-fill" id="progressFill">0%</div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Subir Contenido
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </div>
        </form>
    </div>

    <script>
        function cambiarTipo() {
            const tipo = document.querySelector('input[name="tipo"]:checked').value;
            const videoGroup = document.getElementById('videoGroup');
            const serieOptions = document.getElementById('serieOptions');
            const duracionGroup = document.getElementById('duracionGroup');
            
            // Actualizar selección visual
            document.querySelectorAll('.tipo-option').forEach(opt => opt.classList.remove('active'));
            document.querySelector(`input[value="${tipo}"]`).parentElement.classList.add('active');
            
            if (tipo === 'serie') {
                videoGroup.style.display = 'none';
                videoGroup.querySelector('input').required = false;
                serieOptions.style.display = 'block';
                duracionGroup.style.display = 'none';
            } else {
                videoGroup.style.display = 'block';
                videoGroup.querySelector('input').required = true;
                serieOptions.style.display = 'none';
                duracionGroup.style.display = 'block';
            }
        }
        
        function mostrarNombre(input, targetId) {
            const target = document.getElementById(targetId);
            if (input.files.length > 0) {
                target.textContent = input.files[0].name;
            }
        }
        
        // Mostrar progreso de subida
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const progressBar = document.getElementById('progressBar');
            const progressFill = document.getElementById('progressFill');
            progressBar.style.display = 'block';
            
            // Simulación de progreso (en producción usar XMLHttpRequest para progreso real)
            let progress = 0;
            const interval = setInterval(() => {
                progress += 5;
                if (progress >= 95) {
                    clearInterval(interval);
                }
                progressFill.style.width = progress + '%';
                progressFill.textContent = progress + '%';
            }, 100);
        });
    </script>
</body>
</html>