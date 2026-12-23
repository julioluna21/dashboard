-- =====================================================================
-- Módulos de Señalización (M45) y Evidencias de Señalización (M46)
-- Migración 2026_12_22_001 · Ejecutar una sola vez en cada ambiente (es idempotente).
-- Tablas nuevas e independientes: solo se relacionan entre sí.
-- No modifica ninguna tabla existente del sistema.
-- =====================================================================

-- Estructura de la hoja "CANT SNL" del Excel CANTIDADES SNL + ESTADO
CREATE TABLE IF NOT EXISTS `senalizacion` (
  `ID_SENALIZACION` int(11) NOT NULL AUTO_INCREMENT,
  `NUMERO` int(11) DEFAULT NULL COMMENT 'N.º',
  `UF` varchar(20) DEFAULT NULL,
  `RUTA_NACIONAL` varchar(20) DEFAULT NULL,
  `PR` varchar(20) DEFAULT NULL,
  `TRAMO` varchar(150) DEFAULT NULL,
  `COORDENADA_NORTE` decimal(14,3) DEFAULT NULL,
  `COORDENADA_ESTE` decimal(14,3) DEFAULT NULL,
  `LONGITUD` varchar(20) DEFAULT NULL COMMENT 'Metros; el Excel usa "-" cuando no aplica',
  `HALLAZGO` varchar(255) DEFAULT NULL,
  `ESQUEMA_TIPICO_PMT` varchar(50) DEFAULT NULL,
  `SR_30` int(11) DEFAULT NULL COMMENT 'SR-30 (30km/h)',
  `DIAMETRO_SR_30` varchar(50) DEFAULT NULL COMMENT 'Diametro SR-30 (30 km/h)',
  `SPP0_26` int(11) DEFAULT NULL,
  `SPP0_42` int(11) DEFAULT NULL,
  `SPO_04` int(11) DEFAULT NULL,
  `TAMANO_SENALES_PREVENTIVAS` varchar(50) DEFAULT NULL COMMENT 'TAMAÑO SEÑALES PREVENTIVAS DE OBRA',
  `SIO_27` int(11) DEFAULT NULL,
  `MENSAJE_SIO_27` varchar(255) DEFAULT NULL,
  `TAMANO_TABLERO_SIO_27` varchar(100) DEFAULT NULL COMMENT 'TAMAÑO TABLERO DE SEÑAL SIO-27',
  `BARRERA_PLASTICA` int(11) DEFAULT NULL COMMENT 'Barrera Plástica (Maletines 200X50X100)',
  `ESTADO` varchar(20) NOT NULL DEFAULT 'PENDIENTE' COMMENT 'PENDIENTE | FINALIZADO',
  PRIMARY KEY (`ID_SENALIZACION`),
  KEY `IDX_SENALIZACION_ESTADO` (`ESTADO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

-- Detalle: imágenes de evidencia asociadas a cada registro de señalización
CREATE TABLE IF NOT EXISTS `senalizacion_evidencia` (
  `ID_EVIDENCIA` int(11) NOT NULL AUTO_INCREMENT,
  `ID_SENALIZACION` int(11) NOT NULL,
  `NOMBRE_ARCHIVO` varchar(255) DEFAULT NULL,
  `TIPO_MIME` varchar(50) DEFAULT NULL,
  `IMAGEN_BASE64` mediumtext NOT NULL COMMENT 'Imagen comprimida en el navegador antes de codificar',
  `DESCRIPCION` varchar(500) DEFAULT NULL,
  `FECHA_CARGA` datetime DEFAULT NULL,
  `USUARIO_CARGA` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`ID_EVIDENCIA`),
  KEY `IDX_EVIDENCIA_SENALIZACION` (`ID_SENALIZACION`),
  CONSTRAINT `FK_EVIDENCIA_SENALIZACION` FOREIGN KEY (`ID_SENALIZACION`)
    REFERENCES `senalizacion` (`ID_SENALIZACION`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
