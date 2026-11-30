<?php
/**
 * Account & plan — who owns this site's data, and how much of the plan it uses.
 *
 * @package MetrixWire\APM
 *
 * @var \MetrixWire\APM\Connection     $connection Current pairing.
 * @var array<string, mixed>|\WP_Error $status     GET /api/wp/status.
 */

declare(strict_types=1);

namespace MetrixWire\APM;

defined( 'ABSPATH' ) || exit;

$metrixwire_apm_title  = __( 'Account & plan', 'metrixwire-apm' );
$metrixwire_apm_screen = 'billing';
$metrixwire_apm_intro  = __( 'The account this site reports to.', 'metrixwire-apm' );

require __DIR__ . '/partials/header.php';

if ( View::maybe_error( $status ) ) {
	echo '</div>';

	return;
}

$metrixwire_apm_owner   = isset( $status['owner'] ) && is_array( $status['owner'] ) ? $status['owner'] : array();
$metrixwire_apm_plan    = isset( $status['plan'] ) && is_array( $status['plan'] ) ? $status['plan'] : array();
$metrixwire_apm_usage   = isset( $status['usage'] ) && is_array( $status['usage'] ) ? $status['usage'] : array();
$metrixwire_apm_traces  = (int) ( $metrixwire_apm_usage['totalTracesThisMonth'] ?? 0 );
$metrixwire_apm_quota   = isset( $metrixwire_apm_plan['maxTracesPerMonth'] ) ? (int) $metrixwire_apm_plan['maxTracesPerMonth'] : null;
$metrixwire_apm_price   = isset( $metrixwire_apm_plan['priceCents'] ) ? (int) $metrixwire_apm_plan['priceCents'] : null;
$metrixwire_apm_feature = isset( $metrixwire_apm_plan['features'] ) && is_array( $metrixwire_apm_plan['features'] ) ? $metrixwire_apm_plan['features'] : array();
$metrixwire_apm_provisional = ! empty( $metrixwire_apm_owner['isProvisional'] );
$metrixwire_apm_restricted  = $connection->is_restricted() || ! empty( $status['restricted'] );
?>

	<?php if ( $metrixwire_apm_restricted ) : ?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'Connected with an API key. Manage the account itself on metrixwire.com.', 'metrixwire-apm' ); ?></p>
		</div>
	<?php elseif ( $metrixwire_apm_provisional ) : ?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'No email yet.', 'metrixwire-apm' ); ?></strong>
				<?php esc_html_e( 'Monitoring works as is. Add an email and password to sign in on metrixwire.com.', 'metrixwire-apm' ); ?>
			</p>
		</div>
	<?php elseif ( isset( $metrixwire_apm_owner['emailVerified'] ) && ! $metrixwire_apm_owner['emailVerified'] ) : ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php esc_html_e( 'Email not verified.', 'metrixwire-apm' ); ?></strong>
				<?php esc_html_e( 'Follow the link in the email we sent.', 'metrixwire-apm' ); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="mw-grid mw-grid--split">
		<div class="mw-card">
			<?php if ( $metrixwire_apm_restricted ) : ?>
				<h2><?php esc_html_e( 'Account', 'metrixwire-apm' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Email, password and alert recipients are not available from this site.', 'metrixwire-apm' ); ?></p>
				<p class="mw-actions">
					<a class="button button-secondary" href="<?php echo esc_url( $connection->endpoint() . '/dash' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open MetrixWire ↗', 'metrixwire-apm' ); ?></a>
				</p>
			<?php else : ?>
			<h2><?php esc_html_e( 'Profile', 'metrixwire-apm' ); ?></h2>

			<form class="mw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php Actions::nonce_field(); ?>
				<input type="hidden" name="action" value="metrixwire_apm_profile">

				<p class="mw-field">
					<label for="mw-account-email"><?php esc_html_e( 'Email address', 'metrixwire-apm' ); ?></label>
					<input type="email" id="mw-account-email" name="email" class="regular-text" autocomplete="email"
						value="<?php echo esc_attr( (string) ( $metrixwire_apm_owner['email'] ?? '' ) ); ?>"
						placeholder="<?php esc_attr_e( 'you@example.com', 'metrixwire-apm' ); ?>">
					<span class="description">
						<?php
						echo $metrixwire_apm_provisional
							? esc_html__( 'Not set. We’ll send a verification link.', 'metrixwire-apm' )
							: esc_html__( 'A change is verified by email.', 'metrixwire-apm' );
						?>
					</span>
				</p>

				<p class="mw-field">
					<label for="mw-account-password"><?php esc_html_e( 'Password', 'metrixwire-apm' ); ?></label>
					<input type="password" id="mw-account-password" name="password" class="regular-text"
						autocomplete="new-password" minlength="8"
						placeholder="<?php esc_attr_e( 'Leave empty to keep it', 'metrixwire-apm' ); ?>">
					<span class="description"><?php esc_html_e( 'At least 8 characters.', 'metrixwire-apm' ); ?></span>
				</p>

				<p class="mw-actions">
					<button type="submit" class="button button-primary">
						<?php
						echo $metrixwire_apm_provisional
							? esc_html__( 'Save', 'metrixwire-apm' )
							: esc_html__( 'Save', 'metrixwire-apm' );
						?>
					</button>
				</p>
			</form>

			<table class="mw-facts">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Verified', 'metrixwire-apm' ); ?></th>
						<td>
							<?php if ( ! empty( $metrixwire_apm_owner['emailVerified'] ) ) : ?>
								<span class="mw-ok"><?php esc_html_e( 'Yes', 'metrixwire-apm' ); ?></span>
							<?php elseif ( $metrixwire_apm_provisional ) : ?>
								<span class="mw-muted"><?php esc_html_e( 'No email set', 'metrixwire-apm' ); ?></span>
							<?php else : ?>
								<span class="mw-warn"><?php esc_html_e( 'Not yet', 'metrixwire-apm' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Projects', 'metrixwire-apm' ); ?></th>
						<td><?php echo esc_html( number_format_i18n( (int) ( $metrixwire_apm_usage['totalProjects'] ?? 0 ) ) ); ?></td>
					</tr>
				</tbody>
			</table>

			<p class="description">
				<?php esc_html_e( 'Anyone who administers this site can open this account.', 'metrixwire-apm' ); ?>
			</p>
			<?php endif; ?>
		</div>

		<div class="mw-card">
			<h2>
				<?php echo esc_html( (string) ( $metrixwire_apm_plan['name'] ?? __( 'Plan', 'metrixwire-apm' ) ) ); ?>
				<?php if ( null !== $metrixwire_apm_price ) : ?>
					<span class="mw-plan__price">
						<?php
						echo 0 === $metrixwire_apm_price
							? esc_html__( 'Free', 'metrixwire-apm' )
							: esc_html(
								sprintf(
									/* translators: 1: currency code, 2: monthly price. */
									__( '%1$s %2$s / month', 'metrixwire-apm' ),
									strtoupper( (string) ( $metrixwire_apm_plan['currency'] ?? 'usd' ) ),
									number_format_i18n( $metrixwire_apm_price / 100, 2 )
								)
							);
						?>
					</span>
				<?php endif; ?>
			</h2>

			<?php if ( null !== $metrixwire_apm_quota && $metrixwire_apm_quota > 0 ) : ?>
				<p class="mw-meter__label">
					<?php
					printf(
						/* translators: 1: traces used this month, 2: monthly trace allowance. */
						esc_html__( '%1$s of %2$s traces this month', 'metrixwire-apm' ),
						esc_html( number_format_i18n( $metrixwire_apm_traces ) ),
						esc_html( number_format_i18n( $metrixwire_apm_quota ) )
					);
					?>
				</p>
				<?php echo View::meter( $metrixwire_apm_traces, $metrixwire_apm_quota ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<p class="mw-meter__label">
					<?php
					printf(
						/* translators: %s: number of traces recorded this month. */
						esc_html__( '%s traces this month. No limit.', 'metrixwire-apm' ),
						esc_html( number_format_i18n( $metrixwire_apm_traces ) )
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $metrixwire_apm_feature ) ) : ?>
				<ul class="mw-list mw-list--check">
					<?php foreach ( $metrixwire_apm_feature as $metrixwire_apm_line ) : ?>
						<li><?php echo esc_html( (string) $metrixwire_apm_line ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( ! $metrixwire_apm_restricted ) : ?>
				<p class="mw-actions">
					<a class="button button-primary" href="<?php echo esc_url( Actions::action_url( 'metrixwire_apm_sso', array( 'destination' => 'billing' ) ) ); ?>">
						<?php esc_html_e( 'Plan & billing ↗', 'metrixwire-apm' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $metrixwire_apm_provisional ) : ?>
		<div class="mw-card">
			<h2><?php esc_html_e( 'Move to an existing account', 'metrixwire-apm' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Running several sites? Keep them all in one account.', 'metrixwire-apm' ); ?></p>

			<form class="mw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php Actions::nonce_field(); ?>
				<input type="hidden" name="action" value="metrixwire_apm_connect">
				<input type="hidden" name="mode" value="signin">
				<p class="mw-field">
					<label for="mw-move-email"><?php esc_html_e( 'Email address', 'metrixwire-apm' ); ?></label>
					<input type="email" id="mw-move-email" name="email" class="regular-text" required autocomplete="email">
				</p>
				<p class="mw-field">
					<label for="mw-move-password"><?php esc_html_e( 'Password', 'metrixwire-apm' ); ?></label>
					<input type="password" id="mw-move-password" name="password" class="regular-text" required autocomplete="current-password">
					<span class="description"><?php esc_html_e( 'This site’s data moves with it.', 'metrixwire-apm' ); ?></span>
				</p>
				<p class="mw-actions"><button type="submit" class="button button-secondary"><?php esc_html_e( 'Move with password', 'metrixwire-apm' ); ?></button></p>
			</form>

			<form class="mw-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php Actions::nonce_field(); ?>
				<input type="hidden" name="action" value="metrixwire_apm_connect">
				<input type="hidden" name="mode" value="key">
				<p class="mw-field">
					<label for="mw-move-key"><?php esc_html_e( 'Or an API key', 'metrixwire-apm' ); ?></label>
					<input type="text" id="mw-move-key" name="api_key" class="regular-text code" required placeholder="mw_…" autocomplete="off" spellcheck="false">
					<span class="description"><?php esc_html_e( 'Reports to that project instead. What was collected so far is discarded.', 'metrixwire-apm' ); ?></span>
				</p>
				<p class="mw-actions"><button type="submit" class="button button-secondary"><?php esc_html_e( 'Use API key', 'metrixwire-apm' ); ?></button></p>
			</form>
		</div>
	<?php endif; ?>

	<div class="mw-card mw-card--danger">
		<h2><?php esc_html_e( 'Sign out', 'metrixwire-apm' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Stops tracing and removes this site’s credentials. Your project and history are kept.', 'metrixwire-apm' ); ?>
		</p>
		<?php if ( $metrixwire_apm_provisional ) : ?>
			<p class="description mw-warn">
				<?php esc_html_e( 'No email is set. Set one first, or you can only get back in from this site.', 'metrixwire-apm' ); ?>
			</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
			onsubmit="return window.confirm( '<?php echo esc_js( __( 'Sign this site out of MetrixWire?', 'metrixwire-apm' ) ); ?>' );">
			<?php Actions::nonce_field(); ?>
			<input type="hidden" name="action" value="metrixwire_apm_disconnect">
			<button type="submit" class="button button-secondary mw-danger"><?php esc_html_e( 'Sign out this site', 'metrixwire-apm' ); ?></button>
		</form>
	</div>
</div>
