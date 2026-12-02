<section class="control-diario-indicators" aria-label="Indicadores de Control diario">
    <a class="control-diario-indicator" href="index.php?menu=control_diario&amp;vista=fondo">
        <span class="control-diario-indicator-icon"><i class="mdi mdi-wallet-outline"></i></span>
        <span class="control-diario-indicator-copy">
            <small>Fondo actual</small>
            <strong><?= $fondoControlDiario ? '$' . e(number_format((float) $fondoControlDiario['saldo_actual'], 2)) : 'Sin configurar' ?></strong>
        </span>
    </a>
    <div class="control-diario-indicator">
        <span class="control-diario-indicator-icon"><i class="mdi mdi-ticket-confirmation-outline"></i></span>
        <span class="control-diario-indicator-copy">
            <small>Boletos activos</small>
            <strong><?= (int) $indicadoresControlDiario['boletos_activos'] ?></strong>
        </span>
    </div>
    <div class="control-diario-indicator">
        <span class="control-diario-indicator-icon"><i class="mdi mdi-cash-check"></i></span>
        <span class="control-diario-indicator-copy">
            <small>Cobrado hoy</small>
            <strong>$<?= e(number_format((float) $indicadoresControlDiario['cobrado_hoy'], 2)) ?></strong>
        </span>
    </div>
</section>
