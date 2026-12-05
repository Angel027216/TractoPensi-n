<?php
require_once 'models/PagosModel.php';

class PagosController
{
    private PagosModel $pagosModel;

    public function __construct(PDO $conexion)
    {
        $this->pagosModel = new PagosModel($conexion);
    }

    public function index(): void
    {
        if (empty($_SESSION['usuario_id'])) {
            header('Location: ?menu=login');
            exit;
        }

        $pagosPensionados = $this->pagosModel->listarPensionados();
        $historialPagos = $this->pagosModel->obtenerHistorial();
        $resumenPagos = $this->pagosModel->obtenerResumen();
        $pagosTablaDisponible = true;
        $pagoMensaje = '';
        if (($_GET['registrado'] ?? '') === '1') {
            $pagoMensaje = 'El pago de pensión se registró correctamente.';
        } elseif (($_GET['actualizado'] ?? '') === '1') {
            $pagoMensaje = 'El registro de pago se actualizó correctamente.';
        } elseif (($_GET['cancelado'] ?? '') === '1') {
            $pagoMensaje = 'El pago se canceló y permanece en el historial.';
        }

        include 'views/PagosView.php';
    }

    public function guardar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $usuarioId = $this->usuarioActualId();
        $datos = $this->validarCamposPago(true);

        try {
            $idPago = $this->pagosModel->registrarPago(
                (int) $datos['id_camion'],
                $usuarioId,
                $datos['monto'],
                $datos['fecha_pago'],
                $datos['metodo_pago'],
                $datos['referencia'],
                $datos['observaciones']
            );
        } catch (DomainException $error) {
            $this->responderJson(['exito' => false, 'mensaje' => $error->getMessage()], 422);
        } catch (PDOException $error) {
            logger('No fue posible registrar un pago de pensión.', [
                'usuario_id' => $usuarioId,
                'id_camion' => (int) $datos['id_camion'],
                'error' => $error->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible guardar el pago. Revisa la conexión e inténtalo nuevamente.',
            ], 500);
        } catch (RuntimeException $error) {
            logger('No fue posible calcular el siguiente pago de pensión.', [
                'usuario_id' => $usuarioId,
                'id_camion' => (int) $datos['id_camion'],
                'error' => $error->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible calcular el próximo vencimiento. Verifica la fecha de pago del camión.',
            ], 500);
        }

        logger('Pago de camión pensionado registrado.', [
            'usuario_id' => $usuarioId,
            'id_camion' => (int) $datos['id_camion'],
            'id_pago' => $idPago,
        ]);
        $this->responderJson([
            'exito' => true,
            'mensaje' => 'Pago de pensión registrado correctamente.',
            'id_pago' => $idPago,
        ]);
    }

    public function editar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $usuarioId = $this->usuarioActualId();
        $idPago = $this->idPagoSolicitado();
        $datos = $this->validarCamposPago(false);

        try {
            $this->pagosModel->actualizarPago(
                $idPago,
                $datos['monto'],
                $datos['fecha_pago'],
                $datos['metodo_pago'],
                $datos['referencia'],
                $datos['observaciones']
            );
        } catch (DomainException $error) {
            $this->responderJson(['exito' => false, 'mensaje' => $error->getMessage()], 422);
        } catch (PDOException $error) {
            logger('No fue posible editar un pago de pensión.', [
                'usuario_id' => $usuarioId,
                'id_pago' => $idPago,
                'error' => $error->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible actualizar el pago. Revisa la conexión e inténtalo nuevamente.',
            ], 500);
        } catch (RuntimeException $error) {
            logger('No fue posible recalcular un pago de pensión editado.', [
                'usuario_id' => $usuarioId,
                'id_pago' => $idPago,
                'error' => $error->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible recalcular el próximo vencimiento. Verifica la fecha de pago.',
            ], 500);
        }

        logger('Pago de camión pensionado editado.', [
            'usuario_id' => $usuarioId,
            'id_pago' => $idPago,
        ]);
        $this->responderJson([
            'exito' => true,
            'mensaje' => 'El pago se actualizó correctamente.',
        ]);
    }

    public function cancelar(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $usuarioId = $this->usuarioActualId();
        $idPago = $this->idPagoSolicitado();
        $motivo = trim((string) ($_POST['motivo_cancelacion'] ?? ''));

        if ($motivo === '') {
            $this->responderJson(['exito' => false, 'mensaje' => 'Escribe el motivo de la cancelación.'], 422);
        }
        if (mb_strlen($motivo, 'UTF-8') > 500) {
            $this->responderJson(['exito' => false, 'mensaje' => 'El motivo debe tener hasta 500 caracteres.'], 422);
        }

        try {
            $revirtioVencimiento = $this->pagosModel->cancelarPago(
                $idPago,
                $usuarioId,
                $motivo
            );
        } catch (DomainException $error) {
            $this->responderJson(['exito' => false, 'mensaje' => $error->getMessage()], 422);
        } catch (PDOException $error) {
            logger('No fue posible cancelar un pago de pensión.', [
                'usuario_id' => $usuarioId,
                'id_pago' => $idPago,
                'error' => $error->getMessage(),
            ]);
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'No fue posible cancelar el pago. Revisa la conexión e inténtalo nuevamente.',
            ], 500);
        }

        logger('Pago de camión pensionado cancelado.', [
            'usuario_id' => $usuarioId,
            'id_pago' => $idPago,
            'vencimiento_revertido' => $revirtioVencimiento,
        ]);
        $this->responderJson([
            'exito' => true,
            'mensaje' => $revirtioVencimiento
                ? 'El pago se canceló y se restauró el vencimiento anterior.'
                : 'El pago se canceló; el vencimiento actual se conserva porque hay pagos posteriores.',
        ]);
    }

    private function validarCamposPago(bool $requiereCamion): array
    {
        $idCamion = filter_var(
            $_POST['id_camion'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $montoIngresado = trim((string) ($_POST['monto'] ?? ''));
        $fechaPago = trim((string) ($_POST['fecha_pago'] ?? ''));
        $metodoPago = trim((string) ($_POST['metodo_pago'] ?? ''));
        $referencia = trim((string) ($_POST['referencia'] ?? ''));
        $observaciones = trim((string) ($_POST['observaciones'] ?? ''));

        if ($requiereCamion && ($idCamion === false || $idCamion === null)) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Selecciona un camión pensionado.'], 422);
        }
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $montoIngresado) || (float) $montoIngresado <= 0) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Captura un monto mayor a cero, con hasta dos decimales.'], 422);
        }
        if (!$this->fechaValida($fechaPago)) {
            $this->responderJson(['exito' => false, 'mensaje' => 'La fecha del pago no es válida.'], 422);
        }
        if ($fechaPago > date('Y-m-d')) {
            $this->responderJson(['exito' => false, 'mensaje' => 'La fecha del pago no puede ser futura.'], 422);
        }
        if (!in_array($metodoPago, ['efectivo', 'transferencia', 'tarjeta', 'otro'], true)) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Selecciona un método de pago válido.'], 422);
        }
        if (mb_strlen($referencia, 'UTF-8') > 100 || mb_strlen($observaciones, 'UTF-8') > 500) {
            $this->responderJson([
                'exito' => false,
                'mensaje' => 'La referencia debe tener hasta 100 caracteres y las observaciones hasta 500.',
            ], 422);
        }

        return [
            'id_camion' => $idCamion === false || $idCamion === null ? null : (int) $idCamion,
            'monto' => number_format((float) $montoIngresado, 2, '.', ''),
            'fecha_pago' => $fechaPago,
            'metodo_pago' => $metodoPago,
            'referencia' => $referencia !== '' ? $referencia : null,
            'observaciones' => $observaciones !== '' ? $observaciones : null,
        ];
    }

    private function usuarioActualId(): int
    {
        $usuarioId = filter_var(
            $_SESSION['usuario_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($usuarioId === false || $usuarioId === null) {
            $this->responderJson(['exito' => false, 'mensaje' => 'Inicia sesión para administrar pagos.'], 401);
        }

        return (int) $usuarioId;
    }

    private function idPagoSolicitado(): int
    {
        $idPago = filter_var(
            $_POST['id_pago'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($idPago === false || $idPago === null) {
            $this->responderJson(['exito' => false, 'mensaje' => 'El registro de pago no es válido.'], 422);
        }

        return (int) $idPago;
    }

    private function fechaValida(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }

        [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));

        return checkdate($mes, $dia, $anio);
    }

    private function responderJson(array $respuesta, int $codigoHttp = 200): void
    {
        http_response_code($codigoHttp);
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
