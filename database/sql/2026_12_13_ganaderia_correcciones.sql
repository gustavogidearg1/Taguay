-- =====================================================================
-- Taguay - Ganadería: corregir tratamientos, entregas de alimento y pesadas (13/12/2026)
-- Equivalente SQL de la migración:
--   database/migrations/2026_12_13_120000_ganaderia_correcciones.php
-- Para ejecutar en phpMyAdmin (pestaña SQL), ANTES de subir los archivos.
-- Se puede ejecutar más de una vez sin problema. Compatible con MySQL y MariaDB.
--
-- Agrega a cada tabla quién hizo la última corrección (editado_por) y cuándo (editado_at).
-- MySQL no acepta "ADD COLUMN IF NOT EXISTS": se consulta si la columna ya existe
-- y solo en ese caso se arma el ALTER (si existe, se ejecuta un SELECT inofensivo).
-- =====================================================================

-- 1) Tratamientos
SET @falta = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tratamientos' AND COLUMN_NAME = 'editado_por');
SET @sql = IF(@falta, 'ALTER TABLE `tratamientos`
    ADD COLUMN `editado_por` bigint(20) unsigned DEFAULT NULL AFTER `user_id`,
    ADD COLUMN `editado_at` timestamp NULL DEFAULT NULL AFTER `editado_por`,
    ADD CONSTRAINT `tratamientos_editado_por_foreign` FOREIGN KEY (`editado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 2) Entregas de alimento
SET @falta = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'alimentaciones' AND COLUMN_NAME = 'editado_por');
SET @sql = IF(@falta, 'ALTER TABLE `alimentaciones`
    ADD COLUMN `editado_por` bigint(20) unsigned DEFAULT NULL AFTER `user_id`,
    ADD COLUMN `editado_at` timestamp NULL DEFAULT NULL AFTER `editado_por`,
    ADD CONSTRAINT `alimentaciones_editado_por_foreign` FOREIGN KEY (`editado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 3) Pesadas
SET @falta = (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pesadas' AND COLUMN_NAME = 'editado_por');
SET @sql = IF(@falta, 'ALTER TABLE `pesadas`
    ADD COLUMN `editado_por` bigint(20) unsigned DEFAULT NULL AFTER `user_id`,
    ADD COLUMN `editado_at` timestamp NULL DEFAULT NULL AFTER `editado_por`,
    ADD CONSTRAINT `pesadas_editado_por_foreign` FOREIGN KEY (`editado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE paso FROM @sql; EXECUTE paso; DEALLOCATE PREPARE paso;

-- 4) Registrar la migración como ejecutada
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_13_120000_ganaderia_correcciones', b.siguiente
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS siguiente FROM `migrations`) b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_13_120000_ganaderia_correcciones');

-- 5) Control: tiene que mostrar 6 columnas nuevas y 1 migración
SELECT (SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('tratamientos', 'alimentaciones', 'pesadas')
           AND COLUMN_NAME IN ('editado_por', 'editado_at')) AS columnas_nuevas,
       (SELECT COUNT(*) FROM `migrations` WHERE `migration` = '2026_12_13_120000_ganaderia_correcciones') AS migracion;
