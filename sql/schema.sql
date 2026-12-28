-- schema.sql — Esquema inicial de base de datos
-- Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque (ASOBOSQUE)
-- Motor: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Timezone: todos los DATETIME se almacenan en UTC.

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- 1. usuarios
CREATE TABLE usuarios (
    id INT NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NULL,
    password_hash VARCHAR(255) NULL,
    codigo_activacion_hash VARCHAR(255) NULL,
    rol ENUM('admin','junta','usuario') NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 0,
    notificaciones_activas TINYINT(1) NOT NULL DEFAULT 1,
    intentos_fallidos INT NOT NULL DEFAULT 0,
    bloqueado_hasta DATETIME NULL,
    sesion_version INT NOT NULL DEFAULT 1,
    nombre VARCHAR(100) NULL,
    cedula VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    telefono VARCHAR(20) NULL,
    creado_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_username (username),
    UNIQUE KEY uq_usuarios_cedula (cedula),
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. viviendas
CREATE TABLE viviendas (
    id INT NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(20) NOT NULL,
    propietario_id INT NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME NOT NULL,
    actualizado_en DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_viviendas_codigo (codigo),
    KEY idx_viviendas_propietario_id (propietario_id),
    CONSTRAINT fk_viviendas_propietario
        FOREIGN KEY (propietario_id) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. recaudaciones
CREATE TABLE recaudaciones (
    id INT NOT NULL AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    monto_usd DECIMAL(10,2) NOT NULL,
    fecha_limite DATE NOT NULL,
    estado ENUM('activa','cerrada') NOT NULL DEFAULT 'activa',
    creado_por INT NOT NULL,
    creado_en DATETIME NOT NULL,
    request_id CHAR(36) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recaudaciones_request_id (request_id),
    KEY idx_recaudaciones_creado_por (creado_por),
    CONSTRAINT fk_recaudaciones_creado_por
        FOREIGN KEY (creado_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. pagos
CREATE TABLE pagos (
    id INT NOT NULL AUTO_INCREMENT,
    vivienda_id INT NOT NULL,
    recaudacion_id INT NULL,
    creado_por INT NOT NULL,
    confirmado_por INT NULL,
    recibido_por INT NULL,
    tipo ENUM('ordinario','extraordinario') NOT NULL,
    concepto VARCHAR(255) NOT NULL,
    periodo VARCHAR(7) NOT NULL,
    monto_usd DECIMAL(10,2) NOT NULL,
    tasa DECIMAL(10,2) NOT NULL,
    monto_bs DECIMAL(12,2) NOT NULL,
    fecha_pago DATE NOT NULL,
    banco VARCHAR(50) NULL,
    referencia VARCHAR(4) NULL,
    metodo ENUM('transferencia','pago_movil','efectivo') NOT NULL,
    estado ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
    motivo_rechazo VARCHAR(255) NULL,
    comprobante_url VARCHAR(255) NULL,
    solvencia_codigo VARCHAR(20) NULL,
    clave_unica VARCHAR(50) NULL,
    confirmado_en DATETIME NULL,
    creado_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pagos_solvencia_codigo (solvencia_codigo),
    UNIQUE KEY uq_pagos_clave_unica (clave_unica),
    KEY idx_pagos_vivienda_id (vivienda_id),
    KEY idx_pagos_recaudacion_id (recaudacion_id),
    KEY idx_pagos_creado_por (creado_por),
    KEY idx_pagos_confirmado_por (confirmado_por),
    KEY idx_pagos_recibido_por (recibido_por),
    CONSTRAINT fk_pagos_vivienda
        FOREIGN KEY (vivienda_id) REFERENCES viviendas (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_recaudacion
        FOREIGN KEY (recaudacion_id) REFERENCES recaudaciones (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_creado_por
        FOREIGN KEY (creado_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_confirmado_por
        FOREIGN KEY (confirmado_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pagos_recibido_por
        FOREIGN KEY (recibido_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. debe_haber
CREATE TABLE debe_haber (
    id INT NOT NULL AUTO_INCREMENT,
    periodo VARCHAR(7) NOT NULL,
    archivo_url VARCHAR(255) NOT NULL,
    tipo ENUM('imagen','pdf') NOT NULL,
    subido_por INT NOT NULL,
    subido_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_debe_haber_periodo (periodo),
    KEY idx_debe_haber_subido_por (subido_por),
    CONSTRAINT fk_debe_haber_subido_por
        FOREIGN KEY (subido_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. notificaciones
CREATE TABLE notificaciones (
    id INT NOT NULL AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    mensaje VARCHAR(255) NOT NULL,
    leida TINYINT(1) NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_notificaciones_usuario_id (usuario_id),
    CONSTRAINT fk_notificaciones_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. configuracion (fila única: id = 1)
CREATE TABLE configuracion (
    id INT NOT NULL AUTO_INCREMENT,
    cuota_ordinaria_usd DECIMAL(10,2) NOT NULL,
    actualizado_por INT NOT NULL,
    actualizado_en DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_configuracion_actualizado_por (actualizado_por),
    CONSTRAINT fk_configuracion_actualizado_por
        FOREIGN KEY (actualizado_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. accesos_vivienda
CREATE TABLE accesos_vivienda (
    id INT NOT NULL AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    vivienda_id INT NOT NULL,
    tipo ENUM('titular','inquilino') NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_por INT NOT NULL,
    creado_en DATETIME NOT NULL,
    revocado_en DATETIME NULL,
    request_id CHAR(36) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accesos_vivienda_usuario_vivienda (usuario_id, vivienda_id),
    UNIQUE KEY uq_accesos_vivienda_request_id (request_id),
    KEY idx_accesos_vivienda_usuario_id (usuario_id),
    KEY idx_accesos_vivienda_vivienda_id (vivienda_id),
    KEY idx_accesos_vivienda_creado_por (creado_por),
    CONSTRAINT fk_accesos_vivienda_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_accesos_vivienda_vivienda
        FOREIGN KEY (vivienda_id) REFERENCES viviendas (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_accesos_vivienda_creado_por
        FOREIGN KEY (creado_por) REFERENCES usuarios (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. migraciones_aplicadas
CREATE TABLE migraciones_aplicadas (
    nombre VARCHAR(100) NOT NULL,
    aplicada_en DATETIME NOT NULL,
    PRIMARY KEY (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
