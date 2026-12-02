<?php
require_once __DIR__ . '/AccesosModel.php';

class MiCamionModel {
    public const MARCAS_COMUNES = [
        'Freightliner',
        'Kenworth',
        'International',
        'Peterbilt',
        'Volvo',
        'Mack',
        'Western Star',
        'Scania',
        'Hino',
        'Otra',
    ];

    public const COLORES_COMUNES = [
        'Blanco',
        'Rojo',
        'Azul',
        'Negro',
        'Gris',
        'Plata',
        'Amarillo',
        'Naranja',
        'Verde',
        'Café',
        'Otro',
    ];

    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    /**
     * Obtiene todos los camiones del usuario
     */
    public function obtenerPorUsuario($id_usuario) {
        $sql = "SELECT c.*, l.nom_linea
                FROM camiones c
                LEFT JOIN linea l ON l.id_linea = c.id_linea
                WHERE c.id_usuario = ?
                ORDER BY c.id_camion DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_usuario]);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene un camión específico
     */
    public function obtenerPorId($id_camion) {
        $sql = "SELECT * FROM camiones WHERE id_camion = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion]);
        return $stmt->fetch();
    }

    /**
     * Registra un nuevo camión
     */
    public function guardar(
        int $id_usuario,
        string $placa,
        string $placaCaja,
        string $operadorEmpresa,
        string $marca,
        string $modelo,
        string $color,
        ?string $fecha,
        ?string $hora,
        string $estado,
        ?int $idLinea = null
    ): int {
        $columnaCaja = $this->db->query("SHOW COLUMNS FROM camiones LIKE 'placa_caja'")->fetch();
        if (!$columnaCaja) {
            $this->db->exec("ALTER TABLE camiones ADD COLUMN placa_caja VARCHAR(20) NULL AFTER placa");
        }

        $sql = "INSERT INTO camiones
                    (id_usuario, id_linea, operador_empresa, placa, placa_caja, marca, modelo, color, anio, fecha_entrada, hora_entrada, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt->execute([
            $id_usuario,
            $idLinea,
            $operadorEmpresa,
            strtoupper($placa),
            strtoupper($placaCaja),
            $marca,
            $modelo,
            $color,
            $fecha,
            $hora,
            $estado,
        ])) {
            return 0;
        }

        $idCamion = (int) $this->db->lastInsertId();
        $this->registrarEntradaInicial($id_usuario, $idCamion, $fecha, $hora);

        if ($idLinea !== null && $estado === 'en_pension') {
            $stmt = $this->db->prepare(
                'INSERT INTO pensionados (id_usuario, id_camion, estado_cuenta)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$id_usuario, $idCamion, 'al_corriente']);
        }

        return $idCamion;
    }

    private function registrarEntradaInicial(int $idUsuario, int $idCamion, ?string $fecha, ?string $hora): void
    {
        (new AccesosModel($this->db))->asegurarTabla();

        $stmt = $this->db->prepare(
            "INSERT INTO accesos (id_usuario, id_camion, tipo, fecha, hora, observaciones)
             VALUES (?, ?, 'entrada', ?, ?, 'Entrada registrada al guardar el camión')"
        );
        $stmt->execute([$idUsuario, $idCamion, $fecha, $hora]);
    }

    /**
     * Actualiza datos del camión
     */
    public function actualizar($id_camion, $placa, $modelo, $fecha, $hora, $estado, $marca = '', $color = '', $anio = '') {
        (new AccesosModel($this->db))->asegurarTabla();
        $this->db->beginTransaction();

        try {
            $camionStmt = $this->db->prepare(
                'SELECT id_camion, id_usuario, estado FROM camiones WHERE id_camion = ? FOR UPDATE'
            );
            $camionStmt->execute([$id_camion]);
            $camion = $camionStmt->fetch();
            if (!$camion) {
                $this->db->commit();
                return false;
            }

            $sql = "UPDATE camiones
                    SET placa = ?, marca = ?, modelo = ?, color = ?, anio = ?,
                        fecha_entrada = ?, hora_entrada = ?, estado = ?
                    WHERE id_camion = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                strtoupper($placa),
                $marca !== '' ? $marca : null,
                $modelo,
                $color !== '' ? $color : null,
                $anio !== '' ? $anio : null,
                $fecha,
                $hora,
                $estado,
                $id_camion,
            ]);

            $this->registrarAccesoPorCambioEstado($camion, (string) $estado);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cambia estado del camión
     */
    public function cambiarEstado($id_camion, $estado) {
        (new AccesosModel($this->db))->asegurarTabla();
        $this->db->beginTransaction();

        try {
            $camionStmt = $this->db->prepare(
                'SELECT id_camion, id_usuario, estado FROM camiones WHERE id_camion = ? FOR UPDATE'
            );
            $camionStmt->execute([$id_camion]);
            $camion = $camionStmt->fetch();
            if (!$camion) {
                $this->db->commit();
                return false;
            }

            $stmt = $this->db->prepare('UPDATE camiones SET estado = ? WHERE id_camion = ?');
            $stmt->execute([$estado, $id_camion]);
            $this->registrarAccesoPorCambioEstado($camion, (string) $estado);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function registrarAccesoPorCambioEstado(array $camion, string $estadoNuevo): void
    {
        $estadoAnterior = (string) ($camion['estado'] ?? '');
        if ($estadoAnterior === $estadoNuevo) {
            return;
        }

        if ($estadoAnterior === 'en_pension' && $estadoNuevo === 'fuera_de_pension') {
            $tipo = 'salida';
            $observaciones = 'Salida registrada al actualizar el estado del camión';
        } elseif ($estadoAnterior === 'fuera_de_pension' && $estadoNuevo === 'en_pension') {
            $tipo = 'entrada';
            $observaciones = 'Entrada registrada al actualizar el estado del camión';
        } else {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO accesos (id_usuario, id_camion, tipo, fecha, hora, observaciones)
             SELECT id_usuario, id_camion, ?, CURDATE(), CURTIME(), ?
             FROM camiones
             WHERE id_camion = ?'
        );
        $stmt->execute([$tipo, $observaciones, (int) $camion['id_camion']]);
    }

    /**
     * Elimina un camión
     */
    public function eliminar(int $id_camion, int $id_usuario): bool {
        $sql = "DELETE FROM camiones WHERE id_camion = ? AND id_usuario = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion, $id_usuario]);
        return $stmt->rowCount() === 1;
    }

}
?>
