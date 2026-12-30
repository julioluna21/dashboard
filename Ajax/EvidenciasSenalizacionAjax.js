var URL_SNL = '../Control/SenalizacionControl.php';
var idActual = 0;
var punto = null;       // respuesta de detallePunto: { punto, senales, min, max, hoy }
var colas = {};         // por señal (consecutivo): { items: [{ file, dataUrl, estado }], fecha, descripcion, subiendo }
var abiertas = {};      // señales desplegadas (consecutivo => true)
var fotoAbierta = null;

// Compresión: lado mayor máx. 1600 px, JPEG. Se baja la calidad hasta que el base64 quede
// por debajo de ~800 KB (el servidor acepta hasta 900 KB y MySQL tiene un límite de 1 MB por consulta).
var MAX_LADO = 1600;
var MAX_BASE64 = 800 * 1024;

function avisar(msg) {
  bootbox.alert({ title: 'Evidencias', message: $('<div>').text(msg).html(), size: 'small' });
}
function esc(v) { return $('<div>').text(v == null ? '' : v).html().replace(/"/g, '&quot;'); }
function post(op, datos, listo) {
  $.post(URL_SNL + '?op=' + op, datos, listo, 'json').fail(function (x) {
    avisar((x.responseJSON && x.responseJSON.msg) || 'Error de comunicación con el servidor.');
  });
}

function init() {
  cargarRegistros(ID_INICIAL);
  $('#filtro-estado').on('change', function () { cargarRegistros(idActual); });
  $('#sel-senalizacion').on('change', function () { seleccionar(parseInt(this.value, 10) || 0); });

  // Las tarjetas se vuelven a pintar, por eso los eventos van delegados en el contenedor
  var $l = $('#lista-senales');
  var num = function (el) { return Number($(el).closest('.snl-senal').data('n')); };
  $l.on('click', '.snl-senal-cab', function () { alternar(num(this)); });
  $l.on('change', 'input[type=file]', function () { agregarArchivos(num(this), this.files); });
  $l.on('dragenter dragover', '.snl-drop', function (e) { e.preventDefault(); $(this).addClass('dragover'); });
  $l.on('dragleave drop', '.snl-drop', function (e) { e.preventDefault(); $(this).removeClass('dragover'); });
  $l.on('drop', '.snl-drop', function (e) { agregarArchivos(num(this), e.originalEvent.dataTransfer.files); });
  $l.on('input change', '.js-fecha', function () { cola(num(this)).fecha = this.value; });
  $l.on('input', '.js-desc', function () { cola(num(this)).descripcion = this.value; });
  $l.on('click', '.js-quitar', function () { cola(num(this)).items.splice($(this).data('i'), 1); pintarSenal(num(this)); });
  $l.on('click', '.js-limpiar', function () { cola(num(this)).items = []; pintarSenal(num(this)); });
  $l.on('click', '.js-subir', function () { subirCola(num(this)); });
  $l.on('click', '.js-guardar-fecha', function () { guardarFecha(num(this)); });
  $l.on('click', '.snl-foto', function () { abrirFoto(num(this), $(this).data('i')); });

  $('#btnGuardarFoto').on('click', guardarDescripcion);
  $('#btnEliminarFoto').on('click', eliminarFoto);
}

/* ------------------------------ Selección del punto crítico ------------------------------ */

function cargarRegistros(seleccionado) {
  $.getJSON(URL_SNL + '?op=buscar&estado=' + $('#filtro-estado').val(), function (r) {
    var $s = $('#sel-senalizacion').empty().append('<option value="">— Selecciona un punto crítico —</option>');
    (r.data || []).forEach(function (o) {
      $s.append($('<option>').val(o.id).text(o.text + ' · ' + (o.total ? o.instaladas + ' de ' + o.total + ' señales' : 'sin señales')));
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
  punto = null;
  colas = {};
  abiertas = {};
  $('#panel-registro').hide();
  $('#sin-seleccion').toggle(!id);
  if (!id) return;
  history.replaceState(null, '', '?id=' + id);
  cargarPunto(true);
}

function cargarPunto(inicial) {
  var id = idActual;
  $.getJSON(URL_SNL + '?op=detallePunto&id=' + id, function (r) {
    if (id !== idActual) return;   // ya se abrió otro punto
    if (!r.ok) { avisar(r.msg); return; }
    punto = r;
    if (inicial) {
      // Se despliegan solas las señales que ya se pueden cargar y están incompletas
      r.senales.forEach(function (s) { if (s.habilitada && !s.completa) abiertas[s.consecutivo] = true; });
    }
    pintarPunto();
    $('#panel-registro').show();
  });
}

/* ------------------------------ Ficha del punto y señales requeridas ------------------------------ */

function pintarPunto() {
  var d = punto.punto;
  var campos = [
    ['N.º Punto Crítico', d.NUMERO], ['UF', d.UF], ['Ruta', d.RUTA_NACIONAL], ['PR', d.PR], ['Tramo', d.TRAMO],
    ['Hallazgo', d.HALLAZGO], ['Esquema PMT', d.ESQUEMA_TIPICO_PMT], ['Longitud', d.LONGITUD],
    ['Coord. Norte', d.COORDENADA_NORTE], ['Coord. Este', d.COORDENADA_ESTE], ['Barrera plástica', Number(d.BARRERA_PLASTICA) || 0]
  ];
  var html = campos.map(function (c) { return '<div><span>' + c[0] + '</span><strong>' + (esc(c[1]) || '—') + '</strong></div>'; }).join('');
  html += '<div><span>Estado</span>' + (d.ESTADO === 'FINALIZADO'
    ? '<span class="snl-badge snl-badge-ok">Finalizado</span>' : '<span class="snl-badge snl-badge-pend">Pendiente</span>') + '</div>';
  $('#resumen-registro').html(html);

  pintarRequeridas();
  $('#lista-senales').empty();
  punto.senales.forEach(function (s) {
    $('#lista-senales').append('<div class="snl-card snl-senal" data-n="' + s.consecutivo + '"></div>');
    pintarSenal(s.consecutivo);
  });
}

function textoRequisitos(s) {
  return Object.keys(s.requisitos).map(function (k) { return k + ': ' + s.requisitos[k]; }).join(' · ');
}

function pintarRequeridas() {
  var senales = punto.senales;
  if (!senales.length) {
    $('#requeridas').html('<div class="snl-vacio"><i class="ti ti-road-sign"></i>Este punto crítico no tiene señales asignadas. Agrega al menos 1 en el módulo Señalización para poder cargar fotos y finalizarlo.</div>');
    return;
  }
  var tipos = [], completas = 0, fotos = 0;
  senales.forEach(function (s) {
    var t = tipos.filter(function (x) { return x.codigo === s.codigo; })[0];
    if (!t) { t = { codigo: s.codigo, requisitos: textoRequisitos(s), total: 0, completas: 0 }; tipos.push(t); }
    t.total++;
    fotos += s.fotos.length;
    if (s.completa) { t.completas++; completas++; }
  });
  var pct = Math.floor(completas * 1000 / senales.length) / 10;
  var html = '<div class="snl-progreso"><strong>' + String(pct).replace('.', ',') + '%</strong><div><span>' + completas + ' de ' + senales.length + ' señales completas · ' +
    fotos + ' fotos cargadas (mínimo ' + senales.length * punto.min + ')</span><div class="snl-barra"><i style="width:' + pct + '%"></i></div></div></div>';
  html += '<div class="snl-tabla-wrap"><table class="snl-req"><thead><tr><th>Señal</th><th>Características</th><th>Cantidad</th><th>Completas</th></tr></thead><tbody>' +
    tipos.map(function (t) {
      return '<tr><td><strong>' + esc(t.codigo) + '</strong></td><td>' + (esc(t.requisitos) || '—') + '</td><td>' + t.total + '</td><td>' + t.completas + ' de ' + t.total + '</td></tr>';
    }).join('') + '</tbody></table></div>';
  if (pct === 100 && punto.punto.ESTADO !== 'FINALIZADO') {
    html += '<div class="snl-aviso snl-aviso-ok">Todas las señales tienen sus fotos. Este punto ya se puede marcar como finalizado en el módulo Señalización.</div>';
  }
  $('#requeridas').html(html);
}

/* ------------------------------ Tarjeta de cada señal ------------------------------ */

function senal(n) { return punto.senales[n - 1]; }
function cola(n) {
  if (!colas[n]) colas[n] = { items: [], fecha: senal(n).fechaInstalacion || punto.hoy, descripcion: '', subiendo: false };
  return colas[n];
}
function alternar(n) { abiertas[n] = !abiertas[n]; pintarSenal(n); }
function urlFoto(id, descargar) { return URL_SNL + '?op=verFoto&idFoto=' + id + (descargar ? '&descargar=1' : ''); }

function pintarSenal(n) {
  var s = senal(n), c = cola(n), total = s.fotos.length, abierta = !!abiertas[n];
  var estado = s.completa ? '<span class="snl-badge snl-badge-ok">Completa · ' + total + ' fotos</span>'
    : '<span class="snl-badge snl-badge-pend">' + (total ? total + ' de ' + punto.min + ' fotos' : 'Sin fotos') + '</span>';
  var html = '<button type="button" class="snl-senal-cab" aria-expanded="' + abierta + '">' +
    '<span class="snl-senal-num">' + n + '</span>' +
    '<span class="snl-senal-tit"><strong>Señal ' + n + ' · ' + esc(s.codigo) + '</strong><small>' + esc(textoRequisitos(s)) + '</small></span>' +
    estado + '<i class="ti ti-chevron-down"></i></button>';
  if (abierta) html += '<div class="snl-senal-cuerpo">' + (s.habilitada ? cuerpoSenal(s, c) :
    '<div class="snl-aviso snl-aviso-info">Primero carga las fotos de la señal ' + esc(s.codigo) + ' anterior.</div>') + '</div>';
  $('.snl-senal[data-n=' + n + ']').html(html);
}

function cuerpoSenal(s, c) {
  var total = s.fotos.length, cupo = punto.max - total;
  var fecha = '<div class="snl-campo snl-senal-fecha"><label for="fecha-' + s.consecutivo + '">Fecha de instalación <span class="req">*</span></label><div>' +
    '<input type="date" class="form-control js-fecha" id="fecha-' + s.consecutivo + '" max="' + punto.hoy + '" value="' + esc(c.fecha) + '">' +
    (s.idEvidencia ? '<button type="button" class="snl-btn snl-btn-sec js-guardar-fecha">Actualizar fecha</button>' : '') + '</div></div>';
  var html = fecha;

  if (total) {
    html += '<div class="snl-galeria">' + s.fotos.map(function (f, i) {
      return '<button type="button" class="snl-foto" data-i="' + i + '"><img loading="lazy" src="' + urlFoto(f.id) + '" alt="Foto ' + (i + 1) + ' de la señal ' + s.consecutivo + '">' +
        '<div><strong>' + (esc(f.descripcion) || esc(f.nombre)) + '</strong></div></button>';
    }).join('') + '</div><p class="snl-ayuda">Cargadas por ' + (esc(s.usuario) || '—') + ' desde el ' + esc(s.fechaCarga) + '</p>';
  }

  if (cupo > 0) {
    html += '<label class="snl-drop"><i class="ti ti-photo-up"></i><span><strong>Arrastra aquí las fotos de la señal ' + s.consecutivo + '</strong> o haz clic para seleccionarlas</span>' +
      '<small>Mínimo ' + punto.min + ' y máximo ' + punto.max + ' fotos por señal · JPG, PNG o WEBP</small>' +
      '<input type="file" accept="image/jpeg,image/png,image/webp" multiple' + (c.subiendo ? ' disabled' : '') + '></label>';
  }
  if (c.items.length) {
    html += '<div class="snl-cola">' + c.items.map(function (it, i) {
      return '<div class="snl-cola-item">' + (it.dataUrl ? '<img src="' + it.dataUrl + '" alt="">' : '') +
        '<span class="snl-cola-estado">' + esc(it.estado) + '</span>' +
        (c.subiendo ? '' : '<button type="button" class="snl-cola-quitar js-quitar" title="Quitar" data-i="' + i + '">&times;</button>') + '</div>';
    }).join('') + '</div>' +
    '<div class="snl-campo" style="margin-top:12px"><label for="desc-' + s.consecutivo + '">Descripción (opcional, aplica a las fotos de este cargue)</label>' +
    '<input type="text" class="form-control js-desc" id="desc-' + s.consecutivo + '" maxlength="500" value="' + esc(c.descripcion) + '"></div>' +
    '<div class="snl-form-pie" style="margin-top:12px"><div class="snl-form-pie-botones">' +
    '<button type="button" class="snl-btn snl-btn-sec js-limpiar"' + (c.subiendo ? ' disabled' : '') + '>Quitar todas</button>' +
    '<button type="button" class="snl-btn snl-btn-primario js-subir"' + (c.subiendo ? ' disabled' : '') + '>' +
    (c.subiendo ? '<i class="fa fa-spinner fa-spin"></i> Guardando…' : '<i class="ti ti-device-floppy"></i> Guardar fotos de la señal ' + s.consecutivo) + '</button></div></div>';
  }
  return html;
}

function guardarFecha(n) {
  var s = senal(n), f = cola(n).fecha;
  post('editarFecha', { idEvidencia: s.idEvidencia, fechaInstalacion: f }, function (r) {
    avisar(r.msg);
    if (r.ok) s.fechaInstalacion = f;
  });
}

/* ------------------------------ Foto ------------------------------ */

function abrirFoto(n, i) {
  var s = senal(n);
  fotoAbierta = s.fotos[i];
  $('#foto-grande').attr('src', urlFoto(fotoAbierta.id));
  $('#modal-foto-titulo').text('Señal ' + n + ' · ' + s.codigo + ' — foto ' + (i + 1) + ' de ' + s.fotos.length);
  $('#foto-descripcion').val(fotoAbierta.descripcion);
  $('#foto-meta').text('Instalada el ' + s.fechaInstalacion);
  $('#btnDescargarFoto').attr('href', urlFoto(fotoAbierta.id, true));
  $('#modal-foto').modal('show');
}

function guardarDescripcion() {
  if (!fotoAbierta) return;
  post('editarFoto', { idFoto: fotoAbierta.id, descripcion: $('#foto-descripcion').val() }, function (r) {
    if (!r.ok) { avisar(r.msg); return; }
    $('#modal-foto').modal('hide');
    cargarPunto();
  });
}

function eliminarFoto() {
  if (!fotoAbierta) return;
  bootbox.confirm({
    message: '¿Eliminar esta foto? No se puede deshacer.',
    buttons: { confirm: { label: 'Eliminar', className: 'btn-danger' }, cancel: { label: 'Cancelar' } },
    callback: function (ok) {
      if (!ok) return;
      post('eliminarFoto', { idFoto: fotoAbierta.id }, function (r) {
        if (!r.ok) { avisar(r.msg); return; }
        $('#modal-foto').modal('hide');
        cargarPunto();
        cargarRegistros(idActual);
      });
    }
  });
}

/* ------------------------------ Cola de carga (una por señal) ------------------------------ */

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

function agregarArchivos(n, files) {
  var c = cola(n), id = idActual, omitidas = 0;
  if (c.subiendo) return;
  var cupo = punto.max - senal(n).fotos.length - c.items.length;
  var repintar = function () { if (id === idActual && punto) pintarSenal(n); };
  Array.prototype.forEach.call(files, function (f) {
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { avisar('"' + f.name + '" no es una imagen JPG, PNG o WEBP.'); return; }
    if (cupo <= 0) { omitidas++; return; }
    cupo--;
    var item = { file: f, dataUrl: null, estado: 'Comprimiendo…' };
    c.items.push(item);
    comprimir(f).then(function (d) {
      item.dataUrl = d;
      item.estado = Math.round(d.length * 0.75 / 1024) + ' KB';
    }).catch(function () { item.estado = 'Error'; }).then(repintar);
  });
  repintar();
  if (omitidas) avisar('Máximo ' + punto.max + ' fotos por señal. Se omitieron ' + omitidas + ' imagen(es).');
}

// Sube una imagen por petición para no superar el límite de tamaño de MySQL.
// La primera crea el registro de la señal; las demás se asocian al id que devuelve.
function subirCola(n) {
  var s = senal(n), c = cola(n), id = idActual;
  var pendientes = c.items.filter(function (it) { return it.dataUrl; });
  if (c.items.some(function (it) { return it.estado === 'Comprimiendo…'; })) { avisar('Espera un momento: aún se están preparando las fotos.'); return; }
  if (!pendientes.length) { avisar('No hay imágenes listas para guardar.'); return; }
  if (!c.fecha) { avisar('Indica la fecha de instalación de la señal.'); return; }
  // Otra señal nueva del mismo tipo subiendo a la vez cambiaría la numeración
  if (Object.keys(colas).some(function (k) { return colas[k].subiendo; })) { avisar('Espera a que termine de guardarse la otra señal.'); return; }

  var idEvidencia = s.idEvidencia, errores = 0, motivo = '';
  var repintar = function () { if (id === idActual && punto) pintarSenal(n); };
  c.subiendo = true;

  var siguiente = function (k) {
    if (k >= pendientes.length) {
      c.subiendo = false;
      c.items = c.items.filter(function (it) { return it.estado !== 'Guardada'; });
      if (!c.items.length) c.descripcion = '';
      if (id === idActual) { repintar(); cargarPunto(); cargarRegistros(idActual); }
      if (errores) avisar(errores + ' foto(s) no se pudieron guardar. Quedan en la lista para reintentar.' + (motivo ? ' ' + motivo : ''));
      return;
    }
    var it = pendientes[k];
    it.estado = 'Subiendo…'; repintar();
    $.ajax({
      url: URL_SNL + '?op=subirFoto', type: 'POST', dataType: 'json',
      data: {
        idSenalizacion: id, tipo: s.tipo, idEvidencia: idEvidencia, fechaInstalacion: c.fecha,
        imagen: it.dataUrl, nombre: it.file.name.replace(/\.[^.]+$/, '') + '.jpg', descripcion: c.descripcion
      }
    }).done(function (r) {
      it.estado = r.ok ? 'Guardada' : 'Error';
      if (r.ok) idEvidencia = r.idEvidencia; else { errores++; motivo = r.msg; }
    }).fail(function (x) {
      it.estado = 'Error'; errores++;
      motivo = (x.responseJSON && x.responseJSON.msg) || motivo;
    }).always(function () { siguiente(k + 1); });
  };
  siguiente(0);
}

init();
