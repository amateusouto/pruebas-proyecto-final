-- Base de datos: gestion_espacios

CREATE DATABASE IF NOT EXISTS `gestion_espacios`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `gestion_espacios`;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `comunidades_administradores`;
DROP TABLE IF EXISTS `comunidades`;
CREATE TABLE `comunidades` (
  `id_comunidad` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_postal` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_alta` datetime DEFAULT CURRENT_TIMESTAMP,
  `razon_social` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nif` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion_fiscal` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `codigo_postal_fiscal` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad_fiscal` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_facturacion` varchar(254) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `persona_contacto` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_suscripcion` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sin_pago',
  `precio_mensual` decimal(8,2) NOT NULL DEFAULT '10.00',
  PRIMARY KEY (`id_comunidad`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `comunidades` (`id_comunidad`, `nombre`, `direccion`, `ciudad`, `codigo_postal`, `fecha_alta`, `razon_social`, `nif`, `direccion_fiscal`, `codigo_postal_fiscal`, `ciudad_fiscal`, `email_facturacion`, `persona_contacto`, `estado_suscripcion`, `precio_mensual`) VALUES
(2, 'Las acacias', 'mayor 15', 'tarragona', '43481', '2026-12-05 18:07:15', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'sin_pago', '10.00');

DROP TABLE IF EXISTS `espacios`;
CREATE TABLE `espacios` (
  `id_espacio` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_comunidad` int NOT NULL,
  PRIMARY KEY (`id_espacio`),
  KEY `fk_espacio_comunidad` (`id_comunidad`),
  CONSTRAINT `fk_espacio_comunidad` FOREIGN KEY (`id_comunidad`) REFERENCES `comunidades` (`id_comunidad`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `espacios` (`id_espacio`, `nombre`, `tipo`, `id_comunidad`) VALUES
(1, 'garaje', 'zona comun', 2);

DROP TABLE IF EXISTS `incidencias`;
CREATE TABLE `incidencias` (
  `id_incidencia` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `prioridad` enum('Baja','Media','Alta','Urgente') COLLATE utf8mb4_unicode_ci DEFAULT 'Media',
  `estado` enum('Pendiente','Asignada','En Proceso','Finalizada','Rechazada') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `url_imagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_asignacion` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `id_usuario_reporta` int NOT NULL,
  `id_tecnico_asignado` int DEFAULT NULL,
  `id_espacio` int NOT NULL,
  `id_empresa` int DEFAULT NULL,
  `descripcion_empresa` text COLLATE utf8mb4_unicode_ci,
  `presupuesto` decimal(10,2) DEFAULT NULL,
  `tiempo_espera_dias` int DEFAULT NULL,
  `respuesta_empresa_actualizada_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id_incidencia`),
  KEY `fk_incidencia_usuario` (`id_usuario_reporta`),
  KEY `fk_incidencia_tecnico` (`id_tecnico_asignado`),
  KEY `fk_incidencia_espacio` (`id_espacio`),
  KEY `idx_incidencias_empresa` (`id_empresa`),
  CONSTRAINT `fk_incidencia_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacios` (`id_espacio`),
  CONSTRAINT `fk_incidencia_tecnico` FOREIGN KEY (`id_tecnico_asignado`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_incidencia_usuario` FOREIGN KEY (`id_usuario_reporta`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id_rol` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `roles` (`id_rol`, `nombre`, `descripcion`) VALUES
(1, 'Administrador', NULL),
(2, 'Vecino', NULL),
(3, 'Técnico', NULL),
(4, 'Empresa Reparaciones', NULL),
(5, 'Administrador de finca', NULL);

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_rol` int NOT NULL,
  `id_comunidad` int DEFAULT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_usuario_rol` (`id_rol`),
  KEY `fk_usuario_comunidad` (`id_comunidad`),
  CONSTRAINT `fk_usuario_comunidad` FOREIGN KEY (`id_comunidad`) REFERENCES `comunidades` (`id_comunidad`) ON DELETE SET NULL,
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `usuarios` (`id_usuario`, `nombre`, `apellidos`, `email`, `password`, `telefono`, `id_rol`, `id_comunidad`, `fecha_registro`) VALUES
(1, 'Admin', '', 'admin@localhost.es', '$2y$10$7SN38/WHo9vE/k7waxugBeB1pdTWeBN8Ox4DZQRHvXiuN0gmLaldS', NULL, 1, NULL, '2026-11-30 15:19:50'),
(4, 'abdef', '', 'factarragona05@gmail.com', '$2y$10$6JemWM3e/6kx777AzwFgbeHStWwrbXo.IPDpG47c0qjKu1S25sX9O', NULL, 4, NULL, '2026-12-05 18:05:32'),
(5, 'macia', 'mateu vidal', 'factarragona06@gmail.com', '$2y$10$7YGV9KcxDQGyD8T2QCMm3e5I/hSD0fS5/Z8AakS7qagIku6vXWo62', NULL, 5, 2, '2026-12-05 18:06:48'),
(6, 'macia', 'mateu vidal', 'factarragona01@gmail.com', '$2y$10$ucQHnGLoAqhuhabiN1wWdORj0te1WxbtyS67TMSykoOVMBYm40OFG', NULL, 2, 2, '2026-12-05 18:14:27');

CREATE TABLE `comunidades_administradores` (
  `id_comunidad` int NOT NULL,
  `id_usuario` int NOT NULL,
  PRIMARY KEY (`id_comunidad`, `id_usuario`),
  KEY `idx_comunidades_administradores_usuario` (`id_usuario`),
  CONSTRAINT `fk_comunidad_administrador_comunidad`
    FOREIGN KEY (`id_comunidad`) REFERENCES `comunidades` (`id_comunidad`) ON DELETE CASCADE,
  CONSTRAINT `fk_comunidad_administrador_usuario`
    FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `comunidades_administradores` (`id_comunidad`, `id_usuario`)
SELECT u.`id_comunidad`, u.`id_usuario`
FROM `usuarios` u
INNER JOIN `roles` r ON r.`id_rol` = u.`id_rol`
WHERE r.`nombre` = 'Administrador de finca'
  AND u.`id_comunidad` IS NOT NULL;
  
ALTER TABLE usuarios
    ADD COLUMN estado_cuenta ENUM('activa','pendiente','desactivada') NOT NULL DEFAULT 'activa',
    ADD COLUMN especialidad VARCHAR(150) NULL;

ALTER TABLE incidencias
    MODIFY COLUMN estado ENUM('Pendiente','Asignada','En Proceso','Finalizada','Rechazada','Cancelada') DEFAULT 'Pendiente',
    ADD COLUMN motivo_cancelacion VARCHAR(500) NULL,
    ADD COLUMN prioridad_validada ENUM('Baja','Media','Alta','Urgente') NULL,
    ADD COLUMN prioridad_validada_por INT NULL,
    ADD COLUMN prioridad_validada_en DATETIME(6) NULL;

SET FOREIGN_KEY_CHECKS = 1;
