-- =====================================================================
-- Taguay - Permisos por establecimiento en Ganadería (11/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_11_120000_permisos_por_establecimiento.php
-- Para ejecutar en phpMyAdmin (pestaña SQL), ANTES de subir los archivos.
-- Se puede ejecutar más de una vez sin problema. Compatible con MySQL y MariaDB.
-- =====================================================================

-- 1) Establecimientos asignados a cada usuario (sin ninguno = sin restricción)
CREATE TABLE IF NOT EXISTS `establecimiento_user` (
  `user_id` bigint(20) unsigned NOT NULL,
  `establecimiento_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`establecimiento_id`),
  KEY `establecimiento_user_establecimiento_id_foreign` (`establecimiento_id`),
  CONSTRAINT `establecimiento_user_establecimiento_id_foreign` FOREIGN KEY (`establecimiento_id`) REFERENCES `establecimientos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `establecimiento_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_11_120000_permisos_por_establecimiento', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_11_120000_permisos_por_establecimiento');

-- 3) Control: la primera vez tiene que mostrar 0 asignaciones y 1 migración
SELECT (SELECT COUNT(*) FROM `establecimiento_user`) AS asignaciones,
       (SELECT COUNT(*) FROM `migrations` WHERE `migration` = '2026_12_11_120000_permisos_por_establecimiento') AS migracion;
