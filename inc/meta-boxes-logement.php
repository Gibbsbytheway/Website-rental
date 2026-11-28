<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function asteria_logement_meta_fields() {
	return array(
		'_logement_adresse'      => __( 'Adresse (privée, jamais affichée sur le site)', 'asteria-pulsar' ),
		'_logement_ville'        => __( 'Ville', 'asteria-pulsar' ),
		'_logement_prix_nuit'    => __( 'Prix à partir de (€/nuit)', 'asteria-pulsar' ),
		'_logement_voyageurs'    => __( 'Nombre de voyageurs', 'asteria-pulsar' ),
		'_logement_chambres'     => __( 'Nombre de chambres', 'asteria-pulsar' ),
		'_logement_lits'         => __( 'Nombre de lits', 'asteria-pulsar' ),
		'_logement_checkin'      => __( 'Check-in (ex: 16h00)', 'asteria-pulsar' ),
		'_logement_checkout'     => __( 'Check-out (ex: 11h00)', 'asteria-pulsar' ),
		'_logement_superhote_id' => __( 'ID logement Superhôte (rentalId)', 'asteria-pulsar' ),
		'_logement_property_key' => __( 'Clé du widget Superhôte (property_key)', 'asteria-pulsar' ),
		'_logement_airbnb_url'   => __( 'Lien de l\'annonce Airbnb (affiché sous la réservation directe)', 'asteria-pulsar' ),
		'_logement_booking_url'  => __( 'Lien de l\'annonce Booking.com (affiché sous la réservation directe)', 'asteria-pulsar' ),
		'_logement_google_ads_id' => __( 'ID balise Google Ads (AW-XXXXXXXXX), propre à ce logement', 'asteria-pulsar' ),
		'_logement_google_ads_label' => __( 'Libellé de conversion Google Ads (déclenchée quand le visiteur clique dans le widget de réservation)', 'asteria-pulsar' ),
	);
}

function asteria_add_logement_meta_boxes() {
	add_meta_box( 'asteria_logement_details', __( 'Détails du logement', 'asteria-pulsar' ), 'asteria_render_logement_details_box', 'logement', 'normal', 'high' );
	add_meta_box( 'asteria_logement_equipements', __( 'Équipements (un par ligne)', 'asteria-pulsar' ), 'asteria_render_logement_equipements_box', 'logement', 'normal' );
}
add_action( 'add_meta_boxes', 'asteria_add_logement_meta_boxes' );

function asteria_render_logement_details_box( $post ) {
	wp_nonce_field( 'asteria_save_logement', 'asteria_logement_nonce' );
	echo '<table class="form-table">';
	foreach ( asteria_logement_meta_fields() as $key => $label ) {
		$value = get_post_meta( $post->ID, $key, true );
		printf(
			'<tr><th><label for="%1$s">%2$s</label></th><td><input type="text" id="%1$s" name="%1$s" value="%3$s" class="widefat" /></td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $value )
		);
	}
	echo '</table>';
}

function asteria_render_logement_equipements_box( $post ) {
	$value = get_post_meta( $post->ID, '_logement_equipements', true );
	echo '<textarea name="_logement_equipements" rows="8" class="widefat">' . esc_textarea( $value ) . '</textarea>';
}

function asteria_save_logement_meta( $post_id ) {
	if ( ! isset( $_POST['asteria_logement_nonce'] ) || ! wp_verify_nonce( $_POST['asteria_logement_nonce'], 'asteria_save_logement' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( array_keys( asteria_logement_meta_fields() ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}

	if ( isset( $_POST['_logement_equipements'] ) ) {
		update_post_meta( $post_id, '_logement_equipements', sanitize_textarea_field( wp_unslash( $_POST['_logement_equipements'] ) ) );
	}
}
add_action( 'save_post_logement', 'asteria_save_logement_meta' );


/**
 * Informations réglementaires affichées sur la fiche du logement (rubrique « Bon à savoir »),
 * traduites via asteria_t(). Clé = ID logement SuperHote.
 */
function asteria_logement_infos_keys( $post_id ) {
	$par_logement = array(
		'11424374' => array( 'infos.pmr_non', 'infos.animal' ),     // Villa Asteria
		'11423762' => array( 'infos.pmr_non_gen', 'infos.animal' ), // QuietStay Massy
	);
	$id = (string) get_post_meta( $post_id, '_logement_superhote_id', true );
	return isset( $par_logement[ $id ] ) ? $par_logement[ $id ] : array();
}

function asteria_logement_infos( $post_id ) {
	$keys = asteria_logement_infos_keys( $post_id );
	if ( ! $keys ) {
		return;
	}
	echo '<div class="logement-detail__infos"><h2>' . esc_html( asteria_t( 'infos.titre' ) ) . '</h2><ul>';
	foreach ( $keys as $key ) {
		echo '<li>' . esc_html( asteria_t( $key ) ) . '</li>';
	}
	echo '</ul></div>';
}
