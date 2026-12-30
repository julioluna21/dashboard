<?php /* Avance y gráficas que comparten Señalización y Reporte de evidencias. Las pinta Ajax/SenalizacionGraficas.js */ ?>
    <div class="snl-graficas" id="graficas" style="display:none">
      <div class="snl-card">
        <div class="snl-inst-cab">
          <h2 class="snl-graf-tit">Instalación</h2>
          <div class="snl-inst-filtro">
            <label for="filtro-fecha">Ver el día</label>
            <input type="date" class="form-control" id="filtro-fecha" min="2000-01-01">
            <button type="button" class="snl-btn snl-btn-sec" id="filtro-quitar" style="display:none">Ver todo</button>
          </div>
        </div>
        <div id="graf-avance" aria-live="polite"></div>
        <h2 class="snl-graf-tit snl-graf-sep">Estado actual</h2>
        <div id="graf-estado"></div>
      </div>
      <div class="snl-card">
        <h2 class="snl-graf-tit">Señales instaladas por fecha de instalación</h2>
        <p class="snl-graf-sub" id="graf-resumen"></p>
        <div id="graf-alerta"></div>
        <div class="snl-graf-leyenda"><span><i class="linea-real"></i>Acumulado</span><span><i class="linea-total"></i>Total requerido</span><span><i class="g-barra-clave"></i>Instaladas ese día</span></div>
        <div id="graf-inst"></div>
        <details class="snl-graf-tabla"><summary>Ver detalle por día</summary><div class="snl-tabla-wrap" id="graf-dias"></div></details>
      </div>
    </div>
