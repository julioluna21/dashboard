<?php
session_start();
if(isset($_SESSION['IdUsuarios'])){
$modulosAcceso=explode(",",$_SESSION['perfil']);
if(in_array("M47",$modulosAcceso)){
include('header.php');
?>
<link href="../public/css/senalizacion.css?v=10" rel="stylesheet">

<div id="page-content-wrapper">
<div class="snl-page">

  <div class="snl-head">
    <div>
      <h1><i class="ti ti-report-search"></i> Reporte de evidencias</h1>
      <p>Avance de la instalación y puntos críticos finalizados, con las fotos de cada señal.</p>
    </div>
    <div class="snl-head-acciones" id="acciones-detalle" style="display:none">
      <button type="button" class="snl-btn snl-btn-sec" id="btnVolver"><i class="ti ti-arrow-left"></i> Volver al listado</button>
    </div>
  </div>

  <div id="rep-listado">
    <div class="snl-kpis snl-kpis-3">
      <div class="snl-kpi snl-kpi-fijo"><span class="snl-kpi-icono fin"><i class="ti ti-circle-check"></i></span><div><span>Puntos finalizados</span><strong id="rep-puntos">0</strong></div></div>
      <div class="snl-kpi snl-kpi-fijo"><span class="snl-kpi-icono total"><i class="ti ti-road-sign"></i></span><div><span>Señales instaladas</span><strong id="rep-senales">0</strong><small>En puntos finalizados</small></div></div>
      <div class="snl-kpi snl-kpi-fijo"><span class="snl-kpi-icono foto"><i class="ti ti-photo"></i></span><div><span>Fotos</span><strong id="rep-fotos">0</strong><small>En puntos finalizados</small></div></div>
    </div>
    <?php include('graficasSenalizacion.php'); ?>

    <div class="snl-card">
      <p class="snl-graf-sub" id="filtro-nota" style="display:none"></p>
      <div class="snl-tabla-wrap">
        <table id="tblreporte" class="display" style="width:100%">
          <thead><tr>
            <th>N.º Punto Crítico</th><th>UF</th><th>RUTA</th><th>PR</th><th>TRAMO</th><th>HALLAZGO</th>
            <th>SEÑALES</th><th>FOTOS</th><th>INSTALACIÓN</th><th>VER</th>
          </tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>

  <div id="rep-detalle" style="display:none">
    <div class="snl-card"><div class="snl-resumen" id="rep-ficha"></div></div>
    <div id="rep-lista-senales"></div>
  </div>

</div>
</div>

<!-- Modal ver foto -->
<div class="modal fade" id="modal-foto" tabindex="-1" role="dialog" aria-labelledby="modal-foto-titulo" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modal-foto-titulo">Evidencia</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <img id="foto-grande" alt="Evidencia">
        <p id="foto-descripcion" style="margin:12px 0 0"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="snl-btn snl-btn-sec" id="btnAnterior"><i class="ti ti-chevron-left"></i> Anterior</button>
        <button type="button" class="snl-btn snl-btn-sec" id="btnSiguiente" style="margin-right:auto">Siguiente <i class="ti ti-chevron-right"></i></button>
        <a class="snl-btn snl-btn-primario" id="btnDescargarFoto" href="#"><i class="ti ti-download"></i> Descargar</a>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
<script type="text/javascript" src="../Ajax/SenalizacionGraficas.js?v=5"></script>
<script type="text/javascript" src="../Ajax/ReporteEvidenciasAjax.js?v=2"></script>
<?php
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
?>
