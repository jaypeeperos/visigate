<?php
/**
 * Plugin Name:       Visigate – Conditional Content by User Role
 * Plugin URI:        https://persjay.com/plugins/visigate/
 * Description:       Show or hide any block, Elementor element or menu item by user, role, login status, device, URL parameter, cookie, referrer, page type, category, tag, or time. Visual rule builder, server-side evaluation, zero front-end JavaScript.
 * Version:           1.6.8
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Jaypee Peros
 * Author URI:        https://persjay.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       visigate
 */

defined( 'ABSPATH' ) || exit;

define( 'VISIGATE_VERSION', '1.6.8' );
define( 'VISIGATE_FILE', __FILE__ );
define( 'VISIGATE_DIR', plugin_dir_path( __FILE__ ) );
define( 'VISIGATE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Is the Pro add-on licensed and active? Visigate Pro hooks this filter.
 * Pro conditions themselves are registered by the Visigate Pro plugin, not by this one.
 */
function visigate_is_pro() {
	return (bool) apply_filters( 'visigate_is_pro', false );
}

/**
 * Display name used in admin menus and labels. Add-ons can rebrand it with the `visigate_brand_name` filter.
 */
function visigate_brand() {
	$name = trim( (string) apply_filters( 'visigate_brand_name', 'Visigate' ) );
	return '' !== $name ? $name : 'Visigate';
}

/**
 * Capability checked by every Visigate screen and save handler.
 *
 * It is granted on the fly (nothing is stored in the database) to users who have the base capability
 * (`manage_options`, filterable with `visigate_base_capability`), unless the `visigate_user_can_manage`
 * filter returns false for that user.
 */
function visigate_capability() {
	return 'visigate_manage';
}

/**
 * Capability for the settings screens: administrators only, and only those who may manage Visigate.
 * Anyone the `visigate_user_can_manage` filter refuses (such as Visigate Pro's client lock) is refused here too.
 */
function visigate_settings_capability() {
	return current_user_can( visigate_capability() ) ? 'manage_options' : visigate_capability();
}

add_filter(
	'user_has_cap',
	function ( $allcaps, $caps, $args, $user ) {
		if ( ! in_array( 'visigate_manage', (array) $caps, true ) ) {
			return $allcaps;
		}
		$saved                      = get_option( 'visigate_settings', array() );
		$default                    = is_array( $saved ) && isset( $saved['manager'] ) && 'edit_others_posts' === $saved['manager'] ? 'edit_others_posts' : 'manage_options';
		$base                       = (string) apply_filters( 'visigate_base_capability', $default );
		$allcaps['visigate_manage'] = ! empty( $allcaps[ $base ] ) && (bool) apply_filters( 'visigate_user_can_manage', true, $user );
		return $allcaps;
	},
	10,
	4
);

/**
 * Template helper. Pass a rule-set ID or a rules array.
 *
 *   if ( visigate_visible( 42 ) ) { ... }
 *
 * @param int|array $rules_or_set_id
 */
function visigate_visible( $rules_or_set_id ) {
	if ( is_numeric( $rules_or_set_id ) ) {
		return Visigate_Engine::set_visible( (int) $rules_or_set_id );
	}
	return Visigate_Engine::visible( $rules_or_set_id );
}

require_once VISIGATE_DIR . 'includes/class-conditions.php';
require_once VISIGATE_DIR . 'includes/class-engine.php';
require_once VISIGATE_DIR . 'includes/class-ruleset.php';
require_once VISIGATE_DIR . 'includes/class-frontend.php';
require_once VISIGATE_DIR . 'includes/class-admin.php';
require_once VISIGATE_DIR . 'includes/class-menus.php';
require_once VISIGATE_DIR . 'includes/class-usage.php';
require_once VISIGATE_DIR . 'includes/class-view-as.php';
require_once VISIGATE_DIR . 'includes/class-inspector.php';
require_once VISIGATE_DIR . 'includes/class-warnings.php';
require_once VISIGATE_DIR . 'includes/class-cache-check.php';
require_once VISIGATE_DIR . 'includes/class-admin-ui.php';
require_once VISIGATE_DIR . 'includes/class-admin-rules.php';
require_once VISIGATE_DIR . 'includes/integrations/elementor.php';

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', VISIGATE_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		Visigate_Engine::init();
		Visigate_Ruleset::init();
		Visigate_Frontend::init();
		Visigate_Admin::init();
		Visigate_Menus::init();
		Visigate_Usage::init();
		Visigate_View_As::init();
		Visigate_Inspector::init();
		Visigate_Warnings::init();
		Visigate_Cache_Check::init();
		Visigate_Admin_UI::init();
		Visigate_Admin_Rules::init();
	}
);
