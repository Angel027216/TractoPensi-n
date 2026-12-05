-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: prueba_db
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `accesos`
--

DROP TABLE IF EXISTS `accesos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accesos`
--

LOCK TABLES `accesos` WRITE;
/*!40000 ALTER TABLE `accesos` DISABLE KEYS */;
INSERT INTO `accesos` VALUES (1,6,9,'entrada','2026-11-21','06:12:00','Entrada registrada al guardar el camión'),(2,6,10,'entrada','2026-11-23','10:41:00','Entrada registrada al guardar el camión'),(3,8,11,'entrada','2026-11-24','05:30:00','Entrada registrada al guardar el camión'),(4,8,12,'entrada','2026-11-24','06:38:00','Entrada registrada al guardar el camión'),(5,8,13,'entrada','2026-11-27','16:43:00','Entrada registrada al guardar el camión'),(6,6,14,'entrada','2026-11-27','17:43:00','Entrada registrada al guardar el camión'),(7,6,5,'entrada','2026-11-19','15:45:00','Entrada sincronizada desde el registro del camión'),(9,6,7,'entrada','2026-11-20','20:27:00','Entrada sincronizada desde el registro del camión'),(10,6,8,'entrada','2026-11-21','05:10:00','Entrada sincronizada desde el registro del camión');
/*!40000 ALTER TABLE `accesos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `boletos_diarios`
--

DROP TABLE IF EXISTS `boletos_diarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boletos_diarios`
--

LOCK TABLES `boletos_diarios` WRITE;
/*!40000 ALTER TABLE `boletos_diarios` DISABLE KEYS */;
INSERT INTO `boletos_diarios` VALUES (1,'LOVI MEN','2026-11-21 06:40:12','2026-11-21 06:41:47','Kenworth','37-TR-7T','88-TR-8Y','67-TH-7M','TRAILER_FULL_DOBLE','CASA',5,'Tráiler full / doble remolque - Casa',250.00,'COBRADO'),(2,'TRAXION','2026-11-21 07:21:12',NULL,'International','26-AA-4M','24-TT-9P',NULL,'TRAILER_SENCILLO','ESPECIAL',1,'Tráiler sencillo - Especial',150.00,'ACTIVO'),(3,'TRAXION','2026-11-23 10:46:31','2026-11-25 10:46:00','Kenworth','37-TR-7T','24-TT-9P',NULL,'TRAILER_SENCILLO','CASA',2,'Tráiler sencillo - Casa (2 período(s) de 24 h)',200.00,'COBRADO'),(6,'Santex','2026-11-24 12:45:48','2026-11-25 11:48:00','Kenworth','37-TR-7Y','24-TT-9P','67-TH-7M','TRAILER_FULL_DOBLE','ESPECIAL',11,'Tráiler full / doble remolque - Especial (1 período(s) de 24 h)',300.00,'COBRADO'),(8,'Santex','2026-11-27 17:50:33','2026-11-28 21:50:00','Kenworth','56-HH-8J',NULL,NULL,'TORTON','ESPECIAL',10,'Tortón - Especial (2 período(s) de 24 h)',300.00,'COBRADO');
/*!40000 ALTER TABLE `boletos_diarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_boleto_folio_inmutable` BEFORE UPDATE ON `boletos_diarios` FOR EACH ROW BEGIN
    IF NEW.folio <> OLD.folio THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El folio del boleto no se puede modificar';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `camiones`
--

DROP TABLE IF EXISTS `camiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `camiones`
--

LOCK TABLES `camiones` WRITE;
/*!40000 ALTER TABLE `camiones` DISABLE KEYS */;
INSERT INTO `camiones` VALUES (5,6,NULL,'Santex','579-TR-7',NULL,'en_pension','Kenworth',NULL,'2026-11-19','15:45:00'),(7,6,NULL,'Ramiro','34-78-TR',NULL,'en_pension','Kenworth',NULL,'2026-11-20','20:27:00'),(8,6,NULL,'LOVI MEN','67-UY-9T','98-ER-6T','en_pension','Peterbilt',NULL,'2026-11-21','05:10:00'),(9,6,NULL,'LOVI MEN','67-PL-7Y','90-TR-8U','fuera_de_pension','Scania',NULL,'2026-11-21','06:12:00'),(10,6,NULL,'Santex','34-RG-8R','90-TR-8U','en_pension','Volvo',NULL,'2026-11-23','10:41:00'),(11,8,NULL,'Juan perez','78-AA-7A','999-YR-4','fuera_de_pension','International',NULL,'2026-11-24','05:30:00'),(12,8,NULL,'Anayeli','34-GB-6Y','98-ER-6T','en_pension','Volvo',NULL,'2026-11-24','06:38:00'),(13,8,4,'Santex','13-BF-5K','999-OO-9','en_pension','Western Star',NULL,'2026-11-27','16:43:00'),(14,6,4,'Juan','23-GG-3E','345-ED-4','en_pension','Kenworth',NULL,'2026-11-27','17:43:00'),(15,6,5,'Cesar','33-BK-4U','12-BJ-0P','registrado','Volvo','public/assets/uploads/camiones/camion_15_2c753d2f6819d423.jpg',NULL,NULL);
/*!40000 ALTER TABLE `camiones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `control_diario_auditoria`
--

DROP TABLE IF EXISTS `control_diario_auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `control_diario_auditoria`
--

LOCK TABLES `control_diario_auditoria` WRITE;
/*!40000 ALTER TABLE `control_diario_auditoria` DISABLE KEYS */;
INSERT INTO `control_diario_auditoria` VALUES (1,6,'fondo_cambio','1','CONFIGURAR_SALDO_INICIAL','2026-11-19 02:10:19',NULL,'{\"id_fondo\": 1, \"saldo_inicial\": \"3000.00\", \"fecha_apertura\": \"2026-11-19 02:10:19\", \"registrado_por\": 6}'),(2,6,'boleto','1','REGISTRAR_ENTRADA','2026-11-21 06:40:12',NULL,'{\"folio\": 1, \"estado\": \"ACTIVO\", \"id_tarifa\": 5, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"88-TR-8Y\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"LOVI MEN\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-21 06:40:12\", \"monto_tarifa_aplicada\": \"250.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Casa\"}'),(3,6,'boleto','1','REGISTRAR_SALIDA_Y_COBRO','2026-11-21 06:41:47','{\"folio\": 1, \"estado\": \"ACTIVO\", \"id_tarifa\": 5, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"88-TR-8Y\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"LOVI MEN\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-21 06:40:12\", \"monto_tarifa_aplicada\": \"250.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Casa\"}','{\"folio\": 1, \"estado\": \"COBRADO\", \"id_tarifa\": 5, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"88-TR-8Y\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"LOVI MEN\", \"fecha_hora_salida\": \"2026-11-21 06:41:47\", \"fecha_hora_entrada\": \"2026-11-21 06:40:12\", \"monto_tarifa_aplicada\": \"250.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Casa\"}'),(4,6,'boleto','2','REGISTRAR_ENTRADA','2026-11-21 07:21:12',NULL,'{\"folio\": 2, \"estado\": \"ACTIVO\", \"id_tarifa\": 1, \"tipo_unidad\": \"TRAILER_SENCILLO\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": null, \"placa_tracto\": \"26-AA-4M\", \"marca_trailer\": \"International\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"TRAXION\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-21 07:21:12\", \"monto_tarifa_aplicada\": \"150.00\", \"descripcion_tarifa_aplicada\": \"Tráiler sencillo - Especial\"}'),(5,6,'boleto','3','REGISTRAR_ENTRADA','2026-11-23 10:46:31',NULL,'{\"folio\": 3, \"estado\": \"ACTIVO\", \"id_tarifa\": 2, \"tipo_unidad\": \"TRAILER_SENCILLO\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": null, \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"TRAXION\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-23 10:46:31\", \"monto_tarifa_aplicada\": \"100.00\", \"descripcion_tarifa_aplicada\": \"Tráiler sencillo - Casa\"}'),(6,6,'boleto','3','REGISTRAR_SALIDA_Y_COBRO','2026-11-23 10:48:48','{\"folio\": 3, \"estado\": \"ACTIVO\", \"id_tarifa\": 2, \"tipo_unidad\": \"TRAILER_SENCILLO\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": null, \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"TRAXION\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-23 10:46:31\", \"monto_tarifa_aplicada\": \"100.00\", \"descripcion_tarifa_aplicada\": \"Tráiler sencillo - Casa\"}','{\"folio\": 3, \"estado\": \"COBRADO\", \"id_tarifa\": 2, \"tipo_unidad\": \"TRAILER_SENCILLO\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": null, \"placa_tracto\": \"37-TR-7T\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"CASA\", \"operador_empresa\": \"TRAXION\", \"fecha_hora_salida\": \"2026-11-25 10:46:00\", \"fecha_hora_entrada\": \"2026-11-23 10:46:31\", \"monto_tarifa_aplicada\": \"200.00\", \"descripcion_tarifa_aplicada\": \"Tráiler sencillo - Casa (2 período(s) de 24 h)\"}'),(7,6,'fondo_cambio','1','MODIFICAR_SALDO_INICIAL','2026-11-23 15:19:32','{\"id_fondo\": 1, \"saldo_inicial\": \"3000.00\", \"fecha_apertura\": \"2026-11-19 02:10:19\", \"registrado_por\": 6}','{\"id_fondo\": 1, \"saldo_inicial\": \"2000.00\", \"fecha_apertura\": \"2026-11-19 02:10:19\", \"registrado_por\": 6}'),(8,6,'boleto','6','REGISTRAR_ENTRADA','2026-11-24 12:45:48',NULL,'{\"folio\": 6, \"estado\": \"ACTIVO\", \"id_tarifa\": 11, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7Y\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-24 12:45:48\", \"monto_tarifa_aplicada\": \"300.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Especial\"}'),(9,6,'boleto','6','REGISTRAR_SALIDA_Y_COBRO','2026-11-24 12:47:11','{\"folio\": 6, \"estado\": \"ACTIVO\", \"id_tarifa\": 11, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7Y\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-24 12:45:48\", \"monto_tarifa_aplicada\": \"300.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Especial\"}','{\"folio\": 6, \"estado\": \"COBRADO\", \"id_tarifa\": 11, \"tipo_unidad\": \"TRAILER_FULL_DOBLE\", \"placa_caja_1\": \"24-TT-9P\", \"placa_caja_2\": \"67-TH-7M\", \"placa_tracto\": \"37-TR-7Y\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": \"2026-11-25 11:48:00\", \"fecha_hora_entrada\": \"2026-11-24 12:45:48\", \"monto_tarifa_aplicada\": \"300.00\", \"descripcion_tarifa_aplicada\": \"Tráiler full / doble remolque - Especial (1 período(s) de 24 h)\"}'),(10,6,'fondo_egreso','1','REGISTRAR_EGRESO','2026-11-24 12:48:48',NULL,'{\"monto\": \"150.00\", \"concepto\": \"AGUA\", \"id_fondo\": 1, \"id_egreso\": 1, \"fecha_hora\": \"2026-11-24 18:48:00\", \"usuario_id\": 6}'),(11,6,'turno_material','1:1','REGISTRAR_MATERIAL_INICIO','2026-11-24 12:49:22',NULL,'{\"nota\": null, \"id_turno\": 1, \"id_material\": 1, \"cantidad_recibida\": 5, \"cantidad_entregada\": null}'),(12,6,'turno_material','1:2','REGISTRAR_MATERIAL_INICIO','2026-11-24 12:49:22',NULL,'{\"nota\": null, \"id_turno\": 1, \"id_material\": 2, \"cantidad_recibida\": 4, \"cantidad_entregada\": null}'),(13,6,'turno','1','INICIAR_TURNO','2026-11-24 12:49:22',NULL,'{\"estado\": \"ABIERTO\", \"id_turno\": 1, \"fecha_hora_fin\": null, \"usuario_cierre\": null, \"usuario_inicio\": 6, \"fecha_hora_inicio\": \"2026-11-24 12:49:22\"}'),(14,6,'turno_material','1:1','REGISTRAR_MATERIAL_CIERRE','2026-11-24 12:50:03','{\"nota\": null, \"nombre\": \"Lámparas\", \"id_turno\": 1, \"id_material\": 1, \"cantidad_recibida\": 5, \"cantidad_entregada\": null}','{\"nota\": null, \"id_turno\": 1, \"id_material\": 1, \"cantidad_recibida\": 5, \"cantidad_entregada\": 5}'),(15,6,'turno_material','1:2','REGISTRAR_MATERIAL_CIERRE','2026-11-24 12:50:03','{\"nota\": null, \"nombre\": \"Radios\", \"id_turno\": 1, \"id_material\": 2, \"cantidad_recibida\": 4, \"cantidad_entregada\": null}','{\"nota\": null, \"id_turno\": 1, \"id_material\": 2, \"cantidad_recibida\": 4, \"cantidad_entregada\": 4}'),(16,6,'turno','1','CERRAR_TURNO','2026-11-24 12:50:03','{\"estado\": \"ABIERTO\", \"id_turno\": 1, \"fecha_hora_fin\": null, \"usuario_cierre\": null, \"usuario_inicio\": 6, \"fecha_hora_inicio\": \"2026-11-24 12:49:22\"}','{\"estado\": \"CERRADO\", \"id_turno\": 1, \"fecha_hora_fin\": \"2026-11-24 12:50:03\", \"usuario_cierre\": 6, \"usuario_inicio\": 6, \"fecha_hora_inicio\": \"2026-11-24 12:49:22\"}'),(17,6,'boleto','8','REGISTRAR_ENTRADA','2026-11-27 17:50:33',NULL,'{\"folio\": 8, \"estado\": \"ACTIVO\", \"id_tarifa\": 10, \"tipo_unidad\": \"TORTON\", \"placa_caja_1\": null, \"placa_caja_2\": null, \"placa_tracto\": \"56-HH-8J\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-27 17:50:33\", \"monto_tarifa_aplicada\": \"150.00\", \"descripcion_tarifa_aplicada\": \"Tortón - Especial\"}'),(18,6,'boleto','8','REGISTRAR_SALIDA_Y_COBRO','2026-11-27 17:51:33','{\"folio\": 8, \"estado\": \"ACTIVO\", \"id_tarifa\": 10, \"tipo_unidad\": \"TORTON\", \"placa_caja_1\": null, \"placa_caja_2\": null, \"placa_tracto\": \"56-HH-8J\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": null, \"fecha_hora_entrada\": \"2026-11-27 17:50:33\", \"monto_tarifa_aplicada\": \"150.00\", \"descripcion_tarifa_aplicada\": \"Tortón - Especial\"}','{\"folio\": 8, \"estado\": \"COBRADO\", \"id_tarifa\": 10, \"tipo_unidad\": \"TORTON\", \"placa_caja_1\": null, \"placa_caja_2\": null, \"placa_tracto\": \"56-HH-8J\", \"marca_trailer\": \"Kenworth\", \"categoria_tarifa\": \"ESPECIAL\", \"operador_empresa\": \"Santex\", \"fecha_hora_salida\": \"2026-11-28 21:50:00\", \"fecha_hora_entrada\": \"2026-11-27 17:50:33\", \"monto_tarifa_aplicada\": \"300.00\", \"descripcion_tarifa_aplicada\": \"Tortón - Especial (2 período(s) de 24 h)\"}'),(19,6,'fondo_egreso','2','REGISTRAR_EGRESO','2026-11-27 17:52:23',NULL,'{\"monto\": \"500.00\", \"concepto\": \"luz\", \"id_fondo\": 1, \"id_egreso\": 2, \"fecha_hora\": \"2026-11-27 23:51:00\", \"usuario_id\": 6}');
/*!40000 ALTER TABLE `control_diario_auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `control_diario_roles`
--

DROP TABLE IF EXISTS `control_diario_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `control_diario_roles` (
  `id_rol` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `uq_control_diario_rol_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `control_diario_roles`
--

LOCK TABLES `control_diario_roles` WRITE;
/*!40000 ALTER TABLE `control_diario_roles` DISABLE KEYS */;
INSERT INTO `control_diario_roles` VALUES (1,'SUPERPATRON','Administrador Superpatrón'),(2,'TRABAJADOR','Administrador trabajador');
/*!40000 ALTER TABLE `control_diario_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `control_diario_usuarios_roles`
--

DROP TABLE IF EXISTS `control_diario_usuarios_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `control_diario_usuarios_roles`
--

LOCK TABLES `control_diario_usuarios_roles` WRITE;
/*!40000 ALTER TABLE `control_diario_usuarios_roles` DISABLE KEYS */;
INSERT INTO `control_diario_usuarios_roles` VALUES (1,1,NULL,'2026-11-19 01:38:30'),(2,1,NULL,'2026-11-19 01:38:30'),(3,1,NULL,'2026-11-19 01:38:30'),(4,1,NULL,'2026-11-19 01:38:30'),(5,1,NULL,'2026-11-19 01:38:30'),(6,2,NULL,'2026-12-02 02:27:08');
/*!40000 ALTER TABLE `control_diario_usuarios_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `espacios`
--

DROP TABLE IF EXISTS `espacios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `espacios` (
  `id_espacio` int NOT NULL AUTO_INCREMENT,
  `id_terreno` int NOT NULL,
  `numero` int NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'libre',
  PRIMARY KEY (`id_espacio`),
  UNIQUE KEY `uq_espacios_terreno_numero` (`id_terreno`,`numero`),
  CONSTRAINT `fk_espacios_terreno` FOREIGN KEY (`id_terreno`) REFERENCES `terrenos` (`id_terreno`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `espacios`
--

LOCK TABLES `espacios` WRITE;
/*!40000 ALTER TABLE `espacios` DISABLE KEYS */;
/*!40000 ALTER TABLE `espacios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fondo_cambio`
--

DROP TABLE IF EXISTS `fondo_cambio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fondo_cambio`
--

LOCK TABLES `fondo_cambio` WRITE;
/*!40000 ALTER TABLE `fondo_cambio` DISABLE KEYS */;
INSERT INTO `fondo_cambio` VALUES (1,2000.00,'2026-11-19 02:10:19',6);
/*!40000 ALTER TABLE `fondo_cambio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fondo_egresos`
--

DROP TABLE IF EXISTS `fondo_egresos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fondo_egresos`
--

LOCK TABLES `fondo_egresos` WRITE;
/*!40000 ALTER TABLE `fondo_egresos` DISABLE KEYS */;
INSERT INTO `fondo_egresos` VALUES (1,1,'AGUA',150.00,'2026-11-24 18:48:00',6),(2,1,'luz',500.00,'2026-11-27 23:51:00',6);
/*!40000 ALTER TABLE `fondo_egresos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historial`
--

DROP TABLE IF EXISTS `historial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historial` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL,
  `usuario` varchar(100) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalles` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historial`
--

LOCK TABLES `historial` WRITE;
/*!40000 ALTER TABLE `historial` DISABLE KEYS */;
INSERT INTO `historial` VALUES (1,'2026-08-07 21:51:57','Sistema','Creación desde la vista','Registro agregado desde Historial'),(2,'2026-08-07 21:54:09','Sistema','Creación desde la vista','Registro agregado desde Historial'),(3,'2026-12-02 14:19:48','Angel','Registro de camión pensionado','Placa 33-BK-4U; línea ZONA CERO; inicio de pensión 2026-12-01.');
/*!40000 ALTER TABLE `historial` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `linea`
--

DROP TABLE IF EXISTS `linea`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `linea` (
  `id_linea` int NOT NULL AUTO_INCREMENT,
  `nom_linea` varchar(80) NOT NULL,
  PRIMARY KEY (`id_linea`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `linea`
--

LOCK TABLES `linea` WRITE;
/*!40000 ALTER TABLE `linea` DISABLE KEYS */;
INSERT INTO `linea` VALUES (1,'CASTORES'),(4,'SANTEX'),(5,'ZONA CERO'),(6,'LOVI MEN'),(8,'SANSON');
/*!40000 ALTER TABLE `linea` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `materiales`
--

DROP TABLE IF EXISTS `materiales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `materiales` (
  `id_material` smallint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_material`),
  UNIQUE KEY `uq_material_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `materiales`
--

LOCK TABLES `materiales` WRITE;
/*!40000 ALTER TABLE `materiales` DISABLE KEYS */;
INSERT INTO `materiales` VALUES (1,'Lámparas',1),(2,'Radios',1);
/*!40000 ALTER TABLE `materiales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos_pensionados`
--

DROP TABLE IF EXISTS `pagos_pensionados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos_pensionados` (
  `id_pago` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_camion` int DEFAULT NULL,
  `id_usuario_pensionado` int DEFAULT NULL,
  `id_usuario_registro` int DEFAULT NULL,
  `placa` varchar(20) NOT NULL,
  `pensionado` varchar(150) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `fecha_pago` date NOT NULL,
  `proximo_pago` date NOT NULL,
  `metodo_pago` varchar(20) NOT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `observaciones` varchar(500) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pagos_pensionados_fecha` (`fecha_pago`,`id_pago`),
  KEY `idx_pagos_pensionados_camion` (`id_camion`,`fecha_pago`),
  KEY `idx_pagos_pensionados_usuario` (`id_usuario_pensionado`,`fecha_pago`),
  KEY `fk_pagos_pensionados_registro` (`id_usuario_registro`),
  CONSTRAINT `fk_pagos_pensionados_camion` FOREIGN KEY (`id_camion`) REFERENCES `camiones` (`id_camion`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_pensionados_registro` FOREIGN KEY (`id_usuario_registro`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagos_pensionados_usuario` FOREIGN KEY (`id_usuario_pensionado`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos_pensionados`
--

LOCK TABLES `pagos_pensionados` WRITE;
/*!40000 ALTER TABLE `pagos_pensionados` DISABLE KEYS */;
INSERT INTO `pagos_pensionados` VALUES (1,15,6,6,'33-BK-4U','Cesar',1200.00,'2026-12-03','2027-02-01','efectivo',NULL,NULL,'2026-12-03 14:43:54');
/*!40000 ALTER TABLE `pagos_pensionados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `user_id` int NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `idx_password_resets_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pensionados`
--

DROP TABLE IF EXISTS `pensionados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pensionados`
--

LOCK TABLES `pensionados` WRITE;
/*!40000 ALTER TABLE `pensionados` DISABLE KEYS */;
INSERT INTO `pensionados` VALUES (1,8,13,NULL,'al_corriente',NULL),(2,6,14,NULL,'al_corriente',NULL),(3,6,15,'2026-12-01','al_corriente','2027-02-01');
/*!40000 ALTER TABLE `pensionados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tarifas_diarias`
--

DROP TABLE IF EXISTS `tarifas_diarias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tarifas_diarias`
--

LOCK TABLES `tarifas_diarias` WRITE;
/*!40000 ALTER TABLE `tarifas_diarias` DISABLE KEYS */;
INSERT INTO `tarifas_diarias` VALUES (1,'TRAILER_SENCILLO','ESPECIAL','Tráiler sencillo - Especial',150.00,1),(2,'TRAILER_SENCILLO','CASA','Tráiler sencillo - Casa',100.00,1),(5,'TRAILER_FULL_DOBLE','CASA','Tráiler full / doble remolque - Casa',250.00,1),(7,'CAMIONETA','CASA','Camioneta - Casa',100.00,1),(8,'CAMIONETA','ESPECIAL','Camioneta - Especial',150.00,1),(9,'TORTON','CASA','Tortón - Casa',100.00,1),(10,'TORTON','ESPECIAL','Tortón - Especial',150.00,1),(11,'TRAILER_FULL_DOBLE','ESPECIAL','Tráiler full / doble remolque - Especial',300.00,1);
/*!40000 ALTER TABLE `tarifas_diarias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terrenos`
--

DROP TABLE IF EXISTS `terrenos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terrenos` (
  `id_terreno` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id_terreno`),
  UNIQUE KEY `uq_terrenos_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terrenos`
--

LOCK TABLES `terrenos` WRITE;
/*!40000 ALTER TABLE `terrenos` DISABLE KEYS */;
/*!40000 ALTER TABLE `terrenos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turno_materiales`
--

DROP TABLE IF EXISTS `turno_materiales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turno_materiales`
--

LOCK TABLES `turno_materiales` WRITE;
/*!40000 ALTER TABLE `turno_materiales` DISABLE KEYS */;
INSERT INTO `turno_materiales` VALUES (1,1,5,5,NULL),(1,2,4,4,NULL);
/*!40000 ALTER TABLE `turno_materiales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `turnos`
--

DROP TABLE IF EXISTS `turnos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `turnos`
--

LOCK TABLES `turnos` WRITE;
/*!40000 ALTER TABLE `turnos` DISABLE KEYS */;
INSERT INTO `turnos` VALUES (1,'2026-11-24 12:49:22','2026-11-24 12:50:03',6,6,'CERRADO');
/*!40000 ALTER TABLE `turnos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Juan Perez','juan.perez@smartin.tecnm.mx',NULL,NULL,'trabajador','2026-03-23 23:51:38',NULL),(2,'Maria Lopez','maria.lopez@smartin.tecnm.mx',NULL,NULL,'trabajador','2026-03-23 23:51:38',NULL),(3,'tonny','roldantonny4@gmail.com','public/assets/uploads/perfil_3_9b0de6a29a44a775.jpg','$2y$10$B90wZg1PfCHXIZjUDi5zfe6pc1cHw5U6RO27JcqaWqubTw22sxyoq','trabajador','2026-08-23 20:41:39',NULL),(4,'roman','pepe@gmail.com','public/assets/uploads/perfil_4_8ea2846614214d54.png','$2y$10$ITmI5tNRApZw9WwhMo3DAOjg/qB8SDKS6Z/R1rfjXbGVe74spBbU6','trabajador','2026-08-24 20:09:38',NULL),(5,'daniela','pepepep@gmail.com','public/assets/uploads/perfil_5_fd68160d7057cc02.png','$2y$12$Bce9qFoG/sqK55LRSWrat.vcbb9bgpJ56x.kWgmqfcpnkU0G9Jtoe','trabajador','2026-09-29 00:22:25',NULL),(6,'Angel','estrellas0272@gmail.com','public/assets/uploads/perfil_6_5f860006ec8e78d4.jpg','$2y$12$wcZlpNDoyVqEGoHjzValMeSSFcNIIGIlPOFnyedn6ky6ry/WNJyfe','trabajador','2026-11-19 06:48:15','9161329700'),(8,'Petra','petra.paredes@smartin.tecnm.mx',NULL,'$2y$12$U8woX/Vmd38.r/c//43m4.KMRuHrsfXjSytJHPoNmdCUdT2Vs10uO','trabajador','2026-11-24 18:23:55',NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 15:30:15
