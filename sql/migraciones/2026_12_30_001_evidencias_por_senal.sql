-- =====================================================================
-- Evidencias por señal: módulos M45, M46 y M47 (Reporte de evidencias)
-- Migración 2026_12_30_001 · Requiere la 2026_12_22_001. Se puede ejecutar más de una vez.
--
-- Antes: una fila por foto, asociada al punto crítico.
-- Ahora: una fila por señal instalada (senalizacion_evidencia) y sus fotos aparte
--        (senalizacion_evidencia_detalle).
--
-- No borra información: si existe la tabla anterior, queda con todas sus fotos como
-- senalizacion_evidencia_anterior. Esas fotos no se pasan a la estructura nueva porque
-- no dicen a qué señal pertenecen; hay que volver a cargarlas en cada señal.
--
-- Hacer copia de seguridad antes y publicar el código nuevo enseguida: el código anterior
-- no funciona con estas tablas.
-- =====================================================================

-- 1. ¿senalizacion_evidencia tiene todavía la estructura anterior?
SET @anterior = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'senalizacion_evidencia' AND COLUMN_NAME = 'IMAGEN_BASE64'
);

-- 2. Soltar su llave foránea: el nombre lo usa la tabla nueva y no se puede repetir en la base
SET @fk = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'senalizacion_evidencia'
    AND CONSTRAINT_NAME = 'FK_EVIDENCIA_SENALIZACION' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql = IF(@anterior > 0 AND @fk > 0,
  'ALTER TABLE `senalizacion_evidencia` DROP FOREIGN KEY `FK_EVIDENCIA_SENALIZACION`', 'DO 0');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

-- 3. Conservar la tabla anterior como respaldo
SET @sql = IF(@anterior > 0,
  'RENAME TABLE `senalizacion_evidencia` TO `senalizacion_evidencia_anterior`', 'DO 0');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

-- 4. Una fila por cada señal instalada en el punto crítico
CREATE TABLE IF NOT EXISTS `senalizacion_evidencia` (
  `ID_EVIDENCIA` int(11) NOT NULL AUTO_INCREMENT,
  `ID_SENALIZACION` int(11) NOT NULL,
  `FECHA_CARGA` datetime DEFAULT NULL,
  `USUARIO_CARGA` varchar(150) DEFAULT NULL,
  `FECHA_INSTALACION` date NOT NULL,
  `TIPO_SENAL` int(2) NOT NULL COMMENT '1 SR-30 | 2 SPP0-26 | 3 SPP0-42 | 4 SPO-04 | 5 SIO-27',
  PRIMARY KEY (`ID_EVIDENCIA`),
  KEY `IDX_EVIDENCIA_SENALIZACION` (`ID_SENALIZACION`),
  CONSTRAINT `FK_EVIDENCIA_SENALIZACION` FOREIGN KEY (`ID_SENALIZACION`)
    REFERENCES `senalizacion` (`ID_SENALIZACION`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- 5. Fotos de cada señal
CREATE TABLE IF NOT EXISTS `senalizacion_evidencia_detalle` (
  `ID_DETALLE_SENALIZACION` int(8) NOT NULL AUTO_INCREMENT,
  `ID_EVIDENCIA_DETALLE` int(8) NOT NULL COMMENT 'ID_EVIDENCIA de senalizacion_evidencia',
  `NOMBRE_ARCHIVO` varchar(255) NOT NULL,
  `TIPO_MIME` varchar(50) DEFAULT NULL,
  `IMAGEN_BASE64` longtext NOT NULL,
  `DESCRIPCION` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`ID_DETALLE_SENALIZACION`),
  KEY `FK_SENALIZACION_EVIDENCIA` (`ID_EVIDENCIA_DETALLE`),
  CONSTRAINT `FK_SENALIZACION_EVIDENCIA` FOREIGN KEY (`ID_EVIDENCIA_DETALLE`)
    REFERENCES `senalizacion_evidencia` (`ID_EVIDENCIA`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Puntos finalizados que quedan sin fotos por señal. El cliente los vería vacíos en el
--    reporte: devolverlos a Pendiente desde Señalización y cargar las fotos de cada señal.
SELECT s.ID_SENALIZACION, s.NUMERO, s.UF, s.PR, s.HALLAZGO
FROM senalizacion s
WHERE s.ESTADO = 'FINALIZADO'
  AND NOT EXISTS (SELECT 1 FROM senalizacion_evidencia e WHERE e.ID_SENALIZACION = s.ID_SENALIZACION)
ORDER BY s.NUMERO;
