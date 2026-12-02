<?php
require_once 'views/includes/SideBarView.php';
require_once 'views/includes/NavBarView.php';

$statsByTitle = [];
foreach ($panelData['stats'] ?? [] as $stat) {
  $statsByTitle[$stat['title'] ?? ''] = $stat;
}

$dashboardStats = [
  [
    'title' => 'Camiones registrados',
    'source' => 'Camiones registrados',
    'icon' => 'mdi-truck',
    'style' => 'blue',
    'subtitle' => 'Total en el sistema',
  ],
  [
    'title' => 'Pagos pendientes',
    'source' => 'Pagos de pensionados',
    'icon' => 'mdi-cash-multiple',
    'style' => 'orange',
    'subtitle' => 'Registros en estado pendiente',
  ],
  [
    'title' => 'Boletos activos',
    'source' => 'Pagos de boletos',
    'icon' => 'mdi-ticket-confirmation',
    'style' => 'purple',
    'subtitle' => 'Boletos sin cobrar',
  ],
  [
    'title' => 'Camiones dentro',
    'source' => 'Camiones adentro',
    'icon' => 'mdi-truck-check',
    'style' => 'cyan',
    'subtitle' => 'Boletos activos sin salida',
  ],
];

$activityLabels = $panelData['activity']['labels'] ?? [];
$activityValues = $panelData['activity']['values'] ?? [];
$pendingPayments = $statsByTitle['Pagos de pensionados']['value'] ?? null;
$activeTickets = $statsByTitle['Pagos de boletos']['value'] ?? null;
$jsonFlags = JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Dashboard | Tracto Pensión</title>
  <link rel="stylesheet" href="public/assets/vendors/mdi/css/materialdesignicons.min.css">
  <link rel="stylesheet" href="public/assets/vendors/flag-icon-css/css/flag-icon.min.css">
  <link rel="stylesheet" href="public/assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="public/assets/css/demo_1/style.css?v=sidebar-clean-20261127">
  <link rel="stylesheet" href="public/assets/css/dashboard.css?v=dashboard-minimal-20261202">
  <link rel="icon" type="image/png" href="public/assets/images/iconopestaña.png?v=20261121">
</head>
<body class="app-dashboard">
  <div class="container-scroller">
    <?= NavBarView(); ?>
    <div class="container-fluid page-body-wrapper">
      <?= SideBarView(); ?>
      <main class="main-panel">
        <div class="content-wrapper">
          <section class="dashboard-hero">
            <div class="dashboard-hero-copy">
              <span class="dashboard-kicker"><i class="mdi mdi-shield-check"></i> CENTRO DE CONTROL</span>
              <h1>Tracto Pensión<br><strong>San Leonardo</strong></h1>
              <p>Control y administración de tu pensión de tractocamiones</p>
            </div>
            <img src="public/assets/images/Dashboar1.png" alt="" class="dashboard-truck" aria-hidden="true" loading="eager" decoding="async">
          </section>

          <section class="dashboard-heading">
            <div>
              <span class="dashboard-section-icon"><i class="mdi mdi-view-dashboard-outline"></i></span>
              <div>
                <h2>Dashboard</h2>
                <p>Resumen operativo del sistema</p>
              </div>
            </div>
            <div class="dashboard-welcome"><i class="mdi mdi-check-circle"></i><span><strong>Bienvenido</strong><small>Tracto Pensión San Leonardo</small></span></div>
          </section>

          <section class="dashboard-stat-grid" aria-label="Indicadores principales">
            <?php foreach ($dashboardStats as $stat):
              $sourceStat = $statsByTitle[$stat['source']] ?? [];
              $value = $sourceStat['value'] ?? '—';
            ?>
              <article class="dashboard-stat <?= htmlspecialchars($stat['style'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="dashboard-stat-icon"><i class="mdi <?= htmlspecialchars($stat['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></div>
                <div class="dashboard-stat-copy">
                  <span><?= htmlspecialchars($stat['title'], ENT_QUOTES, 'UTF-8') ?></span>
                  <strong><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></strong>
                  <small><?= htmlspecialchars($stat['subtitle'], ENT_QUOTES, 'UTF-8') ?></small>
                </div>
              </article>
            <?php endforeach; ?>
          </section>

          <section class="dashboard-panel-card activity-card" aria-labelledby="activity-title">
            <header class="dashboard-panel-heading">
              <div>
                <span class="dashboard-panel-icon"><i class="mdi mdi-chart-timeline-variant"></i></span>
                <div>
                  <h3 id="activity-title">Actividad reciente</h3>
                  <p>Entradas y salidas registradas por día</p>
                </div>
              </div>
              <div class="chart-filter" aria-label="Periodo de actividad">
                <button class="active" type="button" aria-pressed="true">7 días</button>
                <button type="button" disabled title="El origen actual solo entrega los últimos 7 días">30 días</button>
                <button type="button" disabled title="El origen actual solo entrega los últimos 7 días">Trimestre</button>
              </div>
            </header>
            <div class="activity-chart">
              <canvas id="actividadChart" role="img" aria-label="Gráfica agregada de entradas y salidas de los últimos siete días"></canvas>
            </div>
            <p class="dashboard-data-note"><i class="mdi mdi-information-outline"></i> La fuente disponible agrupa entradas y salidas; no proporciona una serie independiente de pagos ni otros periodos.</p>
          </section>

          <section class="dashboard-detail-grid" aria-label="Actividad y alertas">
            <article class="dashboard-panel-card movements-card" aria-labelledby="movements-title">
              <header class="dashboard-panel-heading">
                <div>
                  <span class="dashboard-panel-icon"><i class="mdi mdi-swap-horizontal"></i></span>
                  <div>
                    <h3 id="movements-title">Últimos movimientos</h3>
                    <p>Detalle de operaciones recientes</p>
                  </div>
                </div>
                <span class="dashboard-panel-tag">Movimientos</span>
              </header>
              <div class="dashboard-table-wrap">
                <table class="dashboard-table">
                  <thead>
                    <tr>
                      <th>Matrícula</th>
                      <th>Movimiento</th>
                      <th>Fecha y hora</th>
                      <th>Estado</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td colspan="4">
                        <div class="dashboard-empty-state">
                          <i class="mdi mdi-file-document-box-search-outline"></i>
                          <strong>Detalle no disponible</strong>
                          <span>El Dashboard actual no recibe la matrícula ni el detalle de cada movimiento.</span>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </article>

            <article class="dashboard-panel-card alerts-card" aria-labelledby="alerts-title">
              <header class="dashboard-panel-heading">
                <div>
                  <span class="dashboard-panel-icon alert-icon"><i class="mdi mdi-bell-alert-outline"></i></span>
                  <div>
                    <h3 id="alerts-title">Alertas importantes</h3>
                    <p>Seguimiento operativo</p>
                  </div>
                </div>
              </header>
              <ul class="dashboard-alert-list">
                <li>
                  <span class="dashboard-alert-marker warning"><i class="mdi mdi-cash-multiple"></i></span>
                  <div><strong>Pagos vencidos</strong><small>No hay fechas de vencimiento disponibles en el Dashboard.</small></div>
                  <b class="dashboard-alert-value unavailable">—</b>
                </li>
                <li>
                  <span class="dashboard-alert-marker blue"><i class="mdi mdi-truck-check"></i></span>
                  <div><strong>Salidas pendientes</strong><small>Boletos activos sin salida registrada</small></div>
                  <b class="dashboard-alert-value"><?= $activeTickets === null ? '—' : htmlspecialchars((string) $activeTickets, ENT_QUOTES, 'UTF-8') ?></b>
                </li>
                <li>
                  <span class="dashboard-alert-marker neutral"><i class="mdi mdi-alert-circle-outline"></i></span>
                  <div><strong>Incidencias</strong><small>No se recibe información de incidencias en esta vista.</small></div>
                  <b class="dashboard-alert-value unavailable">—</b>
                </li>
              </ul>
              <p class="dashboard-data-note"><i class="mdi mdi-information-outline"></i> Pagos pendientes: <?= $pendingPayments === null ? 'sin datos' : htmlspecialchars((string) $pendingPayments, ENT_QUOTES, 'UTF-8') ?>. El sistema no proporciona aquí su antigüedad.</p>
            </article>
          </section>
        </div>
        <footer class="footer">
          <div class="footer-inner-wraper">
            <div class="d-flex justify-content-start">
              <span class="text-muted text-left d-block">Copyright © 2025 Tracto Pensión San Leonardo. Todos los derechos reservados.</span>
            </div>
          </div>
        </footer>
      </main>
    </div>
  </div>
  <script src="public/assets/vendors/js/vendor.bundle.base.js"></script>
  <script src="public/assets/vendors/chart.js/Chart.min.js"></script>
  <script src="public/assets/js/off-canvas.js"></script>
  <script src="public/assets/js/hoverable-collapse.js"></script>
  <script src="public/assets/js/misc.js"></script>
  <script>
    new Chart(document.getElementById('actividadChart'), {
      type: 'line',
      data: {
        labels: <?= json_encode($activityLabels, $jsonFlags) ?>,
        datasets: [{
          label: 'Entradas y salidas',
          data: <?= json_encode($activityValues, $jsonFlags) ?>,
          borderColor: '#258cff',
          backgroundColor: 'rgba(37, 140, 255, .13)',
          borderWidth: 3,
          pointBackgroundColor: '#eaf4ff',
          pointBorderColor: '#258cff',
          pointBorderWidth: 2,
          pointRadius: 3,
          pointHoverRadius: 5,
          fill: true,
          lineTension: .35
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        legend: { display: false },
        scales: {
          yAxes: [{
            ticks: { fontColor: '#91a7c3', beginAtZero: true, precision: 0 },
            gridLines: { color: 'rgba(143, 167, 197, .12)', drawBorder: false }
          }],
          xAxes: [{
            ticks: { fontColor: '#91a7c3' },
            gridLines: { color: 'rgba(143, 167, 197, .06)', drawBorder: false }
          }]
        },
        tooltips: { displayColors: false }
      }
    });
  </script>
</body>
</html>
