-- =========================================================
-- Base de datos: finanzas_dashboard
-- Importar este archivo desde phpMyAdmin o desde la consola:
--   mysql -u root -p < schema.sql
--
-- Moneda: dólares (USD) — mercado objetivo EE. UU.
-- Rubro ejemplo: remodelación, construcción y limpieza.
--
-- NOTA: la tabla `usuarios` se crea aquí vacía; el sistema crea los
-- usuarios de ejemplo (dueno@demo.com / super@demo.com) automáticamente
-- en la primera visita a login.php.
-- =========================================================

CREATE DATABASE IF NOT EXISTS finanzas_dashboard
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE finanzas_dashboard;

DROP TABLE IF EXISTS transacciones;
DROP TABLE IF EXISTS facturas;
DROP TABLE IF EXISTS colaboradores;
DROP TABLE IF EXISTS contactos;
DROP TABLE IF EXISTS configuracion;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE transacciones (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    tipo               ENUM('ingreso', 'gasto') NOT NULL,
    monto              DECIMAL(12,2) NOT NULL,
    categoria          VARCHAR(60) NOT NULL,
    descripcion        VARCHAR(255) DEFAULT NULL,
    fecha              DATE NOT NULL,
    contacto_id        INT          DEFAULT NULL,
    origen             ENUM('manual', 'planilla') NOT NULL DEFAULT 'manual',
    colaborador_id     INT          DEFAULT NULL,
    nomina_id          INT          DEFAULT NULL,
    frecuencia_planilla ENUM('mes', 'quincena', 'semana', 'hora') DEFAULT NULL,
    creado_en          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Usuarios (roles). Las filas las crea login.php automáticamente.
-- =========================================================
CREATE TABLE usuarios (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(120) NOT NULL,
    email         VARCHAR(160) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol           ENUM('dueno','superadmin') NOT NULL DEFAULT 'dueno',
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    creado_en     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB;

-- =========================================================
-- Facturas (con vinculación a directorio y a su ingreso)
-- =========================================================
CREATE TABLE facturas (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    numero             VARCHAR(30)  NOT NULL,
    cliente            VARCHAR(120) NOT NULL,
    contacto_id        INT          DEFAULT NULL,
    transaccion_id     INT          DEFAULT NULL,
    monto              DECIMAL(12,2) NOT NULL,
    estado             ENUM('pendiente', 'pagada', 'vencida') NOT NULL DEFAULT 'pendiente',
    fecha_emision      DATE NOT NULL,
    fecha_vencimiento  DATE DEFAULT NULL,
    descripcion        VARCHAR(255) DEFAULT NULL,
    creado_en          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Colaboradores (planilla)
-- =========================================================
CREATE TABLE colaboradores (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(120) NOT NULL,
    puesto      VARCHAR(80)  DEFAULT NULL,
    tipo_pago   ENUM('hora', 'semana', 'quincena', 'mes') NOT NULL DEFAULT 'semana',
    tarifa      DECIMAL(12,2) NOT NULL DEFAULT 0,
    activo      TINYINT(1) NOT NULL DEFAULT 1,
    creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Nómina semanal (Estándar USA)
-- =========================================================
CREATE TABLE IF NOT EXISTS nominas_semanales (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id         INT NOT NULL DEFAULT 1,
    periodo_inicio     DATE NOT NULL,
    periodo_fin        DATE NOT NULL,
    fecha_pago         DATE NOT NULL,
    estado             ENUM('borrador', 'confirmada') NOT NULL DEFAULT 'borrador',
    total              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    notas              VARCHAR(255) DEFAULT NULL,
    actualizado_por    VARCHAR(120) DEFAULT NULL,
    creado_en          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_empresa_periodo (empresa_id, periodo_inicio, periodo_fin),
    INDEX idx_fecha_pago (fecha_pago)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS nomina_detalles (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    nomina_id          INT NOT NULL,
    colaborador_id     INT DEFAULT NULL,
    nombre_colaborador VARCHAR(120) NOT NULL,
    monto              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    sin_pago           TINYINT(1) NOT NULL DEFAULT 0,
    notas              VARCHAR(255) DEFAULT NULL,
    creado_en          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nomina (nomina_id),
    INDEX idx_colaborador (colaborador_id)
) ENGINE=InnoDB;

-- =========================================================
-- Contactos (clientes y proveedores)
-- =========================================================
CREATE TABLE contactos (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    tipo               ENUM('cliente', 'proveedor') NOT NULL,
    nombre             VARCHAR(120) NOT NULL,
    telefono           VARCHAR(40)  DEFAULT NULL,
    email              VARCHAR(120) DEFAULT NULL,
    gasto_periodico    TINYINT(1) NOT NULL DEFAULT 0,
    monto_periodico    DECIMAL(12,2) DEFAULT NULL,
    frecuencia         ENUM('semanal', 'quincenal', 'mensual') DEFAULT NULL,
    notas              VARCHAR(255) DEFAULT NULL,
    proyecto_finalizado TINYINT(1) NOT NULL DEFAULT 0,
    creado_en          TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- Recordatorios y notas pendientes de la empresa
-- =========================================================
CREATE TABLE IF NOT EXISTS recordatorios (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    titulo         VARCHAR(180) NOT NULL,
    notas          VARCHAR(500) DEFAULT NULL,
    fecha_limite   DATE DEFAULT NULL,
    estado         ENUM('pendiente', 'hecho') NOT NULL DEFAULT 'pendiente',
    creado_por     VARCHAR(120) DEFAULT NULL,
    creado_en      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado_fecha (estado, fecha_limite)
) ENGINE=InnoDB;

-- =========================================================
-- Configuración del negocio
-- =========================================================
CREATE TABLE configuracion (
    id                 INT PRIMARY KEY DEFAULT 1,
    nombre_negocio     VARCHAR(120) DEFAULT 'Mi Negocio',
    nombre_admin       VARCHAR(120) DEFAULT NULL,
    email_admin        VARCHAR(120) DEFAULT NULL,
    telefono_admin     VARCHAR(40)  DEFAULT NULL,
    tema               ENUM('claro', 'oscuro') NOT NULL DEFAULT 'claro',
    logo               VARCHAR(255) DEFAULT NULL,
    imagen_dashboard   VARCHAR(255) DEFAULT NULL,
    categorias_ingreso TEXT DEFAULT NULL,
    categorias_gasto   TEXT DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO configuracion (id, nombre_negocio, nombre_admin) VALUES (1, 'Remodelaciones Rivera', 'Dueño Demo');
