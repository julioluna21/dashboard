/* Layout común: menú lateral, buscador de módulos y modo claro/oscuro */
(function () {
  var html = document.documentElement;
  var MOVIL = 992;
  var esMovil = function () { return window.innerWidth < MOVIL; };

  /* ---------------- Menú lateral ---------------- */
  var btnMenu = document.getElementById('btn-menu');
  var backdrop = document.getElementById('sb-backdrop');

  function cerrarMovil() { html.classList.remove('sb-open'); }

  if (btnMenu) {
    btnMenu.addEventListener('click', function () {
      if (esMovil()) {
        html.classList.toggle('sb-open');
      } else {
        html.classList.toggle('sb-collapsed');
        try { localStorage.setItem('menuColapsado', html.classList.contains('sb-collapsed') ? '1' : '0'); } catch (e) {}
        // Las tablas recalculan su ancho cuando cambia el espacio disponible
        setTimeout(function () { window.dispatchEvent(new Event('resize')); }, 260);
      }
    });
  }
  if (backdrop) backdrop.addEventListener('click', cerrarMovil);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrarMovil(); });

  // Grupos desplegables (solo uno abierto a la vez)
  var grupos = document.querySelectorAll('.sb-group');
  function abrirGrupo(g, abrir) {
    g.classList.toggle('open', abrir);
    var b = g.querySelector('.sb-group-toggle');
    if (b) b.setAttribute('aria-expanded', abrir ? 'true' : 'false');
  }
  grupos.forEach(function (g) {
    var b = g.querySelector('.sb-group-toggle');
    b.addEventListener('click', function () {
      var abrir = !g.classList.contains('open');
      grupos.forEach(function (o) { if (o !== g) abrirGrupo(o, false); });
      abrirGrupo(g, abrir);
    });
  });

  // Marca la página actual y abre su grupo
  var actual = (location.pathname.split('/').pop() || 'inicio.php').toLowerCase();
  document.querySelectorAll('#sidebar-wrapper .sb-link').forEach(function (a) {
    if ((a.getAttribute('href') || '').toLowerCase() === actual) {
      a.classList.add('active');
      a.setAttribute('aria-current', 'page');
      var g = a.closest('.sb-group');
      if (g) { abrirGrupo(g, true); g.classList.add('has-active'); }
      setTimeout(function () { a.scrollIntoView({ block: 'nearest' }); }, 0);
    }
  });

  /* ---------------- Buscador de módulos ---------------- */
  var input = document.getElementById('buscador-menu');
  var caja = document.getElementById('resultados-menu');
  var normalizar = function (s) { return (s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); };
  var modulos = [];
  document.querySelectorAll('#sidebar-wrapper .sb-link').forEach(function (a) {
    var g = a.closest('.sb-group');
    var icono = a.querySelector('.ti');
    modulos.push({
      texto: a.textContent.trim(),
      grupo: g ? g.querySelector('.sb-group-toggle span').textContent.trim() : '',
      href: a.getAttribute('href'),
      icono: icono ? icono.className : 'ti ti-point'
    });
  });
  var seleccionado = -1;

  function pintar(lista) {
    seleccionado = lista.length ? 0 : -1;
    caja.innerHTML = '';
    if (!lista.length) {
      caja.innerHTML = '<div class="app-busqueda-vacio">Sin resultados</div>';
    }
    lista.forEach(function (m, i) {
      var a = document.createElement('a');
      a.href = m.href;
      a.className = 'app-busqueda-item' + (i === 0 ? ' activo' : '');
      a.setAttribute('role', 'option');
      a.innerHTML = '<i></i><span></span><small></small>';
      a.querySelector('i').className = m.icono;
      a.querySelector('span').textContent = m.texto;
      a.querySelector('small').textContent = m.grupo;
      caja.appendChild(a);
    });
    caja.classList.add('show');
  }

  if (input && caja) {
    input.addEventListener('input', function () {
      var q = normalizar(input.value);
      if (!q) { caja.classList.remove('show'); return; }
      pintar(modulos.filter(function (m) { return normalizar(m.texto + ' ' + m.grupo).indexOf(q) !== -1; }).slice(0, 8));
    });
    input.addEventListener('keydown', function (e) {
      var items = caja.querySelectorAll('.app-busqueda-item');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!items.length) return;
        e.preventDefault();
        items[seleccionado] && items[seleccionado].classList.remove('activo');
        seleccionado = (seleccionado + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
        items[seleccionado].classList.add('activo');
      } else if (e.key === 'Enter') {
        if (items[seleccionado]) { e.preventDefault(); location.href = items[seleccionado].getAttribute('href'); }
      } else if (e.key === 'Escape') {
        input.value = ''; caja.classList.remove('show'); input.blur();
      }
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.app-busqueda')) caja.classList.remove('show');
    });
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); input.focus(); input.select(); }
    });
  }

  /* ---------------- Textos de DataTables en español (por defecto en todas las tablas) ---------------- */
  if (window.jQuery && jQuery.fn.dataTable) {
    jQuery.extend(true, jQuery.fn.dataTable.defaults, {
      language: {
        processing: 'Procesando…',
        search: 'Buscar',
        lengthMenu: 'Mostrar _MENU_ registros',
        info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty: 'Mostrando 0 a 0 de 0 registros',
        infoFiltered: '(filtrado de _MAX_ registros)',
        loadingRecords: 'Cargando…',
        zeroRecords: 'No se encontraron resultados',
        emptyTable: 'No hay datos disponibles',
        paginate: { first: 'Primero', previous: 'Anterior', next: 'Siguiente', last: 'Último' },
        buttons: { copy: 'Copiar', excel: 'Excel', pdf: 'PDF', print: 'Imprimir', colvis: 'Columnas' }
      }
    });
  }

  /* ---------------- Modo claro / oscuro ---------------- */
  var btnTema = document.getElementById('btn-tema');
  function pintarBotonTema() {
    if (!btnTema) return;
    var oscuro = html.getAttribute('data-theme') === 'dark';
    btnTema.querySelector('.icono-tema').className = 'ti ' + (oscuro ? 'ti-sun' : 'ti-moon') + ' icono-tema';
    btnTema.querySelector('.texto-tema').textContent = oscuro ? 'Modo claro' : 'Modo oscuro';
  }
  if (btnTema) {
    btnTema.addEventListener('click', function (e) {
      e.preventDefault();
      var nuevo = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-theme', nuevo);
      try { localStorage.setItem('tema', nuevo); } catch (err) {}
      pintarBotonTema();
      document.dispatchEvent(new CustomEvent('temacambiado', { detail: nuevo }));
    });
  }
  pintarBotonTema();
})();
