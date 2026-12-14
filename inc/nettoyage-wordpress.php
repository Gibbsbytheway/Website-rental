<?php
/**
 * Nettoyage des pages WordPress par défaut, inutiles pour un site de location.
 *
 * Le site n'a pas de blog : l'article d'exemple « Hello world! », la catégorie
 * « Blog », la page auteur et les flux RSS étaient publiés et indexés par Google
 * sans aucun contenu utile, ce qui dilue le référencement.
 *
 * - Ces adresses sont retirées du sitemap.
 * - Elles redirigent (301) vers l'accueil, pour ne pas créer de nouvelles
 *   erreurs 404 dans la Search Console pendant que Google les oublie.
 * - L'article d'exemple est mis à la corbeille une seule fois (récupérable
 *   depuis Articles > Corbeille dans l'administration).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Sitemap : uniquement les pages et les logements. */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return ( 'users' === $name ) ? false : $provider;
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_post_types',
	function ( $post_types ) {
		unset( $post_types['post'] );
		return $post_types;
	}
);

add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		unset( $taxonomies['category'], $taxonomies['post_tag'], $taxonomies['post_format'] );
		return $taxonomies;
	}
);

/*
 * Préchargement spéculatif de WordPress (6.8+) désactivé : son script
 * « speculationrules » contient le motif "/*", que Googlebot prend pour une
 * adresse et signale en 404 (https://asteria-pulsar.fr/*) dans la Search Console.
 * En mode « conservative », le gain de vitesse était négligeable.
 */
add_filter( 'wp_speculation_rules_configuration', '__return_null' );

/* Plus de liens vers les flux RSS dans l'en-tête des pages. */
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );

/* Articles, archives d'auteur, de catégorie, d'étiquette, de date et flux : redirection vers l'accueil. */
function asteria_redirect_blog_pages() {
	if ( is_admin() ) {
		return;
	}
	// L'article d'exemple, une fois à la corbeille, tomberait en 404 : on le redirige lui aussi.
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
	$is_sample_post = is_404() && 'hello-world' === $path;

	if ( $is_sample_post || is_singular( 'post' ) || is_author() || is_category() || is_tag() || is_date() || is_feed() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'asteria_redirect_blog_pages', 1 );

/* Mise à la corbeille de l'article d'exemple « Hello world! », une seule fois. */
function asteria_trash_sample_post() {
	if ( get_option( 'asteria_sample_post_trashed' ) ) {
		return;
	}
	$post = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $post && 'publish' === $post->post_status ) {
		wp_trash_post( $post->ID );
	}
	update_option( 'asteria_sample_post_trashed', 1 );
}
add_action( 'init', 'asteria_trash_sample_post', 20 );
