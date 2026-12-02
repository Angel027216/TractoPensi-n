<?php
require_once 'views/includes/SideBarView.php';
require_once 'views/includes/NavBarView.php';

$lineasPensionados = is_array($lineasPensionados ?? null) ? $lineasPensionados : [];
$marcasCamionesPensionados = is_array($marcasCamionesPensionados ?? null) ? $marcasCamionesPensionados : [];
$lineaPensionadosId = (int) ($lineaPensionadosId ?? 0);
$lineaPensionadosSeleccionada = is_array($lineaPensionadosSeleccionada ?? null) ? $lineaPensionadosSeleccionada : null;
$mensajePensionados = is_string($mensajePensionados ?? null) ? $mensajePensionados : null;
$tipoMensajePensionados = in_array($tipoMensajePensionados ?? '', ['success', 'warning', 'danger'], true)
	? $tipoMensajePensionados
	: 'success';
$errorBusquedaPensionados = is_string($errorBusquedaPensionados ?? null) ? $errorBusquedaPensionados : null;
$pensionadosTab = ($pensionadosTab ?? '') === 'lineas' ? 'lineas' : 'pensionados';
$puedeRegistrarCamionPensionado = ($puedeRegistrarCamionPensionado ?? false) === true;

$pensionadosPorLinea = [];
foreach ($pensionados as $pensionado) {
	$nombreLinea = (string) $pensionado['nom_linea'];
	$pensionadosPorLinea[$nombreLinea][] = $pensionado;
}
?>

<!DOCTYPE html>
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
		<title>Pensionados - Tracto Pensión</title>
		<link rel="stylesheet" href="public/assets/vendors/mdi/css/materialdesignicons.min.css">
		<link rel="stylesheet" href="public/assets/vendors/css/vendor.bundle.base.css">
		<link rel="stylesheet" href="public/assets/css/demo_1/style.css?v=sidebar-clean-20261127">
		<link rel="stylesheet" href="public/assets/css/pensionados.css?v=modal-brand-select-20261202">
		<link rel="icon" type="image/png" href="public/assets/images/iconopestaña.png?v=20261121">
	</head>
	<body class="app-pensionados">
		<div class="container-scroller">
			<?= NavBarView(); ?>

			<div class="container-fluid page-body-wrapper">
				<div id="settings-trigger"><i class="mdi mdi-settings"></i></div>

				<?= SideBarView(); ?>

				<div class="main-panel">
					<div class="content-wrapper">
						<section class="pensionados-hero">
							<div class="pensionados-hero-copy">
								<span class="pensionados-kicker"><i class="mdi mdi-account-group"></i> ADMINISTRACIÓN DE UNIDADES</span>
								<h1>Pensionados</h1>
								<p>Consulta las personas pensionadas agrupadas por su línea de transporte.</p>
							</div>
							<img src="public/assets/images/Dashboar1.png" alt="" class="pensionados-hero-truck" aria-hidden="true" loading="eager" decoding="async">
						</section>

						<nav class="pensionados-tabs" aria-label="Secciones de pensionados">
							<a class="pensionados-tab <?= $pensionadosTab === 'pensionados' ? 'active' : '' ?>" href="index.php?menu=pensionados&amp;tab=pensionados">
								<i class="mdi mdi-account-group"></i>Pensionados
							</a>
							<a class="pensionados-tab <?= $pensionadosTab === 'lineas' ? 'active' : '' ?>" href="index.php?menu=pensionados&amp;tab=lineas">
								<i class="mdi mdi-source-branch"></i>Líneas
							</a>
						</nav>

						<?php if ($mensajePensionados): ?>
							<div class="camiones-alert pensionados-alert <?= e($tipoMensajePensionados) ?>" role="<?= in_array($tipoMensajePensionados, ['warning', 'danger'], true) ? 'alert' : 'status' ?>">
								<i class="mdi <?= $tipoMensajePensionados === 'success' ? 'mdi-check-circle' : 'mdi-alert-circle' ?>"></i>
								<?= e($mensajePensionados) ?>
							</div>
						<?php endif; ?>

						<?php if ($pensionadosTab === 'pensionados'): ?>
						<section class="pensionados-search-card">
							<div class="pensionados-section-heading">
								<span class="pensionados-section-icon"><i class="mdi mdi-magnify"></i></span>
								<div>
									<h2>Consultar pensionados por línea</h2>
									<p>Busca una línea para consultar sus unidades y el estado de sus pagos.</p>
								</div>
							</div>

								<?php if ($errorBusquedaPensionados): ?>
									<div class="camiones-alert pensionados-alert pensionados-alert-warning" role="alert">
										<i class="mdi mdi-alert-circle"></i><?= e($errorBusquedaPensionados) ?>
									</div>
								<?php endif; ?>

								<form method="get" action="index.php" class="pensionados-search-form">
									<input type="hidden" name="menu" value="pensionados">
									<input type="hidden" name="tab" value="pensionados">
									<div class="pensionados-search-field">
										<label for="buscarLinea">Nombre de la línea</label>
										<div class="pensionados-input-wrap">
											<i class="mdi mdi-source-branch"></i>
											<input id="buscarLinea" type="search" name="buscar" value="<?= e($busquedaPensionados) ?>" list="lineasRegistradasPensionados" autocomplete="off" placeholder="Escribe el nombre de una línea">
										</div>
										<datalist id="lineasRegistradasPensionados">
											<?php foreach ($lineasPensionados as $lineaPensionados): ?>
												<option value="<?= e((string) $lineaPensionados['nom_linea']) ?>"></option>
											<?php endforeach; ?>
										</datalist>
									</div>
									<div class="pensionados-search-action">
										<button type="submit"><i class="mdi mdi-magnify"></i>Buscar</button>
									</div>
								</form>

								<form method="get" action="index.php" id="pensionados-line-select-form" class="pensionados-line-select-form">
									<input type="hidden" name="menu" value="pensionados">
									<input type="hidden" name="tab" value="pensionados">
									<div class="pensionados-search-field">
										<label for="id_linea_pensionados">Seleccionar línea registrada</label>
										<div class="pensionados-input-wrap">
											<i class="mdi mdi-format-list-bulleted"></i>
											<select id="id_linea_pensionados" name="id_linea" required>
												<option value="">Todas las líneas</option>
												<?php foreach ($lineasPensionados as $lineaPensionados): ?>
													<option value="<?= (int) $lineaPensionados['id_linea'] ?>" <?= (int) $lineaPensionados['id_linea'] === $lineaPensionadosId ? 'selected' : '' ?>>
														<?= e((string) $lineaPensionados['nom_linea']) ?>
													</option>
												<?php endforeach; ?>
											</select>
										</div>
									</div>
									<div class="pensionados-search-action">
										<button type="submit"><i class="mdi mdi-eye"></i>Mostrar línea</button>
									</div>
								</form>
						</section>

						<div id="pensionados-ajax-message" class="camiones-alert pensionados-alert" role="status" aria-live="polite" hidden></div>

						<?php if ($puedeRegistrarCamionPensionado): ?>
							<section class="pensionados-search-card pensionados-add-card" id="pensionados-add-card">
								<div class="pensionados-section-heading">
									<span class="pensionados-section-icon"><i class="mdi mdi-truck-fast"></i></span>
									<div>
										<h2>Registrar camión pensionado</h2>
										<?php if ($lineaPensionadosSeleccionada): ?>
											<p>Registra un camión directamente en la línea <?= e((string) $lineaPensionadosSeleccionada['nom_linea']) ?>.</p>
										<?php else: ?>
											<p>Selecciona la línea a la que pertenece el camión en el formulario.</p>
										<?php endif; ?>
									</div>
								</div>
								<button type="button" class="pensionados-register-button" id="abrir-modal-camion-pensionado" aria-haspopup="dialog" aria-controls="modal-camion-pensionado">
									<i class="mdi mdi-truck-fast" aria-hidden="true"></i> Registrar camión pensionado
								</button>
							</section>
						<?php endif; ?>

						<div id="pensionados-results">
								<?php if ($pensionadosPorLinea): ?>
									<?php foreach ($pensionadosPorLinea as $nombreLinea => $camionesLinea): ?>
										<section class="pensionados-line-card">
											<header class="pensionados-line-header">
												<div>
													<span class="pensionados-line-icon"><i class="mdi mdi-source-branch"></i></span>
													<h2><?= e($nombreLinea) ?></h2>
												</div>
												<span class="pensionados-count"><?= count($camionesLinea) ?> pensionado<?= count($camionesLinea) === 1 ? '' : 's' ?></span>
											</header>
											<div class="pensionados-table-wrap">
												<table class="pensionados-table">
													<thead><tr><th>Placa</th><th>Marca</th><th>Pensionado</th><th>Estado</th><th>Próximo pago</th></tr></thead>
													<tbody>
														<?php foreach ($camionesLinea as $pensionado): ?>
															<tr>
																<td><strong><?= e((string) $pensionado['placa']) ?></strong></td>
																<td><?= e((string) ($pensionado['marca'] ?? '')) ?></td>
																<td><?= e((string) ($pensionado['pensionado'] ?? 'Sin usuario')) ?></td>
																<td><span class="pensionados-status"><?= e(etiqueta_estado_camion((string) $pensionado['estado_camion'])) ?></span></td>
																<td>
																	<?php
																	$camionTieneLinea = (int) ($pensionado['id_linea'] ?? 0) > 0
																		&& trim((string) ($pensionado['nom_linea'] ?? '')) !== '';
																	?>
																	<?php if (!$camionTieneLinea): ?>
																		<span class="pensionados-payment-unavailable">—</span>
																	<?php elseif (!empty($pensionado['proximo_pago'])): ?>
																		<time class="pensionados-payment-date-display" datetime="<?= e((string) $pensionado['proximo_pago']) ?>">
																			<?= e(date('d/m/Y', strtotime((string) $pensionado['proximo_pago']))) ?>
																		</time>
																	<?php else: ?>
																		<form method="post" action="index.php?menu=pensionados&amp;tab=pensionados&amp;id_linea=<?= (int) $pensionado['id_linea'] ?>" class="pensionados-payment-form">
																			<?= csrf_input(); ?>
																			<input type="hidden" name="accion" value="asignar_proximo_pago">
																			<input type="hidden" name="id_linea" value="<?= (int) $pensionado['id_linea'] ?>">
																			<input type="hidden" name="id_camion" value="<?= (int) $pensionado['id_camion'] ?>">
																			<label class="sr-only" for="proximo-pago-<?= (int) $pensionado['id_camion'] ?>">Fecha del próximo pago para <?= e((string) $pensionado['placa']) ?></label>
																			<input class="pensionados-payment-date" id="proximo-pago-<?= (int) $pensionado['id_camion'] ?>" type="date" name="proximo_pago" required>
																			<button type="submit" class="pensionados-payment-assign"><i class="mdi mdi-calendar-check"></i>Asignar</button>
																		</form>
																	<?php endif; ?>
																	<?php if ($lineaPensionadosId > 0): ?>
																		<form method="post" action="index.php?menu=pensionados&amp;id_linea=<?= $lineaPensionadosId ?>" class="d-inline">
																			<?= csrf_input(); ?>
																			<input type="hidden" name="accion" value="quitar_linea">
																			<input type="hidden" name="id_linea" value="<?= $lineaPensionadosId ?>">
																			<input type="hidden" name="id_camion" value="<?= (int) $pensionado['id_camion'] ?>">
																			<button type="submit" class="pensionados-remove-button" onclick="return confirm('¿Retirar este camión de la línea?');">
																				Quitar
																			</button>
																		</form>
																	<?php endif; ?>
																</td>
															</tr>
														<?php endforeach; ?>
													</tbody>
												</table>
											</div>
										</section>
									<?php endforeach; ?>
								<?php else: ?>
									<div class="pensionados-empty"><i class="mdi mdi-account-search-outline"></i><strong>No hay pensionados para esa búsqueda.</strong><span>Prueba con otro nombre de línea.</span></div>
								<?php endif; ?>
						</div>

						<?php if ($puedeRegistrarCamionPensionado): ?>
							<div class="pensionados-modal" id="modal-camion-pensionado" hidden>
								<div class="pensionados-modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-camion-pensionado-titulo">
									<header class="pensionados-modal-header">
										<div class="pensionados-modal-heading">
											<span class="pensionados-modal-title-icon"><i class="mdi mdi-truck-fast" aria-hidden="true"></i></span>
											<div>
												<span class="pensionados-kicker">GESTIÓN DE PENSIONADOS</span>
												<h2 id="modal-camion-pensionado-titulo">Registrar camión pensionado</h2>
												<p>Completa la información de la unidad y su periodo de pensión.</p>
											</div>
										</div>
										<button type="button" class="pensionados-modal-close" data-cerrar-modal aria-label="Cerrar">
											<i class="mdi mdi-close" aria-hidden="true"></i>
										</button>
									</header>
									<form id="form-camion-pensionado" action="api/registrar-camion-pensionado.php" method="post">
										<?= csrf_input(); ?>
										<input type="hidden" name="accion" value="registrar">
										<input type="hidden" name="id_camion_existente" value="">
										<p class="pensionados-modal-required-note"><span>*</span> Campos obligatorios</p>
										<div class="pensionados-modal-grid">
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-placa"><i class="mdi mdi-truck" aria-hidden="true"></i> Placa del tracto <span class="pensionados-field-required">*</span></label>
												<input id="camion-pensionado-placa" name="placa" type="text" class="form-control text-uppercase" placeholder="26-AA-4U" pattern="[0-9]{2}-[A-Za-z]{2}-[0-9][A-Za-z]" title="Formato: 00-AA-0A, por ejemplo 26-AA-4U" maxlength="8" autocapitalize="characters" required>
												<small class="pensionados-modal-hint">Formato: 00-AA-0A</small>
											</div>
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-caja"><i class="mdi mdi-truck-trailer" aria-hidden="true"></i> Placa de caja <span class="pensionados-field-required">*</span></label>
												<input id="camion-pensionado-caja" name="placa_caja" type="text" class="form-control text-uppercase" placeholder="000-AA-0 o 00-AA-0A" pattern="(?:[0-9]{3}-[A-Za-z]{2}-[0-9]|[0-9]{2}-[A-Za-z]{2}-[0-9][A-Za-z])" title="Formato: 000-AA-0 o 00-AA-0A" maxlength="9" autocapitalize="characters" required>
												<small class="pensionados-modal-hint">Formato: 000-AA-0 o 00-AA-0A</small>
											</div>
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-linea"><i class="mdi mdi-source-branch" aria-hidden="true"></i> Línea <span class="pensionados-field-required">*</span></label>
												<div class="pensionados-modal-control pensionados-modal-select-wrap">
													<select id="camion-pensionado-linea" name="id_linea" class="form-control" required>
														<option value="">Selecciona una línea</option>
														<?php foreach ($lineasPensionados as $lineaModal): ?>
															<option value="<?= (int) $lineaModal['id_linea'] ?>" <?= (int) $lineaModal['id_linea'] === $lineaPensionadosId ? 'selected' : '' ?>>
																<?= e((string) $lineaModal['nom_linea']) ?>
															</option>
														<?php endforeach; ?>
													</select>
													<i class="mdi mdi-chevron-down pensionados-modal-select-icon" aria-hidden="true"></i>
												</div>
											</div>
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-nombre"><i class="mdi mdi-account-outline" aria-hidden="true"></i> Pensionado <span class="pensionados-field-required">*</span></label>
												<input id="camion-pensionado-nombre" name="operador_empresa" type="text" class="form-control" maxlength="150" autocomplete="name" required>
											</div>
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-marca-selector"><i class="mdi mdi-tag-outline" aria-hidden="true"></i> Marca <span class="pensionados-field-optional">Opcional</span></label>
												<div class="pensionados-modal-control pensionados-modal-select-wrap">
													<select id="camion-pensionado-marca-selector" class="form-control">
														<option value="">Selecciona una marca</option>
														<?php foreach ($marcasCamionesPensionados as $marcaCamion): ?>
															<option value="<?= e((string) $marcaCamion) ?>"><?= e((string) $marcaCamion) ?></option>
														<?php endforeach; ?>
														<option value="" data-marca-otra="true">Otra</option>
													</select>
													<i class="mdi mdi-chevron-down pensionados-modal-select-icon" aria-hidden="true"></i>
												</div>
												<div class="pensionados-modal-field pensionados-modal-other-brand" id="camion-pensionado-otra-marca-wrap" hidden>
													<label for="camion-pensionado-otra-marca">Especifica la marca <span class="pensionados-field-optional">Opcional</span></label>
													<input id="camion-pensionado-otra-marca" type="text" class="form-control" maxlength="80" autocomplete="off" placeholder="Escribe la marca">
												</div>
												<input id="camion-pensionado-marca" name="marca" type="hidden" value="">
											</div>
											<div class="pensionados-modal-field">
												<label for="camion-pensionado-fecha-inicio"><i class="mdi mdi-calendar-check" aria-hidden="true"></i> Fecha de inicio de pensión <span class="pensionados-field-required">*</span></label>
												<input id="camion-pensionado-fecha-inicio" name="fecha_inicio" type="date" class="form-control" required>
											</div>
											<div class="pensionados-modal-field pensionados-modal-field-wide">
												<label for="camion-pensionado-pago"><i class="mdi mdi-calendar-clock" aria-hidden="true"></i> Fecha del próximo pago <span class="pensionados-field-optional">Opcional</span></label>
												<input id="camion-pensionado-pago" name="proximo_pago" type="date" class="form-control">
												<small class="pensionados-modal-hint">Se propone un mes después de la fecha de inicio; puedes modificarla.</small>
											</div>
										</div>
										<div class="pensionados-modal-error" id="camion-pensionado-error" role="alert" hidden></div>
										<div class="pensionados-modal-duplicate" id="camion-pensionado-duplicado" role="alert" hidden>
											<p id="camion-pensionado-duplicado-mensaje"></p>
											<button type="button" class="pensionados-modal-save" id="asignar-camion-existente" hidden>
												<i class="mdi mdi-link-variant" aria-hidden="true"></i> Asignar camión existente
											</button>
										</div>
										<footer class="pensionados-modal-actions">
											<button type="button" class="pensionados-modal-cancel" data-cerrar-modal>Cancelar</button>
											<button type="submit" class="pensionados-modal-save" id="guardar-camion-pensionado">
												<i class="mdi mdi-content-save" aria-hidden="true"></i> Guardar
											</button>
										</footer>
									</form>
								</div>
							</div>
						<?php endif; ?>
						<?php else: ?>
							<section class="pensionados-search-card pensionados-catalog-card">
								<div class="pensionados-section-heading">
									<span class="pensionados-section-icon"><i class="mdi mdi-source-branch"></i></span>
									<div>
										<h2>Catálogo de líneas</h2>
										<p>Administra los nombres de las líneas de transporte.</p>
									</div>
								</div>

								<form method="post" action="index.php?menu=pensionados&amp;tab=lineas" class="pensionados-catalog-add">
									<?= csrf_input(); ?>
									<input type="hidden" name="accion" value="agregar">
									<div class="pensionados-search-field">
										<label for="nueva-linea">Nombre de la línea</label>
										<div class="pensionados-input-wrap">
											<i class="mdi mdi-tag-outline"></i>
											<input type="text" id="nueva-linea" name="nom_linea" maxlength="80" placeholder="Escribe el nombre de la línea" required>
										</div>
									</div>
									<div class="pensionados-search-action">
										<button type="submit"><i class="mdi mdi-plus"></i>Agregar línea</button>
									</div>
								</form>
							</section>

							<section class="pensionados-search-card pensionados-catalog-card">
								<div class="pensionados-section-heading">
									<span class="pensionados-section-icon"><i class="mdi mdi-format-list-bulleted"></i></span>
									<div>
										<h2>Líneas registradas</h2>
										<p><?= count($lineasPensionados) ?> línea<?= count($lineasPensionados) === 1 ? '' : 's' ?> en el catálogo.</p>
									</div>
								</div>
								<?php if ($lineasPensionados): ?>
									<div class="pensionados-table-wrap">
										<table class="pensionados-table pensionados-catalog-table">
											<thead>
												<tr><th>Nombre de la línea</th><th>Camiones asignados</th><th>Acciones</th></tr>
											</thead>
											<tbody>
												<?php foreach ($lineasPensionados as $lineaCatalogo): ?>
													<tr>
														<td>
															<form method="post" action="index.php?menu=pensionados&amp;tab=lineas" class="pensionados-catalog-edit">
																<?= csrf_input(); ?>
																<input type="hidden" name="accion" value="modificar">
																<input type="hidden" name="id_linea" value="<?= (int) $lineaCatalogo['id_linea'] ?>">
																<input type="text" name="nom_linea" value="<?= e((string) $lineaCatalogo['nom_linea']) ?>" maxlength="80" aria-label="Nombre de la línea" required>
																<button type="submit" class="pensionados-catalog-save" aria-label="Guardar cambios de <?= e((string) $lineaCatalogo['nom_linea']) ?>">
																	<i class="mdi mdi-content-save-outline" aria-hidden="true"></i>Guardar
																</button>
															</form>
														</td>
														<td><?= (int) $lineaCatalogo['total_camiones'] ?></td>
														<td class="pensionados-catalog-actions">
															<a class="pensionados-catalog-view" href="index.php?menu=pensionados&amp;tab=pensionados&amp;id_linea=<?= (int) $lineaCatalogo['id_linea'] ?>">
																<i class="mdi mdi-eye-outline" aria-hidden="true"></i>Ver pensionados
															</a>
															<form method="post" action="index.php?menu=pensionados&amp;tab=lineas" class="pensionados-catalog-delete">
																<?= csrf_input(); ?>
																<input type="hidden" name="accion" value="eliminar">
																<input type="hidden" name="id_linea" value="<?= (int) $lineaCatalogo['id_linea'] ?>">
																<button type="submit" class="pensionados-catalog-remove" <?= (int) $lineaCatalogo['total_camiones'] > 0 ? 'disabled title="Retira primero los camiones asignados a esta línea"' : "onclick=\"return confirm('¿Eliminar esta línea del catálogo?');\"" ?>>
																	<i class="mdi mdi-trash-can-outline" aria-hidden="true"></i>Eliminar
																</button>
															</form>
														</td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								<?php else: ?>
									<div class="pensionados-empty-inline">Todavía no hay líneas en el catálogo.</div>
								<?php endif; ?>
							</section>
						<?php endif; ?>
					</div>

					<footer class="footer">
						<div class="footer-inner-wraper">
							<div class="d-flex justify-content-start">
								<span class="text-muted text-left d-block">
									Copyright &copy; 2025 Tracto Pensión San Leonardo. Todos los derechos reservados.
								</span>
							</div>
						</div>
					</footer>
				</div>
			</div>
		</div>

		<script src="public/assets/vendors/js/vendor.bundle.base.js"></script>
		<script src="public/assets/js/off-canvas.js"></script>
		<script src="public/assets/js/hoverable-collapse.js"></script>
		<script src="public/assets/js/misc.js"></script>
		<script src="public/assets/js/settings.js"></script>
		<script>
			(function () {
				const modal = document.getElementById('modal-camion-pensionado');
				const form = document.getElementById('form-camion-pensionado');
				if (!modal || !form) {
					return;
				}

				const errorMessage = document.getElementById('camion-pensionado-error');
				const duplicateMessage = document.getElementById('camion-pensionado-duplicado');
				const duplicateText = document.getElementById('camion-pensionado-duplicado-mensaje');
				const assignButton = document.getElementById('asignar-camion-existente');
				const saveButton = document.getElementById('guardar-camion-pensionado');
				const pageMessage = document.getElementById('pensionados-ajax-message');
				const lineField = document.getElementById('camion-pensionado-linea');
				const marcaSelector = document.getElementById('camion-pensionado-marca-selector');
				const marcaField = document.getElementById('camion-pensionado-marca');
				const otraMarcaWrap = document.getElementById('camion-pensionado-otra-marca-wrap');
				const otraMarcaField = document.getElementById('camion-pensionado-otra-marca');
				const fechaInicioField = document.getElementById('camion-pensionado-fecha-inicio');
				const proximoPagoField = document.getElementById('camion-pensionado-pago');
				let previousBodyOverflow = '';

				const calcularProximoPago = function (fechaInicio) {
					const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(fechaInicio);
					if (!partes) {
						return '';
					}

					const anio = Number(partes[1]);
					const mes = Number(partes[2]);
					const dia = Number(partes[3]);
					const proximoMes = new Date(Date.UTC(anio, mes, 1));
					const ultimoDiaProximoMes = new Date(Date.UTC(
						proximoMes.getUTCFullYear(),
						proximoMes.getUTCMonth() + 1,
						0
					)).getUTCDate();
					proximoMes.setUTCDate(Math.min(dia, ultimoDiaProximoMes));

					return proximoMes.toISOString().slice(0, 10);
				};

				const clearMessages = function (resetAction = true) {
					errorMessage.hidden = true;
					errorMessage.textContent = '';
					duplicateMessage.hidden = true;
					duplicateText.textContent = '';
					assignButton.hidden = true;
					if (resetAction) {
						form.elements.accion.value = 'registrar';
						form.elements.id_camion_existente.value = '';
					}
				};

				const showError = function (message) {
					errorMessage.textContent = message;
					errorMessage.hidden = false;
				};

				const showPageMessage = function (message, type) {
					pageMessage.textContent = message;
					pageMessage.className = 'camiones-alert pensionados-alert ' + type;
					pageMessage.hidden = false;
				};

				const abrirModal = function () {
					clearMessages();
					modal.hidden = false;
					previousBodyOverflow = document.body.style.overflow;
					document.body.style.overflow = 'hidden';
					document.getElementById('camion-pensionado-placa').focus();
				};

				const cerrarModal = function () {
					modal.hidden = true;
					document.body.style.overflow = previousBodyOverflow;
					form.reset();
					marcaSelector.value = '';
					marcaField.value = '';
					otraMarcaField.value = '';
					otraMarcaField.disabled = true;
					otraMarcaWrap.hidden = true;
					clearMessages();
					document.getElementById('abrir-modal-camion-pensionado')?.focus();
				};

				const refrescarLista = async function (idLinea) {
					const url = new URL('index.php', window.location.href);
					url.searchParams.set('menu', 'pensionados');
					url.searchParams.set('tab', 'pensionados');
					url.searchParams.set('id_linea', String(idLinea));
					url.searchParams.delete('buscar');

					const respuesta = await fetch(url.toString(), {
						headers: { 'Accept': 'text/html' },
						cache: 'no-store'
					});
					if (!respuesta.ok) {
						throw new Error('No se pudo actualizar la lista de la línea.');
					}

					const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
					const nuevosResultados = pagina.getElementById('pensionados-results');
					const nuevaTarjetaAgregar = pagina.getElementById('pensionados-add-card');
					const nuevoSelectorMarca = pagina.getElementById('camion-pensionado-marca-selector');
					const resultadosActuales = document.getElementById('pensionados-results');
					const tarjetaAgregarActual = document.getElementById('pensionados-add-card');
					if (!nuevosResultados || !nuevaTarjetaAgregar || !resultadosActuales || !tarjetaAgregarActual) {
						throw new Error('La respuesta no incluyó la lista actualizada de pensionados.');
					}

					resultadosActuales.replaceWith(nuevosResultados);
					tarjetaAgregarActual.replaceWith(nuevaTarjetaAgregar);
					if (nuevoSelectorMarca && marcaSelector) {
						marcaSelector.innerHTML = nuevoSelectorMarca.innerHTML;
					}
					const selectorLinea = document.getElementById('id_linea_pensionados');
					if (selectorLinea) {
						selectorLinea.value = String(idLinea);
					}
					const busquedaLinea = document.getElementById('buscarLinea');
					if (busquedaLinea) {
						busquedaLinea.value = '';
					}
					Array.from(lineField.options).forEach(function (option) {
						option.defaultSelected = option.value === String(idLinea);
					});
					lineField.value = String(idLinea);
					window.history.replaceState({}, '', url.toString());
				};

				marcaSelector.addEventListener('change', function () {
					const selectedOption = marcaSelector.options[marcaSelector.selectedIndex];
					const otraSeleccionada = selectedOption?.dataset.marcaOtra === 'true';
					otraMarcaWrap.hidden = !otraSeleccionada;
					otraMarcaField.disabled = !otraSeleccionada;
					if (otraSeleccionada) {
						marcaField.value = otraMarcaField.value.trim();
						otraMarcaField.focus();
					} else {
						otraMarcaField.value = '';
						marcaField.value = marcaSelector.value;
					}
				});

				otraMarcaField.addEventListener('input', function () {
					marcaField.value = otraMarcaField.value.trim();
				});

				document.addEventListener('click', function (event) {
					if (!(event.target instanceof Element)) {
						return;
					}
					if (event.target.closest('#abrir-modal-camion-pensionado')) {
						abrirModal();
						return;
					}
					if (event.target.closest('[data-cerrar-modal]') || event.target === modal) {
						cerrarModal();
					}
				});

				document.addEventListener('keydown', function (event) {
					if (event.key === 'Escape' && !modal.hidden) {
						cerrarModal();
					}
				});

				form.addEventListener('input', clearMessages);
				form.addEventListener('change', clearMessages);

				fechaInicioField.addEventListener('change', function () {
					if (fechaInicioField.value) {
						proximoPagoField.value = calcularProximoPago(fechaInicioField.value);
					}
				});

				assignButton.addEventListener('click', function () {
					form.elements.accion.value = 'asignar_existente';
					form.elements.id_camion_existente.value = assignButton.dataset.camionId || '';
					if (form.reportValidity()) {
						form.requestSubmit(saveButton);
					}
				});

				form.addEventListener('submit', async function (event) {
					event.preventDefault();
					if (!form.reportValidity()) {
						return;
					}
					clearMessages(false);
					saveButton.disabled = true;
					assignButton.disabled = true;

					try {
						const respuesta = await fetch(form.action, {
							method: 'POST',
							body: new FormData(form),
							headers: { 'Accept': 'application/json' },
							credentials: 'same-origin'
						});
						const resultado = await respuesta.json();

						if (respuesta.status === 409 && resultado.duplicado) {
							duplicateText.textContent = resultado.mensaje;
							duplicateMessage.hidden = false;
							if (!resultado.ya_asignado && resultado.camion) {
								assignButton.dataset.camionId = String(resultado.camion.id_camion);
								assignButton.hidden = false;
							}
							return;
						}
						if (!respuesta.ok || !resultado.exito) {
							showError(resultado.mensaje || 'No fue posible guardar el camión pensionado.');
							return;
						}

						cerrarModal();
						try {
							await refrescarLista(resultado.id_linea);
							showPageMessage(resultado.mensaje, 'success');
						} catch (error) {
							showPageMessage(
								resultado.mensaje + ' No se pudo actualizar la lista; vuelve a consultar la línea.',
								'warning'
							);
						}
					} catch (error) {
						showError('No se pudo completar el registro. Verifica tu conexión e inténtalo nuevamente.');
					} finally {
						saveButton.disabled = false;
						assignButton.disabled = false;
					}
				});
			})();
		</script>
	</body>
</html>
