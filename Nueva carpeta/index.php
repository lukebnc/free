<?php
require_once 'config.php';
requiereLogin();

$db = Database::getInstance()->getConnection();
$usuario_id = $_SESSION['usuario_id'];

// Obtener contenido destacado
$stmt = $db->query("SELECT c.*, cat.nombre as categoria_nombre 
                    FROM contenido c 
                    LEFT JOIN categorias cat ON c.categoria_id = cat.id 
                    WHERE c.destacado = 1 AND c.activo = 1 
                    ORDER BY RAND() LIMIT 1");
$destacado = $stmt->fetch();

// Obtener continuar viendo
$stmt = $db->prepare("SELECT c.*, cat.nombre as categoria_nombre, p.tiempo_visto, p.duracion_total 
                      FROM progreso_visualizacion p
                      JOIN contenido c ON p.contenido_id = c.id
                      LEFT JOIN categorias cat ON c.categoria_id = cat.id
                      WHERE p.usuario_id = ? AND p.completado = 0
                      ORDER BY p.ultima_visualizacion DESC LIMIT 10");
$stmt->execute([$usuario_id]);
$continuarViendo = $stmt->fetchAll();

// Obtener contenido por categorías
$categorias = $db->query("SELECT * FROM categorias ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NetflixLocal - Inicio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background: #141414;
            color: white;
            overflow-x: hidden;
        }
        
        /* Header */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            padding: 20px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            background: linear-gradient(180deg, rgba(0,0,0,0.7) 10%, transparent);
            transition: background 0.3s;
        }
        
        header.scrolled {
            background: #141414;
        }
        
        .logo {
            font-size: 30px;
            color: #e50914;
            font-weight: bold;
            letter-spacing: 2px;
        }
        
        nav {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        nav a {
            color: #e5e5e5;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        nav a:hover {
            color: #b3b3b3;
        }
        
        .user-menu {
            position: relative;
        }
        
        .user-btn {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .user-icon {
            width: 32px;
            height: 32px;
            background: #e50914;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .dropdown {
            display: none;
            position: absolute;
            top: 50px;
            right: 0;
            background: rgba(0,0,0,0.9);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 4px;
            min-width: 200px;
        }
        
        .dropdown.show {
            display: block;
        }
        
        .dropdown a {
            display: block;
            padding: 12px 20px;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .dropdown a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        /* Banner Principal */
        .featured {
            height: 80vh;
            position: relative;
            display: flex;
            align-items: center;
            padding: 0 50px;
            margin-bottom: 20px;
        }
        
        .featured::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to right, rgba(0,0,0,0.8) 0%, transparent 50%, rgba(0,0,0,0.8) 100%),
                        linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 50%);
            z-index: 1;
        }
        
        .featured-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }
        
        .featured-content {
            position: relative;
            z-index: 2;
            max-width: 500px;
        }
        
        .featured-content h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .featured-content p {
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .featured-buttons {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .btn-play {
            background: white;
            color: black;
        }
        
        .btn-play:hover {
            background: rgba(255,255,255,0.75);
        }
        
        .btn-info {
            background: rgba(109,109,110,0.7);
            color: white;
        }
        
        .btn-info:hover {
            background: rgba(109,109,110,0.4);
        }
        
        /* Filas de contenido */
        .content-row {
            padding: 20px 50px;
            margin-bottom: 40px;
        }
        
        .content-row h2 {
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        .content-slider {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 20px;
            scrollbar-width: thin;
            scrollbar-color: #e50914 #141414;
        }
        
        .content-slider::-webkit-scrollbar {
            height: 8px;
        }
        
        .content-slider::-webkit-scrollbar-track {
            background: #141414;
        }
        
        .content-slider::-webkit-scrollbar-thumb {
            background: #e50914;
            border-radius: 4px;
        }
        
        .content-item {
            min-width: 250px;
            position: relative;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .content-item:hover {
            transform: scale(1.05);
            z-index: 10;
        }
        
        .content-item img {
            width: 100%;
            border-radius: 4px;
            height: 140px;
            object-fit: cover;
        }
        
        .content-item-info {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.9));
            padding: 15px 10px 10px;
            border-radius: 0 0 4px 4px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .content-item:hover .content-item-info {
            opacity: 1;
        }
        
        .content-item-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .content-item-meta {
            font-size: 12px;
            color: #999;
        }
        
        .progress-bar {
            height: 3px;
            background: rgba(255,255,255,0.3);
            border-radius: 2px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-fill {
            height: 100%;
            background: #e50914;
            transition: width 0.3s;
        }
        
        /* Buscador */
        .search-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.9);
            z-index: 2000;
            display: none;
            align-items: flex-start;
            padding-top: 100px;
        }
        
        .search-container.show {
            display: flex;
        }
        
        .search-box {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .search-input {
            width: 100%;
            padding: 20px;
            font-size: 24px;
            background: rgba(255,255,255,0.1);
            border: 2px solid #e50914;
            border-radius: 4px;
            color: white;
        }
        
        .search-results {
            margin-top: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .close-search {
            position: absolute;
            top: 30px;
            right: 30px;
            background: none;
            border: none;
            color: white;
            font-size: 40px;
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            header {
                padding: 15px 20px;
            }
            
            .featured, .content-row {
                padding: 0 20px;
            }
            
            .featured-content h1 {
                font-size: 32px;
            }
            
            nav {
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header id="header">
        <div class="logo">NETFLIXLOCAL</div>
        <nav>
            <a href="index.php">Inicio</a>
            <a href="peliculas.php">Películas</a>
            <a href="series.php">Series</a>
            <a href="#" onclick="toggleSearch()"><i class="fas fa-search"></i></a>
            <?php if (esAdmin()): ?>
                <a href="admin/">Panel Admin</a>
            <?php endif; ?>
            <div class="user-menu">
                <button class="user-btn" onclick="toggleUserMenu()">
                    <div class="user-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <i class="fas fa-caret-down"></i>
                </button>
                <div class="dropdown" id="userDropdown">
                    <a href="mi-lista.php"><i class="fas fa-list"></i> Mi Lista</a>
                    <a href="perfil.php"><i class="fas fa-user-cog"></i> Mi Perfil</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <?php if ($destacado): ?>
    <div class="featured">
        <?php if ($destacado['banner']): ?>
            <img src="<?php echo BANNERS_URL . $destacado['banner']; ?>" class="featured-bg" alt="">
        <?php endif; ?>
        <div class="featured-content">
            <h1><?php echo htmlspecialchars($destacado['titulo']); ?></h1>
            <p><?php echo htmlspecialchars(substr($destacado['descripcion'], 0, 200)); ?>...</p>
            <div class="featured-buttons">
                <a href="reproductor.php?id=<?php echo $destacado['id']; ?>" class="btn btn-play">
                    <i class="fas fa-play"></i> Reproducir
                </a>
                <a href="detalle.php?id=<?php echo $destacado['id']; ?>" class="btn btn-info">
                    <i class="fas fa-info-circle"></i> Más información
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($continuarViendo)): ?>
    <div class="content-row">
        <h2>Continuar viendo</h2>
        <div class="content-slider">
            <?php foreach ($continuarViendo as $item): ?>
                <div class="content-item" onclick="location.href='reproductor.php?id=<?php echo $item['id']; ?>'">
                    <img src="<?php echo $item['portada'] ? PORTADAS_URL . $item['portada'] : 'https://via.placeholder.com/250x140?text=Sin+Portada'; ?>" alt="<?php echo htmlspecialchars($item['titulo']); ?>">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo ($item['tiempo_visto'] / $item['duracion_total']) * 100; ?>%"></div>
                    </div>
                    <div class="content-item-info">
                        <div class="content-item-title"><?php echo htmlspecialchars($item['titulo']); ?></div>
                        <div class="content-item-meta"><?php echo $item['categoria_nombre']; ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php foreach ($categorias as $categoria): 
        $stmt = $db->prepare("SELECT * FROM contenido WHERE categoria_id = ? AND activo = 1 ORDER BY fecha_subida DESC LIMIT 10");
        $stmt->execute([$categoria['id']]);
        $contenidos = $stmt->fetchAll();
        if (!empty($contenidos)):
    ?>
    <div class="content-row">
        <h2><?php echo htmlspecialchars($categoria['nombre']); ?></h2>
        <div class="content-slider">
            <?php foreach ($contenidos as $item): ?>
                <div class="content-item" onclick="location.href='detalle.php?id=<?php echo $item['id']; ?>'">
                    <img src="<?php echo $item['portada'] ? PORTADAS_URL . $item['portada'] : 'https://via.placeholder.com/250x140?text=Sin+Portada'; ?>" alt="<?php echo htmlspecialchars($item['titulo']); ?>">
                    <div class="content-item-info">
                        <div class="content-item-title"><?php echo htmlspecialchars($item['titulo']); ?></div>
                        <div class="content-item-meta">
                            <?php echo $item['año']; ?> • <?php echo $item['calidad']; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; endforeach; ?>

    <!-- Buscador -->
    <div class="search-container" id="searchContainer">
        <button class="close-search" onclick="toggleSearch()">×</button>
        <div class="search-box">
            <input type="text" class="search-input" placeholder="Buscar películas, series..." id="searchInput" oninput="buscar()">
            <div class="search-results" id="searchResults"></div>
        </div>
    </div>

    <script>
        // Header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
        
        // Toggle user menu
        function toggleUserMenu() {
            document.getElementById('userDropdown').classList.toggle('show');
        }
        
        // Close dropdown when clicking outside
        window.addEventListener('click', (e) => {
            if (!e.target.matches('.user-btn') && !e.target.closest('.user-btn')) {
                const dropdown = document.getElementById('userDropdown');
                if (dropdown.classList.contains('show')) {
                    dropdown.classList.remove('show');
                }
            }
        });
        
        // Toggle search
        function toggleSearch() {
            document.getElementById('searchContainer').classList.toggle('show');
            if (document.getElementById('searchContainer').classList.contains('show')) {
                document.getElementById('searchInput').focus();
            }
        }
        
        // Búsqueda
        let searchTimeout;
        function buscar() {
            clearTimeout(searchTimeout);
            const query = document.getElementById('searchInput').value;
            
            if (query.length < 2) {
                document.getElementById('searchResults').innerHTML = '';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                fetch(`buscar.php?q=${encodeURIComponent(query)}`)
                    .then(r => r.json())
                    .then(data => {
                        const results = document.getElementById('searchResults');
                        if (data.length === 0) {
                            results.innerHTML = '<p style="color: #999;">No se encontraron resultados</p>';
                            return;
                        }
                        
                        results.innerHTML = data.map(item => `
                            <div class="content-item" onclick="location.href='detalle.php?id=${item.id}'">
                                <img src="${item.portada ? '<?php echo PORTADAS_URL; ?>' + item.portada : 'https://via.placeholder.com/200x280?text=Sin+Portada'}" alt="${item.titulo}">
                                <div class="content-item-info">
                                    <div class="content-item-title">${item.titulo}</div>
                                    <div class="content-item-meta">${item.año || ''}</div>
                                </div>
                            </div>
                        `).join('');
                    });
            }, 300);
        }
        
        // Cerrar search con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('searchContainer').classList.remove('show');
            }
        });
    </script>
</body>
</html>