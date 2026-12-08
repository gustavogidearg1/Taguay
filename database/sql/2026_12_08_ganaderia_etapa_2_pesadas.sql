-- =====================================================================
-- Taguay - Ganadería, Etapa 2: pesadas y GMD (08/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_08_180000_ganaderia_etapa_2_pesadas.php
-- Para ejecutar en phpMyAdmin (pestaña SQL).
-- Requiere la Etapa 1 ya aplicada (tablas tropas y hacienda_movimientos).
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

-- 1) Tabla nueva: pesadas
CREATE TABLE IF NOT EXISTS `pesadas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tropa_id` bigint(20) unsigned NOT NULL,
  `movimiento_id` bigint(20) unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'control',
  `cabezas_pesadas` int(10) unsigned NOT NULL,
  `kilos_balanza` decimal(14,2) NOT NULL,
  `desbaste_pct` decimal(5,2) DEFAULT NULL,
  `kilos_netos` decimal(14,2) NOT NULL,
  `peso_promedio` decimal(10,2) NOT NULL,
  `cabezas_tropa` int(10) unsigned NOT NULL,
  `observacion` text DEFAULT NULL,
  `origen_carga` varchar(20) NOT NULL DEFAULT 'campo',
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pesadas_movimiento_id_foreign` (`movimiento_id`),
  KEY `pesadas_user_id_foreign` (`user_id`),
  KEY `pesadas_tropa_id_fecha_index` (`tropa_id`,`fecha`),
  CONSTRAINT `pesadas_movimiento_id_foreign` FOREIGN KEY (`movimiento_id`) REFERENCES `hacienda_movimientos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pesadas_tropa_id_foreign` FOREIGN KEY (`tropa_id`) REFERENCES `tropas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pesadas_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_08_180000_ganaderia_etapa_2_pesadas', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_08_180000_ganaderia_etapa_2_pesadas');

-- 3) Control: tiene que mostrar la tabla creada y 0 pesadas
SELECT COUNT(*) AS pesadas_cargadas FROM `pesadas`;
