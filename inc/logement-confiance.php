<?php
/**
 * Éléments de confiance des fiches logement : notes obtenues sur les plateformes,
 * prix d'appel, photos en tête de page et comparaison « direct / Airbnb / Booking ».
 *
 * La réservation elle-même se fait dans l'iframe SuperHote (hors de notre portée) :
 * tout ce qui doit convaincre le visiteur avant le calendrier est donc affiché ici.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Données par logement (clé = ID SuperHote).
 * - notes : relevées sur les annonces publiques (à mettre à jour de temps en temps) ;
 * - majorations : taux « Multiplicateur de prix » réglés dans SuperHote (en %), qui
 *   déterminent l'écart réel entre le tarif direct et celui des plateformes.
 */
function asteria_logement_confiance_data( $post_id ) {
	$data = array(
		'11423762' => array( // QuietStay Massy
			'airbnb_url'   => 'https://www.airbnb.fr/rooms/956560505912503021',
			'booking_url'  => 'https://www.booking.com/hotel/fr/quietstay-20-paris-connected-home-avec-terrasse.fr.html',
			'airbnb_note'  => 4.93,
			'airbnb_avis'  => 72,
			'superhost'    => true,
			'booking_note' => 9.6,
			'booking_avis' => 61,
			// Pas d'écart chiffré affiché : il doit venir d'un relevé du prix final tout compris
			// (nuits + ménage + linge + taxe de séjour) sur chaque canal, pas des majorations SuperHote.
			'photos'       => array( 'quietstay-sejour.jpg', 'quietstay-chambre-botanique.jpg', 'quietstay-chambre-tropicale.jpg' ),
		),
		'11424374' => array( // Villa Asteria
			'airbnb_url' => 'https://www.airbnb.fr/h/villa-asteria-thouars',
			'photos'     => array( 'villa-piscine.jpg', 'villa-suite.jpg', 'villa-chambre-baroque.jpg' ),
		),
	);
	$id = (string) get_post_meta( $post_id, '_logement_superhote_id', true );
	return isset( $data[ $id ] ) ? $data[ $id ] : array();
}

function asteria_format_note( $note, $decimals ) {
	$sep = ( 'en' === asteria_current_lang() ) ? '.' : ',';
	return number_format( (float) $note, $decimals, $sep, '' );
}

/**
 * Surcoût approximatif d'une plateforme par rapport au tarif direct (en %), 0 si inconnu.
 */
function asteria_logement_surcout( $data, $platform ) {
	if ( empty( $data['majorations'][ $platform ] ) || ! isset( $data['majorations']['site'] ) ) {
		return 0;
	}
	$ratio = ( 100 + $data['majorations'][ $platform ] ) / ( 100 + $data['majorations']['site'] );
	return max( 0, (int) round( ( $ratio - 1 ) * 100 ) );
}

/**
 * Bandeau de tête : photos, prix d'appel, notes des plateformes et bouton vers le calendrier.
 */
function asteria_logement_bandeau( $post_id, $prix ) {
	$data = asteria_logement_confiance_data( $post_id );

	if ( ! empty( $data['photos'] ) ) {
		echo '<div class="logement-photos">';
		foreach ( $data['photos'] as $i => $file ) {
			if ( file_exists( get_template_directory() . '/assets/img/hero/' . $file ) ) {
				printf(
					'<img src="%s" alt="%s" loading="%s" />',
					esc_url( get_template_directory_uri() . '/assets/img/hero/' . $file ),
					esc_attr( get_the_title( $post_id ) ),
					0 === $i ? 'eager' : 'lazy'
				);
			}
		}
		echo '</div>';
	}

	echo '<div class="logement-bandeau">';
	if ( $prix ) {
		printf(
			'<p class="logement-bandeau__prix">%s <strong>%s €</strong> %s<span>%s</span></p>',
			esc_html( asteria_t( 'card.a_partir_de' ) ),
			esc_html( $prix ),
			esc_html( asteria_t( 'bandeau.par_nuit' ) ),
			esc_html( asteria_t( 'bandeau.direct' ) )
		);
	}

	$notes = array();
	if ( ! empty( $data['airbnb_note'] ) ) {
		$notes[] = sprintf( asteria_t( 'bandeau.airbnb' ), asteria_format_note( $data['airbnb_note'], 2 ), $data['airbnb_avis'] )
			. ( ! empty( $data['superhost'] ) ? ' · ' . asteria_t( 'bandeau.superhost' ) : '' );
	}
	if ( ! empty( $data['booking_note'] ) ) {
		$notes[] = sprintf( asteria_t( 'bandeau.booking' ), asteria_format_note( $data['booking_note'], 1 ), $data['booking_avis'] );
	}
	if ( $notes ) {
		echo '<ul class="logement-bandeau__notes">';
		foreach ( $notes as $note ) {
			echo '<li><span aria-hidden="true">★</span> ' . esc_html( $note ) . '</li>';
		}
		echo '</ul>';
	}

	printf( '<a class="btn btn--cta" href="#booking-rental">%s</a>', esc_html( asteria_t( 'bandeau.cta' ) ) );
	echo '</div>';
}

/**
 * Comparaison « réservation directe / plateformes », avec les liens vers les annonces.
 */
function asteria_logement_comparaison( $post_id ) {
	$platforms = asteria_logement_platform_urls( $post_id );
	if ( ! $platforms ) {
		return;
	}
	$data = asteria_logement_confiance_data( $post_id );

	echo '<section class="logement-platforms container">';
	echo '<h2 class="logement-platforms__heading">' . esc_html( asteria_t( 'compare.titre' ) ) . '</h2>';
	echo '<p class="logement-platforms__note">' . esc_html( asteria_t( 'platforms.note' ) ) . '</p>';
	echo '<div class="compare">';

	echo '<div class="compare__col compare__col--direct">';
	echo '<p class="compare__name">' . esc_html( asteria_t( 'compare.direct' ) ) . '</p>';
	echo '<p class="compare__prix">' . esc_html( asteria_t( 'compare.meilleur' ) ) . '</p>';
	echo '<p class="compare__detail">' . esc_html( asteria_t( 'compare.direct_detail' ) ) . '</p>';
	echo '<a class="btn btn--cta" href="#booking-rental">' . esc_html( asteria_t( 'bandeau.cta' ) ) . '</a>';
	echo '</div>';

	foreach ( $platforms as $name => $url ) {
		$surcout = asteria_logement_surcout( $data, $name );
		echo '<div class="compare__col">';
		echo '<p class="compare__name">' . esc_html( $name ) . '</p>';
		echo '<p class="compare__prix">' . esc_html( $surcout ? sprintf( asteria_t( 'compare.plus_cher' ), $surcout ) : asteria_t( 'compare.frais' ) ) . '</p>';
		echo '<p class="compare__detail">' . esc_html( asteria_t( 'compare.meme' ) ) . '</p>';
		printf(
			'<a class="btn btn--outline" href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( $url ),
			esc_html( sprintf( asteria_t( 'compare.voir' ), $name ) )
		);
		echo '</div>';
	}

	echo '</div></section>';
}

/**
 * Description traduite des logements (le contenu WordPress n'existe qu'en français).
 */
function asteria_logement_translate_content( $content ) {
	if ( ! is_singular( 'logement' ) || 'fr' === asteria_current_lang() ) {
		return $content;
	}
	$id  = (string) get_post_meta( get_the_ID(), '_logement_superhote_id', true );
	$key = 'logement.' . $id . '.description';
	$txt = asteria_t( $key );
	return ( $txt && $txt !== $key ) ? wpautop( esc_html( $txt ) ) : $content;
}
add_filter( 'the_content', 'asteria_logement_translate_content', 5 );

/**
 * Équipements : traduction des libellés connus, sinon libellé d'origine.
 */
function asteria_logement_equipement( $item ) {
	$key = 'equip.' . sanitize_title( $item );
	$txt = asteria_t( $key );
	return ( $txt && $txt !== $key ) ? $txt : $item;
}
