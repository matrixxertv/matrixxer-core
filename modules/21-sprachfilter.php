<?php
/* Matrixxer Core – Modul: Sprachfilter in der Seitenliste */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer: Sprachfilter in der Seiten- und Beitragsliste (WordPress-Backend) - v5 mit Begruendung
 *
 * Fuegt in "Seiten" und "Beitraege" die Links "English (n)" und "Deutsch (n)" hinzu.
 * In der English-Ansicht gibt es eine zusaetzliche Spalte "Warum englisch?", die fuer jede Seite zeigt,
 * WELCHE Regel sie als englisch eingestuft hat. So sieht man sofort, warum eine deutsche Seite dort steht.
 *
 * Dieses Snippet laeuft nur im Backend (Ort: "Nur Admin") und braucht keine anderen Snippets.
 */

function mx_admin_english_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	global $wpdb;
	$map = array();
	$add = function ( $id, $why ) use ( &$map ) {
		$id = (int) $id;
		if ( $id ) {
			$map[ $id ][ $why ] = $why;
		}
	};

	// 1) Vom Uebersetzer-Plugin angelegte englische Versionen
	foreach ( $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_mxtr_source'" ) as $id ) {
		$add( $id, 'Übersetzer-Plugin' );
	}

	// 2) Im Menue "Englisches Menü" (nur echte Seiten/Beitraege bzw. interne eigene Links)
	$menu = wp_get_nav_menu_object( 'Englisches Menü' );
	if ( $menu ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			if ( 'post_type' === $item->type ) {
				$add( $item->object_id, 'Menü: Seite "' . $item->title . '"' );
			} elseif ( 'custom' === $item->type && ! empty( $item->url ) ) {
				$u = wp_parse_url( $item->url );
				if ( ! empty( $u['host'] ) && $u['host'] === $host ) {
					$add( url_to_postid( $item->url ), 'Menü: Link "' . $item->title . '"' );
				}
			}
		}
	}

	// 3) Pfad endet auf -en
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_name LIKE '%-en' AND post_status NOT IN ('trash','auto-draft')" ) as $id ) {
		$add( $id, 'Endung -en' );
	}

	// 4) Pfadliste (Zusatzliste und englische Seite der hreflang-Paare aus dem Menue-Snippet)
	$paths = array();
	if ( function_exists( 'mx_extra_english_paths' ) ) {
		$paths = array_merge( $paths, mx_extra_english_paths() );
	}
	if ( function_exists( 'mx_lang_pairs' ) ) {
		$paths = array_merge( $paths, array_values( mx_lang_pairs() ) );
	}
	foreach ( array_unique( $paths ) as $p ) {
		$add( url_to_postid( home_url( $p ) ), 'Pfadliste ' . $p );
	}

	// 5) Beitraege in der Kategorie "English"
	$cat_posts = get_posts(
		array(
			'category_name'  => 'english',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
		)
	);
	foreach ( $cat_posts as $id ) {
		$add( $id, 'Kategorie English' );
	}

	return $map;
}

function mx_admin_english_ids() {
	return array_keys( mx_admin_english_map() );
}

function mx_admin_count_lang( $post_type, $english ) {
	global $wpdb;
	$ids = mx_admin_english_ids();
	$in  = $ids ? implode( ',', array_map( 'intval', $ids ) ) : '0';
	$op  = $english ? 'IN' : 'NOT IN';
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft') AND ID {$op} ({$in})",
			$post_type
		)
	);
}

foreach ( array( 'page', 'post' ) as $mx_pt ) {
	add_filter( 'views_edit-' . $mx_pt, function ( $views ) use ( $mx_pt ) {
		$current = isset( $_GET['mx_lang'] ) ? sanitize_key( wp_unslash( $_GET['mx_lang'] ) ) : '';
		$mk      = function ( $key, $label, $count ) use ( $mx_pt, $current ) {
			$url = add_query_arg( array( 'post_type' => $mx_pt, 'mx_lang' => $key ), admin_url( 'edit.php' ) );
			return '<a href="' . esc_url( $url ) . '"' . ( $current === $key ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) $count . ')</span></a>';
		};
		$views['mx_en'] = $mk( 'en', 'English', mx_admin_count_lang( $mx_pt, true ) );
		$views['mx_de'] = $mk( 'de', 'Deutsch', mx_admin_count_lang( $mx_pt, false ) );
		return $views;
	} );

	// Spalte "Warum englisch?" nur in der English-Ansicht
	add_filter( 'manage_' . $mx_pt . 's_columns', function ( $cols ) {
		if ( isset( $_GET['mx_lang'] ) && 'en' === sanitize_key( wp_unslash( $_GET['mx_lang'] ) ) ) {
			$cols['mx_why'] = 'Warum englisch?';
		}
		return $cols;
	}, 99 );
	add_action( 'manage_' . $mx_pt . 's_custom_column', function ( $col, $post_id ) {
		if ( 'mx_why' === $col ) {
			$map = mx_admin_english_map();
			echo isset( $map[ $post_id ] ) ? esc_html( implode( ' | ', $map[ $post_id ] ) ) : '-';
		}
	}, 10, 2 );
}

// Filter direkt auf die Datenbankabfrage der Liste (funktioniert auch, wenn andere Plugins die Abfrage veraendern)
add_filter( 'posts_where', function ( $where, $q ) {
	static $busy = false;
	if ( $busy || ! is_admin() || empty( $_GET['mx_lang'] ) ) {
		return $where;
	}
	global $pagenow, $wpdb;
	if ( 'edit.php' !== $pagenow ) {
		return $where;
	}
	$want = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post';
	if ( $q->get( 'post_type' ) !== $want || ! empty( $q->query_vars['fields'] ) && 'ids' === $q->query_vars['fields'] ) {
		return $where;
	}
	$busy = true;
	$ids  = mx_admin_english_ids();
	$busy = false;
	$in   = $ids ? implode( ',', array_map( 'intval', $ids ) ) : '0';
	$lang = sanitize_key( wp_unslash( $_GET['mx_lang'] ) );
	if ( 'en' === $lang ) {
		$where .= " AND {$wpdb->posts}.ID IN ({$in})";
	} elseif ( 'de' === $lang ) {
		$where .= " AND {$wpdb->posts}.ID NOT IN ({$in})";
	}
	return $where;
}, 10, 2 );

// Alle Seiten/Beitraege auf einer Listenseite zeigen, wenn der Sprachfilter aktiv ist
foreach ( array( 'page', 'post' ) as $mx_pt2 ) {
	add_filter( 'edit_' . $mx_pt2 . '_per_page', function ( $n ) {
		return ( is_admin() && ! empty( $_GET['mx_lang'] ) ) ? 300 : $n;
	} );
}

// Sicherheitsnetz: blendet im Browser alle Zeilen aus, die nicht zur gewaehlten Sprache gehoeren.
// Greift auch dann, wenn ein anderes Plugin die Datenbankabfrage der Liste veraendert.
add_action( 'admin_footer-edit.php', function () {
	if ( empty( $_GET['mx_lang'] ) ) {
		return;
	}
	$lang = sanitize_key( wp_unslash( $_GET['mx_lang'] ) );
	if ( ! in_array( $lang, array( 'en', 'de' ), true ) ) {
		return;
	}
	$ids = array_map( 'intval', mx_admin_english_ids() );
	?>
	<script>
	(function () {
		var en = <?php echo wp_json_encode( $ids ); ?>;
		var showEnglish = <?php echo 'en' === $lang ? 'true' : 'false'; ?>;
		var rows = document.querySelectorAll('#the-list tr[id^="post-"]');
		var shown = 0;
		rows.forEach(function (tr) {
			var id = parseInt(tr.id.replace('post-', ''), 10);
			var isEn = en.indexOf(id) !== -1;
			if (isEn === showEnglish) { shown++; } else { tr.style.display = 'none'; }
		});
		var h = document.querySelector('.wrap .wp-heading-inline');
		if (h) {
			var note = document.createElement('span');
			note.style.cssText = 'font-size:13px;font-weight:400;margin-left:12px;color:#646970';
			note.textContent = (showEnglish ? 'English' : 'Deutsch') + ': ' + shown + ' angezeigt';
			h.parentNode.insertBefore(note, h.nextSibling);
		}
		document.querySelectorAll('.tablenav .displaying-num').forEach(function (e) { e.style.display = 'none'; });
	})();
	</script>
	<?php
} );
