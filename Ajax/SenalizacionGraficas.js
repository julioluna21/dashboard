// Gráficas de Señalización y Reporte de evidencias: estado actual y señales instaladas por día.
// Lo de la meta diaria solo se pinta si el servidor la envía (al reporte del cliente no se envía).
// Los colores salen de senalizacion.css, así cambian solos con el modo oscuro.
var datosGraf = null;
var fechaFiltro = '';   // día elegido (AAAA-MM-DD); vacío = vista general

// op: 'avance' (operación, con meta diaria) o 'avanceReporte' (cliente)
function cargarGraficas(op) {
  $.getJSON(URL_SNL + '?op=' + op, function (r) {
    if (!r.ok) { $('#graficas').hide(); return; }
    datosGraf = r;
    $('#graficas').show();
    $('#filtro-fecha').attr('max', r.hoy);
    pintarGraficas();
  }).fail(function () { $('#graficas').hide(); });
}

// Filtro por día de instalación. nota: texto sobre la tabla; alCambiar: recarga la tabla de cada módulo
function activarFiltroFecha(nota, alCambiar) {
  var filtrar = function (f) {
    if (f === fechaFiltro) return;
    fechaFiltro = f;
    $('#filtro-fecha').val(f);
    $('#filtro-quitar').toggle(!!f);
    $('#filtro-nota').toggle(!!f).html(f ? nota + ' <strong>' + fechaCorta(f) + ' ' + f.slice(0, 4) + '</strong>.' : '');
    pintarGraficas();
    alCambiar();
  };
  $('#filtro-fecha').on('change', function () {
    var f = this.value;
    if (f && (f < '2000-01-01' || (datosGraf && f > datosGraf.hoy))) return;   // fecha a medio escribir o futura
    filtrar(f);
  });
  $('#filtro-quitar').on('click', function () { filtrar(''); });
}

function pintarGraficas() {
  if (!datosGraf) return;
  pintarAvance();
  pintarEstado();
  pintarAlerta();
  pintarInstaladas();
  pintarDias();
}

function pct1(n, total) { return String(total ? Math.floor(n * 1000 / total) / 10 : 0).replace('.', ',') + '%'; }
function fechaCorta(f) {
  var p = f.split('-');
  return Number(p[2]) + ' ' + ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][Number(p[1]) - 1];
}

/* ------------------------------ Instalación (general o del día elegido) ------------------------------ */

function diaFinal() { return fechaFiltro || datosGraf.hoy; }   // último día que se muestra

function pintarAvance() {
  var total = totalSenales(), serie = serieDias(), d = serie[serie.length - 1];
  var n = fechaFiltro ? d.acum : datosGraf.resumen.senales.completas;
  var meta = textoMeta(d) || (d.acum ? 'Ya estaban todas instaladas' : 'Aún no se había instalado ninguna');
  $('#graf-avance').html('<div class="snl-inst-num"><strong>' + pct1(n, total) + '</strong><span>' + n + ' de ' + total + ' señales' +
    (fechaFiltro ? ' acumuladas al ' + fechaCorta(fechaFiltro) : ' instaladas') + '</span></div>' +
    '<div class="snl-barra"><i style="width:' + (total ? Math.min(100, n * 100 / total) : 0) + '%"></i></div>' +
    '<p class="snl-inst-dia"><span>' + (d.fecha === datosGraf.hoy ? 'Instaladas hoy' : 'Instaladas ese día') + ': <strong>' + d.n + '</strong></span>' +
    (datosGraf.metaDiaria ? '<span>Meta diaria de ' + datosGraf.metaDiaria + ': ' + meta + '</span>' : '') + '</p>');
}

/* ------------------------------ Estado actual ------------------------------ */

function barraEstado(titulo, partes) {
  var total = partes.reduce(function (t, p) { return t + p.n; }, 0);
  var texto = partes.map(function (p) { return p.nombre + ': ' + p.n + ' (' + pct1(p.n, total) + ')'; });
  return '<div class="snl-est"><div class="snl-est-cab"><strong>' + titulo + '</strong><span>' + total + ' en total</span></div>' +
    '<div class="snl-est-barra" role="img" aria-label="' + titulo + '. ' + texto.join(', ') + '">' +
    partes.map(function (p, i) { return p.n ? '<i class="' + p.color + '" style="flex-grow:' + p.n + '" title="' + texto[i] + '"></i>' : ''; }).join('') + '</div>' +
    '<ul>' + partes.map(function (p) {
      return '<li><i class="' + p.color + '"></i><span>' + p.nombre + '<small>' + p.ayuda + '</small></span><strong>' + p.n + '</strong><em>' + pct1(p.n, total) + '</em></li>';
    }).join('') + '</ul></div>';
}

function pintarEstado() {
  var p = datosGraf.resumen.puntos, s = datosGraf.resumen.senales;
  $('#graf-estado').html(
    barraEstado('Puntos críticos', [
      { nombre: 'Cerrados', ayuda: 'Finalizados', n: p.cerrados, color: 'g-cerrada' },
      { nombre: 'Abiertos', ayuda: 'Con fotos, sin finalizar', n: p.abiertos, color: 'g-abierta' },
      { nombre: 'Pendientes', ayuda: 'Sin ninguna foto', n: p.pendientes, color: 'g-pendiente' },
      { nombre: 'Sin señales', ayuda: 'Falta asignarles señales', n: p.sinSenales, color: 'g-ninguna' }
    ]) +
    barraEstado('Señales', [
      { nombre: 'Completas', ayuda: 'Mínimo 4 fotos', n: s.completas, color: 'g-cerrada' },
      { nombre: 'Abiertas', ayuda: 'De 1 a 3 fotos', n: s.enProceso, color: 'g-abierta' },
      { nombre: 'Pendientes', ayuda: 'Sin ninguna foto', n: s.sinFotos, color: 'g-pendiente' }
    ])
  );
}

/* ------------------------------ Señales instaladas por día ------------------------------ */

var DIAS_GRAF = 30;   // ventana máxima; la tabla de detalle muestra todas las fechas

function sumarDias(f, n) {
  var d = new Date(f + 'T00:00:00Z');
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}
function totalSenales() { var s = datosGraf.resumen.senales; return s.completas + s.enProceso + s.sinFotos; }

// Todos los días desde la primera instalación hasta hoy, con lo que le faltó a cada uno para la meta diaria.
// Si quedaban menos señales por instalar que la meta, ese día solo se exigen las que quedaban.
function diasMeta() {
  var dias = datosGraf.dias, porDia = {}, total = totalSenales(), acum = 0, out = [];
  if (!dias.length) return out;
  dias.forEach(function (d) { porDia[d.fecha] = d.n; });
  for (var f = dias[0].fecha; f <= datosGraf.hoy; f = sumarDias(f, 1)) {
    var n = porDia[f] || 0, exigidas = Math.min(datosGraf.metaDiaria || 0, total - acum);
    acum += n;
    out.push({ fecha: f, n: n, acum: acum, falta: Math.max(0, exigidas - n), hoy: f === datosGraf.hoy });
  }
  return out;
}
function delFiltro(d) { return !fechaFiltro || d.fecha === fechaFiltro; }
function incumple(d) { return d.falta > 0 && !d.hoy; }   // hoy todavía está en curso
function textoMeta(d) {
  if (!datosGraf.metaDiaria) return '';
  if (!d.falta) return d.n ? '<span class="snl-cumple">Cumplida</span>' : '';
  return d.hoy ? 'En curso, faltan ' + d.falta : '<span class="snl-falta">&#9650; No cumplida, faltaron ' + d.falta + '</span>';
}

function pintarAlerta() {
  var malos = diasMeta().filter(incumple).filter(delFiltro).reverse();   // los más recientes primero
  if (!malos.length) { $('#graf-alerta').empty(); return; }
  $('#graf-alerta').html('<p class="snl-graf-alerta" role="status"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <strong>' +
    (malos.length === 1 ? '1 día no cumplió' : malos.length + ' días no cumplieron') + ' la meta mínima de ' + datosGraf.metaDiaria + ' señales:</strong> ' +
    malos.slice(0, 5).map(function (d) { return fechaCorta(d.fecha) + ' (' + d.n + ')'; }).join(', ') +
    (malos.length > 5 ? ' y ' + (malos.length - 5) + ' más en el detalle por día' : '') + '.</p>');
}

// Días seguidos hasta hoy o hasta el día elegido (mínimo 7), incluidos los que no tuvieron instalaciones
function serieDias() {
  var dias = datosGraf.dias, hoy = diaFinal(), porDia = {}, meta = {};
  diasMeta().forEach(function (d) { meta[d.fecha] = d; });
  dias.forEach(function (d) { porDia[d.fecha] = d.n; });
  var desde = sumarDias(hoy, -6), limite = sumarDias(hoy, 1 - DIAS_GRAF);
  if (dias.length && dias[0].fecha < desde) desde = dias[0].fecha < limite ? limite : dias[0].fecha;
  var acum = dias.reduce(function (t, d) { return d.fecha < desde ? t + d.n : t; }, 0), serie = [];
  for (var f = desde; f <= hoy; f = sumarDias(f, 1)) {
    acum += porDia[f] || 0;
    serie.push(meta[f] || { fecha: f, n: 0, acum: acum, falta: 0 });
  }
  return serie;
}

function escala(max) {   // paso "redondo" para unas 4 divisiones, siempre entero
  var bruto = Math.max(max, 1) / 4, mag = Math.pow(10, Math.floor(Math.log(bruto) / Math.LN10));
  var paso = Math.max(1, [1, 2, 5, 10].filter(function (m) { return m * mag >= bruto; })[0] * mag);
  return { paso: paso, max: Math.ceil(Math.max(max, 1) / paso) * paso };
}

function pintarInstaladas() {
  var serie = serieDias(), u = serie.length - 1, total = totalSenales(), completas = datosGraf.resumen.senales.completas;
  $('#graf-resumen').html((fechaFiltro ? 'Hasta el <strong>' + fechaCorta(fechaFiltro) + ' ' + fechaFiltro.slice(0, 4) + '</strong>. ' : '') + 'Cuentan las señales con sus fotos completas.' +
    (datosGraf.dias.length && datosGraf.dias[0].fecha < serie[0].fecha ? '<br>La gráfica muestra ' + DIAS_GRAF + ' días.' : ''));

  var W = Math.max(280, $('#graf-inst').width()), izq = 34, der = 40;
  var aY = 22, aH = 140, bY = 200, bH = 80, H = 314;   // panel del acumulado y panel de cada día
  var ancho = (W - izq - der) / serie.length;
  var x = function (i) { return izq + (i + 0.5) * ancho; };
  var eA = escala(Math.max(total, completas)), maxDia = Math.max.apply(null, serie.map(function (d) { return d.n; }));
  var eB = escala(maxDia); if (eB.max / eB.paso > 2) eB.paso = eB.max / (eB.max % 2 ? 1 : 2);
  var yA = function (v) { return aY + (1 - v / eA.max) * aH; }, yB = function (v) { return bY + (1 - v / eB.max) * bH; };
  var rejilla = function (e, y) {
    var t = '';
    for (var v = 0; v <= e.max; v += e.paso) t += '<line class="g-rejilla" x1="' + izq + '" x2="' + (W - der) + '" y1="' + y(v) + '" y2="' + y(v) + '"/><text class="g-eje" x="' + (izq - 8) + '" y="' + (y(v) + 4) + '" text-anchor="end">' + v + '</text>';
    return t;
  };

  var svg = '<svg width="' + W + '" height="' + H + '" role="img" aria-label="Señales instaladas por día y acumulado. El detalle está en la tabla de abajo.">' +
    '<text class="g-panel" x="' + izq + '" y="10">Acumulado</text>' + rejilla(eA, yA) + '<text class="g-panel" x="' + izq + '" y="' + (bY - 12) + '">Por día</text>' + rejilla(eB, yB);
  svg += '<line class="g-guia" id="graf-guia" y1="' + aY + '" y2="' + (bY + bH) + '" style="display:none"/>';
  svg += '<line class="g-total" x1="' + izq + '" x2="' + (W - der) + '" y1="' + yA(total) + '" y2="' + yA(total) + '"/><text class="g-valor" x="' + (W - der + 6) + '" y="' + (yA(total) + 4) + '">' + total + '</text>';
  svg += '<polyline class="g-real" points="' + serie.map(function (d, i) { return x(i).toFixed(1) + ',' + yA(d.acum).toFixed(1); }).join(' ') + '"/>';

  // Barras de cada día: punta redondeada y base recta
  var bw = Math.min(24, Math.max(3, ancho - 4)), salto = Math.ceil(46 / ancho);
  serie.forEach(function (d, i) {
    var tenue = fechaFiltro && i !== u ? ' g-tenue' : '';   // resalta el día elegido
    if (d.n) {
      svg += '<circle class="g-punto" r="4.5" cx="' + x(i) + '" cy="' + yA(d.acum) + '"/>';
      var x0 = x(i) - bw / 2, y0 = yB(d.n), r = Math.min(4, bw / 2, bY + bH - y0);
      svg += '<path class="g-dia' + tenue + '" d="M' + x0 + ',' + (bY + bH) + 'V' + (y0 + r) + 'q0,-' + r + ' ' + r + ',-' + r + 'h' + (bw - 2 * r) + 'q' + r + ',0 ' + r + ',' + r + 'V' + (bY + bH) + 'z"/>';
      if (ancho >= 20) svg += '<text class="g-valor" x="' + x(i) + '" y="' + (y0 - 5) + '" text-anchor="middle">' + d.n + '</text>';
    }
    if (incumple(d)) {   // triángulo de alerta bajo el día que no llegó a la meta
      var t = Math.min(5, ancho / 2 - 0.5), yT = bY + bH + 5;
      svg += '<path class="g-alerta" d="M' + x(i) + ',' + yT + 'l' + t + ',' + (t * 1.7) + 'h-' + (2 * t) + 'z"/>';
    }
    if ((u - i) % salto === 0) svg += '<text class="g-eje' + (i === u ? ' g-hoy' : '') + '" x="' + x(i) + '" y="' + (H - 6) + '" text-anchor="middle">' + fechaCorta(d.fecha) + '</text>';
  });
  if (serie[u].acum < total) svg += '<text class="g-valor" x="' + (x(u) + 9) + '" y="' + (yA(serie[u].acum) - 7) + '">' + serie[u].acum + '</text>';
  serie.forEach(function (d, i) { svg += '<rect class="g-zona" data-i="' + i + '" x="' + (x(i) - ancho / 2) + '" y="0" width="' + ancho + '" height="' + H + '"/>'; });
  $('#graf-inst').html(svg + '</svg><div class="snl-graf-tip" id="graf-tip"></div>');

  $('#graf-inst .g-zona').on('mouseenter click', function () {
    var i = Number($(this).data('i')), d = serie[i];
    $('#graf-guia').attr({ x1: x(i), x2: x(i) }).show();
    var $t = $('#graf-tip').html('<strong>' + fechaCorta(d.fecha) + '</strong><span><i class="g-barra-clave"></i>Instaladas ese día: ' + d.n + '</span>' +
      '<span><i class="linea-real"></i>Acumulado: ' + d.acum + ' de ' + total + ' (' + pct1(d.acum, total) + ')</span>' + (textoMeta(d) ? '<span>Meta de ' + datosGraf.metaDiaria + ': ' + textoMeta(d) + '</span>' : '')).show();
    var a = $t.outerWidth();
    $t.css({ left: Math.max(0, x(i) + 12 + a > W ? x(i) - a - 12 : x(i) + 12), top: 40 });
  });
  $('#graf-inst').off('mouseleave').on('mouseleave', function () { $('#graf-tip, #graf-guia').hide(); });
}

function pintarDias() {
  var total = totalSenales();
  if (!datosGraf.dias.length) { $('#graf-dias').html('<p class="snl-ayuda" style="margin-top:8px">Aún no hay señales con sus fotos completas.</p>'); return; }
  if (!diasMeta().filter(delFiltro).length) { $('#graf-dias').html('<p class="snl-ayuda" style="margin-top:8px">No hay instalaciones hasta ese día.</p>'); return; }
  $('#graf-dias').html('<table class="snl-req"><thead><tr><th>Fecha de instalación</th><th>Señales instaladas</th><th>Acumulado</th><th>Avance</th>' + (datosGraf.metaDiaria ? '<th>Meta diaria (' + datosGraf.metaDiaria + ')</th>' : '') + '</tr></thead><tbody>' +
    diasMeta().filter(function (d) { return d.n || d.falta || fechaFiltro; }).filter(delFiltro).map(function (d) {
      return '<tr><td>' + fechaCorta(d.fecha) + ' ' + d.fecha.slice(0, 4) + '</td><td>' + d.n + '</td><td>' + d.acum + '</td><td>' + pct1(d.acum, total) + '</td>' + (datosGraf.metaDiaria ? '<td>' + textoMeta(d) + '</td>' : '') + '</tr>';
    }).join('') + '</tbody></table>');
}

var esperaGraf;
$(window).on('resize', function () {
  clearTimeout(esperaGraf);
  esperaGraf = setTimeout(function () { if (datosGraf && $('#graf-inst').is(':visible')) pintarInstaladas(); }, 150);
});
