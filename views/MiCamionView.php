<?php 
require_once 'views/includes/SideBarView.php'; 
require_once 'views/includes/NavBarView.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Camiones | Tracto Pensión</title>

    <!-- plugins:css -->
    <link rel="stylesheet" href="public/assets/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="public/assets/vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="public/assets/vendors/css/vendor.bundle.base.css">

    <!-- Plugin css -->
    <link rel="stylesheet" href="public/assets/vendors/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="public/assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css">

    <!-- Layout styles -->
    <link rel="stylesheet" href="public/assets/css/demo_1/style.css?v=sidebar-clean-20261127">
    <link rel="stylesheet" href="public/assets/css/dashboard.css?v=compact-banner-20261202">
    <link rel="stylesheet" href="public/assets/css/camiones.css?v=camion-foto-20261203-2">
    <link rel="icon" type="image/png" href="public/assets/images/iconopestaña.png?v=20261121" />
</head>

<body class="app-dashboard app-camiones">

<div class="container-scroller">

    <!-- Navbar -->
    <?=NavBarView(); ?>

    <div class="container-fluid page-body-wrapper">

        <!-- Sidebar -->
        <?=SideBarView(); ?>

        <!-- Main -->
        <div class="main-panel">

            <div class="content-wrapper">

                <section class="dashboard-hero camiones-hero">
                    <div class="dashboard-hero-copy">
                        <h1>Camiones</h1>
                        <p>Consulta las unidades y su estado operativo.</p>
                    </div>
                    <img src="public/assets/images/Dashboar1.png" alt="" class="dashboard-truck" aria-hidden="true" loading="eager" decoding="async">
                </section>

                <?php if ($mensajeCamion !== ''): ?>
                    <div class="camiones-alert <?= $tipoMensajeCamion === 'error' ? 'error' : '' ?>" role="<?= $tipoMensajeCamion === 'error' ? 'alert' : 'status' ?>">
                        <i class="mdi <?= $tipoMensajeCamion === 'error' ? 'mdi-alert-circle' : 'mdi-check-circle' ?>"></i>
                        <?= e($mensajeCamion) ?>
                    </div>
                <?php endif; ?>

                <?php if ($camiones): ?>
                    <nav class="camiones-toolbar" aria-label="Filtros de camiones">
                        <div class="camiones-filters">
                            <label class="camiones-search">
                                <i class="mdi mdi-magnify"></i>
                                <input type="search" id="camionesSearch" placeholder="Buscar por placa u operador..." aria-label="Buscar camiones">
                            </label>
                            <label class="camiones-status-filter">
                                <i class="mdi mdi-filter-variant"></i>
                                <select id="camionesStatusFilter" aria-label="Filtrar por estado">
                                    <option value="">Todos los estados</option>
                                    <option value="en_pension">Dentro</option>
                                    <option value="fuera_de_pension">Fuera</option>
                                    <option value="registrado">Sin entrada aún</option>
                                    <option value="mantenimiento">Mantenimiento</option>
                                </select>
                            </label>
                            <label class="camiones-type-filter">
                                <i class="mdi mdi-truck-fast"></i>
                                <select id="camionesTypeFilter" aria-label="Filtrar por tipo de camión">
                                    <option value="">Todos los tipos</option>
                                    <option value="pensionado">Pensionado</option>
                                    <option value="boleto">Boleto</option>
                                </select>
                            </label>
                        </div>
                    </nav>
                <?php endif; ?>

                <?php if (($accion ?? '') === 'editar'): ?>
                <?php
                    $camionEsBoleto = ($camion['tipo_camion'] ?? '') === 'boleto';
                    $folioBoletoEditar = !empty($camion['boleto_folio']) ? (int) $camion['boleto_folio'] : 0;
                    $boletoFechaBloqueada = $folioBoletoEditar > 0
                        && ($camion['boleto_estado'] ?? '') === 'COBRADO';
                    $entradaBoletoEditar = (string) ($camion['boleto_fecha_entrada'] ?? '');
                    $salidaBoletoEditar = (string) ($camion['boleto_fecha_salida'] ?? '');
                    $fechaEntradaEditar = $entradaBoletoEditar !== ''
                        ? substr($entradaBoletoEditar, 0, 10)
                        : (string) ($camion['fecha_entrada'] ?? '');
                    $horaEntradaEditar = $entradaBoletoEditar !== ''
                        ? substr($entradaBoletoEditar, 11, 5)
                        : substr((string) ($camion['hora_entrada'] ?? ''), 0, 5);
                    $fechaSalidaEditar = $salidaBoletoEditar !== ''
                        ? substr($salidaBoletoEditar, 0, 10)
                        : '';
                    $horaSalidaEditar = $salidaBoletoEditar !== ''
                        ? substr($salidaBoletoEditar, 11, 5)
                        : '';
                ?>
                <section class="camiones-card camiones-form-card">
                    <header class="camiones-card-header">
                        <div>
                            <h2><i class="mdi mdi-pencil-outline"></i> Editar camión</h2>
                            <p>Actualiza la identificación y, cuando corresponda, la fecha y hora de entrada.</p>
                        </div>
                    </header>
                    <div class="camiones-card-body">
                        <form method="post" action="index.php?menu=micamion" id="formEditarCamion">
                            <?= csrf_input(); ?>
                            <input type="hidden" name="accion" value="actualizar">
                            <input type="hidden" name="id_camion" value="<?= (int) $camion['id_camion'] ?>">
                            <div class="camiones-form-grid">
                                <div class="camiones-field">
                                    <label for="editarPlaca">Placa del tracto</label>
                                    <input id="editarPlaca" type="text" name="placa" class="form-control text-uppercase" value="<?= e((string) $camion['placa']) ?>" pattern="[0-9]{2}-[A-Za-z]{2}-[0-9][A-Za-z]" title="Formato: 00-AA-0A" maxlength="8" required>
                                </div>
                                <div class="camiones-field">
                                    <label for="editarPlacaCaja">Placa de caja</label>
                                    <input id="editarPlacaCaja" type="text" name="placa_caja" class="form-control text-uppercase" value="<?= e((string) ($camion['placa_caja'] ?? '')) ?>" pattern="(?:[0-9]{3}-[A-Za-z]{2}-[0-9]|[0-9]{2}-[A-Za-z]{2}-[0-9][A-Za-z])?" title="Formato: 000-AA-0 o 00-AA-0A" maxlength="9">
                                </div>
                                <div class="camiones-field">
                                    <label for="editarOperador">Operador / Empresa</label>
                                    <input id="editarOperador" type="text" name="operador_empresa" class="form-control" value="<?= e((string) ($camion['operador_empresa'] ?? '')) ?>" maxlength="150">
                                </div>
                                <div class="camiones-field">
                                    <label for="editarMarca">Marca</label>
                                    <input id="editarMarca" type="text" name="marca" class="form-control" value="<?= e((string) ($camion['marca'] ?? '')) ?>" maxlength="80">
                                </div>
                                <?php if ($camionEsBoleto): ?>
                                    <input type="hidden" name="boleto_folio" value="<?= $folioBoletoEditar ?>">
                                    <div class="camiones-field">
                                        <label for="editarFechaEntrada">Fecha de entrada</label>
                                        <input id="editarFechaEntrada" type="date" name="fecha_entrada" class="form-control" value="<?= e($fechaEntradaEditar) ?>" <?= $boletoFechaBloqueada ? 'disabled' : '' ?> <?= $folioBoletoEditar > 0 && !$boletoFechaBloqueada ? 'required' : '' ?>>
                                    </div>
                                    <div class="camiones-field">
                                        <label for="editarHoraEntrada">Hora de entrada</label>
                                        <input id="editarHoraEntrada" type="time" name="hora_entrada" class="form-control" value="<?= e($horaEntradaEditar) ?>" <?= $boletoFechaBloqueada ? 'disabled' : '' ?> <?= $folioBoletoEditar > 0 && !$boletoFechaBloqueada ? 'required' : '' ?>>
                                    </div>
                                    <?php if ($salidaBoletoEditar !== ''): ?>
                                        <div class="camiones-field">
                                            <label for="editarFechaSalida">Fecha de salida</label>
                                            <input id="editarFechaSalida" type="date" class="form-control" value="<?= e($fechaSalidaEditar) ?>" disabled>
                                        </div>
                                        <div class="camiones-field">
                                            <label for="editarHoraSalida">Hora de salida</label>
                                            <input id="editarHoraSalida" type="time" class="form-control" value="<?= e($horaSalidaEditar) ?>" disabled>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($boletoFechaBloqueada): ?>
                                        <p class="camiones-form-note" role="note">Este boleto ya fue cobrado. La entrada y la salida se muestran bloqueadas para proteger el importe registrado.</p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="camiones-form-actions">
                                <button type="submit" class="camiones-primary-button"><i class="mdi mdi-content-save"></i> Guardar cambios</button>
                                <a class="camiones-secondary-button" href="index.php?menu=micamion&amp;seccion=visualizar">Cancelar</a>
                            </div>
                        </form>
                    </div>
                </section>

                <?php else: ?>
                <section class="camiones-card">
                    <header class="camiones-table-header">
                        <div>
                            <h2><i class="mdi mdi-truck"></i> Camiones registrados</h2>
                            <span>Total: <?= count($camiones) ?> camiones</span>
                        </div>
                    </header>
                    <?php if ($camiones): ?>
                        <div class="camiones-table-wrap">
                            <table class="camiones-table" id="camionesTable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Placa</th>
                                        <th>Operador / Empresa</th>
                                        <th>Tipo</th>
                                        <th>Entrada</th>
                                        <th>Salida</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($camiones as $indiceCamion => $camionRegistrado):
                                        $estadoCamion = strtolower((string) $camionRegistrado['estado']);
                                        $etiquetasEstado = [
                                            'en_pension' => 'Dentro',
                                            'fuera_de_pension' => 'Fuera',
                                            'registrado' => 'Sin entrada aún',
                                        ];
                                        $nombreEstado = $etiquetasEstado[$estadoCamion]
                                            ?? etiqueta_estado_camion((string) $camionRegistrado['estado']);
                                        $claseEstado = $estadoCamion === 'en_pension'
                                            ? 'success'
                                            : ($estadoCamion === 'mantenimiento' ? 'warning' : 'info');
                                        $tipoCamion = ($camionRegistrado['tipo_camion'] ?? '') === 'pensionado'
                                            ? 'pensionado'
                                            : 'boleto';
                                        $nombreTipoCamion = $tipoCamion === 'pensionado' ? 'Pensionado' : 'Boleto';
                                        $fechaEntradaCamionValor = $tipoCamion === 'boleto'
                                            && !empty($camionRegistrado['boleto_fecha_entrada'])
                                            ? (string) $camionRegistrado['boleto_fecha_entrada']
                                            : trim(
                                                (string) ($camionRegistrado['fecha_entrada'] ?? '')
                                                . ' '
                                                . (string) ($camionRegistrado['hora_entrada'] ?? '')
                                            );
                                        $fechaEntradaCamionTimestamp = $fechaEntradaCamionValor !== ''
                                            ? strtotime($fechaEntradaCamionValor)
                                            : false;
                                        $fechaEntradaCamion = $fechaEntradaCamionTimestamp !== false
                                            ? date('d/m/Y H:i', $fechaEntradaCamionTimestamp)
                                            : '';
                                        $fechaSalidaCamionTimestamp = $tipoCamion === 'boleto'
                                            && !empty($camionRegistrado['boleto_fecha_salida'])
                                            ? strtotime((string) $camionRegistrado['boleto_fecha_salida'])
                                            : false;
                                        $fechaSalidaCamion = $fechaSalidaCamionTimestamp !== false
                                            ? date('d/m/Y H:i', $fechaSalidaCamionTimestamp)
                                            : '';
                                    ?>
                                        <tr
                                            id="camion-<?= (int) $camionRegistrado['id_camion'] ?>"
                                            data-camion-row
                                            data-estado="<?= e($estadoCamion) ?>"
                                            data-tipo="<?= e($tipoCamion) ?>"
                                            <?= $idCamionRegistrado === (int) $camionRegistrado['id_camion'] ? 'class="camion-highlight"' : '' ?>
                                        >
                                            <td><?= $indiceCamion + 1 ?></td>
                                            <td><strong><?= e((string) $camionRegistrado['placa']) ?></strong></td>
                                            <td><?= e((string) ($camionRegistrado['operador_empresa'] ?? '—')) ?></td>
                                            <td><span class="camiones-type <?= e($tipoCamion) ?>"><?= e($nombreTipoCamion) ?></span></td>
                                            <td><?= $tipoCamion === 'pensionado' ? '' : e($fechaEntradaCamion !== '' ? $fechaEntradaCamion : '—') ?></td>
                                            <td><?= $tipoCamion === 'pensionado' ? '' : e($fechaSalidaCamion !== '' ? $fechaSalidaCamion : '—') ?></td>
                                            <td>
                                                <?php if ($tipoCamion !== 'pensionado'): ?>
                                                    <span class="camiones-status <?= e($claseEstado) ?>"><?= e($nombreEstado) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="camiones-row-actions">
                                                <button
                                                    type="button"
                                                    class="camiones-view-button"
                                                    data-view-camion
                                                    data-id-camion="<?= (int) $camionRegistrado['id_camion'] ?>"
                                                    data-placa="<?= e((string) ($camionRegistrado['placa'] ?? '')) ?>"
                                                    data-caja="<?= e((string) ($camionRegistrado['placa_caja'] ?? '')) ?>"
                                                    data-operador="<?= e((string) ($camionRegistrado['operador_empresa'] ?? '')) ?>"
                                                    data-marca="<?= e((string) ($camionRegistrado['marca'] ?? '')) ?>"
                                                    data-linea="<?= e((string) ($camionRegistrado['nom_linea'] ?? '')) ?>"
                                                    data-tipo="<?= e($nombreTipoCamion) ?>"
                                                    data-estado="<?= e($nombreEstado) ?>"
                                                    data-entrada="<?= e($fechaEntradaCamion !== '' ? $fechaEntradaCamion : '—') ?>"
                                                    data-salida="<?= e($fechaSalidaCamion !== '' ? $fechaSalidaCamion : '—') ?>"
                                                    data-foto="<?= e((string) ($camionRegistrado['foto'] ?? '')) ?>"
                                                ><i class="mdi mdi-eye-outline" aria-hidden="true"></i> Ver</button>
                                                <a class="camiones-edit-button" href="index.php?menu=micamion&amp;seccion=editar&amp;id=<?= (int) $camionRegistrado['id_camion'] ?>">
                                                    <i class="mdi mdi-pencil-outline" aria-hidden="true"></i> Editar
                                                </a>
                                                <form method="post" action="index.php?menu=micamion&amp;seccion=visualizar" class="camiones-delete-form" data-placa="<?= e((string) $camionRegistrado['placa']) ?>">
                                                    <?= csrf_input() ?>
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id_camion" value="<?= (int) $camionRegistrado['id_camion'] ?>">
                                                    <button type="submit" class="camiones-delete-button" aria-label="Eliminar camión con placa <?= e((string) $camionRegistrado['placa']) ?>">
                                                        <i class="mdi mdi-delete-outline" aria-hidden="true"></i>
                                                        Eliminar
                                                    </button>
                                                </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="camiones-empty-filter" id="camionesEmptyFilter" hidden>No hay camiones que coincidan con la búsqueda.</div>
                        </div>
                        <footer class="camiones-table-footer">
                            <span id="camionesSummary" aria-live="polite"></span>
                            <nav class="camiones-pagination" id="camionesPagination" aria-label="Paginación de camiones"></nav>
                        </footer>
                    <?php else: ?>
                        <div class="camiones-empty-state">
                            <i class="mdi mdi-truck"></i>
                            <strong>Todavía no hay camiones registrados</strong>
                            <span>Las unidades registradas aparecerán aquí.</span>
                        </div>
                    <?php endif; ?>
                </section>
                <?php if ($camiones): ?>
                    <div class="camiones-modal" id="camionesViewModal" hidden>
                        <section class="camiones-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="camionesViewTitle" tabindex="-1">
                            <header>
                                <div>
                                    <span class="camiones-modal-icon"><i class="mdi mdi-truck"></i></span>
                                    <div>
                                        <h2 id="camionesViewTitle">Detalle del camión</h2>
                                        <p>Información registrada de la unidad</p>
                                    </div>
                                </div>
                                <button type="button" class="camiones-modal-close" data-close-camion-view aria-label="Cerrar detalle"><i class="mdi mdi-close"></i></button>
                            </header>
                            <div class="camiones-photo-section">
                                <button
                                    type="button"
                                    class="camiones-photo-toggle"
                                    id="camionesPhotoToggle"
                                    aria-expanded="false"
                                    aria-controls="camionesPhotoContent"
                                >
                                    <span><i class="mdi mdi-camera-outline" aria-hidden="true"></i> Imagen del camión (opcional)</span>
                                    <i class="mdi mdi-chevron-down" data-photo-toggle-icon aria-hidden="true"></i>
                                </button>
                                <div class="camiones-photo-content" id="camionesPhotoContent" hidden>
                                    <div class="camiones-photo-frame">
                                        <img id="camionesViewPhoto" alt="Foto del camión seleccionado" hidden>
                                        <div class="camiones-photo-empty" id="camionesPhotoEmpty">
                                            <i class="mdi mdi-camera-outline" aria-hidden="true"></i>
                                            <strong>Sin imagen del camión</strong>
                                            <span>La imagen es opcional; puedes agregarla aquí.</span>
                                        </div>
                                    </div>
                                    <form class="camiones-photo-form" id="camionesPhotoForm" method="post" action="index.php?menu=micamion" enctype="multipart/form-data">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="accion" value="guardar_foto">
                                        <input type="hidden" name="id_camion" id="camionesPhotoTruckId">
                                        <label for="camionesPhotoInput">Selecciona una imagen</label>
                                        <div class="camiones-photo-controls">
                                            <input type="file" id="camionesPhotoInput" name="foto_camion" accept="image/jpeg,image/png,image/gif,image/webp" required>
                                            <button type="submit" class="camiones-photo-submit"><i class="mdi mdi-upload"></i> Guardar imagen</button>
                                        </div>
                                        <small>JPG, PNG, GIF o WEBP; hasta 10 MB.</small>
                                        <p class="camiones-photo-message" id="camionesPhotoMessage" role="status" aria-live="polite"></p>
                                    </form>
                                </div>
                            </div>
                            <dl class="camiones-modal-details">
                                <div><dt>Placa del tracto</dt><dd data-detail="placa">—</dd></div>
                                <div><dt>Placa de caja</dt><dd data-detail="caja">—</dd></div>
                                <div><dt>Operador / Empresa</dt><dd data-detail="operador">—</dd></div>
                                <div><dt>Marca</dt><dd data-detail="marca">—</dd></div>
                                <div><dt>Línea</dt><dd data-detail="linea">—</dd></div>
                                <div><dt>Tipo</dt><dd data-detail="tipo">—</dd></div>
                                <div><dt>Estado</dt><dd data-detail="estado">—</dd></div>
                                <div><dt>Entrada</dt><dd data-detail="entrada">—</dd></div>
                                <div><dt>Salida</dt><dd data-detail="salida">—</dd></div>
                            </dl>
                            <footer>
                                <button type="button" class="camiones-secondary-button" data-close-camion-view>Cerrar</button>
                            </footer>
                        </section>
                    </div>
                <?php endif; ?>
                <?php endif; ?>

<!-- SCRIPT -->
<script>
const formularioEditarCamion = document.getElementById('formEditarCamion');
if (formularioEditarCamion) {
    formularioEditarCamion.addEventListener('submit', async function(event) {
        event.preventDefault();
        const boton = formularioEditarCamion.querySelector('button[type="submit"]');
        boton.disabled = true;

        try {
            const respuesta = await fetch(formularioEditarCamion.action, {
                method: 'POST',
                body: new FormData(formularioEditarCamion),
                headers: { 'Accept': 'application/json' }
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.exito) {
                alert(resultado.mensaje || 'No fue posible guardar los cambios.');
                return;
            }

            window.location.href = 'index.php?menu=micamion&seccion=visualizar';
        } catch (error) {
            alert('No se pudieron guardar los cambios. Verifica tu conexión e inténtalo nuevamente.');
        } finally {
            boton.disabled = false;
        }
    });
}

const modalDetalleCamion = document.getElementById('camionesViewModal');
if (modalDetalleCamion) {
    const formularioFotoCamion = document.getElementById('camionesPhotoForm');
    const inputIdFotoCamion = document.getElementById('camionesPhotoTruckId');
    const inputFotoCamion = document.getElementById('camionesPhotoInput');
    const imagenVistaCamion = document.getElementById('camionesViewPhoto');
    const fotoVaciaCamion = document.getElementById('camionesPhotoEmpty');
    const mensajeFotoCamion = document.getElementById('camionesPhotoMessage');
    const botonAlternarFotoCamion = document.getElementById('camionesPhotoToggle');
    const contenidoFotoCamion = document.getElementById('camionesPhotoContent');
    const iconoAlternarFotoCamion = botonAlternarFotoCamion.querySelector('[data-photo-toggle-icon]');

    const alternarSeccionFotoCamion = function(expandida) {
        contenidoFotoCamion.hidden = !expandida;
        botonAlternarFotoCamion.setAttribute('aria-expanded', expandida ? 'true' : 'false');
        iconoAlternarFotoCamion.classList.toggle('mdi-chevron-down', !expandida);
        iconoAlternarFotoCamion.classList.toggle('mdi-chevron-up', expandida);
    };

    botonAlternarFotoCamion.addEventListener('click', function() {
        alternarSeccionFotoCamion(contenidoFotoCamion.hidden);
    });

    const cerrarDetalleCamion = function() {
        modalDetalleCamion.hidden = true;
        document.body.classList.remove('camiones-modal-open');
    };

    document.querySelectorAll('[data-view-camion]').forEach(function(boton) {
        boton.addEventListener('click', function() {
            ['placa', 'caja', 'operador', 'marca', 'linea', 'tipo', 'estado', 'entrada', 'salida'].forEach(function(campo) {
                const valor = boton.dataset[campo] || '—';
                modalDetalleCamion.querySelector('[data-detail="' + campo + '"]').textContent = valor || '—';
            });
            alternarSeccionFotoCamion(false);
            inputIdFotoCamion.value = boton.dataset.idCamion || '';
            mensajeFotoCamion.textContent = '';
            if (boton.dataset.foto) {
                imagenVistaCamion.src = boton.dataset.foto;
                imagenVistaCamion.hidden = false;
                fotoVaciaCamion.hidden = true;
            } else {
                imagenVistaCamion.removeAttribute('src');
                imagenVistaCamion.hidden = true;
                fotoVaciaCamion.hidden = false;
            }
            modalDetalleCamion.hidden = false;
            document.body.classList.add('camiones-modal-open');
            modalDetalleCamion.querySelector('.camiones-modal-dialog').focus();
        });
    });

    formularioFotoCamion.addEventListener('submit', async function(event) {
        event.preventDefault();
        mensajeFotoCamion.textContent = '';
        const botonGuardarFoto = formularioFotoCamion.querySelector('button[type="submit"]');
        botonGuardarFoto.disabled = true;

        try {
            const respuesta = await fetch(formularioFotoCamion.action, {
                method: 'POST',
                body: new FormData(formularioFotoCamion),
                headers: { 'Accept': 'application/json' }
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.exito) {
                mensajeFotoCamion.textContent = resultado.mensaje || 'No fue posible guardar la imagen.';
                return;
            }

            imagenVistaCamion.src = resultado.foto + '?v=' + Date.now();
            imagenVistaCamion.hidden = false;
            fotoVaciaCamion.hidden = true;
            inputFotoCamion.value = '';
            mensajeFotoCamion.textContent = resultado.mensaje;
            const botonCamion = Array.from(document.querySelectorAll('[data-view-camion]'))
                .find(function(elemento) {
                    return elemento.dataset.idCamion === inputIdFotoCamion.value;
                });
            if (botonCamion) {
                botonCamion.dataset.foto = resultado.foto;
            }
        } catch (error) {
            mensajeFotoCamion.textContent = 'No se pudo completar la carga. Verifica tu conexión e inténtalo nuevamente.';
        } finally {
            botonGuardarFoto.disabled = false;
        }
    });

    modalDetalleCamion.querySelectorAll('[data-close-camion-view]').forEach(function(boton) {
        boton.addEventListener('click', cerrarDetalleCamion);
    });
    modalDetalleCamion.addEventListener('click', function(event) {
        if (event.target === modalDetalleCamion) {
            cerrarDetalleCamion();
        }
    });
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && !modalDetalleCamion.hidden) {
            cerrarDetalleCamion();
        }
    });
}

const camionesTabla = document.getElementById('camionesTable');
if (camionesTabla) {
    camionesTabla.querySelectorAll('.camiones-delete-form').forEach(function(formulario) {
        formulario.addEventListener('submit', function(event) {
            const placaCamion = formulario.dataset.placa || '';
            if (!window.confirm('¿Eliminar el camión con placa ' + placaCamion + '? Esta acción no se puede deshacer.')) {
                event.preventDefault();
            }
        });
    });

    const filasCamiones = Array.from(camionesTabla.querySelectorAll('[data-camion-row]'));
    const busquedaCamiones = document.getElementById('camionesSearch');
    const filtroEstadoCamiones = document.getElementById('camionesStatusFilter');
    const filtroTipoCamiones = document.getElementById('camionesTypeFilter');
    const resumenCamiones = document.getElementById('camionesSummary');
    const paginacionCamiones = document.getElementById('camionesPagination');
    const vacioCamiones = document.getElementById('camionesEmptyFilter');
    const filasPorPagina = 10;
    let paginaCamiones = 1;

    const renderizarCamiones = function() {
        const termino = busquedaCamiones.value.trim().toLocaleLowerCase();
        const estadoSeleccionado = filtroEstadoCamiones.value;
        const tipoSeleccionado = filtroTipoCamiones.value;
        const filasFiltradas = filasCamiones.filter(function(fila) {
            const coincideTexto = fila.textContent.toLocaleLowerCase().includes(termino);
            const coincideEstado = !estadoSeleccionado || fila.dataset.estado === estadoSeleccionado;
            const coincideTipo = !tipoSeleccionado || fila.dataset.tipo === tipoSeleccionado;
            return coincideTexto && coincideEstado && coincideTipo;
        });
        const totalPaginas = Math.max(1, Math.ceil(filasFiltradas.length / filasPorPagina));
        paginaCamiones = Math.min(paginaCamiones, totalPaginas);
        const inicio = (paginaCamiones - 1) * filasPorPagina;
        const fin = Math.min(inicio + filasPorPagina, filasFiltradas.length);

        filasCamiones.forEach(function(fila) {
            fila.hidden = true;
        });
        filasFiltradas.slice(inicio, fin).forEach(function(fila) {
            fila.hidden = false;
        });

        resumenCamiones.textContent = filasFiltradas.length
            ? 'Mostrando ' + (inicio + 1) + ' a ' + fin + ' de ' + filasFiltradas.length + ' camiones'
            : 'No hay camiones para mostrar';
        vacioCamiones.hidden = filasFiltradas.length > 0;
        paginacionCamiones.replaceChildren();

        if (totalPaginas <= 1) {
            return;
        }

        const agregarBoton = function(etiqueta, destino, textoAlternativo, deshabilitado, activo) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'camiones-page-button' + (activo ? ' active' : '');
            boton.textContent = etiqueta;
            boton.setAttribute('aria-label', textoAlternativo);
            if (activo) {
                boton.setAttribute('aria-current', 'page');
            }
            boton.disabled = deshabilitado;
            boton.addEventListener('click', function() {
                paginaCamiones = destino;
                renderizarCamiones();
            });
            paginacionCamiones.appendChild(boton);
        };

        agregarBoton('‹', paginaCamiones - 1, 'Página anterior', paginaCamiones === 1, false);
        const primeraPagina = Math.max(1, Math.min(paginaCamiones - 2, totalPaginas - 4));
        const ultimaPagina = Math.min(totalPaginas, primeraPagina + 4);
        for (let pagina = primeraPagina; pagina <= ultimaPagina; pagina++) {
            agregarBoton(String(pagina), pagina, 'Página ' + pagina, false, pagina === paginaCamiones);
        }
        agregarBoton('›', paginaCamiones + 1, 'Página siguiente', paginaCamiones === totalPaginas, false);
    };

    busquedaCamiones.addEventListener('input', function() {
        paginaCamiones = 1;
        renderizarCamiones();
    });
    filtroEstadoCamiones.addEventListener('change', function() {
        paginaCamiones = 1;
        renderizarCamiones();
    });
    filtroTipoCamiones.addEventListener('change', function() {
        paginaCamiones = 1;
        renderizarCamiones();
    });
    renderizarCamiones();
}

</script>

            <!-- Footer -->
            <footer class="footer">

                <div class="footer-inner-wraper">

                    <div class="d-flex justify-content-start">

                        <span class="text-muted text-left d-block">Copyright © 2025 Tracto Pensión San Leonardo. Todos los derechos reservados.</span>


                    </div>

                </div>

            </footer>

        </div>

    </div>

</div>

<!-- plugins:js -->
<script src="public/assets/vendors/js/vendor.bundle.base.js"></script>

<!-- Plugin js -->
<script src="public/assets/vendors/chart.js/Chart.min.js"></script>
<script src="public/assets/vendors/jquery-circle-progress/js/circle-progress.min.js"></script>

<!-- inject:js -->
<script src="public/assets/js/off-canvas.js"></script>
<script src="public/assets/js/hoverable-collapse.js"></script>
<script src="public/assets/js/misc.js"></script>
<script src="public/assets/js/settings.js"></script>
<script src="public/assets/js/todolist.js"></script>

<!-- Custom js -->
<script src="public/assets/js/dashboard.js"></script>

</body>
</html>