<?php
require_once 'views/includes/SideBarView.php';
require_once 'views/includes/NavBarView.php';

$pagosPensionados = is_array($pagosPensionados ?? null) ? $pagosPensionados : [];
$historialPagos = is_array($historialPagos ?? null) ? $historialPagos : [];
$resumenPagos = is_array($resumenPagos ?? null) ? $resumenPagos : [];
$pagosTablaDisponible = (bool) ($pagosTablaDisponible ?? false);
$errorPagos = (string) ($errorPagos ?? '');
$pagoMensaje = (string) ($pagoMensaje ?? '');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Pagos de pensionados | Tracto Pensión</title>
    <link rel="stylesheet" href="public/assets/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="public/assets/vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="public/assets/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="public/assets/css/demo_1/style.css?v=sidebar-clean-20261127">
    <link rel="stylesheet" href="public/assets/css/dashboard.css?v=compact-banner-20261202">
    <link rel="stylesheet" href="public/assets/css/pagos.css?v=pagos-historial-20261203">
    <link rel="icon" type="image/png" href="public/assets/images/iconopestaña.png?v=20261121">
</head>
<body class="app-dashboard app-pagos">
    <div class="container-scroller">
        <?= NavBarView(); ?>

        <div class="container-fluid page-body-wrapper">
            <?= SideBarView(); ?>

            <div class="main-panel">
                <main class="content-wrapper">
                    <section class="dashboard-hero pagos-hero">
                        <div class="dashboard-hero-copy">
                            <h1><i class="mdi mdi-cash-multiple" aria-hidden="true"></i> Pagos de pensionados</h1>
                            <p>Registra y consulta los pagos de camiones pensionados.</p>
                        </div>
                        <img src="public/assets/images/Dashboar1.png" alt="" class="dashboard-truck" aria-hidden="true" loading="eager" decoding="async">
                        <?php if ($pagosTablaDisponible): ?>
                            <button
                                type="button"
                                id="abrirModalRegistroPago"
                                class="pagos-register-button"
                                <?= !$pagosPensionados ? 'disabled' : '' ?>
                            >
                                <i class="mdi mdi-plus-circle-outline" aria-hidden="true"></i>
                                Registrar pago
                            </button>
                        <?php endif; ?>
                    </section>

                    <?php if ($errorPagos !== ''): ?>
                        <div class="pagos-alert pagos-alert-error" role="alert">
                            <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                            <span><?= e($errorPagos) ?></span>
                        </div>
                    <?php elseif ($pagoMensaje !== ''): ?>
                        <div class="pagos-alert pagos-alert-success" role="status">
                            <i class="mdi mdi-check-circle-outline" aria-hidden="true"></i>
                            <span><?= e($pagoMensaje) ?></span>
                        </div>
                    <?php endif; ?>

                    <section class="pagos-summary" aria-label="Resumen de pagos de pensionados">
                        <article class="pagos-summary-card">
                            <span class="pagos-summary-icon"><i class="mdi mdi-cash-multiple" aria-hidden="true"></i></span>
                            <div>
                                <span class="pagos-summary-label">Total registrado</span>
                                <strong>$<?= number_format((float) ($resumenPagos['monto_registrado'] ?? 0), 2) ?></strong>
                            </div>
                        </article>
                        <article class="pagos-summary-card">
                            <span class="pagos-summary-icon"><i class="mdi mdi-receipt-text-outline" aria-hidden="true"></i></span>
                            <div>
                                <span class="pagos-summary-label">Pagos registrados</span>
                                <strong><?= number_format((int) ($resumenPagos['pagos_registrados'] ?? 0)) ?></strong>
                            </div>
                        </article>
                        <article class="pagos-summary-card">
                            <span class="pagos-summary-icon overdue"><i class="mdi mdi-calendar-alert" aria-hidden="true"></i></span>
                            <div>
                                <span class="pagos-summary-label">Vencimientos atrasados</span>
                                <strong><?= number_format((int) ($resumenPagos['pagos_vencidos'] ?? 0)) ?></strong>
                            </div>
                        </article>
                        <article class="pagos-summary-card">
                            <span class="pagos-summary-icon"><i class="mdi mdi-truck-check-outline" aria-hidden="true"></i></span>
                            <div>
                                <span class="pagos-summary-label">Camiones pensionados</span>
                                <strong><?= number_format(count($pagosPensionados)) ?></strong>
                            </div>
                        </article>
                    </section>

                    <section class="pagos-history-card">
                        <header class="pagos-history-header">
                            <div>
                                <h2><i class="mdi mdi-history" aria-hidden="true"></i> Historial de pagos</h2>
                                <p>Estado vigente de la cuenta; “Próximo a vencer” se muestra durante los últimos 7 días.</p>
                            </div>
                            <span><?= number_format(count($historialPagos)) ?> registro<?= count($historialPagos) === 1 ? '' : 's' ?></span>
                        </header>

                        <div class="table-responsive">
                            <table class="table pagos-history-table">
                                <thead>
                                    <tr>
                                        <th>Placa</th>
                                        <th>Pensionado</th>
                                        <th>Fecha de pago</th>
                                        <th>Próximo pago vigente</th>
                                        <th>Monto</th>
                                        <th>Método</th>
                                        <th>Referencia</th>
                                        <th>Estado actual</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($historialPagos as $pago): ?>
                                        <?php
                                        $estadoPago = (string) ($pago['estado_actual'] ?? 'al_corriente');
                                        $estadoClases = [
                                            'al_corriente' => 'current',
                                            'proximo_a_vencer' => 'soon',
                                            'atrasado' => 'overdue',
                                            'cancelado' => 'cancelled',
                                        ];
                                        $estadoEtiquetas = [
                                            'al_corriente' => 'Al corriente',
                                            'proximo_a_vencer' => 'Próximo a vencer',
                                            'atrasado' => 'Atrasado',
                                            'cancelado' => 'Cancelado',
                                        ];
                                        $estaCancelado = (string) ($pago['estado_pago'] ?? '') === 'cancelado';
                                        ?>
                                        <tr>
                                            <td><strong><?= e((string) $pago['placa']) ?></strong></td>
                                            <td><?= e((string) $pago['pensionado']) ?></td>
                                            <td><?= e(date('d/m/Y', strtotime((string) $pago['fecha_pago']))) ?></td>
                                            <td>
                                                <?= !empty($pago['proximo_pago_actual'])
                                                    ? e(date('d/m/Y', strtotime((string) $pago['proximo_pago_actual'])))
                                                    : '—' ?>
                                            </td>
                                            <td class="pagos-amount">$<?= number_format((float) $pago['monto'], 2) ?></td>
                                            <td><span class="pagos-method"><?= e(ucfirst((string) $pago['metodo_pago'])) ?></span></td>
                                            <td><?= e((string) ($pago['referencia'] ?? '—') ?: '—') ?></td>
                                            <td>
                                                <span class="pagos-status-badge pagos-status-<?= e($estadoClases[$estadoPago] ?? 'current') ?>">
                                                    <?= e($estadoEtiquetas[$estadoPago] ?? 'Al corriente') ?>
                                                </span>
                                                <?php if ($estaCancelado && !empty($pago['motivo_cancelacion'])): ?>
                                                    <small class="pagos-cancel-reason">
                                                        <?php if (!empty($pago['fecha_cancelacion'])): ?>
                                                            Cancelado el <?= e(date('d/m/Y H:i', strtotime((string) $pago['fecha_cancelacion']))) ?>.
                                                        <?php endif; ?>
                                                        Motivo: <?= e((string) $pago['motivo_cancelacion']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="pagos-row-actions">
                                                    <?php if (!$estaCancelado): ?>
                                                        <button
                                                            type="button"
                                                            class="pagos-action-button pagos-action-edit js-editar-pago"
                                                            data-id-pago="<?= (int) $pago['id_pago'] ?>"
                                                            data-placa="<?= e((string) $pago['placa']) ?>"
                                                            data-pensionado="<?= e((string) $pago['pensionado']) ?>"
                                                            data-monto="<?= e((string) $pago['monto']) ?>"
                                                            data-fecha-pago="<?= e((string) $pago['fecha_pago']) ?>"
                                                            data-metodo-pago="<?= e((string) $pago['metodo_pago']) ?>"
                                                            data-referencia="<?= e((string) ($pago['referencia'] ?? '')) ?>"
                                                            data-observaciones="<?= e((string) ($pago['observaciones'] ?? '')) ?>"
                                                        >
                                                            <i class="mdi mdi-pencil-outline" aria-hidden="true"></i>
                                                            Editar
                                                        </button>
                                                        <button
                                                            type="button"
                                                            class="pagos-action-button pagos-action-cancel js-cancelar-pago"
                                                            data-id-pago="<?= (int) $pago['id_pago'] ?>"
                                                            data-placa="<?= e((string) $pago['placa']) ?>"
                                                            data-fecha-pago="<?= e(date('d/m/Y', strtotime((string) $pago['fecha_pago']))) ?>"
                                                        >
                                                            <i class="mdi mdi-cancel" aria-hidden="true"></i>
                                                            Cancelar
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="pagos-no-actions">Sin acciones</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$historialPagos): ?>
                                        <tr>
                                            <td colspan="9">
                                                <div class="pagos-empty-state">
                                                    <i class="mdi mdi-receipt-text-clock-outline" aria-hidden="true"></i>
                                                    <strong>Aún no hay pagos registrados</strong>
                                                    <span>Los pagos guardados aparecerán aquí.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </main>

                <footer class="footer">
                    <div class="footer-inner-wraper">
                        <span class="text-muted text-left d-block">Copyright © 2025 Tracto Pensión San Leonardo. Todos los derechos reservados.</span>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <?php if ($pagosTablaDisponible && ($pagosPensionados || $historialPagos)): ?>
        <div class="modal fade pagos-modal" id="registrarPagoModal" tabindex="-1" role="dialog" aria-labelledby="registrarPagoLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <span class="pagos-modal-kicker">PENSIÓN MENSUAL</span>
                            <h2 class="modal-title" id="registrarPagoLabel">
                                <i class="mdi mdi-cash-plus" aria-hidden="true"></i>
                                <span id="pagoModalTitulo">Registrar pago</span>
                            </h2>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formPago" method="post" action="index.php?menu=pagos">
                        <?= csrf_input() ?>
                        <input type="hidden" name="accion" id="accionPago" value="guardar">
                        <input type="hidden" name="id_pago" id="pagoIdPago" value="">
                        <div class="modal-body">
                            <div class="pagos-form-message" id="pagosFormMessage" role="alert" hidden></div>
                            <div class="pagos-form-grid">
                                <div class="pagos-form-field pagos-form-field-wide" id="campoCamionPago">
                                    <label for="pagoCamion"><i class="mdi mdi-truck-outline" aria-hidden="true"></i> Camión pensionado <span>*</span></label>
                                    <select id="pagoCamion" name="id_camion" required>
                                        <option value="">Selecciona un camión</option>
                                        <?php foreach ($pagosPensionados as $camion): ?>
                                            <option
                                                value="<?= (int) $camion['id_camion'] ?>"
                                                data-proximo-pago="<?= e((string) ($camion['proximo_pago'] ?? '')) ?>"
                                            >
                                                <?= e((string) $camion['placa']) ?> · <?= e((string) $camion['pensionado']) ?><?= !empty($camion['nom_linea']) ? ' · ' . e((string) $camion['nom_linea']) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="pagos-form-field pagos-form-field-wide" id="camionPagoFijo" hidden>
                                    <label><i class="mdi mdi-truck-outline" aria-hidden="true"></i> Camión pensionado</label>
                                    <p class="pagos-readonly-truck" id="camionPagoFijoTexto"></p>
                                </div>
                                <div class="pagos-form-field">
                                    <label for="pagoMonto"><i class="mdi mdi-currency-usd" aria-hidden="true"></i> Monto recibido <span>*</span></label>
                                    <input id="pagoMonto" name="monto" type="number" min="0.01" max="99999999.99" step="0.01" placeholder="0.00" required>
                                </div>
                                <div class="pagos-form-field">
                                    <label for="pagoFecha"><i class="mdi mdi-calendar-check-outline" aria-hidden="true"></i> Fecha de pago <span>*</span></label>
                                    <input id="pagoFecha" name="fecha_pago" type="date" value="<?= e(date('Y-m-d')) ?>" required>
                                </div>
                                <div class="pagos-form-field">
                                    <label for="pagoMetodo"><i class="mdi mdi-credit-card-outline" aria-hidden="true"></i> Método de pago <span>*</span></label>
                                    <select id="pagoMetodo" name="metodo_pago" required>
                                        <option value="">Selecciona un método</option>
                                        <option value="efectivo">Efectivo</option>
                                        <option value="transferencia">Transferencia</option>
                                        <option value="tarjeta">Tarjeta</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                                <div class="pagos-form-field">
                                    <label for="pagoReferencia"><i class="mdi mdi-pound" aria-hidden="true"></i> Referencia <small>Opcional</small></label>
                                    <input id="pagoReferencia" name="referencia" type="text" maxlength="100" placeholder="Folio o referencia">
                                </div>
                                <div class="pagos-form-field pagos-form-field-wide">
                                    <label for="pagoObservaciones"><i class="mdi mdi-text-box-outline" aria-hidden="true"></i> Observaciones <small>Opcional</small></label>
                                    <textarea id="pagoObservaciones" name="observaciones" maxlength="500" rows="3" placeholder="Agrega una nota si es necesario"></textarea>
                                </div>
                            </div>
                            <p class="pagos-next-payment-hint"><i class="mdi mdi-calendar-sync-outline" aria-hidden="true"></i> Se conserva el calendario mensual: el vencimiento avanza un mes y el pago puede registrarse hasta el siguiente vencimiento. Si se paga justo ese día, el siguiente periodo también queda cubierto.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="pagos-cancel-button" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="pagos-submit-button" id="guardarPagoButton">
                                <i class="mdi mdi-check-circle-outline" aria-hidden="true"></i>
                                <span id="guardarPagoLabel">Guardar pago</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($pagosTablaDisponible && $historialPagos): ?>
        <div class="modal fade pagos-modal" id="cancelarPagoModal" tabindex="-1" role="dialog" aria-labelledby="cancelarPagoLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <span class="pagos-modal-kicker">HISTORIAL DE PAGOS</span>
                            <h2 class="modal-title" id="cancelarPagoLabel">
                                <i class="mdi mdi-cancel" aria-hidden="true"></i>
                                <span>Cancelar pago</span>
                            </h2>
                        </div>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="formCancelarPago" method="post" action="index.php?menu=pagos">
                        <?= csrf_input() ?>
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="id_pago" id="cancelarPagoId" value="">
                        <div class="modal-body">
                            <div class="pagos-cancel-warning">
                                <i class="mdi mdi-information-outline" aria-hidden="true"></i>
                                <span id="cancelarPagoResumen">El pago no se eliminará; quedará marcado como cancelado en el historial.</span>
                            </div>
                            <div class="pagos-form-message" id="cancelarPagoMessage" role="alert" hidden></div>
                            <div class="pagos-form-field">
                                <label for="motivoCancelacion"><i class="mdi mdi-text-box-outline" aria-hidden="true"></i> Motivo de cancelación <span>*</span></label>
                                <textarea id="motivoCancelacion" name="motivo_cancelacion" maxlength="500" rows="4" required placeholder="Describe por qué se cancela este pago"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="pagos-cancel-button" data-dismiss="modal">Volver</button>
                            <button type="submit" class="pagos-submit-button pagos-submit-danger" id="confirmarCancelarPago">
                                <i class="mdi mdi-cancel" aria-hidden="true"></i>
                                <span id="cancelarPagoLabelButton">Confirmar cancelación</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script src="public/assets/vendors/js/vendor.bundle.base.js"></script>
    <script src="public/assets/js/off-canvas.js"></script>
    <script src="public/assets/js/hoverable-collapse.js"></script>
    <script src="public/assets/js/misc.js"></script>
    <script>
        const formularioPago = document.getElementById('formPago');
        if (formularioPago) {
            const mensajePago = document.getElementById('pagosFormMessage');
            const botonGuardarPago = document.getElementById('guardarPagoButton');
            const etiquetaGuardarPago = document.getElementById('guardarPagoLabel');
            const accionPago = document.getElementById('accionPago');
            const idPago = document.getElementById('pagoIdPago');
            const selectorCamion = document.getElementById('pagoCamion');
            const campoCamion = document.getElementById('campoCamionPago');
            const camionFijo = document.getElementById('camionPagoFijo');
            const camionFijoTexto = document.getElementById('camionPagoFijoTexto');
            const tituloModalPago = document.getElementById('pagoModalTitulo');
            const botonRegistro = document.getElementById('abrirModalRegistroPago');

            function limpiarMensajePago() {
                mensajePago.hidden = true;
                mensajePago.textContent = '';
            }

            function mostrarModalPago() {
                window.jQuery('#registrarPagoModal').modal('show');
            }

            if (botonRegistro) {
                botonRegistro.addEventListener('click', function() {
                    formularioPago.reset();
                    accionPago.value = 'guardar';
                    idPago.value = '';
                    selectorCamion.disabled = false;
                    campoCamion.hidden = false;
                    camionFijo.hidden = true;
                    tituloModalPago.textContent = 'Registrar pago';
                    etiquetaGuardarPago.textContent = 'Guardar pago';
                    limpiarMensajePago();
                    mostrarModalPago();
                });
            }

            document.querySelectorAll('.js-editar-pago').forEach(function(boton) {
                boton.addEventListener('click', function() {
                    formularioPago.reset();
                    accionPago.value = 'editar';
                    idPago.value = boton.dataset.idPago;
                    selectorCamion.disabled = true;
                    campoCamion.hidden = true;
                    camionFijo.hidden = false;
                    camionFijoTexto.textContent = boton.dataset.placa + ' · ' + boton.dataset.pensionado;
                    document.getElementById('pagoMonto').value = boton.dataset.monto;
                    document.getElementById('pagoFecha').value = boton.dataset.fechaPago;
                    document.getElementById('pagoMetodo').value = boton.dataset.metodoPago;
                    document.getElementById('pagoReferencia').value = boton.dataset.referencia;
                    document.getElementById('pagoObservaciones').value = boton.dataset.observaciones;
                    tituloModalPago.textContent = 'Editar pago';
                    etiquetaGuardarPago.textContent = 'Guardar cambios';
                    limpiarMensajePago();
                    mostrarModalPago();
                });
            });

            formularioPago.addEventListener('submit', async function(event) {
                event.preventDefault();
                limpiarMensajePago();

                if (!formularioPago.reportValidity()) {
                    return;
                }

                botonGuardarPago.disabled = true;
                etiquetaGuardarPago.textContent = 'Guardando…';
                const accion = accionPago.value;

                try {
                    const respuesta = await fetch(formularioPago.action, {
                        method: 'POST',
                        body: new FormData(formularioPago),
                        headers: { 'Accept': 'application/json' }
                    });
                    const resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.exito) {
                        mensajePago.textContent = resultado.mensaje || 'No fue posible registrar el pago.';
                        mensajePago.hidden = false;
                        return;
                    }

                    const aviso = accion === 'editar' ? 'actualizado=1' : 'registrado=1';
                    window.location.href = 'index.php?menu=pagos&' + aviso;
                } catch (error) {
                    mensajePago.textContent = 'No se pudo completar la operación. Verifica tu conexión e inténtalo nuevamente.';
                    mensajePago.hidden = false;
                } finally {
                    botonGuardarPago.disabled = false;
                    etiquetaGuardarPago.textContent = accionPago.value === 'editar'
                        ? 'Guardar cambios'
                        : 'Guardar pago';
                }
            });
        }

        const formularioCancelarPago = document.getElementById('formCancelarPago');
        if (formularioCancelarPago) {
            const mensajeCancelar = document.getElementById('cancelarPagoMessage');
            const botonConfirmarCancelacion = document.getElementById('confirmarCancelarPago');
            const etiquetaCancelar = document.getElementById('cancelarPagoLabelButton');

            document.querySelectorAll('.js-cancelar-pago').forEach(function(boton) {
                boton.addEventListener('click', function() {
                    formularioCancelarPago.reset();
                    document.getElementById('cancelarPagoId').value = boton.dataset.idPago;
                    document.getElementById('cancelarPagoResumen').textContent =
                        'Pago de ' + boton.dataset.placa + ' del ' + boton.dataset.fechaPago
                        + '. El registro se conservará en el historial.';
                    mensajeCancelar.hidden = true;
                    mensajeCancelar.textContent = '';
                    window.jQuery('#cancelarPagoModal').modal('show');
                });
            });

            formularioCancelarPago.addEventListener('submit', async function(event) {
                event.preventDefault();
                mensajeCancelar.hidden = true;
                mensajeCancelar.textContent = '';

                if (!formularioCancelarPago.reportValidity()) {
                    return;
                }

                botonConfirmarCancelacion.disabled = true;
                etiquetaCancelar.textContent = 'Cancelando…';
                try {
                    const respuesta = await fetch(formularioCancelarPago.action, {
                        method: 'POST',
                        body: new FormData(formularioCancelarPago),
                        headers: { 'Accept': 'application/json' }
                    });
                    const resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.exito) {
                        mensajeCancelar.textContent = resultado.mensaje || 'No fue posible cancelar el pago.';
                        mensajeCancelar.hidden = false;
                        return;
                    }

                    window.location.href = 'index.php?menu=pagos&cancelado=1';
                } catch (error) {
                    mensajeCancelar.textContent = 'No se pudo completar la cancelación. Verifica tu conexión e inténtalo nuevamente.';
                    mensajeCancelar.hidden = false;
                } finally {
                    botonConfirmarCancelacion.disabled = false;
                    etiquetaCancelar.textContent = 'Confirmar cancelación';
                }
            });
        }
    </script>
</body>
</html>
