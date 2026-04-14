

CREATE DATABASE IF NOT EXISTS bd_sistema
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bd_sistema;

-- ============================================================
--  DOMINIO UBICACION
-- ============================================================

CREATE TABLE continente (
    id_continente INT          AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    codigo        CHAR(2)      NOT NULL UNIQUE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE pais (
    id_pais       INT          AUTO_INCREMENT PRIMARY KEY,
    id_continente INT          NOT NULL,
    nombre        VARCHAR(100) NOT NULL,
    codigo_iso    CHAR(3)      NOT NULL UNIQUE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pais_continente
        FOREIGN KEY (id_continente) REFERENCES continente(id_continente)
);

CREATE TABLE departamento (
    id_departamento INT          AUTO_INCREMENT PRIMARY KEY,
    id_pais         INT          NOT NULL,
    nombre          VARCHAR(100) NOT NULL,
    codigo          VARCHAR(10),
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dpto_pais
        FOREIGN KEY (id_pais) REFERENCES pais(id_pais)
);

CREATE TABLE ciudad (
    id_ciudad       INT          AUTO_INCREMENT PRIMARY KEY,
    id_departamento INT         NOT NULL,
    nombre          VARCHAR(100) NOT NULL,
    codigo_postal   VARCHAR(10),
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ciudad_dpto
        FOREIGN KEY (id_departamento) REFERENCES departamento(id_departamento)
);

CREATE TABLE barrio (
    id_barrio  INT          AUTO_INCREMENT PRIMARY KEY,
    id_ciudad  INT          NOT NULL,
    nombre     VARCHAR(100) NOT NULL,
    zona       VARCHAR(50),
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_barrio_ciudad
        FOREIGN KEY (id_ciudad) REFERENCES ciudad(id_ciudad)
);

-- ============================================================
--  DOMINIO COMERCIAL
-- ============================================================

CREATE TABLE categoria (
    id_categoria INT          AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(100) NOT NULL,
    descripcion  TEXT,
    id_padre     INT          DEFAULT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_categoria_padre
        FOREIGN KEY (id_padre) REFERENCES categoria(id_categoria)
);

CREATE TABLE producto (
    id_producto  INT            AUTO_INCREMENT PRIMARY KEY,
    id_categoria INT            NOT NULL,
    nombre       VARCHAR(150)   NOT NULL,
    descripcion  TEXT,
    precio       DECIMAL(10,2)  NOT NULL,
    stock        INT            NOT NULL DEFAULT 0,
    created_at   TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_producto_categoria
        FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria)
);

-- ============================================================
--  DOMINIO SEGURIDAD Y ACCESO
-- ============================================================

CREATE TABLE personas (
    id_persona INT          AUTO_INCREMENT PRIMARY KEY,
    nombres    VARCHAR(100) NOT NULL,
    apellidos  VARCHAR(100) NOT NULL,
    documento  VARCHAR(20)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    telefono   VARCHAR(20),
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE roles (
    id_rol      INT          AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(50)  NOT NULL UNIQUE,
    descripcion TEXT,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE usuario (
    id_usuario    INT          AUTO_INCREMENT PRIMARY KEY,
    id_persona    INT          NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_persona
        FOREIGN KEY (id_persona) REFERENCES personas(id_persona)
);

-- Tabla puente N:M usuario ↔ roles
CREATE TABLE usuario_roles (
    id_usuario  INT       NOT NULL,
    id_rol      INT       NOT NULL,
    asignado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_rol),
    CONSTRAINT fk_ur_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    CONSTRAINT fk_ur_rol     FOREIGN KEY (id_rol)     REFERENCES roles(id_rol)
);

CREATE TABLE factura (
    id_factura INT            AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT            NOT NULL,
    fecha      DATE           NOT NULL,
    total      DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    estado     VARCHAR(20)    NOT NULL DEFAULT 'pendiente',
    created_at TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_factura_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE TABLE detalle_factura (
    id_detalle      INT            AUTO_INCREMENT PRIMARY KEY,
    id_factura      INT            NOT NULL,
    id_producto     INT            NOT NULL,
    cantidad        INT            NOT NULL,
    precio_unitario DECIMAL(10,2)  NOT NULL,
    subtotal        DECIMAL(12,2)  GENERATED ALWAYS AS (cantidad * precio_unitario) STORED,
    CONSTRAINT fk_detalle_factura  FOREIGN KEY (id_factura)  REFERENCES factura(id_factura),
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
);


--  DATOS DE PRUEBA - 5 registros por tabla


-- ------------------------------------------------------------
-- CONTINENTES
-- ------------------------------------------------------------
INSERT INTO continente (nombre, codigo) VALUES
('América',  'AM'),
('Europa',   'EU'),
('Asia',     'AS'),
('África',   'AF'),
('Oceanía',  'OC');

-- ------------------------------------------------------------
-- PAISES  (1:N con continente)
-- ------------------------------------------------------------
INSERT INTO pais (id_continente, nombre, codigo_iso) VALUES
(1, 'Colombia',    'COL'),
(1, 'Argentina',   'ARG'),
(1, 'México',      'MEX'),
(2, 'España',      'ESP'),
(3, 'Japón',       'JPN');

-- ------------------------------------------------------------
-- DEPARTAMENTOS  (1:N con pais)
-- ------------------------------------------------------------
INSERT INTO departamento (id_pais, nombre, codigo) VALUES
(1, 'Huila',        'HUI'),
(1, 'Cundinamarca', 'CUN'),
(1, 'Antioquia',    'ANT'),
(2, 'Buenos Aires', 'BAI'),
(4, 'Madrid',       'MAD');

-- ------------------------------------------------------------
-- CIUDADES  (1:N con departamento)
-- ------------------------------------------------------------
INSERT INTO ciudad (id_departameneto, nombre, codigo_postal) VALUES
(1, 'Neiva',         '410001'),
(2, 'Bogotá',        '110111'),
(3, 'Medellín',      '050001'),
(4, 'Buenos Aires',  'C1000'),
(5, 'Madrid',        '28001');

-- ------------------------------------------------------------
-- BARRIOS  (1:N con ciudad)
-- ------------------------------------------------------------
INSERT INTO barrio (id_ciudad, nombre, zona) VALUES
(1, 'La Gaitana',      'Norte'),
(2, 'Chapinero',       'Centro'),
(3, 'El Poblado',      'Sur'),
(4, 'Palermo',         'Este'),
(5, 'Salamanca',       'Centro');

-- ------------------------------------------------------------
-- CATEGORIAS  (autorrelacion 1:N)
-- ------------------------------------------------------------
INSERT INTO categoria (nombre, descripcion, id_padre) VALUES
('Tecnología',    'Productos tecnológicos en general',   NULL),
('Ropa',          'Prendas de vestir',                   NULL),
('Smartphones',   'Teléfonos inteligentes',              1),
('Laptops',       'Computadoras portátiles',             1),
('Ropa Deportiva','Prendas para deporte y actividad',    2);

-- ------------------------------------------------------------
-- PRODUCTOS  (1:N con categoria)
-- ------------------------------------------------------------
INSERT INTO producto (id_categoria, nombre, descripcion, precio, stock) VALUES
(3, 'iPhone 15 Pro',      'Apple 256GB Titanio',            5800000.00, 8),
(3, 'Samsung Galaxy S24', 'Samsung 256GB Android',          4200000.00, 12),
(4, 'MacBook Air M3',     'Apple 8GB RAM 256GB SSD',        7900000.00, 5),
(4, 'Dell Inspiron 15',   'Intel i5 16GB RAM 512GB SSD',    3500000.00, 10),
(5, 'Camiseta Nike Dry',  'Camiseta deportiva talla M',        95000.00, 50);

-- ------------------------------------------------------------
-- PERSONAS
-- ------------------------------------------------------------
INSERT INTO personas (nombres, apellidos, documento, email, telefono) VALUES
('Carlos',   'Rodríguez Torres',  '1075123456', 'carlos.rodriguez@email.com',  '3101234567'),
('María',    'González Pérez',    '1075654321', 'maria.gonzalez@email.com',    '3209876543'),
('Andrés',   'Martínez López',    '1075789012', 'andres.martinez@email.com',   '3154567890'),
('Luisa',    'Fernández Ruiz',    '1075345678', 'luisa.fernandez@email.com',   '3187654321'),
('Jorge',    'Vargas Castillo',   '1075901234', 'jorge.vargas@email.com',      '3162345678');

-- ------------------------------------------------------------
-- ROLES
-- ------------------------------------------------------------
INSERT INTO roles (nombre, descripcion, activo) VALUES
('Administrador', 'Acceso total al sistema',                        1),
('Vendedor',      'Gestión de ventas, productos y facturas',        1),
('Cliente',       'Consulta de productos y facturas propias',       1),
('Bodeguero',     'Gestión de inventario y stock',                  1),
('Soporte',       'Atención al cliente y resolución de incidentes', 1);

-- ------------------------------------------------------------
-- USUARIOS  (1:N con personas — una persona puede tener N usuarios)
-- ------------------------------------------------------------
INSERT INTO usuario (id_persona, username, password_hash, activo) VALUES
(1, 'carlos.r',   SHA2('Admin2024!', 256), 1),
(2, 'maria.g',    SHA2('Venta2024!', 256), 1),
(3, 'andres.m',   SHA2('Clien2024!', 256), 1),
(4, 'luisa.f',    SHA2('Bodeg2024!', 256), 1),
(5, 'jorge.v',    SHA2('Sopor2024!', 256), 1);

-- ------------------------------------------------------------
-- USUARIO_ROLES  (N:M)
-- ------------------------------------------------------------
INSERT INTO usuario_roles (id_usuario, id_rol) VALUES
(1, 1),   -- carlos  → Administrador
(1, 2),   -- carlos  → Vendedor (un admin también vende)
(2, 2),   -- maria   → Vendedor
(3, 3),   -- andres  → Cliente
(4, 4),   -- luisa   → Bodeguero
(5, 5);   -- jorge   → Soporte

-- ------------------------------------------------------------
-- FACTURAS  (1:N con usuario)
-- ------------------------------------------------------------
INSERT INTO factura (id_usuario, fecha, total, estado) VALUES
(1, '2025-03-10', 13700000.00, 'pagada'),
(2, '2025-03-15',  4200000.00, 'pagada'),
(3, '2025-03-20',  3500000.00, 'pagada'),
(3, '2025-04-01',    95000.00, 'pendiente'),
(2, '2025-04-08',  5800000.00, 'pendiente');

-- ------------------------------------------------------------
-- DETALLES DE FACTURA  (1:N con factura y producto)
-- ------------------------------------------------------------
INSERT INTO detalle_factura (id_factura, id_producto, cantidad, precio_unitario) VALUES
(1, 1, 1, 5800000.00),   -- Factura 1: iPhone 15 Pro
(1, 3, 1, 7900000.00),   -- Factura 1: MacBook Air M3  (total 13.700.000 — ajusta factura si quieres)
(2, 2, 1, 4200000.00),   -- Factura 2: Samsung Galaxy S24
(3, 4, 1, 3500000.00),   -- Factura 3: Dell Inspiron
(4, 5, 1,   95000.00),   -- Factura 4: Camiseta Nike
(5, 1, 1, 5800000.00);   -- Factura 5: iPhone 15 Pro


--  VERIFICACION FINAL
SELECT 'continente'      AS tabla, COUNT(*) AS registros FROM continente
UNION ALL SELECT 'pais',              COUNT(*) FROM pais
UNION ALL SELECT 'departamento',      COUNT(*) FROM departamento
UNION ALL SELECT 'ciudad',            COUNT(*) FROM ciudad
UNION ALL SELECT 'barrio',            COUNT(*) FROM barrio
UNION ALL SELECT 'categoria',         COUNT(*) FROM categoria
UNION ALL SELECT 'producto',          COUNT(*) FROM producto
UNION ALL SELECT 'personas',          COUNT(*) FROM personas
UNION ALL SELECT 'roles',             COUNT(*) FROM roles
UNION ALL SELECT 'usuario',           COUNT(*) FROM usuario
UNION ALL SELECT 'usuario_roles',     COUNT(*) FROM usuario_roles
UNION ALL SELECT 'factura',           COUNT(*) FROM factura
UNION ALL SELECT 'detalle_factura',   COUNT(*) FROM detalle_factura
USE bd_sistema;
SELECT * FROM usuario u 

