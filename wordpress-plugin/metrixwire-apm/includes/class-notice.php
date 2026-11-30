<?php
/**
 * The set-up reminder shown on every admin screen until the site is monitored.
 *
 * @package MetrixWire\APM
 */

declare(strict_types=1);

namespace MetrixWire\APM;

defined( 'ABSPATH' ) || exit;

/**
 * A banner across the top of wp-admin, for administrators of a site that has
 * not been set up yet. Starting is one click from the banner itself.
 *
 * It can be put off for a few days, per user: a banner that never goes away is
 * the kind of thing the WordPress.org guidelines rule out, and it is the first
 * thing people reach for the uninstall link over.
 */
final class Notice {

	private const SNOOZE_META = 'metrixwire_apm_snoozed_until';

	private const SNOOZE_DAYS = 3;

	private const ACTION = 'metrixwire_apm_snooze';

	private Connection $connection;

	public function __construct( Connection $connection ) {
		$this->connection = $connection;
	}

	public function register(): void {
		add_action( 'admin_enqueue_scripts', $this->enqueue( ... ) );
		add_action( 'admin_notices', $this->render( ... ) );
		add_action( 'admin_post_' . self::ACTION, $this->handle_snooze( ... ) );
	}

	private function should_show(): bool {
		if ( ! current_user_can( 'manage_options' ) || $this->connection->is_connected() || $this->connection->is_tracing() ) {
			return false;
		}

		// The setup screen is the banner, only bigger.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: which admin page this is.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( Admin::SLUG === $page ) {
			return false;
		}

		return (int) get_user_meta( get_current_user_id(), self::SNOOZE_META, true ) < time();
	}

	public function enqueue(): void {
		// The stylesheet normally loads only on our own screens; the banner is on all of them.
		if ( $this->should_show() ) {
			wp_enqueue_style( 'metrixwire-apm-admin', plugins_url( 'assets/admin.css', PLUGIN_FILE ), array(), VERSION );
		}
	}

	public function render(): void {
		if ( ! $this->should_show() ) {
			return;
		}

		$endpoint = $this->connection->endpoint();
		?>
		<div class="notice mw-banner">
			<div class="mw-banner__body">
				<p class="mw-banner__title"><?php esc_html_e( 'Monitor this site with MetrixWire', 'metrixwire-apm' ); ?></p>
				<p><?php esc_html_e( 'Find slow pages and database problems. One click, no signup.', 'metrixwire-apm' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mw-banner__form">
					<?php Actions::nonce_field(); ?>
					<input type="hidden" name="action" value="metrixwire_apm_connect">
					<input type="hidden" name="mode" value="create">
					<input type="hidden" name="consent" value="1">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Quick start monitoring', 'metrixwire-apm' ); ?></button>
					<a class="button button-secondary" href="<?php echo esc_url( Admin::url( 'dashboard', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'I have an account', 'metrixwire-apm' ); ?></a>
					<a class="mw-banner__later" href="<?php echo esc_url( Actions::action_url( self::ACTION ) ); ?>"><?php esc_html_e( 'Remind me later', 'metrixwire-apm' ); ?></a>
				</form>

				<p class="description">
					<?php
					printf(
						/* translators: 1: link to the terms of service, 2: link to the privacy policy. */
						esc_html__( 'Starting accepts the %1$s and %2$s.', 'metrixwire-apm' ),
						'<a href="' . esc_url( $endpoint . '/terms' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms', 'metrixwire-apm' ) . '</a>',
						'<a href="' . esc_url( $endpoint . '/privacy' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'metrixwire-apm' ) . '</a>'
					);
					?>
				</p>
			</div>
		</div>
		<?php
	}

	public function handle_snooze(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage MetrixWire.', 'metrixwire-apm' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'metrixwire_apm_action' );

		update_user_meta( get_current_user_id(), self::SNOOZE_META, time() + self::SNOOZE_DAYS * DAY_IN_SECONDS );

		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}
}
