<?php
/* Matrixxer Core – Modul: Schema-Ergänzung */
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Matrixxer Academy – Fehlendes "thumbnailUrl" im Video-Schema automatisch ergänzen
 *
 * Rank Math (Free) bietet im Schema-Builder für den Typ "Video" kein Thumbnail-
 * Feld an, Google verlangt es aber für gültige Video-Rich-Results. Dieses
 * Snippet trägt es bei jedem VideoObject automatisch nach, falls es fehlt.
 */
add_filter( 'rank_math/json_ld', function( $data ) {
    foreach ( $data as $id => $entity ) {
        if ( ! empty( $entity['@type'] ) && 'VideoObject' === $entity['@type'] && empty( $entity['thumbnailUrl'] ) ) {
            $data[ $id ]['thumbnailUrl'] = 'https://img.youtube.com/vi/SVEaB8ICs5E/maxresdefault.jpg';
        }
    }
    return $data;
}, 99 );
