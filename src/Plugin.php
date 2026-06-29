<?php
/**
 * Main plugin bootstrap class.
 *
 * @package InvizoHeadlessMode
 */

namespace InvizoHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin bootstrap class.
 */
final class Plugin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Main plugin file path.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Get plugin instance.
	 *
	 * @param string $plugin_file Main plugin file path.
	 * @return Plugin
	 */
	public static function instance( $plugin_file ) {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self( $plugin_file );
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file Main plugin file path.
	 */
	private function __construct( $plugin_file ) {
		$this->plugin_file = $plugin_file;

		$this->includes();
		$this->hooks();
	}

	/**
	 * Boot plugin modules.
	 */
	private function includes() {
		Settings::init();
		Redirect::init();
		CORS::init();
		Preview::init();
		Security::init();
		Login::init();
		Permalink::init();
		Feed_Disable::init();
		Revalidation::init();
	}

	/**
	 * Register WordPress hooks.
	 */
	private function hooks() {
		register_activation_hook( $this->plugin_file, array( Activator::class, 'activate' ) );
		register_deactivation_hook( $this->plugin_file, array( Activator::class, 'deactivate' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( $this->plugin_file ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=invizo-headless-mode' ) ) . '">' . esc_html__( 'Settings', 'invizo-headless-mode' ) . '</a>';
		array_unshift( $links, $settings_link );

		return $links;
	}
}
