<?php
/**
 * Connect screen — the only thing an unconnected site can do.
 *
 * There is nothing to fill in. Someone who found this plugin in the WordPress
 * directory should not have to invent a password, or know what a MetrixWire is,
 * before their site is monitored: one button creates the account, the project
 * and the key. Anyone who already has an account signs in, or pastes a project's
 * API key, instead.
 *
 * @package MetrixWire\APM
 *
 * @var \MetrixWire\APM\Connection $connection Current pairing.
 */

declare(strict_types=1);

namespace MetrixWire\APM;

defined( 'ABSPATH' ) || exit;

// Set by Admin when MetrixWire rejected this site's credential — see below.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view state.
$metrixwire_apm_unlinked = ! empty( $unlinked ) || isset( $_GET['unlinked'] );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only view state: which panel to open.
$metrixwire_apm_chosen = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

if ( in_array( $metrixwire_apm_chosen, array( 'signin', 'create', 'key' ), true ) ) {
	$metrixwire_apm_mode = $metrixwire_apm_chosen;
} else {
	// Still remembering an account address means this site has been connected
	// before and only lost its credential — signing back in returns it to the
	// same project, where creating a second account would strand its history.
	$metrixwire_apm_mode = ( $metrixwire_apm_unlinked || '' !== $connection->account_email() ) ? 'signin' : 'create';
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: prefills the address a failed sign-in used.
$metrixwire_apm_email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';

if ( '' === $metrixwire_apm_email ) {
	// The address this site last connected with, so signing back in is one field.
	$metrixwire_apm_email = $connection->account_email();
}

$metrixwire_apm_endpoint = $connection->endpoint();
$metrixwire_apm_title    = __( 'Connect MetrixWire', 'metrixwire-apm' );
$metrixwire_apm_screen   = 'dashboard';
$metrixwire_apm_intro    = __( 'One click. Nothing to fill in.', 'metrixwire-apm' );

require __DIR__ . '/partials/header.php';
?>

	<?php if ( $metrixwire_apm_unlinked ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'This site was signed out.', 'metrixwire-apm' ); ?></strong>
				<?php esc_html_e( 'Sign in again to reopen its project. Tracing is unaffected.', 'metrixwire-apm' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="mw-setup">
		<div class="mw-setup__main">
			<?php if ( 'create' === $metrixwire_apm_mode ) : ?>
				<div class="mw-card mw-card--hero">
					<h2><?php esc_html_e( 'Monitor this site', 'metrixwire-apm' ); ?></h2>
					<p><?php esc_html_e( 'No email or password needed. Add them later if you want.', 'metrixwire-apm' ); ?></p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php Actions::nonce_field(); ?>
						<input type="hidden" name="action" value="metrixwire_apm_connect">
						<input type="hidden" name="mode" value="create">
						<input type="hidden" name="consent" value="1">

						<p class="mw-actions">
							<button type="submit" class="button button-primary button-hero">
								<?php esc_html_e( 'Quick start monitoring', 'metrixwire-apm' ); ?>
							</button>
						</p>

						<p class="description mw-consent">
							<?php
							printf(
								/* translators: 1: link to the terms of service, 2: link to the privacy policy. */
								esc_html__( 'Starting accepts the %1$s and %2$s.', 'metrixwire-apm' ),
								'<a href="' . esc_url( $metrixwire_apm_endpoint . '/terms' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms', 'metrixwire-apm' ) . '</a>',
								'<a href="' . esc_url( $metrixwire_apm_endpoint . '/privacy' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'metrixwire-apm' ) . '</a>'
							);
							?>
						</p>
					</form>
				</div>

				<?php
				// A card of its own, not a footnote: someone who already signed up on
				// the web and clicks the big button above ends up with a second,
				// separate account for this site.
				?>
				<div class="mw-card">
					<h2><?php esc_html_e( 'Already have an account?', 'metrixwire-apm' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Connect this site to it instead, so all your sites share one dashboard.', 'metrixwire-apm' ); ?></p>
					<p class="mw-actions">
						<a class="button button-secondary" href="<?php echo esc_url( Admin::url( 'dashboard', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'Sign in', 'metrixwire-apm' ); ?></a>
						<a class="button button-secondary" href="<?php echo esc_url( Admin::url( 'dashboard', array( 'mode' => 'key' ) ) ); ?>"><?php esc_html_e( 'Use an API key', 'metrixwire-apm' ); ?></a>
					</p>
				</div>
			<?php elseif ( 'key' === $metrixwire_apm_mode ) : ?>
				<div class="mw-card">
					<h2><?php esc_html_e( 'Use an API key', 'metrixwire-apm' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Paste the key of a project in your account. This site then reports to that project.', 'metrixwire-apm' ); ?></p>

					<form class="mw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php Actions::nonce_field(); ?>
						<input type="hidden" name="action" value="metrixwire_apm_connect">
						<input type="hidden" name="mode" value="key">

						<p class="mw-field">
							<label for="mw-api-key"><?php esc_html_e( 'API key', 'metrixwire-apm' ); ?></label>
							<input type="text" id="mw-api-key" name="api_key" class="regular-text code" required placeholder="mw_…" autocomplete="off" spellcheck="false">
							<span class="description"><?php esc_html_e( 'Account settings stay on metrixwire.com. To manage them here, sign in instead.', 'metrixwire-apm' ); ?></span>
						</p>

						<p class="mw-actions">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Connect', 'metrixwire-apm' ); ?></button>
						</p>
					</form>

					<p class="mw-alt">
						<a href="<?php echo esc_url( Admin::url( 'dashboard' ) ); ?>"><?php esc_html_e( '← Back', 'metrixwire-apm' ); ?></a>
					</p>
				</div>
			<?php else : ?>
				<div class="mw-card">
					<h2><?php esc_html_e( 'Sign in', 'metrixwire-apm' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Connects this site to your account. A site connected before gets its project back.', 'metrixwire-apm' ); ?></p>

					<form class="mw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php Actions::nonce_field(); ?>
						<input type="hidden" name="action" value="metrixwire_apm_connect">
						<input type="hidden" name="mode" value="signin">

						<p class="mw-field">
							<label for="mw-email"><?php esc_html_e( 'Email address', 'metrixwire-apm' ); ?></label>
							<input type="email" id="mw-email" name="email" class="regular-text" required
								value="<?php echo esc_attr( $metrixwire_apm_email ); ?>" autocomplete="email">
						</p>

						<p class="mw-field">
							<label for="mw-password"><?php esc_html_e( 'Password', 'metrixwire-apm' ); ?></label>
							<input type="password" id="mw-password" name="password" class="regular-text" required
								autocomplete="current-password">
							<span class="description"><?php esc_html_e( 'Never stored on this site.', 'metrixwire-apm' ); ?></span>
						</p>

						<p class="mw-actions">
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Sign in', 'metrixwire-apm' ); ?></button>
						</p>
					</form>

					<p class="mw-alt">
						<a href="<?php echo esc_url( Admin::url( 'dashboard' ) ); ?>"><?php esc_html_e( '← Back', 'metrixwire-apm' ); ?></a>
					</p>
				</div>
			<?php endif; ?>
		</div>

		<aside class="mw-setup__aside">
			<div class="mw-card">
				<h2><?php esc_html_e( 'What happens', 'metrixwire-apm' ); ?></h2>
				<ol class="mw-steps">
					<li><?php esc_html_e( 'A project and API key are created for this site.', 'metrixwire-apm' ); ?></li>
					<li><?php esc_html_e( 'Requests and database queries are traced from the next page view.', 'metrixwire-apm' ); ?></li>
					<li><?php esc_html_e( 'Issues appear here in wp-admin.', 'metrixwire-apm' ); ?></li>
				</ol>
			</div>

			<div class="mw-card">
				<h2><?php esc_html_e( 'What gets sent', 'metrixwire-apm' ); ?></h2>
				<p class="description">
					<?php
					printf(
						/* translators: %s: the MetrixWire endpoint this site will send to. */
						esc_html__( 'To %s: each request’s method, path, status and duration, plus the SQL text and duration of database queries. Also this site’s URL, title, and WordPress and plugin versions.', 'metrixwire-apm' ),
						esc_url( $metrixwire_apm_endpoint )
					);
					?>
				</p>
			</div>
		</aside>
	</div>
</div>
