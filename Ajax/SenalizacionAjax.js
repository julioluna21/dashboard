var URL_SNL = '../Control/SenalizacionControl.php';
var tabla;
var estadoActual = 'TODOS';
var filasCargue = [];

// Orden de las columnas del formato CANT SNL (también se usa para la plantilla)
var COLUMNAS = [
  { campo: 'NUMERO',                     titulo: 'N.º Punto Crítico',                     re: /^(n\.?\s*[ºo°]?\.?|numero)(\s*(de )?punto critico)?$|^punto critico$/ },
  { campo: 'UF',                         titulo: 'UF',                                    re: /^uf$/ },
  { campo: 'RUTA_NACIONAL',              titulo: 'Ruta Nacional',                         re: /ruta/ },
  { campo: 'PR',                         titulo: 'PR',                                    re: /^pr$/ },
  { campo: 'TRAMO',                      titulo: 'Tramo',                                 re: /tramo/ },
  { campo: 'COORDENADA_NORTE',           titulo: 'Coordenada Norte',                      re: /norte/ },
  { campo: 'COORDENADA_ESTE',            titulo: 'Coordenada Este',                       re: /este$|coordenada este/ },
  { campo: 'LONGITUD',                   titulo: 'Longitud',                              re: /longitud/ },
  { campo: 'HALLAZGO',                   titulo: 'hallazgo',                              re: /hallazgo/ },
  { campo: 'ESQUEMA_TIPICO_PMT',         titulo: 'ESQUEMA TÍPICO PMT',                    re: /esquema/ },
  { campo: 'DIAMETRO_SR_30',             titulo: 'Diametro SR-30 (30 km/h)',              re: /diametro/ },
  { campo: 'SR_30',                      titulo: 'SR-30 (30km/h)',                        re: /^sr-?\s?30/ },
  { campo: 'SPP0_26',                    titulo: 'SPP0-26',                               re: /^spp0?-?\s?26/ },
  { campo: 'SPP0_42',                    titulo: 'SPP0-42',                               re: /^spp0?-?\s?42/ },
  { campo: 'SPO_04',                     titulo: 'SPO-04',                                re: /^spo-?\s?04/ },
  { campo: 'TAMANO_SENALES_PREVENTIVAS', titulo: 'TAMAÑO SEÑALES PREVENTIVAS DE OBRA',    re: /preventiv/ },
  { campo: 'MENSAJE_SIO_27',             titulo: 'MESAJE DE SIO-27',                      re: /mensaje|mesaje/ },
  { campo: 'TAMANO_TABLERO_SIO_27',      titulo: 'TAMAÑO TABLERO DE SEÑAL SIO-27',        re: /tablero/ },
  { campo: 'SIO_27',                     titulo: 'SIO-27',                                re: /^sio-?\s?27$/ },
  { campo: 'BARRERA_PLASTICA',           titulo: 'Barrera Plástica (Maletines 200X50X100)', re: /barrera/ }
];
// Cantidades: vacías valen 0. Las cinco primeras son señales; la barrera plástica no.
var CANTIDADES = ['SR_30', 'SPP0_26', 'SPP0_42', 'SPO_04', 'SIO_27', 'BARRERA_PLASTICA'];
var DIAMETRO_SR_30 = 'D 75';   // siempre es el mismo; el servidor también lo asigna
// Orden real del Excel para la plantilla
var ORDEN_PLANTILLA = ['NUMERO','UF','RUTA_NACIONAL','PR','TRAMO','COORDENADA_NORTE','COORDENADA_ESTE','LONGITUD','HALLAZGO',
  'ESQUEMA_TIPICO_PMT','SR_30','DIAMETRO_SR_30','SPP0_26','SPP0_42','SPO_04','TAMANO_SENALES_PREVENTIVAS','SIO_27',
  'MENSAJE_SIO_27','TAMANO_TABLERO_SIO_27','BARRERA_PLASTICA'];

function avisar(msg, titulo) {
  bootbox.alert({ title: titulo || 'Señalización', message: $('<div>').text(msg).html(), size: 'small' });
}

function init() {
  listar('TODOS');
  cargarTotales();

  $('.snl-kpi').on('click', function () {
    $('.snl-kpi').removeClass('activo');
    $(this).addClass('activo');
    listar($(this).data('estado'));
  });

  // Filtro por día de instalación: porcentaje, gráfica, detalle y tabla
  $('#filtro-fecha').on('change', function () {
    var f = this.value;
    if (f && (f < '2000-01-01' || (datosGraf && f > datosGraf.hoy))) return;   // fecha a medio escribir o futura
    filtrarFecha(f);
  });
  $('#filtro-quitar').on('click', function () { filtrarFecha(''); });

  $('#formsenalizacion').on('submit', guardar);
  $('#SR_30').on('input', ponerDiametro);

  // Cargue masivo
  $('#archivo-excel').on('change', function () { if (this.files[0]) leerExcel(this.files[0]); });
  var drop = document.getElementById('drop-excel');
  ['dragenter', 'dragover'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('dragover'); });
  });
  ['dragleave', 'drop'].forEach(function (ev) {
    drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('dragover'); });
  });
  drop.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) leerExcel(e.dataTransfer.files[0]); });
  $('#modal-cargue').on('hidden.bs.modal', reiniciarCargue);
}

/* ------------------------------ Listado ------------------------------ */

function filtrarFecha(f) {
  if (f === fechaFiltro) return;
  fechaFiltro = f;
  $('#filtro-fecha').val(f);
  $('#filtro-quitar').toggle(!!f);
  $('#filtro-nota').toggle(!!f).html(f ? 'Puntos con señales instaladas el <strong>' + fechaCorta(f) + ' ' + f.slice(0, 4) + '</strong>.' : '');
  pintarGraficas();
  listar(estadoActual);
}

function listar(estado) {
  estadoActual = estado;
  tabla = $('#tblsenalizacion').DataTable({
    destroy: true,
    dom: 'Bfrtip',
    buttons: [{ extend: 'excelHtml5', text: '<i class="fa fa-file-excel-o"></i> Exportar', title: 'Senalizacion', exportOptions: { columns: ':not(:last-child)' } }],
    language: {
      search: 'Buscar ',
      info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
      infoEmpty: 'Sin registros',
      infoFiltered: '(filtrado de _MAX_)',
      zeroRecords: 'No hay registros que coincidan',
      emptyTable: fechaFiltro ? 'No hay registros con señales instaladas ese día' : 'Aún no hay registros de señalización',
      paginate: { first: 'Primero', previous: 'Anterior', next: 'Siguiente', last: 'Último' }
    },
    ajax: {
      url: URL_SNL + '?op=listar&estado=' + encodeURIComponent(estado) + '&fecha=' + encodeURIComponent(fechaFiltro),
      type: 'get',
      dataType: 'json',
      error: function (e) { console.log(e.responseText); }
    },
    pageLength: 15,
    order: [[0, 'asc']],
    columnDefs: [
      { targets: [21, 22], orderable: false },
      // La columna Instalación se ordena por el porcentaje (sin señales = -1)
      { targets: 20, render: function (v, tipo) {
          if (tipo !== 'sort' && tipo !== 'type') return v;
          var m = /([\d,]+)%<\/strong>/.exec(v);
          return m ? parseFloat(m[1].replace(',', '.')) : -1;
      } }
    ]
  });
}

function cargarTotales() {
  cargarGraficas();
  $.getJSON(URL_SNL + '?op=totales', function (r) {
    if (!r.ok) return;
    $('#kpi-total').text(r.data.TOTAL || 0);
    $('#kpi-pend').text(r.data.PENDIENTES || 0);
    $('#kpi-fin').text(r.data.FINALIZADOS || 0);
    $('#kpi-pendfoto').text(r.data.PEND_EVIDENCIA || 0);
  });
}

function refrescar() {
  if (tabla) tabla.ajax.reload(null, false);
  cargarTotales();
}

/* ------------------------------ Formulario ------------------------------ */

function mostrarform(flag) {
  $('#formularioregistros').toggle(flag);
  $('#listadoregistros, #acciones-lista').toggle(!flag);
  $('#btnGuardar').prop('disabled', false);
  if (flag) window.scrollTo(0, 0);
}

function nuevo() {
  limpiar();
  $('#form-titulo-texto').text('Nuevo registro');
  mostrarform(true);
  $('#NUMERO').focus();
}

function cancelarform() {
  limpiar();
  mostrarform(false);
}

function limpiar() {
  document.getElementById('formsenalizacion').reset();
  $('#id').val('');
}

function ponerDiametro() {
  $('#DIAMETRO_SR_30').val(Number($('#SR_30').val()) > 0 ? DIAMETRO_SR_30 : '');
}

function guardar(e) {
  e.preventDefault();
  $('#btnGuardar').prop('disabled', true);
  $.ajax({
    url: URL_SNL + '?op=guardar',
    type: 'POST',
    data: new FormData($('#formsenalizacion')[0]),
    contentType: false,
    processData: false,
    dataType: 'json'
  }).done(function (r) {
    avisar(r.msg);
    if (r.ok) { cancelarform(); refrescar(); }
  }).fail(function (x) {
    avisar((x.responseJSON && x.responseJSON.msg) || 'Error de comunicación con el servidor');
  }).always(function () {
    $('#btnGuardar').prop('disabled', false);
  });
}

function mostrar(id) {
  $.post(URL_SNL + '?op=mostrar', { id: id }, function (r) {
    if (!r.ok) { avisar(r.msg); return; }
    limpiar();
    $('#id').val(r.data.ID_SENALIZACION);
    COLUMNAS.forEach(function (c) { $('#' + c.campo).val(r.data[c.campo] === null ? '' : r.data[c.campo]); });
    // Registros anteriores con cantidades vacías: equivalen a 0
    CANTIDADES.forEach(function (c) { if (r.data[c] === null) $('#' + c).val(0); });
    ponerDiametro();
    $('#ESTADO').val(r.data.ESTADO);
    $('#form-titulo-texto').text('Editar registro' + (r.data.NUMERO !== null ? ' N.º ' + r.data.NUMERO : ''));
    mostrarform(true);
  }, 'json');
}

function cambiarEstado(id, estado) {
  bootbox.confirm({
    message: estado === 'FINALIZADO' ? '¿Marcar este registro como finalizado?' : '¿Volver a dejar este registro como pendiente?',
    buttons: { confirm: { label: 'Sí' }, cancel: { label: 'No' } },
    callback: function (ok) {
      if (!ok) return;
      $.post(URL_SNL + '?op=cambiarEstado', { id: id, estado: estado }, function (r) {
        if (!r.ok) avisar(r.msg);
        refrescar();
      }, 'json');
    }
  });
}

function eliminar(id) {
  bootbox.confirm({
    message: '¿Eliminar este registro? También se eliminarán todas sus evidencias. Esta acción no se puede deshacer.',
    buttons: { confirm: { label: 'Eliminar', className: 'btn-danger' }, cancel: { label: 'Cancelar' } },
    callback: function (ok) {
      if (!ok) return;
      $.post(URL_SNL + '?op=eliminar', { id: id }, function (r) {
        avisar(r.msg);
        refrescar();
      }, 'json');
    }
  });
}

/* ------------------------------ Cargue masivo ------------------------------ */

function normalizarTexto(v) {
  return String(v == null ? '' : v).normalize('NFD').replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ').trim().toLowerCase();
}

function mensajeCargue(tipo, html) {
  $('#cargue-resultado').html('<div class="snl-aviso snl-aviso-' + tipo + '">' + html + '</div>');
}

function reiniciarCargue() {
  filasCargue = [];
  $('#archivo-excel').val('');
  $('#cargue-resultado').empty();
  $('#cargue-preview').hide().empty();
  $('#btnCargar').prop('disabled', true).html('<i class="fa fa-upload"></i> Cargar registros');
}

// Busca la fila de encabezados (la que contiene "hallazgo") y asocia cada columna a un campo
function mapearEncabezados(filas) {
  for (var i = 0; i < Math.min(filas.length, 30); i++) {
    var fila = filas[i] || [];
    if (!fila.some(function (c) { return normalizarTexto(c) === 'hallazgo'; })) continue;
    var mapa = {};
    fila.forEach(function (celda, col) {
      var t = normalizarTexto(celda);
      if (!t) return;
      for (var k = 0; k < COLUMNAS.length; k++) {
        if (mapa[COLUMNAS[k].campo] === undefined && COLUMNAS[k].re.test(t)) { mapa[COLUMNAS[k].campo] = col; break; }
      }
    });
    return { filaEncabezado: i, mapa: mapa };
  }
  return null;
}

function leerExcel(archivo) {
  reiniciarCargue();
  if (!/\.(xlsx|xls)$/i.test(archivo.name)) { mensajeCargue('error', 'El archivo debe ser Excel (.xlsx o .xls).'); return; }
  if (typeof XLSX === 'undefined') { mensajeCargue('error', 'No se pudo cargar el lector de Excel. Revisa la conexión a internet.'); return; }

  mensajeCargue('info', '<i class="fa fa-spinner fa-spin"></i> Leyendo ' + $('<b>').text(archivo.name).prop('outerHTML') + '…');
  var lector = new FileReader();
  lector.onload = function (ev) {
    try {
      var libro = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
      // Preferir la hoja "CANT SNL"; si no, la primera que tenga encabezado "hallazgo"
      var nombres = libro.SheetNames.slice().sort(function (a, b) {
        return (/cant\s*snl/i.test(b) ? 1 : 0) - (/cant\s*snl/i.test(a) ? 1 : 0);
      });
      var hoja = null, filas = null, enc = null;
      for (var h = 0; h < nombres.length; h++) {
        filas = XLSX.utils.sheet_to_json(libro.Sheets[nombres[h]], { header: 1, raw: true, defval: null, blankrows: false });
        enc = mapearEncabezados(filas);
        if (enc && enc.mapa.HALLAZGO !== undefined) { hoja = nombres[h]; break; }
      }
      if (!hoja) { mensajeCargue('error', 'No se encontró una hoja con el formato CANT SNL (columna "hallazgo").'); return; }

      var faltantes = COLUMNAS.filter(function (c) { return enc.mapa[c.campo] === undefined; }).map(function (c) { return c.titulo; });

      // Celdas combinadas: el valor queda solo en la primera fila del grupo (igual que el Excel, los totales cuadran)
      filasCargue = [];
      for (var i = enc.filaEncabezado + 1; i < filas.length; i++) {
        var f = filas[i] || [];
        var reg = {};
        COLUMNAS.forEach(function (c) {
          var v = enc.mapa[c.campo] !== undefined ? f[enc.mapa[c.campo]] : null;
          reg[c.campo] = v == null ? '' : String(v).replace(/\s+/g, ' ').trim();
        });
        // Omitir filas sin identificación (p. ej. la fila de totales al final)
        if (!reg.NUMERO && !reg.UF && !reg.HALLAZGO) continue;
        filasCargue.push(reg);
      }

      // El N.º de punto crítico es obligatorio en todas las filas
      if (enc.mapa.NUMERO === undefined) {
        filasCargue = [];
        mensajeCargue('error', 'El archivo no tiene la columna "N.º Punto Crítico", que es obligatoria.');
        return;
      }
      var sinNumero = filasCargue.filter(function (r) { return !(Number(r.NUMERO) >= 1); });
      if (sinNumero.length) {
        var detalle = sinNumero.slice(0, 5).map(function (r) {
          return '<li>' + $('<span>').text([r.UF, r.PR && 'PR ' + r.PR, r.HALLAZGO].filter(Boolean).join(' · ') || 'N.º "' + r.NUMERO + '"').html() + '</li>';
        }).join('');
        if (sinNumero.length > 5) detalle += '<li>y ' + (sinNumero.length - 5) + ' más</li>';
        filasCargue = [];
        mensajeCargue('error', sinNumero.length + ' fila(s) sin N.º de punto crítico válido. Complétalas en el Excel y vuelve a cargarlo:<ul style="margin:6px 0 0;padding-left:18px">' + detalle + '</ul>');
        return;
      }

      // Cantidades vacías (o "-") valen 0
      var incompletas = [];
      filasCargue.forEach(function (r) {
        CANTIDADES.forEach(function (c) { if (r[c] === '' || r[c] === '-') r[c] = '0'; });
        var malas = CANTIDADES.filter(function (c) { return !/^\d{1,4}$/.test(r[c]); });
        if (malas.length) incompletas.push('N.º ' + r.NUMERO + ' (' + [r.UF, r.PR && 'PR ' + r.PR].filter(Boolean).join(', ') + '): ' + malas.map(function (c) { return c === 'BARRERA_PLASTICA' ? 'Barrera plástica' : c.replace('_', '-'); }).join(', '));
      });
      if (incompletas.length) {
        filasCargue = [];
        mensajeCargue('error', incompletas.length + ' fila(s) con cantidades no válidas (deben ser números enteros desde 0). Corrígelas en el Excel y vuelve a cargarlo:' +
          '<ul class="snl-lista-error">' + incompletas.map(function (t) { return '<li>' + $('<span>').text(t).html() + '</li>'; }).join('') + '</ul>');
        return;
      }

      if (!filasCargue.length) { mensajeCargue('error', 'La hoja "' + hoja + '" no tiene registros para cargar.'); return; }

      var html = '<i class="fa fa-check-circle"></i> Hoja <b>' + $('<span>').text(hoja).html() + '</b>: ' + filasCargue.length + ' registros listos para cargar.';
      if (faltantes.length) html += '<br><small>Columnas no encontradas (quedarán vacías): ' + $('<span>').text(faltantes.join(', ')).html() + '</small>';
      // Entran, pero no se podrán finalizar hasta asignarles una señal
      var sinSenales = filasCargue.filter(function (r) { return !CANTIDADES.slice(0, 5).some(function (c) { return Number(r[c]) > 0; }); });
      if (sinSenales.length) {
        html += '<br><b>' + sinSenales.length + ' punto(s) sin señales:</b> N.º ' + $('<span>').text(sinSenales.map(function (r) { return r.NUMERO; }).join(', ')).html() +
          '.<br><small>Se cargarán, pero no se podrán finalizar hasta agregarles al menos 1 señal por instalar.</small>';
      }
      mensajeCargue(faltantes.length || sinSenales.length ? 'info' : 'ok', html);
      pintarVistaPrevia();
      $('#btnCargar').prop('disabled', false);
    } catch (err) {
      console.error(err);
      mensajeCargue('error', 'No se pudo leer el archivo. Verifica que sea un Excel válido.');
    }
  };
  lector.readAsArrayBuffer(archivo);
}

function pintarVistaPrevia() {
  var campos = ['NUMERO', 'UF', 'PR', 'TRAMO', 'HALLAZGO', 'ESQUEMA_TIPICO_PMT', 'SR_30', 'SPP0_26', 'SPP0_42', 'SPO_04', 'SIO_27', 'BARRERA_PLASTICA'];
  var tit = { NUMERO: 'N.º', ESQUEMA_TIPICO_PMT: 'PMT', BARRERA_PLASTICA: 'BARRERA', SR_30: 'SR-30', SPP0_26: 'SPP0-26', SPP0_42: 'SPP0-42', SPO_04: 'SPO-04', SIO_27: 'SIO-27' };
  var $t = $('<table class="table table-sm table-striped"><thead><tr></tr></thead><tbody></tbody></table>');
  campos.forEach(function (c) { $t.find('thead tr').append($('<th>').text(tit[c] || c)); });
  filasCargue.slice(0, 50).forEach(function (r) {
    var $tr = $('<tr>');
    campos.forEach(function (c) { $tr.append($('<td>').text(r[c])); });
    $t.find('tbody').append($tr);
  });
  $('#cargue-preview').empty().append($t).show();
  if (filasCargue.length > 50) $('#cargue-preview').append('<div class="p-2 text-muted" style="font-size:12px">Vista previa de las primeras 50 filas.</div>');
}

function confirmarCargue() {
  if (!filasCargue.length) return;
  $('#btnCargar').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Cargando…');
  $.ajax({
    url: URL_SNL + '?op=cargueMasivo',
    type: 'POST',
    data: { filas: JSON.stringify(filasCargue) },
    dataType: 'json'
  }).done(function (r) {
    mensajeCargue(r.ok ? 'ok' : 'error', $('<span>').text(r.msg).html());
    $('#cargue-preview').hide();
    filasCargue = [];
    $('#btnCargar').html('<i class="fa fa-check"></i> Listo');
    refrescar();
  }).fail(function (x) {
    mensajeCargue('error', (x.responseJSON && x.responseJSON.msg) || 'Error de comunicación con el servidor.');
    $('#btnCargar').prop('disabled', false).html('<i class="fa fa-upload"></i> Cargar registros');
  });
}

function descargarPlantilla() {
  if (typeof XLSX === 'undefined') { avisar('No se pudo cargar el generador de Excel.'); return; }
  var porCampo = {};
  COLUMNAS.forEach(function (c) { porCampo[c.campo] = c.titulo; });
  var ws = XLSX.utils.aoa_to_sheet([ORDEN_PLANTILLA.map(function (c) { return porCampo[c]; })]);
  var wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'CANT SNL');
  XLSX.writeFile(wb, 'Plantilla_CANT_SNL.xlsx');
}

init();
