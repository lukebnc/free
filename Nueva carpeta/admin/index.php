<?php
require_once '../config.php';
requiereAdmin();

$db = Database::getInstance()->getConnection();

// Estadísticas
$stats = [];
$stats['peliculas'] = $db->query("SELECT COUNT(*) as total FROM contenido WHERE tipo = 'pelicula'")->fetch()['total'];
$stats['series'] = $db->query("SELECT COUNT(*) as total FROM contenido WHERE tipo = 'serie'")->fetch()['total'];
$stats['usuarios'] = $db->query("SELECT COUNT(*) as total FROM usuarios")->fetch()['total'];
$stats['vistas'] = $db->query("SELECT SUM(vistas) as total FROM contenido")->fetch()['total'];

// Contenido reciente
$contenidoReciente = $db->query("SELECT * FROM contenido ORDER BY fecha_subida DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - NetflixLocal</title>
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
            display: flex;
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: #141414;
            height: 100vh;
            position: fixed;
            padding: 20px 0;
            border-right: 1px solid #333;
        }
        
        .logo {
            padding: 0 20px 20px;
            font-size: 24px;
            font-weight: bold;
            color: #e50914;
            border-bottom: 1px solid #333;
            margin-bottom: 20px;
        }
        
        .menu {
            list-style: none;
        }
        
        .menu li {
            margin: 5px 0;
        }
        
        .menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #b3b3b3;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .menu a:hover,
        .menu a.active {
            background: rgba(229, 9, 20, 0.1);
            color: #e50914;
        }
        
        .menu i {
            width: 25px;
            margin-right: 15px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 30px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 28px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            background: #e50914;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #f40612;
        }
        
        .btn-secondary {
            background: #333;
        }
        
        .btn-secondary:hover {
            background: #444;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: #222;
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #333;
        }
        
        .stat-card h3 {
            font-size: 14px;
            color: #b3b3b3;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #e50914;
        }
        
        .stat-icon {
            float: right;
            font-size: 40px;
            color: rgba(229, 9, 20, 0.2);
        }
        
        /* Table */
        .content-section {
            background: #222;
            border-radius: 8px;
            padding: 25px;
            border: 1px solid #333;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-header h2 {
            font-size: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #1a1a1a;
            color: #b3b3b3;
            font-weight: 600;
            border-bottom: 2px solid #333;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #333;
        }
        
        tr:hover {
            background: #2a2a2a;
        }
        
        .content-thumb {
            width: 60px;
            height: 40px;
            object-fit: cover;
            border-radius: 4px;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-pelicula {
            background: rgba(75, 192, 192, 0.2);
            color: #4bc0c0;
        }
        
        .badge-serie {
            background: rgba(255, 159, 64, 0.2);
            color: #ff9f40;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-icon {
            padding: 6px 12px;
            background: #333;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-icon:hover {
            background: #e50914;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .menu span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo">ADMIN</div>
        <ul class="menu">
            <li><a href="index.php" class="active"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li><a href="subir-contenido.php"><i class="fas fa-upload"></i><span>Subir Contenido</span></a></li>
            <li><a href="gestionar-contenido.php"><i class="fas fa-film"></i><span>Gestionar Contenido</span></a></li>
            <li><a href="categorias.php"><i class="fas fa-tags"></i><span>Categorías</span></a></li>
            <li><a href="usuarios.php"><i class="fas fa-users"></i><span>Usuarios</span></a></li>
            <li><a href="estadisticas.php"><i class="fas fa-chart-bar"></i><span>Estadísticas</span></a></li>
            <li><a href="../index.php"><i class="fas fa-arrow-left"></i><span>Volver al Inicio</span></a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i><span>Cerrar Sesión</span></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="header">
            <h1>Panel de Administración</h1>
            <div class="user-info">
                <span>Bienvenido, <strong><?php echo $_SESSION['username']; ?></strong></span>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-film stat-icon"></i>
                <h3>Películas</h3>
                <div class="stat-value"><?php echo $stats['peliculas']; ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-tv stat-icon"></i>
                <h3>Series</h3>
                <div class="stat-value"><?php echo $stats['series']; ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-users stat-icon"></i>
                <h3>Usuarios</h3>
                <div class="stat-value"><?php echo $stats['usuarios']; ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-eye stat-icon"></i>
                <h3>Reproducciones</h3>
                <div class="stat-value"><?php echo number_format($stats['vistas']); ?></div>
            </div>
        </div>

        <div class="content-section">
            <div class="section-header">
                <h2>Contenido Reciente</h2>
                <a href="subir-contenido.php" class="btn">
                    <i class="fas fa-plus"></i> Subir Nuevo Contenido
                </a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Portada</th>
                        <th>Título</th>
                        <th>Tipo</th>
                        <th>Categoría</th>
                        <th>Año</th>
                        <th>Vistas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contenidoReciente as $item): ?>
                    <tr>
                        <td>
                            <?php if ($item['portada']): ?>
                                <img src="<?php echo '../' . PORTADAS_URL . $item['portada']; ?>" class="content-thumb" alt="">
                            <?php else: ?>
                                <div class="content-thumb" style="background: #333;"></div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo htmlspecialchars($item['titulo']); ?></strong></td>
                        <td>
                            <span class="badge badge-<?php echo $item['tipo']; ?>">
                                <?php echo ucfirst($item['tipo']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $cat = $db->prepare("SELECT nombre FROM categorias WHERE id = ?");
                            $cat->execute([$item['categoria_id']]);
                            echo $cat->fetch()['nombre'] ?? 'Sin categoría';
                            ?>
                        </td>
                        <td><?php echo $item['año']; ?></td>
                        <td><?php echo number_format($item['vistas']); ?></td>
                        <td>
                            <div class="actions">
                                <a href="editar-contenido.php?id=<?php echo $item['id']; ?>" class="btn-icon" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../detalle.php?id=<?php echo $item['id']; ?>" class="btn-icon" title="Ver">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button onclick="eliminarContenido(<?php echo $item['id']; ?>)" class="btn-icon" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        function eliminarContenido(id) {
            if (confirm('¿Estás seguro de eliminar este contenido?')) {
                window.location.href = 'eliminar-contenido.php?id=' + id;
            }
        }
    </script>
</body>
</html>