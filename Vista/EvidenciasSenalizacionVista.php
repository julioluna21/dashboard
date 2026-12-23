<?php
session_start();
if(isset($_SESSION['IdUsuarios'])){
$modulosAcceso=explode(",",$_SESSION['perfil']);
if(in_array("M46",$modulosAcceso)){
include('header.php');
?>
<link href="../public/css/senalizacion.css?v=3" rel="stylesheet">

<div id="page-content-wrapper">
<div class="snl-page">

  <div class="snl-head">
    <div>
      <h1><i class="ti ti-camera"></i> Evidencias de señalización</h1>
      <p>Registro fotográfico asociado a cada cargue de señalización.</p>
    </div>
    <?php if(in_array("M45",$modulosAcceso)){ ?>
    <div class="snl-head-acciones">
      <a class="snl-btn snl-btn-sec" href="SenalizacionVista.php"><i class="ti ti-road-sign"></i> Ir a Señalización</a>
    </div>
    <?php } ?>
  </div>

  <div class="snl-card">
    <div class="snl-selector">
      <div class="snl-campo">
        <label for="filtro-estado">Estado</label>
        <select class="form-control" id="filtro-estado">
          <option value="TODOS">Todos</option>
          <option value="PENDIENTE">Pendientes</option>
          <option value="FINALIZADO">Finalizados</option>
        </select>
      </div>
      <div class="snl-campo">
        <label for="sel-senalizacion">Registro de señalización</label>
        <select class="form-control" id="sel-senalizacion" style="width:100%"></select>
      </div>
    </div>
  </div>

  <div id="panel-registro" style="display:none">
    <div class="snl-card">
      <div class="snl-resumen" id="resumen-registro"></div>
    </div>

    <div class="snl-card">
      <div class="snl-form-seccion" style="margin-bottom:0">
        <h3><i class="ti ti-upload"></i> Cargar evidencias</h3>
        <label class="snl-drop" id="drop-fotos">
          <i class="ti ti-photo-up"></i>
          <span><strong>Arrastra las fotos aquí</strong> o haz clic para seleccionarlas</span>
          <small>Mínimo 4 y máximo 6 fotos por registro · JPG, PNG o WEBP · se comprimen automáticamente antes de guardarse</small>
          <input type="file" id="archivo-fotos" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        <div class="snl-cola" id="cola-fotos"></div>
        <div id="zona-subir" style="display:none; margin-top:12px">
          <div class="snl-campo">
            <label for="descripcion-fotos">Descripción (opcional, aplica a todas las fotos de este cargue)</label>
            <input type="text" class="form-control" id="descripcion-fotos" maxlength="500" placeholder="Ej: Instalación de señales SIO-27 en PR 58">
          </div>
          <div class="snl-form-pie">
            <div class="snl-form-pie-botones">
            <button type="button" class="snl-btn snl-btn-sec" onclick="limpiarCola()">Quitar todas</button>
            <button type="button" class="snl-btn snl-btn-primario" id="btnSubir" onclick="subirCola()"><i class="ti ti-device-floppy"></i> Guardar evidencias</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="snl-card">
      <div class="snl-form-seccion" style="margin-bottom:12px"><h3><i class="ti ti-photo"></i> Evidencias cargadas <span id="total-evidencias"></span></h3></div>
      <div class="snl-galeria" id="galeria"></div>
    </div>
  </div>

  <div class="snl-card snl-vacio" id="sin-seleccion">
    <i class="ti ti-photo-search"></i>
    Selecciona un registro de señalización para ver y cargar sus evidencias.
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
        <div class="snl-campo" style="margin-top:14px">
          <label for="foto-descripcion">Descripción</label>
          <input type="text" class="form-control" id="foto-descripcion" maxlength="500">
        </div>
        <small class="text-muted" id="foto-meta"></small>
      </div>
      <div class="modal-footer">
        <button type="button" class="snl-btn snl-btn-sec snl-btn-peligro" id="btnEliminarFoto" style="margin-right:auto"><i class="ti ti-trash"></i> Eliminar</button>
        <a class="snl-btn snl-btn-sec" id="btnDescargarFoto" href="#"><i class="ti ti-download"></i> Descargar</a>
        <button type="button" class="snl-btn snl-btn-primario" id="btnGuardarFoto"><i class="ti ti-device-floppy"></i> Guardar descripción</button>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
<script>var ID_INICIAL = <?php echo isset($_GET['id']) ? (int)$_GET['id'] : 0; ?>;</script>
<script type="text/javascript" src="../Ajax/EvidenciasSenalizacionAjax.js?v=3"></script>
<?php
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
?>
