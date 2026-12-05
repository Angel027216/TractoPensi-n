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

    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    /**
     * Obtiene todos los camiones registrados
     */
    public function obtenerTodos() {
        $sql = "SELECT c.*, l.nom_linea,
                       CASE WHEN EXISTS (
                           SELECT 1
                           FROM pensionados p
                           WHERE p.id_usuario = c.id_usuario
                             AND p.id_camion = c.id_camion
                       ) THEN 'pensionado' ELSE 'boleto' END AS tipo_camion,
                       (
                           SELECT b.fecha_hora_entrada
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_fecha_entrada,
                       (
                           SELECT b.fecha_hora_salida
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_fecha_salida
                FROM camiones c
                LEFT JOIN linea l ON l.id_linea = c.id_linea
                ORDER BY c.id_camion DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Obtiene un camión específico
     */
    public function obtenerPorId($id_camion) {
        $sql = "SELECT c.*,
                       CASE WHEN EXISTS (
                           SELECT 1
                           FROM pensionados p
                           WHERE p.id_usuario = c.id_usuario
                             AND p.id_camion = c.id_camion
                       ) THEN 'pensionado' ELSE 'boleto' END AS tipo_camion,
                       (
                           SELECT b.folio
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_folio,
                       (
                           SELECT b.fecha_hora_entrada
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_fecha_entrada,
                       (
                           SELECT b.fecha_hora_salida
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_fecha_salida,
                       (
                           SELECT b.estado
                           FROM boletos_diarios b
                           WHERE BINARY UPPER(TRIM(b.placa_tracto)) = BINARY UPPER(TRIM(c.placa))
                           ORDER BY b.fecha_hora_entrada DESC, b.folio DESC
                           LIMIT 1
                       ) AS boleto_estado
                FROM camiones c
                WHERE c.id_camion = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion]);
        return $stmt->fetch();
    }

    public function tieneColumnaFoto(): bool
    {
        return (bool) $this->db->query("SHOW COLUMNS FROM camiones LIKE 'foto'")->fetch();
    }

    public function actualizarFoto(int $idCamion, string $foto): bool
    {
        $stmt = $this->db->prepare('UPDATE camiones SET foto = ? WHERE id_camion = ?');

        return $stmt->execute([$foto, $idCamion]);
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
                    (id_usuario, id_linea, operador_empresa, placa, placa_caja, marca, fecha_entrada, hora_entrada, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt->execute([
            $id_usuario,
            $idLinea,
            $operadorEmpresa,
            strtoupper($placa),
            strtoupper($placaCaja),
            $marca,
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
    public function actualizar(
        int $idCamion,
        string $placa,
        ?string $placaCaja,
        string $operadorEmpresa,
        ?string $marca,
        ?array $actualizacionMovimiento = null
    ): bool {
        $this->db->beginTransaction();

        try {
            $camionStmt = $this->db->prepare(
                'SELECT id_camion, placa
                 FROM camiones
                 WHERE id_camion = ?
                 FOR UPDATE'
            );
            $camionStmt->execute([$idCamion]);
            $camionActual = $camionStmt->fetch();
            if (!$camionActual) {
                throw new DomainException('No se encontró el camión que intentas actualizar.');
            }

            $esPensionadoStmt = $this->db->prepare(
                'SELECT EXISTS (
                    SELECT 1 FROM pensionados WHERE id_camion = ?
                )'
            );
            $esPensionadoStmt->execute([$idCamion]);
            $esPensionado = (bool) $esPensionadoStmt->fetchColumn();

            $fechaEntrada = null;
            $horaEntrada = null;
            if ($actualizacionMovimiento !== null) {
                if ($esPensionado) {
                    throw new DomainException('Los camiones pensionados no tienen movimientos diarios editables.');
                }

                $boletoStmt = $this->db->prepare(
                    'SELECT folio, fecha_hora_entrada, estado
                     FROM boletos_diarios
                     WHERE BINARY UPPER(TRIM(placa_tracto)) = BINARY UPPER(TRIM(?))
                     ORDER BY fecha_hora_entrada DESC, folio DESC
                     LIMIT 1
                     FOR UPDATE'
                );
                $boletoStmt->execute([(string) $camionActual['placa']]);
                $boletoActual = $boletoStmt->fetch();
                $folioActual = $boletoActual ? (int) $boletoActual['folio'] : null;
                $folioEnviado = isset($actualizacionMovimiento['folio']) && (int) $actualizacionMovimiento['folio'] > 0
                    ? (int) $actualizacionMovimiento['folio']
                    : null;

                if ($folioActual !== $folioEnviado) {
                    throw new DomainException('El boleto asociado cambió. Actualiza la página e inténtalo nuevamente.');
                }

                if ($boletoActual && $boletoActual['estado'] !== 'ACTIVO') {
                    throw new DomainException('No se pueden cambiar las fechas de un boleto ya cobrado.');
                }

                $fechaEntrada = $actualizacionMovimiento['fecha_entrada'] ?? null;
                $horaEntrada = $actualizacionMovimiento['hora_entrada'] ?? null;
                if (($fechaEntrada === null) !== ($horaEntrada === null)) {
                    throw new DomainException('Indica tanto la fecha como la hora de entrada, o deja ambos campos vacíos.');
                }

                if ($fechaEntrada !== null) {
                    if (
                        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrada)
                        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horaEntrada)
                    ) {
                        throw new DomainException('La fecha o la hora de entrada no son válidas.');
                    }

                    [$anio, $mes, $dia] = array_map('intval', explode('-', $fechaEntrada));
                    if (!checkdate($mes, $dia, $anio)) {
                        throw new DomainException('La fecha de entrada no es válida.');
                    }
                } elseif ($boletoActual) {
                    throw new DomainException('El boleto activo debe conservar una fecha y hora de entrada.');
                }

                if ($boletoActual) {
                    $fechaHoraEntrada = $fechaEntrada . ' ' . $horaEntrada . ':00';
                    $actualizarBoletoStmt = $this->db->prepare(
                        "UPDATE boletos_diarios
                         SET fecha_hora_entrada = ?, placa_tracto = ?
                         WHERE folio = ? AND estado = 'ACTIVO'"
                    );
                    $actualizarBoletoStmt->execute([
                        $fechaHoraEntrada,
                        strtoupper($placa),
                        $folioActual,
                    ]);

                    $actualizarAccesoStmt = $this->db->prepare(
                        'UPDATE accesos
                         SET fecha = ?, hora = ?
                         WHERE id_camion = ?
                           AND tipo = \'entrada\'
                           AND observaciones = ?'
                    );
                    $actualizarAccesoStmt->execute([
                        $fechaEntrada,
                        $horaEntrada . ':00',
                        $idCamion,
                        'Control diario: entrada del folio ' . $folioActual,
                    ]);
                }
            }

            $actualizarSql = 'UPDATE camiones
                              SET placa = ?, placa_caja = ?, operador_empresa = ?, marca = ?';
            $parametros = [
                strtoupper($placa),
                $placaCaja !== null && $placaCaja !== '' ? strtoupper($placaCaja) : null,
                $operadorEmpresa,
                $marca !== '' ? $marca : null,
            ];

            if ($actualizacionMovimiento !== null) {
                $actualizarSql .= ', fecha_entrada = ?, hora_entrada = ?';
                $parametros[] = $fechaEntrada;
                $parametros[] = $horaEntrada !== null ? $horaEntrada . ':00' : null;
            }

            $actualizarSql .= ' WHERE id_camion = ?';
            $parametros[] = $idCamion;

            $stmt = $this->db->prepare($actualizarSql);
            $stmt->execute($parametros);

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
        } elseif (in_array($estadoAnterior, ['fuera_de_pension', 'registrado'], true) && $estadoNuevo === 'en_pension') {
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
    public function eliminar(int $id_camion): bool {
        $sql = "DELETE FROM camiones WHERE id_camion = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id_camion]);
        return $stmt->rowCount() === 1;
    }

}
?>
