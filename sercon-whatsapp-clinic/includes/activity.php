<?php
/**
 * Avisos de actividad real y anónima.
 *
 * Solo se guarda: tipo (cita / videoconsulta), especialidad y hora.
 * No se guardan nombres, teléfonos, síntomas ni IP (Ley N.° 29733).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SERCON_WA_ACTIVITY', 'sercon_wa_activity' );

/** Registra una solicitud enviada desde el formulario de cita. */
function sercon_wa_ajax_log() {
	$o = sercon_wa_get();
	if ( empty( $o['activity_enabled'] ) ) {
		wp_send_json_success();
	}

	// Límite: 1 registro por visitante cada 2 minutos (hash anónimo, no se guarda la IP).
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'swa_rl_' . md5( $ip . wp_salt( 'nonce' ) );
	if ( get_transient( $key ) ) {
		wp_send_json_success();
	}
	set_transient( $key, 1, 2 * MINUTE_IN_SECONDS );

	$type = ( isset( $_POST['type'] ) && 'virtual' === $_POST['type'] ) ? 'virtual' : 'cita'; // phpcs:ignore WordPress.Security.NonceVerification
	$spec = isset( $_POST['spec'] ) ? sanitize_text_field( wp_unslash( $_POST['spec'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	// Solo especialidades configuradas (evita que se inyecten textos arbitrarios).
	$valid = array_map( function ( $p ) { return $p[0]; }, sercon_wa_lines( $o['specialties'], 1 ) );
	if ( ! in_array( $spec, $valid, true ) ) {
		$spec = '';
	}

	$list   = get_option( SERCON_WA_ACTIVITY, array() );
	$list   = is_array( $list ) ? $list : array();
	$list[] = array( 't' => time(), 'type' => $type, 'spec' => $spec );
	$cutoff = time() - 8 * DAY_IN_SECONDS;
	$list   = array_values( array_filter( $list, function ( $e ) use ( $cutoff ) { return $e['t'] >= $cutoff; } ) );
	$list   = array_slice( $list, -200 );
	update_option( SERCON_WA_ACTIVITY, $list, false );
	wp_send_json_success();
}
add_action( 'wp_ajax_sercon_wa_log', 'sercon_wa_ajax_log' );
add_action( 'wp_ajax_nopriv_sercon_wa_log', 'sercon_wa_ajax_log' );

/** Devuelve la actividad reciente (se pide por AJAX para no depender de la caché de página). */
function sercon_wa_ajax_activity() {
	$o = sercon_wa_get();
	if ( empty( $o['activity_enabled'] ) ) {
		wp_send_json_success( array( 'events' => array(), 'week' => 0 ) );
	}
	$list   = get_option( SERCON_WA_ACTIVITY, array() );
	$list   = is_array( $list ) ? $list : array();
	$now    = time();
	$window = $now - max( 1, (int) $o['activity_hours'] ) * HOUR_IN_SECONDS;
	$week   = 0;
	$events = array();
	foreach ( array_reverse( $list ) as $e ) {
		if ( $e['t'] >= $now - 7 * DAY_IN_SECONDS ) {
			$week++;
		}
		if ( $e['t'] >= $window && count( $events ) < 8 ) {
			$events[] = array(
				'type' => $e['type'],
				'spec' => $e['spec'],
				'ago'  => max( 1, (int) round( ( $now - $e['t'] ) / 60 ) ),
			);
		}
	}
	if ( $week < max( 1, (int) $o['activity_min_week'] ) ) {
		$week = 0; // No se muestra el total semanal si es muy bajo.
	}
	nocache_headers();
	wp_send_json_success( array( 'events' => $events, 'week' => $week ) );
}
add_action( 'wp_ajax_sercon_wa_activity', 'sercon_wa_ajax_activity' );
add_action( 'wp_ajax_nopriv_sercon_wa_activity', 'sercon_wa_ajax_activity' );
