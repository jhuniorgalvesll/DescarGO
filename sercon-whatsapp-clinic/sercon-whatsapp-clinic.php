<?php
/**
 * Plugin Name:       Sercon WhatsApp Clínica
 * Plugin URI:        https://www.clinicasercon.org.pe/
 * Description:       Botón flotante de WhatsApp con animación médica, saludo automático, formulario de citas, videoconsulta, orientación por síntomas, preparación para exámenes, aviso de privacidad (Ley 29733) y mensaje de salida para Clínica Sercon.
 * Version:           2.1.0
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Clínica Sercon
 * License:           GPLv2 or later
 * Text Domain:       sercon-wa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SERCON_WA_VERSION', '2.1.0' );
define( 'SERCON_WA_DB', 3 );
define( 'SERCON_WA_URL', plugin_dir_url( __FILE__ ) );
define( 'SERCON_WA_DIR', plugin_dir_path( __FILE__ ) );
define( 'SERCON_WA_OPTION', 'sercon_wa_settings' );

/**
 * Valores por defecto.
 */
function sercon_wa_defaults() {
	return array(
		'enabled'         => 1,
		'phone'           => '51925178210',
		'clinic_name'     => 'Clínica Sercon',
		'agent_title'     => 'Asesora de Atención al Paciente',
		'avatar_url'      => '',
		'greeting'        => "{saludo} 👋 Bienvenido(a) a Clínica Sercon.\nSoy tu asesora virtual. ¿En qué podemos ayudarte hoy? 🩺",
		'default_msg'     => 'Hola Clínica Sercon, quisiera información. (Escribo desde: {page})',
		'options'         => sercon_wa_default_options(),
		'button_text'     => '¿Necesitas una cita?',
		'position'        => 'right',
		'color_primary'   => '#0a7cc1',
		'color_accent'    => '#25d366',
		'auto_open'       => 1,
		'delay'           => 6,
		'hours_enabled'   => 1,
		'hours_start'     => '07:00',
		'hours_end'       => '21:00',
		'days'            => array( '1', '2', '3', '4', '5', '6' ),
		'offline_note'    => 'Ahora estamos fuera de horario, déjanos tu mensaje y te responderemos a primera hora. Para emergencias acude a nuestro servicio de emergencia.',
		'show_mobile'     => 1,
		'show_desktop'    => 1,
		'track_events'    => 1,

		// Formulario de citas + videoconsulta.
		'specialties'     => "Medicina General\nPediatría\nGinecología y Obstetricia\nCardiología\nTraumatología\nDermatología\nGastroenterología\nNeurología\nOftalmología\nOdontología\nLaboratorio clínico\nEcografía",
		'virtual_enabled' => 1,

		// Preparación para exámenes: Examen|Indicaciones.
		'exams'           => "Análisis de sangre (hemograma, glucosa)|Ayuno de 8 a 12 horas. Puedes tomar agua. Trae tu orden médica y DNI.\nPerfil lipídico (colesterol, triglicéridos)|Ayuno de 12 horas. Evita alcohol y comidas grasosas el día anterior.\nExamen de orina|Recolecta la primera orina de la mañana en un frasco estéril, desechando el primer chorro. Entrégala antes de 2 horas.\nEcografía abdominal|Ayuno de 6 a 8 horas. No fumar ni masticar chicle antes del examen.\nEcografía pélvica|Toma 1 litro de agua 1 hora antes y no orines hasta el examen (vejiga llena).\nPrueba de embarazo en sangre|No requiere ayuno. Trae tu DNI.",

		// Orientación por síntomas: Síntoma|Especialidad|1 (=urgente).
		'symptoms'        => "Fiebre o malestar general|Medicina General\nTos o dolor de garganta|Medicina General\nMi hijo/a está enfermo|Pediatría\nControl de embarazo|Ginecología y Obstetricia\nPresión alta o palpitaciones|Cardiología\nDolor de huesos o articulaciones|Traumatología\nManchas o problemas de la piel|Dermatología\nDolor de estómago o acidez|Gastroenterología\nDolor de cabeza frecuente|Neurología\nVisión borrosa|Oftalmología\nDolor de pecho intenso|Emergencia|1\nDificultad para respirar|Emergencia|1\nSangrado abundante o desmayo|Emergencia|1",
		'emergency_phone' => '',

		// Privacidad (Ley N.° 29733).
		'privacy_url'     => '',
		'consent_text'    => 'Acepto la Política de Privacidad y autorizo el tratamiento de mis datos personales y de salud para gestionar mi atención, conforme a la Ley N.° 29733.',

		// Mensaje de salida.
		'exit_enabled'    => 1,
		'exit_title'      => '¿Te ayudamos a reservar tu cita?',
		'exit_text'       => 'Antes de irte, déjanos ayudarte. Te atendemos por WhatsApp en minutos, sin colas ni llamadas.',
		'exit_button'     => 'Sí, reservar mi cita',

		// Avisos de actividad real (anónimos).
		'activity_enabled'  => 1,
		'activity_hours'    => 48,
		'activity_min_week' => 5,

		// Opiniones de Google (solo datos reales).
		'rating'          => '',
		'rating_count'    => '',
		'reviews_url'     => '',
		'reviews'         => '',

		// Sacudida del botón por inactividad.
		'nudge_enabled'   => 1,
		'nudge_delay'     => 25,
	);
}

function sercon_wa_default_options() {
	return "📅 Reservar una cita|#cita\n💻 Consulta virtual (videollamada)|#virtual\n🩺 ¿Qué especialidad necesito?|#sintomas\n🧪 Preparación para exámenes|#examenes\n👨‍⚕️ Especialidades y médicos|Hola, quisiera conocer las especialidades y médicos disponibles.\n📄 Resultados de laboratorio|Hola, quisiera consultar sobre mis resultados de laboratorio.\n💳 Precios y seguros|Hola, quisiera información sobre precios, convenios y seguros que aceptan.\n🚑 Emergencia / Urgencia|Hola, tengo una URGENCIA y necesito atención inmediata.";
}

function sercon_wa_get() {
	$opts = get_option( SERCON_WA_OPTION, array() );
	$o    = wp_parse_args( is_array( $opts ) ? $opts : array(), sercon_wa_defaults() );
	if ( '' === $o['privacy_url'] && function_exists( 'get_privacy_policy_url' ) ) {
		$o['privacy_url'] = get_privacy_policy_url();
	}
	return $o;
}

register_activation_hook( __FILE__, function () {
	if ( false === get_option( SERCON_WA_OPTION ) ) {
		add_option( SERCON_WA_OPTION, sercon_wa_defaults() );
	}
	update_option( 'sercon_wa_db', SERCON_WA_DB );
} );

/**
 * Migración desde v1.x: agrega las nuevas opciones del menú (cita, virtual,
 * síntomas, exámenes) conservando las opciones personalizadas.
 */
add_action( 'plugins_loaded', function () {
	$db = (int) get_option( 'sercon_wa_db', 1 );
	if ( $db >= SERCON_WA_DB ) {
		return;
	}
	$opts = get_option( SERCON_WA_OPTION );
	if ( is_array( $opts ) ) {
		// v2: nuevas acciones del menú.
		if ( $db < 2 && ! empty( $opts['options'] ) && false === strpos( $opts['options'], '#cita' ) ) {
			$lines = array_filter( preg_split( '/\r\n|\r|\n/', $opts['options'] ), function ( $l ) {
				return 0 !== strpos( trim( $l ), '📅 Reservar una cita|' );
			} );
			$new             = "📅 Reservar una cita|#cita\n💻 Consulta virtual (videollamada)|#virtual\n🩺 ¿Qué especialidad necesito?|#sintomas\n🧪 Preparación para exámenes|#examenes";
			$opts['options'] = $new . "\n" . implode( "\n", $lines );
		}
		// v3: saludo según la hora.
		if ( $db < 3 && ! empty( $opts['greeting'] ) && false === strpos( $opts['greeting'], '{saludo}' ) && 0 === strpos( $opts['greeting'], '¡Hola!' ) ) {
			$opts['greeting'] = '{saludo}' . substr( $opts['greeting'], strlen( '¡Hola!' ) );
		}
		update_option( SERCON_WA_OPTION, $opts );
	}
	update_option( 'sercon_wa_db', SERCON_WA_DB );
} );

require_once SERCON_WA_DIR . 'includes/icons.php';
require_once SERCON_WA_DIR . 'includes/admin.php';
require_once SERCON_WA_DIR . 'includes/frontend.php';
require_once SERCON_WA_DIR . 'includes/activity.php';
