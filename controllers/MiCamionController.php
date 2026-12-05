<?php
require_once 'models/MiCamionModel.php';

class MiCamionController {
    private $micamionmodel;
    
    public function __construct($conexion) {
        $this->micamionmodel = new MiCamionModel($conexion);
    }

    /**
     * Muestra la lista de camiones
     */
    public function index(): void {
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            header("Location: ?menu=login");
            exit;
        }

        $camiones = $this->micamionmodel->obtenerTodos();
        $seccionCamiones = 'visualizar';
        $mensajeCamion = $_SESSION['mensaje_camion'] ?? '';
        $tipoMensajeCamion = $_SESSION['tipo_mensaje_camion'] ?? 'success';
        unset($_SESSION['mensaje_camion']);
        unset($_SESSION['tipo_mensaje_camion']);
        $camionRegistradoQuery = $_GET['camion_registrado'] ?? null;
        $idCamionRegistrado = is_string($camionRegistradoQuery)
            ? filter_var($camionRegistradoQuery, FILTER_VALIDATE_INT)
            : false;

        if ($idCamionRegistrado !== false && $idCamionRegistrado !== null) {
            foreach ($camiones as $camionRegistrado) {
                if ((int) $camionRegistrado['id_camion'] === $idCamionRegistrado) {
                    $mensajeCamion = 'El camión se guardó y ya aparece en tu lista.';
                    break;
                }
            }
        }

        include "views/MiCamionView.php";
    }

    /**
     * Muestra el formulario para agregar un camión
     */
    public function crear(): void {
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            header("Location: ?menu=login");
            exit;
        }

        $accion = 'crear';
        include "views/MiCamionView.php";
    }

    /**
     * Guarda un nuevo camión
     */
    public function guardar(): void {
        header('Content-Type: application/json; charset=utf-8');
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No autorizado'], 401);
        }

        $leerCampo = static function (string $campo): string {
            $valor = $_POST[$campo] ?? '';

            return is_string($valor) ? trim($valor) : '';
        };

        $placa = strtoupper($leerCampo('placa'));
        $placaCaja = strtoupper($leerCampo('placa_caja'));
        $operadorEmpresa = $leerCampo('operador_empresa');
        $marca = $leerCampo('marca');
        $fechaEntrada = $leerCampo('fecha');
        $horaEntrada = $leerCampo('hora');
        $estado = $leerCampo('estado') ?: 'en_pension';
        $idLineaValor = filter_var($_POST['id_linea'] ?? null, FILTER_VALIDATE_INT);
        $idLinea = $idLineaValor !== false && $idLineaValor > 0 ? (int) $idLineaValor : null;
        if ($idLinea !== null) {
            $stmtLinea = (new Database())->getConnection()->prepare(
                'SELECT id_linea FROM linea WHERE id_linea = ?'
            );
            $stmtLinea->execute([$idLinea]);
            if (!$stmtLinea->fetchColumn()) {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'La línea seleccionada no está registrada.',
                ], 422);
            }
        }

        if (
            !preg_match('/^\d{2}-[A-Z]{2}-\d[A-Z]$/', $placa)
            || !preg_match('/^(?:\d{3}-[A-Z]{2}-\d|\d{2}-[A-Z]{2}-\d[A-Z])$/', $placaCaja)
            || $operadorEmpresa === ''
            || mb_strlen($operadorEmpresa, 'UTF-8') > 150
            || !in_array($marca, MiCamionModel::MARCAS_COMUNES, true)
        ) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'Verifica operador o empresa, placas y marca. El tracto debe usar 00-AA-0A y la caja 000-AA-0 o 00-AA-0A.',
            ], 422);
        }

        if ($fechaEntrada !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrada)) {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'La fecha de entrada no es válida.',
                ], 422);
            }

            [$anioFecha, $mesFecha, $diaFecha] = array_map('intval', explode('-', $fechaEntrada));
            if (!checkdate($mesFecha, $diaFecha, $anioFecha)) {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'La fecha de entrada no es válida.',
                ], 422);
            }
        } else {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'Indica la fecha de entrada del camión.',
            ], 422);
        }

        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horaEntrada)) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'La hora de entrada no es válida.',
            ], 422);
        }
        $hora = $horaEntrada;

        if (!in_array($estado, ['en_pension', 'fuera_de_pension'], true)) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'Selecciona un estado válido.',
            ], 422);
        }

        try {
            $idCamion = $this->micamionmodel->guardar(
                (int) $id_usuario,
                $placa,
                $placaCaja,
                $operadorEmpresa,
                $marca,
                $fechaEntrada,
                $hora,
                $estado,
                $idLinea
            );
        } catch (PDOException $e) {
            logger('Error al registrar un camión.', [
                'usuario_id' => (int) $id_usuario,
                'error' => $e->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible guardar el camión. Revisa los datos e inténtalo nuevamente.',
            ], 500);
        }

        if ($idCamion <= 0) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible guardar el camión.',
            ], 500);
        }

        logger('Registro de camión.', [
            'usuario_id' => (int) $id_usuario,
            'id_camion' => $idCamion,
            'placa' => $placa,
        ]);

        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        if (strpos($accept, 'application/json') === false) {
            $_SESSION['mensaje_camion'] = 'El camión se guardó y ya aparece en tu lista.';
            header(
                'Location: index.php?menu=micamion&seccion=visualizar&camion_registrado='
                . $idCamion
                . '#camion-' . $idCamion,
                true,
                303
            );
            exit;
        }

        $this->responderJson([
            'exito' => true,
            'mensaje' => 'Camión registrado correctamente.',
            'id_camion' => $idCamion,
        ]);
    }

    private function responderJson(array $respuesta, int $codigoHttp = 200): void
    {
        http_response_code($codigoHttp);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Muestra el formulario para editar un camión
     */
    public function editar(): void {
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            header("Location: ?menu=login");
            exit;
        }

        $idCamion = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($idCamion === false || $idCamion === null || $idCamion < 1) {
            header("Location: ?menu=micamion");
            exit;
        }

        $camion = $this->micamionmodel->obtenerPorId((int) $idCamion);
        if (!$camion) {
            header("Location: ?menu=micamion");
            exit;
        }

        $camiones = [];
        $seccionCamiones = 'editar';
        $mensajeCamion = '';
        $tipoMensajeCamion = 'success';
        $idCamionRegistrado = null;
        $accion = 'editar';
        include "views/MiCamionView.php";
    }

    /**
     * Actualiza un camión
     */
    public function actualizar(): void {
        header('Content-Type: application/json; charset=utf-8');
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No autorizado.'], 401);
        }

        $idCamion = filter_var($_POST['id_camion'] ?? null, FILTER_VALIDATE_INT);
        $placa = strtoupper(trim((string) ($_POST['placa'] ?? '')));
        $placaCaja = strtoupper(trim((string) ($_POST['placa_caja'] ?? '')));
        $operadorEmpresa = trim((string) ($_POST['operador_empresa'] ?? ''));
        $marca = trim((string) ($_POST['marca'] ?? ''));

        if ($idCamion === false || $idCamion === null || $idCamion < 1) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No se pudo identificar el camión.'], 422);
        }

        $camion = $this->micamionmodel->obtenerPorId((int) $idCamion);
        if (!$camion) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No se encontró el camión.'], 404);
        }

        if (
            !preg_match('/^\d{2}-[A-Z]{2}-\d[A-Z]$/', $placa)
            || ($placaCaja !== '' && !preg_match('/^(?:\d{3}-[A-Z]{2}-\d|\d{2}-[A-Z]{2}-\d[A-Z])$/', $placaCaja))
            || mb_strlen($operadorEmpresa, 'UTF-8') > 150
            || mb_strlen($marca, 'UTF-8') > 80
        ) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'Verifica las placas y que el operador o la marca no superen su longitud permitida.',
            ], 422);
        }

        $actualizacionMovimiento = null;
        $camionEsBoleto = ($camion['tipo_camion'] ?? '') === 'boleto';
        $camposEntradaEnviados = array_key_exists('fecha_entrada', $_POST)
            || array_key_exists('hora_entrada', $_POST);

        if ($camposEntradaEnviados && !$camionEsBoleto) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'Los movimientos diarios solo se pueden editar para camiones tipo Boleto.',
            ], 422);
        }

        if ($camionEsBoleto && $camposEntradaEnviados) {
            $folioPublicado = filter_var($_POST['boleto_folio'] ?? null, FILTER_VALIDATE_INT);
            $folioActual = !empty($camion['boleto_folio']) ? (int) $camion['boleto_folio'] : null;
            $fechaEntrada = trim((string) ($_POST['fecha_entrada'] ?? ''));
            $horaEntrada = trim((string) ($_POST['hora_entrada'] ?? ''));

            if (
                $folioPublicado === false
                || $folioPublicado < 0
                || ($folioPublicado > 0 ? (int) $folioPublicado : null) !== $folioActual
            ) {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'El boleto asociado cambió. Actualiza la página e inténtalo nuevamente.',
                ], 409);
            }

            if (($camion['boleto_estado'] ?? null) === 'COBRADO') {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'No se pueden cambiar las fechas de un boleto ya cobrado.',
                ], 409);
            }

            if (($fechaEntrada === '') !== ($horaEntrada === '')) {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'Indica tanto la fecha como la hora de entrada, o deja ambos campos vacíos.',
                ], 422);
            }

            if (($camion['boleto_estado'] ?? null) === 'ACTIVO' && $fechaEntrada === '') {
                $this->responderJson([
                    'exito' => false,
                    'mensaje' => 'El boleto activo debe conservar una fecha y hora de entrada.',
                ], 422);
            }

            if ($fechaEntrada !== '') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrada)) {
                    $this->responderJson([
                        'exito' => false,
                        'mensaje' => 'La fecha de entrada no es válida.',
                    ], 422);
                }

                [$anio, $mes, $dia] = array_map('intval', explode('-', $fechaEntrada));
                if (
                    !checkdate($mes, $dia, $anio)
                    || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horaEntrada)
                ) {
                    $this->responderJson([
                        'exito' => false,
                        'mensaje' => 'La fecha o la hora de entrada no son válidas.',
                    ], 422);
                }
            }

            $actualizacionMovimiento = [
                'folio' => $folioActual,
                'fecha_entrada' => $fechaEntrada !== '' ? $fechaEntrada : null,
                'hora_entrada' => $horaEntrada !== '' ? $horaEntrada : null,
            ];
        }

        try {
            $actualizado = $this->micamionmodel->actualizar(
                (int) $idCamion,
                $placa,
                $placaCaja !== '' ? $placaCaja : null,
                $operadorEmpresa,
                $marca,
                $actualizacionMovimiento
            );
        } catch (DomainException $e) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => $e->getMessage(),
            ], 409);
        } catch (PDOException $e) {
            logger('No se pudo actualizar un camión.', [
                'usuario_id' => (int) $id_usuario,
                'id_camion' => (int) $idCamion,
                'error' => $e->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible guardar los cambios. Revisa los datos e inténtalo nuevamente.',
            ], 500);
        }

        if (!$actualizado) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible guardar los cambios.'], 500);
        }

        logger('Actualización de camión.', [
            'usuario_id' => (int) $id_usuario,
            'id_camion' => (int) $idCamion,
            'boleto_folio' => $actualizacionMovimiento['folio'] ?? null,
            'fecha_entrada' => $actualizacionMovimiento['fecha_entrada'] ?? null,
            'hora_entrada' => $actualizacionMovimiento['hora_entrada'] ?? null,
        ]);
        $this->responderJson(['exito' => true, 'mensaje' => 'Camión actualizado correctamente.']);
    }

    public function guardarFoto(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
        $idCamion = filter_var($_POST['id_camion'] ?? null, FILTER_VALIDATE_INT);
        if ($usuarioId < 1) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Inicia sesión para guardar una imagen.'], 401);
        }
        if ($idCamion === false || $idCamion === null || $idCamion < 1) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No se pudo identificar el camión.'], 422);
        }

        $camion = $this->micamionmodel->obtenerPorId((int) $idCamion);
        if (!$camion) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No se encontró el camión.'], 404);
        }
        if (!$this->micamionmodel->tieneColumnaFoto()) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'La base aún no tiene habilitado el campo de imagen. Aplica la migración SQL antes de cargar fotos.',
            ], 409);
        }

        $archivo = $_FILES['foto_camion'] ?? null;
        if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Selecciona una imagen del camión.'], 422);
        }
        if (($archivo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible recibir la imagen.'], 422);
        }
        if (($archivo['size'] ?? 0) > 10 * 1024 * 1024) {
            $this->responderJson(['exito' => false, 'mensaje' => 'La imagen no debe superar los 10 MB.'], 413);
        }

        $tiposPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $rutaTemporal = $archivo['tmp_name'] ?? '';
        $tipo = is_string($rutaTemporal) && is_file($rutaTemporal)
            ? (new finfo(FILEINFO_MIME_TYPE))->file($rutaTemporal)
            : false;
        if (!is_string($tipo) || !isset($tiposPermitidos[$tipo])) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'El archivo debe ser una imagen JPG, PNG, GIF o WEBP.',
            ], 422);
        }

        $directorio = dirname(__DIR__) . '/public/assets/uploads/camiones';
        if (!is_dir($directorio) && !mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            logger('No se pudo crear el directorio de fotos de camiones.', [
                'id_camion' => (int) $idCamion,
            ]);
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible preparar el almacenamiento de imágenes.'], 500);
        }

        $nombreArchivo = 'camion_' . (int) $idCamion . '_' . bin2hex(random_bytes(8)) . '.' . $tiposPermitidos[$tipo];
        $rutaArchivo = $directorio . '/' . $nombreArchivo;
        if (!move_uploaded_file($rutaTemporal, $rutaArchivo)) {
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible guardar la imagen en el servidor.'], 500);
        }

        $foto = 'public/assets/uploads/camiones/' . $nombreArchivo;
        try {
            $actualizado = $this->micamionmodel->actualizarFoto((int) $idCamion, $foto);
        } catch (PDOException $e) {
            if (is_file($rutaArchivo) && !unlink($rutaArchivo)) {
                logger('No se pudo retirar una foto temporal de camión.', [
                    'id_camion' => (int) $idCamion,
                ]);
            }
            logger('No se pudo actualizar la foto del camión.', [
                'usuario_id' => $usuarioId,
                'id_camion' => (int) $idCamion,
                'error' => $e->getMessage(),
            ]);
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible guardar la referencia de la imagen.'], 500);
        }

        if (!$actualizado) {
            if (is_file($rutaArchivo) && !unlink($rutaArchivo)) {
                logger('No se pudo retirar una foto temporal de camión.', [
                    'id_camion' => (int) $idCamion,
                ]);
            }
            $this->responderJson(['exito' => false, 'mensaje' => 'No fue posible guardar la imagen del camión.'], 500);
        }

        $this->eliminarFotoGuardada((string) ($camion['foto'] ?? ''), (int) $idCamion);

        logger('Foto de camión actualizada.', [
            'usuario_id' => $usuarioId,
            'id_camion' => (int) $idCamion,
        ]);
        $this->responderJson([
            'exito' => true,
            'mensaje' => 'Imagen del camión guardada correctamente.',
            'foto' => $foto,
        ]);
    }

    private function eliminarFotoGuardada(string $foto, int $idCamion): void
    {
        $prefijoFotos = 'public/assets/uploads/camiones/';
        if (strpos($foto, $prefijoFotos) !== 0) {
            return;
        }

        $nombreArchivo = substr($foto, strlen($prefijoFotos));
        if (
            basename($nombreArchivo) !== $nombreArchivo
            || !preg_match('/^camion_' . $idCamion . '_[a-f0-9]+\.(?:jpg|png|gif|webp)$/', $nombreArchivo)
        ) {
            return;
        }

        $rutaArchivo = dirname(__DIR__) . '/public/assets/uploads/camiones/' . $nombreArchivo;
        if (is_file($rutaArchivo) && !unlink($rutaArchivo)) {
            logger('No se pudo eliminar una foto anterior de camión.', [
                'id_camion' => $idCamion,
            ]);
        }
    }

    public function cambiarEstado(): void {
        $idUsuario = (int) ($_SESSION['usuario_id'] ?? 0);
        $idCamion = filter_var($_POST['id_camion'] ?? null, FILTER_VALIDATE_INT);
        if ($idUsuario < 1 || $idCamion === false || $idCamion === null || $idCamion < 1) {
            $_SESSION['mensaje_camion'] = 'No se pudo identificar el camión para actualizar su acceso.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        $camion = $this->micamionmodel->obtenerPorId((int) $idCamion);
        if (!$camion) {
            $_SESSION['mensaje_camion'] = 'No se encontró el camión para actualizar su acceso.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        if (($camion['tipo_camion'] ?? '') !== 'pensionado') {
            $_SESSION['mensaje_camion'] = 'Las entradas y salidas de camiones con boleto se registran desde Control diario.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        $estadoActual = (string) ($camion['estado'] ?? '');
        if ($estadoActual === 'en_pension') {
            $estadoNuevo = 'fuera_de_pension';
            $mensajeExito = 'Salida registrada; el movimiento ya aparece en Accesos.';
        } elseif (in_array($estadoActual, ['fuera_de_pension', 'registrado'], true)) {
            $estadoNuevo = 'en_pension';
            $mensajeExito = 'Entrada registrada; el movimiento ya aparece en Accesos.';
        } else {
            $_SESSION['mensaje_camion'] = 'Solo se puede registrar movimiento cuando el camión está Dentro, Fuera o Sin entrada aún.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        try {
            if (!$this->micamionmodel->cambiarEstado((int) $idCamion, $estadoNuevo)) {
                $_SESSION['mensaje_camion'] = 'No fue posible actualizar el estado del camión.';
                $_SESSION['tipo_mensaje_camion'] = 'error';
                redirect('index.php?menu=micamion&seccion=visualizar');
            }
        } catch (PDOException $e) {
            logger('No se pudo registrar un movimiento de acceso del camión.', [
                'usuario_id' => $idUsuario,
                'id_camion' => (int) $idCamion,
                'error' => $e->getMessage(),
            ]);
            $_SESSION['mensaje_camion'] = 'No fue posible registrar el movimiento. Inténtalo nuevamente.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        $_SESSION['mensaje_camion'] = $mensajeExito;
        $_SESSION['tipo_mensaje_camion'] = 'success';
        redirect('index.php?menu=micamion&seccion=visualizar');
    }

    /**
     * Elimina un camión
     */
    public function eliminar(): void {
        $id_usuario = $_SESSION['usuario_id'] ?? null;
        if (!$id_usuario) {
            redirect('index.php?menu=login');
        }

        $idCamion = filter_var($_POST['id_camion'] ?? null, FILTER_VALIDATE_INT);
        if ($idCamion === false || $idCamion === null || $idCamion < 1) {
            $_SESSION['mensaje_camion'] = 'No se pudo identificar el camión que deseas eliminar.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        $camion = $this->micamionmodel->obtenerPorId((int) $idCamion);
        if (!$camion) {
            $_SESSION['mensaje_camion'] = 'No se encontró el camión que deseas eliminar.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        try {
            if (!$this->micamionmodel->eliminar((int) $idCamion)) {
                $_SESSION['mensaje_camion'] = 'No se encontró el camión que deseas eliminar.';
                $_SESSION['tipo_mensaje_camion'] = 'error';
                redirect('index.php?menu=micamion&seccion=visualizar');
            }
        } catch (PDOException $e) {
            logger('No se pudo eliminar un camión por registros relacionados.', [
                'usuario_id' => (int) $id_usuario,
                'id_camion' => (int) $idCamion,
                'error' => $e->getMessage(),
            ]);
            $_SESSION['mensaje_camion'] = 'No se puede eliminar este camión porque tiene registros relacionados. Conserva su historial y consulta con la administración.';
            $_SESSION['tipo_mensaje_camion'] = 'error';
            redirect('index.php?menu=micamion&seccion=visualizar');
        }

        $this->eliminarFotoGuardada((string) ($camion['foto'] ?? ''), (int) $idCamion);
        logger('Eliminación de camión.', [
            'usuario_id' => (int) $id_usuario,
            'id_camion' => (int) $idCamion,
        ]);
        $_SESSION['mensaje_camion'] = 'Camión eliminado correctamente.';
        $_SESSION['tipo_mensaje_camion'] = 'success';
        redirect('index.php?menu=micamion&seccion=visualizar');
    }
}
?>
