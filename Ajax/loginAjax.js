// Login: mismos endpoints y parámetros de siempre (ColaboradorControl.php?op=verificar / op=recuperar).
// Los mensajes se muestran dentro de la tarjeta en lugar de alert().

function mensaje($caja, texto, ok) {
  $caja.text(texto).toggleClass('ok', !!ok).prop('hidden', !texto);
}

function ocupado($btn, si, texto) {
  var $i = $btn.find('i');
  if (si) {
    $btn.data('icono', $i.attr('class')).data('texto', $btn.find('.lg-btn-texto').text());
    $i.attr('class', 'ti ti-loader-2');
    $btn.find('.lg-btn-texto').text(texto);
  } else {
    $i.attr('class', $btn.data('icono'));
    $btn.find('.lg-btn-texto').text($btn.data('texto'));
  }
  $btn.prop('disabled', si).toggleClass('cargando', si);
}

function verPanel(cual) {
  $('#panel-login').prop('hidden', cual !== 'login');
  $('#panel-recuperar').prop('hidden', cual !== 'recuperar');
  mensaje($('#msg-login'), '');
  mensaje($('#msg-recuperar'), '');
  $(cual === 'login' ? '#LoginUsuarios' : '#LoginUsuariosr').trigger('focus');
}

function ini() {
  $('#LoginUsuarios').trigger('focus');

  // Mostrar / ocultar contraseña
  $('#btn-ver-clave').on('click', function () {
    var $c = $('#ClaveUsuarios'), ver = $c.attr('type') === 'password';
    $c.attr('type', ver ? 'text' : 'password');
    $(this).attr({ 'aria-label': ver ? 'Ocultar contraseña' : 'Mostrar contraseña', title: ver ? 'Ocultar contraseña' : 'Mostrar contraseña' })
      .find('i').attr('class', ver ? 'ti ti-eye-off' : 'ti ti-eye');
  });

  // Aviso de Bloq Mayús
  $('#ClaveUsuarios').on('keyup keydown', function (e) {
    if (e.originalEvent && e.originalEvent.getModifierState) {
      $('#aviso-mayus').prop('hidden', !e.originalEvent.getModifierState('CapsLock'));
    }
  }).on('blur', function () { $('#aviso-mayus').prop('hidden', true); });

  $('.lg-campo input').on('input', function () { $(this).closest('.lg-campo').removeClass('error'); });

  $('#ir-recuperar').on('click', function () { verPanel('recuperar'); });
  $('#ir-login').on('click', function () { verPanel('login'); });

  $('#frmAcceso').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#msg-login'), $btn = $('#btn-ingresar');
    var LoginUsuarios = $.trim($('#LoginUsuarios').val());
    var ClaveUsuarios = $('#ClaveUsuarios').val();

    $('#LoginUsuarios').closest('.lg-campo').toggleClass('error', !LoginUsuarios);
    $('#ClaveUsuarios').closest('.lg-campo').toggleClass('error', !ClaveUsuarios);
    if (!LoginUsuarios || !ClaveUsuarios) { mensaje($msg, 'Ingresa tu usuario y tu contraseña.'); return; }

    mensaje($msg, '');
    ocupado($btn, true, 'Ingresando…');
    $.post('../Control/ColaboradorControl.php?op=verificar', { LoginUsuarios: LoginUsuarios, ClaveUsuarios: ClaveUsuarios })
      .done(function (data) {
        try { data = typeof data === 'string' ? JSON.parse(data) : data; } catch (err) { data = { error: true }; }
        if (!data.error) {
          $(location).attr('href', '../Vista/popad.html');
          return;
        }
        ocupado($btn, false);
        mensaje($msg, 'Usuario o contraseña incorrectos. Verifica los datos e inténtalo de nuevo.');
        $('#ClaveUsuarios').val('').trigger('focus');
      })
      .fail(function () {
        ocupado($btn, false);
        mensaje($msg, 'No fue posible conectar con el servidor. Inténtalo de nuevo en unos segundos.');
      });
  });

  $('#frmrecuperar').on('submit', function (e) {
    e.preventDefault();
    var $msg = $('#msg-recuperar'), $btn = $('#btrecuperar');
    var LoginUsuarios = $.trim($('#LoginUsuariosr').val());

    $('#LoginUsuariosr').closest('.lg-campo').toggleClass('error', !LoginUsuarios);
    if (!LoginUsuarios) { mensaje($msg, 'Ingresa tu nombre de usuario.'); return; }

    mensaje($msg, '');
    ocupado($btn, true, 'Enviando…');
    $.post('../Control/ColaboradorControl.php?op=recuperar', { LoginUsuarios: LoginUsuarios })
      .done(function (data) {
        ocupado($btn, false);
        try { data = typeof data === 'string' ? JSON.parse(data) : data; } catch (err) { data = {}; }
        // El servidor solo devuelve { mensaje }: el caso exitoso es el que confirma el cambio
        var ok = /exitosamente/i.test(data.mensaje || '');
        mensaje($msg, data.mensaje || 'Solicitud enviada.', ok);
        if (ok) $('#LoginUsuariosr').val('');
      })
      .fail(function () {
        ocupado($btn, false);
        mensaje($msg, 'No fue posible conectar con el servidor. Inténtalo de nuevo en unos segundos.');
      });
  });
}

ini();
