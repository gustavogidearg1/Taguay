-- =====================================================================
-- Taguay - Ganadería, Etapa 1: tropas, movimientos de hacienda y stock (08/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_08_120000_ganaderia_etapa_1.php
-- Para ejecutar en phpMyAdmin (pestaña SQL), UNA sola vez.
-- Si da "Duplicate column name 'codigo'", la parte 1 ya estaba aplicada:
-- en ese caso ejecutá desde la parte 2 en adelante.
-- =====================================================================

-- 1) Tablas existentes que se amplían
ALTER TABLE `categorias`
    ADD COLUMN `codigo` VARCHAR(30) NULL DEFAULT NULL AFTER `nombre`,
    ADD COLUMN `grupo` VARCHAR(60) NULL DEFAULT NULL AFTER `codigo`,
    ADD COLUMN `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `grupo`,
    ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `orden`;

ALTER TABLE `establecimientos`
    ADD COLUMN `codfinneg` VARCHAR(30) NULL DEFAULT NULL AFTER `ubicacion`;

-- 2) Tablas nuevas: depósitos, causas de mortandad, tropas y movimientos de hacienda

CREATE TABLE IF NOT EXISTS `depositos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `establecimiento_id` bigint(20) unsigned NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `superficie_ha` decimal(10,2) DEFAULT NULL,
  `codfinneg` varchar(30) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `observacion` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `depositos_establecimiento_id_nombre_unique` (`establecimiento_id`,`nombre`),
  CONSTRAINT `depositos_establecimiento_id_foreign` FOREIGN KEY (`establecimiento_id`) REFERENCES `establecimientos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `causas_mortandad` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `causas_mortandad_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tropas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `tenencia` varchar(20) NOT NULL DEFAULT 'propia',
  `propietario_id` bigint(20) unsigned DEFAULT NULL,
  `establecimiento_id` bigint(20) unsigned NOT NULL,
  `deposito_id` bigint(20) unsigned NOT NULL,
  `fecha_alta` date NOT NULL,
  `origen` varchar(30) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'activa',
  `partida_finnegans` varchar(60) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tropas_codigo_unique` (`codigo`),
  KEY `tropas_categoria_id_foreign` (`categoria_id`),
  KEY `tropas_propietario_id_foreign` (`propietario_id`),
  KEY `tropas_establecimiento_id_foreign` (`establecimiento_id`),
  KEY `tropas_deposito_id_foreign` (`deposito_id`),
  KEY `tropas_created_by_foreign` (`created_by`),
  KEY `tropas_updated_by_foreign` (`updated_by`),
  KEY `tropas_estado_establecimiento_id_deposito_id_index` (`estado`,`establecimiento_id`,`deposito_id`),
  CONSTRAINT `tropas_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  CONSTRAINT `tropas_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tropas_deposito_id_foreign` FOREIGN KEY (`deposito_id`) REFERENCES `depositos` (`id`),
  CONSTRAINT `tropas_establecimiento_id_foreign` FOREIGN KEY (`establecimiento_id`) REFERENCES `establecimientos` (`id`),
  CONSTRAINT `tropas_propietario_id_foreign` FOREIGN KEY (`propietario_id`) REFERENCES `organizaciones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tropas_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hacienda_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tropa_id` bigint(20) unsigned NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `subtipo` varchar(40) DEFAULT NULL,
  `fecha` date NOT NULL,
  `cabezas` int(11) NOT NULL,
  `kilos` decimal(14,2) NOT NULL DEFAULT 0.00,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `establecimiento_id` bigint(20) unsigned NOT NULL,
  `deposito_id` bigint(20) unsigned NOT NULL,
  `grupo` char(36) DEFAULT NULL,
  `tropa_relacionada_id` bigint(20) unsigned DEFAULT NULL,
  `vendedor_id` bigint(20) unsigned DEFAULT NULL,
  `consignatario_id` bigint(20) unsigned DEFAULT NULL,
  `cliente_id` bigint(20) unsigned DEFAULT NULL,
  `transportista` varchar(100) DEFAULT NULL,
  `patente` varchar(50) DEFAULT NULL,
  `destino` varchar(200) DEFAULT NULL,
  `documento_tipo` varchar(40) DEFAULT NULL,
  `documento_numero` varchar(60) DEFAULT NULL,
  `causa_mortandad_id` bigint(20) unsigned DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `origen_carga` varchar(20) NOT NULL DEFAULT 'campo',
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hacienda_movimientos_categoria_id_foreign` (`categoria_id`),
  KEY `hacienda_movimientos_establecimiento_id_foreign` (`establecimiento_id`),
  KEY `hacienda_movimientos_deposito_id_foreign` (`deposito_id`),
  KEY `hacienda_movimientos_tropa_relacionada_id_foreign` (`tropa_relacionada_id`),
  KEY `hacienda_movimientos_vendedor_id_foreign` (`vendedor_id`),
  KEY `hacienda_movimientos_consignatario_id_foreign` (`consignatario_id`),
  KEY `hacienda_movimientos_cliente_id_foreign` (`cliente_id`),
  KEY `hacienda_movimientos_causa_mortandad_id_foreign` (`causa_mortandad_id`),
  KEY `hacienda_movimientos_user_id_foreign` (`user_id`),
  KEY `hacienda_movimientos_updated_by_foreign` (`updated_by`),
  KEY `hacienda_movimientos_fecha_establecimiento_id_deposito_id_index` (`fecha`,`establecimiento_id`,`deposito_id`),
  KEY `hacienda_movimientos_tropa_id_fecha_index` (`tropa_id`,`fecha`),
  KEY `hacienda_movimientos_grupo_index` (`grupo`),
  CONSTRAINT `hacienda_movimientos_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  CONSTRAINT `hacienda_movimientos_causa_mortandad_id_foreign` FOREIGN KEY (`causa_mortandad_id`) REFERENCES `causas_mortandad` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `organizaciones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_consignatario_id_foreign` FOREIGN KEY (`consignatario_id`) REFERENCES `organizaciones` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_deposito_id_foreign` FOREIGN KEY (`deposito_id`) REFERENCES `depositos` (`id`),
  CONSTRAINT `hacienda_movimientos_establecimiento_id_foreign` FOREIGN KEY (`establecimiento_id`) REFERENCES `establecimientos` (`id`),
  CONSTRAINT `hacienda_movimientos_tropa_id_foreign` FOREIGN KEY (`tropa_id`) REFERENCES `tropas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hacienda_movimientos_tropa_relacionada_id_foreign` FOREIGN KEY (`tropa_relacionada_id`) REFERENCES `tropas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hacienda_movimientos_vendedor_id_foreign` FOREIGN KEY (`vendedor_id`) REFERENCES `organizaciones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Catálogos iniciales (no pisan lo que ya exista)

--    Categorías de Finnegans (PRODUCTO / PRODUCTOCODIGO / CUENTA)
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Ternera','TRNASREC','Terneros/as',10,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Ternera');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Ternero','TERNE','Terneros/as',20,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Ternero');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Ternera Recria','TAREC','Terneros/as',30,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Ternera Recria');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Ternero Recria','TOREC','Terneros/as',40,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Ternero Recria');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Novillito','NTOS','Novillitos',50,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Novillito');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Novillos Feedlot c/TR','NFLCTR','Novillos',60,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Novillos Feedlot c/TR');
INSERT INTO `categorias` (`nombre`,`codigo`,`grupo`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Vaquillonas Feedlot c/TR','VQFLCTR','Vaquillonas',70,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `categorias` WHERE `nombre` = 'Vaquillonas Feedlot c/TR');

--    Categorías que ya existían: se les completa grupo y orden si no los tienen
UPDATE `categorias` SET `grupo` = 'Terneros/as', `orden` = 15 WHERE `nombre` = 'Terneras' AND `grupo` IS NULL;
UPDATE `categorias` SET `grupo` = 'Terneros/as', `orden` = 25 WHERE `nombre` = 'Terneros' AND `grupo` IS NULL;
UPDATE `categorias` SET `grupo` = 'Novillos', `orden` = 55 WHERE `nombre` = 'Novillo' AND `grupo` IS NULL;
UPDATE `categorias` SET `grupo` = 'Vaquillonas', `orden` = 65 WHERE `nombre` = 'Vaquillonas' AND `grupo` IS NULL;

--    Código de Finnegans (LUGARID) de los establecimientos con hacienda
UPDATE `establecimientos` SET `codfinneg` = '74' WHERE `nombre` = 'El_Trebol' AND `codfinneg` IS NULL;
UPDATE `establecimientos` SET `codfinneg` = '85' WHERE `nombre` = 'La_Tapera' AND `codfinneg` IS NULL;
UPDATE `establecimientos` SET `codfinneg` = '95' WHERE `nombre` = 'Santa_Ana' AND `codfinneg` IS NULL;
UPDATE `establecimientos` SET `codfinneg` = '81' WHERE `nombre` = 'La_Adela_S' AND `codfinneg` IS NULL;

--    Depósitos ganaderos de Finnegans
INSERT INTO `depositos` (`establecimiento_id`,`nombre`,`superficie_ha`,`codfinneg`,`activo`,`created_at`,`updated_at`)
SELECT e.id,'Lote_1S_GAN',80.00,'524',1,NOW(),NOW() FROM `establecimientos` e
WHERE e.nombre = 'El_Trebol' AND NOT EXISTS (SELECT 1 FROM `depositos` d WHERE d.establecimiento_id = e.id AND d.nombre = 'Lote_1S_GAN');
INSERT INTO `depositos` (`establecimiento_id`,`nombre`,`superficie_ha`,`codfinneg`,`activo`,`created_at`,`updated_at`)
SELECT e.id,'Lote_13O_GAN',NULL,'735',1,NOW(),NOW() FROM `establecimientos` e
WHERE e.nombre = 'El_Trebol' AND NOT EXISTS (SELECT 1 FROM `depositos` d WHERE d.establecimiento_id = e.id AND d.nombre = 'Lote_13O_GAN');
INSERT INTO `depositos` (`establecimiento_id`,`nombre`,`superficie_ha`,`codfinneg`,`activo`,`created_at`,`updated_at`)
SELECT e.id,'Lote Ganadero LT',550.00,'617',1,NOW(),NOW() FROM `establecimientos` e
WHERE e.nombre = 'La_Tapera' AND NOT EXISTS (SELECT 1 FROM `depositos` d WHERE d.establecimiento_id = e.id AND d.nombre = 'Lote Ganadero LT');
INSERT INTO `depositos` (`establecimiento_id`,`nombre`,`superficie_ha`,`codfinneg`,`activo`,`created_at`,`updated_at`)
SELECT e.id,'Lote_5_Ganadero',NULL,'869',1,NOW(),NOW() FROM `establecimientos` e
WHERE e.nombre = 'Santa_Ana' AND NOT EXISTS (SELECT 1 FROM `depositos` d WHERE d.establecimiento_id = e.id AND d.nombre = 'Lote_5_Ganadero');
INSERT INTO `depositos` (`establecimiento_id`,`nombre`,`superficie_ha`,`codfinneg`,`activo`,`created_at`,`updated_at`)
SELECT e.id,'Lote_12_LAS_GANADERO',NULL,'870',1,NOW(),NOW() FROM `establecimientos` e
WHERE e.nombre = 'La_Adela_S' AND NOT EXISTS (SELECT 1 FROM `depositos` d WHERE d.establecimiento_id = e.id AND d.nombre = 'Lote_12_LAS_GANADERO');

--    Causas de mortandad
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Enfermedad respiratoria (neumonía)',10,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Enfermedad respiratoria (neumonía)');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Enfermedad digestiva (diarrea)',20,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Enfermedad digestiva (diarrea)');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Timpanismo (empaste)',30,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Timpanismo (empaste)');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Clostridiosis (mancha, gangrena)',40,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Clostridiosis (mancha, gangrena)');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Intoxicación',50,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Intoxicación');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Accidente o traumatismo',60,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Accidente o traumatismo');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Parto (distocia)',70,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Parto (distocia)');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Predadores',80,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Predadores');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Causa desconocida',90,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Causa desconocida');
INSERT INTO `causas_mortandad` (`nombre`,`orden`,`activo`,`created_at`,`updated_at`)
SELECT 'Otra',100,1,NOW(),NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `causas_mortandad` WHERE `nombre` = 'Otra');

-- 4) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_08_120000_ganaderia_etapa_1', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_08_120000_ganaderia_etapa_1');
