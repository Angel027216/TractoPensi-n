<?php
require_once 'views/includes/SideBarView.php';
require_once 'views/includes/NavBarView.php';

$lineasPensionados = is_array($lineasPensionados ?? null) ? $lineasPensionados : [];
$lineaPensionadosId = (int) ($lineaPensionadosId ?? 0);
$lineaPensionadosSeleccionada = is_array($lineaPensionadosSeleccionada ?? null) ? $lineaPensionadosSeleccionada : null;
$camionesDisponiblesPensionados = is_array($camionesDisponiblesPensionados ?? null) ? $camionesDisponiblesPensionados : [];
$mensajePensionados = is_string($mensajePensionados ?? null) ? $mensajePensionados : null;
$tipoMensajePensionados = in_array($tipoMensajePensionados ?? '', ['success', 'warning', 'danger'], true)
	? $tipoMensajePensionados
	: 'success';
$errorBusquedaPensionados = is_string($errorBusquedaPensionados ?? null) ? $errorBusquedaPensionados : null;
$pensionadosTab = ($pensionadosTab ?? '') === 'lineas' ? 'lineas' : 'pensionados';

$pensionadosPorLinea = [];
foreach ($pensionados as $pensionado) {
	$nombreLinea = (string) ($pensionado['nom_linea'] ?? 'Sin línea');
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
		<link rel="stylesheet" href="public/assets/css/pensionados.css?v=labels-20261202">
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

								<form method="get" action="index.php" class="pensionados-line-select-form">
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

						<?php if ($lineaPensionadosSeleccionada): ?>
							<section class="pensionados-search-card pensionados-add-card">
								<div class="pensionados-section-heading">
									<span class="pensionados-section-icon"><i class="mdi mdi-truck-plus"></i></span>
									<div>
										<h2>Agregar camiones a <?= e((string) $lineaPensionadosSeleccionada['nom_linea']) ?></h2>
										<p>Selecciona un camión registrado para asignarlo a esta línea.</p>
									</div>
								</div>
								<?php if ($camionesDisponiblesPensionados): ?>
									<form method="post" action="index.php?menu=pensionados&amp;id_linea=<?= $lineaPensionadosId ?>" class="pensionados-line-select-form">
										<?= csrf_input(); ?>
										<input type="hidden" name="accion" value="asignar_linea">
										<input type="hidden" name="id_linea" value="<?= $lineaPensionadosId ?>">
										<div class="pensionados-search-field">
											<label for="camion_pensionados">Camión registrado</label>
											<div class="pensionados-input-wrap">
												<i class="mdi mdi-truck"></i>
												<select id="camion_pensionados" name="id_camion" required>
													<option value="">Selecciona un camión</option>
													<?php foreach ($camionesDisponiblesPensionados as $camionDisponible): ?>
														<option value="<?= (int) $camionDisponible['id_camion'] ?>">
																<?= e((string) $camionDisponible['placa']) ?> - <?= e(trim((string) ($camionDisponible['marca'] ?? '') . ' ' . (string) ($camionDisponible['modelo'] ?? ''))) ?>
															<?= $camionDisponible['nom_linea'] ? ' (' . e((string) $camionDisponible['nom_linea']) . ')' : ' (Sin línea)' ?>
														</option>
													<?php endforeach; ?>
												</select>
											</div>
										</div>
										<div class="pensionados-search-action">
											<button type="submit"><i class="mdi mdi-plus"></i>Agregar a la línea</button>
										</div>
									</form>
								<?php else: ?>
										<p class="pensionados-empty-inline">No hay camiones disponibles para asignar.</p>
								<?php endif; ?>
										<a class="pensionados-register-button" href="index.php?menu=micamion&amp;seccion=registrar&amp;id_linea=<?= $lineaPensionadosId ?>">
										<i class="mdi mdi-truck-plus"></i> Registrar camión pensionado
										</a>
							</section>
						<?php endif; ?>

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
													<thead><tr><th>Placa</th><th>Marca / modelo</th><th>Pensionado</th><th>Estado</th><th>Próximo pago</th></tr></thead>
													<tbody>
														<?php foreach ($camionesLinea as $pensionado): ?>
															<tr>
																<td><strong><?= e((string) $pensionado['placa']) ?></strong></td>
																<td><?= e(trim((string) ($pensionado['marca'] ?? '') . ' ' . (string) ($pensionado['modelo'] ?? ''))) ?></td>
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
	</body>
</html>
