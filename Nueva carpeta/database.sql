-- Base de datos para NetflixLocal
CREATE DATABASE IF NOT EXISTS netflix_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE netflix_local;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    rol ENUM('admin', 'usuario') DEFAULT 'usuario',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL,
    avatar VARCHAR(255) DEFAULT 'default.png'
);

-- Tabla de categorías
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    icono VARCHAR(50)
);

-- Tabla de contenido (películas y series)
CREATE TABLE contenido (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    titulo_original VARCHAR(255),
    tipo ENUM('pelicula', 'serie') NOT NULL,
    descripcion TEXT,
    año INT,
    duracion INT COMMENT 'Duración en minutos',
    calificacion DECIMAL(3,1) DEFAULT 0.0,
    categoria_id INT,
    portada VARCHAR(255),
    banner VARCHAR(255),
    trailer_url VARCHAR(500),
    archivo_video VARCHAR(255),
    calidad VARCHAR(20) DEFAULT 'HD',
    idioma VARCHAR(50) DEFAULT 'Español',
    subtitulos VARCHAR(255),
    director VARCHAR(255),
    reparto TEXT,
    vistas INT DEFAULT 0,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    destacado BOOLEAN DEFAULT FALSE,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
    INDEX idx_tipo (tipo),
    INDEX idx_categoria (categoria_id),
    INDEX idx_destacado (destacado)
);

-- Tabla de temporadas (para series)
CREATE TABLE temporadas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contenido_id INT NOT NULL,
    numero_temporada INT NOT NULL,
    titulo VARCHAR(255),
    descripcion TEXT,
    año INT,
    FOREIGN KEY (contenido_id) REFERENCES contenido(id) ON DELETE CASCADE,
    UNIQUE KEY unique_temporada (contenido_id, numero_temporada)
);

-- Tabla de episodios
CREATE TABLE episodios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    temporada_id INT NOT NULL,
    numero_episodio INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    duracion INT,
    archivo_video VARCHAR(255) NOT NULL,
    miniatura VARCHAR(255),
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (temporada_id) REFERENCES temporadas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_episodio (temporada_id, numero_episodio)
);

-- Tabla de progreso de visualización
CREATE TABLE progreso_visualizacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    contenido_id INT,
    episodio_id INT,
    tiempo_visto INT DEFAULT 0 COMMENT 'Segundos vistos',
    duracion_total INT COMMENT 'Duración total en segundos',
    completado BOOLEAN DEFAULT FALSE,
    ultima_visualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (contenido_id) REFERENCES contenido(id) ON DELETE CASCADE,
    FOREIGN KEY (episodio_id) REFERENCES episodios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_progreso (usuario_id, contenido_id, episodio_id)
);

-- Tabla de favoritos
CREATE TABLE favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    contenido_id INT NOT NULL,
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (contenido_id) REFERENCES contenido(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorito (usuario_id, contenido_id)
);

-- Tabla de valoraciones
CREATE TABLE valoraciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    contenido_id INT NOT NULL,
    puntuacion INT CHECK (puntuacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha_valoracion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (contenido_id) REFERENCES contenido(id) ON DELETE CASCADE,
    UNIQUE KEY unique_valoracion (usuario_id, contenido_id)
);

-- Insertar usuario administrador por defecto
INSERT INTO usuarios (username, password, email, rol) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@netflixlocal.com', 'admin');
-- Contraseña por defecto: admin123

-- Insertar categorías por defecto
INSERT INTO categorias (nombre, descripcion, icono) VALUES
('Acción', 'Películas y series de acción', 'fa-bolt'),
('Comedia', 'Contenido de comedia', 'fa-laugh'),
('Drama', 'Drama y contenido emocional', 'fa-masks-theater'),
('Terror', 'Películas de miedo y suspense', 'fa-ghost'),
('Ciencia Ficción', 'Ciencia ficción y fantasía', 'fa-rocket'),
('Romance', 'Películas románticas', 'fa-heart'),
('Documentales', 'Documentales y contenido educativo', 'fa-book'),
('Animación', 'Películas y series animadas', 'fa-film'),
('Thriller', 'Suspense y thrillers', 'fa-exclamation-triangle'),
('Aventura', 'Aventuras épicas', 'fa-map');