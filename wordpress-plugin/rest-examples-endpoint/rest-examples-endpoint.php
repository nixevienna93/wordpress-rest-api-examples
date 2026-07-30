<?php
/**
 * Plugin Name: REST Examples Endpoint
 * Description: Registers a secure custom REST endpoint for the WordPress REST API examples kit.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

function wre_register_rest_routes() {
    register_rest_route( 'examples/v1', '/dashboard', array(
        'methods' => WP_REST_Server::READABLE,
        'callback' => 'wre_dashboard_response',
        'permission_callback' => function () {
            return current_user_can( 'edit_posts' );
        },
        'args' => array(
            'limit' => array(
                'type' => 'integer',
                'default' => 5,
                'minimum' => 1,
                'maximum' => 20,
                'sanitize_callback' => 'absint',
                'validate_callback' => function ( $value ) {
                    return is_numeric( $value ) && (int) $value >= 1 && (int) $value <= 20;
                },
            ),
        ),
    ) );
}
add_action( 'rest_api_init', 'wre_register_rest_routes' );

function wre_dashboard_response( WP_REST_Request $request ) {
    $user = wp_get_current_user();
    $counts = wp_count_posts( 'post' );
    $posts = get_posts( array(
        'post_type' => 'post',
        'post_status' => array( 'publish', 'draft' ),
        'posts_per_page' => (int) $request->get_param( 'limit' ),
        'orderby' => 'date',
        'order' => 'DESC',
    ) );

    $recent = array_map( function ( $post ) {
        return array(
            'id' => (int) $post->ID,
            'title' => get_the_title( $post ),
            'status' => get_post_status( $post ),
            'modifiedGmt' => get_post_modified_time( DATE_ATOM, true, $post ),
        );
    }, $posts );

    return rest_ensure_response( array(
        'site' => get_bloginfo( 'name' ),
        'currentUser' => array( 'id' => (int) $user->ID, 'name' => $user->display_name ),
        'counts' => array( 'published' => isset( $counts->publish ) ? (int) $counts->publish : 0, 'drafts' => isset( $counts->draft ) ? (int) $counts->draft : 0 ),
        'recentPosts' => $recent,
    ) );
}
