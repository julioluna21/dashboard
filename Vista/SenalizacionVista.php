<?php
session_start();
if(isset($_SESSION['IdUsuarios'])){
$modulosAcceso=explode(",",$_SESSION['perfil']);
if(in_array("M45",$modulosAcceso)){
include('header.php');
?>
<link href="../public/css/senalizacion.css?v=9" rel="stylesheet">

<div id="page-content-wrapper">
<div class="snl-page">

  <div class="snl-head">
    <div>
      <h1><i class="ti ti-road-sign"></i> Señalización</h1>
      <p>Cantidades de señalización (CANT SNL) por hallazgo y esquema PMT.</p>
    </div>
    <div class="snl-head-acciones" id="acciones-lista">
      <button type="button" class="snl-btn snl-btn-sec" data-toggle="modal" data-target="#modal-cargue"><i class="ti ti-file-upload"></i> Cargue masivo</button>
      <button type="button" class="snl-btn snl-btn-primario" onclick="nuevo()"><i class="ti ti-plus"></i> Nuevo registro</button>
    </div>
  </div>

  <!-- Formulario (crear / editar) -->
  <div class="snl-card" id="formularioregistros" style="display:none">
    <form id="formsenalizacion" class="snl-form" autocomplete="off">
      <input type="hidden" name="id" id="id">

      <div class="snl-form-titulo">
        <h2><i class="ti ti-edit"></i> <span id="form-titulo-texto">Nuevo registro</span></h2>
      </div>

      <div class="snl-form-seccion">
        <h3><i class="ti ti-map-pin"></i> Ubicación</h3>
        <div class="snl-grid">
          <div class="snl-campo"><label for="NUMERO">N.º Punto Crítico <span class="req">*</span></label><input type="number" class="form-control" name="NUMERO" id="NUMERO" min="1" step="1" required></div>
          <div class="snl-campo"><label for="UF">UF <span class="req">*</span></label><input type="text" class="form-control" name="UF" id="UF" list="lst-uf" maxlength="20" required></div>
          <div class="snl-campo"><label for="RUTA_NACIONAL">Ruta nacional</label><input type="text" class="form-control" name="RUTA_NACIONAL" id="RUTA_NACIONAL" list="lst-ruta" maxlength="20"></div>
          <div class="snl-campo"><label for="PR">PR</label><input type="text" class="form-control" name="PR" id="PR" maxlength="20"></div>
          <div class="snl-campo snl-ancho-2"><label for="TRAMO">Tramo</label><input type="text" class="form-control" name="TRAMO" id="TRAMO" list="lst-tramo" maxlength="150"></div>
          <div class="snl-campo"><label for="COORDENADA_NORTE">Coordenada Norte</label><input type="number" step="0.001" class="form-control" name="COORDENADA_NORTE" id="COORDENADA_NORTE"></div>
          <div class="snl-campo"><label for="COORDENADA_ESTE">Coordenada Este</label><input type="number" step="0.001" class="form-control" name="COORDENADA_ESTE" id="COORDENADA_ESTE"></div>
        </div>
      </div>

      <div class="snl-form-seccion">
        <h3><i class="ti ti-alert-triangle"></i> Hallazgo</h3>
        <div class="snl-grid">
          <div class="snl-campo snl-ancho-2"><label for="HALLAZGO">Hallazgo <span class="req">*</span></label><input type="text" class="form-control" name="HALLAZGO" id="HALLAZGO" list="lst-hallazgo" maxlength="255" required></div>
          <div class="snl-campo"><label for="ESQUEMA_TIPICO_PMT">Esquema típico PMT</label><input type="text" class="form-control" name="ESQUEMA_TIPICO_PMT" id="ESQUEMA_TIPICO_PMT" list="lst-esquema" maxlength="50"></div>
          <div class="snl-campo"><label for="LONGITUD">Longitud (m)</label><input type="text" class="form-control" name="LONGITUD" id="LONGITUD" maxlength="20" placeholder="Ej: 50 o -"></div>
        </div>
      </div>

      <div class="snl-form-seccion">
        <h3><i class="ti ti-traffic-cone"></i> Señales y elementos</h3>
        <p class="snl-ayuda">Asigna al menos 1 señal por instalar. Las cantidades que dejes vacías se guardan como 0. En Evidencias se pedirán mínimo 4 fotos por cada señal.</p>
        <div class="snl-grid">
          <div class="snl-campo"><label for="SR_30" title="SR-30 (30 km/h)">SR-30 (30 km/h)</label><input type="number" min="0" max="9999" step="1" class="form-control" name="SR_30" id="SR_30" placeholder="Cantidad"></div>
          <div class="snl-campo"><label for="DIAMETRO_SR_30" title="Diámetro SR-30 (30 km/h)">Diámetro SR-30</label><input type="text" class="form-control" name="DIAMETRO_SR_30" id="DIAMETRO_SR_30" readonly tabindex="-1" placeholder="No aplica"></div>
          <div class="snl-campo"><label for="SPP0_26">SPP0-26</label><input type="number" min="0" max="9999" step="1" class="form-control" name="SPP0_26" id="SPP0_26" placeholder="Cantidad"></div>
          <div class="snl-campo"><label for="SPP0_42">SPP0-42</label><input type="number" min="0" max="9999" step="1" class="form-control" name="SPP0_42" id="SPP0_42" placeholder="Cantidad"></div>
          <div class="snl-campo"><label for="SPO_04">SPO-04</label><input type="number" min="0" max="9999" step="1" class="form-control" name="SPO_04" id="SPO_04" placeholder="Cantidad"></div>
          <div class="snl-campo"><label for="TAMANO_SENALES_PREVENTIVAS" title="Tamaño señales preventivas de obra">Tamaño señales preventivas</label><input type="text" class="form-control" name="TAMANO_SENALES_PREVENTIVAS" id="TAMANO_SENALES_PREVENTIVAS" list="lst-tamprev" maxlength="50"></div>
          <div class="snl-campo"><label for="SIO_27">SIO-27</label><input type="number" min="0" max="9999" step="1" class="form-control" name="SIO_27" id="SIO_27" placeholder="Cantidad"></div>
          <div class="snl-campo"><label for="BARRERA_PLASTICA" title="Barrera plástica (maletines 200x50x100)">Barrera plástica</label><input type="number" min="0" max="9999" step="1" class="form-control" name="BARRERA_PLASTICA" id="BARRERA_PLASTICA" placeholder="Maletines"></div>
          <div class="snl-campo snl-ancho-2"><label for="MENSAJE_SIO_27">Mensaje SIO-27</label><input type="text" class="form-control" name="MENSAJE_SIO_27" id="MENSAJE_SIO_27" list="lst-mensaje" maxlength="255"></div>
          <div class="snl-campo snl-ancho-2"><label for="TAMANO_TABLERO_SIO_27" title="Tamaño tablero de señal SIO-27">Tamaño tablero SIO-27</label><input type="text" class="form-control" name="TAMANO_TABLERO_SIO_27" id="TAMANO_TABLERO_SIO_27" list="lst-tablero" maxlength="100"></div>
        </div>
      </div>

      <div class="snl-form-pie">
        <div class="snl-campo">
          <label for="ESTADO">Estado</label>
          <select class="form-control" name="ESTADO" id="ESTADO">
            <option value="PENDIENTE">Pendiente</option>
            <option value="FINALIZADO">Finalizado</option>
          </select>
        </div>
        <div class="snl-form-pie-botones">
          <button type="button" class="snl-btn snl-btn-sec" onclick="cancelarform()"><i class="ti ti-arrow-left"></i> Cancelar</button>
          <button type="submit" class="snl-btn snl-btn-primario" id="btnGuardar"><i class="ti ti-device-floppy"></i> Guardar</button>
        </div>
      </div>
    </form>
  </div>

  <!-- Listado -->
  <div id="listadoregistros">
    <div class="snl-kpis snl-kpis-4">
      <button type="button" class="snl-kpi activo" data-estado="TODOS">
        <span class="snl-kpi-icono total"><i class="ti ti-list-details"></i></span>
        <div><span>Total registros</span><strong id="kpi-total">0</strong></div>
      </button>
      <button type="button" class="snl-kpi" data-estado="PENDIENTE">
        <span class="snl-kpi-icono pend"><i class="ti ti-clock-hour-4"></i></span>
        <div><span>Pendientes</span><strong id="kpi-pend">0</strong></div>
      </button>
      <button type="button" class="snl-kpi" data-estado="PEND_EVIDENCIA" title="Pendientes que ya tienen evidencia fotográfica cargada. Cada señal requiere mínimo 4 fotos para poder finalizar">
        <span class="snl-kpi-icono foto"><i class="ti ti-photo-check"></i></span>
        <div><span>Pend. con foto</span><strong id="kpi-pendfoto">0</strong></div>
      </button>
      <button type="button" class="snl-kpi" data-estado="FINALIZADO">
        <span class="snl-kpi-icono fin"><i class="ti ti-circle-check"></i></span>
        <div><span>Finalizados</span><strong id="kpi-fin">0</strong></div>
      </button>
    </div>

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

    <div class="snl-card">
      <p class="snl-graf-sub" id="filtro-nota" style="display:none"></p>
      <div class="snl-tabla-wrap">
        <table id="tblsenalizacion" class="display">
          <thead>
            <tr>
              <th>N.º Punto Crítico</th><th>UF</th><th>RUTA</th><th>PR</th><th>TRAMO</th>
              <th>COORD. NORTE</th><th>COORD. ESTE</th><th>LONGITUD</th><th>HALLAZGO</th><th>ESQUEMA PMT</th>
              <th>SR-30</th><th>DIÁM. SR-30</th><th>SPP0-26</th><th>SPP0-42</th><th>SPO-04</th>
              <th>TAMAÑO PREVENTIVAS</th><th>SIO-27</th><th>MENSAJE SIO-27</th><th>TABLERO SIO-27</th><th>BARRERA PLÁST.</th>
              <th>INSTALACIÓN</th><th>ESTADO</th><th>ACCIONES</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

</div>
</div>

<!-- Modal cargue masivo -->
<div class="modal fade" id="modal-cargue" tabindex="-1" role="dialog" aria-labelledby="modal-cargue-titulo" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modal-cargue-titulo"><i class="ti ti-file-upload"></i> Cargue masivo desde Excel</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <p style="font-size:14px;margin-bottom:12px">
          Sube el Excel con la hoja <strong>CANT SNL</strong> (mismas columnas del formato). Los registros que ya existan
          (mismo N.º, UF y coordenadas) se omiten. Todos entran como <strong>Pendiente</strong>.
          Las cantidades vacías se guardan como <strong>0</strong>.
          <a href="#" onclick="descargarPlantilla();return false;">Descargar plantilla</a>
        </p>
        <label class="snl-drop" id="drop-excel">
          <i class="ti ti-file-spreadsheet"></i>
          <span><strong>Arrastra el archivo aquí</strong> o haz clic para seleccionarlo</span>
          <small>.xlsx, .xls</small>
          <input type="file" id="archivo-excel" accept=".xlsx,.xls">
        </label>
        <div id="cargue-resultado"></div>
        <div class="snl-preview" id="cargue-preview" style="display:none"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="snl-btn snl-btn-sec" data-dismiss="modal">Cancelar</button>
        <button type="button" class="snl-btn snl-btn-primario" id="btnCargar" disabled onclick="confirmarCargue()"><i class="ti ti-upload"></i> Cargar registros</button>
      </div>
    </div>
  </div>
</div>

<!-- Sugerencias tomadas del formato CANT SNL -->
<datalist id="lst-uf"><option value="UF1"><option value="UF2"><option value="UF17"></datalist>
<datalist id="lst-ruta"><option value="2503"><option value="25CCB"></datalist>
<datalist id="lst-tramo"><option value="El Estanquillo - Timbío"><option value="Timbío - Popayán"><option value="Variante Occidental de Popayán"></datalist>
<datalist id="lst-hallazgo"><option value="Perdida del talud"><option value="Falla geológica"><option value="Falta de sistema de contención vehicular."><option value="Fisuras en bloque (FB)"><option value="Piel de Cocodrilo"><option value="Sin afectaccion vial"></datalist>
<datalist id="lst-esquema"><option value="TÍPICO 1"><option value="TÍPICO 2"><option value="TÍPICO 3"><option value="TÍPICO 4"><option value="NA"></datalist>
<datalist id="lst-tamprev"><option value="T 75 x75"></datalist>
<datalist id="lst-mensaje"><option value="PRECAUCIÓN TALUD INESTABLE"><option value="HUNDIMIENTO DE CALZADA"><option value="REDUZCA SU VELOCIDAD"></datalist>
<datalist id="lst-tablero"><option value="T= 173.3 X 61.4 Cm"><option value="T= 135.6 X 85 Cm"><option value="T = 129.3 X 58 Cm"></datalist>

<?php include('footer.php'); ?>
<script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
<script type="text/javascript" src="../Ajax/SenalizacionGraficas.js?v=4"></script>
<script type="text/javascript" src="../Ajax/SenalizacionAjax.js?v=9"></script>
<?php
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
?>
