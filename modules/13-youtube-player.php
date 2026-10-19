<?php
/* Matrixxer Core – Modul: YouTube Player & AutoBlogger */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer Academy – Eingebetteter YouTube-Player mit Playlist-Vorschau
 *
 * Zeigt einen großen Player oben und darunter eine Reihe von Video-Miniaturen
 * der Playlist, live von YouTube abgerufen und zwischengespeichert. Klick auf
 * eine Miniatur tauscht das Video im Player oben aus (bleibt auf der Seite,
 * kein Wegklicken zu YouTube). Fügst du der Playlist auf YouTube ein neues
 * Video hinzu, erscheint es hier automatisch (nach spätestens 6 Stunden,
 * wegen des Caches) – kein manuelles Pflegen nötig.
 *
 * Einfügen als PHP-Snippet in WPCode ("Nur PHP", überall ausführen).
 * Shortcode: [matrixxer_playlist id="PLBFZ7Gjg0eIc"]
 * Optional: anzahl="8" (Standard: 8 Videos)
 *
 * Zusätzlich enthält diese Datei weiter unten den Shortcode [matrixxer_video]
 * für selbst gehostete Videos (z.B. das Startseiten-Video) – zeigt nur ein
 * Vorschaubild mit Play-Button, das eigentliche Video wird erst beim Klick
 * geladen (kein iframe, keine YouTube-API nötig).
 * Shortcode: [matrixxer_video src="https://matrixxer.com/wp-content/uploads/2024/10/matrixxer-moving-20-full-B.mp4" poster="https://matrixxer.com/wp-content/uploads/2026/09/startseite-1.jpg"]
 *
 * WICHTIG: Du brauchst einen kostenlosen YouTube-Data-API-Key (nur für
 * [matrixxer_playlist] benötigt, nicht für [matrixxer_video]):
 * 1. https://console.cloud.google.com öffnen (mit Google-Konto, am besten
 *    dasselbe Projekt wie beim YouTube Auto Blogger, falls dort ein
 *    Google-Cloud-Projekt existiert)
 * 2. "APIs & Dienste" -> "Bibliothek" -> "YouTube Data API v3" suchen -> Aktivieren
 *    (falls noch nicht aktiviert)
 * 3. "APIs & Dienste" -> "Anmeldedaten" -> "Anmeldedaten erstellen" -> "API-Schlüssel"
 * 4. (Empfohlen) Schlüssel einschränken auf "YouTube Data API v3"
 * 5. Den Schlüssel unten eintragen
 */
if ( ! defined( 'MX_YOUTUBE_API_KEY' ) ) { define( 'MX_YOUTUBE_API_KEY', '' ); };


add_shortcode( 'matrixxer_playlist', 'mx_youtube_playlist_shortcode' );

function mx_youtube_playlist_shortcode( $atts ) {

	static $instance = 0;
	$instance++;

	$atts = shortcode_atts( array(
		'id'     => '',
		'anzahl' => 8,
	), $atts );

	$playlist_id = sanitize_text_field( $atts['id'] );
	if ( ! $playlist_id ) {
		return '';
	}

	$cache_key = 'mx_yt_playlist_' . $playlist_id;
	$videos    = get_transient( $cache_key );

	if ( false === $videos ) {
		$videos = mx_fetch_youtube_playlist( $playlist_id, intval( $atts['anzahl'] ) );
		// 6 Stunden cachen bei Erfolg, nur 15 Minuten bei Fehler (damit ein
		// vorübergehendes API-Problem sich schnell von selbst behebt).
		set_transient( $cache_key, $videos, $videos ? 6 * HOUR_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
	}

	if ( empty( $videos ) ) {
		return '';
	}

	$player_id = 'mx-yt-player-' . $instance;
	$first_id  = $videos[0]['id'];

	ob_start();
	?>
	<div class="mx-yt-playlist-wrap">
		<div class="mx-yt-player-frame">
			<iframe id="<?php echo esc_attr( $player_id ); ?>"
				src="<?php echo esc_url( 'https://www.youtube.com/embed/' . $first_id . '?list=' . $playlist_id ); ?>"
				title="YouTube-Player"
				frameborder="0"
				allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
				allowfullscreen
				loading="lazy"></iframe>
		</div>
		<div class="mx-yt-playlist">
			<?php foreach ( $videos as $i => $v ) : ?>
				<a class="mx-yt-playlist-item<?php echo 0 === $i ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $v['id'] . '&list=' . $playlist_id ); ?>"
					data-player="<?php echo esc_attr( $player_id ); ?>"
					data-video-id="<?php echo esc_attr( $v['id'] ); ?>"
					data-playlist-id="<?php echo esc_attr( $playlist_id ); ?>"
					target="_blank" rel="noopener">
					<span class="mx-yt-playlist-thumb">
						<img src="<?php echo esc_url( $v['thumb'] ); ?>" alt="<?php echo esc_attr( $v['title'] ); ?>" loading="lazy">
						<span class="mx-yt-playlist-play">▶</span>
					</span>
					<span class="mx-yt-playlist-title"><?php echo esc_html( $v['title'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<style>
		.mx-yt-player-frame{position:relative;width:100%;aspect-ratio:16/9;margin-bottom:14px;background:#000;border-radius:10px;overflow:hidden}
		.mx-yt-player-frame iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
		.mx-yt-playlist{display:flex;gap:12px;overflow-x:auto;padding:6px 2px 16px;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch}
		.mx-yt-playlist-item{flex:0 0 200px;scroll-snap-align:start;text-decoration:none;color:inherit}
		.mx-yt-playlist-thumb{position:relative;display:block;border-radius:8px;overflow:hidden;background:#000;border:2px solid transparent}
		.mx-yt-playlist-item.is-active .mx-yt-playlist-thumb{border-color:#c0392b}
		.mx-yt-playlist-thumb img{width:100%;display:block;aspect-ratio:16/9;object-fit:cover}
		.mx-yt-playlist-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:36px;height:36px;background:rgba(0,0,0,.6);border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px}
		.mx-yt-playlist-title{display:block;margin-top:6px;font-size:13px;line-height:1.4;color:#222}
	</style>
	<script>
	(function(){
		document.querySelectorAll('.mx-yt-playlist-item').forEach(function(link){
			link.addEventListener('click', function(e){
				e.preventDefault();
				var player = document.getElementById(link.getAttribute('data-player'));
				if(!player) return;
				var videoId = link.getAttribute('data-video-id');
				var playlistId = link.getAttribute('data-playlist-id');
				player.src = 'https://www.youtube.com/embed/' + videoId + '?list=' + playlistId + '&autoplay=1';
				var wrap = link.closest('.mx-yt-playlist');
				wrap.querySelectorAll('.mx-yt-playlist-item').forEach(function(el){ el.classList.remove('is-active'); });
				link.classList.add('is-active');
				player.scrollIntoView({ behavior: 'smooth', block: 'center' });
			});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}

/**
 * Ruft die Videos einer Playlist über die YouTube Data API v3 ab.
 */
function mx_fetch_youtube_playlist( $playlist_id, $max ) {

	if ( ! MX_YOUTUBE_API_KEY || MX_YOUTUBE_API_KEY === 'HIER_DEIN_YOUTUBE_API_KEY' ) {
		return array();
	}

	$url = add_query_arg( array(
		'part'       => 'snippet',
		'maxResults' => max( 1, min( 50, $max ) ),
		'playlistId' => $playlist_id,
		'key'        => MX_YOUTUBE_API_KEY,
	), 'https://www.googleapis.com/youtube/v3/playlistItems' );

	$response = wp_remote_get( $url, array( 'timeout' => 10 ) );

	if ( is_wp_error( $response ) ) {
		return array();
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $body['items'] ) ) {
		return array();
	}

	$videos = array();
	foreach ( $body['items'] as $item ) {
		$snippet  = $item['snippet'] ?? array();
		$video_id = $snippet['resourceId']['videoId'] ?? '';
		if ( ! $video_id ) {
			continue;
		}
		// "Private video" / "Deleted video" ohne echtes Thumbnail überspringen.
		if ( empty( $snippet['thumbnails'] ) ) {
			continue;
		}
		$thumb = $snippet['thumbnails']['medium']['url']
			?? $snippet['thumbnails']['default']['url']
			?? '';

		$videos[] = array(
			'id'    => $video_id,
			'title' => $snippet['title'] ?? '',
			'thumb' => $thumb,
		);
	}
	return $videos;
}

/**
 * Klick-zum-Abspielen für ein selbst gehostetes Video (z.B. Startseiten-Video).
 * Zeigt zunächst nur das Vorschaubild mit Play-Button – es wird kein Byte des
 * Videos geladen, bevor jemand tatsächlich draufklickt. Erst dann wird ein
 * echtes <video>-Element eingefügt und automatisch gestartet.
 *
 * Shortcode: [matrixxer_video src="..." poster="..."]
 */
add_shortcode( 'matrixxer_video', 'mx_video_shortcode' );

function mx_video_shortcode( $atts ) {

	static $instance = 0;
	$instance++;

	$atts = shortcode_atts( array(
		'src'    => '',
		'poster' => '',
	), $atts );

	$src    = esc_url( $atts['src'] );
	$poster = esc_url( $atts['poster'] );

	if ( ! $src ) {
		return '';
	}

	$wrap_id = 'mx-video-' . $instance;

	ob_start();
	?>
	<div class="mx-video-wrap" id="<?php echo esc_attr( $wrap_id ); ?>" data-src="<?php echo esc_attr( $src ); ?>" data-poster="<?php echo esc_attr( $poster ); ?>">
		<button type="button" class="mx-video-poster" aria-label="Video abspielen">
			<?php if ( $poster ) : ?>
				<img src="<?php echo esc_url( $poster ); ?>" alt="" loading="lazy">
			<?php endif; ?>
			<span class="mx-video-play">▶</span>
		</button>
	</div>
	<style>
		.mx-video-wrap{position:relative;width:100%;aspect-ratio:16/9;border-radius:10px;overflow:hidden;background:#000}
		.mx-video-poster{position:absolute;inset:0;width:100%;height:100%;padding:0;margin:0;border:0;cursor:pointer;background:#000}
		.mx-video-poster img{width:100%;height:100%;display:block;object-fit:cover}
		.mx-video-play{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:64px;height:64px;background:rgba(0,0,0,.6);border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px}
		.mx-video-wrap video{position:absolute;inset:0;width:100%;height:100%;display:block}
	</style>
	<script>
	(function(){
		var wrap = document.getElementById('<?php echo esc_js( $wrap_id ); ?>');
		if (!wrap) return;
		var btn = wrap.querySelector('.mx-video-poster');
		btn.addEventListener('click', function(){
			var video = document.createElement('video');
			video.src = wrap.getAttribute('data-src');
			var poster = wrap.getAttribute('data-poster');
			if (poster) video.poster = poster;
			video.controls = true;
			video.autoplay = true;
			video.playsInline = true;
			wrap.innerHTML = '';
			wrap.appendChild(video);
			video.play();
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}
