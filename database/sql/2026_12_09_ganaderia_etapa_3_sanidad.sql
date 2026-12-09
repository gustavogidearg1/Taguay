-- =====================================================================
-- Taguay - Ganadería, Etapa 3: sanidad y alertas (09/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_09_120000_ganaderia_etapa_3_sanidad.php
-- Para ejecutar en phpMyAdmin (pestaña SQL).
-- Requiere las Etapas 1 y 2 ya aplicadas.
-- Se puede ejecutar más de una vez sin problema.
-- =====================================================================

-- 1) Catálogo de productos sanitarios (vacunas, antiparasitarios, antibióticos...)
CREATE TABLE IF NOT EXISTS `productos_sanitarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `principio_activo` varchar(150) DEFAULT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'otro',
  `unidad` varchar(20) NOT NULL DEFAULT 'ml',
  `dosis_sugerida` decimal(10,2) DEFAULT NULL,
  `dias_carencia` smallint(5) unsigned NOT NULL DEFAULT 0,
  `observacion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `productos_sanitarios_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Tratamientos sanitarios aplicados a las tropas
CREATE TABLE IF NOT EXISTS `tratamientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tropa_id` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `producto_sanitario_id` bigint(20) unsigned DEFAULT NULL,
  `cabezas` int(10) unsigned NOT NULL,
  `cabezas_tropa` int(10) unsigned NOT NULL,
  `dosis` decimal(10,2) DEFAULT NULL,
  `unidad` varchar(20) DEFAULT NULL,
  `cantidad_total` decimal(12,2) DEFAULT NULL,
  `via` varchar(30) DEFAULT NULL,
  `motivo` varchar(200) DEFAULT NULL,
  `responsable` varchar(100) DEFAULT NULL,
  `veterinario_id` bigint(20) unsigned DEFAULT NULL,
  `lote_medicamento` varchar(60) DEFAULT NULL,
  `vencimiento_medicamento` date DEFAULT NULL,
  `dias_carencia` smallint(5) unsigned NOT NULL DEFAULT 0,
  `carencia_hasta` date DEFAULT NULL,
  `costo` decimal(14,2) DEFAULT NULL,
  `proxima_fecha` date DEFAULT NULL,
  `proxima_descripcion` varchar(150) DEFAULT NULL,
  `proxima_estado` varchar(20) DEFAULT NULL,
  `proxima_resuelta_por` bigint(20) unsigned DEFAULT NULL,
  `observacion` text DEFAULT NULL,
  `origen_carga` varchar(20) NOT NULL DEFAULT 'campo',
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tratamientos_producto_sanitario_id_foreign` (`producto_sanitario_id`),
  KEY `tratamientos_veterinario_id_foreign` (`veterinario_id`),
  KEY `tratamientos_proxima_resuelta_por_foreign` (`proxima_resuelta_por`),
  KEY `tratamientos_user_id_foreign` (`user_id`),
  KEY `tratamientos_tropa_id_fecha_index` (`tropa_id`,`fecha`),
  KEY `tratamientos_proxima_estado_proxima_fecha_index` (`proxima_estado`,`proxima_fecha`),
  KEY `tratamientos_carencia_hasta_index` (`carencia_hasta`),
  CONSTRAINT `tratamientos_producto_sanitario_id_foreign` FOREIGN KEY (`producto_sanitario_id`) REFERENCES `productos_sanitarios` (`id`),
  CONSTRAINT `tratamientos_proxima_resuelta_por_foreign` FOREIGN KEY (`proxima_resuelta_por`) REFERENCES `tratamientos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tratamientos_tropa_id_foreign` FOREIGN KEY (`tropa_id`) REFERENCES `tropas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tratamientos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tratamientos_veterinario_id_foreign` FOREIGN KEY (`veterinario_id`) REFERENCES `organizaciones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_09_120000_ganaderia_etapa_3_sanidad', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_120000_ganaderia_etapa_3_sanidad');

-- 4) Control: tiene que mostrar 0 productos y 0 tratamientos
SELECT (SELECT COUNT(*) FROM `productos_sanitarios`) AS productos, (SELECT COUNT(*) FROM `tratamientos`) AS tratamientos;
