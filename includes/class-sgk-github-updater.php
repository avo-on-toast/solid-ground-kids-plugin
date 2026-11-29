<?php
/**
 * One-click updates from GitHub Releases.
 *
 * WordPress (5.8+) asks plugins whose "Update URI" header points at
 * github.com through the `update_plugins_github.com` filter (themes: 6.1+,
 * `update_themes_github.com`). We answer from the repository's latest
 * release, using the zip attached to it by the release workflow, so the
 * folder name inside the zip is always correct.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'SGK_GitHub_Updater' ) ) :

	final class SGK_GitHub_Updater {

		/** @var array */
		private $cfg;

		/**
		 * @param array $cfg type (plugin|theme), id (plugin basename or theme
		 *                   stylesheet), slug, name, version, repo (owner/name),
		 *                   asset (zip file name attached to each release).
		 */
		public function __construct( array $cfg ) {
			$this->cfg = $cfg;

			if ( 'theme' === $cfg['type'] ) {
				add_filter( 'update_themes_github.com', array( $this, 'check' ), 10, 3 );
			} else {
				add_filter( 'update_plugins_github.com', array( $this, 'check' ), 10, 3 );
				add_filter( 'plugins_api', array( $this, 'plugin_info' ), 10, 3 );
			}
			add_action( 'load-update-core.php', array( $this, 'clear_cache_on_force_check' ) );
		}

		private function cache_key() {
			return 'sgk_gh_' . md5( $this->cfg['repo'] );
		}

		/**
		 * Latest published release, cached.
		 *
		 * @return array|null version, package, url, notes, published.
		 */
		public function latest_release() {
			$cached = get_site_transient( $this->cache_key() );
			if ( is_array( $cached ) ) {
				return $cached['release'];
			}

			$release  = null;
			$response = wp_remote_get(
				'https://api.github.com/repos/' . $this->cfg['repo'] . '/releases/latest',
				array(
					'timeout' => 10,
					'headers' => array(
						'Accept'     => 'application/vnd.github+json',
						'User-Agent' => 'WordPress; ' . $this->cfg['slug'],
					),
				)
			);

			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$data = json_decode( wp_remote_retrieve_body( $response ), true );
				if ( is_array( $data ) && ! empty( $data['tag_name'] ) && empty( $data['draft'] ) && empty( $data['prerelease'] ) ) {
					$package = '';
					$prefix  = 'https://github.com/' . $this->cfg['repo'] . '/releases/download/';
					foreach ( (array) ( isset( $data['assets'] ) ? $data['assets'] : array() ) as $asset ) {
						$url = isset( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '';
						if ( isset( $asset['name'] ) && $asset['name'] === $this->cfg['asset'] && 0 === strpos( $url, $prefix ) ) {
							$package = $url;
						}
					}
					$version = ltrim( (string) $data['tag_name'], 'vV' );
					if ( $package && preg_match( '/^\d+(\.\d+){0,3}$/', $version ) ) {
						$release = array(
							'version'   => $version,
							'package'   => $package,
							'url'       => isset( $data['html_url'] ) ? (string) $data['html_url'] : 'https://github.com/' . $this->cfg['repo'],
							'notes'     => isset( $data['body'] ) ? (string) $data['body'] : '',
							'published' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
						);
					}
				}
			}

			set_site_transient(
				$this->cache_key(),
				array( 'release' => $release ),
				$release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS
			);

			return $release;
		}

		/**
		 * @param array|false $update Existing update data.
		 * @param array       $data   Plugin/theme headers.
		 * @param string      $id     Plugin basename or theme stylesheet.
		 */
		public function check( $update, $data, $id ) {
			if ( $id !== $this->cfg['id'] ) {
				return $update;
			}
			$release = $this->latest_release();
			if ( ! $release ) {
				return $update;
			}

			$result = array(
				'version' => $release['version'],
				'url'     => $release['url'],
				'package' => $release['package'],
			);
			if ( 'theme' === $this->cfg['type'] ) {
				$result['theme'] = $this->cfg['id'];
			} else {
				$result['id']     = 'https://github.com/' . $this->cfg['repo'];
				$result['slug']   = $this->cfg['slug'];
				$result['plugin'] = $this->cfg['id'];
			}
			return $result;
		}

		/**
		 * "View details" popup on the Plugins screen.
		 */
		public function plugin_info( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== $this->cfg['slug'] ) {
				return $result;
			}
			$release = $this->latest_release();
			$notes   = $release && $release['notes'] ? $release['notes'] : __( 'No release notes.', 'sgk' );

			return (object) array(
				'name'          => $this->cfg['name'],
				'slug'          => $this->cfg['slug'],
				'version'       => $release ? $release['version'] : $this->cfg['version'],
				'homepage'      => 'https://github.com/' . $this->cfg['repo'],
				'download_link' => $release ? $release['package'] : '',
				'last_updated'  => $release ? $release['published'] : '',
				'sections'      => array(
					'changelog' => '<pre style="white-space:pre-wrap">' . esc_html( $notes ) . '</pre>',
				),
			);
		}

		/**
		 * Dashboard → Updates → "Check again" also refreshes our cache.
		 */
		public function clear_cache_on_force_check() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only clears a cache.
			if ( isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) {
				delete_site_transient( $this->cache_key() );
			}
		}
	}

endif;
