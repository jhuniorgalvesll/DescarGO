<?php
/**
 * Plugin Name:       Sercon WhatsApp Clínica
 * Plugin URI:        https://www.clinicasercon.org.pe/
 * Description:       Botón flotante de WhatsApp con animación médica (latido + electrocardiograma), mensaje automático de bienvenida, menú de atención rápida (citas, especialidades, resultados, emergencias) y seguimiento de conversiones para Clínica Sercon.
 * Version:           1.1.0
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Clínica Sercon
 * License:           GPLv2 or later
 * Text Domain:       sercon-wa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SERCON_WA_VERSION', '1.1.0' );
define( 'SERCON_WA_URL', plugin_dir_url( __FILE__ ) );
define( 'SERCON_WA_OPTION', 'sercon_wa_settings' );

/**
 * Valores por defecto.
 */
function sercon_wa_defaults() {
	return array(
		'enabled'        => 1,
		'phone'          => '51925178210',
		'clinic_name'    => 'Clínica Sercon',
		'agent_title'    => 'Asesora de Atención al Paciente',
		'avatar_url'     => '',
		'greeting'       => "¡Hola! 👋 Bienvenido(a) a Clínica Sercon.\nSoy tu asesora virtual. ¿En qué podemos ayudarte hoy? 🩺",
		'default_msg'    => 'Hola Clínica Sercon, quisiera información. (Escribo desde: {page})',
		'options'        => "📅 Reservar una cita|Hola, quisiera reservar una cita médica. ¿Qué horarios tienen disponibles?\n👨‍⚕️ Especialidades y médicos|Hola, quisiera conocer las especialidades y médicos disponibles.\n🧪 Resultados de laboratorio|Hola, quisiera consultar sobre mis resultados de laboratorio.\n💳 Precios y seguros|Hola, quisiera información sobre precios, convenios y seguros que aceptan.\n🚑 Emergencia / Urgencia|Hola, tengo una URGENCIA y necesito atención inmediata.",
		'button_text'    => '¿Necesitas una cita?',
		'position'       => 'right',
		'color_primary'  => '#0a7cc1',
		'color_accent'   => '#25d366',
		'auto_open'      => 1,
		'delay'          => 6,
		'hours_enabled'  => 1,
		'hours_start'    => '07:00',
		'hours_end'      => '21:00',
		'days'           => array( '1', '2', '3', '4', '5', '6' ),
		'offline_note'   => 'Ahora estamos fuera de horario, déjanos tu mensaje y te responderemos a primera hora. Para emergencias acude a nuestro servicio de emergencia.',
		'show_mobile'    => 1,
		'show_desktop'   => 1,
		'track_events'   => 1,
	);
}

function sercon_wa_get() {
	$opts = get_option( SERCON_WA_OPTION, array() );
	return wp_parse_args( is_array( $opts ) ? $opts : array(), sercon_wa_defaults() );
}

register_activation_hook( __FILE__, function () {
	if ( false === get_option( SERCON_WA_OPTION ) ) {
		add_option( SERCON_WA_OPTION, sercon_wa_defaults() );
	}
} );

/* -------------------------------------------------------------------------
 * ADMIN
 * ---------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_menu_page(
		'Sercon WhatsApp',
		'WhatsApp Clínica',
		'manage_options',
		'sercon-wa',
		'sercon_wa_settings_page',
		'dashicons-heart',
		80
	);
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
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

	foreach ( array( 'enabled', 'auto_open', 'hours_enabled', 'show_mobile', 'show_desktop', 'track_events' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}

	$out['phone']        = preg_replace( '/\D+/', '', isset( $in['phone'] ) ? $in['phone'] : '' );
	$out['phone']        = $out['phone'] ? $out['phone'] : $d['phone'];
	foreach ( array( 'clinic_name', 'agent_title', 'button_text', 'default_msg' ) as $k ) {
		$out[ $k ] = sanitize_text_field( isset( $in[ $k ] ) ? $in[ $k ] : $d[ $k ] );
	}
	foreach ( array( 'greeting', 'options', 'offline_note' ) as $k ) {
		$out[ $k ] = sanitize_textarea_field( isset( $in[ $k ] ) ? $in[ $k ] : $d[ $k ] );
	}
	$out['avatar_url']    = esc_url_raw( isset( $in['avatar_url'] ) ? $in['avatar_url'] : '' );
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

function sercon_wa_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o    = sercon_wa_get();
	$n    = SERCON_WA_OPTION;
	$days = array( '1' => 'Lun', '2' => 'Mar', '3' => 'Mié', '4' => 'Jue', '5' => 'Vie', '6' => 'Sáb', '0' => 'Dom' );
	?>
	<div class="wrap">
		<h1><span class="dashicons dashicons-heart" style="color:#e63946;font-size:28px;width:28px;height:28px"></span> Sercon WhatsApp Clínica</h1>
		<p>Convierte visitas de tu web en pacientes: botón flotante animado + mensaje automático + menú de atención rápida.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sercon_wa_group' ); ?>

			<h2 class="title">General</h2>
			<table class="form-table" role="presentation">
				<tr><th>Activar botón</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( $o['enabled'] ); ?>> Mostrar en la web</label></td></tr>
				<tr><th>Número de WhatsApp</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[phone]" value="<?php echo esc_attr( $o['phone'] ); ?>"><p class="description">Con código de país, sin “+” ni espacios. Ej: 51925178210</p></td></tr>
				<tr><th>Nombre de la clínica</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[clinic_name]" value="<?php echo esc_attr( $o['clinic_name'] ); ?>"></td></tr>
				<tr><th>Cargo / subtítulo</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[agent_title]" value="<?php echo esc_attr( $o['agent_title'] ); ?>"></td></tr>
				<tr><th>Logo / foto (URL)</th><td><input type="url" class="regular-text" name="<?php echo esc_attr( $n ); ?>[avatar_url]" value="<?php echo esc_attr( $o['avatar_url'] ); ?>"><p class="description">Opcional. Si se deja vacío se usa un ícono médico.</p></td></tr>
				<tr><th>Texto junto al botón</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button_text]" value="<?php echo esc_attr( $o['button_text'] ); ?>"></td></tr>
			</table>

			<h2 class="title">Mensajes automáticos</h2>
			<table class="form-table" role="presentation">
				<tr><th>Saludo automático</th><td><textarea class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[greeting]"><?php echo esc_textarea( $o['greeting'] ); ?></textarea></td></tr>
				<tr><th>Mensaje por defecto</th><td><input type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[default_msg]" value="<?php echo esc_attr( $o['default_msg'] ); ?>"><p class="description">Variables: <code>{page}</code> título de la página, <code>{url}</code> enlace.</p></td></tr>
				<tr><th>Opciones rápidas</th><td><textarea class="large-text code" rows="6" name="<?php echo esc_attr( $n ); ?>[options]"><?php echo esc_textarea( $o['options'] ); ?></textarea><p class="description">Una por línea: <code>Texto del botón|Mensaje que se enviará</code>. Si la línea contiene “Emergencia” se resalta en rojo.</p></td></tr>
				<tr><th>Abrir saludo automáticamente</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[auto_open]" value="1" <?php checked( $o['auto_open'] ); ?>> Después de</label> <input type="number" min="0" max="120" style="width:70px" name="<?php echo esc_attr( $n ); ?>[delay]" value="<?php echo esc_attr( $o['delay'] ); ?>"> segundos (una vez por sesión)</td></tr>
			</table>

			<h2 class="title">Horario de atención</h2>
			<table class="form-table" role="presentation">
				<tr><th>Usar horario</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hours_enabled]" value="1" <?php checked( $o['hours_enabled'] ); ?>> Mostrar “En línea / Fuera de horario”</label><p class="description">Zona horaria de WordPress: <strong><?php echo esc_html( wp_timezone_string() ); ?></strong> (Ajustes › Generales).</p></td></tr>
				<tr><th>Horas</th><td><input type="time" name="<?php echo esc_attr( $n ); ?>[hours_start]" value="<?php echo esc_attr( $o['hours_start'] ); ?>"> a <input type="time" name="<?php echo esc_attr( $n ); ?>[hours_end]" value="<?php echo esc_attr( $o['hours_end'] ); ?>"></td></tr>
				<tr><th>Días</th><td><?php foreach ( $days as $k => $label ) : ?><label style="margin-right:12px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[days][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( (string) $k, (array) $o['days'], true ) ); ?>> <?php echo esc_html( $label ); ?></label><?php endforeach; ?></td></tr>
				<tr><th>Mensaje fuera de horario</th><td><textarea class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[offline_note]"><?php echo esc_textarea( $o['offline_note'] ); ?></textarea></td></tr>
			</table>

			<h2 class="title">Diseño y visibilidad</h2>
			<table class="form-table" role="presentation">
				<tr><th>Color principal</th><td><input type="text" class="sercon-color" name="<?php echo esc_attr( $n ); ?>[color_primary]" value="<?php echo esc_attr( $o['color_primary'] ); ?>"></td></tr>
				<tr><th>Color del botón</th><td><input type="text" class="sercon-color" name="<?php echo esc_attr( $n ); ?>[color_accent]" value="<?php echo esc_attr( $o['color_accent'] ); ?>"></td></tr>
				<tr><th>Posición</th><td><select name="<?php echo esc_attr( $n ); ?>[position]"><option value="right" <?php selected( $o['position'], 'right' ); ?>>Derecha</option><option value="left" <?php selected( $o['position'], 'left' ); ?>>Izquierda</option></select></td></tr>
				<tr><th>Dispositivos</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_desktop]" value="1" <?php checked( $o['show_desktop'] ); ?>> Escritorio</label> &nbsp; <label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_mobile]" value="1" <?php checked( $o['show_mobile'] ); ?>> Móvil</label></td></tr>
				<tr><th>Medir conversiones</th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[track_events]" value="1" <?php checked( $o['track_events'] ); ?>> Enviar eventos a Google Analytics 4, Google Tag Manager y Meta Pixel (si están instalados)</label><p class="description">Eventos: <code>whatsapp_open</code>, <code>whatsapp_click</code> (con la opción elegida). En Meta Pixel se registra como <code>Contact</code>.</p></td></tr>
			</table>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>
		<p>Shortcode para insertar un botón dentro de una página: <code>[sercon_whatsapp text="Reservar cita por WhatsApp" msg="Hola, quiero reservar una cita"]</code></p>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * FRONTEND
 * ---------------------------------------------------------------------- */

function sercon_wa_is_open( $o ) {
	if ( empty( $o['hours_enabled'] ) ) {
		return true;
	}
	$now = new DateTime( 'now', wp_timezone() );
	if ( ! in_array( $now->format( 'w' ), (array) $o['days'], true ) ) {
		return false;
	}
	$t = $now->format( 'H:i' );
	return ( $t >= $o['hours_start'] && $t < $o['hours_end'] );
}

function sercon_wa_parse_options( $raw ) {
	$items = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts   = array_map( 'trim', explode( '|', $line, 2 ) );
		$items[] = array(
			'label'  => $parts[0],
			'msg'    => isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : $parts[0],
			'urgent' => (bool) preg_match( '/emergencia|urgencia/iu', $line ),
		);
	}
	return $items;
}

add_action( 'wp_enqueue_scripts', function () {
	$o = sercon_wa_get();
	if ( empty( $o['enabled'] ) || is_admin() ) {
		return;
	}
	wp_enqueue_style( 'sercon-wa', SERCON_WA_URL . 'assets/css/sercon-wa.css', array(), SERCON_WA_VERSION );
	wp_add_inline_style( 'sercon-wa', sprintf(
		':root{--swa-primary:%s;--swa-accent:%s;}',
		esc_html( $o['color_primary'] ),
		esc_html( $o['color_accent'] )
	) );
	wp_enqueue_script( 'sercon-wa', SERCON_WA_URL . 'assets/js/sercon-wa.js', array(), SERCON_WA_VERSION, true );
	wp_localize_script( 'sercon-wa', 'SerconWA', array(
		'phone'      => $o['phone'],
		'defaultMsg' => $o['default_msg'],
		'autoOpen'   => (int) $o['auto_open'],
		'delay'      => (int) $o['delay'],
		'track'      => (int) $o['track_events'],
		'isOpen'     => sercon_wa_is_open( $o ) ? 1 : 0,
	) );
} );

function sercon_wa_icon_whatsapp() {
	return '<svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16.04 3C9.4 3 4 8.36 4 14.97c0 2.3.66 4.46 1.8 6.3L4 29l7.93-1.76A12.1 12.1 0 0 0 16.04 27C22.68 27 28 21.6 28 14.97 28 8.36 22.68 3 16.04 3Zm0 21.8c-1.86 0-3.6-.5-5.1-1.38l-.36-.21-4.7 1.04 1.06-4.55-.24-.38a9.7 9.7 0 0 1-1.53-5.35c0-5.43 4.44-9.85 9.87-9.85a9.84 9.84 0 0 1 9.86 9.85c0 5.44-4.42 9.83-9.86 9.83Zm5.4-7.36c-.3-.15-1.76-.86-2.03-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.38-1.46a8.9 8.9 0 0 1-1.65-2.04c-.17-.3-.02-.46.13-.6.13-.14.3-.35.44-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.57-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.48.71.31 1.27.5 1.7.63.71.23 1.36.2 1.88.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.18-1.41-.07-.13-.27-.2-.57-.35Z"/></svg>';
}

function sercon_wa_icon_medical() {
	return '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="24" fill="#fff"/><path fill="currentColor" d="M20 10h8v10h10v8H28v10h-8V28H10v-8h10z"/></svg>';
}

add_action( 'wp_footer', function () {
	$o = sercon_wa_get();
	if ( empty( $o['enabled'] ) ) {
		return;
	}
	$open    = sercon_wa_is_open( $o );
	$items   = sercon_wa_parse_options( $o['options'] );
	$classes = array( 'swa', 'swa--' . $o['position'] );
	if ( empty( $o['show_mobile'] ) ) {
		$classes[] = 'swa--no-mobile';
	}
	if ( empty( $o['show_desktop'] ) ) {
		$classes[] = 'swa--no-desktop';
	}
	?>
	<div id="sercon-wa" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-open="<?php echo $open ? '1' : '0'; ?>">

		<div class="swa-panel" role="dialog" aria-modal="false" aria-labelledby="swa-title" aria-hidden="true">
			<div class="swa-head">
				<svg class="swa-ecg" viewBox="0 0 300 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 20h90l8-14 10 28 10-34 9 30 7-10h166"/></svg>
				<div class="swa-avatar">
					<?php if ( $o['avatar_url'] ) : ?>
						<img src="<?php echo esc_url( $o['avatar_url'] ); ?>" alt="<?php echo esc_attr( $o['clinic_name'] ); ?>">
					<?php else : ?>
						<?php echo sercon_wa_icon_medical(); // phpcs:ignore ?>
					<?php endif; ?>
					<span class="swa-dot <?php echo $open ? 'is-on' : 'is-off'; ?>"></span>
				</div>
				<div class="swa-head-text">
					<strong id="swa-title"><?php echo esc_html( $o['clinic_name'] ); ?></strong>
					<span><?php echo esc_html( $o['agent_title'] ); ?></span>
					<em class="swa-status"><?php echo $open ? '● En línea · responde en minutos' : '● Fuera de horario'; ?></em>
				</div>
				<button type="button" class="swa-close" aria-label="Cerrar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button>
			</div>

			<div class="swa-body">
				<div class="swa-typing" aria-hidden="true"><span></span><span></span><span></span></div>
				<div class="swa-msg">
					<?php echo nl2br( esc_html( $o['greeting'] ) ); ?>
					<time><?php echo esc_html( wp_date( 'H:i' ) ); ?></time>
				</div>
				<?php if ( ! $open && $o['offline_note'] ) : ?>
					<div class="swa-msg swa-msg--note"><?php echo esc_html( $o['offline_note'] ); ?></div>
				<?php endif; ?>

				<?php if ( $items ) : ?>
					<div class="swa-options">
						<?php foreach ( $items as $i => $it ) : ?>
							<button type="button" class="swa-opt<?php echo $it['urgent'] ? ' swa-opt--urgent' : ''; ?>" style="--i:<?php echo (int) $i; ?>" data-msg="<?php echo esc_attr( $it['msg'] ); ?>" data-label="<?php echo esc_attr( $it['label'] ); ?>">
								<?php echo esc_html( $it['label'] ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<form class="swa-foot">
				<input type="text" class="swa-input" placeholder="Escribe tu consulta..." aria-label="Escribe tu consulta" maxlength="500">
				<button type="submit" class="swa-send" aria-label="Enviar por WhatsApp"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M2 21 23 12 2 3v7l15 2-15 2z"/></svg></button>
			</form>
			<div class="swa-legal">🔒 Tu información es confidencial · WhatsApp</div>
		</div>

		<div class="swa-launch-wrap">
			<?php if ( $o['button_text'] ) : ?>
				<span class="swa-label"><?php echo esc_html( $o['button_text'] ); ?></span>
			<?php endif; ?>
			<button type="button" class="swa-launch" aria-label="Escríbenos por WhatsApp" aria-expanded="false">
				<span class="swa-ring"></span><span class="swa-ring swa-ring--2"></span>
				<span class="swa-icons">
					<span class="swa-ico swa-ico--wa"><?php echo sercon_wa_icon_whatsapp(); // phpcs:ignore ?></span>
					<span class="swa-ico swa-ico--heart"><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 28s-11-6.9-11-15A6 6 0 0 1 16 9.3 6 6 0 0 1 27 13c0 8.1-11 15-11 15Z"/><path d="M6 16h6l2-4 3 8 2-4h7" fill="none" stroke="var(--swa-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
					<span class="swa-ico swa-ico--cross"><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M12 4h8v8h8v8h-8v8h-8v-8H4v-8h8z"/></svg></span>
				</span>
				<span class="swa-badge" aria-hidden="true">1</span>
			</button>
		</div>
	</div>
	<?php
} );

/**
 * Shortcode: [sercon_whatsapp text="..." msg="..."]
 */
add_shortcode( 'sercon_whatsapp', function ( $atts ) {
	$o    = sercon_wa_get();
	$atts = shortcode_atts( array(
		'text' => 'Reservar cita por WhatsApp',
		'msg'  => 'Hola Clínica Sercon, quisiera reservar una cita.',
	), $atts, 'sercon_whatsapp' );
	$url = 'https://wa.me/' . rawurlencode( $o['phone'] ) . '?text=' . rawurlencode( $atts['msg'] );
	wp_enqueue_style( 'sercon-wa', SERCON_WA_URL . 'assets/css/sercon-wa.css', array(), SERCON_WA_VERSION );
	return '<a class="swa-inline-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" data-swa-label="shortcode">' . sercon_wa_icon_whatsapp() . '<span>' . esc_html( $atts['text'] ) . '</span></a>';
} );
