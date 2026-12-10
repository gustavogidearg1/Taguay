-- =====================================================================
-- Taguay - Ganadería, Etapa 4: alimentación y costos (10/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_10_120000_ganaderia_etapa_4_alimentacion_costos.php
-- Para ejecutar en phpMyAdmin (pestaña SQL).
-- Requiere las Etapas 1, 2 y 3 ya aplicadas.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

-- 1) Catálogo de alimentos (maíz, silo, rollos, balanceado...) con su precio vigente
CREATE TABLE IF NOT EXISTS `alimentos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'otro',
  `unidad` varchar(20) NOT NULL DEFAULT 'kg',
  `kg_por_unidad` decimal(10,2) DEFAULT NULL,
  `precio` decimal(14,2) DEFAULT NULL,
  `precio_fecha` date DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alimentos_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Entregas de alimento a las tropas (guardan el precio usado ese día)
CREATE TABLE IF NOT EXISTS `alimentaciones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tropa_id` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `alimento_id` bigint(20) unsigned NOT NULL,
  `cantidad` decimal(12,2) NOT NULL,
  `unidad` varchar(20) NOT NULL,
  `kilos` decimal(14,2) DEFAULT NULL,
  `cabezas_tropa` int(10) unsigned NOT NULL,
  `precio_unitario` decimal(14,2) DEFAULT NULL,
  `importe` decimal(16,2) DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `origen_carga` varchar(20) NOT NULL DEFAULT 'campo',
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alimentaciones_alimento_id_foreign` (`alimento_id`),
  KEY `alimentaciones_user_id_foreign` (`user_id`),
  KEY `alimentaciones_tropa_id_fecha_index` (`tropa_id`,`fecha`),
  KEY `alimentaciones_fecha_index` (`fecha`),
  CONSTRAINT `alimentaciones_alimento_id_foreign` FOREIGN KEY (`alimento_id`) REFERENCES `alimentos` (`id`),
  CONSTRAINT `alimentaciones_tropa_id_foreign` FOREIGN KEY (`tropa_id`) REFERENCES `tropas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alimentaciones_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Precio de compra y de venta en el libro de hacienda.
--    MySQL no acepta "ADD COLUMN IF NOT EXISTS": se consulta si la columna ya existe
--    y solo en ese caso se arma el ALTER (si existe, se ejecuta un SELECT inofensivo).
SET @falta = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hacienda_movimientos' AND COLUMN_NAME = 'precio_kg');
SET @sql = IF(@falta, 'ALTER TABLE `hacienda_movimientos` ADD COLUMN `precio_kg` decimal(12,2) DEFAULT NULL AFTER `kilos`', 'SELECT 1');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

SET @falta = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hacienda_movimientos' AND COLUMN_NAME = 'importe');
SET @sql = IF(@falta, 'ALTER TABLE `hacienda_movimientos` ADD COLUMN `importe` decimal(16,2) DEFAULT NULL AFTER `precio_kg`', 'SELECT 1');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 4) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_10_120000_ganaderia_etapa_4_alimentacion_costos', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_10_120000_ganaderia_etapa_4_alimentacion_costos');

-- 5) Control: tiene que mostrar 0 alimentos, 0 entregas y 2 columnas nuevas
SELECT (SELECT COUNT(*) FROM `alimentos`) AS alimentos,
       (SELECT COUNT(*) FROM `alimentaciones`) AS entregas,
       (SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hacienda_movimientos'
           AND COLUMN_NAME IN ('precio_kg', 'importe')) AS columnas_precio;
