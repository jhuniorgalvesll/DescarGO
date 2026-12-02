<?php
/**
 * Página de ajustes del plugin.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Sercon WhatsApp', 'WhatsApp Clínica', 'manage_options', 'sercon-wa', 'sercon_wa_settings_page', 'dashicons-heart', 80 );
} );

add_filter( 'plugin_action_links_' . plugin_basename( SERCON_WA_DIR . 'sercon-whatsapp-clinic.php' ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=sercon-wa' ) ) . '">Ajustes</a>' );
	return $links;
} );

add_action( 'admin_init', function () {
	register_setting( 'sercon_wa_group', SERCON_WA_OPTION, array( 'sanitize_callback' => 'sercon_wa_sanitize' ) );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'toplevel_page_sercon-wa' === $hook ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".sercon-color").wpColorPicker();});' );
	}
} );

function sercon_wa_sanitize( $in ) {
	$d   = sercon_wa_defaults();
	$out = array();
	$in  = is_array( $in ) ? $in : array();

	foreach ( array( 'enabled', 'auto_open', 'hours_enabled', 'show_mobile', 'show_desktop', 'track_events', 'virtual_enabled', 'exit_enabled' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}

	$out['phone'] = preg_replace( '/\D+/', '', isset( $in['phone'] ) ? $in['phone'] : '' );
	$out['phone'] = $out['phone'] ? $out['phone'] : $d['phone'];

	$out['emergency_phone'] = preg_replace( '/[^\d+]/', '', isset( $in['emergency_phone'] ) ? $in['emergency_phone'] : '' );

	foreach ( array( 'clinic_name', 'agent_title', 'button_text', 'default_msg', 'consent_text', 'exit_title', 'exit_button' ) as $k ) {
		$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : $d[ $k ] );
	}
	foreach ( array( 'greeting', 'options', 'offline_note', 'specialties', 'exams', 'symptoms', 'exit_text' ) as $k ) {
		$out[ $k ] = sanitize_textarea_field( isset( $in[ $k ] ) ? $in[ $k ] : $d[ $k ] );
	}
	$out['avatar_url']    = esc_url_raw( isset( $in['avatar_url'] ) ? $in['avatar_url'] : '' );
	$out['privacy_url']   = esc_url_raw( isset( $in['privacy_url'] ) ? $in['privacy_url'] : '' );
	$out['position']      = ( isset( $in['position'] ) && 'left' === $in['position'] ) ? 'left' : 'right';
	$out['color_primary'] = sanitize_hex_color( isset( $in['color_primary'] ) ? $in['color_primary'] : '' ) ?: $d['color_primary'];
	$out['color_accent']  = sanitize_hex_color( isset( $in['color_accent'] ) ? $in['color_accent'] : '' ) ?: $d['color_accent'];
	$out['delay']         = max( 0, min( 120, absint( isset( $in['delay'] ) ? $in['delay'] : $d['delay'] ) ) );

	foreach ( array( 'hours_start', 'hours_end' ) as $k ) {
		$v         = isset( $in[ $k ] ) ? $in[ $k ] : '';
		$out[ $k ] = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : $d[ $k ];
	}
	$out['days'] = array();
	if ( ! empty( $in['days'] ) && is_array( $in['days'] ) ) {
		foreach ( $in['days'] as $day ) {
			if ( in_array( (string) $day, array( '0', '1', '2', '3', '4', '5', '6' ), true ) ) {
				$out['days'][] = (string) $day;
			}
		}
	}
	return $out;
}

/* ---------- Helpers de campos ---------- */

function sercon_wa_f_name( $k ) {
	return esc_attr( SERCON_WA_OPTION . '[' . $k . ']' );
}

function sercon_wa_row( $label, $html, $desc = '' ) {
	echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . $html; // phpcs:ignore
	if ( $desc ) {
		echo '<p class="description">' . wp_kses_post( $desc ) . '</p>';
	}
	echo '</td></tr>';
}

function sercon_wa_text( $o, $k, $type = 'text', $class = 'regular-text' ) {
	return '<input type="' . esc_attr( $type ) . '" class="' . esc_attr( $class ) . '" name="' . sercon_wa_f_name( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '">';
}

function sercon_wa_area( $o, $k, $rows = 4, $class = 'large-text' ) {
	return '<textarea class="' . esc_attr( $class ) . '" rows="' . (int) $rows . '" name="' . sercon_wa_f_name( $k ) . '">' . esc_textarea( $o[ $k ] ) . '</textarea>';
}

function sercon_wa_check( $o, $k, $label ) {
	return '<label><input type="checkbox" name="' . sercon_wa_f_name( $k ) . '" value="1" ' . checked( $o[ $k ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
}

function sercon_wa_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o    = sercon_wa_get();
	$days = array( '1' => 'Lun', '2' => 'Mar', '3' => 'Mié', '4' => 'Jue', '5' => 'Vie', '6' => 'Sáb', '0' => 'Dom' );
	?>
	<div class="wrap">
		<h1><span class="dashicons dashicons-heart" style="color:#e63946;font-size:28px;width:28px;height:28px"></span> Sercon WhatsApp Clínica <small style="font-size:13px;color:#888">v<?php echo esc_html( SERCON_WA_VERSION ); ?></small></h1>
		<p>Convierte visitas de tu web en pacientes: botón animado, saludo automático, formulario de citas, orientación por síntomas y más.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sercon_wa_group' ); ?>

			<h2 class="title">General</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Activar botón', sercon_wa_check( $o, 'enabled', 'Mostrar en la web' ) );
				sercon_wa_row( 'Número de WhatsApp', sercon_wa_text( $o, 'phone' ), 'Con código de país, sin “+” ni espacios. Ej: 51925178210' );
				sercon_wa_row( 'Nombre de la clínica', sercon_wa_text( $o, 'clinic_name' ) );
				sercon_wa_row( 'Cargo / subtítulo', sercon_wa_text( $o, 'agent_title' ) );
				sercon_wa_row( 'Logo / foto (URL)', sercon_wa_text( $o, 'avatar_url', 'url' ), 'Opcional. Si se deja vacío se usa un ícono médico.' );
				sercon_wa_row( 'Texto junto al botón', sercon_wa_text( $o, 'button_text' ) );
				?>
			</table>

			<h2 class="title">Mensajes y menú</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Saludo automático', sercon_wa_area( $o, 'greeting', 3 ) );
				sercon_wa_row( 'Mensaje por defecto', sercon_wa_text( $o, 'default_msg', 'text', 'large-text' ), 'Se usa si el paciente envía el campo vacío. Variables: <code>{page}</code> título de la página, <code>{url}</code> enlace.' );
				sercon_wa_row( 'Opciones del menú', sercon_wa_area( $o, 'options', 8, 'large-text code' ), 'Una por línea: <code>Texto del botón|Mensaje</code>.<br>Acciones especiales en lugar del mensaje: <code>#cita</code> formulario de cita, <code>#virtual</code> videoconsulta, <code>#sintomas</code> orientación por síntomas, <code>#examenes</code> preparación para exámenes.<br>Las líneas con “Emergencia” se resaltan en rojo.' );
				sercon_wa_row( 'Abrir saludo automáticamente', sercon_wa_check( $o, 'auto_open', 'Después de' ) . ' <input type="number" min="0" max="120" style="width:70px" name="' . sercon_wa_f_name( 'delay' ) . '" value="' . esc_attr( $o['delay'] ) . '"> segundos (una vez por sesión)' );
				?>
			</table>

			<h2 class="title">📅 Formulario de cita y videoconsulta</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Especialidades', sercon_wa_area( $o, 'specialties', 8 ), 'Una por línea. Aparecen en el formulario de cita.' );
				sercon_wa_row( 'Videoconsulta', sercon_wa_check( $o, 'virtual_enabled', 'Permitir elegir “Consulta virtual (videollamada)” en el formulario' ) );
				?>
			</table>

			<h2 class="title">🩺 Orientación por síntomas</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Síntomas', sercon_wa_area( $o, 'symptoms', 10, 'large-text code' ), 'Una por línea: <code>Síntoma|Especialidad</code>. Agrega <code>|1</code> al final para marcarlo como urgente (muestra alerta de Emergencia). Ej: <code>Dolor de pecho intenso|Emergencia|1</code>.<br><strong>Revisa esta lista con el director médico de la clínica.</strong>' );
				sercon_wa_row( 'Teléfono de emergencia', sercon_wa_text( $o, 'emergency_phone', 'tel' ), 'Opcional. Se muestra como botón “Llamar” en la alerta de urgencia. Ej: +5116000000. Siempre se muestra también el SAMU 106.' );
				?>
			</table>

			<h2 class="title">🧪 Preparación para exámenes</h2>
			<table class="form-table" role="presentation">
				<?php sercon_wa_row( 'Exámenes', sercon_wa_area( $o, 'exams', 8, 'large-text code' ), 'Una por línea: <code>Examen|Indicaciones</code>. <strong>Valida las indicaciones con el laboratorio.</strong>' ); ?>
			</table>

			<h2 class="title">🔒 Protección de datos (Ley N.° 29733)</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'URL de la Política de Privacidad', sercon_wa_text( $o, 'privacy_url', 'url', 'large-text' ), 'Si se deja vacío se usa la página de privacidad de WordPress (Ajustes › Privacidad).' );
				sercon_wa_row( 'Texto de la casilla', sercon_wa_text( $o, 'consent_text', 'text', 'large-text' ), 'El paciente debe marcar esta casilla para enviar el formulario de cita. Las palabras “Política de Privacidad” se enlazan automáticamente.' );
				?>
			</table>

			<h2 class="title">🚪 Mensaje de salida</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Activar', sercon_wa_check( $o, 'exit_enabled', 'Mostrar cuando el visitante intenta salir sin escribir (una vez por sesión)' ) );
				sercon_wa_row( 'Título', sercon_wa_text( $o, 'exit_title', 'text', 'large-text' ) );
				sercon_wa_row( 'Texto', sercon_wa_area( $o, 'exit_text', 2 ) );
				sercon_wa_row( 'Texto del botón', sercon_wa_text( $o, 'exit_button' ) );
				?>
			</table>

			<h2 class="title">Horario de atención</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Usar horario', sercon_wa_check( $o, 'hours_enabled', 'Mostrar “En línea / Fuera de horario”' ), 'Zona horaria de WordPress: <strong>' . esc_html( wp_timezone_string() ) . '</strong> (Ajustes › Generales).' );
				sercon_wa_row( 'Horas', '<input type="time" name="' . sercon_wa_f_name( 'hours_start' ) . '" value="' . esc_attr( $o['hours_start'] ) . '"> a <input type="time" name="' . sercon_wa_f_name( 'hours_end' ) . '" value="' . esc_attr( $o['hours_end'] ) . '">' );
				$dh = '';
				foreach ( $days as $k => $label ) {
					$dh .= '<label style="margin-right:12px"><input type="checkbox" name="' . esc_attr( SERCON_WA_OPTION ) . '[days][]" value="' . esc_attr( $k ) . '" ' . checked( in_array( (string) $k, (array) $o['days'], true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
				}
				sercon_wa_row( 'Días', $dh );
				sercon_wa_row( 'Mensaje fuera de horario', sercon_wa_area( $o, 'offline_note', 2 ) );
				?>
			</table>

			<h2 class="title">Diseño y visibilidad</h2>
			<table class="form-table" role="presentation">
				<?php
				sercon_wa_row( 'Color principal', sercon_wa_text( $o, 'color_primary', 'text', 'sercon-color' ) );
				sercon_wa_row( 'Color del botón', sercon_wa_text( $o, 'color_accent', 'text', 'sercon-color' ) );
				sercon_wa_row( 'Posición', '<select name="' . sercon_wa_f_name( 'position' ) . '"><option value="right" ' . selected( $o['position'], 'right', false ) . '>Derecha</option><option value="left" ' . selected( $o['position'], 'left', false ) . '>Izquierda</option></select>' );
				sercon_wa_row( 'Dispositivos', sercon_wa_check( $o, 'show_desktop', 'Escritorio' ) . ' &nbsp; ' . sercon_wa_check( $o, 'show_mobile', 'Móvil' ) );
				sercon_wa_row( 'Medir conversiones', sercon_wa_check( $o, 'track_events', 'Enviar eventos a Google Analytics 4, Google Tag Manager y Meta Pixel (si están instalados)' ), 'Eventos: <code>whatsapp_open</code>, <code>whatsapp_click</code>, <code>whatsapp_exit_shown</code>, <code>whatsapp_exit_accept</code>. En Meta Pixel los envíos se registran como <code>Contact</code>.' );
				?>
			</table>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>
		<p>Shortcode para insertar un botón dentro de una página: <code>[sercon_whatsapp text="Reservar cita por WhatsApp" msg="Hola, quiero reservar una cita"]</code></p>
	</div>
	<?php
}
