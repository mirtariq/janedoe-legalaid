<?php
require_once '/wordpress/wp-load.php';
$home = untrailingslashit( home_url() );

// Remove WordPress's sample content.
foreach ( array( 1, 2, 3 ) as $id ) {
	$p = get_post( $id );
	if ( $p && in_array( $p->post_name, array( 'hello-world', 'sample-page', 'privacy-policy' ), true ) ) {
		wp_delete_post( $id, true );
	}
}

// Root-relative links in the import assume the site sits at the domain root.
// Playground serves the site under a sub-path, so make them absolute.
$ids = get_posts( array( 'post_type' => array( 'page', 'post' ), 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) );
foreach ( $ids as $id ) {
	$c = get_post_field( 'post_content', $id );
	$n = str_replace( 'href="/', 'href="' . $home . '/', $c );
	if ( $n !== $c ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $n ) ) );
	}
}

// Header menu.
$l = function ( $label, $path ) use ( $home ) {
	$page = get_page_by_path( trim( $path, '/' ) );
	$id   = $page ? $page->ID : 0;
	return sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type"} /-->', esc_attr( $label ), $id, esc_url( $home . $path ) );
};
$about = get_page_by_path( 'about' );
$nav   = $l( 'Services', '/services/' )
	. sprintf( '<!-- wp:navigation-submenu {"label":"About","type":"page","id":%d,"url":"%s","kind":"post-type"} -->', $about ? $about->ID : 0, esc_url( $home . '/about/' ) )
	. $l( 'About the Clerk’s Job', '/about/' ) . $l( 'The role of the Clerk', '/about/role-of-the-clerk/' ) . $l( 'Meet the Clerk', '/about/meet-the-clerk/' )
	. $l( 'Departments', '/about/departments/' ) . $l( 'Comptroller', '/comptroller/' ) . $l( 'Locations', '/locations/' )
	. '<!-- /wp:navigation-submenu -->'
	. $l( 'Court schedule', '/court-schedule/' ) . $l( 'News', '/news/' ) . $l( 'Events', '/events/' );
wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Clerk main menu', 'post_content' => $nav ) );

// Front page.
$front = get_page_by_path( 'home' );
if ( $front ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $front->ID );
}
flush_rewrite_rules();
