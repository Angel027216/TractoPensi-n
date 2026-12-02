<?php
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PensionadosModel.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$responder = static function (int $status, array $respuesta): void {
    http_response_code($status);
    echo json_encode(
        $respuesta,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $responder(405, ['exito' => false, 'mensaje' => 'Método no permitido.']);
}

$usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
if ($usuarioId < 1) {
    $responder(401, ['exito' => false, 'mensaje' => 'Inicia sesión para continuar.']);
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
    logger('Solicitud de registro de camión pensionado con CSRF inválido.');
    $responder(403, ['exito' => false, 'mensaje' => 'La sesión venció. Actualiza la página e inténtalo de nuevo.']);
}

try {
    $db = (new Database())->getConnection();
    $usuarioStmt = $db->prepare('SELECT nombre FROM usuarios WHERE id = ?');
    $usuarioStmt->execute([$usuarioId]);
    $usuario = $usuarioStmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        $responder(401, ['exito' => false, 'mensaje' => 'No se encontró la cuenta de usuario.']);
    }

    $columnaFechaInicio = $db->query(
        "SHOW COLUMNS FROM pensionados LIKE 'fecha_inicio'"
    )->fetch(PDO::FETCH_ASSOC);
    if (!$columnaFechaInicio) {
        $responder(503, [
            'exito' => false,
            'mensaje' => 'Falta habilitar la fecha de inicio de pensión en la base de datos. Aplica la migración y vuelve a intentar.',
        ]);
    }

    $leerCampo = static function (string $campo): string {
        $valor = $_POST[$campo] ?? '';

        return is_string($valor) ? trim($valor) : '';
    };

    $accion = $leerCampo('accion');
    $placa = strtoupper($leerCampo('placa'));
    $placaCaja = strtoupper($leerCampo('placa_caja'));
    $pensionado = $leerCampo('operador_empresa');
    $marca = $leerCampo('marca');
    $fechaInicioTexto = $leerCampo('fecha_inicio');
    $proximoPago = $leerCampo('proximo_pago');
    $idLinea = filter_var($_POST['id_linea'] ?? null, FILTER_VALIDATE_INT);
    $idCamionExistenteValor = filter_var(
        $_POST['id_camion_existente'] ?? null,
        FILTER_VALIDATE_INT
    );
    $idCamionExistente = $idCamionExistenteValor !== false
        && $idCamionExistenteValor !== null
        && $idCamionExistenteValor > 0
        ? (int) $idCamionExistenteValor
        : null;

    if (!in_array($accion, ['registrar', 'asignar_existente'], true)) {
        $responder(422, ['exito' => false, 'mensaje' => 'La acción solicitada no es válida.']);
    }
    if ($placaCaja === '') {
        $responder(422, ['exito' => false, 'mensaje' => 'La placa de la caja es obligatoria.']);
    }
    if (
        !preg_match('/^\d{2}-[A-Z]{2}-\d[A-Z]$/', $placa)
        || !preg_match('/^(?:\d{3}-[A-Z]{2}-\d|\d{2}-[A-Z]{2}-\d[A-Z])$/', $placaCaja)
    ) {
        $responder(422, ['exito' => false, 'mensaje' => 'Revisa el formato de las placas: tracto 00-AA-0A y caja 000-AA-0 o 00-AA-0A.']);
    }
    if (
        $pensionado === ''
        || mb_strlen($pensionado, 'UTF-8') > 150
    ) {
        $responder(422, ['exito' => false, 'mensaje' => 'Indica el nombre del pensionado.']);
    }
    if ($marca !== '' && mb_strlen($marca, 'UTF-8') > 80) {
        $responder(422, ['exito' => false, 'mensaje' => 'La marca no puede superar 80 caracteres.']);
    }
    if ($idLinea === false || $idLinea === null || $idLinea < 1) {
        $responder(422, ['exito' => false, 'mensaje' => 'Selecciona una línea válida.']);
    }
    $fechaInicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicioTexto);
    $erroresFechaInicio = DateTimeImmutable::getLastErrors();
    if (
        !$fechaInicio
        || ($erroresFechaInicio !== false && ($erroresFechaInicio['warning_count'] > 0 || $erroresFechaInicio['error_count'] > 0))
        || $fechaInicio->format('Y-m-d') !== $fechaInicioTexto
    ) {
        $responder(422, ['exito' => false, 'mensaje' => 'Selecciona una fecha válida para el inicio de pensión.']);
    }
    if ($accion === 'asignar_existente' && $idCamionExistente === null) {
        $responder(422, ['exito' => false, 'mensaje' => 'No se pudo identificar el camión existente.']);
    }

    $fechaPago = null;
    if ($proximoPago !== '') {
        $fechaPago = DateTimeImmutable::createFromFormat('!Y-m-d', $proximoPago);
        $erroresFecha = DateTimeImmutable::getLastErrors();
        if (
            !$fechaPago
            || ($erroresFecha !== false && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
            || $fechaPago->format('Y-m-d') !== $proximoPago
        ) {
            $responder(422, ['exito' => false, 'mensaje' => 'Selecciona una fecha válida para el próximo pago.']);
        }
    }

    $resultado = (new PensionadosModel($db))->registrarCamionPensionado(
        $usuarioId,
        (int) $idLinea,
        $placa,
        $placaCaja,
        $pensionado,
        $marca,
        $fechaInicio->format('Y-m-d'),
        $fechaPago ? $fechaPago->format('Y-m-d') : null,
        $accion === 'asignar_existente' ? $idCamionExistente : null,
        (string) $usuario['nombre']
    );

    if (!empty($resultado['duplicado'])) {
        $yaAsignado = !empty($resultado['ya_asignado']);
        $camion = $resultado['camion'];
        $responder(409, [
            'exito' => false,
            'duplicado' => true,
            'ya_asignado' => $yaAsignado,
            'camion' => $camion,
            'mensaje' => $yaAsignado
                ? 'La placa ' . $camion['placa'] . ' ya está registrada en esta línea.'
                : 'La placa ' . $camion['placa'] . ' ya existe en el sistema. No se creó otro camión; puedes asignar el existente a esta línea.',
        ]);
    }

    if (!empty($resultado['ya_asignado'])) {
        $responder(409, [
            'exito' => false,
            'ya_asignado' => true,
            'mensaje' => 'Ese camión ya está asignado a esta línea.',
        ]);
    }

    $responder(200, [
        'exito' => true,
        'id_camion' => (int) $resultado['id_camion'],
        'id_linea' => (int) $idLinea,
        'mensaje' => !empty($resultado['asignacion_existente'])
            ? 'El camión existente quedó asignado a la línea.'
            : 'El camión pensionado se registró correctamente.',
    ]);
} catch (InvalidArgumentException | DomainException $error) {
    $responder(422, ['exito' => false, 'mensaje' => $error->getMessage()]);
} catch (PDOException $error) {
    logger('Error al registrar un camión pensionado.', [
        'usuario_id' => $usuarioId,
        'error' => $error->getMessage(),
    ]);
    $responder(500, [
        'exito' => false,
        'mensaje' => 'No fue posible guardar el camión pensionado. Inténtalo nuevamente.',
    ]);
}
