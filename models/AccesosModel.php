<?php
class AccesosModel {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function asegurarTabla(): void {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS accesos (
                id_acceso INT AUTO_INCREMENT PRIMARY KEY,
                id_usuario INT NOT NULL,
                id_camion INT NOT NULL,
                tipo VARCHAR(10) NOT NULL,
                fecha DATE NOT NULL,
                hora TIME NOT NULL,
                observaciones VARCHAR(255) NULL,
                KEY idx_accesos_usuario (id_usuario),
                KEY idx_accesos_camion (id_camion),
                CONSTRAINT fk_accesos_camion_micamion
                    FOREIGN KEY (id_camion) REFERENCES camiones(id_camion)
                    ON UPDATE RESTRICT ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function sincronizarEntradasIniciales(int $id_usuario): void {
        $sql = "INSERT INTO accesos (id_usuario, id_camion, tipo, fecha, hora, observaciones)
                SELECT c.id_usuario, c.id_camion, 'entrada', c.fecha_entrada, c.hora_entrada,
                       'Entrada sincronizada desde el registro del camión'
                FROM camiones c
                WHERE c.id_usuario = ?
                  AND c.fecha_entrada IS NOT NULL
                  AND c.hora_entrada IS NOT NULL
                  AND NOT EXISTS (
                      SELECT 1
                      FROM accesos a
                      WHERE a.id_camion = c.id_camion
                        AND a.tipo = 'entrada'
                        AND a.fecha = c.fecha_entrada
                        AND a.hora = c.hora_entrada
                  )";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);
    }

    public function sincronizarBoletosDiarios(int $id_usuario): void {
        $tablaBoletos = $this->db->query("SHOW TABLES LIKE 'boletos_diarios'")->fetch();
        if (!$tablaBoletos) {
            return;
        }

        $sql = "SELECT b.folio, b.placa_tracto, b.fecha_hora_entrada, b.fecha_hora_salida
                FROM boletos_diarios b
                INNER JOIN camiones c
            ON BINARY UPPER(TRIM(c.placa)) = BINARY UPPER(TRIM(b.placa_tracto))
                WHERE c.id_usuario = ?
                ORDER BY b.fecha_hora_entrada, b.folio";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);

        foreach ($stmt->fetchAll() as $boleto) {
            $folio = (int) $boleto['folio'];
            $placa = (string) $boleto['placa_tracto'];
            $this->registrarAccesoControlDiario(
                $placa,
                'entrada',
                (string) $boleto['fecha_hora_entrada'],
                $folio,
                $id_usuario
            );

            if (!empty($boleto['fecha_hora_salida'])) {
                $this->registrarAccesoControlDiario(
                    $placa,
                    'salida',
                    (string) $boleto['fecha_hora_salida'],
                    $folio,
                    $id_usuario
                );
            }
        }
    }

    public function registrarAccesoControlDiario(
        string $placa,
        string $tipo,
        string $fechaHora,
        int $folio,
        ?int $idUsuarioEsperado = null
    ): void {
        if (!in_array($tipo, ['entrada', 'salida'], true)) {
            throw new InvalidArgumentException('El tipo de acceso no es válido.');
        }

        $fecha = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fechaHora);
        $erroresFecha = DateTimeImmutable::getLastErrors();
        if (
            !$fecha
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
        ) {
            throw new RuntimeException('La fecha y hora del boleto no son válidas para registrar el acceso.');
        }

        $camionStmt = $this->db->prepare(
            'SELECT id_camion, id_usuario
             FROM camiones
            WHERE BINARY UPPER(TRIM(placa)) = BINARY UPPER(TRIM(?))
             ORDER BY id_camion DESC
             LIMIT 1'
        );
        $camionStmt->execute([$placa]);
        $camion = $camionStmt->fetch();
        if (!$camion || ($idUsuarioEsperado !== null && (int) $camion['id_usuario'] !== $idUsuarioEsperado)) {
            return;
        }

        $observaciones = 'Control diario: ' . $tipo . ' del folio ' . $folio;
        $existeStmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM accesos
             WHERE id_camion = ? AND tipo = ? AND fecha = ? AND hora = ? AND observaciones = ?'
        );
        $existeStmt->execute([
            (int) $camion['id_camion'],
            $tipo,
            $fecha->format('Y-m-d'),
            $fecha->format('H:i:s'),
            $observaciones,
        ]);
        if ((int) $existeStmt->fetchColumn() > 0) {
            return;
        }

        $insertStmt = $this->db->prepare(
            'INSERT INTO accesos (id_usuario, id_camion, tipo, fecha, hora, observaciones)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertStmt->execute([
            (int) $camion['id_usuario'],
            (int) $camion['id_camion'],
            $tipo,
            $fecha->format('Y-m-d'),
            $fecha->format('H:i:s'),
            $observaciones,
        ]);
    }

    /**
     * Obtiene todos los accesos del usuario
     */
    public function obtenerPorUsuario($id_usuario) {
        $sql = "SELECT a.*, c.placa, c.modelo
                FROM accesos a
                JOIN camiones c ON a.id_camion = c.id_camion
                WHERE a.id_usuario = ?
                ORDER BY a.fecha DESC, a.hora DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene accesos de un camión específico
     */
    public function obtenerPorCamion($id_camion) {
        $sql = "SELECT a.*, c.placa, c.modelo
                FROM accesos a
                JOIN camiones c ON a.id_camion = c.id_camion
                WHERE a.id_camion = ?
                ORDER BY a.fecha DESC, a.hora DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un acceso específico
     */
    public function obtenerPorId($id_acceso) {
        $sql = "SELECT a.*, c.placa, c.modelo
                FROM accesos a
                JOIN camiones c ON a.id_camion = c.id_camion
                WHERE a.id_acceso = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_acceso]);
        return $stmt->fetch();
    }

    /**
     * Registra una entrada o salida
     */
    public function guardar($id_usuario, $id_camion, $tipo, $observaciones = null) {
        $sql = "INSERT INTO accesos (id_usuario, id_camion, tipo, fecha, hora, observaciones)
                VALUES (?, ?, ?, CURDATE(), CURTIME(), ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id_usuario, $id_camion, $tipo, $observaciones]);
    }

    /**
     * Obtiene el último acceso de un camión
     */
    public function obtenerUltimo($id_camion) {
        $sql = "SELECT * FROM accesos 
                WHERE id_camion = ?
                ORDER BY fecha DESC, hora DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion]);
        return $stmt->fetch();
    }

    /**
     * Obtiene accesos del día
     */
    public function obtenerDelDia($id_usuario) {
        $sql = "SELECT a.*, c.placa, c.modelo
                FROM accesos a
                JOIN camiones c ON a.id_camion = c.id_camion
                WHERE a.id_usuario = ? AND a.fecha = CURDATE()
                ORDER BY a.hora DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene estadísticas de accesos
     */
    public function obtenerEstadisticas($id_usuario) {
        $sql = "SELECT 
                COUNT(*) as total_accesos,
                SUM(CASE WHEN tipo = 'entrada' THEN 1 ELSE 0 END) as entradas,
                SUM(CASE WHEN tipo = 'salida' THEN 1 ELSE 0 END) as salidas
                FROM accesos
                WHERE id_usuario = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetch();
    }
}
?>
