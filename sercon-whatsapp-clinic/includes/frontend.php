<?php
/**
 * Salida en la web: botón flotante, panel de chat, vistas y mensaje de salida.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Utilidades ---------- */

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

/** Divide un textarea en líneas no vacías, cada una partida por "|". */
function sercon_wa_lines( $raw, $limit = 3 ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$out[] = array_map( 'trim', explode( '|', $line, $limit ) );
		}
	}
	return $out;
}

function sercon_wa_parse_options( $raw, $o ) {
	$items = array();
	foreach ( sercon_wa_lines( $raw, 2 ) as $p ) {
		$msg    = isset( $p[1] ) && '' !== $p[1] ? $p[1] : $p[0];
		$action = '';
		if ( preg_match( '/^#(cita|virtual|sintomas|examenes)$/', $msg, $m ) ) {
			$action = $m[1];
			if ( 'virtual' === $action && empty( $o['virtual_enabled'] ) ) {
				continue;
			}
		}
		$items[] = array(
			'label'  => $p[0],
			'msg'    => $action ? '' : $msg,
			'action' => $action,
			'urgent' => (bool) preg_match( '/emergencia|urgencia/iu', $p[0] . ' ' . $msg ),
		);
	}
	return $items;
}

/**
 * Quita emojis del texto que va a WhatsApp (WhatsApp Web los muestra como "�").
 * Conserva tildes, ñ, ° y * (negrita).
 */
function sercon_wa_clean_text( $text ) {
	$text = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{2460}-\x{24FF}\x{25A0}-\x{27BF}\x{2900}-\x{297F}\x{2B00}-\x{2BFF}\x{3030}\x{303D}\x{3297}\x{3299}\x{E000}-\x{F8FF}\x{FE00}-\x{FE0F}\x{200D}\x{20E3}\x{E0020}-\x{E007F}\x{FFFD}]/u', '', (string) $text );
	$text = preg_replace( '/[ \t]{2,}/', ' ', $text );
	$text = preg_replace( '/ +([,.;:!?])/', '$1', $text );
	return trim( $text );
}

function sercon_wa_consent_html( $o ) {
	$text = esc_html( $o['consent_text'] );
	if ( $o['privacy_url'] ) {
		$link = '<a href="' . esc_url( $o['privacy_url'] ) . '" target="_blank" rel="noopener">Política de Privacidad</a>';
		$text = preg_match( '/Pol[íi]tica de Privacidad/iu', $text )
			? preg_replace( '/Pol[íi]tica de Privacidad/iu', $link, $text, 1 )
			: $text . ' (' . $link . ')';
	}
	return $text;
}

/* ---------- Assets ---------- */

add_action( 'wp_enqueue_scripts', function () {
	$o = sercon_wa_get();
	if ( empty( $o['enabled'] ) ) {
		return;
	}
	wp_enqueue_style( 'sercon-wa', SERCON_WA_URL . 'assets/css/sercon-wa.css', array(), SERCON_WA_VERSION );
	wp_add_inline_style( 'sercon-wa', sprintf( ':root{--swa-primary:%s;--swa-accent:%s;}', esc_html( $o['color_primary'] ), esc_html( $o['color_accent'] ) ) );
	wp_enqueue_script( 'sercon-wa', SERCON_WA_URL . 'assets/js/sercon-wa.js', array(), SERCON_WA_VERSION, true );
	wp_localize_script( 'sercon-wa', 'SerconWA', array(
		'phone'       => $o['phone'],
		'clinic'      => $o['clinic_name'],
		'defaultMsg'  => $o['default_msg'],
		'autoOpen'    => (int) $o['auto_open'],
		'delay'       => (int) $o['delay'],
		'track'       => (int) $o['track_events'],
		'isOpen'      => sercon_wa_is_open( $o ) ? 1 : 0,
		'exit'        => (int) $o['exit_enabled'],
		'emergency'   => $o['emergency_phone'],
		'ajax'        => admin_url( 'admin-ajax.php' ),
		'activity'    => (int) $o['activity_enabled'],
		'nudge'       => (int) $o['nudge_enabled'],
		'nudgeDelay'  => (int) $o['nudge_delay'],
	) );
} );

/* ---------- HTML ---------- */

add_action( 'wp_footer', function () {
	$o = sercon_wa_get();
	if ( empty( $o['enabled'] ) ) {
		return;
	}
	$open        = sercon_wa_is_open( $o );
	$items       = sercon_wa_parse_options( $o['options'], $o );
	$specialties = array_map( function ( $p ) { return $p[0]; }, sercon_wa_lines( $o['specialties'], 1 ) );
	$exams       = sercon_wa_lines( $o['exams'], 2 );
	$symptoms    = sercon_wa_lines( $o['symptoms'], 3 );
	$classes     = array( 'swa', 'swa--' . $o['position'] );
	if ( empty( $o['show_mobile'] ) ) {
		$classes[] = 'swa--no-mobile';
	}
	if ( empty( $o['show_desktop'] ) ) {
		$classes[] = 'swa--no-desktop';
	}
	$wa_icon = sercon_wa_icon_whatsapp();
	?>
	<div id="sercon-wa" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-view="home">

		<div class="swa-panel" role="dialog" aria-modal="false" aria-labelledby="swa-title" aria-hidden="true">
			<div class="swa-head">
				<svg class="swa-ecg" viewBox="0 0 300 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 20h90l8-14 10 28 10-34 9 30 7-10h166"/></svg>
				<button type="button" class="swa-back" aria-label="Volver al menú"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
				<div class="swa-avatar<?php echo $o['avatar_url'] ? '' : ' swa-avatar--logo'; ?>">
					<?php if ( $o['avatar_url'] ) : ?>
						<img src="<?php echo esc_url( $o['avatar_url'] ); ?>" alt="<?php echo esc_attr( $o['clinic_name'] ); ?>">
					<?php else : ?>
						<img src="<?php echo esc_url( SERCON_WA_URL . 'assets/img/logo-sercon.png' ); ?>" alt="<?php echo esc_attr( $o['clinic_name'] ); ?>" width="48" height="48">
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

				<!-- Vista: inicio -->
				<section class="swa-view swa-view--home" data-view="home">
					<div class="swa-typing" aria-hidden="true"><span></span><span></span><span></span></div>
					<div class="swa-msg">
						<?php echo str_replace( '{saludo}', '<span class="swa-saludo">¡Hola!</span>', nl2br( esc_html( $o['greeting'] ) ) ); // phpcs:ignore ?>
						<time><?php echo esc_html( wp_date( 'H:i' ) ); ?></time>
					</div>
					<?php if ( ! $open && $o['offline_note'] ) : ?>
						<div class="swa-msg swa-msg--note"><?php echo esc_html( $o['offline_note'] ); ?></div>
					<?php endif; ?>
					<?php if ( $o['rating'] ) : ?>
						<?php $reviews = sercon_wa_lines( $o['reviews'], 3 ); ?>
						<div class="swa-reviews">
							<div class="swa-rating">
								<span class="swa-g" aria-hidden="true"><?php echo sercon_wa_icon_google(); // phpcs:ignore ?></span>
								<strong><?php echo esc_html( number_format_i18n( (float) $o['rating'], 1 ) ); ?></strong>
								<span class="swa-stars" style="--r:<?php echo esc_attr( (float) $o['rating'] ); ?>" aria-label="<?php echo esc_attr( $o['rating'] . ' de 5 estrellas' ); ?>"></span>
								<?php if ( '' !== $o['rating_count'] ) : ?>
									<span class="swa-rcount"><?php echo esc_html( number_format_i18n( (int) $o['rating_count'] ) ); ?> opiniones</span>
								<?php endif; ?>
							</div>
							<?php if ( $reviews ) : ?>
								<div class="swa-quotes">
									<?php foreach ( $reviews as $i => $rv ) : ?>
										<blockquote class="swa-quote<?php echo 0 === $i ? ' is-on' : ''; ?>">
											<p>“<?php echo esc_html( isset( $rv[1] ) ? $rv[1] : '' ); ?>”</p>
											<cite><?php echo esc_html( str_repeat( '★', max( 1, min( 5, isset( $rv[2] ) ? (int) $rv[2] : 5 ) ) ) ); ?> · <?php echo esc_html( $rv[0] ); ?></cite>
										</blockquote>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
							<?php if ( $o['reviews_url'] ) : ?>
								<a class="swa-rlink" href="<?php echo esc_url( $o['reviews_url'] ); ?>" target="_blank" rel="noopener">Ver opiniones en Google ›</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ( $items ) : ?>
						<div class="swa-options">
							<?php foreach ( $items as $i => $it ) : ?>
								<button type="button" class="swa-opt<?php echo $it['urgent'] ? ' swa-opt--urgent' : ''; ?><?php echo $it['action'] ? ' swa-opt--action' : ''; ?>" style="--i:<?php echo (int) $i; ?>" data-msg="<?php echo esc_attr( $it['msg'] ); ?>" data-action="<?php echo esc_attr( $it['action'] ); ?>" data-label="<?php echo esc_attr( $it['label'] ); ?>">
									<span><?php echo esc_html( $it['label'] ); ?></span>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>

				<!-- Vista: formulario de cita / videoconsulta -->
				<section class="swa-view" data-view="cita" hidden>
					<div class="swa-msg swa-msg--static">📋 Completa tus datos y te llevamos a WhatsApp con tu solicitud lista. ¡Toma menos de 1 minuto!</div>
					<form class="swa-form" novalidate>
						<div class="swa-field">
							<label for="swa-name">Nombre completo *</label>
							<input type="text" id="swa-name" name="name" autocomplete="name" maxlength="80" placeholder="Ej: Ana Torres" required>
						</div>
						<div class="swa-field">
							<label for="swa-spec">Especialidad *</label>
							<select id="swa-spec" name="spec" required>
								<option value="">Selecciona una especialidad</option>
								<?php foreach ( $specialties as $s ) : ?>
									<option value="<?php echo esc_attr( $s ); ?>"><?php echo esc_html( $s ); ?></option>
								<?php endforeach; ?>
								<option value="No estoy seguro(a)">No estoy seguro(a)</option>
							</select>
						</div>
						<div class="swa-row">
							<div class="swa-field">
								<label for="swa-date">Fecha preferida *</label>
								<input type="date" id="swa-date" name="date" required>
							</div>
							<div class="swa-field">
								<span class="swa-flabel">Turno</span>
								<div class="swa-seg">
									<label><input type="radio" name="shift" value="mañana" checked><span>Mañana</span></label>
									<label><input type="radio" name="shift" value="tarde"><span>Tarde</span></label>
								</div>
							</div>
						</div>
						<?php if ( ! empty( $o['virtual_enabled'] ) ) : ?>
							<div class="swa-field">
								<span class="swa-flabel">Modalidad</span>
								<div class="swa-seg">
									<label><input type="radio" name="mode" value="presencial" checked><span>🏥 Presencial</span></label>
									<label><input type="radio" name="mode" value="virtual"><span>💻 Videollamada</span></label>
								</div>
							</div>
						<?php endif; ?>
						<div class="swa-field">
							<label for="swa-note">Comentario (opcional)</label>
							<input type="text" id="swa-note" name="note" maxlength="200" placeholder="Ej: es mi primera consulta">
						</div>
						<label class="swa-consent">
							<input type="checkbox" name="consent" required>
							<span class="swa-check" aria-hidden="true"></span>
							<span><?php echo sercon_wa_consent_html( $o ); // phpcs:ignore ?></span>
						</label>
						<p class="swa-error" role="alert" hidden></p>
						<button type="submit" class="swa-submit"><?php echo $wa_icon; // phpcs:ignore ?><span>Enviar solicitud por WhatsApp</span></button>
					</form>
				</section>

				<!-- Vista: orientación por síntomas -->
				<section class="swa-view" data-view="sintomas" hidden>
					<div class="swa-msg swa-msg--static">🩺 Marca lo que sientes y te orientamos a la especialidad adecuada.</div>
					<div class="swa-chips">
						<?php foreach ( $symptoms as $sy ) : ?>
							<label class="swa-chip<?php echo ( isset( $sy[2] ) && '1' === $sy[2] ) ? ' swa-chip--urgent' : ''; ?>">
								<input type="checkbox" value="<?php echo esc_attr( $sy[0] ); ?>" data-spec="<?php echo esc_attr( isset( $sy[1] ) ? $sy[1] : 'Medicina General' ); ?>" data-urgent="<?php echo ( isset( $sy[2] ) && '1' === $sy[2] ) ? '1' : '0'; ?>">
								<span><?php echo esc_html( $sy[0] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<button type="button" class="swa-primary swa-sym-go" disabled>Ver recomendación</button>
					<div class="swa-result" aria-live="polite"></div>
					<p class="swa-disclaimer">ℹ️ Orientación referencial. No reemplaza la evaluación de un médico.</p>
				</section>

				<!-- Vista: preparación para exámenes -->
				<section class="swa-view" data-view="examenes" hidden>
					<div class="swa-msg swa-msg--static">🧪 Elige tu examen para ver cómo prepararte.</div>
					<div class="swa-list">
						<?php foreach ( $exams as $ex ) : ?>
							<button type="button" class="swa-list-item" data-name="<?php echo esc_attr( $ex[0] ); ?>" data-prep="<?php echo esc_attr( isset( $ex[1] ) ? $ex[1] : '' ); ?>">
								<span><?php echo esc_html( $ex[0] ); ?></span>
								<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
							</button>
						<?php endforeach; ?>
					</div>
					<div class="swa-result" aria-live="polite"></div>
					<p class="swa-disclaimer">ℹ️ Indicaciones generales. Confirma con la clínica según tu orden médica.</p>
				</section>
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
					<span class="swa-ico swa-ico--wa"><?php echo $wa_icon; // phpcs:ignore ?></span>
					<span class="swa-ico swa-ico--heart"><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 28s-11-6.9-11-15A6 6 0 0 1 16 9.3 6 6 0 0 1 27 13c0 8.1-11 15-11 15Z"/><path d="M6 16h6l2-4 3 8 2-4h7" fill="none" stroke="var(--swa-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
					<span class="swa-ico swa-ico--cross"><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M12 4h8v8h8v8h-8v8h-8v-8H4v-8h8z"/></svg></span>
				</span>
				<span class="swa-badge" aria-hidden="true">1</span>
			</button>
		</div>

		<?php if ( ! empty( $o['exit_enabled'] ) ) : ?>
			<!-- Mensaje de salida -->
			<div class="swa-exit" role="dialog" aria-modal="true" aria-labelledby="swa-exit-title" hidden>
				<div class="swa-exit-card">
					<button type="button" class="swa-exit-x" aria-label="Cerrar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button>
					<div class="swa-exit-icon" aria-hidden="true">
						<svg viewBox="0 0 32 32"><path fill="currentColor" d="M16 28s-11-6.9-11-15A6 6 0 0 1 16 9.3 6 6 0 0 1 27 13c0 8.1-11 15-11 15Z"/><path d="M6 16h6l2-4 3 8 2-4h7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</div>
					<h3 id="swa-exit-title"><?php echo esc_html( $o['exit_title'] ); ?></h3>
					<p><?php echo esc_html( $o['exit_text'] ); ?></p>
					<button type="button" class="swa-exit-yes"><?php echo $wa_icon; // phpcs:ignore ?><span><?php echo esc_html( $o['exit_button'] ); ?></span></button>
					<button type="button" class="swa-exit-no">No, gracias</button>
				</div>
			</div>
		<?php endif; ?>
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
	$url = 'https://wa.me/' . rawurlencode( $o['phone'] ) . '?text=' . rawurlencode( sercon_wa_clean_text( $atts['msg'] ) );
	wp_enqueue_style( 'sercon-wa', SERCON_WA_URL . 'assets/css/sercon-wa.css', array(), SERCON_WA_VERSION );
	return '<a class="swa-inline-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . sercon_wa_icon_whatsapp() . '<span>' . esc_html( $atts['text'] ) . '</span></a>';
} );
