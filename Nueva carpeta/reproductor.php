<?php
require_once 'config.php';
requiereLogin();

$id = intval($_GET['id'] ?? 0);
$episodio_id = intval($_GET['episodio'] ?? 0);

$db = Database::getInstance()->getConnection();
$usuario_id = $_SESSION['usuario_id'];

// Obtener contenido
$stmt = $db->prepare("SELECT * FROM contenido WHERE id = ?");
$stmt->execute([$id]);
$contenido = $stmt->fetch();

if (!$contenido) {
    header('Location: index.php');
    exit;
}

// Si es serie, obtener episodio
$episodio = null;
$video_url = '';
if ($contenido['tipo'] === 'serie' && $episodio_id) {
    $stmt = $db->prepare("SELECT e.*, t.numero_temporada FROM episodios e JOIN temporadas t ON e.temporada_id = t.id WHERE e.id = ?");
    $stmt->execute([$episodio_id]);
    $episodio = $stmt->fetch();
    if ($episodio) {
        $video_url = VIDEOS_URL . $episodio['archivo_video'];
    }
} else {
    $video_url = VIDEOS_URL . $contenido['archivo_video'];
}

// Incrementar vistas
$db->prepare("UPDATE contenido SET vistas = vistas + 1 WHERE id = ?")->execute([$id]);

// Guardar/actualizar progreso
if ($episodio_id) {
    $stmt = $db->prepare("INSERT INTO progreso_visualizacion (usuario_id, contenido_id, episodio_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE ultima_visualizacion = NOW()");
    $stmt->execute([$usuario_id, $id, $episodio_id]);
} else {
    $stmt = $db->prepare("INSERT INTO progreso_visualizacion (usuario_id, contenido_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE ultima_visualizacion = NOW()");
    $stmt->execute([$usuario_id, $id]);
}

// Obtener todos los episodios si es serie
$episodios = [];
if ($contenido['tipo'] === 'serie') {
    $stmt = $db->prepare("SELECT e.*, t.numero_temporada FROM episodios e JOIN temporadas t ON e.temporada_id = t.id JOIN contenido c ON t.contenido_id = c.id WHERE c.id = ? ORDER BY t.numero_temporada, e.numero_episodio");
    $stmt->execute([$id]);
    $episodios = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($contenido['titulo']); ?> - NetflixLocal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #000;
            color: white;
            overflow-x: hidden;
        }
        
        .player-container {
            position: relative;
            width: 100%;
            height: 100vh;
            background: #000;
        }
        
        .back-button {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: rgba(0,0,0,0.7);
            border: none;
            color: white;
            padding: 12px 20px;
            border-radius: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .back-button:hover {
            background: rgba(229, 9, 20, 0.9);
        }
        
        #videoPlayer {
            width: 100%;
            height: 100vh;
            background: #000;
        }
        
        video {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        
        .video-title {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 999;
            background: rgba(0,0,0,0.7);
            padding: 12px 30px;
            border-radius: 4px;
            text-align: center;
        }
        
        .video-title h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .video-title p {
            font-size: 14px;
            color: #999;
        }
        
        /* Sidebar para episodios */
        .episodes-sidebar {
            position: fixed;
            right: -400px;
            top: 0;
            width: 400px;
            height: 100vh;
            background: rgba(0,0,0,0.95);
            z-index: 1001;
            overflow-y: auto;
            transition: right 0.3s;
            padding: 20px;
        }
        
        .episodes-sidebar.show {
            right: 0;
        }
        
        .episodes-toggle {
            position: fixed;
            right: 20px;
            top: 20px;
            z-index: 1000;
            background: rgba(229, 9, 20, 0.9);
            border: none;
            color: white;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            display: none;
        }
        
        .episodes-sidebar h2 {
            margin-bottom: 20px;
            font-size: 22px;
        }
        
        .episode-item {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .episode-item:hover {
            background: rgba(255,255,255,0.2);
            border-left-color: #e50914;
        }
        
        .episode-item.active {
            background: rgba(229, 9, 20, 0.3);
            border-left-color: #e50914;
        }
        
        .episode-number {
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }
        
        .episode-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .episode-duration {
            font-size: 12px;
            color: #b3b3b3;
        }
        
        /* Controles personalizados */
        .custom-controls {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            padding: 20px;
            z-index: 998;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .player-container:hover .custom-controls,
        .custom-controls.show {
            opacity: 1;
        }
        
        .controls-row {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .play-button {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        .time-display {
            font-size: 14px;
            color: #b3b3b3;
        }
        
        .progress-container {
            flex: 1;
            height: 5px;
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
            cursor: pointer;
            position: relative;
        }
        
        .progress-bar {
            height: 100%;
            background: #e50914;
            border-radius: 3px;
            transition: width 0.1s;
        }
        
        .volume-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .volume-button {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
        }
        
        .volume-slider {
            width: 80px;
            height: 5px;
            -webkit-appearance: none;
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
            outline: none;
        }
        
        .volume-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 15px;
            height: 15px;
            background: #e50914;
            cursor: pointer;
            border-radius: 50%;
        }
        
        .fullscreen-button {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
        }
        
        .loading {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 48px;
            color: #e50914;
            display: none;
        }
        
        .loading.show {
            display: block;
        }
        
        @keyframes spin {
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
        
        .loading i {
            animation: spin 1s linear infinite;
        }
        
        @media (max-width: 768px) {
            .episodes-sidebar {
                width: 100%;
                right: -100%;
            }
            
            .video-title {
                width: calc(100% - 40px);
                left: 20px;
                transform: none;
            }
        }
    </style>
</head>
<body>
    <div class="player-container" id="playerContainer">
        <a href="detalle.php?id=<?php echo $id; ?>" class="back-button">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
        
        <div class="video-title">
            <h1><?php echo htmlspecialchars($contenido['titulo']); ?></h1>
            <?php if ($episodio): ?>
                <p>T<?php echo $episodio['numero_temporada']; ?>:E<?php echo $episodio['numero_episodio']; ?> - <?php echo htmlspecialchars($episodio['titulo']); ?></p>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($episodios)): ?>
            <button class="episodes-toggle" onclick="toggleEpisodes()">
                <i class="fas fa-list"></i> Episodios
            </button>
        <?php endif; ?>
        
        <div class="loading" id="loading">
            <i class="fas fa-spinner"></i>
        </div>
        
        <div id="videoPlayer">
            <video id="video" controls autoplay>
                <source src="<?php echo $video_url; ?>" type="video/mp4">
                <source src="<?php echo $video_url; ?>" type="video/webm">
                <source src="<?php echo $video_url; ?>" type="video/x-matroska">
                Tu navegador no soporta el elemento video.
            </video>
        </div>
        
        <div class="custom-controls" id="controls">
            <div class="controls-row">
                <button class="play-button" id="playButton" onclick="togglePlay()">
                    <i class="fas fa-play"></i>
                </button>
                
                <span class="time-display" id="currentTime">0:00</span>
                
                <div class="progress-container" id="progressContainer">
                    <div class="progress-bar" id="progressBar"></div>
                </div>
                
                <span class="time-display" id="duration">0:00</span>
                
                <div class="volume-control">
                    <button class="volume-button" id="volumeButton" onclick="toggleMute()">
                        <i class="fas fa-volume-up"></i>
                    </button>
                    <input type="range" class="volume-slider" id="volumeSlider" min="0" max="100" value="100">
                </div>
                
                <button class="fullscreen-button" onclick="toggleFullscreen()">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
    </div>
    
    <?php if (!empty($episodios)): ?>
    <div class="episodes-sidebar" id="episodesSidebar">
        <h2>Episodios</h2>
        <?php 
        $currentSeason = 0;
        foreach ($episodios as $ep): 
            if ($ep['numero_temporada'] != $currentSeason): 
                $currentSeason = $ep['numero_temporada'];
        ?>
                <h3 style="margin: 20px 0 10px; color: #e50914;">Temporada <?php echo $currentSeason; ?></h3>
        <?php endif; ?>
            <div class="episode-item <?php echo $ep['id'] == $episodio_id ? 'active' : ''; ?>" 
                 onclick="location.href='reproductor.php?id=<?php echo $id; ?>&episodio=<?php echo $ep['id']; ?>'">
                <div class="episode-number">Episodio <?php echo $ep['numero_episodio']; ?></div>
                <div class="episode-title"><?php echo htmlspecialchars($ep['titulo']); ?></div>
                <?php if ($ep['duracion']): ?>
                    <div class="episode-duration"><?php echo $ep['duracion']; ?> min</div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <script>
        const video = document.getElementById('video');
        const playButton = document.getElementById('playButton');
        const progressBar = document.getElementById('progressBar');
        const progressContainer = document.getElementById('progressContainer');
        const currentTimeEl = document.getElementById('currentTime');
        const durationEl = document.getElementById('duration');
        const volumeSlider = document.getElementById('volumeSlider');
        const volumeButton = document.getElementById('volumeButton');
        const loading = document.getElementById('loading');
        const controls = document.getElementById('controls');
        const episodesToggle = document.querySelector('.episodes-toggle');
        
        if (episodesToggle) {
            episodesToggle.style.display = 'block';
        }
        
        // Play/Pause
        function togglePlay() {
            if (video.paused) {
                video.play();
                playButton.innerHTML = '<i class="fas fa-pause"></i>';
            } else {
                video.pause();
                playButton.innerHTML = '<i class="fas fa-play"></i>';
            }
        }
        
        video.addEventListener('play', () => {
            playButton.innerHTML = '<i class="fas fa-pause"></i>';
        });
        
        video.addEventListener('pause', () => {
            playButton.innerHTML = '<i class="fas fa-play"></i>';
        });
        
        // Progress bar
        video.addEventListener('timeupdate', () => {
            const percent = (video.currentTime / video.duration) * 100;
            progressBar.style.width = percent + '%';
            currentTimeEl.textContent = formatTime(video.currentTime);
            
            // Guardar progreso cada 10 segundos
            if (Math.floor(video.currentTime) % 10 === 0) {
                saveProgress();
            }
        });
        
        video.addEventListener('loadedmetadata', () => {
            durationEl.textContent = formatTime(video.duration);
        });
        
        progressContainer.addEventListener('click', (e) => {
            const rect = progressContainer.getBoundingClientRect();
            const percent = (e.clientX - rect.left) / rect.width;
            video.currentTime = percent * video.duration;
        });
        
        // Volume
        volumeSlider.addEventListener('input', (e) => {
            video.volume = e.target.value / 100;
            updateVolumeIcon();
        });
        
        function toggleMute() {
            video.muted = !video.muted;
            updateVolumeIcon();
        }
        
        function updateVolumeIcon() {
            const icon = volumeButton.querySelector('i');
            if (video.muted || video.volume === 0) {
                icon.className = 'fas fa-volume-mute';
            } else if (video.volume < 0.5) {
                icon.className = 'fas fa-volume-down';
            } else {
                icon.className = 'fas fa-volume-up';
            }
        }
        
        // Fullscreen
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.getElementById('playerContainer').requestFullscreen();
            } else {
                document.exitFullscreen();
            }
        }
        
        // Loading
        video.addEventListener('waiting', () => {
            loading.classList.add('show');
        });
        
        video.addEventListener('canplay', () => {
            loading.classList.remove('show');
        });
        
        // Episodes sidebar
        function toggleEpisodes() {
            document.getElementById('episodesSidebar').classList.toggle('show');
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            switch(e.key) {
                case ' ':
                    e.preventDefault();
                    togglePlay();
                    break;
                case 'ArrowLeft':
                    video.currentTime -= 10;
                    break;
                case 'ArrowRight':
                    video.currentTime += 10;
                    break;
                case 'f':
                    toggleFullscreen();
                    break;
                case 'm':
                    toggleMute();
                    break;
            }
        });
        
        // Format time
        function formatTime(seconds) {
            const h = Math.floor(seconds / 3600);
            const m = Math.floor((seconds % 3600) / 60);
            const s = Math.floor(seconds % 60);
            
            if (h > 0) {
                return `${h}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
            }
            return `${m}:${s.toString().padStart(2, '0')}`;
        }
        
        // Save progress
        function saveProgress() {
            const data = new FormData();
            data.append('contenido_id', <?php echo $id; ?>);
            data.append('tiempo_visto', Math.floor(video.currentTime));
            data.append('duracion_total', Math.floor(video.duration));
            <?php if ($episodio_id): ?>
            data.append('episodio_id', <?php echo $episodio_id; ?>);
            <?php endif; ?>
            
            fetch('guardar-progreso.php', {
                method: 'POST',
                body: data
            });
        }
        
        // Save progress on page unload
        window.addEventListener('beforeunload', saveProgress);
        
        // Auto-hide controls
        let controlsTimeout;
        document.getElementById('playerContainer').addEventListener('mousemove', () => {
            controls.classList.add('show');
            clearTimeout(controlsTimeout);
            controlsTimeout = setTimeout(() => {
                if (!video.paused) {
                    controls.classList.remove('show');
                }
            }, 3000);
        });
    </script>
</body>
</html>