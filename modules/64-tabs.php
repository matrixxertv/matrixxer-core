<?php
/**
 * Matrixxer Core: Modul Tabs (aus dem eigenen Plugin Matrixxer Tabs, Version 1.0.0).
 * Tab-Gruppen per Shortcode [mxtabs] (auch Smart-Tabs-Shortcode [wptabs]) und WooCommerce-Produkt-Tabs.
 * Die Daten (Gruppen, Produkt-Tabs, Einstellungen) liegen in der Datenbank und bleiben beim Wechsel vom Einzelplugin erhalten.
 * Ist das alte Einzelplugin noch aktiv, tut dieses Modul nichts (Schutz durch MXT_VER unten).
 */
if (!defined('ABSPATH')) exit;
if (defined('MXT_VER')) return;
define('MXT_VER', '1.0.0');

/* ====================================================================
 * 1. Einstellungen-Schema (Optik und Verhalten einer Tab-Gruppe)
 * ==================================================================== */
function mxt_sections() {
    return array(
        'general' => 'Verhalten',
        'style'   => 'Tab-Optik',
        'desc'    => 'Inhaltsbereich',
        'sec'     => 'Gruppen-Titel (optional über den Tabs)',
    );
}

/* key => array(typ, standard, label, auswahl, bereich) */
function mxt_schema() {
    $left = array('left' => 'Links', 'center' => 'Mitte', 'right' => 'Rechts');
    $fw = array('300' => 'Dünn', '400' => 'Normal', '500' => 'Mittel', '600' => 'Halbfett', '700' => 'Fett');
    return array(
        'layout'      => array('select', 'horizontal', 'Layout', array('horizontal' => 'Horizontal (Tabs oben)', 'vertical' => 'Vertikal (Tabs links)'), 'general'),
        'align'       => array('select', 'left', 'Ausrichtung der Tabs (horizontal)', $left, 'general'),
        'event'       => array('select', 'click', 'Tab wechseln bei', array('click' => 'Klick', 'hover' => 'Maus darüber'), 'general'),
        'open'        => array('int', 1, 'Beim Laden geöffneter Tab (Nummer)', null, 'general'),
        'anchor'      => array('check', 1, 'Anker-Links (#tab-name) und Adresszeile aktualisieren', null, 'general'),
        'anim'        => array('select', 'none', 'Animation', array('none' => 'Keine', 'fade' => 'Einblenden'), 'general'),
        'mobile_bp'   => array('int', 480, 'Handy-Ansicht bis Breite (px)', null, 'general'),
        'mobile_mode' => array('select', 'stack', 'Handy-Ansicht', array('stack' => 'Tabs untereinander (volle Breite)', 'scroll' => 'Tabs seitlich wischen'), 'general'),
        'show_sub'    => array('check', 1, 'Untertitel anzeigen', null, 'general'),
        'title_tag'   => array('select', 'none', 'Tab-Titel als Überschrift', array('none' => 'Nein (empfohlen)', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6'), 'general'),

        'bg'          => array('color', '#eeeeee', 'Tab Hintergrund', null, 'style'),
        'bg_hover'    => array('color', '#ffffff', 'Tab Hintergrund (Maus darüber)', null, 'style'),
        'bg_active'   => array('color', '#ffffff', 'Tab Hintergrund (aktiv)', null, 'style'),
        'tc'          => array('color', '#444444', 'Schriftfarbe', null, 'style'),
        'tc_hover'    => array('color', '#444444', 'Schriftfarbe (Maus darüber)', null, 'style'),
        'tc_active'   => array('color', '#444444', 'Schriftfarbe (aktiv)', null, 'style'),
        'fs'          => array('int', 16, 'Schriftgröße (px)', null, 'style'),
        'fw'          => array('select', '600', 'Schriftstärke', $fw, 'style'),
        'lh'          => array('int', 22, 'Zeilenhöhe (px)', null, 'style'),
        'ta'          => array('select', 'center', 'Text im Tab', $left, 'style'),
        'sub_fs'      => array('int', 14, 'Untertitel Größe (px)', null, 'style'),
        'sub_color'   => array('color', '#616161', 'Untertitel Farbe', null, 'style'),
        'bw'          => array('int', 1, 'Rahmen Stärke (px)', null, 'style'),
        'bc'          => array('color', '#cccccc', 'Rahmen Farbe', null, 'style'),
        'br'          => array('int', 2, 'Rundung (px)', null, 'style'),
        'pad_v'       => array('int', 15, 'Innenabstand oben/unten (px)', null, 'style'),
        'pad_h'       => array('int', 15, 'Innenabstand links/rechts (px)', null, 'style'),
        'gap'         => array('int', 10, 'Abstand zwischen Tabs (px)', null, 'style'),
        'bar'         => array('int', 0, 'Akzentlinie am aktiven Tab (px, 0 = aus)', null, 'style'),
        'accent'      => array('color', '#00a455', 'Akzentfarbe', null, 'style'),

        'dbg'         => array('color', '#ffffff', 'Hintergrund', null, 'desc'),
        'dpad'        => array('int', 20, 'Innenabstand (px)', null, 'desc'),
        'dbw'         => array('int', 1, 'Rahmen Stärke (px)', null, 'desc'),
        'dbc'         => array('color', '#cccccc', 'Rahmen Farbe', null, 'desc'),
        'dbr'         => array('int', 0, 'Rundung (px)', null, 'desc'),
        'dfs'         => array('int', 16, 'Schriftgröße (px)', null, 'desc'),
        'dlh'         => array('int', 24, 'Zeilenhöhe (px)', null, 'desc'),
        'dc'          => array('color', '#444444', 'Schriftfarbe', null, 'desc'),

        'show_title'  => array('check', 0, 'Titel der Gruppe über den Tabs anzeigen', null, 'sec'),
        'sec_fs'      => array('int', 28, 'Schriftgröße (px)', null, 'sec'),
        'sec_fw'      => array('select', '600', 'Schriftstärke', $fw, 'sec'),
        'sec_color'   => array('color', '#444444', 'Farbe', null, 'sec'),
        'sec_mb'      => array('int', 30, 'Abstand nach unten (px)', null, 'sec'),
    );
}

function mxt_defaults() {
    $d = array();
    foreach (mxt_schema() as $k => $f) $d[$k] = $f[1];
    return $d;
}

function mxt_sanitize_opts($in) {
    $out = array();
    foreach (mxt_schema() as $k => $f) {
        $v = isset($in[$k]) ? $in[$k] : $f[1];
        switch ($f[0]) {
            case 'select': $v = (is_scalar($v) && isset($f[3][(string)$v])) ? (string)$v : $f[1]; break;
            case 'check':  $v = !empty($v) ? 1 : 0; break;
            case 'int':    $v = max(0, min(999, (int)$v)); break;
            case 'color':
                $c = is_string($v) ? trim($v) : '';
                if (preg_match('/^#([0-9a-f]{3})$/i', $c, $m)) $c = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
                $v = preg_match('/^#[0-9a-f]{6}$/i', $c) ? strtolower($c) : $f[1];
                break;
        }
        $out[$k] = $v;
    }
    if ($out['open'] < 1) $out['open'] = 1;
    return $out;
}

function mxt_get_opts($id) {
    $o = get_post_meta($id, 'mxt_opts', true);
    return mxt_sanitize_opts(is_array($o) ? $o : array());
}

function mxt_get_tabs($id) {
    $t = get_post_meta($id, 'mxt_tabs', true);
    return is_array($t) ? $t : array();
}

function mxt_old_active() {
    if (defined('MXT_FORCE_OLD_INACTIVE')) return false;
    foreach ((array)get_option('active_plugins', array()) as $p) {
        if (strpos($p, 'wp-tabs') === 0) return true;
    }
    return false;
}

function mxt_settings() {
    return wp_parse_args(get_option('mxt_settings', array()), array('pt_heading' => 1));
}

/* ====================================================================
 * 2. Beitragstypen, Ordner
 * ==================================================================== */
add_action('init', function () {
    register_post_type('mxt_group', array(
        'labels' => array(
            'name' => 'Tab Groups', 'singular_name' => 'Tab Group', 'menu_name' => 'Matrixxer Tabs',
            'add_new' => 'Neue Gruppe', 'add_new_item' => 'Neue Tab Group', 'edit_item' => 'Tab Group bearbeiten',
            'all_items' => 'Tab Groups', 'search_items' => 'Tab Groups durchsuchen', 'not_found' => 'Keine Tab Groups gefunden.',
        ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-index-card',
        'menu_position' => 58, 'supports' => array('title'), 'capability_type' => 'page', 'map_meta_cap' => true,
        'show_in_rest' => false, 'rewrite' => false, 'query_var' => false,
    ));
    register_taxonomy('mxt_folder', 'mxt_group', array(
        'labels' => array('name' => 'Ordner', 'singular_name' => 'Ordner', 'menu_name' => 'Ordner', 'add_new_item' => 'Neuer Ordner',
            'edit_item' => 'Ordner bearbeiten', 'all_items' => 'Alle Ordner', 'search_items' => 'Ordner suchen', 'parent_item' => 'Übergeordneter Ordner'),
        'hierarchical' => true, 'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'show_admin_column' => false,
        'query_var' => false, 'rewrite' => false, 'meta_box_cb' => false, 'show_in_rest' => false,
    ));
    register_post_type('mxt_product_tab', array(
        'labels' => array(
            'name' => 'Product Tabs', 'singular_name' => 'Product Tab', 'add_new' => 'Neuer Product Tab', 'add_new_item' => 'Neuer Product Tab',
            'edit_item' => 'Product Tab bearbeiten', 'all_items' => 'Product Tabs', 'not_found' => 'Keine Product Tabs gefunden.',
        ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=mxt_group',
        'supports' => array('title', 'editor', 'page-attributes'), 'capability_type' => 'page', 'map_meta_cap' => true,
        'show_in_rest' => false, 'rewrite' => false, 'query_var' => false,
    ));
});

/* ====================================================================
 * 3. Frontend: Shortcode und Ausgabe
 * ==================================================================== */
add_action('init', function () {
    add_shortcode('mxtabs', 'mxt_shortcode');
    if (!shortcode_exists('wptabs')) add_shortcode('wptabs', 'mxt_shortcode_alias');
}, 99);

function mxt_shortcode($atts) {
    $a = shortcode_atts(array('id' => 0), $atts);
    return mxt_render((int)$a['id']);
}

/* Alte Smart-Tabs-IDs zeigen auf die importierte neue Gruppe */
function mxt_find_by_old_id($old) {
    $q = get_posts(array('post_type' => 'mxt_group', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids',
        'meta_key' => '_mxt_old_id', 'meta_value' => (string)(int)$old));
    return $q ? (int)$q[0] : 0;
}

function mxt_shortcode_alias($atts) {
    $a = shortcode_atts(array('id' => 0), $atts);
    $new = mxt_find_by_old_id($a['id']);
    if (!$new) return '<!-- mxtabs: Gruppe ' . (int)$a['id'] . ' nicht importiert -->';
    return mxt_render($new);
}

function mxt_register_assets() {
    if (wp_style_is('mxt', 'registered')) return;
    wp_register_style('mxt', false, array(), MXT_VER);
    wp_add_inline_style('mxt', mxt_css());
    wp_register_script('mxt', '', array(), MXT_VER, true);
    wp_add_inline_script('mxt', mxt_js());
}
add_action('wp_enqueue_scripts', 'mxt_register_assets');

function mxt_content($html) {
    $html = wpautop($html);
    $html = shortcode_unautop($html);
    $html = do_shortcode($html);
    if (function_exists('wp_filter_content_tags')) $html = wp_filter_content_tags($html);
    return $html;
}

function mxt_css_vars($o) {
    $px = function ($n) { return (int)$n . 'px'; };
    $v = array(
        'bg' => $o['bg'], 'bgh' => $o['bg_hover'], 'bga' => $o['bg_active'],
        'tc' => $o['tc'], 'tch' => $o['tc_hover'], 'tca' => $o['tc_active'],
        'fs' => $px($o['fs']), 'fw' => $o['fw'], 'lh' => $px($o['lh']), 'ta' => $o['ta'],
        'sfs' => $px($o['sub_fs']), 'sc' => $o['sub_color'],
        'bw' => $px($o['bw']), 'bc' => $o['bc'], 'br' => $px($o['br']),
        'pad' => (int)$o['pad_v'] . 'px ' . (int)$o['pad_h'] . 'px', 'gap' => $px($o['gap']),
        'bar' => $px($o['bar']), 'accent' => $o['accent'],
        'dbg' => $o['dbg'], 'dpad' => $px($o['dpad']), 'dbw' => $px($o['dbw']), 'dbc' => $o['dbc'], 'dbr' => $px($o['dbr']),
        'dfs' => $px($o['dfs']), 'dlh' => $px($o['dlh']), 'dc' => $o['dc'],
        'secfs' => $px($o['sec_fs']), 'secfw' => $o['sec_fw'], 'secc' => $o['sec_color'], 'secmb' => $px($o['sec_mb']),
    );
    $s = '';
    foreach ($v as $k => $val) $s .= '--mxt-' . $k . ':' . $val . ';';
    $jc = array('left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end');
    $s .= '--mxt-jc:' . $jc[$o['align']] . ';';
    return $s;
}

/* Reines HTML-Bauen (ohne WordPress-Abfragen, damit testbar) */
function mxt_build($gid, $title, $tabs, $o, &$state) {
    $n = ++$state['n'];
    $cls = 'mxt-i' . $n;
    $tabs = array_values(array_filter($tabs, function ($t) { return empty($t['hidden']); }));
    if (!$tabs) return '';
    $open = min(max(1, (int)$o['open']), count($tabs)) - 1;
    $tag = $o['title_tag'];
    $nav = '';
    $panels = '';
    foreach ($tabs as $i => $t) {
        $slug = sanitize_title(isset($t['title']) ? $t['title'] : '');
        if ($slug === '') $slug = 'tab';
        $slug = 'tab-' . $slug;
        $base = $slug; $k = 2;
        while (isset($state['ids'][$slug])) $slug = $base . '-' . $k++;
        $state['ids'][$slug] = 1;
        $label = '<span class="mxt-tt">' . esc_html(isset($t['title']) ? $t['title'] : '') . '</span>';
        if ($tag !== 'none') $label = '<' . $tag . ' class="mxt-th">' . $label . '</' . $tag . '>';
        $sub = (!empty($o['show_sub']) && !empty($t['sub'])) ? '<span class="mxt-st">' . esc_html($t['sub']) . '</span>' : '';
        $sel = ($i === $open);
        $nav .= '<button type="button" role="tab" class="mxt-tab" id="' . esc_attr($slug) . '-t" aria-controls="' . esc_attr($slug) . '" aria-selected="' . ($sel ? 'true' : 'false') . '" tabindex="' . ($sel ? '0' : '-1') . '">' . $label . $sub . '</button>';
        $panels .= '<div role="tabpanel" class="mxt-panel" id="' . esc_attr($slug) . '" aria-labelledby="' . esc_attr($slug) . '-t"' . ($sel ? '' : ' hidden') . '>' . mxt_content(isset($t['content']) ? $t['content'] : '') . '</div>';
    }
    $bp = (int)$o['mobile_bp'];
    $css = '';
    if ($bp > 0) {
        if ($o['mobile_mode'] === 'stack') {
            $css = '@media(max-width:' . $bp . 'px){.' . $cls . '.mxt .mxt-body{display:block}.' . $cls . '.mxt .mxt-nav{flex-direction:column;flex-wrap:nowrap}.' . $cls . '.mxt .mxt-tab{width:100%}}';
        } else {
            $css = '@media(max-width:' . $bp . 'px){.' . $cls . '.mxt .mxt-body{display:block}.' . $cls . '.mxt .mxt-nav{flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch}.' . $cls . '.mxt .mxt-tab{flex:0 0 auto}}';
        }
    }
    $out = $css ? '<style>' . $css . '</style>' : '';
    $out .= '<div class="mxt ' . $cls . ' mxt-' . ($o['layout'] === 'vertical' ? 'v' : 'h') . ' mxt-ev-' . $o['event'] . ($o['anim'] === 'fade' ? ' mxt-fade' : '') . '" data-mxt="' . (int)$gid . '" data-anchor="' . (int)$o['anchor'] . '" style="' . esc_attr(mxt_css_vars($o)) . '">';
    if (!empty($o['show_title']) && $title !== '') $out .= '<div class="mxt-sec">' . esc_html($title) . '</div>';
    $out .= '<div class="mxt-body"><div class="mxt-nav" role="tablist">' . $nav . '</div><div class="mxt-panels">' . $panels . '</div></div></div>';
    return $out;
}

function mxt_render($gid) {
    static $stack = array();
    static $state = array('n' => 0, 'ids' => array());
    if (!$gid || in_array($gid, $stack, true)) return '';
    $p = get_post($gid);
    if (!$p || $p->post_type !== 'mxt_group') return '';
    if ($p->post_status !== 'publish' && !current_user_can('edit_post', $gid)) return '';
    $stack[] = $gid;
    mxt_register_assets();
    wp_enqueue_style('mxt');
    wp_enqueue_script('mxt');
    $html = mxt_build($gid, $p->post_title, mxt_get_tabs($gid), mxt_get_opts($gid), $state);
    array_pop($stack);
    return $html;
}

function mxt_css() {
    return <<<'CSS'
.mxt{margin:0 0 1.5em;color:var(--mxt-dc);box-sizing:border-box}
.mxt *{box-sizing:border-box}
.mxt .mxt-sec{font-size:var(--mxt-secfs);font-weight:var(--mxt-secfw);color:var(--mxt-secc);margin:0 0 var(--mxt-secmb);line-height:1.2}
.mxt .mxt-nav{display:flex;flex-wrap:wrap;gap:var(--mxt-gap);justify-content:var(--mxt-jc);margin:0}
.mxt .mxt-nav .mxt-tab{appearance:none;-webkit-appearance:none;cursor:pointer;margin:0;display:block;background:var(--mxt-bg);color:var(--mxt-tc);border:var(--mxt-bw) solid var(--mxt-bc);border-radius:var(--mxt-br);padding:var(--mxt-pad);font-family:inherit;font-size:var(--mxt-fs);font-weight:var(--mxt-fw);line-height:var(--mxt-lh);text-align:var(--mxt-ta);text-transform:none;letter-spacing:normal;box-shadow:none;position:relative;transition:background .15s,color .15s}
.mxt .mxt-nav .mxt-tab:hover,.mxt .mxt-nav .mxt-tab:focus-visible{background:var(--mxt-bgh);color:var(--mxt-tch)}
.mxt .mxt-nav .mxt-tab[aria-selected=true]{background:var(--mxt-bga);color:var(--mxt-tca);box-shadow:inset 0 var(--mxt-bar) 0 var(--mxt-accent)}
.mxt .mxt-nav .mxt-tab:focus-visible{outline:2px solid var(--mxt-accent);outline-offset:2px}
.mxt .mxt-tt{display:block;font:inherit;margin:0;padding:0;color:inherit;text-transform:none}
.mxt .mxt-th{font:inherit;margin:0;padding:0;color:inherit}
.mxt .mxt-st{display:block;font-size:var(--mxt-sfs);font-weight:400;color:var(--mxt-sc);line-height:1.3;margin-top:2px}
.mxt .mxt-panel{background:var(--mxt-dbg);padding:var(--mxt-dpad);border:var(--mxt-dbw) solid var(--mxt-dbc);border-radius:var(--mxt-dbr);font-size:var(--mxt-dfs);line-height:var(--mxt-dlh);color:var(--mxt-dc);overflow-wrap:anywhere}
.mxt .mxt-panel[hidden]{display:none}
.mxt .mxt-panel>:first-child{margin-top:0}
.mxt .mxt-panel>:last-child{margin-bottom:0}
.mxt.mxt-h .mxt-nav{margin-bottom:0}
.mxt.mxt-h .mxt-panels{margin-top:10px}
.mxt.mxt-v .mxt-body{display:flex;gap:16px;align-items:flex-start}
.mxt.mxt-v .mxt-nav{flex:0 0 28%;flex-direction:column;flex-wrap:nowrap}
.mxt.mxt-v .mxt-panels{flex:1 1 0;min-width:0}
.mxt.mxt-fade .mxt-panel:not([hidden]){animation:mxtfade .4s ease}
@keyframes mxtfade{from{opacity:0}to{opacity:1}}
@media(prefers-reduced-motion:reduce){.mxt.mxt-fade .mxt-panel:not([hidden]){animation:none}}
CSS;
}

function mxt_js() {
    return <<<'JS'
(function(){
function kids(el,cls){var r=[];for(var i=0;i<el.children.length;i++){if(el.children[i].classList.contains(cls))r.push(el.children[i]);}return r;}
function setup(root){
 if(root.__mxt)return;root.__mxt=1;
 var body=kids(root,'mxt-body')[0];if(!body)return;
 var nav=kids(body,'mxt-nav')[0],pw=kids(body,'mxt-panels')[0];if(!nav||!pw)return;
 var tabs=[].slice.call(nav.children),panels=[].slice.call(pw.children);
 var anchor=root.getAttribute('data-anchor')==='1',hover=root.classList.contains('mxt-ev-hover');
 function show(i,focus,push){
  tabs.forEach(function(t,k){var on=k===i;t.setAttribute('aria-selected',on?'true':'false');t.tabIndex=on?0:-1;if(on&&focus)t.focus();});
  panels.forEach(function(p,k){if(k===i)p.removeAttribute('hidden');else p.setAttribute('hidden','');});
  if(push&&anchor&&history.replaceState){try{history.replaceState(null,'','#'+panels[i].id);}catch(e){}}
 }
 tabs.forEach(function(t,i){
  t.addEventListener('click',function(){show(i,false,true);});
  if(hover)t.addEventListener('mouseenter',function(){show(i,false,false);});
  t.addEventListener('keydown',function(e){
   var k=e.key,n=-1;
   if(k==='ArrowRight'||k==='ArrowDown')n=(i+1)%tabs.length;
   else if(k==='ArrowLeft'||k==='ArrowUp')n=(i-1+tabs.length)%tabs.length;
   else if(k==='Home')n=0;else if(k==='End')n=tabs.length-1;
   if(n>-1){e.preventDefault();show(n,true,true);}
  });
 });
 root.__mxtShow=function(el){
  for(var i=0;i<panels.length;i++){if(panels[i]===el||panels[i].contains(el)){show(i,false,false);return true;}}
  return false;
 };
}
function fromHash(){
 var h=location.hash;if(h.length<2)return;
 var el=null;try{el=document.getElementById(decodeURIComponent(h.slice(1)));}catch(e){}
 if(!el)return;
 var roots=[].slice.call(document.querySelectorAll('.mxt'));
 roots.forEach(function(r){if(r.__mxtShow&&r!==el&&r.contains(el))r.__mxtShow(el);});
 if(el.scrollIntoView)setTimeout(function(){el.scrollIntoView();},30);
}
function init(){
 [].slice.call(document.querySelectorAll('.mxt')).forEach(setup);
 fromHash();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
window.addEventListener('hashchange',fromHash);
})();
JS;
}

/* ====================================================================
 * 4. WooCommerce Product Tabs
 * ==================================================================== */
function mxt_cond_match($c, $pid, $is_exclude) {
    $mode = isset($c['mode']) ? $c['mode'] : ($is_exclude ? 'none' : 'all');
    if ($mode === 'all') return !$is_exclude;
    if ($mode === 'none') return false;
    $ids = isset($c[$mode]) ? array_map('intval', (array)$c[$mode]) : array();
    if (!$ids) return false;
    if ($mode === 'products') return in_array((int)$pid, $ids, true);
    if ($mode === 'tags') return (bool)array_intersect($ids, wp_get_post_terms($pid, 'product_tag', array('fields' => 'ids')));
    if ($mode === 'categories') {
        $have = wp_get_post_terms($pid, 'product_cat', array('fields' => 'ids'));
        if (is_wp_error($have)) return false;
        $all = $have;
        foreach ($have as $t) $all = array_merge($all, get_ancestors($t, 'product_cat', 'taxonomy'));
        return (bool)array_intersect($ids, array_map('intval', $all));
    }
    return false;
}

function mxt_pt_applies($p, $pid) {
    $in = get_post_meta($p->ID, 'mxt_pt_in', true);
    $ex = get_post_meta($p->ID, 'mxt_pt_ex', true);
    $in = is_array($in) ? $in : array('mode' => 'all');
    $ex = is_array($ex) ? $ex : array('mode' => 'none');
    $ok = (isset($in['mode']) && $in['mode'] === 'none') ? true : mxt_cond_match($in, $pid, false);
    if (!$ok) return false;
    if (mxt_cond_match($ex, $pid, true)) return false;
    return true;
}

add_filter('woocommerce_product_tabs', function ($tabs) {
    if (mxt_old_active() || !function_exists('is_product')) return $tabs;
    $pid = get_the_ID();
    $posts = get_posts(array('post_type' => 'mxt_product_tab', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC'));
    if (!$posts) return $tabs;
    $heading = !empty(mxt_settings()['pt_heading']);
    $def_on = array(); $def_off = array(); $new = array();
    foreach ($posts as $p) {
        $type = get_post_meta($p->ID, 'mxt_pt_type', true);
        $on = get_post_meta($p->ID, 'mxt_pt_on', true) === '1' && mxt_pt_applies($p, $pid);
        $prio = 10 + (int)$p->menu_order * 10;
        if ($type === 'default') {
            $slug = get_post_meta($p->ID, 'mxt_pt_slug', true);
            if (!$slug) continue;
            if ($on) $def_on[$slug] = array($prio, trim((string)get_post_meta($p->ID, 'mxt_pt_title', true)));
            else $def_off[$slug] = 1;
        } elseif ($on) {
            $content = $p->post_content; $title = $p->post_title; $key = 'mxt_' . $p->ID;
            $new[$key] = array('title' => $title, 'priority' => $prio, 'callback' => function () use ($content, $title, $heading) {
                if ($heading) echo '<h2>' . esc_html($title) . '</h2>';
                echo mxt_content($content);
            });
        }
    }
    foreach ($def_off as $slug => $_) { if (!isset($def_on[$slug])) unset($tabs[$slug]); }
    foreach ($def_on as $slug => $info) {
        if (!isset($tabs[$slug])) continue;
        $tabs[$slug]['priority'] = $info[0];
        if ($info[1] !== '') $tabs[$slug]['title'] = $info[1];
    }
    return array_merge($tabs, $new);
}, 98);

/* ====================================================================
 * 5. Admin: Tab-Group bearbeiten
 * ==================================================================== */
add_action('add_meta_boxes', function () {
    add_meta_box('mxt_tabs', 'Tabs', 'mxt_box_tabs', 'mxt_group', 'normal', 'high');
    add_meta_box('mxt_opts', 'Einstellungen', 'mxt_box_opts', 'mxt_group', 'normal', 'default');
    add_meta_box('mxt_side', 'Shortcode & Ordner', 'mxt_box_side', 'mxt_group', 'side', 'high');
    add_meta_box('mxt_pt', 'Product Tab Einstellungen', 'mxt_box_pt', 'mxt_product_tab', 'normal', 'high');
});

function mxt_item_html($uid, $t) {
    $title = isset($t['title']) ? $t['title'] : '';
    ob_start(); ?>
    <div class="mxt-item">
        <div class="mxt-head">
            <span class="mxt-drag dashicons dashicons-menu" title="Ziehen zum Sortieren"></span>
            <span class="mxt-ptitle"><?php echo esc_html($title !== '' ? $title : '(neuer Tab)'); ?></span>
            <label class="mxt-hid"><input type="checkbox" name="mxt[tabs][<?php echo esc_attr($uid); ?>][hidden]" value="1" <?php checked(!empty($t['hidden'])); ?>> ausblenden</label>
            <button type="button" class="button-link mxt-del">Löschen</button>
            <span class="mxt-arrow dashicons dashicons-arrow-down-alt2"></span>
        </div>
        <div class="mxt-bodyx">
            <p><label><strong>Titel</strong><input type="text" class="widefat mxt-title" name="mxt[tabs][<?php echo esc_attr($uid); ?>][title]" value="<?php echo esc_attr($title); ?>"></label></p>
            <p><label><strong>Untertitel</strong> (optional)<input type="text" class="widefat" name="mxt[tabs][<?php echo esc_attr($uid); ?>][sub]" value="<?php echo esc_attr(isset($t['sub']) ? $t['sub'] : ''); ?>"></label></p>
            <p><strong>Inhalt</strong></p>
            <textarea class="mxt-content widefat" id="mxt_ed_<?php echo esc_attr($uid); ?>" name="mxt[tabs][<?php echo esc_attr($uid); ?>][content]" rows="10"><?php echo esc_textarea(isset($t['content']) ? $t['content'] : ''); ?></textarea>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function mxt_box_tabs($post) {
    wp_nonce_field('mxt_save', 'mxt_nonce');
    $tabs = mxt_get_tabs($post->ID);
    echo '<p class="description">Klicke auf einen Tab, um ihn zu öffnen. Reihenfolge per Ziehen am Symbol links ändern. Der Inhalt darf Shortcodes enthalten, auch weitere Tab Groups.</p>';
    echo '<div id="mxt-list">';
    foreach ($tabs as $i => $t) echo mxt_item_html($i, $t);
    echo '</div>';
    echo '<p><button type="button" class="button button-primary" id="mxt-add">+ Tab hinzufügen</button> <button type="button" class="button" id="mxt-collapse">Alle zuklappen</button></p>';
    echo '<script type="text/template" id="mxt-tpl">' . mxt_item_html('__i__', array()) . '</script>';
}

function mxt_box_opts($post) {
    $o = mxt_get_opts($post->ID);
    $schema = mxt_schema();
    foreach (mxt_sections() as $sk => $sl) {
        echo '<h3 class="mxt-h3">' . esc_html($sl) . '</h3><div class="mxt-grid">';
        foreach ($schema as $k => $f) {
            if ($f[4] !== $sk) continue;
            $name = 'mxt_opts[' . $k . ']';
            echo '<label class="mxt-f"><span>' . esc_html($f[2]) . '</span>';
            switch ($f[0]) {
                case 'select':
                    echo '<select name="' . esc_attr($name) . '">';
                    foreach ($f[3] as $val => $lab) echo '<option value="' . esc_attr($val) . '"' . selected((string)$o[$k], (string)$val, false) . '>' . esc_html($lab) . '</option>';
                    echo '</select>'; break;
                case 'check':
                    echo '<input type="hidden" name="' . esc_attr($name) . '" value="0"><input type="checkbox" name="' . esc_attr($name) . '" value="1"' . checked($o[$k], 1, false) . '>'; break;
                case 'int':
                    echo '<input type="number" min="0" max="999" name="' . esc_attr($name) . '" value="' . esc_attr($o[$k]) . '">'; break;
                case 'color':
                    echo '<input type="color" name="' . esc_attr($name) . '" value="' . esc_attr($o[$k]) . '">'; break;
            }
            echo '</label>';
        }
        echo '</div>';
    }
    echo '<p class="description">Tipp: Nach dem Speichern die Seite mit dem Shortcode neu laden (ggf. Cache leeren).</p>';
}

function mxt_box_side($post) {
    $old = get_post_meta($post->ID, '_mxt_old_id', true);
    if ($post->post_status === 'auto-draft') {
        echo '<p>Der Shortcode erscheint nach dem ersten Speichern.</p>';
    } else {
        echo '<p><strong>Shortcode</strong><br><input type="text" readonly class="widefat" onclick="this.select()" value="' . esc_attr('[mxtabs id="' . $post->ID . '"]') . '"></p>';
        if ($old) echo '<p class="description">Alter Smart-Tabs-Shortcode <code>[wptabs id="' . (int)$old . '"]</code> zeigt automatisch diese Gruppe, sobald Smart Tabs deaktiviert ist.</p>';
    }
    $cur = wp_get_object_terms($post->ID, 'mxt_folder', array('fields' => 'ids'));
    $cur = is_wp_error($cur) || !$cur ? 0 : (int)$cur[0];
    echo '<p><strong>Ordner</strong><br>' . mxt_folder_select('mxt_folder_sel', $cur) . '</p>';
    echo '<p class="description"><a href="' . esc_url(admin_url('edit-tags.php?taxonomy=mxt_folder&post_type=mxt_group')) . '">Ordner verwalten</a></p>';
}

function mxt_folder_select($name, $cur, $class = '') {
    $terms = get_terms(array('taxonomy' => 'mxt_folder', 'hide_empty' => false));
    $out = '<select name="' . esc_attr($name) . '" class="' . esc_attr($class) . '"><option value="0">– kein Ordner –</option>';
    if (!is_wp_error($terms)) {
        $by = array();
        foreach ($terms as $t) $by[$t->parent][] = $t;
        $walk = function ($parent, $depth) use (&$walk, &$by, &$out, $cur) {
            if (empty($by[$parent])) return;
            foreach ($by[$parent] as $t) {
                $out .= '<option value="' . (int)$t->term_id . '"' . selected($cur, $t->term_id, false) . '>' . str_repeat('— ', $depth) . esc_html($t->name) . '</option>';
                $walk($t->term_id, $depth + 1);
            }
        };
        $walk(0, 0);
    }
    return $out . '</select>';
}

add_action('save_post_mxt_group', function ($id) {
    if (!isset($_POST['mxt_nonce']) || !wp_verify_nonce($_POST['mxt_nonce'], 'mxt_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $id)) return;
    $raw = isset($_POST['mxt']['tabs']) && is_array($_POST['mxt']['tabs']) ? wp_unslash($_POST['mxt']['tabs']) : array();
    $tabs = array();
    $unf = current_user_can('unfiltered_html');
    foreach ($raw as $t) {
        if (!is_array($t)) continue;
        $title = isset($t['title']) ? sanitize_text_field($t['title']) : '';
        $content = isset($t['content']) ? (string)$t['content'] : '';
        if ($title === '' && trim($content) === '') continue;
        $tabs[] = array(
            'title' => $title,
            'sub' => isset($t['sub']) ? sanitize_text_field($t['sub']) : '',
            'content' => $unf ? $content : wp_kses_post($content),
            'hidden' => !empty($t['hidden']) ? 1 : 0,
        );
    }
    update_post_meta($id, 'mxt_tabs', wp_slash($tabs));
    $opts = isset($_POST['mxt_opts']) && is_array($_POST['mxt_opts']) ? wp_unslash($_POST['mxt_opts']) : array();
    update_post_meta($id, 'mxt_opts', mxt_sanitize_opts($opts));
    $f = isset($_POST['mxt_folder_sel']) ? (int)$_POST['mxt_folder_sel'] : 0;
    wp_set_object_terms($id, $f ? array($f) : array(), 'mxt_folder');
});

/* ====================================================================
 * 6. Admin: Product Tab bearbeiten
 * ==================================================================== */
function mxt_pt_options() {
    $o = array('categories' => array(), 'products' => array(), 'tags' => array());
    $cats = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false));
    if (!is_wp_error($cats)) foreach ($cats as $t) $o['categories'][$t->term_id] = $t->name . ' (' . $t->term_id . ')';
    $tags = get_terms(array('taxonomy' => 'product_tag', 'hide_empty' => false));
    if (!is_wp_error($tags)) foreach ($tags as $t) $o['tags'][$t->term_id] = $t->name;
    foreach (get_posts(array('post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC')) as $p) $o['products'][$p->ID] = $p->post_title;
    return $o;
}

function mxt_cond_ui($name, $c, $opts, $is_ex) {
    $mode = isset($c['mode']) ? $c['mode'] : ($is_ex ? 'none' : 'all');
    $modes = $is_ex ? array('none' => 'Nichts ausschließen', 'categories' => 'Kategorien', 'products' => 'Bestimmte Produkte', 'tags' => 'Schlagwörter')
                    : array('all' => 'Alle Produkte', 'categories' => 'Kategorien', 'products' => 'Bestimmte Produkte', 'tags' => 'Schlagwörter');
    echo '<div class="mxt-cond"><select class="mxt-mode" name="' . esc_attr($name) . '[mode]">';
    foreach ($modes as $k => $l) echo '<option value="' . esc_attr($k) . '"' . selected($mode, $k, false) . '>' . esc_html($l) . '</option>';
    echo '</select>';
    foreach (array('categories', 'products', 'tags') as $m) {
        $sel = isset($c[$m]) ? array_map('intval', (array)$c[$m]) : array();
        echo '<select multiple size="6" class="mxt-ms mxt-ms-' . $m . '" name="' . esc_attr($name) . '[' . $m . '][]">';
        foreach ($opts[$m] as $id => $l) echo '<option value="' . (int)$id . '"' . (in_array((int)$id, $sel, true) ? ' selected' : '') . '>' . esc_html($l) . '</option>';
        echo '</select>';
    }
    echo '</div>';
}

function mxt_box_pt($post) {
    wp_nonce_field('mxt_pt_save', 'mxt_pt_nonce');
    $type = get_post_meta($post->ID, 'mxt_pt_type', true) ?: 'content';
    $slug = get_post_meta($post->ID, 'mxt_pt_slug', true);
    $on = $post->post_status === 'auto-draft' ? '1' : get_post_meta($post->ID, 'mxt_pt_on', true);
    $in = get_post_meta($post->ID, 'mxt_pt_in', true);
    $ex = get_post_meta($post->ID, 'mxt_pt_ex', true);
    $opts = mxt_pt_options();
    echo '<p><label><input type="checkbox" name="mxt_pt_on" value="1"' . checked($on, '1', false) . '> <strong>Tab aktiv</strong></label></p>';
    echo '<p><label><strong>Art</strong> <select name="mxt_pt_type" id="mxt-pt-type"><option value="content"' . selected($type, 'content', false) . '>Eigener Inhalt (Text unten)</option><option value="default"' . selected($type, 'default', false) . '>WooCommerce-Standard-Tab steuern</option></select></label></p>';
    echo '<div id="mxt-pt-default"><p><label><strong>Welcher Standard-Tab?</strong> <select name="mxt_pt_slug">';
    foreach (array('description' => 'Beschreibung (description)', 'additional_information' => 'Zusätzliche Informationen (additional_information)', 'reviews' => 'Bewertungen (reviews)') as $k => $l) echo '<option value="' . $k . '"' . selected($slug, $k, false) . '>' . esc_html($l) . '</option>';
    echo '</select></label></p><p><label><strong>Anderer Name</strong> (leer = WooCommerce-Name) <input type="text" class="regular-text" name="mxt_pt_title" value="' . esc_attr(get_post_meta($post->ID, 'mxt_pt_title', true)) . '"></label></p>';
    echo '<p class="description">Bei Standard-Tabs gilt: aktiv = anzeigen (in der gewählten Reihenfolge), nicht aktiv = ausblenden. Den Text unten ignoriert das Plugin dann.</p></div>';
    echo '<h4>Anzeigen bei</h4>'; mxt_cond_ui('mxt_pt_in', is_array($in) ? $in : array(), $opts, false);
    echo '<h4>Ausnahmen</h4>'; mxt_cond_ui('mxt_pt_ex', is_array($ex) ? $ex : array(), $opts, true);
    echo '<p class="description">Die Reihenfolge der Tabs bestimmst du in der Liste per Ziehen (oder mit „Reihenfolge“ rechts). Der Text/Inhalt des Tabs steht im großen Editor oben.</p>';
}

add_action('save_post_mxt_product_tab', function ($id) {
    if (!isset($_POST['mxt_pt_nonce']) || !wp_verify_nonce($_POST['mxt_pt_nonce'], 'mxt_pt_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $id)) return;
    $type = (isset($_POST['mxt_pt_type']) && $_POST['mxt_pt_type'] === 'default') ? 'default' : 'content';
    update_post_meta($id, 'mxt_pt_type', $type);
    $slug = isset($_POST['mxt_pt_slug']) ? sanitize_key($_POST['mxt_pt_slug']) : '';
    update_post_meta($id, 'mxt_pt_slug', in_array($slug, array('description', 'additional_information', 'reviews'), true) ? $slug : '');
    update_post_meta($id, 'mxt_pt_title', isset($_POST['mxt_pt_title']) ? sanitize_text_field(wp_unslash($_POST['mxt_pt_title'])) : '');
    update_post_meta($id, 'mxt_pt_on', !empty($_POST['mxt_pt_on']) ? '1' : '0');
    foreach (array('in' => false, 'ex' => true) as $k => $is_ex) {
        $src = isset($_POST['mxt_pt_' . $k]) && is_array($_POST['mxt_pt_' . $k]) ? wp_unslash($_POST['mxt_pt_' . $k]) : array();
        $modes = $is_ex ? array('none', 'categories', 'products', 'tags') : array('all', 'categories', 'products', 'tags');
        $mode = isset($src['mode']) && in_array($src['mode'], $modes, true) ? $src['mode'] : $modes[0];
        $c = array('mode' => $mode);
        foreach (array('categories', 'products', 'tags') as $m) $c[$m] = isset($src[$m]) ? array_values(array_filter(array_map('intval', (array)$src[$m]))) : array();
        update_post_meta($id, 'mxt_pt_' . $k, $c);
    }
});

/* ====================================================================
 * 7. Admin: Listen (Ordner-Leiste, Spalten, Drag & Drop, Product-Tab-Liste)
 * ==================================================================== */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query()) return;
    $pt = $q->get('post_type');
    if ($pt === 'mxt_group' && isset($_GET['mxt_folder']) && $_GET['mxt_folder'] !== '') {
        $f = sanitize_text_field(wp_unslash($_GET['mxt_folder']));
        if ($f === 'none') $q->set('tax_query', array(array('taxonomy' => 'mxt_folder', 'operator' => 'NOT EXISTS')));
        else $q->set('tax_query', array(array('taxonomy' => 'mxt_folder', 'field' => 'term_id', 'terms' => array((int)$f))));
    }
    if ($pt === 'mxt_product_tab' && !isset($_GET['orderby'])) { $q->set('orderby', 'menu_order title'); $q->set('order', 'ASC'); }
});

add_filter('manage_mxt_group_posts_columns', function ($c) {
    return array('cb' => $c['cb'], 'title' => 'Name', 'mxt_tabs' => 'Tabs', 'mxt_folder' => 'Ordner', 'mxt_sc' => 'Shortcode', 'date' => 'Datum');
});
add_action('manage_mxt_group_posts_custom_column', function ($col, $id) {
    if ($col === 'mxt_tabs') echo (int)count(mxt_get_tabs($id));
    if ($col === 'mxt_sc') { echo '<input type="text" readonly onclick="this.select()" style="width:170px" value="' . esc_attr('[mxtabs id="' . $id . '"]') . '">'; $old = get_post_meta($id, '_mxt_old_id', true); if ($old) echo '<br><small>alt: ' . (int)$old . '</small>'; }
    if ($col === 'mxt_folder') {
        $cur = wp_get_object_terms($id, 'mxt_folder', array('fields' => 'ids'));
        $cur = is_wp_error($cur) || !$cur ? 0 : (int)$cur[0];
        echo mxt_folder_select('mxt_row_folder_' . $id, $cur, 'mxt-rowsel" data-id="' . (int)$id);
    }
}, 10, 2);

add_filter('manage_mxt_product_tab_posts_columns', function ($c) {
    return array('cb' => $c['cb'], 'mxt_drag' => '', 'title' => 'Name', 'mxt_type' => 'Art', 'mxt_show' => 'Anzeigen bei', 'mxt_on' => 'Aktiv', 'menu_order' => 'Reihenfolge');
});
add_action('manage_mxt_product_tab_posts_custom_column', function ($col, $id) {
    $p = get_post($id);
    if ($col === 'mxt_drag') echo '<span class="mxt-drag dashicons dashicons-menu" title="Ziehen zum Sortieren"></span>';
    if ($col === 'menu_order') echo (int)$p->menu_order;
    if ($col === 'mxt_type') {
        if (get_post_meta($id, 'mxt_pt_type', true) === 'default') echo 'Standard-Tab: ' . esc_html(get_post_meta($id, 'mxt_pt_slug', true));
        else echo 'Eigener Inhalt';
    }
    if ($col === 'mxt_show') {
        $in = get_post_meta($id, 'mxt_pt_in', true); $m = is_array($in) && !empty($in['mode']) ? $in['mode'] : 'all';
        $lab = array('all' => 'Alle Produkte', 'categories' => 'Kategorien', 'products' => 'Bestimmte Produkte', 'tags' => 'Schlagwörter');
        $txt = $lab[$m];
        if ($m === 'categories' && !empty($in['categories'])) { $n = array(); foreach ($in['categories'] as $tid) { $t = get_term($tid, 'product_cat'); if ($t && !is_wp_error($t)) $n[] = $t->name; } $txt .= ': ' . implode(', ', $n); }
        echo esc_html($txt);
    }
    if ($col === 'mxt_on') echo '<label class="mxt-switch"><input type="checkbox" class="mxt-pt-toggle" data-id="' . (int)$id . '"' . checked(get_post_meta($id, 'mxt_pt_on', true), '1', false) . '><span></span></label>';
}, 10, 2);

function mxt_folder_counts() {
    $st = array('publish', 'draft', 'pending', 'private', 'future');
    $c = array();
    $c['all'] = count(get_posts(array('post_type' => 'mxt_group', 'post_status' => $st, 'numberposts' => -1, 'fields' => 'ids')));
    $c['none'] = count(get_posts(array('post_type' => 'mxt_group', 'post_status' => $st, 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'mxt_folder', 'operator' => 'NOT EXISTS')))));
    return $c;
}

add_action('admin_footer-edit.php', function () {
    $s = get_current_screen();
    if (!$s || $s->post_type !== 'mxt_group') return;
    $base = admin_url('edit.php?post_type=mxt_group');
    $cur = isset($_GET['mxt_folder']) ? sanitize_text_field(wp_unslash($_GET['mxt_folder'])) : '';
    $c = mxt_folder_counts();
    $terms = get_terms(array('taxonomy' => 'mxt_folder', 'hide_empty' => false, 'orderby' => 'name'));
    echo '<div id="mxt-folderbar-src" style="display:none"><div class="mxt-folderbar">';
    echo '<a class="mxt-pill' . ($cur === '' ? ' on' : '') . '" href="' . esc_url($base) . '">Alle <b>' . (int)$c['all'] . '</b></a>';
    if (!is_wp_error($terms)) foreach ($terms as $t) {
        $n = count(get_posts(array('post_type' => 'mxt_group', 'post_status' => array('publish', 'draft', 'pending', 'private', 'future'), 'numberposts' => -1, 'fields' => 'ids', 'tax_query' => array(array('taxonomy' => 'mxt_folder', 'field' => 'term_id', 'terms' => array($t->term_id))))));
        echo '<a class="mxt-pill mxt-drop' . ($cur === (string)$t->term_id ? ' on' : '') . '" data-term="' . (int)$t->term_id . '" href="' . esc_url(add_query_arg('mxt_folder', $t->term_id, $base)) . '">' . ($t->parent ? '↳ ' : '') . esc_html($t->name) . ' <b>' . $n . '</b></a>';
    }
    echo '<a class="mxt-pill mxt-drop' . ($cur === 'none' ? ' on' : '') . '" data-term="0" href="' . esc_url(add_query_arg('mxt_folder', 'none', $base)) . '">Ohne Ordner <b>' . (int)$c['none'] . '</b></a>';
    echo '<span class="mxt-newf"><input type="text" id="mxt-newf-name" placeholder="Neuer Ordner …"><button type="button" class="button" id="mxt-newf-btn">Anlegen</button> <a href="' . esc_url(admin_url('edit-tags.php?taxonomy=mxt_folder&post_type=mxt_group')) . '">Ordner umbenennen / löschen</a></span>';
    echo '<div class="mxt-hint">Tipp: Eine Tab Group aus der Liste auf einen Ordner ziehen, um sie zu verschieben.</div>';
    echo '</div></div>';
});

add_filter('bulk_actions-edit-mxt_group', function ($a) {
    $terms = get_terms(array('taxonomy' => 'mxt_folder', 'hide_empty' => false));
    if (!is_wp_error($terms)) foreach ($terms as $t) $a['mxt_move_' . $t->term_id] = 'In Ordner: ' . $t->name;
    $a['mxt_move_0'] = 'Aus Ordner entfernen';
    return $a;
});
add_filter('handle_bulk_actions-edit-mxt_group', function ($redirect, $action, $ids) {
    if (strpos($action, 'mxt_move_') !== 0) return $redirect;
    $tid = (int)substr($action, 9);
    foreach ($ids as $id) if (current_user_can('edit_post', $id)) wp_set_object_terms($id, $tid ? array($tid) : array(), 'mxt_folder');
    return $redirect;
}, 10, 3);

/* AJAX */
add_action('wp_ajax_mxt_set_folder', function () {
    check_ajax_referer('mxt_admin', 'n');
    $id = (int)($_POST['id'] ?? 0); $tid = (int)($_POST['term'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id)) wp_send_json_error();
    wp_set_object_terms($id, $tid ? array($tid) : array(), 'mxt_folder');
    wp_send_json_success();
});
add_action('wp_ajax_mxt_new_folder', function () {
    check_ajax_referer('mxt_admin', 'n');
    if (!current_user_can('edit_pages')) wp_send_json_error();
    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    if ($name === '') wp_send_json_error();
    $r = term_exists($name, 'mxt_folder') ?: wp_insert_term($name, 'mxt_folder');
    is_wp_error($r) ? wp_send_json_error() : wp_send_json_success();
});
add_action('wp_ajax_mxt_pt_toggle', function () {
    check_ajax_referer('mxt_admin', 'n');
    $id = (int)($_POST['id'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id)) wp_send_json_error();
    update_post_meta($id, 'mxt_pt_on', !empty($_POST['on']) && $_POST['on'] !== '0' ? '1' : '0');
    wp_send_json_success();
});
add_action('wp_ajax_mxt_pt_order', function () {
    check_ajax_referer('mxt_admin', 'n');
    if (!current_user_can('edit_pages')) wp_send_json_error();
    $ids = array_map('intval', (array)($_POST['ids'] ?? array()));
    foreach ($ids as $i => $id) if ($id && current_user_can('edit_post', $id)) wp_update_post(array('ID' => $id, 'menu_order' => $i));
    wp_send_json_success();
});

/* Admin Assets */
add_action('admin_enqueue_scripts', function ($hook) {
    $s = get_current_screen();
    if (!$s) return;
    $is_group = $s->post_type === 'mxt_group';
    $is_pt = $s->post_type === 'mxt_product_tab';
    if (!$is_group && !$is_pt) return;
    $deps = array('jquery');
    if ($s->base === 'post' && $is_group) { wp_enqueue_editor(); wp_enqueue_media(); $deps[] = 'jquery-ui-sortable'; $deps[] = 'editor'; }
    if ($s->base === 'edit' && $is_pt) $deps[] = 'jquery-ui-sortable';
    wp_register_style('mxt-admin', false, array(), MXT_VER);
    wp_enqueue_style('mxt-admin');
    wp_add_inline_style('mxt-admin', mxt_admin_css());
    wp_register_script('mxt-admin', '', $deps, MXT_VER, true);
    wp_enqueue_script('mxt-admin');
    wp_add_inline_script('mxt-admin', 'var MXT=' . wp_json_encode(array('ajax' => admin_url('admin-ajax.php'), 'n' => wp_create_nonce('mxt_admin'))) . ';' . mxt_admin_js());
});

function mxt_admin_css() {
    return <<<'CSS'
.mxt-folderbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:14px 0 6px}
.mxt-pill{display:inline-block;padding:6px 14px;border:1px solid #c3c4c7;border-radius:999px;background:#fff;color:#1d2327;text-decoration:none;font-size:13px}
.mxt-pill b{display:inline-block;margin-left:4px;background:#f0f0f1;border-radius:10px;padding:0 7px;font-weight:600;font-size:11px}
.mxt-pill.on{background:#2271b1;border-color:#2271b1;color:#fff}.mxt-pill.on b{background:rgba(255,255,255,.25)}
.mxt-pill.over{outline:3px solid #00a455;background:#e6f7ee}
.mxt-newf{margin-left:auto;display:flex;gap:6px;align-items:center}.mxt-hint{width:100%;color:#646970;font-size:12px}
#the-list tr.mxt-dragging{opacity:.5}
.mxt-item{border:1px solid #c3c4c7;border-radius:4px;margin:0 0 8px;background:#fff}
.mxt-head{display:flex;align-items:center;gap:10px;padding:8px 10px;cursor:pointer;background:#f6f7f7}
.mxt-ptitle{flex:1;font-weight:600}
.mxt-drag{cursor:move;color:#8c8f94}
.mxt-del{color:#b32d2e!important}
.mxt-bodyx{display:none;padding:10px 14px 14px;border-top:1px solid #e0e0e0}
.mxt-item.open .mxt-bodyx{display:block}
.mxt-item.open .mxt-arrow{transform:rotate(180deg)}
.mxt-item .mxt-content{min-height:200px}
.mxt-h3{margin:18px 0 6px;padding-top:10px;border-top:1px solid #e0e0e0}
.mxt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px 18px}
.mxt-f{display:flex;flex-direction:column;gap:3px;font-size:12px}
.mxt-f input[type=color]{width:60px;height:30px;padding:0}
.mxt-f input[type=number]{width:100px}
.mxt-sort-ph{border:2px dashed #2271b1;height:40px;margin-bottom:8px}
.mxt-cond select{margin:4px 8px 4px 0;vertical-align:top}.mxt-ms{min-width:260px;display:none}
.mxt-switch{position:relative;display:inline-block;width:42px;height:22px}.mxt-switch input{opacity:0;width:0;height:0}
.mxt-switch span{position:absolute;inset:0;background:#c3c4c7;border-radius:22px;cursor:pointer;transition:.2s}
.mxt-switch span:before{content:"";position:absolute;width:16px;height:16px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s}
.mxt-switch input:checked+span{background:#00a455}.mxt-switch input:checked+span:before{transform:translateX(20px)}
.column-mxt_drag{width:30px}.column-mxt_on,.column-menu_order{width:90px}
CSS;
}

function mxt_admin_js() {
    return <<<'JS'
jQuery(function($){
 /* --- Ordner-Leiste (Liste der Tab Groups) --- */
 var $src=$('#mxt-folderbar-src');
 if($src.length){
  var $bar=$src.children().detach();$('.wp-header-end').first().after($bar);
  $('#the-list tr.iedit').attr('draggable','true').on('dragstart',function(e){
   var id=(this.id||'').replace('post-','');e.originalEvent.dataTransfer.setData('text/plain',id);$(this).addClass('mxt-dragging');
  }).on('dragend',function(){$(this).removeClass('mxt-dragging');});
  $bar.on('dragover','.mxt-drop',function(e){e.preventDefault();$(this).addClass('over');})
   .on('dragleave','.mxt-drop',function(){$(this).removeClass('over');})
   .on('drop','.mxt-drop',function(e){
    e.preventDefault();$(this).removeClass('over');
    var id=e.originalEvent.dataTransfer.getData('text/plain');if(!id)return;
    $.post(MXT.ajax,{action:'mxt_set_folder',n:MXT.n,id:id,term:$(this).data('term')},function(){location.reload();});
   });
  $('#mxt-newf-btn').on('click',function(){
   var v=$('#mxt-newf-name').val().trim();if(!v)return;
   $.post(MXT.ajax,{action:'mxt_new_folder',n:MXT.n,name:v},function(){location.reload();});
  });
  $('#mxt-newf-name').on('keydown',function(e){if(e.key==='Enter'){e.preventDefault();$('#mxt-newf-btn').click();}});
  $(document).on('change','.mxt-rowsel',function(){
   var $s=$(this);$.post(MXT.ajax,{action:'mxt_set_folder',n:MXT.n,id:$s.data('id'),term:$s.val()},function(){location.reload();});
  });
 }
 /* --- Product-Tab-Liste --- */
 $(document).on('change','.mxt-pt-toggle',function(){
  $.post(MXT.ajax,{action:'mxt_pt_toggle',n:MXT.n,id:$(this).data('id'),on:this.checked?1:0});
 });
 if($('body.post-type-mxt_product_tab.edit-php').length&&$.fn.sortable){
  $('#the-list').sortable({handle:'.mxt-drag',axis:'y',helper:function(e,tr){var $o=tr.children(),$h=tr.clone();$h.children().each(function(i){$(this).width($o.eq(i).width());});return $h;},
   update:function(){var ids=$('#the-list tr').map(function(){return(this.id||'').replace('post-','');}).get();$.post(MXT.ajax,{action:'mxt_pt_order',n:MXT.n,ids:ids},function(){$('#the-list tr').each(function(i){$(this).find('.column-menu_order').text(i);});});}
  });
 }
 /* --- Product-Tab bearbeiten --- */
 if($('#mxt-pt-type').length){
  var upd=function(){$('#mxt-pt-default').toggle($('#mxt-pt-type').val()==='default');};
  $('#mxt-pt-type').on('change',upd);upd();
  $('.mxt-cond').each(function(){var $c=$(this);var f=function(){var m=$c.find('.mxt-mode').val();$c.find('.mxt-ms').hide();$c.find('.mxt-ms-'+m).show();};$c.find('.mxt-mode').on('change',f);f();});
 }
 /* --- Tab-Group Editor --- */
 var $list=$('#mxt-list');
 if(!$list.length)return;
 var tpl=$('#mxt-tpl').html(),uid=Date.now();
 function edId($it){return $it.find('textarea.mxt-content').attr('id');}
 function initEd($it){
  if($it.data('ed')||!window.wp||!wp.editor)return;
  wp.editor.initialize(edId($it),{tinymce:{wpautop:true,height:280},quicktags:true,mediaButtons:true});
  $it.data('ed',1);
 }
 function killEd($it){
  if(!$it.data('ed'))return;
  if(window.tinyMCE)tinyMCE.triggerSave();
  wp.editor.remove(edId($it));$it.data('ed',0);
 }
 function toggle($it,open){
  if(open===undefined)open=!$it.hasClass('open');
  $it.toggleClass('open',open);
  if(open)initEd($it);else killEd($it);
 }
 $list.on('click','.mxt-head',function(e){
  if($(e.target).closest('.mxt-del,.mxt-hid,.mxt-drag').length)return;
  toggle($(this).closest('.mxt-item'));
 });
 $list.on('input','.mxt-title',function(){
  $(this).closest('.mxt-item').find('.mxt-ptitle').text(this.value||'(neuer Tab)');
 });
 $list.on('click','.mxt-del',function(){
  if(!confirm('Diesen Tab wirklich löschen? (Erst mit „Aktualisieren“ wird es endgültig.)'))return;
  var $it=$(this).closest('.mxt-item');killEd($it);$it.remove();
 });
 $('#mxt-add').on('click',function(){
  var $it=$(tpl.replace(/__i__/g,'n'+(++uid)));$list.append($it);
  toggle($it,true);$it.find('.mxt-title').focus();
  $('html,body').animate({scrollTop:$it.offset().top-80},200);
 });
 $('#mxt-collapse').on('click',function(){$list.find('.mxt-item.open').each(function(){toggle($(this),false);});});
 $list.sortable({handle:'.mxt-drag',axis:'y',placeholder:'mxt-sort-ph',
  start:function(e,ui){$list.find('.mxt-item.open').each(function(){toggle($(this),false);});ui.placeholder.height(ui.item.outerHeight());}});
 $('#post').on('submit',function(){if(window.tinyMCE)tinyMCE.triggerSave();});
});
JS;
}

/* ====================================================================
 * 8. Werkzeuge: Import aus Smart Tabs, Test-Seite, Einstellungen
 * ==================================================================== */
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=mxt_group', 'Import & Einstellungen', 'Import & Einstellungen', 'manage_options', 'mxt-tools', 'mxt_tools_page');
});

function mxt_map_opts($o) {
    $m = array();
    $g = function ($k, $d = null) use ($o) { return isset($o[$k]) && $o[$k] !== '' ? $o[$k] : $d; };
    $sub = function ($arr, $k, $d = null) { return (is_array($arr) && isset($arr[$k]) && $arr[$k] !== '') ? $arr[$k] : $d; };
    $m['layout'] = $g('sptpro_tabs_layout') === 'vertical' ? 'vertical' : 'horizontal';
    $al = (string)$g('sptpro_tabs_horizontal_alignment', '');
    $m['align'] = strpos($al, 'center') !== false ? 'center' : (strpos($al, 'right') !== false ? 'right' : 'left');
    $m['event'] = strpos((string)$g('sptpro_tabs_activator_event', ''), 'hover') !== false ? 'hover' : 'click';
    $m['open'] = max(1, (int)$g('sptpro_tab_opened', 1));
    $m['anchor'] = $g('sptpro_anchor_linking') ? 1 : 0;
    $m['anim'] = $g('sptpro_tabs_animation') ? 'fade' : 'none';
    $m['mobile_bp'] = (int)$sub($g('sptpro_set_small_screen'), 'all', 480);
    $m['show_sub'] = $g('sptpro_showhide_subtitle') ? 1 : 0;
    $m['show_title'] = 0; // bewusst aus: Titel steht meist schon im Seiteninhalt
    $c = $g('sptpro_title_bg_color', array());
    $m['bg'] = $sub($c, 'title-bg-color', '#eeeeee'); $m['bg_hover'] = $sub($c, 'title-hover-bg-color', '#ffffff'); $m['bg_active'] = $sub($c, 'title-active-bg-color', '#ffffff');
    $t = $g('sptpro_tabs_title_typo', array());
    $m['tc'] = $sub($t, 'color', '#444444'); $m['tc_hover'] = $sub($t, 'hover_color', '#444444'); $m['tc_active'] = $sub($t, 'active_color', '#444444');
    $m['fs'] = (int)$sub($t, 'font-size', 16); $m['fw'] = (string)$sub($t, 'font-weight', '600'); $m['lh'] = (int)$sub($t, 'line-height', 22);
    $m['ta'] = $sub($t, 'text-align', 'center');
    $st = $g('sptpro_subtitle_typo', array());
    $m['sub_fs'] = (int)$sub($st, 'font-size', 14); $m['sub_color'] = $sub($st, 'color', '#616161');
    $b = $g('sptpro_tabs_border', array());
    $m['bw'] = (int)$sub($b, 'all', 1); $m['bc'] = $sub($b, 'color', '#cccccc'); $m['br'] = (int)$sub($b, 'border_radius', 2);
    $p = $g('sptpro_title_padding', array());
    $m['pad_v'] = (int)$sub($p, 'top', 15); $m['pad_h'] = (int)$sub($p, 'left', 15);
    $m['gap'] = (int)$sub($g('sptpro_margin_between_tabs', array()), 'all', 10);
    $m['dbg'] = $g('sptpro_desc_bg_color', '#ffffff');
    $m['dpad'] = (int)$sub($g('sptpro_desc_padding', array()), 'top', 20);
    $db = $g('sptpro_desc_border', array());
    $m['dbw'] = (int)$sub($db, 'all', 1); $m['dbc'] = $sub($db, 'color', '#cccccc'); $m['dbr'] = (int)$sub($db, 'border_radius', 0);
    $dt = $g('sptpro_desc_typo', array());
    $m['dfs'] = (int)$sub($dt, 'font-size', 16); $m['dlh'] = (int)$sub($dt, 'line-height', 24); $m['dc'] = $sub($dt, 'color', '#444444');
    $sc = $g('sptpro_section_title_typo', array());
    $m['sec_fs'] = (int)$sub($sc, 'font-size', 28); $m['sec_fw'] = (string)$sub($sc, 'font-weight', '600'); $m['sec_color'] = $sub($sc, 'color', '#444444'); $m['sec_mb'] = (int)$sub($sc, 'margin-bottom', 30);
    return mxt_sanitize_opts($m);
}

function mxt_convert_old_group($src_opts, $shortcode_opts) {
    $warn = array(); $tabs = array();
    if (!is_array($src_opts) || (isset($src_opts['sptpro_tab_type']) && $src_opts['sptpro_tab_type'] !== 'content-tabs')) {
        return array(array(), mxt_sanitize_opts(array()), array('Tab-Art wird nicht unterstützt (nur normale Inhalts-Tabs)'));
    }
    $lost = array();
    foreach ((array)(isset($src_opts['sptpro_content_source']) ? $src_opts['sptpro_content_source'] : array()) as $t) {
        if (!is_array($t)) continue;
        $ty = isset($t['tabs_content_type']) ? $t['tabs_content_type'] : 'text';
        if ($ty !== 'text') $lost[] = 'Tab „' . (isset($t['tabs_content_title']) ? $t['tabs_content_title'] : '') . '“ hat Inhaltsart ' . $ty;
        if (!empty($t['tabs_content_icon'])) $lost[] = 'Icon bei „' . $t['tabs_content_title'] . '“';
        if (!empty($t['tabs_content_images'])) $lost[] = 'Bilder bei „' . $t['tabs_content_title'] . '“';
        if (!empty($t['tabs_content_url'])) $lost[] = 'Tab-Link bei „' . $t['tabs_content_title'] . '“';
        if (!empty($t['tabs_video']) && is_array($t['tabs_video'])) foreach ($t['tabs_video'] as $v) { if (!empty($v['video_links']) || !empty($v['self_hosted_video']['url'])) { $lost[] = 'Video bei „' . $t['tabs_content_title'] . '“'; break; } }
        $tabs[] = array(
            'title' => isset($t['tabs_content_title']) ? (string)$t['tabs_content_title'] : '',
            'sub' => isset($t['tabs_content_subtitle']) ? (string)$t['tabs_content_subtitle'] : '',
            'content' => isset($t['tabs_content_description']) ? (string)$t['tabs_content_description'] : '',
            'hidden' => !empty($t['tabs_inactive']) ? 1 : 0,
        );
    }
    if ($lost) $warn = array_merge($warn, array_unique($lost));
    return array($tabs, mxt_map_opts(is_array($shortcode_opts) ? $shortcode_opts : array()), $warn);
}

function mxt_unwrap($v) { return is_array($v) && isset($v[0]) ? $v[0] : $v; }

function mxt_import_group($old, $folder_name) {
    $so = mxt_unwrap(get_post_meta($old->ID, 'sp_tab_source_options', true));
    $sc = mxt_unwrap(get_post_meta($old->ID, 'sp_tab_shortcode_options', true));
    list($tabs, $opts, $warn) = mxt_convert_old_group($so, $sc);
    if (!$tabs) return array(0, array_merge(array('keine Tabs gefunden'), $warn));
    $existing = mxt_find_by_old_id($old->ID);
    $args = array('post_type' => 'mxt_group', 'post_title' => wp_slash($old->post_title), 'post_status' => $old->post_status === 'trash' ? 'draft' : $old->post_status,
        'post_date' => $old->post_date, 'post_date_gmt' => $old->post_date_gmt);
    if ($existing) { $args['ID'] = $existing; $id = wp_update_post($args, true); } else { $id = wp_insert_post($args, true); }
    if (is_wp_error($id) || !$id) return array(0, array('Fehler beim Anlegen'));
    update_post_meta($id, 'mxt_tabs', wp_slash($tabs));
    update_post_meta($id, 'mxt_opts', $opts);
    update_post_meta($id, '_mxt_old_id', (string)$old->ID);
    if ($folder_name !== '') {
        $t = term_exists($folder_name, 'mxt_folder') ?: wp_insert_term($folder_name, 'mxt_folder');
        if (!is_wp_error($t)) wp_set_object_terms($id, array((int)(is_array($t) ? $t['term_id'] : $t)), 'mxt_folder');
    }
    return array($id, $warn);
}

/* [wptabs id="alt"] in importierten Tabs auf [mxtabs id="neu"] umschreiben */
function mxt_rewrite_nested() {
    $ids = get_posts(array('post_type' => 'mxt_group', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids'));
    $map = array();
    foreach ($ids as $id) { $o = get_post_meta($id, '_mxt_old_id', true); if ($o) $map[$o] = $id; }
    $n = 0;
    foreach ($ids as $id) {
        $tabs = mxt_get_tabs($id); $ch = false;
        foreach ($tabs as &$t) {
            $new = preg_replace_callback('/\[wptabs\s+id=["\']?(\d+)["\']?\s*\]/i', function ($m) use ($map, &$n) {
                if (isset($map[$m[1]])) { $n++; return '[mxtabs id="' . $map[$m[1]] . '"]'; }
                return $m[0];
            }, $t['content']);
            if ($new !== $t['content']) { $t['content'] = $new; $ch = true; }
        }
        unset($t);
        if ($ch) update_post_meta($id, 'mxt_tabs', wp_slash($tabs));
    }
    return $n;
}

function mxt_import_product_tabs($olds) {
    $res = array('ok' => 0, 'skip' => 0, 'warn' => array());
    $enabled_slugs = array();
    foreach ($olds as $o) {
        $slug = mxt_unwrap(get_post_meta($o->ID, '_wc_default_tab_slug', true));
        if (get_post_meta($o->ID, 'show_product_tabs', true) === '1') $enabled_slugs[$slug] = 1;
    }
    foreach ($olds as $o) {
        $slug = (string)mxt_unwrap(get_post_meta($o->ID, '_wc_default_tab_slug', true));
        $on = get_post_meta($o->ID, 'show_product_tabs', true) === '1';
        $set = mxt_unwrap(get_post_meta($o->ID, 'sptpro_woo_product_tabs_settings', true));
        $is_custom = is_array($set) && (isset($set['tabs_content_type']) && $set['tabs_content_type'] === 'content');
        if (!$is_custom && !$on && isset($enabled_slugs[$slug])) { $res['skip']++; continue; } /* deaktivierte Dublette */
        if (is_array($set) && isset($set['tabs_content_type']) && !in_array($set['tabs_content_type'], array('content'), true)) { $res['warn'][] = '„' . $o->post_title . '“: Inhaltsart ' . $set['tabs_content_type'] . ' nicht unterstützt'; $is_custom = true; }
        $already = get_posts(array('post_type' => 'mxt_product_tab', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_mxt_old_id', 'meta_value' => (string)$o->ID));
        $content = $is_custom && !empty($set['tabs_content_description']) ? $set['tabs_content_description'] : '';
        $args = array('post_type' => 'mxt_product_tab', 'post_title' => wp_slash($o->post_title), 'post_content' => wp_slash($content), 'post_status' => 'publish', 'menu_order' => (int)$o->menu_order);
        if ($already) $args['ID'] = $already[0];
        $id = $already ? wp_update_post($args, true) : wp_insert_post($args, true);
        if (is_wp_error($id) || !$id) continue;
        update_post_meta($id, '_mxt_old_id', (string)$o->ID);
        update_post_meta($id, 'mxt_pt_on', $on ? '1' : '0');
        update_post_meta($id, 'mxt_pt_type', $is_custom ? 'content' : 'default');
        update_post_meta($id, 'mxt_pt_slug', $is_custom ? '' : $slug);
        update_post_meta($id, 'mxt_pt_title', '');
        $in = array('mode' => 'all', 'categories' => array(), 'products' => array(), 'tags' => array());
        $ex = array('mode' => 'none', 'categories' => array(), 'products' => array(), 'tags' => array());
        if ($is_custom && is_array($set)) {
            $sh = isset($set['tabs_show_in']) ? $set['tabs_show_in'] : 'all';
            if ($sh === 'categories' && !empty($set['tabs_show_by_categories'])) { $in['mode'] = 'categories'; $in['categories'] = array_map('intval', (array)$set['tabs_show_by_categories']); }
            elseif ($sh !== 'all' && $sh !== '') { $res['warn'][] = '„' . $o->post_title . '“: Bedingung „' . $sh . '“ nicht übernommen, Tab gilt für alle Produkte – bitte prüfen'; }
            if (!empty($set['tabs_exclude']) && $set['tabs_exclude'] !== '0') $res['warn'][] = '„' . $o->post_title . '“: Ausnahmen bitte prüfen';
        }
        update_post_meta($id, 'mxt_pt_in', $in);
        update_post_meta($id, 'mxt_pt_ex', $ex);
        $res['ok']++;
    }
    return $res;
}

function mxt_tools_page() {
    if (!current_user_can('manage_options')) return;
    $msgs = array();
    $self = admin_url('edit.php?post_type=mxt_group&page=mxt-tools');
    if (!empty($_POST['mxt_tools_nonce']) && wp_verify_nonce($_POST['mxt_tools_nonce'], 'mxt_tools')) {
        $act = isset($_POST['mxt_action']) ? sanitize_key($_POST['mxt_action']) : '';
        if ($act === 'settings') {
            update_option('mxt_settings', array('pt_heading' => !empty($_POST['pt_heading']) ? 1 : 0));
            $msgs[] = array('success', 'Einstellungen gespeichert.');
        }
        if ($act === 'import_groups') {
            $sel = isset($_POST['grp']) ? array_map('intval', (array)$_POST['grp']) : array();
            $fold = isset($_POST['folder']) ? (array)wp_unslash($_POST['folder']) : array();
            $ok = 0;
            foreach ($sel as $oid) {
                $old = get_post($oid);
                if (!$old || $old->post_type !== 'sp_wp_tabs') continue;
                list($id, $warn) = mxt_import_group($old, isset($fold[$oid]) ? sanitize_text_field($fold[$oid]) : '');
                if ($id) { $ok++; if ($warn) $msgs[] = array('warning', '„' . esc_html($old->post_title) . '“ importiert, aber nicht übernommen: ' . esc_html(implode('; ', $warn))); }
                else $msgs[] = array('error', '„' . esc_html($old->post_title) . '“ nicht importiert: ' . esc_html(implode('; ', $warn)));
            }
            $n = mxt_rewrite_nested();
            $msgs[] = array('success', $ok . ' Tab Groups importiert' . ($n ? ', ' . $n . ' verschachtelte Shortcodes angepasst' : '') . '.');
        }
        if ($act === 'import_pt') {
            $olds = get_posts(array('post_type' => 'sp_products_tabs', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC'));
            $r = mxt_import_product_tabs($olds);
            $msgs[] = array('success', $r['ok'] . ' Product Tabs importiert, ' . $r['skip'] . ' deaktivierte Dubletten übersprungen.');
            foreach ($r['warn'] as $w) $msgs[] = array('warning', esc_html($w));
        }
        if ($act === 'testpage') {
            $ids = get_posts(array('post_type' => 'mxt_group', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC'));
            $c = '';
            foreach ($ids as $id) $c .= "<h2>" . esc_html(get_the_title($id)) . "</h2>\n[mxtabs id=\"$id\"]\n\n";
            $pid = wp_insert_post(array('post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Matrixxer Tabs Test (danach löschen)', 'post_content' => wp_slash($c)));
            if ($pid) $msgs[] = array('success', 'Entwurf angelegt: <a href="' . esc_url(get_preview_post_link($pid)) . '" target="_blank">Vorschau öffnen</a> · <a href="' . esc_url(get_edit_post_link($pid)) . '">Seite bearbeiten</a>');
        }
    }
    echo '<div class="wrap"><h1>Matrixxer Tabs – Import & Einstellungen</h1>';
    foreach ($msgs as $m) echo '<div class="notice notice-' . $m[0] . '"><p>' . $m[1] . '</p></div>';
    $old_on = mxt_old_active();
    echo '<div class="notice notice-' . ($old_on ? 'info' : 'success') . ' inline"><p>' . ($old_on
        ? '<strong>Smart Tabs / WP Tabs Pro ist noch aktiv.</strong> Die alten Shortcodes <code>[wptabs]</code> und die alten Product Tabs laufen weiter über das alte Plugin. Dieses Plugin zeigt nur <code>[mxtabs]</code>.'
        : '<strong>Smart Tabs ist deaktiviert.</strong> Alte <code>[wptabs id="…"]</code>-Shortcodes zeigen jetzt die importierten Gruppen, und die Product Tabs kommen aus diesem Plugin.') . '</p></div>';

    /* 1. Gruppen */
    $olds = get_posts(array('post_type' => 'sp_wp_tabs', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
    echo '<h2>1. Tab Groups aus Smart Tabs importieren</h2>';
    if (!$olds) echo '<p>Keine alten Tab Groups gefunden.</p>';
    else {
        echo '<form method="post">'; wp_nonce_field('mxt_tools', 'mxt_tools_nonce'); echo '<input type="hidden" name="mxt_action" value="import_groups">';
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr><td class="check-column"></td><th>Gruppe</th><th>Tabs</th><th>Status</th><th>Neuer Ordner (optional)</th></tr></thead><tbody>';
        foreach ($olds as $o) {
            $so = mxt_unwrap(get_post_meta($o->ID, 'sp_tab_source_options', true));
            $cnt = is_array($so) && isset($so['sptpro_content_source']) ? count($so['sptpro_content_source']) : 0;
            $new = mxt_find_by_old_id($o->ID);
            echo '<tr><th class="check-column"><input type="checkbox" name="grp[]" value="' . (int)$o->ID . '"' . ($new ? '' : ' checked') . '></th><td><strong>' . esc_html($o->post_title) . '</strong> <small>(alte ID ' . (int)$o->ID . ')</small></td><td>' . $cnt . '</td><td>'
                . ($new ? 'schon importiert → <a href="' . esc_url(get_edit_post_link($new)) . '">öffnen</a> (erneut importieren überschreibt!)' : 'noch nicht importiert') . ($o->post_status === 'trash' ? ' <em>(im Papierkorb)</em>' : '') . '</td>'
                . '<td><input type="text" name="folder[' . (int)$o->ID . ']" placeholder="z. B. Essenzen"></td></tr>';
        }
        echo '</tbody></table><p><button class="button button-primary">Ausgewählte importieren</button> <span class="description">Die alten Daten bleiben unverändert. Ordner kannst du auch später per Drag &amp; Drop zuweisen.</span></p></form>';
    }

    /* 2. Product Tabs */
    $pold = get_posts(array('post_type' => 'sp_products_tabs', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC'));
    echo '<h2>2. Product Tabs aus Smart Tabs importieren</h2>';
    if (!$pold) echo '<p>Keine alten Product Tabs gefunden.</p>';
    else {
        echo '<p>' . count($pold) . ' alte Product Tabs gefunden. Deaktivierte Dubletten (z. B. die doppelten englischen Standard-Tabs) werden übersprungen.</p>';
        echo '<form method="post">'; wp_nonce_field('mxt_tools', 'mxt_tools_nonce'); echo '<input type="hidden" name="mxt_action" value="import_pt"><button class="button button-primary">Product Tabs importieren</button></form>';
    }

    /* 3. Test */
    echo '<h2>3. Testseite</h2><p>Legt einen <strong>Entwurf</strong> mit allen importierten Tab Groups an, damit du alles in Ruhe vergleichen kannst, bevor du Smart Tabs deaktivierst.</p>';
    echo '<form method="post">'; wp_nonce_field('mxt_tools', 'mxt_tools_nonce'); echo '<input type="hidden" name="mxt_action" value="testpage"><button class="button">Testseite erzeugen</button></form>';

    /* Einstellungen */
    $s = mxt_settings();
    echo '<h2>Einstellungen</h2><form method="post">'; wp_nonce_field('mxt_tools', 'mxt_tools_nonce'); echo '<input type="hidden" name="mxt_action" value="settings">';
    echo '<p><label><input type="checkbox" name="pt_heading" value="1"' . checked($s['pt_heading'], 1, false) . '> Bei eigenen Product Tabs den Tab-Namen als Überschrift im Tab anzeigen</label></p><p><button class="button">Speichern</button></p></form>';

    echo '<h2>Umstellung (empfohlene Reihenfolge)</h2><ol><li>Import ausführen, Testseite ansehen und mit der Live-Seite vergleichen.</li><li>Smart Tabs / WP Tabs Pro <strong>deaktivieren</strong> (nicht löschen). Danach gelten die alten Shortcodes automatisch für die neuen Gruppen.</li><li>Einen Produkt-Seite und eine Seite mit Tabs prüfen, Cache leeren.</li><li>Wenn alles stimmt: altes Plugin nach ein paar Tagen löschen.</li></ol></div>';
}
