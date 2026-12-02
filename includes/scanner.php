<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dld_scan_post_links( $post_id ) {
    if ( wp_is_post_revision( $post_id ) || 'post' !== get_post_type( $post_id ) ) {
        return;
    }

    $content = get_post_field( 'post_content', $post_id );
    if ( empty( $content ) ) {
        delete_post_meta( $post_id, '_dld_broken_links' );
        return;
    }

    preg_match_all( '/<a\s[^>]*href=["\'](https?:\/\/[^"\']+)["\']/i', $content, $matches );
    $urls     = array_unique( $matches[1] ?? array() );
    $site_url = wp_parse_url( home_url(), PHP_URL_HOST );
    $broken   = array();

    foreach ( $urls as $url ) {
        $host = wp_parse_url( $url, PHP_URL_HOST );
        if ( ! $host || $host === $site_url || false !== strpos( $host, 'web.archive.org' ) ) {
            continue;
        }

        $response = wp_remote_head( $url, array(
            'timeout'     => 8,
            'redirection' => 3,
            'sslverify'   => false,
            'user-agent'  => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) DeadLinkDoctor/1.0',
        ) );
        $code = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );

        if ( $code === 0 || $code >= 400 ) {
            $broken[] = array(
                'url'  => esc_url_raw( $url ),
                'code' => $code,
            );
        }
    }

    if ( ! empty( $broken ) ) {
        update_post_meta( $post_id, '_dld_broken_links', $broken );
    } else {
        delete_post_meta( $post_id, '_dld_broken_links' );
    }
}
add_action( 'save_post', 'dld_scan_post_links' );