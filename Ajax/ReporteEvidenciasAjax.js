var URL_SNL = '../Control/SenalizacionControl.php';
var senales = [];
var verN = 0, verI = 0;   // señal y foto abiertas en el modal

function avisar(msg) {
  bootbox.alert({ title: 'Reporte de evidencias', message: $('<div>').text(msg).html(), size: 'small' });
}
function esc(v) { return $('<div>').text(v == null ? '' : v).html().replace(/"/g, '&quot;'); }
function urlFoto(id, descargar) { return URL_SNL + '?op=verFoto&idFoto=' + id + (descargar ? '&descargar=1' : ''); }
function fallo(x) { avisar((x.responseJSON && x.responseJSON.msg) || 'Error de comunicación con el servidor.'); }

function init() {
  cargarGraficas('avanceReporte');
  activarFiltroFecha('Puntos finalizados con señales instaladas el', cargarListado);
  cargarListado();

  $('#tblreporte').on('click', '.js-ver', function () { abrirPunto($(this).data('id')); });
  $('#btnVolver').on('click', function () { mostrarDetalle(false); });
  $('#rep-lista-senales').on('click', '.snl-foto', function () {
    abrirFoto(Number($(this).closest('.snl-senal').data('i')), Number($(this).data('i')));
    $('#modal-foto').modal('show');
  });
  $('#btnAnterior').on('click', function () { abrirFoto(verN, verI - 1); });
  $('#btnSiguiente').on('click', function () { abrirFoto(verN, verI + 1); });
}

function cargarListado() {
  var fecha = fechaFiltro;
  $.getJSON(URL_SNL + '?op=reporte&fecha=' + encodeURIComponent(fecha), function (r) {
    if (fecha !== fechaFiltro) return;   // ya se eligió otro día
    if (!r.ok) { avisar(r.msg); return; }
    if (!fecha) {   // las tarjetas son siempre del total
      var suma = function (k) { return r.data.reduce(function (t, x) { return t + x[k]; }, 0); };
      $('#rep-puntos').text(r.data.length);
      $('#rep-senales').text(suma('INSTALADAS'));
      $('#rep-fotos').text(suma('FOTOS'));
    }
    pintarListado(r.data);
  }).fail(fallo);
}

function pintarListado(datos) {
  $('#tblreporte').DataTable({
    destroy: true,
    dom: 'Bfrtip',
    buttons: [{ extend: 'excelHtml5', text: '<i class="fa fa-file-excel-o"></i> Exportar', title: 'Reporte_evidencias', exportOptions: { columns: ':not(:last-child)' } }],
    language: { emptyTable: fechaFiltro ? 'No hay puntos finalizados con señales instaladas ese día' : 'Aún no hay puntos críticos finalizados' },
    data: datos.map(function (d) {
      return [esc(d.NUMERO), esc(d.UF), esc(d.RUTA_NACIONAL), esc(d.PR), esc(d.TRAMO), esc(d.HALLAZGO),
        d.INSTALADAS + ' de ' + d.SENALES, d.FOTOS, esc(d.ULTIMA_INSTALACION) || '—',
        '<button type="button" class="snl-btn snl-btn-sec js-ver" data-id="' + Number(d.ID_SENALIZACION) + '"><i class="ti ti-photo"></i> Ver</button>'];
    }),
    pageLength: 15,
    order: [[0, 'asc']],
    columnDefs: [{ targets: 9, orderable: false }]
  });
}

function mostrarDetalle(flag) {
  $('#rep-detalle, #acciones-detalle').toggle(flag);
  $('#rep-listado').toggle(!flag);
  window.scrollTo(0, 0);
}

function abrirPunto(id) {
  $.getJSON(URL_SNL + '?op=reporteDetalle&id=' + id, function (r) {
    if (!r.ok) { avisar(r.msg); return; }
    var d = r.punto;
    senales = r.senales;
    var completas = senales.filter(function (s) { return s.completa; }).length;
    $('#rep-ficha').html([
      ['N.º Punto Crítico', d.NUMERO], ['UF', d.UF], ['Ruta', d.RUTA_NACIONAL], ['PR', d.PR], ['Tramo', d.TRAMO],
      ['Hallazgo', d.HALLAZGO], ['Esquema PMT', d.ESQUEMA_TIPICO_PMT], ['Longitud', d.LONGITUD],
      ['Coord. Norte', d.COORDENADA_NORTE], ['Coord. Este', d.COORDENADA_ESTE], ['Barrera plástica', Number(d.BARRERA_PLASTICA) || 0],
      ['Señales instaladas', completas + ' de ' + senales.length]
    ].map(function (c) { return '<div><span>' + c[0] + '</span><strong>' + (esc(c[1]) || '—') + '</strong></div>'; }).join(''));

    $('#rep-lista-senales').html(senales.map(function (s, n) {
      var req = Object.keys(s.requisitos).map(function (k) { return k + ': ' + s.requisitos[k]; }).join(' · ');
      return '<div class="snl-card snl-senal" data-i="' + n + '"><div class="snl-senal-cab"><span class="snl-senal-num">' + s.consecutivo + '</span>' +
        '<span class="snl-senal-tit"><strong>Señal ' + s.consecutivo + ' · ' + esc(s.codigo) + '</strong><small>' + esc(req) + '</small></span>' +
        '<span class="snl-senal-instalada">' + (s.fechaInstalacion ? 'Instalada el ' + esc(s.fechaInstalacion) : 'Sin evidencia cargada') + '</span></div>' +
        (s.fotos.length ? '<div class="snl-senal-cuerpo"><div class="snl-galeria">' + s.fotos.map(function (f, i) {
          return '<button type="button" class="snl-foto" data-i="' + i + '"><img loading="lazy" src="' + urlFoto(f.id) + '" alt="Foto ' + (i + 1) + ' de la señal ' + s.consecutivo + '">' +
            (f.descripcion ? '<div><strong>' + esc(f.descripcion) + '</strong></div>' : '') + '</button>';
        }).join('') + '</div></div>' : '') + '</div>';
    }).join(''));
    mostrarDetalle(true);
  }).fail(fallo);
}

function abrirFoto(n, i) {
  var s = senales[n], f = s.fotos[i];
  if (!f) return;
  verN = n; verI = i;
  $('#foto-grande').attr('src', urlFoto(f.id));
  $('#modal-foto-titulo').text('Señal ' + s.consecutivo + ' · ' + s.codigo + ' — foto ' + (i + 1) + ' de ' + s.fotos.length);
  $('#foto-descripcion').text(f.descripcion);
  $('#btnDescargarFoto').attr('href', urlFoto(f.id, true));
  $('#btnAnterior').prop('disabled', i === 0);
  $('#btnSiguiente').prop('disabled', i === s.fotos.length - 1);
}

init();
