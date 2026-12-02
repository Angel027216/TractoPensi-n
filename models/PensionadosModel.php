<?php
class PensionadosModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listar(string $busqueda = '', int $idLinea = 0): array
    {
        $sql = "SELECT
                    c.id_camion,
            c.id_linea AS id_linea,
                    c.placa,
                    c.marca,
                    c.estado AS estado_camion,
                    COALESCE(NULLIF(TRIM(c.operador_empresa), ''), u.nombre) AS pensionado,
                    l.nom_linea,
                    p.estado_cuenta,
                    p.proximo_pago
                FROM camiones c
                LEFT JOIN usuarios u ON u.id = c.id_usuario
        INNER JOIN linea l ON l.id_linea = c.id_linea
        INNER JOIN pensionados p
                    ON p.id_camion = c.id_camion
                    AND p.id_usuario = c.id_usuario
        WHERE (? = '' OR LOWER(l.nom_linea) LIKE LOWER(?))
                  AND (? = 0 OR c.id_linea = ?)
        ORDER BY l.nom_linea, c.id_camion DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$busqueda, '%' . $busqueda . '%', $idLinea, $idLinea]);

            return $stmt->fetchAll();
    }

    public function listarMarcasCamiones(): array
    {
        $stmt = $this->db->query(
            "SELECT DISTINCT TRIM(marca) AS marca
             FROM camiones
             WHERE marca IS NOT NULL AND TRIM(marca) <> ''
             ORDER BY marca"
        );

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function registrarCamionPensionado(
        int $usuarioId,
        int $idLinea,
        string $placa,
        string $placaCaja,
        string $pensionado,
        string $marca,
        string $fechaInicioPension,
        ?string $proximoPago,
        ?int $idCamionExistente,
        string $registradoPor
    ): array {
        $this->db->beginTransaction();

        try {
            $lineaStmt = $this->db->prepare(
                'SELECT id_linea, nom_linea FROM linea WHERE id_linea = ? FOR UPDATE'
            );
            $lineaStmt->execute([$idLinea]);
            $linea = $lineaStmt->fetch(PDO::FETCH_ASSOC);
            if (!$linea) {
                throw new InvalidArgumentException('La línea seleccionada no está registrada.');
            }

            $camionStmt = $this->db->prepare(
                'SELECT id_camion, id_usuario, id_linea, placa, marca, operador_empresa
                 FROM camiones
                 WHERE UPPER(TRIM(placa)) = UPPER(?)
                 ORDER BY id_camion DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $camionStmt->execute([$placa]);
            $camionExistente = $camionStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($camionExistente && $idCamionExistente === null) {
                $relacionStmt = $this->db->prepare(
                    'SELECT id_pensionado
                     FROM pensionados
                     WHERE id_usuario = ? AND id_camion = ?
                     LIMIT 1
                     FOR UPDATE'
                );
                $relacionStmt->execute([
                    (int) $camionExistente['id_usuario'],
                    (int) $camionExistente['id_camion'],
                ]);
                $yaAsignado = (int) ($camionExistente['id_linea'] ?? 0) === $idLinea
                    && $relacionStmt->fetchColumn() !== false;
                $this->db->rollBack();

                return [
                    'duplicado' => true,
                    'ya_asignado' => $yaAsignado,
                    'camion' => [
                        'id_camion' => (int) $camionExistente['id_camion'],
                        'placa' => (string) $camionExistente['placa'],
                        'marca' => (string) ($camionExistente['marca'] ?? ''),
                    ],
                    'nom_linea' => (string) $linea['nom_linea'],
                ];
            }

            $asignacionExistente = $idCamionExistente !== null;
            if (
                $asignacionExistente
                && (
                    !$camionExistente
                    || (int) $camionExistente['id_camion'] !== $idCamionExistente
                )
            ) {
                throw new DomainException('El camión existente ya no coincide con la placa indicada.');
            }

            if ($asignacionExistente) {
                $relacionStmt = $this->db->prepare(
                    'SELECT id_pensionado
                     FROM pensionados
                     WHERE id_usuario = ? AND id_camion = ?
                     LIMIT 1
                     FOR UPDATE'
                );
                $relacionStmt->execute([
                    (int) $camionExistente['id_usuario'],
                    $idCamionExistente,
                ]);
                $idPensionado = $relacionStmt->fetchColumn();

                if (
                    (int) ($camionExistente['id_linea'] ?? 0) === $idLinea
                    && $idPensionado !== false
                ) {
                    $this->db->rollBack();

                    return [
                        'ya_asignado' => true,
                        'id_camion' => $idCamionExistente,
                        'nom_linea' => (string) $linea['nom_linea'],
                    ];
                }

                $sqlActualizar = 'UPDATE camiones
                                  SET id_linea = ?, operador_empresa = ?';
                $parametrosActualizar = [$idLinea, $pensionado];
                if ($marca !== '') {
                    $sqlActualizar .= ', marca = ?';
                    $parametrosActualizar[] = $marca;
                }
                if ($placaCaja !== '') {
                    $sqlActualizar .= ', placa_caja = ?';
                    $parametrosActualizar[] = $placaCaja;
                }
                $sqlActualizar .= ' WHERE id_camion = ?';
                $parametrosActualizar[] = $idCamionExistente;
                $this->db->prepare($sqlActualizar)->execute($parametrosActualizar);
                $idCamion = $idCamionExistente;
                $idUsuarioCamion = (int) $camionExistente['id_usuario'];
            } else {
                $insertarCamion = $this->db->prepare(
                    "INSERT INTO camiones
                        (id_usuario, id_linea, operador_empresa, placa, placa_caja, marca, estado)
                     VALUES (?, ?, ?, ?, ?, ?, 'registrado')"
                );
                $insertarCamion->execute([
                    $usuarioId,
                    $idLinea,
                    $pensionado,
                    $placa,
                    $placaCaja !== '' ? $placaCaja : null,
                    $marca !== '' ? $marca : null,
                ]);
                $idCamion = (int) $this->db->lastInsertId();
                $idUsuarioCamion = $usuarioId;
            }

            if (!$asignacionExistente || $idPensionado === false) {
                $insertarPensionado = $this->db->prepare(
                    'INSERT INTO pensionados (id_usuario, id_camion, estado_cuenta, proximo_pago, fecha_inicio)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $insertarPensionado->execute([
                    $idUsuarioCamion,
                    $idCamion,
                    'al_corriente',
                    $proximoPago,
                    $fechaInicioPension,
                ]);
            } else {
                $sqlActualizarPensionado = 'UPDATE pensionados SET fecha_inicio = ?';
                $parametrosPensionado = [$fechaInicioPension];
                if ($proximoPago !== null) {
                    $sqlActualizarPensionado .= ', proximo_pago = ?';
                    $parametrosPensionado[] = $proximoPago;
                }
                $sqlActualizarPensionado .= ' WHERE id_pensionado = ?';
                $parametrosPensionado[] = (int) $idPensionado;
                $this->db->prepare($sqlActualizarPensionado)->execute($parametrosPensionado);
            }

            $historialDisponible = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = ?'
            );
            $historialDisponible->execute(['historial']);
            if ((int) $historialDisponible->fetchColumn() > 0) {
                $accion = $asignacionExistente
                    ? 'Asignación de camión existente a línea'
                    : 'Registro de camión pensionado';
                $detalles = 'Placa ' . $placa . '; línea ' . (string) $linea['nom_linea']
                    . '; inicio de pensión ' . $fechaInicioPension . '.';
                $this->db->prepare(
                    'INSERT INTO historial (fecha, usuario, accion, detalles)
                     VALUES (NOW(), ?, ?, ?)'
                )->execute([$registradoPor, $accion, $detalles]);
            }

            $this->db->commit();

            return [
                'id_camion' => $idCamion,
                'nom_linea' => (string) $linea['nom_linea'],
                'asignacion_existente' => $asignacionExistente,
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function listarLineas(): array
    {
        $stmt = $this->db->query(
            'SELECT id_linea, nom_linea
             FROM linea
             ORDER BY nom_linea'
        );

        return $stmt->fetchAll();
    }

    public function buscarLineaExacta(string $nombre): ?array
    {
        if ($nombre === '') {
            return null;
        }

        $nombreNormalizado = $this->normalizarNombreLinea($nombre);
        if ($nombreNormalizado === '') {
            return null;
        }

        foreach ($this->listarLineas() as $linea) {
            if (
                $this->normalizarNombreLinea((string) $linea['nom_linea'])
                === $nombreNormalizado
            ) {
                return $linea;
            }
        }

        return null;
    }

    private function normalizarNombreLinea(string $nombre): string
    {
        $nombre = trim($nombre);
        $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;
        $nombre = strtr(
            mb_strtolower($nombre, 'UTF-8'),
            [
                'á' => 'a',
                'é' => 'e',
                'í' => 'i',
                'ó' => 'o',
                'ú' => 'u',
                'ü' => 'u',
                'ñ' => 'n',
            ]
        );

        return str_replace(' ', '', trim($nombre));
    }

    public function quitarLinea(int $idCamion): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE camiones SET id_linea = NULL WHERE id_camion = ?'
        );

        return $stmt->execute([$idCamion]);
    }

    public function asignarProximoPago(int $idCamion, string $proximoPago): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $proximoPago);
        $erroresFecha = DateTimeImmutable::getLastErrors();
        if (
            !$fecha
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
            || $fecha->format('Y-m-d') !== $proximoPago
        ) {
            throw new InvalidArgumentException('Selecciona una fecha válida para el próximo pago.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO pensionados (id_usuario, id_camion, estado_cuenta)
             SELECT c.id_usuario, c.id_camion, ?
             FROM camiones c
             INNER JOIN linea l ON l.id_linea = c.id_linea
             WHERE c.id_camion = ?
               AND c.id_linea IS NOT NULL
               AND NOT EXISTS (
                   SELECT 1
                   FROM pensionados p
                   WHERE p.id_usuario = c.id_usuario
                     AND p.id_camion = c.id_camion
               )'
        );
        if (!$stmt->execute(['al_corriente', $idCamion])) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE pensionados p
             INNER JOIN camiones c
                ON c.id_camion = p.id_camion
                AND c.id_usuario = p.id_usuario
             INNER JOIN linea l ON l.id_linea = c.id_linea
             SET p.proximo_pago = ?
             WHERE c.id_camion = ? AND c.id_linea IS NOT NULL'
        );
        if (!$stmt->execute([$proximoPago, $idCamion])) {
            return false;
        }
        if ($stmt->rowCount() > 0) {
            return true;
        }

        $stmt = $this->db->prepare(
            'SELECT 1
             FROM pensionados p
             INNER JOIN camiones c
                ON c.id_camion = p.id_camion
                AND c.id_usuario = p.id_usuario
             INNER JOIN linea l ON l.id_linea = c.id_linea
             WHERE c.id_camion = ?
               AND c.id_linea IS NOT NULL
               AND p.proximo_pago = ?
             LIMIT 1'
        );
        $stmt->execute([$idCamion, $proximoPago]);

        return (bool) $stmt->fetchColumn();
    }
}
