<?php
/**
 * Plugin Name:       Solid Ground Kids Resources
 * Description:       Classroom resource hub for Solid Ground Kids: classrooms, categories, series, and TV-friendly video and slide viewers.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Solid Ground Kids
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sgk
 * Update URI:        https://github.com/avo-on-toast/solid-ground-kids-plugin
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

define( 'SGK_VERSION', '0.1.0' );
define( 'SGK_FILE', __FILE__ );
define( 'SGK_DIR', plugin_dir_path( __FILE__ ) );
define( 'SGK_URL', plugin_dir_url( __FILE__ ) );

require_once SGK_DIR . 'includes/functions.php';
require_once SGK_DIR . 'includes/class-sgk-content.php';
require_once SGK_DIR . 'includes/class-sgk-router.php';
require_once SGK_DIR . 'includes/class-sgk-views.php';
require_once SGK_DIR . 'includes/class-sgk-frontend.php';
require_once SGK_DIR . 'includes/class-sgk-privacy.php';
require_once SGK_DIR . 'includes/class-sgk-github-updater.php';

if ( is_admin() ) {
	require_once SGK_DIR . 'includes/class-sgk-admin.php';
	SGK_Admin::init();
}

SGK_Content::init();
SGK_Router::init();
SGK_Frontend::init();
SGK_Privacy::init();

new SGK_GitHub_Updater(
	array(
		'type'    => 'plugin',
		'id'      => plugin_basename( __FILE__ ),
		'slug'    => 'solid-ground-kids-plugin',
		'name'    => 'Solid Ground Kids Resources',
		'version' => SGK_VERSION,
		'repo'    => 'avo-on-toast/solid-ground-kids-plugin',
		'asset'   => 'solid-ground-kids-plugin.zip',
	)
);

register_activation_hook( __FILE__, array( 'SGK_Content', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SGK_Content', 'deactivate' ) );
