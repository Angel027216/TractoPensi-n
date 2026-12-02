<?php
function SideBarView(){
    $menuActual = (string) ($_GET['menu'] ?? 'panel');
    global $esAdministrador;
    $enlaceBitacora = !empty($esAdministrador)
        ? "
            <li class='nav-item " . ($menuActual === 'bitacora' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=bitacora'>
                <span class='icon-bg'>
                  <i class='mdi mdi-clipboard-text-clock menu-icon'></i>
                </span>
                <span class='menu-title'>Bitácora</span>
              </a>
            </li>
        "
        : '';
    return "
     <nav class='sidebar sidebar-offcanvas' id='sidebar'>
          <ul class='nav'>
            <li class='nav-item nav-category'>Navegación principal</li>

            <li class='nav-item " . ($menuActual === 'panel' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=panel'>
                <span class='icon-bg'>
                  <i class='mdi mdi-view-dashboard menu-icon'></i>
                </span>
                <span class='menu-title'>Dashboard</span>
              </a>
            </li>
            
            <li class='nav-item " . ($menuActual === 'micamion' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=micamion'>
                <span class='icon-bg'>
                  <i class='mdi mdi-truck menu-icon'></i>
                </span>
                <span class='menu-title'>Camiones</span>
              </a>
            </li>

            <li class='nav-item " . ($menuActual === 'pagos' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=pagos'>
                <span class='icon-bg'>
                  <i class='mdi mdi-cash-multiple menu-icon'></i>
                </span>
                <span class='menu-title'>Pagos</span>
              </a>
            </li>

            $enlaceBitacora

            <li class='nav-item " . ($menuActual === 'accesos' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=accesos'>
                <span class='icon-bg'>
                  <i class='mdi mdi-door-open menu-icon'></i>
                </span>
                <span class='menu-title'>Accesos</span>
              </a>
            </li>

            <li class='nav-item " . ($menuActual === 'pensionados' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=pensionados'>
                <span class='icon-bg'>
                  <i class='mdi mdi-account-group menu-icon'></i>
                </span>
                <span class='menu-title'>Pensionados</span>
              </a>
            </li>

            <li class='nav-item " . ($menuActual === 'control_diario' ? 'active' : '') . "'>
              <a class='nav-link' href='?menu=control_diario'>
                <span class='icon-bg'>
                  <i class='mdi mdi-ticket-confirmation menu-icon'></i>
                </span>
                <span class='menu-title'>Control diario</span>
              </a>
            </li>

          </ul>
        </nav>
    ";
}
?>