<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ASTERIA_SUPERHOTE_URL', 'https://connect.superhote.com/website/6a79eeb782528' );
define( 'ASTERIA_SUPERHOTE_WIDGET_ID', '4463e247-f953-426b-a1e4-07dfb4a0204e' );
define( 'ASTERIA_THEME_VERSION', '1.6.2' );

require get_template_directory() . '/inc/i18n.php';
require get_template_directory() . '/inc/marketing-content.php';
require get_template_directory() . '/inc/theme-setup.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/nettoyage-wordpress.php';
require get_template_directory() . '/inc/custom-post-type-logement.php';
require get_template_directory() . '/inc/meta-boxes-logement.php';
require get_template_directory() . '/inc/logement-confiance.php';
require get_template_directory() . '/inc/contact-form-handler.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/theme-activation.php';
require get_template_directory() . '/inc/privacy-translations.php';
require get_template_directory() . '/inc/privacy-page.php';
require get_template_directory() . '/inc/terms-page.php';
