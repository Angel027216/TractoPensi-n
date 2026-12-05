<?php
class PagosModel
{
    private PDO $db;

    public function __construct(PDO $conexion)
    {
        $this->db = $conexion;
    }

    public function esquemaDisponible(): bool
    {
        $columnasRequeridas = [
            'proximo_pago_anterior',
            'estado_pago',
            'motivo_cancelacion',
            'fecha_cancelacion',
            'id_usuario_cancelacion',
        ];
        $marcadores = implode(', ', array_fill(0, count($columnasRequeridas), '?'));
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT COLUMN_NAME)
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'pagos_pensionados'
               AND COLUMN_NAME IN ({$marcadores})"
        );
        $stmt->execute($columnasRequeridas);

        return (int) $stmt->fetchColumn() === count($columnasRequeridas);
    }

    public function listarPensionados(): array
    {
        $stmt = $this->db->query(
            "SELECT
                c.id_camion,
                c.placa,
                COALESCE(NULLIF(TRIM(c.operador_empresa), ''), u.nombre) AS pensionado,
                l.nom_linea,
                p.proximo_pago
             FROM pensionados p
             INNER JOIN camiones c
                ON c.id_camion = p.id_camion
                AND c.id_usuario = p.id_usuario
             LEFT JOIN usuarios u ON u.id = p.id_usuario
             LEFT JOIN linea l ON l.id_linea = c.id_linea
             ORDER BY c.placa"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerHistorial(): array
    {
        $stmt = $this->db->query(
            "SELECT pago.id_pago, pago.id_camion, pago.placa, pago.pensionado,
                    pago.monto, pago.fecha_pago, pago.proximo_pago, pago.metodo_pago,
                    pago.referencia, pago.observaciones, pago.fecha_registro,
                    pago.estado_pago, pago.motivo_cancelacion, pago.fecha_cancelacion,
                    CASE
                        WHEN pensionado_actual.id_pensionado IS NULL THEN pago.proximo_pago
                        ELSE pensionado_actual.proximo_pago
                    END AS proximo_pago_actual,
                    CASE
                        WHEN pago.estado_pago = 'cancelado' THEN 'cancelado'
                        WHEN pensionado_actual.id_pensionado IS NULL
                             AND pago.proximo_pago < CURDATE() THEN 'atrasado'
                        WHEN pensionado_actual.id_pensionado IS NULL
                             AND pago.proximo_pago <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                            THEN 'proximo_a_vencer'
                        WHEN pensionado_actual.id_pensionado IS NOT NULL
                             AND pensionado_actual.proximo_pago < CURDATE() THEN 'atrasado'
                        WHEN pensionado_actual.proximo_pago <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                            THEN 'proximo_a_vencer'
                        ELSE 'al_corriente'
                    END AS estado_actual
             FROM pagos_pensionados pago
             LEFT JOIN (
                 SELECT id_camion, MAX(id_pensionado) AS id_pensionado
                 FROM pensionados
                 GROUP BY id_camion
             ) ultimo_pensionado ON ultimo_pensionado.id_camion = pago.id_camion
             LEFT JOIN pensionados pensionado_actual
                ON pensionado_actual.id_pensionado = ultimo_pensionado.id_pensionado
             ORDER BY pago.fecha_pago DESC, pago.id_pago DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerResumen(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(CASE WHEN estado_pago = 'vigente' THEN 1 END) AS pagos_registrados,
                COALESCE(SUM(CASE WHEN estado_pago = 'vigente' THEN monto ELSE 0 END), 0) AS monto_registrado,
                (SELECT COUNT(*)
                 FROM pensionados p
                 WHERE p.proximo_pago IS NOT NULL
                   AND p.proximo_pago < CURDATE()) AS pagos_vencidos
             FROM pagos_pensionados"
        );
        $resumen = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resumen ?: [
            'pagos_registrados' => 0,
            'monto_registrado' => 0,
            'pagos_vencidos' => 0,
        ];
    }

    public function registrarPago(
        int $idCamion,
        int $usuarioRegistro,
        string $monto,
        string $fechaPago,
        string $metodoPago,
        ?string $referencia,
        ?string $observaciones
    ): int {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT p.id_pensionado, p.id_usuario, p.proximo_pago,
                        c.id_camion, c.placa,
                        COALESCE(NULLIF(TRIM(c.operador_empresa), ''), u.nombre) AS pensionado
                 FROM pensionados p
                 INNER JOIN camiones c
                    ON c.id_camion = p.id_camion
                    AND c.id_usuario = p.id_usuario
                 LEFT JOIN usuarios u ON u.id = p.id_usuario
                 WHERE c.id_camion = ?
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$idCamion]);
            $pensionado = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$pensionado) {
                throw new DomainException('El camión seleccionado no está registrado como pensionado.');
            }

            $proximoPagoAnterior = !empty($pensionado['proximo_pago'])
                ? (string) $pensionado['proximo_pago']
                : null;
            $proximoPago = $this->calcularProximoPago($proximoPagoAnterior, $fechaPago);

            $stmt = $this->db->prepare(
                'INSERT INTO pagos_pensionados (
                    id_camion,
                    id_usuario_pensionado,
                    id_usuario_registro,
                    placa,
                    pensionado,
                    monto,
                    fecha_pago,
                    proximo_pago_anterior,
                    proximo_pago,
                    metodo_pago,
                    referencia,
                    observaciones,
                    estado_pago
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $pensionado['id_camion'],
                (int) $pensionado['id_usuario'],
                $usuarioRegistro,
                (string) $pensionado['placa'],
                (string) $pensionado['pensionado'],
                $monto,
                $fechaPago,
                $proximoPagoAnterior,
                $proximoPago,
                $metodoPago,
                $referencia,
                $observaciones,
                'vigente',
            ]);

            $this->actualizarVencimientoPensionado(
                (int) $pensionado['id_pensionado'],
                $proximoPago
            );

            $idPago = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $idPago;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function actualizarPago(
        int $idPago,
        string $monto,
        string $fechaPago,
        string $metodoPago,
        ?string $referencia,
        ?string $observaciones
    ): void {
        $this->db->beginTransaction();

        try {
            $stmtCamion = $this->db->prepare(
                'SELECT id_camion FROM pagos_pensionados WHERE id_pago = ?'
            );
            $stmtCamion->execute([$idPago]);
            $idCamion = $stmtCamion->fetchColumn();

            if ($idCamion === false) {
                throw new DomainException('El pago que intentas editar ya no existe.');
            }

            $idCamion = $idCamion === null ? null : (int) $idCamion;
            $idPensionado = null;
            if ($idCamion !== null) {
                $stmtPensionado = $this->db->prepare(
                    'SELECT id_pensionado
                     FROM pensionados
                     WHERE id_camion = ?
                     ORDER BY id_pensionado DESC
                     LIMIT 1
                     FOR UPDATE'
                );
                $stmtPensionado->execute([$idCamion]);
                $resultadoPensionado = $stmtPensionado->fetchColumn();
                $idPensionado = $resultadoPensionado === false
                    ? null
                    : (int) $resultadoPensionado;
            }

            $stmtPago = $this->db->prepare(
                'SELECT id_camion, proximo_pago_anterior, estado_pago
                 FROM pagos_pensionados
                 WHERE id_pago = ?
                 FOR UPDATE'
            );
            $stmtPago->execute([$idPago]);
            $pago = $stmtPago->fetch(PDO::FETCH_ASSOC);

            if (!$pago) {
                throw new DomainException('El pago que intentas editar ya no existe.');
            }
            if ($pago['estado_pago'] !== 'vigente') {
                throw new DomainException('No se puede editar un pago cancelado.');
            }

            $fechaBase = $pago['proximo_pago_anterior'] !== null
                ? (string) $pago['proximo_pago_anterior']
                : null;
            $proximoPago = $this->calcularProximoPago($fechaBase, $fechaPago);

            $actualizarPago = $this->db->prepare(
                'UPDATE pagos_pensionados
                 SET monto = ?, fecha_pago = ?, proximo_pago = ?,
                     metodo_pago = ?, referencia = ?, observaciones = ?
                 WHERE id_pago = ?'
            );
            $actualizarPago->execute([
                $monto,
                $fechaPago,
                $proximoPago,
                $metodoPago,
                $referencia,
                $observaciones,
                $idPago,
            ]);

            if (
                $idCamion !== null
                && $idPensionado !== null
                && $this->ultimoPagoVigenteId($idCamion) === $idPago
            ) {
                $this->actualizarVencimientoPensionado($idPensionado, $proximoPago);
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function cancelarPago(int $idPago, int $usuarioId, string $motivo): bool
    {
        $this->db->beginTransaction();

        try {
            $stmtCamion = $this->db->prepare(
                'SELECT id_camion FROM pagos_pensionados WHERE id_pago = ?'
            );
            $stmtCamion->execute([$idPago]);
            $idCamion = $stmtCamion->fetchColumn();

            if ($idCamion === false) {
                throw new DomainException('El pago que intentas cancelar ya no existe.');
            }

            $idCamion = $idCamion === null ? null : (int) $idCamion;
            $idPensionado = null;
            if ($idCamion !== null) {
                $stmtPensionado = $this->db->prepare(
                    'SELECT id_pensionado
                     FROM pensionados
                     WHERE id_camion = ?
                     ORDER BY id_pensionado DESC
                     LIMIT 1
                     FOR UPDATE'
                );
                $stmtPensionado->execute([$idCamion]);
                $resultadoPensionado = $stmtPensionado->fetchColumn();
                $idPensionado = $resultadoPensionado === false
                    ? null
                    : (int) $resultadoPensionado;
            }

            $stmtPago = $this->db->prepare(
                'SELECT id_camion, proximo_pago_anterior, estado_pago
                 FROM pagos_pensionados
                 WHERE id_pago = ?
                 FOR UPDATE'
            );
            $stmtPago->execute([$idPago]);
            $pago = $stmtPago->fetch(PDO::FETCH_ASSOC);

            if (!$pago) {
                throw new DomainException('El pago que intentas cancelar ya no existe.');
            }
            if ($pago['estado_pago'] !== 'vigente') {
                throw new DomainException('Este pago ya fue cancelado.');
            }

            $esUltimoPagoVigente = $idCamion !== null
                && $this->ultimoPagoVigenteId($idCamion) === $idPago;

            $cancelarPago = $this->db->prepare(
                "UPDATE pagos_pensionados
                 SET estado_pago = 'cancelado',
                     motivo_cancelacion = ?,
                     fecha_cancelacion = CURRENT_TIMESTAMP,
                     id_usuario_cancelacion = ?
                 WHERE id_pago = ?"
            );
            $cancelarPago->execute([$motivo, $usuarioId, $idPago]);

            if ($esUltimoPagoVigente && $idPensionado !== null) {
                $this->actualizarVencimientoPensionado(
                    $idPensionado,
                    $pago['proximo_pago_anterior'] !== null
                        ? (string) $pago['proximo_pago_anterior']
                        : null
                );
            }

            $this->db->commit();

            return $esUltimoPagoVigente && $idPensionado !== null;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function ultimoPagoVigenteId(int $idCamion): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT id_pago
             FROM pagos_pensionados
             WHERE id_camion = ? AND estado_pago = 'vigente'
             ORDER BY id_pago DESC
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->execute([$idCamion]);
        $idPago = $stmt->fetchColumn();

        return $idPago === false ? null : (int) $idPago;
    }

    private function actualizarVencimientoPensionado(
        int $idPensionado,
        ?string $proximoPago
    ): void {
        $estadoCuenta = $proximoPago !== null && $proximoPago < date('Y-m-d')
            ? 'atrasado'
            : 'al_corriente';
        $stmt = $this->db->prepare(
            'UPDATE pensionados
             SET proximo_pago = ?, estado_cuenta = ?
             WHERE id_pensionado = ?'
        );
        $stmt->execute([$proximoPago, $estadoCuenta, $idPensionado]);
    }

    private function calcularProximoPago(?string $fechaBase, string $fechaPago): string
    {
        if ($fechaBase === null) {
            return $this->sumarMesConTope($fechaPago);
        }

        $limitePeriodo = $this->sumarMesConTope($fechaBase);
        if ($fechaPago > $limitePeriodo) {
            throw new DomainException(
                'El siguiente periodo mensual venció el '
                . date('d/m/Y', strtotime($limitePeriodo))
                . '. No se puede registrar un pago fuera de ese periodo.'
            );
        }

        return $fechaPago === $limitePeriodo
            ? $this->sumarMesConTope($limitePeriodo)
            : $limitePeriodo;
    }

    private function sumarMesConTope(string $fechaBase): string
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaBase);
        $erroresFecha = DateTimeImmutable::getLastErrors();
        if (
            !$fecha
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $fechaBase
        ) {
            throw new RuntimeException('La fecha base para calcular el próximo pago no es válida.');
        }

        $diaDelMes = (int) $fecha->format('j');
        $primerDiaMesSiguiente = $fecha->modify('first day of next month');
        $diaFinalMesSiguiente = (int) $primerDiaMesSiguiente->format('t');

        return $primerDiaMesSiguiente
            ->setDate(
                (int) $primerDiaMesSiguiente->format('Y'),
                (int) $primerDiaMesSiguiente->format('n'),
                min($diaDelMes, $diaFinalMesSiguiente)
            )
            ->format('Y-m-d');
    }
}
