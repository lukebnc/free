<?php
// ============================================
// ARCHIVO: detalle.php
// ============================================
?>
<?php
require_once 'config.php';
requiereLogin();

$id = intval($_GET['id'] ?? 0);
$db = Database::getInstance()->getConnection();
$usuario_id = $_SESSION['usuario_id'];

$stmt = $db->prepare("SELECT c.*, cat.nombre as categoria_nombre FROM contenido c LEFT JOIN categorias cat ON c.categoria_id = cat.id WHERE c.id = ?");
$stmt->execute([$id]);
$contenido = $stmt->fetch();

if (!$contenido) {
    header('Location: index.php');
    exit;
}

// Verificar si está en favoritos
$stmt = $db->prepare("SELECT COUNT(*) as count FROM favoritos WHERE usuario_id = ? AND contenido_id = ?");
$stmt->execute([$usuario_id, $id]);
$esFavorito = $stmt->fetch()['count'] > 0;

// Obtener temporadas y episodios si es serie
$temporadas = [];
if ($contenido['tipo'] === 'serie') {
    $stmt = $db->prepare("SELECT * FROM temporadas WHERE contenido_id = ? ORDER BY numero_temporada");
    $stmt->execute([$id]);
    $temporadas = $stmt->fetchAll();
    
    foreach ($temporadas as &$temporada) {
        $stmt = $db->prepare("SELECT * FROM episodios WHERE temporada_id = ? ORDER BY numero_episodio");
        $stmt->execute([$temporada['id']]);
        $temporada['episodios'] = $stmt->fetchAll();
    }
}

// Contenido relacionado
$stmt = $db->prepare("SELECT * FROM contenido WHERE categoria_id = ? AND id != ? AND activo = 1 LIMIT 6");
$stmt->execute([$contenido['categoria_id'], $id]);
$relacionados = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($contenido['titulo']); ?> - NetflixLocal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #141414; color: white; }
        
        .hero {
            height: 80vh;
            position: relative;
            display: flex;
            align-items: flex-end;
            padding: 60px 50px;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to right, rgba(0,0,0,0.9) 0%, transparent 50%), linear-gradient(to top, rgba(0,0,0,0.9) 0%, transparent 50%);
            z-index: 1;
        }
        
        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 700px;
        }
        
        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 100;
            background: rgba(0,0,0,0.7);
            border: none;
            color: white;
            padding: 12px 20px;
            border-radius: 50px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .title {
            font-size: 48px;
            margin-bottom: 20px;
        }
        
        .meta {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            font-size: 16px;
            color: #46d369;
        }
        
        .description {
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        
        .buttons {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 15px 35px;
            border: none;
            border-radius: 4px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-play {
            background: white;
            color: black;
        }
        
        .btn-play:hover {
            background: rgba(255,255,255,0.75);
        }
        
        .btn-add {
            background: rgba(109,109,110,0.7);
            color: white;
        }
        
        .btn-add:hover {
            background: rgba(109,109,110,0.4);
        }
        
        .details-section {
            padding: 40px 50px;
        }
        
        .section-title {
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .info-item {
            background: #222;
            padding: 20px;
            border-radius: 8px;
        }
        
        .info-label {
            color: #999;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
        }
        
        .seasons {
            margin-bottom: 40px;
        }
        
        .season {
            background: #222;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .season-header {
            font-size: 20px;
            margin-bottom: 15px;
            color: #e50914;
        }
        
        .episodes {
            display: grid;
            gap: 15px;
        }
        
        .episode {
            background: #333;
            padding: 15px;
            border-radius: 4px;
            display: grid;
            grid-template-columns: 150px 1fr auto;
            gap: 15px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .episode:hover {
            background: #444;
        }
        
        .episode-thumb {
            width: 150px;
            height: 85px;
            background: #555;
            border-radius: 4px;
            object-fit: cover;
        }
        
        .episode-info h4 {
            margin-bottom: 5px;
        }
        
        .episode-description {
            font-size: 14px;
            color: #999;
        }
        
        .episode-duration {
            color: #b3b3b3;
            font-size: 14px;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .related-item {
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .related-item:hover {
            transform: scale(1.05);
        }
        
        .related-item img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .related-title {
            margin-top: 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Volver
    </a>
    
    <div class="hero">
        <?php if ($contenido['banner']): ?>
            <img src="<?php echo BANNERS_URL . $contenido['banner']; ?>" class="hero-bg" alt="">
        <?php endif; ?>
        <div class="hero-content">
            <h1 class="title"><?php echo htmlspecialchars($contenido['titulo']); ?></h1>
            <div class="meta">
                <span><?php echo $contenido['año']; ?></span>
                <span><?php echo $contenido['calidad']; ?></span>
                <?php if ($contenido['duracion']): ?>
                    <span><?php echo formatearDuracion($contenido['duracion']); ?></span>
                <?php endif; ?>
            </div>
            <p class="description"><?php echo htmlspecialchars($contenido['descripcion']); ?></p>
            <div class="buttons">
                <?php if ($contenido['tipo'] === 'pelicula'): ?>
                    <a href="reproductor.php?id=<?php echo $id; ?>" class="btn btn-play">
                        <i class="fas fa-play"></i> Reproducir
                    </a>
                <?php elseif (!empty($temporadas) && !empty($temporadas[0]['episodios'])): ?>
                    <a href="reproductor.php?id=<?php echo $id; ?>&episodio=<?php echo $temporadas[0]['episodios'][0]['id']; ?>" class="btn btn-play">
                        <i class="fas fa-play"></i> Reproducir
                    </a>
                <?php endif; ?>
                <button class="btn btn-add" onclick="toggleFavorito()">
                    <i class="fas fa-<?php echo $esFavorito ? 'check' : 'plus'; ?>"></i>
                    <?php echo $esFavorito ? 'En Mi Lista' : 'Mi Lista'; ?>
                </button>
            </div>
        </div>
    </div>
    
    <div class="details-section">
        <h2 class="section-title">Detalles</h2>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Categoría</div>
                <div class="info-value"><?php echo $contenido['categoria_nombre']; ?></div>
            </div>
            <?php if ($contenido['director']): ?>
            <div class="info-item">
                <div class="info-label">Director</div>
                <div class="info-value"><?php echo htmlspecialchars($contenido['director']); ?></div>
            </div>
            <?php endif; ?>
            <?php if ($contenido['reparto']): ?>
            <div class="info-item">
                <div class="info-label">Reparto</div>
                <div class="info-value"><?php echo htmlspecialchars($contenido['reparto']); ?></div>
            </div>
            <?php endif; ?>
            <div class="info-item">
                <div class="info-label">Idioma</div>
                <div class="info-value"><?php echo $contenido['idioma']; ?></div>
            </div>
        </div>
        
        <?php if ($contenido['tipo'] === 'serie' && !empty($temporadas)): ?>
        <h2 class="section-title">Temporadas y Episodios</h2>
        <div class="seasons">
            <?php foreach ($temporadas as $temporada): ?>
                <div class="season">
                    <h3 class="season-header">Temporada <?php echo $temporada['numero_temporada']; ?></h3>
                    <div class="episodes">
                        <?php foreach ($temporada['episodios'] as $episodio): ?>
                            <div class="episode" onclick="location.href='reproductor.php?id=<?php echo $id; ?>&episodio=<?php echo $episodio['id']; ?>'">
                                <div class="episode-thumb"></div>
                                <div class="episode-info">
                                    <h4><?php echo $episodio['numero_episodio']; ?>. <?php echo htmlspecialchars($episodio['titulo']); ?></h4>
                                    <p class="episode-description"><?php echo htmlspecialchars($episodio['descripcion'] ?? 'Sin descripción'); ?></p>
                                </div>
                                <div class="episode-duration"><?php echo $episodio['duracion']; ?> min</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($relacionados)): ?>
        <h2 class="section-title">Contenido Relacionado</h2>
        <div class="related-grid">
            <?php foreach ($relacionados as $rel): ?>
                <div class="related-item" onclick="location.href='detalle.php?id=<?php echo $rel['id']; ?>'">
                    <img src="<?php echo $rel['portada'] ? PORTADAS_URL . $rel['portada'] : 'https://via.placeholder.com/200x300?text=Sin+Portada'; ?>" alt="">
                    <div class="related-title"><?php echo htmlspecialchars($rel['titulo']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        let esFavorito = <?php echo $esFavorito ? 'true' : 'false'; ?>;
        
        function toggleFavorito() {
            fetch('toggle-favorito.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'contenido_id=<?php echo $id; ?>'
            })
            .then(r => r.json())
            .then(data => {
                esFavorito = data.esFavorito;
                const btn = document.querySelector('.btn-add');
                btn.innerHTML = esFavorito ? 
                    '<i class="fas fa-check"></i> En Mi Lista' : 
                    '<i class="fas fa-plus"></i> Mi Lista';
            });
        }
    </script>
</body>
</html>