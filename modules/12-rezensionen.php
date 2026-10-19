<?php
/* Matrixxer Core – Modul: Rezensionen (Deutsch) */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer Academy – Eigene Rezensions-Anzeige mit Filter, Bewertungsformular,
 * Kaufverifizierung, automatischem Dankeschön-Gutschein (Digistore24) und
 * Hostinger-Reach-Anbindung.
 *
 * Einfügen als PHP-Snippet in WPCode ("Nur PHP", überall ausführen).
 * Shortcode danach z.B. auf /rezensionen/ einfügen: [matrixxer_bewertungen]
 *
 * WICHTIG – diese Werte gleich am Anfang nach eigenem Geschmack anpassen:
 */
define( 'MX_NOTIFY_EMAIL', 'info@matrixxer.com' ); // wohin die "Neue Bewertung"-Mail geht

define( 'MX_REVIEW_VOUCHER_PRODUCT_IDS', 'all' );  // 'all' oder z.B. '123,456'
define( 'MX_REVIEW_VOUCHER_TYPE', 'rate' );         // 'rate' (Prozent) oder 'amount' (fester Betrag)
define( 'MX_REVIEW_VOUCHER_VALUE', 15 );            // Höhe des Rabatts
define( 'MX_REVIEW_VOUCHER_VALID_DAYS', 30 );       // Gültigkeit des Gutscheins in Tagen

// Digistore24-API-Key (Digistore24 -> Einstellungen -> API, "voller Zugriff").
if ( ! defined( 'MX_DIGISTORE_API_KEY' ) ) { define( 'MX_DIGISTORE_API_KEY', '' ); };

// Hostinger-Reach-API-Token hier eintragen (hPanel -> Konto -> API-Token erstellen).
if ( ! defined( 'MX_REACH_API_TOKEN' ) ) { define( 'MX_REACH_API_TOKEN', '' ); };


/**
 * ---------------------------------------------------------------------------
 * 1) SHORTCODE: Anzeige + Filter + Bewertungsformular
 * ---------------------------------------------------------------------------
 */
add_shortcode( 'matrixxer_bewertungen', 'mx_reviews_shortcode' );

function mx_reviews_shortcode( $atts ) {

	$per_page   = 6;
	$paged      = max( 1, intval( $_GET['mx_seite'] ?? 1 ) );
	$cat_slug   = sanitize_title( $_GET['mx_kategorie'] ?? '' );
	$product_id = intval( $_GET['mx_produkt'] ?? 0 );
	$status_msg = sanitize_text_field( $_GET['mx_status'] ?? '' );

	// -- Produkt-IDs ermitteln, je nach Filter --
	$post__in = null;
	if ( $product_id ) {
		$post__in = array( $product_id );
	} elseif ( $cat_slug ) {
		$post__in = get_posts( array(
			'post_type'      => 'product',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $cat_slug,
			) ),
		) );
		if ( empty( $post__in ) ) {
			$post__in = array( 0 ); // keine Treffer
		}
	}

	// -- Gesamtzahl für Paginierung --
	$count_args = array(
		'status' => 'approve',
		'type'   => 'review',
		'count'  => true,
	);
	if ( $post__in ) {
		$count_args['post__in'] = $post__in;
	}
	$total = get_comments( $count_args );

	// -- Aktuelle Seite laden --
	$query_args = array(
		'status'  => 'approve',
		'type'    => 'review',
		'number'  => $per_page,
		'paged'   => $paged,
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	);
	if ( $post__in ) {
		$query_args['post__in'] = $post__in;
	}
	$comments = get_comments( $query_args );

	// -- Kategorien & Produkte für die Filter-Dropdowns --
	$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
	$products   = get_posts( array(
		'post_type'      => 'product',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	ob_start();
	?>
	<style>
		.mx-reviews{max-width:800px;margin:0 auto}
		.mx-reviews,.mx-reviews *{box-sizing:border-box}
		.mx-reviews .mx-filter{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px}
		.mx-reviews .mx-filter select,.mx-reviews .mx-filter button{padding:8px 12px;border-radius:6px;border:1px solid #ccc;flex:1 1 160px;min-width:0;max-width:100%}
		@media (max-width:600px){
			.mx-reviews .mx-filter{flex-direction:column}
			.mx-reviews .mx-filter select,.mx-reviews .mx-filter button{flex:0 0 auto;width:100%}
		}
		.mx-reviews .mx-review{border-bottom:1px solid #eee;padding:16px 0}
		.mx-reviews .mx-stars{color:#e5a90a;font-size:18px;letter-spacing:1px}
		.mx-reviews .mx-verified{display:inline-block;background:#eafaf0;color:#1e7e45;font-size:12px;padding:2px 8px;border-radius:10px;margin-left:8px}
		.mx-reviews .mx-product{font-size:13px;color:#777}
		.mx-reviews .mx-form{background:#f9f7fc;padding:20px;border-radius:10px;margin-top:32px}
		.mx-reviews .mx-form label{display:block;margin-top:12px;font-weight:600}
		.mx-reviews .mx-form input[type=text],.mx-reviews .mx-form input[type=email],.mx-reviews .mx-form select,.mx-reviews .mx-form textarea{width:100%;padding:8px;border-radius:6px;border:1px solid #ccc;margin-top:4px}
		.mx-reviews .mx-form .mx-stars-input label{display:inline;font-weight:normal;margin-right:10px}
		.mx-reviews .mx-msg{padding:12px 16px;border-radius:8px;margin-bottom:20px}
		.mx-reviews .mx-msg.ok{background:#eafaf0;color:#1e7e45}
		.mx-reviews .mx-msg.err{background:#fdecea;color:#a02622}
		.mx-reviews .mx-honeypot{position:absolute;left:-9999px}
	</style>
	<div class="mx-reviews">

		<?php if ( $status_msg ) : ?>
			<div class="mx-msg <?php echo $status_msg === 'ok' ? 'ok' : 'err'; ?>">
				<?php
				switch ( $status_msg ) {
					case 'ok':
						echo 'Danke für deine Bewertung! Sie wird nach kurzer Prüfung veröffentlicht – deinen Gutschein-Code bekommst du per E-Mail, sobald sie freigegeben ist.';
						break;
					case 'not_verified':
						echo 'Wir konnten unter dieser E-Mail-Adresse keinen Kauf dieses Produkts finden. Bitte nutze die E-Mail-Adresse, mit der du bestellt hast.';
						break;
					case 'duplicate':
						echo 'Für dieses Produkt liegt unter dieser E-Mail-Adresse bereits eine Bewertung von dir vor.';
						break;
					default:
						echo 'Es gab ein Problem beim Absenden. Bitte versuch es noch einmal.';
				}
				?>
			</div>
		<?php endif; ?>

		<form class="mx-filter" method="get">
			<select name="mx_kategorie">
				<option value="">Alle Kategorien</option>
				<?php foreach ( $categories as $cat ) : ?>
					<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $cat_slug, $cat->slug ); ?>>
						<?php echo esc_html( $cat->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<select name="mx_produkt">
				<option value="">Alle Produkte</option>
				<?php foreach ( $products as $p ) : ?>
					<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( $product_id, $p->ID ); ?>>
						<?php echo esc_html( $p->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<button type="submit">Filtern</button>
		</form>

		<p><strong><?php echo intval( $total ); ?></strong> Bewertungen</p>

		<?php foreach ( $comments as $c ) :
			$rating   = intval( get_comment_meta( $c->comment_ID, 'rating', true ) );
			$verified = get_comment_meta( $c->comment_ID, 'verified', true );
			?>
			<div class="mx-review">
				<div class="mx-stars"><?php echo str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ); ?></div>
				<strong><?php echo esc_html( $c->comment_author ); ?></strong>
				<?php if ( $verified ) : ?><span class="mx-verified">Verifizierter Kauf</span><?php endif; ?>
				<div class="mx-product"><?php echo esc_html( get_the_title( $c->comment_post_ID ) ); ?></div>
				<p><?php echo esc_html( function_exists( 'mxrf_text' ) ? mxrf_text( $c ) : $c->comment_content ); ?></p>
			</div>
		<?php endforeach; ?>

		<?php
		$max_pages = max( 1, ceil( $total / $per_page ) );
		if ( $max_pages > 1 ) : ?>
			<div class="mx-pagination">
				<?php for ( $i = 1; $i <= $max_pages; $i++ ) :
					$url = add_query_arg( 'mx_seite', $i );
					?>
					<a href="<?php echo esc_url( $url ); ?>" <?php echo $i === $paged ? 'style="font-weight:bold"' : ''; ?>>
						<?php echo $i; ?>
					</a>
				<?php endfor; ?>
			</div>
		<?php endif; ?>

		<div class="mx-form">
			<h3>Deine eigene Bewertung abgeben</h3>
			<p>Nur mit der E-Mail-Adresse möglich, mit der das Produkt gekauft wurde – dafür gibt's einen Dankeschön-Gutschein.</p>
			<form method="post">
				<?php wp_nonce_field( 'mx_review_submit_action', 'mx_review_nonce' ); ?>
				<input type="text" name="mx_website" class="mx-honeypot" tabindex="-1" autocomplete="off">

				<label>Name</label>
				<input type="text" name="mx_name" required>

				<label>E-Mail (die Bestell-E-Mail)</label>
				<input type="email" name="mx_email" required>

				<label>Produkt</label>
				<select name="mx_product_id" required>
					<option value="">Bitte wählen</option>
					<?php foreach ( $products as $p ) : ?>
						<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( $product_id, $p->ID ); ?>>
							<?php echo esc_html( $p->post_title ); ?>
						</option>
					<?php endforeach; ?>
				</select>

				<label>Bewertung</label>
				<div class="mx-stars-input">
					<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
						<label><input type="radio" name="mx_rating" value="<?php echo $i; ?>" <?php checked( $i, 5 ); ?>> <?php echo $i; ?> ★</label>
					<?php endfor; ?>
				</div>

				<label>Deine Bewertung</label>
				<textarea name="mx_text" rows="4" required></textarea>

				<p><button type="submit" name="mx_review_submit" value="1">Bewertung absenden</button></p>
			</form>
		</div>
	</div>
	<?php
	return ob_get_clean();
}


/**
 * ---------------------------------------------------------------------------
 * 2) FORMULAR-VERARBEITUNG (läuft früh, damit ein sauberer Redirect möglich ist)
 * ---------------------------------------------------------------------------
 */
add_action( 'init', 'mx_handle_review_submission' );

function mx_handle_review_submission() {

	if ( empty( $_POST['mx_review_submit'] ) || empty( $_POST['mx_review_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( $_POST['mx_review_nonce'], 'mx_review_submit_action' ) ) {
		return;
	}

	// Honeypot: wenn ausgefüllt, ist es ein Bot -> einfach nichts tun.
	if ( ! empty( $_POST['mx_website'] ) ) {
		return;
	}

	$name       = sanitize_text_field( $_POST['mx_name'] ?? '' );
	$email      = sanitize_email( $_POST['mx_email'] ?? '' );
	$product_id = intval( $_POST['mx_product_id'] ?? 0 );
	$rating     = max( 1, min( 5, intval( $_POST['mx_rating'] ?? 0 ) ) );
	$text       = sanitize_textarea_field( $_POST['mx_text'] ?? '' );

	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/rezensionen/' );

	if ( ! $name || ! is_email( $email ) || ! $product_id || ! $text ) {
		wp_safe_redirect( add_query_arg( 'mx_status', 'error', $redirect ) );
		exit;
	}

	// Kaufverifizierung: nur echte Käufer dürfen bewerten.
	// (bewusst NICHT wc_customer_bought_product() - auf dieser Seite unzuverlässig bei
	// den per Digistore24-Webhook angelegten Bestellungen, daher direkte Order-Abfrage.)
	if ( ! mx_customer_bought_product( $email, $product_id ) ) {
		wp_safe_redirect( add_query_arg( 'mx_status', 'not_verified', $redirect ) );
		exit;
	}

	// Doppelte Bewertung fürs gleiche Produkt verhindern.
	$existing = get_comments( array(
		'post_id'     => $product_id,
		'author_email'=> $email,
		'type'        => 'review',
		'number'      => 1,
	) );
	if ( ! empty( $existing ) ) {
		wp_safe_redirect( add_query_arg( 'mx_status', 'duplicate', $redirect ) );
		exit;
	}

	$comment_id = wp_insert_comment( array(
		'comment_post_ID'      => $product_id,
		'comment_author'       => $name,
		'comment_author_email' => $email,
		'comment_content'      => $text,
		'comment_type'         => 'review',
		'comment_approved'     => 0, // erst manuell freigeben
		'comment_date'         => current_time( 'mysql' ),
		'comment_date_gmt'     => current_time( 'mysql', 1 ),
	) );

	if ( $comment_id ) {
		update_comment_meta( $comment_id, 'rating', $rating );
		update_comment_meta( $comment_id, 'verified', 1 ); // Kauf wurde oben bereits geprüft

		// Dich per Mail benachrichtigen, damit du die Bewertung freigeben kannst.
		mx_notify_new_review( $name, $email, $product_id, $rating, $text );
	}

	wp_safe_redirect( add_query_arg( 'mx_status', 'ok', $redirect ) );
	exit;
}

/**
 * Prüft anhand echter WooCommerce-Bestellungen (auch der per Digistore24-Webhook
 * angelegten), ob eine E-Mail-Adresse ein bestimmtes Produkt gekauft hat.
 */
function mx_customer_bought_product( $email, $product_id ) {

	$orders = wc_get_orders( array(
		'billing_email' => $email,
		'status'        => array( 'completed', 'processing' ),
		'limit'         => -1,
		'return'        => 'objects',
	) );

	foreach ( $orders as $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( (int) $item->get_product_id() === (int) $product_id
				|| (int) $item->get_variation_id() === (int) $product_id ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Benachrichtigt dich per Mail über eine neue, noch nicht freigegebene Bewertung.
 */
function mx_notify_new_review( $name, $email, $product_id, $rating, $text ) {

	$product_name = get_the_title( $product_id );
	$stars        = str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating );

	$subject = 'Neue Bewertung wartet auf Freigabe: ' . $product_name;
	$body    = "Neue Bewertung eingegangen:\n\n"
	         . "Produkt: {$product_name}\n"
	         . "Name: {$name}\n"
	         . "E-Mail: {$email}\n"
	         . "Bewertung: {$stars}\n\n"
	         . "Text:\n{$text}\n\n"
	         . 'Freigeben unter: ' . admin_url( 'edit-comments.php?comment_status=moderated' );

	wp_mail( MX_NOTIFY_EMAIL, $subject, $body );
}


/**
 * ---------------------------------------------------------------------------
 * 3) BEI FREIGABE: Digistore24-Gutschein erstellen, per Mail schicken, an Reach übermitteln
 * ---------------------------------------------------------------------------
 */
add_action( 'transition_comment_status', 'mx_on_review_approved', 10, 3 );

function mx_on_review_approved( $new_status, $old_status, $comment ) {

	if ( $new_status !== 'approved' || $old_status === 'approved' ) {
		return;
	}
	if ( $comment->comment_type !== 'review' ) {
		return;
	}
	// Trust-Badge-Cache invalidieren, damit die Startseite die neue Bewertung mitzählt.
	delete_transient( 'mx_trust_badge_stats' );

	// Nicht doppelt verarbeiten, falls der Status mehrfach wechselt.
	if ( get_comment_meta( $comment->comment_ID, 'mx_reward_sent', true ) ) {
		return;
	}

	$email = $comment->comment_author_email;
	$name  = $comment->comment_author;

	$debug = '';
	$code  = mx_create_digistore_voucher( $debug );

	if ( ! $code ) {
		// Gutschein konnte nicht erzeugt werden -> dich informieren, inkl. der genauen
		// Fehlermeldung von Digistore24, statt es stillschweigend zu verschlucken.
		wp_mail(
			MX_NOTIFY_EMAIL,
			'Gutschein-Erstellung fehlgeschlagen',
			"Für die freigegebene Bewertung von {$name} ({$email}) konnte kein Digistore24-Gutschein erzeugt werden. Bitte manuell in Digistore24 einen Code erstellen und an {$email} schicken.\n\nFehlerdetails (zur Diagnose):\n{$debug}"
		);
		update_comment_meta( $comment->comment_ID, 'mx_reward_sent', 1 );
		return;
	}

	// -- Gutschein per Mail zustellen --
	$subject = 'Danke für deine Bewertung – dein Gutschein von Matrixxer Academy';
	$body    = "Hallo {$name},\n\ndanke für deine Bewertung! Als kleines Dankeschön hier dein persönlicher Gutschein-Code für deinen nächsten Einkauf:\n\n{$code}\n\n"
	         . "Gültig für " . MX_REVIEW_VOUCHER_VALID_DAYS . " Tage.\n\nLiebe Grüße\nDein Matrixxer-Team";
	wp_mail( $email, $subject, $body );

	// -- Kontakt an Hostinger Reach übermitteln (siehe Hinweis in der Anleitung) --
	mx_send_to_reach( $email, $name );

	update_comment_meta( $comment->comment_ID, 'mx_reward_sent', 1 );
}

/**
 * Erstellt einen einmaligen Digistore24-Gutscheincode über die Digistore24-API
 * (Funktion "createVoucher") und gibt den Code zurück, oder false bei Fehler.
 *
 * WICHTIG: Parameter unten nach aktuellem Stand der öffentlichen Digistore24-
 * Entwicklerdoku gesetzt, aber bitte einmal mit einem echten Testaufruf prüfen,
 * bevor du dich voll darauf verlässt (siehe Hinweis in der Anleitung).
 */
function mx_create_digistore_voucher( &$debug = '' ) {

	if ( ! MX_DIGISTORE_API_KEY || MX_DIGISTORE_API_KEY === 'HIER_DEIN_DIGISTORE24_API_KEY' ) {
		$debug = 'MX_DIGISTORE_API_KEY ist noch nicht eingetragen (steht noch auf dem Platzhalter).';
		return false; // API-Key noch nicht eingetragen
	}

	// Digistore24 erzeugt den Code nicht selbst - wir generieren einen eindeutigen
	// Code und schicken ihn mit (Parameter müssen unter "data[...]" gesendet werden).
	$code = 'DANKE-' . strtoupper( wp_generate_password( 8, false, false ) );

	$data = array(
		'code'             => $code,
		'product_ids'      => MX_REVIEW_VOUCHER_PRODUCT_IDS,
		'valid_from'       => 'now',
		'expires_at'       => MX_REVIEW_VOUCHER_VALID_DAYS . 'd',
		'is_count_limited' => 'true',
		'count_left'       => 1,
		'currency'         => 'EUR',
	);

	if ( MX_REVIEW_VOUCHER_TYPE === 'rate' ) {
		$data['first_rate']  = MX_REVIEW_VOUCHER_VALUE;
		$data['other_rates'] = MX_REVIEW_VOUCHER_VALUE;
	} else {
		$data['first_amount']  = MX_REVIEW_VOUCHER_VALUE;
		$data['other_amounts'] = MX_REVIEW_VOUCHER_VALUE;
	}

	$response = wp_remote_post( 'https://www.digistore24.com/api/call/createVoucher', array(
		'headers' => array(
			'X-DS-API-KEY' => MX_DIGISTORE_API_KEY,
			'Accept'       => 'application/json',
		),
		'body'    => array( 'data' => $data ),
		'timeout' => 15,
	) );

	if ( is_wp_error( $response ) ) {
		$debug = 'wp_remote_post-Fehler: ' . $response->get_error_message();
		return false;
	}

	$body   = wp_remote_retrieve_body( $response );
	$result = json_decode( $body, true );

	if ( isset( $result['result'] ) && $result['result'] === 'success' ) {
		return $code; // wir haben den Code selbst vergeben
	}
	if ( ! empty( $result['data']['code'] ) ) {
		return $result['data']['code'];
	}

	// Rohe Antwort von Digistore24 für die Diagnose merken.
	$debug = 'Digistore24-Antwort: ' . $body;
	return false;
}

/**
 * Übermittelt einen Kontakt an Hostinger Reach.
 *
 * WICHTIG: URL/Feldnamen unten sind nach aktuellem Stand der öffentlichen Doku
 * gesetzt, aber vor dem ersten echten Einsatz bitte einmal gegenprüfen/testen.
 * Wenn dieser Teil fehlschlägt, ist das unkritisch: Gutschein + Mail sind
 * davon komplett unabhängig und funktionieren so oder so.
 */
function mx_send_to_reach( $email, $name ) {

	if ( ! MX_REACH_API_TOKEN || MX_REACH_API_TOKEN === 'HIER_DEIN_REACH_API_TOKEN' ) {
		return; // Token noch nicht eingetragen
	}

	wp_remote_post( 'https://developers.hostinger.com/api/reach/v1/contacts', array(
		'headers' => array(
			'Authorization' => 'Bearer ' . MX_REACH_API_TOKEN,
			'Content-Type'  => 'application/json',
		),
		'body'    => wp_json_encode( array(
			'email'      => $email,
			'first_name' => $name,
			'tags'       => array( 'Bewertung-Kunde' ),
		) ),
		'timeout' => 10,
	) );
}


/**
 * ---------------------------------------------------------------------------
 * 4) TRUST-BADGE für die Startseite: [matrixxer_trust_badge]
 * Kompaktes Badge mit Gesamt-Durchschnitt + Anzahl, verlinkt zu /rezensionen/.
 * ---------------------------------------------------------------------------
 */
add_shortcode( 'matrixxer_trust_badge', 'mx_trust_badge_shortcode' );

function mx_trust_badge_shortcode() {

	$stats = mx_get_trust_badge_stats();

	if ( ! $stats['total'] ) {
		return '';
	}

	ob_start();
	?>
	<a href="<?php echo esc_url( home_url( '/rezensionen/' ) ); ?>" class="mx-trust-badge">
		<span class="mx-trust-badge-name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		<span class="mx-trust-badge-checks">
			<?php for ( $i = 0; $i < 5; $i++ ) : ?>
				<span class="mx-trust-badge-check">✓</span>
			<?php endfor; ?>
		</span>
		<span class="mx-trust-badge-text">Bewertung: <?php echo esc_html( number_format_i18n( $stats['average'], 2 ) ); ?>/5</span>
		<span class="mx-trust-badge-count"><?php echo intval( $stats['total'] ); ?> Rezensionen</span>
		<span class="mx-trust-badge-star">★</span>
	</a>
	<style>
		.mx-trust-badge{display:inline-flex;align-items:center;gap:14px;padding:12px 22px;background:#fff;border:1.5px solid #c9e8d6;border-radius:40px;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.05);font-family:inherit;flex-wrap:wrap}
		.mx-trust-badge-name{font-weight:700;color:#222;font-size:15px}
		.mx-trust-badge-checks{display:inline-flex;gap:2px}
		.mx-trust-badge-check{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;background:#3cb878;color:#fff;border-radius:50%;font-size:11px;line-height:1}
		.mx-trust-badge-text{font-size:14px;color:#333}
		.mx-trust-badge-count{font-size:14px;color:#666}
		.mx-trust-badge-star{color:#f5b301;font-size:20px}
	</style>
	<?php
	return ob_get_clean();
}


/**
 * ---------------------------------------------------------------------------
 * 5) BEWERTUNGS-SLIDER für die Startseite: [matrixxer_review_slider]
 * Horizontal scrollbare Karten mit den neuesten Bewertungen (Name, verifiziert,
 * Sterne, Textauszug, Zeit, Produktbild+Link) - wie zuvor mit cusrev.
 * ---------------------------------------------------------------------------
 */
add_shortcode( 'matrixxer_review_slider', 'mx_review_slider_shortcode' );

function mx_review_slider_shortcode( $atts ) {

	$atts = shortcode_atts( array( 'anzahl' => 10 ), $atts );

	$comments = get_comments( array(
		'status'  => 'approve',
		'type'    => 'review',
		'number'  => (int) $atts['anzahl'],
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	) );

	if ( ! $comments ) {
		return '';
	}

	ob_start();
	?>
	<div class="mx-slider">
		<?php foreach ( $comments as $c ) :
			$rating       = intval( get_comment_meta( $c->comment_ID, 'rating', true ) );
			$verified     = get_comment_meta( $c->comment_ID, 'verified', true );
			$product_id   = $c->comment_post_ID;
			$product_url  = get_permalink( $product_id );
			$product_name = get_the_title( $product_id );
			$thumb        = get_the_post_thumbnail( $product_id, 'thumbnail' );
			$mxt_full      = function_exists( 'mxrf_text' ) ? mxrf_text( $c ) : $c->comment_content;
			$mxt_gesperrt  = $mxt_full !== $c->comment_content;
			$excerpt      = $mxt_gesperrt ? $mxt_full : wp_trim_words( $c->comment_content, 14, '…' );
			$is_trimmed   = ! $mxt_gesperrt && $excerpt !== $c->comment_content;
			$time_ago     = human_time_diff( strtotime( $c->comment_date_gmt ), current_time( 'timestamp', true ) );
			$more_url     = add_query_arg( 'mx_produkt', $product_id, home_url( '/rezensionen/' ) );
			?>
			<div class="mx-slide">
				<strong class="mx-slide-name"><?php echo esc_html( $c->comment_author ); ?></strong>
				<div class="mx-slide-role">
					<?php if ( $verified ) : ?>
						<span class="mx-slide-verified">✓ Verifizierter Käufer</span>
					<?php else : ?>
						<span class="mx-slide-reviewer">Rezensent</span>
					<?php endif; ?>
				</div>
				<hr class="mx-slide-divider">
				<div class="mx-slide-stars">
					<?php echo str_repeat( '★', $rating ) . str_repeat( '☆', 5 - $rating ); ?>
					<span class="mx-slide-rating-num"><?php echo intval( $rating ); ?>/5</span>
				</div>
				<p class="mx-slide-text">
					<?php echo esc_html( $excerpt ); ?>
					<?php if ( $is_trimmed ) : ?>
						<a href="<?php echo esc_url( $more_url ); ?>">Mehr anzeigen</a>
					<?php endif; ?>
				</p>
				<div class="mx-slide-time">vor <?php echo esc_html( $time_ago ); ?></div>
				<a class="mx-slide-product" href="<?php echo esc_url( $product_url ); ?>">
					<?php if ( $thumb ) : ?><?php echo $thumb; ?><?php endif; ?>
					<span><?php echo esc_html( $product_name ); ?></span>
				</a>
			</div>
		<?php endforeach; ?>
	</div>
	<style>
		.mx-slider{display:flex;gap:16px;overflow-x:auto;padding:8px 4px 16px;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch}
		.mx-slide{flex:0 0 280px;scroll-snap-align:start;background:#fff;border:1px solid #eee;border-radius:12px;padding:18px;box-shadow:0 2px 8px rgba(0,0,0,.05)}
		.mx-slide-name{font-size:15px;color:#222}
		.mx-slide-role{margin-top:2px;font-size:13px}
		.mx-slide-verified{color:#3cb878;font-weight:600}
		.mx-slide-reviewer{color:#999}
		.mx-slide-divider{border:none;border-top:1px solid #eee;margin:10px 0}
		.mx-slide-stars{color:#f5b301;font-size:15px;letter-spacing:1px}
		.mx-slide-rating-num{color:#666;font-size:12px;letter-spacing:0;margin-left:4px}
		.mx-slide-text{font-size:14px;color:#444;margin:10px 0;line-height:1.5}
		.mx-slide-text a{color:#c0392b;text-decoration:underline}
		.mx-slide-time{font-size:12px;color:#999;margin-bottom:10px}
		.mx-slide-product{display:flex;align-items:center;gap:8px;text-decoration:none;border-top:1px solid #f2f2f2;padding-top:10px}
		.mx-slide-product img{width:36px;height:36px;object-fit:cover;border-radius:6px}
		.mx-slide-product span{font-size:13px;color:#c0392b;font-weight:600;text-decoration:underline}
	</style>
	<?php
	return ob_get_clean();
}

/**
 * Gesamt-Durchschnitt + Anzahl über alle Bewertungen, 1 Stunde gecacht
 * (leichte SQL-Abfrage statt 554 volle Kommentar-Objekte pro Seitenaufruf).
 */
function mx_get_trust_badge_stats() {

	$cached = get_transient( 'mx_trust_badge_stats' );
	if ( false !== $cached ) {
		return $cached;
	}

	global $wpdb;

	$total = (int) get_comments( array( 'status' => 'approve', 'type' => 'review', 'count' => true ) );
	$sum   = 0;

	if ( $total ) {
		$ratings = $wpdb->get_col(
			"SELECT cm.meta_value
			 FROM {$wpdb->comments} c
			 INNER JOIN {$wpdb->commentmeta} cm ON cm.comment_id = c.comment_ID AND cm.meta_key = 'rating'
			 WHERE c.comment_approved = '1' AND c.comment_type = 'review'"
		);
		foreach ( $ratings as $r ) {
			$sum += (int) $r;
		}
	}

	$stats = array(
		'total'   => $total,
		'average' => $total ? round( $sum / $total, 1 ) : 0,
	);

	set_transient( 'mx_trust_badge_stats', $stats, HOUR_IN_SECONDS );
	return $stats;
}


/**
 * ---------------------------------------------------------------------------
 * 6) TRUST-BADGE AUF PRODUKTSEITEN
 * Kompakte, einzeilige Variante des Trust-Badges (site-weiter Durchschnitt +
 * Anzahl) - genau wie zuvor mit cusrev, nur schlanker als das große Badge auf
 * der Startseite.
 * ---------------------------------------------------------------------------
 */
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
add_action( 'woocommerce_single_product_summary', 'mx_show_product_rating', 10 );

function mx_show_product_rating() {

	$stats = mx_get_trust_badge_stats();

	if ( ! $stats['total'] ) {
		return;
	}
	?>
	<a href="<?php echo esc_url( home_url( '/rezensionen/' ) ); ?>" class="mx-trust-badge-mini">
		<?php for ( $i = 0; $i < 5; $i++ ) : ?><span class="mx-trust-badge-mini-check">✓</span><?php endfor; ?>
		<span>Bewertung: <?php echo esc_html( number_format_i18n( $stats['average'], 2 ) ); ?>/5</span>
		<span>(<?php echo intval( $stats['total'] ); ?> Rezensionen)</span>
		<span class="mx-trust-badge-mini-star">★</span>
	</a>
	<style>
		.mx-trust-badge-mini{display:inline-flex;align-items:center;flex-wrap:nowrap;white-space:nowrap;gap:5px;padding:4px 10px;border:1px solid #c9e8d6;border-radius:20px;background:#fff;text-decoration:none;font-size:12px;color:#333}
		.mx-trust-badge-mini-check{display:inline-flex;align-items:center;justify-content:center;width:12px;height:12px;background:#3cb878;color:#fff;border-radius:50%;font-size:8px;line-height:1}
		.mx-trust-badge-mini-star{color:#f5b301;font-size:13px}
	</style>
	<?php
}
