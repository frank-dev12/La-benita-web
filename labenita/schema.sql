-- =============================================================================
-- LA BENITA RESTAURANTE — Esquema y datos de prueba
-- Motor: MySQL 5.7+ / MariaDB 10.3+  |  Charset: utf8mb4
-- Importar desde phpMyAdmin, MySQL Workbench o: mysql -u root -p < schema.sql
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS labenita_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE labenita_db;

DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS platos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- USUARIOS
-- Contraseña del administrador: Admin123!
-- Hash bcrypt compatible con password_verify() de PHP
-- -----------------------------------------------------------------------------
CREATE TABLE usuarios (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(120) NOT NULL,
  email      VARCHAR(160) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  rol        ENUM('administrador', 'editor') NOT NULL DEFAULT 'administrador',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Administrador', 'admin@labenita.com', '$2y$10$RGvrEECkPilziQWlM8QxnuiBkdbHYHlRBb1Hw1jAeNtCTLJUM8p/G', 'administrador');

-- -----------------------------------------------------------------------------
-- CATEGORÍAS
-- -----------------------------------------------------------------------------
CREATE TABLE categorias (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  icono  VARCHAR(80) NOT NULL DEFAULT 'bi-grid',
  activa TINYINT(1) NOT NULL DEFAULT 1,
  orden  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categorias (id, nombre, icono, activa, orden) VALUES
(1, 'Criollos',  'bi-fire',            1, 1),
(2, 'Parrillas', 'bi-egg-fried',       1, 2),
(3, 'Pastas',    'bi-share',           1, 3),
(4, 'Ceviches',  'bi-water',           1, 4),
(5, 'Entradas',  'bi-cup-hot',         1, 5),
(6, 'Bebidas',   'bi-cup-straw',       1, 6);

-- -----------------------------------------------------------------------------
-- PLATOS
-- -----------------------------------------------------------------------------
CREATE TABLE platos (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id         INT UNSIGNED NOT NULL,
  nombre               VARCHAR(160) NOT NULL,
  descripcion          TEXT NOT NULL,
  descripcion_corta    VARCHAR(255) NOT NULL,
  ingredientes         TEXT NOT NULL,
  tiempo_preparacion   VARCHAR(40) NOT NULL,
  precio               DECIMAL(10,2) NOT NULL,
  imagen               VARCHAR(500) NOT NULL,
  destacado            TINYINT(1) NOT NULL DEFAULT 0,
  activo               TINYINT(1) NOT NULL DEFAULT 1,
  created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_platos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO platos
(categoria_id, nombre, descripcion, descripcion_corta, ingredientes, tiempo_preparacion, precio, imagen, destacado, activo)
VALUES
(4, 'Ceviche Clásico',
 'Pescado fresco cortado en cubos, marinado en limón con ají limo, cebolla roja y cilantro. Servido con camote, choclo y cancha serrana.',
 'Pescado fresco al limón con camote, choclo y cancha.',
 'Pescado blanco, limón, ají limo, cebolla roja, cilantro, camote, choclo, cancha, sal.',
 '15 - 20 minutos', 36.00,
 'https://images.unsplash.com/photo-1535390930823-cd3d0c45d414?auto=format&fit=crop&w=900&q=80', 1, 1),

(1, 'Lomo Saltado',
 'Tradicional lomo saltado con trozos de carne de res salteados al wok con cebolla, tomate, ají amarillo y sillao. Acompañado de papas fritas y arroz blanco.',
 'Lomo de res salteado al wok con papas fritas y arroz.',
 'Lomo de res, cebolla roja, tomate, ají amarillo, ajo, sillao, vinagre, papas, arroz.',
 '25 - 30 minutos', 42.00,
 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=900&q=80', 1, 1),

(3, 'Fettuccine a la Huancaína',
 'Fettuccine al dente bañado en cremosa salsa huancaína de ají amarillo, queso fresco y leche, coronado con huevo sancochado y aceituna.',
 'Pasta fresca con salsa huancaína cremosa.',
 'Fettuccine, ají amarillo, queso fresco, leche, galletas, ajo, huevo, aceituna, aceite.',
 '20 - 25 minutos', 38.00,
 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=900&q=80', 1, 1),

(2, 'Pollo a la Brasa',
 'Pollo marinado 24 horas en ají panca, romero, comino y ajo, asado a la brasa. Se sirve con papas doradas, ensalada criolla y salsas de la casa.',
 'Pollo marinado y asado a la brasa con papas y ensalada.',
 'Pollo, ají panca, ajo, comino, romero, soya, papas, lechuga, tomate, salsas.',
 '40 - 45 minutos', 39.00,
 'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=900&q=80', 1, 1),

(1, 'Ají de Gallina',
 'Pechuga deshilachada en salsa de ají amarillo, pecanas y queso parmesano. Acompañado de arroz, papa sancochada y huevo.',
 'Clásico limeño cremoso con ají amarillo y pecanas.',
 'Pechuga de pollo, ají amarillo, pecanas, pan, leche, parmesano, papa, arroz, huevo.',
 '35 - 40 minutos', 34.00,
 'https://images.unsplash.com/photo-1604908177522-040170ad3711?auto=format&fit=crop&w=900&q=80', 1, 1),

(4, 'Ceviche Mixto',
 'Pescado, pulpo, calamar y conchas marinado al limón, con leche de tigre intensa y toques de rocoto.',
 'Mariscos y pescado en leche de tigre.',
 'Pescado, pulpo, calamar, conchas, limón, rocoto, cilantro, cebolla, camote, choclo.',
 '20 minutos', 44.00,
 'https://images.unsplash.com/photo-1604908177453-7462950a6a3b?auto=format&fit=crop&w=900&q=80', 1, 1),

(5, 'Causa Limeña',
 'Capas de papa amarilla al limón, palta y pollo en mayonesa de la casa. Presentación fría y elegante.',
 'Papa amarilla, palta y pollo en capas.',
 'Papa amarilla, limón, ají amarillo, palta, pollo, mayonesa, aceituna.',
 '30 minutos', 28.00,
 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=900&q=80', 0, 1),

(5, 'Papa a la Huancaína',
 'Papas sancochadas bañadas en salsa huancaína, con huevo, aceituna y lechuga.',
 'Entrada clásica con salsa de ají amarillo.',
 'Papa, ají amarillo, queso fresco, leche, galleta, huevo, aceituna, lechuga.',
 '20 minutos', 18.00,
 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80', 0, 1),

(1, 'Arroz con Pollo',
 'Arroz verde cilantro con pollo jugoso, arvejas, zanahoria y ají amarillo. Servido con salsa criolla.',
 'Arroz al cilantro con pollo y verduras.',
 'Arroz, pollo, cilantro, arvejas, zanahoria, ají amarillo, cerveza, ajo.',
 '40 minutos', 32.00,
 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=900&q=80', 0, 1),

(1, 'Seco de Res',
 'Estofado de res a la norteña con cilantro, chicha de jora y frejoles. Acompañado de yuca o arroz.',
 'Estofado norteño de res al cilantro.',
 'Res, cilantro, chicha de jora, ají amarillo, cebolla, ajo, frejoles, yuca.',
 '50 minutos', 40.00,
 'https://images.unsplash.com/photo-1432139555190-58524dae6a55?auto=format&fit=crop&w=900&q=80', 0, 1),

(2, 'Anticuchos de Corazón',
 'Brochetas de corazón marinado en ají panca y comino, a la parrilla, con papa dorada y salsa de ají.',
 'Brochetas a la parrilla con ají panca.',
 'Corazón de res, ají panca, comino, ajo, vinagre, papa, choclo, ají.',
 '25 minutos', 30.00,
 'https://images.unsplash.com/photo-1529193591184-b1d58069ecdd?auto=format&fit=crop&w=900&q=80', 0, 1),

(2, 'Bife de Chorizo',
 'Corte jugoso a la parrilla, punto a elección, con chimichurri, papas rústicas y ensalada de la casa.',
 'Corte de res a la parrilla con chimichurri.',
 'Bife de chorizo, sal, pimienta, chimichurri, papas, rúcula, tomate.',
 '25 - 35 minutos', 58.00,
 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=900&q=80', 0, 1),

(2, 'Chuleta de Cerdo Ahumada',
 'Chuleta marinada y ahumada a la brasa, glaseada con miel de caña y mostaza Dijon.',
 'Cerdo ahumado con glaseado de miel.',
 'Chuleta de cerdo, miel, mostaza, ajo, tomillo, papas, manzana.',
 '35 minutos', 41.00,
 'https://images.unsplash.com/photo-1432139555190-58524dae6a55?auto=format&fit=crop&w=900&q=80', 0, 1),

(3, 'Tallarines Verdes con Bistec',
 'Pasta en pesto de albahaca y espinaca peruano, con bistec jugoso a la plancha.',
 'Pesto criollo con bistec a la plancha.',
 'Tallarines, albahaca, espinaca, pecanas, queso, bistec, ajo, aceite de oliva.',
 '25 minutos', 37.00,
 'https://images.unsplash.com/photo-1473093295043-cdd812d0e601?auto=format&fit=crop&w=900&q=80', 0, 1),

(3, 'Lasaña de Ají de Gallina',
 'Lasaña horneada rellena de ají de gallina, bechamel y queso gratinado.',
 'Fusión italiana-peruana gratinada.',
 'Láminas de pasta, ají de gallina, bechamel, mozzarella, parmesano.',
 '45 minutos', 39.00,
 'https://images.unsplash.com/photo-1574894709920-11b28e7365e5?auto=format&fit=crop&w=900&q=80', 0, 1),

(4, 'Tiradito de Pescado',
 'Láminas de pescado fresco con leche de tigre de ají amarillo y aceite de sésamo.',
 'Pescado en láminas con ají amarillo.',
 'Pescado blanco, limón, ají amarillo, sésamo, cilantro, camote.',
 '15 minutos', 38.00,
 'https://images.unsplash.com/photo-1579584425555-c3ce17fd4351?auto=format&fit=crop&w=900&q=80', 0, 1),

(4, 'Ceviche Negro',
 'Pescado y calamar en tinta, limón y ají, con cancha y camote morado.',
 'Ceviche intenso a la tinta.',
 'Pescado, calamar, tinta, limón, ají, cebolla, camote morado, cancha.',
 '20 minutos', 42.00,
 'https://images.unsplash.com/photo-1553621042-f6e147245754?auto=format&fit=crop&w=900&q=80', 0, 1),

(5, 'Tequeños de Queso',
 'Dedos crocantes de masa rellenos de queso andino, con guacamole y salsa huancaína.',
 'Entrada crocante para compartir.',
 'Masa, queso andino, palta, ají amarillo, cilantro.',
 '15 minutos', 22.00,
 'https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?auto=format&fit=crop&w=900&q=80', 0, 1),

(6, 'Pisco Sour',
 'Cóctel bandera con pisco acholado, limón, jarabe, clara de huevo y amargo de angostura.',
 'El clásico de la barra.',
 'Pisco, limón, jarabe de goma, clara de huevo, angostura.',
 '5 minutos', 24.00,
 'https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=900&q=80', 0, 1),

(6, 'Chicha Morada',
 'Bebida de maíz morado, piña, canela y clavo, servida bien fría.',
 'Refresco tradicional de maíz morado.',
 'Maíz morado, piña, manzana, canela, clavo, limón, azúcar.',
 '10 minutos', 10.00,
 'https://images.unsplash.com/photo-1546173159-315724a31696?auto=format&fit=crop&w=900&q=80', 0, 1),

(6, 'Maracuyá Frozen',
 'Frozen de maracuyá, pisco opcional y hierbabuena.',
 'Refrescante frozen de la casa.',
 'Maracuyá, hielo, azúcar, hierbabuena, pisco (opcional).',
 '5 minutos', 16.00,
 'https://images.unsplash.com/photo-1544145945-f90431865c7a?auto=format&fit=crop&w=900&q=80', 0, 1),

(1, 'Tacu Tacu con Lomo',
 'Tacu tacu crocante de arroz y frejoles, coronado con lomo fino al jugo.',
 'Clásico criollo con lomo fino.',
 'Arroz, frejoles, lomo fino, cebolla, tomate, ají, huevo.',
 '30 minutos', 46.00,
 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=900&q=80', 0, 1),

(2, 'Parrilla Mixta para Dos',
 'Selección de res, pollo, chorizo y anticucho, con papas y ensaladas.',
 'Tabla de parrilla para compartir.',
 'Res, pollo, chorizo, anticucho, papas, ensalada, chimichurri.',
 '40 minutos', 89.00,
 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=900&q=80', 0, 1),

(3, 'Raviolis de Ají Amarillo',
 'Pasta rellena de ricotta y ají amarillo, con mantequilla de hierbas.',
 'Pasta rellena de inspiración peruana.',
 'Harina, ricotta, ají amarillo, mantequilla, salvia, parmesano.',
 '30 minutos', 36.00,
 'https://images.unsplash.com/photo-1587740908075-9e203d27862c?auto=format&fit=crop&w=900&q=80', 0, 1);

-- Platos adicionales para alcanzar un menú amplio (activos / algunos inactivos)
INSERT INTO platos
(categoria_id, nombre, descripcion, descripcion_corta, ingredientes, tiempo_preparacion, precio, imagen, destacado, activo)
VALUES
(5, 'Ensalada de Quinua', 'Quinua, palta, cherry, pecanas y vinagreta de maracuyá.', 'Ensalada fresca con granos andinos.', 'Quinua, palta, tomate, pecanas, maracuyá, rúcula.', '15 minutos', 26.00, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80', 0, 1),
(1, 'Carapulcra con Sopa Seca', 'Guiso de papa seca y cerdo con tallarines al horno.', 'Fusión cañetana de la casa.', 'Papa seca, cerdo, maní, ají panca, tallarines.', '55 minutos', 38.00, 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80', 0, 1),
(4, 'Leche de Tigre', 'Shot intenso de marinada de ceviche con cancha.', 'Entrada líquida de la barra marina.', 'Pescado, limón, ají, cilantro, cancha.', '10 minutos', 14.00, 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=900&q=80', 0, 1),
(2, 'Costillas BBQ Nikkei', 'Costillas glaseadas con teriyaki y ají panca.', 'Cerdo nikkei a fuego lento.', 'Costillas, teriyaki, ají panca, jengibre, sésamo.', '50 minutos', 48.00, 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=900&q=80', 0, 1),
(6, 'Chilcano de Pisco', 'Pisco, ginger ale, limón y amargo.', 'Highball refrescante.', 'Pisco, ginger ale, limón, angostura, hielo.', '3 minutos', 22.00, 'https://images.unsplash.com/photo-1514362545857-3bc16c4c7d1b?auto=format&fit=crop&w=900&q=80', 0, 1),
(5, 'Choritos a la Chalaca', 'Mejillones con salsa criolla de tomate y limón.', 'Entrada marina crocante.', 'Choritos, tomate, cebolla, limón, cilantro, choclo.', '15 minutos', 24.00, 'https://images.unsplash.com/photo-1553621042-f6e147245754?auto=format&fit=crop&w=900&q=80', 0, 1),
(1, 'Rocoto Relleno Arequipeño', 'Rocoto horneado con carne, pasas y gratinado de queso.', 'Clásico arequipeño picante.', 'Rocoto, carne, pasas, aceituna, queso, papa.', '45 minutos', 35.00, 'https://images.unsplash.com/photo-1574484284002-952d92487c7f?auto=format&fit=crop&w=900&q=80', 0, 1),
(3, 'Spaghetti al Osso Buco', 'Pasta con ragú de osso buco y gremolata.', 'Ragú lento de ternera.', 'Spaghetti, osso buco, vino, tomate, gremolata.', '50 minutos', 45.00, 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=900&q=80', 0, 1),
(2, 'Pescado a la Chorrillana', 'Filete salteado con cebolla, tomate y ají.', 'Pescado salteado estilo chorrillos.', 'Pescado, cebolla, tomate, ají, sillao, arroz.', '25 minutos', 40.00, 'https://images.unsplash.com/photo-1519708227418-c8fd9a32b7a2?auto=format&fit=crop&w=900&q=80', 0, 1),
(6, 'Vino Tinto de la Casa (copa)', 'Malbec de cuerpo medio, taninos suaves.', 'Copa sugerida para carnes.', 'Malbec.', '1 minuto', 18.00, 'https://images.unsplash.com/photo-1510812431401-41d2bd2722f3?auto=format&fit=crop&w=900&q=80', 0, 1),
(5, 'Ceviche de Champiñones', 'Opción vegetariana al limón y rocoto.', 'Entrada veggie cítrica.', 'Champiñones, limón, rocoto, cilantro, cebolla, camote.', '15 minutos', 22.00, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80', 0, 0),
(1, 'Mondonguito a la Italiana', 'Guiso de mondongo, papas y arvejas.', 'Clásico casero limeño.', 'Mondongo, papa, arveja, tomate, vino, ajo.', '50 minutos', 33.00, 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=900&q=80', 0, 1);

-- Duplicados de temporada numerados para completar catálogo de demostración
INSERT INTO platos (categoria_id, nombre, descripcion, descripcion_corta, ingredientes, tiempo_preparacion, precio, imagen, destacado, activo)
SELECT
  1 + (n % 6),
  CONCAT('Especial de temporada ', n + 1),
  CONCAT('Preparación de temporada de la cocina de La Benita. Receta n.º ', n + 1, ' con producto de mercado y técnica de casa.'),
  'Plato de temporada del chef.',
  'Producto de mercado, hierbas, fondo de casa, limón, ají, sal.',
  '20 - 35 minutos',
  29.00 + (n % 15),
  'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=900&q=80',
  0,
  IF(n < 22, 1, 0)
FROM (
  SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
  UNION SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14
  UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19 UNION SELECT 20 UNION SELECT 21
  UNION SELECT 22 UNION SELECT 23
) nums;

-- -----------------------------------------------------------------------------
-- RESERVAS
-- -----------------------------------------------------------------------------
CREATE TABLE reservas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(120) NOT NULL,
  telefono   VARCHAR(40)  DEFAULT NULL,
  email      VARCHAR(160) DEFAULT NULL,
  fecha      DATE NOT NULL,
  hora       TIME NOT NULL,
  personas   TINYINT UNSIGNED NOT NULL,
  estado     ENUM('pendiente','confirmada','cancelada','atendida') NOT NULL DEFAULT 'pendiente',
  mensaje    VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO reservas (nombre, telefono, email, fecha, hora, personas, estado, mensaje) VALUES
('María Torres',  '987654321', 'maria@correo.com', CURDATE(), '13:00:00', 2, 'confirmada', NULL),
('Carlos Ruiz',   '912345678', 'carlos@correo.com', CURDATE(), '20:30:00', 4, 'pendiente', 'Cumpleaños'),
('Ana Paredes',   '999111222', 'ana@correo.com', CURDATE(), '19:00:00', 3, 'confirmada', NULL),
('Luis Mendoza',  '988777666', 'luis@correo.com', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 5, 'pendiente', NULL),
('Sofía Vega',    '976543210', 'sofia@correo.com', CURDATE(), '21:00:00', 2, 'confirmada', NULL),
('Jorge Aliaga',  '965432109', 'jorge@correo.com', DATE_SUB(CURDATE(), INTERVAL 1 DAY), '13:30:00', 6, 'atendida', NULL),
('Elena Castro',  '954321098', 'elena@correo.com', CURDATE(), '12:30:00', 2, 'confirmada', NULL),
('Pedro Salas',   '943210987', 'pedro@correo.com', CURDATE(), '18:00:00', 8, 'pendiente', 'Reunión familiar');

-- -----------------------------------------------------------------------------
-- PEDIDOS
-- -----------------------------------------------------------------------------
CREATE TABLE pedidos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero         INT UNSIGNED NOT NULL,
  cliente        VARCHAR(120) NOT NULL,
  mesa           VARCHAR(40)  DEFAULT NULL,
  tipo           VARCHAR(40)  NOT NULL DEFAULT 'Salón',
  total          DECIMAL(10,2) NOT NULL,
  estado         ENUM('pendiente','en_preparacion','completado','cancelado') NOT NULL DEFAULT 'pendiente',
  imagen         VARCHAR(500) DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO pedidos (numero, cliente, mesa, tipo, total, estado, imagen, created_at) VALUES
(1048, 'Mesa 5',  '5',  'Para llevar',  85.00, 'completado',     'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=200&q=80', NOW()),
(1047, 'Mesa 12', '12', 'Salón',        62.00, 'en_preparacion', 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=200&q=80', NOW()),
(1046, 'Delivery', NULL, 'Delivery',    48.00, 'completado',     'https://images.unsplash.com/photo-1535390930823-cd3d0c45d414?auto=format&fit=crop&w=200&q=80', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(1045, 'Mesa 3',  '3',  'Salón',        120.00,'completado',     'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=200&q=80', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1044, 'Mesa 8',  '8',  'Para llevar',  39.00, 'en_preparacion', 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=200&q=80', DATE_SUB(NOW(), INTERVAL 3 HOUR));

INSERT INTO pedidos (numero, cliente, mesa, tipo, total, estado, created_at) VALUES
(1043, 'Mesa 2', '2', 'Salón', 210.00, 'completado', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1042, 'Delivery', NULL, 'Delivery', 95.00, 'completado', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1041, 'Mesa 9', '9', 'Salón', 175.00, 'completado', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1040, 'Mesa 4', '4', 'Salón', 140.00, 'completado', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1039, 'Para llevar', NULL, 'Para llevar', 88.00, 'completado', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1038, 'Mesa 11', '11', 'Salón', 260.00, 'completado', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1037, 'Mesa 1', '1', 'Salón', 310.00, 'completado', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1036, 'Delivery', NULL, 'Delivery', 72.00, 'completado', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1035, 'Mesa 7', '7', 'Salón', 198.00, 'completado', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1034, 'Mesa 6', '6', 'Salón', 154.00, 'completado', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1033, 'Mesa 10', '10', 'Salón', 420.00, 'completado', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1032, 'Para llevar', NULL, 'Para llevar', 67.00, 'completado', DATE_SUB(NOW(), INTERVAL 6 DAY));

-- Pedidos extra de hoy para acercar el KPI de ventas / cantidad
INSERT INTO pedidos (numero, cliente, mesa, tipo, total, estado, created_at) VALUES
(1049, 'Mesa 14', '14', 'Salón', 230.00, 'completado', NOW()),
(1050, 'Mesa 16', '16', 'Salón', 190.00, 'completado', NOW()),
(1051, 'Delivery', NULL, 'Delivery', 76.00, 'completado', NOW()),
(1052, 'Mesa 1', '1', 'Salón', 155.00, 'completado', NOW()),
(1053, 'Mesa 18', '18', 'Salón', 340.00, 'completado', NOW()),
(1054, 'Para llevar', NULL, 'Para llevar', 64.00, 'en_preparacion', NOW()),
(1055, 'Mesa 20', '20', 'Salón', 280.00, 'completado', NOW()),
(1056, 'Mesa 21', '21', 'Salón', 110.00, 'completado', NOW()),
(1057, 'Delivery', NULL, 'Delivery', 92.00, 'completado', NOW()),
(1058, 'Mesa 22', '22', 'Salón', 205.00, 'completado', NOW()),
(1059, 'Mesa 4', '4', 'Salón', 178.00, 'completado', NOW()),
(1060, 'Mesa 15', '15', 'Salón', 99.00, 'pendiente', NOW());
