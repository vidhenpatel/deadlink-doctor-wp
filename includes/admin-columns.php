<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dld_add_health_column( $columns ) {
    $columns['dld_health'] = 'Outbound Link Health';
    return $columns;
}
add_filter( 'manage_posts_columns', 'dld_add_health_column' );

function dld_render_health_column( $column, $post_id ) {
    if ( 'dld_health' !== $column ) {
        return;
    }

    $broken = get_post_meta( $post_id, '_dld_broken_links', true );
    if ( empty( $broken ) ) {
        echo '<span style="color:#1e8e3e;font-weight:600;">&#10003; Healthy</span>';
        return;
    }

    $count = count( $broken );
    echo '<span style="color:#d93025;font-weight:600;">&#9888; ' . esc_html( $count ) . ' Broken</span><br>';
    echo '<button type="button" class="button button-small dld-heal-btn" data-post="' . esc_attr( $post_id ) . '">Heal via Wayback</button>';
}
add_action( 'manage_posts_custom_column', 'dld_render_health_column', 10, 2 );