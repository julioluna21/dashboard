var URL_SNL = '../Control/SenalizacionControl.php';
var idActual = 0;
var cola = [];          // { file, dataUrl, estado }
var evidencias = [];
var evidenciaAbierta = null;
var minEvid = 4, maxEvid = 6;   // el servidor envía los valores vigentes en listarEvidencias

// Compresión: lado mayor máx. 1600 px, JPEG. Se baja la calidad hasta que el base64 quede
// por debajo de ~800 KB (el servidor acepta hasta 900 KB y MySQL tiene un límite de 1 MB por consulta).
var MAX_LADO = 1600;
var MAX_BASE64 = 800 * 1024;

function avisar(msg) {
  bootbox.alert({ title: 'Evidencias', message: $('<div>').text(msg).html(), size: 'small' });
}
function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }

function init() {
  cargarRegistros(ID_INICIAL);
  $('#filtro-estado').on('change', function () { cargarRegistros(idActual); });
  $('#sel-senalizacion').on('change', function () { seleccionar(parseInt(this.value, 10) || 0); });

  $('#archivo-fotos').on('change', function () { agregarArchivos(this.files); this.value = ''; });
  var drop = document.getElementById('drop-fotos');
  ['dragenter', 'dragover'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('dragover'); });
  });
  drop.addEventListener('drop', function (e) { agregarArchivos(e.dataTransfer.files); });

  $('#btnGuardarFoto').on('click', guardarDescripcion);
  $('#btnEliminarFoto').on('click', eliminarEvidencia);
}

/* ------------------------------ Selección de registro ------------------------------ */

function cargarRegistros(seleccionado) {
  $.getJSON(URL_SNL + '?op=buscar&estado=' + $('#filtro-estado').val(), function (r) {
    var $s = $('#sel-senalizacion').empty().append('<option value="">— Selecciona un registro —</option>');
    (r.data || []).forEach(function (o) {
      $s.append($('<option>').val(o.id).text(o.text + ' · ' + o.total + ' foto(s)'));
    });
    if ($.fn.select2) {
      if ($s.data('select2')) $s.select2('destroy');
      $s.select2({ placeholder: 'Buscar por N.º, UF, PR o hallazgo', width: '100%' });
    }
    if (seleccionado && seleccionado === idActual && $s.find('option[value="' + seleccionado + '"]').length) {
      // Solo refresca los conteos del selector; el registro ya está abierto
      $s.val(String(seleccionado)).trigger('change.select2');
    } else if (seleccionado && $s.find('option[value="' + seleccionado + '"]').length) {
      $s.val(String(seleccionado)).trigger('change');
    } else {
      seleccionar(0);
    }
  });
}

function seleccionar(id) {
  idActual = id;
  evidencias = [];
  limpiarCola();
  if (!id) {
    $('#panel-registro').hide();
    $('#sin-seleccion').show();
    return;
  }
  history.replaceState(null, '', '?id=' + id);
  $.post(URL_SNL + '?op=mostrar', { id: id }, function (r) {
    if (!r.ok) { avisar(r.msg); return; }
    var d = r.data;
    var badge = d.ESTADO === 'FINALIZADO'
      ? '<span class="snl-badge snl-badge-ok">Finalizado</span>'
      : '<span class="snl-badge snl-badge-pend">Pendiente</span>';
    var campos = [
      ['N.º Punto Crítico', d.NUMERO], ['UF', d.UF], ['Ruta', d.RUTA_NACIONAL], ['PR', d.PR], ['Tramo', d.TRAMO],
      ['Hallazgo', d.HALLAZGO], ['Esquema PMT', d.ESQUEMA_TIPICO_PMT], ['Longitud', d.LONGITUD],
      ['Coord. Norte', d.COORDENADA_NORTE], ['Coord. Este', d.COORDENADA_ESTE]
    ];
    var html = campos.map(function (c) { return '<div><span>' + c[0] + '</span><strong>' + (esc(c[1]) || '—') + '</strong></div>'; }).join('');
    html += '<div><span>Estado</span>' + badge + '</div>';
    $('#resumen-registro').html(html);
    $('#sin-seleccion').hide();
    $('#panel-registro').show();
    cargarEvidencias();
  }, 'json');
}

/* ------------------------------ Galería ------------------------------ */

function urlImagen(idEv, descargar) {
  return URL_SNL + '?op=verEvidencia&idEvidencia=' + idEv + (descargar ? '&descargar=1' : '');
}

function cargarEvidencias() {
  $.getJSON(URL_SNL + '?op=listarEvidencias&id=' + idActual, function (r) {
    evidencias = r.data || [];
    minEvid = r.min || minEvid;
    maxEvid = r.max || maxEvid;
    var faltan = minEvid - evidencias.length;
    $('#total-evidencias').text('(' + evidencias.length + ' de ' + maxEvid + (faltan > 0 ? ' · faltan ' + faltan + ' para poder finalizar' : '') + ')');
    var $g = $('#galeria').empty();
    if (!evidencias.length) {
      $g.html('<div class="snl-vacio" style="grid-column:1/-1"><i class="ti ti-photo-off"></i>Este registro aún no tiene evidencias.</div>');
      return;
    }
    evidencias.forEach(function (ev, i) {
      $g.append(
        '<div class="snl-foto" role="button" tabindex="0" onclick="abrirEvidencia(' + i + ')" onkeydown="if(event.key===\'Enter\')abrirEvidencia(' + i + ')">' +
          '<img loading="lazy" src="' + urlImagen(ev.ID_EVIDENCIA) + '" alt="' + esc(ev.NOMBRE_ARCHIVO) + '">' +
          '<div><strong>' + (esc(ev.DESCRIPCION) || esc(ev.NOMBRE_ARCHIVO)) + '</strong><span>' + esc(ev.FECHA_CARGA) + ' · ' + esc(ev.USUARIO_CARGA) + '</span></div>' +
        '</div>'
      );
    });
  });
}

function abrirEvidencia(i) {
  evidenciaAbierta = evidencias[i];
  $('#foto-grande').attr('src', urlImagen(evidenciaAbierta.ID_EVIDENCIA));
  $('#modal-foto-titulo').text(evidenciaAbierta.NOMBRE_ARCHIVO || 'Evidencia');
  $('#foto-descripcion').val(evidenciaAbierta.DESCRIPCION || '');
  $('#foto-meta').text('Cargada el ' + evidenciaAbierta.FECHA_CARGA + (evidenciaAbierta.USUARIO_CARGA ? ' por ' + evidenciaAbierta.USUARIO_CARGA : ''));
  $('#btnDescargarFoto').attr('href', urlImagen(evidenciaAbierta.ID_EVIDENCIA, true));
  $('#modal-foto').modal('show');
}

function guardarDescripcion() {
  if (!evidenciaAbierta) return;
  $.post(URL_SNL + '?op=editarEvidencia', { idEvidencia: evidenciaAbierta.ID_EVIDENCIA, descripcion: $('#foto-descripcion').val() }, function (r) {
    if (!r.ok) { avisar(r.msg); return; }
    $('#modal-foto').modal('hide');
    cargarEvidencias();
  }, 'json');
}

function eliminarEvidencia() {
  if (!evidenciaAbierta) return;
  bootbox.confirm({
    message: '¿Eliminar esta evidencia? No se puede deshacer.',
    buttons: { confirm: { label: 'Eliminar', className: 'btn-danger' }, cancel: { label: 'Cancelar' } },
    callback: function (ok) {
      if (!ok) return;
      $.post(URL_SNL + '?op=eliminarEvidencia', { idEvidencia: evidenciaAbierta.ID_EVIDENCIA }, function (r) {
        if (!r.ok) { avisar(r.msg); return; }
        $('#modal-foto').modal('hide');
        cargarEvidencias();
        cargarRegistros(idActual);
      }, 'json');
    }
  });
}

/* ------------------------------ Cola de carga ------------------------------ */

function comprimir(file) {
  return new Promise(function (resolve, reject) {
    var url = URL.createObjectURL(file);
    var img = new Image();
    img.onload = function () {
      URL.revokeObjectURL(url);
      var escala = Math.min(1, MAX_LADO / Math.max(img.width, img.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(img.width * escala);
      canvas.height = Math.round(img.height * escala);
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';                 // fondo blanco para PNG con transparencia
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      var calidad = 0.8, dataUrl = canvas.toDataURL('image/jpeg', calidad);
      while (dataUrl.length > MAX_BASE64 && calidad > 0.35) {
        calidad -= 0.1;
        dataUrl = canvas.toDataURL('image/jpeg', calidad);
      }
      if (dataUrl.length > MAX_BASE64) { reject(new Error('demasiado grande')); return; }
      resolve(dataUrl);
    };
    img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('no es imagen')); };
    img.src = url;
  });
}

function agregarArchivos(files) {
  var cupo = maxEvid - evidencias.length - cola.length;
  var omitidas = 0;
  Array.prototype.forEach.call(files, function (f) {
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { avisar('"' + f.name + '" no es una imagen JPG, PNG o WEBP.'); return; }
    if (cupo <= 0) { omitidas++; return; }
    cupo--;
    var item = { file: f, dataUrl: null, estado: 'Comprimiendo…' };
    cola.push(item);
    pintarCola();
    comprimir(f).then(function (d) {
      item.dataUrl = d;
      item.estado = Math.round(d.length * 0.75 / 1024) + ' KB';
      pintarCola();
    }).catch(function () {
      item.estado = 'Error';
      pintarCola();
    });
  });
  if (omitidas) avisar('Máximo ' + maxEvid + ' evidencias por registro (ya hay ' + evidencias.length + ' cargadas). Se omitieron ' + omitidas + ' imagen(es).');
}

function pintarCola() {
  var $c = $('#cola-fotos').empty();
  cola.forEach(function (it, i) {
    $c.append(
      '<div class="snl-cola-item">' +
        (it.dataUrl ? '<img src="' + it.dataUrl + '" alt="">' : '') +
        '<span class="snl-cola-estado">' + esc(it.estado) + '</span>' +
        (it.estado !== 'Subiendo…' ? '<button type="button" class="snl-cola-quitar" title="Quitar" onclick="quitarDeCola(' + i + ')">&times;</button>' : '') +
      '</div>'
    );
  });
  $('#zona-subir').toggle(cola.length > 0);
}

function quitarDeCola(i) { cola.splice(i, 1); pintarCola(); }
function limpiarCola() { cola = []; $('#descripcion-fotos').val(''); pintarCola(); }

// Sube una imagen por petición para no superar el límite de tamaño de MySQL
function subirCola() {
  var pendientes = cola.filter(function (it) { return it.dataUrl && it.estado !== 'Guardada'; });
  if (!pendientes.length) { avisar('No hay imágenes listas para guardar.'); return; }
  $('#btnSubir').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Guardando…');
  var desc = $('#descripcion-fotos').val();
  var errores = 0, motivo = '';

  var siguiente = function (k) {
    if (k >= pendientes.length) {
      $('#btnSubir').prop('disabled', false).html('<i class="ti ti-device-floppy"></i> Guardar evidencias');
      cola = cola.filter(function (it) { return it.estado !== 'Guardada'; });
      pintarCola();
      if (!cola.length) $('#descripcion-fotos').val('');
      cargarEvidencias();
      cargarRegistros(idActual);
      if (errores) avisar(errores + ' imagen(es) no se pudieron guardar. Quedan en la lista para reintentar.' + (motivo ? ' ' + motivo : ''));
      return;
    }
    var it = pendientes[k];
    it.estado = 'Subiendo…'; pintarCola();
    var nombre = it.file.name.replace(/\.[^.]+$/, '') + '.jpg';
    $.ajax({
      url: URL_SNL + '?op=subirEvidencia', type: 'POST', dataType: 'json',
      data: { idSenalizacion: idActual, imagen: it.dataUrl, nombre: nombre, descripcion: desc }
    }).done(function (r) {
      it.estado = r.ok ? 'Guardada' : 'Error';
      if (!r.ok) { errores++; motivo = r.msg; }
    }).fail(function () {
      it.estado = 'Error'; errores++;
    }).always(function () {
      pintarCola();
      siguiente(k + 1);
    });
  };
  siguiente(0);
}

init();
