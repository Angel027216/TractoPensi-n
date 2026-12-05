-- Tracto Pension San Leonardo: esquema canonico para una instalacion nueva.
-- Generado desde el esquema activo de la aplicacion; no incluye datos de usuarios ni movimientos.
-- Incluye fotos de camiones, pagos de pensionados y las tablas activas de espacios y terrenos.
-- Selecciona una base de datos vacia antes de importar este archivo. Requiere MySQL 8.0.30; MariaDB no ha sido validado.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `control_diario_roles` (
  `id_rol` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_control_diario_rol_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `historial` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalles` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `linea` (
  `id_linea` int NOT NULL AUTO_INCREMENT,
  `nom_linea` varchar(80) NOT NULL,
  PRIMARY KEY (`id_linea`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `materiales` (
  `id_material` smallint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_material`),
  UNIQUE KEY `uq_material_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `user_id` int NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_password_resets_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `tarifas_diarias` (
  `id_tarifa` smallint unsigned NOT NULL AUTO_INCREMENT,
  `tipo_unidad` enum('CAMIONETA','TRAILER_SENCILLO','TORTON','TRAILER_FULL_DOBLE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria` enum('ESPECIAL','CASA','GENERAL') COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_tarifa`),
  UNIQUE KEY `uq_tarifa_tipo_categoria` (`tipo_unidad`,`categoria`),
  UNIQUE KEY `uq_tarifa_relacion` (`id_tarifa`,`tipo_unidad`,`categoria`),
  CONSTRAINT `chk_tarifa_categoria` CHECK ((((`tipo_unidad` = _cp850'CAMIONETA') and (`categoria` in (_cp850'CASA',_cp850'ESPECIAL'))) or ((`tipo_unidad` = _cp850'TRAILER_SENCILLO') and (`categoria` in (_cp850'CASA',_cp850'ESPECIAL'))) or ((`tipo_unidad` = _cp850'TORTON') and (`categoria` in (_cp850'CASA',_cp850'ESPECIAL'))) or ((`tipo_unidad` = _cp850'TRAILER_FULL_DOBLE') and (`categoria` in (_cp850'CASA',_cp850'ESPECIAL'))))),
  CONSTRAINT `chk_tarifa_monto` CHECK ((`monto` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `terrenos` (
  `id_terreno` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id_terreno`),
  UNIQUE KEY `uq_terrenos_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_cuenta` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trabajador',
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `boletos_diarios` (
  `folio` bigint unsigned NOT NULL AUTO_INCREMENT,
  `operador_empresa` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora_entrada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_hora_salida` datetime DEFAULT NULL,
  `marca_trailer` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `placa_tracto` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `placa_caja_1` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `placa_caja_2` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_unidad` enum('CAMIONETA','TRAILER_SENCILLO','TORTON','TRAILER_FULL_DOBLE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `categoria_tarifa` enum('ESPECIAL','CASA','GENERAL') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_tarifa` smallint unsigned NOT NULL,
  `descripcion_tarifa_aplicada` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto_tarifa_aplicada` decimal(10,2) NOT NULL,
  `estado` enum('ACTIVO','COBRADO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  PRIMARY KEY (`folio`),
  KEY `idx_boleto_fecha_entrada` (`fecha_hora_entrada`),
  KEY `idx_boleto_fecha_salida` (`fecha_hora_salida`),
  KEY `idx_boleto_placa_tracto` (`placa_tracto`),
  KEY `idx_boleto_placa_caja_1` (`placa_caja_1`),
  KEY `idx_boleto_placa_caja_2` (`placa_caja_2`),
  KEY `fk_boleto_tarifa` (`id_tarifa`,`tipo_unidad`,`categoria_tarifa`),
  CONSTRAINT `fk_boleto_tarifa` FOREIGN KEY (`id_tarifa`, `tipo_unidad`, `categoria_tarifa`) REFERENCES `tarifas_diarias` (`id_tarifa`, `tipo_unidad`, `categoria`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_boleto_caja_1` CHECK ((((`tipo_unidad` in (_utf8mb4'TRAILER_SENCILLO',_utf8mb4'TRAILER_FULL_DOBLE')) and (`placa_caja_1` is not null)) or ((`tipo_unidad` in (_utf8mb4'CAMIONETA',_utf8mb4'TORTON')) and (`placa_caja_1` is null)))),
  CONSTRAINT `chk_boleto_caja_2` CHECK ((((`tipo_unidad` = _utf8mb4'TRAILER_FULL_DOBLE') and (`placa_caja_2` is not null)) or ((`tipo_unidad` <> _utf8mb4'TRAILER_FULL_DOBLE') and (`placa_caja_2` is null)))),
  CONSTRAINT `chk_boleto_estado_salida` CHECK ((((`estado` = _utf8mb4'ACTIVO') and (`fecha_hora_salida` is null)) or ((`estado` = _utf8mb4'COBRADO') and (`fecha_hora_salida` is not null)))),
  CONSTRAINT `chk_boleto_monto` CHECK ((`monto_tarifa_aplicada` >= 0)),
  CONSTRAINT `chk_boleto_salida_posterior` CHECK (((`fecha_hora_salida` is null) or (`fecha_hora_salida` >= `fecha_hora_entrada`)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `camiones` (
  `id_camion` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_linea` int DEFAULT NULL,
  `operador_empresa` varchar(150) NOT NULL DEFAULT '',
  `placa` varchar(20) NOT NULL,
  `placa_caja` varchar(20) DEFAULT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'en_pension',
  `marca` varchar(80) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `fecha_entrada` date DEFAULT NULL,
  `hora_entrada` time DEFAULT NULL,
  PRIMARY KEY (`id_camion`),
  KEY `idx_camiones_usuario` (`id_usuario`),
  KEY `idx_camiones_linea` (`id_linea`),
  CONSTRAINT `fk_camiones_linea_linea` FOREIGN KEY (`id_linea`) REFERENCES `linea` (`id_linea`),
  CONSTRAINT `fk_camiones_linea_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `control_diario_auditoria` (
  `id_auditoria` bigint unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `entidad` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registro_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `accion` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valores_anteriores` json DEFAULT NULL,
  `valores_nuevos` json DEFAULT NULL,
  PRIMARY KEY (`id_auditoria`),
  KEY `idx_auditoria_entidad_registro` (`entidad`,`registro_id`),
  KEY `idx_auditoria_fecha` (`fecha_hora`),
  KEY `fk_auditoria_usuario` (`usuario_id`),
  CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `control_diario_usuarios_roles` (
  `usuario_id` int NOT NULL,
  `rol_id` tinyint unsigned NOT NULL,
  `asignado_por` int DEFAULT NULL,
  `asignado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`usuario_id`,`rol_id`),
  KEY `idx_control_diario_roles_rol` (`rol_id`),
  KEY `fk_control_diario_rol_asignado_por` (`asignado_por`),
  CONSTRAINT `fk_control_diario_rol_asignado_por` FOREIGN KEY (`asignado_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_control_diario_usuario_rol` FOREIGN KEY (`rol_id`) REFERENCES `control_diario_roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_control_diario_usuario_rol_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `espacios` (
  `id_espacio` int NOT NULL AUTO_INCREMENT,
  `id_terreno` int NOT NULL,
  `numero` int NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'libre',
  PRIMARY KEY (`id_espacio`),
  UNIQUE KEY `uq_espacios_terreno_numero` (`id_terreno`,`numero`),
  CONSTRAINT `fk_espacios_terreno` FOREIGN KEY (`id_terreno`) REFERENCES `terrenos` (`id_terreno`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `fondo_cambio` (
  `id_fondo` tinyint unsigned NOT NULL DEFAULT '1',
  `saldo_inicial` decimal(10,2) NOT NULL,
  `fecha_apertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `registrado_por` int NOT NULL,
  PRIMARY KEY (`id_fondo`),
  KEY `fk_fondo_usuario` (`registrado_por`),
  CONSTRAINT `fk_fondo_usuario` FOREIGN KEY (`registrado_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_fondo_saldo` CHECK ((`saldo_inicial` >= 0)),
  CONSTRAINT `chk_fondo_unico` CHECK ((`id_fondo` = 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `turnos` (
  `id_turno` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fecha_hora_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_hora_fin` datetime DEFAULT NULL,
  `usuario_inicio` int NOT NULL,
  `usuario_cierre` int DEFAULT NULL,
  `estado` enum('ABIERTO','CERRADO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ABIERTO',
  PRIMARY KEY (`id_turno`),
  KEY `idx_turno_inicio` (`fecha_hora_inicio`),
  KEY `fk_turno_usuario_inicio` (`usuario_inicio`),
  KEY `fk_turno_usuario_cierre` (`usuario_cierre`),
  CONSTRAINT `fk_turno_usuario_cierre` FOREIGN KEY (`usuario_cierre`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_turno_usuario_inicio` FOREIGN KEY (`usuario_inicio`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_turno_estado` CHECK ((((`estado` = _utf8mb4'ABIERTO') and (`fecha_hora_fin` is null) and (`usuario_cierre` is null)) or ((`estado` = _utf8mb4'CERRADO') and (`fecha_hora_fin` is not null) and (`usuario_cierre` is not null)))),
  CONSTRAINT `chk_turno_fechas` CHECK (((`fecha_hora_fin` is null) or (`fecha_hora_fin` >= `fecha_hora_inicio`)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `accesos` (
  `id_acceso` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_camion` int NOT NULL,
  `tipo` varchar(10) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_acceso`),
  KEY `idx_accesos_usuario` (`id_usuario`),
  KEY `idx_accesos_camion` (`id_camion`),
  CONSTRAINT `fk_accesos_camion_micamion` FOREIGN KEY (`id_camion`) REFERENCES `camiones` (`id_camion`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `fondo_egresos` (
  `id_egreso` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_fondo` tinyint unsigned NOT NULL DEFAULT '1',
  `concepto` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usuario_id` int NOT NULL,
  PRIMARY KEY (`id_egreso`),
  KEY `idx_fondo_egreso_fecha` (`fecha_hora`),
  KEY `fk_egreso_fondo` (`id_fondo`),
  KEY `fk_egreso_usuario` (`usuario_id`),
  CONSTRAINT `fk_egreso_fondo` FOREIGN KEY (`id_fondo`) REFERENCES `fondo_cambio` (`id_fondo`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_egreso_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_fondo_egreso_monto` CHECK ((`monto` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pagos_pensionados` (
  `id_pago` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_camion` int DEFAULT NULL,
  `id_usuario_pensionado` int DEFAULT NULL,
  `id_usuario_registro` int DEFAULT NULL,
  `placa` varchar(20) NOT NULL,
  `pensionado` varchar(150) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha_pago` date NOT NULL,
  `proximo_pago_anterior` date DEFAULT NULL,
  `proximo_pago` date NOT NULL,
  `metodo_pago` varchar(20) NOT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `observaciones` varchar(500) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado_pago` enum('vigente','cancelado') NOT NULL DEFAULT 'vigente',
  `motivo_cancelacion` varchar(500) DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL,
  `id_usuario_cancelacion` int DEFAULT NULL,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pagos_pensionados_fecha` (`fecha_pago`,`id_pago`),
  KEY `idx_pagos_pensionados_camion` (`id_camion`,`fecha_pago`),
  KEY `idx_pagos_pensionados_usuario` (`id_usuario_pensionado`,`fecha_pago`),
  KEY `idx_pagos_pensionados_estado_camion` (`estado_pago`,`id_camion`,`id_pago`),
  KEY `fk_pagos_pensionados_registro` (`id_usuario_registro`),
  KEY `fk_pagos_pensionados_cancelacion` (`id_usuario_cancelacion`),
  CONSTRAINT `fk_pagos_pensionados_camion` FOREIGN KEY (`id_camion`) REFERENCES `camiones` (`id_camion`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_pensionados_registro` FOREIGN KEY (`id_usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_pensionados_usuario` FOREIGN KEY (`id_usuario_pensionado`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_pensionados_cancelacion` FOREIGN KEY (`id_usuario_cancelacion`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `pensionados` (
  `id_pensionado` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_camion` int NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `estado_cuenta` varchar(15) DEFAULT 'al_corriente',
  `proximo_pago` date DEFAULT NULL,
  PRIMARY KEY (`id_pensionado`),
  KEY `idx_pensionados_usuario` (`id_usuario`),
  KEY `idx_pensionados_camion` (`id_camion`),
  CONSTRAINT `fk_pensionados_linea_camion` FOREIGN KEY (`id_camion`) REFERENCES `camiones` (`id_camion`),
  CONSTRAINT `fk_pensionados_linea_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `turno_materiales` (
  `id_turno` bigint unsigned NOT NULL,
  `id_material` smallint unsigned NOT NULL,
  `cantidad_recibida` int unsigned NOT NULL,
  `cantidad_entregada` int unsigned DEFAULT NULL,
  `nota` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_turno`,`id_material`),
  KEY `fk_turno_material_material` (`id_material`),
  CONSTRAINT `fk_turno_material_material` FOREIGN KEY (`id_material`) REFERENCES `materiales` (`id_material`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_turno_material_turno` FOREIGN KEY (`id_turno`) REFERENCES `turnos` (`id_turno`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_turno_material_nota` CHECK (((`cantidad_entregada` is null) or (`cantidad_entregada` = `cantidad_recibida`) or ((`nota` is not null) and (char_length(trim(`nota`)) > 0))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO `control_diario_roles` (`codigo`, `nombre`) VALUES
('SUPERPATRON', 'Administrador Superpatrón'),
('TRABAJADOR', 'Administrador trabajador');

INSERT INTO `tarifas_diarias` (`tipo_unidad`, `categoria`, `descripcion`, `monto`, `activa`) VALUES
('CAMIONETA', 'ESPECIAL', 'Camioneta - Especial', 150.00, 1),
('CAMIONETA', 'CASA', 'Camioneta - Casa', 100.00, 1),
('TRAILER_SENCILLO', 'ESPECIAL', 'Tráiler sencillo - Especial', 150.00, 1),
('TRAILER_SENCILLO', 'CASA', 'Tráiler sencillo - Casa', 100.00, 1),
('TORTON', 'ESPECIAL', 'Tortón - Especial', 150.00, 1),
('TORTON', 'CASA', 'Tortón - Casa', 100.00, 1),
('TRAILER_FULL_DOBLE', 'ESPECIAL', 'Tráiler full / doble remolque - Especial', 300.00, 1),
('TRAILER_FULL_DOBLE', 'CASA', 'Tráiler full / doble remolque - Casa', 250.00, 1);

INSERT INTO `materiales` (`nombre`, `activo`) VALUES
('Lámparas', 1),
('Radios', 1);

DROP TRIGGER IF EXISTS `trg_boleto_folio_inmutable`;
DELIMITER $$
CREATE TRIGGER `trg_boleto_folio_inmutable`
BEFORE UPDATE ON `boletos_diarios`
FOR EACH ROW
BEGIN
    IF NEW.folio <> OLD.folio THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El folio del boleto no se puede modificar';
    END IF;
END$$
DELIMITER ;
