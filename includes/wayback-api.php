<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dld_fetch_wayback_snapshot( $url ) {
    $clean_url = untrailingslashit( $url );
    $api_url   = 'https://archive.org/wayback/available?url=' . rawurlencode( $clean_url );

    $res = wp_remote_get( $api_url, array(
        'timeout'    => 10,
        'sslverify'  => false,
        'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) DeadLinkDoctor/1.0',
    ) );

    $snapshot = '';
    if ( ! is_wp_error( $res ) ) {
        $body     = json_decode( wp_remote_retrieve_body( $res ), true );
        $snapshot = $body['archived_snapshots']['closest']['url'] ?? '';
    }

    if ( empty( $snapshot ) ) {
        return 'https://web.archive.org/web/2/' . $url;
    }

    return str_replace( 'http://', 'https://', $snapshot );
}

function dld_ajax_heal_links() {
    check_ajax_referer( 'dld_heal_nonce', 'nonce' );

    $post_id = intval( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
        wp_send_json_error( 'Unauthorized' );
    }

    $broken  = get_post_meta( $post_id, '_dld_broken_links', true );
    $content = get_post_field( 'post_content', $post_id );
    $healed  = 0;

    if ( is_array( $broken ) ) {
        foreach ( $broken as $item ) {
            $snapshot = dld_fetch_wayback_snapshot( $item['url'] );
            if ( false !== strpos( $content, $item['url'] ) ) {
                $content = str_replace( $item['url'], esc_url_raw( $snapshot ), $content );
                $healed++;
            }
        }
    }

    if ( $healed > 0 ) {
        wp_update_post( array(
            'ID'           => $post_id,
            'post_content' => $content,
        ) );
    }

    wp_send_json_success( array( 'healed' => $healed ) );
}
add_action( 'wp_ajax_dld_heal_links', 'dld_ajax_heal_links' );