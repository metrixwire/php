<?php
/**
 * One issue: what it is, why it was flagged, the evidence, its history, how to
 * fix it, and a sample trace.
 *
 * @package MetrixWire\APM
 *
 * @var \MetrixWire\APM\Connection     $connection Current pairing.
 * @var array<string, mixed>|\WP_Error $issue      GET /api/wp/issues/{id}.
 */

declare(strict_types=1);

namespace MetrixWire\APM;

defined( 'ABSPATH' ) || exit;

$metrixwire_apm_title  = __( 'Issue detail', 'metrixwire-apm' );
$metrixwire_apm_screen = 'issues';
$metrixwire_apm_intro  = '';

require __DIR__ . '/partials/header.php';

if ( View::maybe_error( $issue ) ) {
	echo '<p><a href="' . esc_url( Admin::url( 'issues' ) ) . '">' . esc_html__( '← Back to issues', 'metrixwire-apm' ) . '</a></p></div>';

	return;
}

$metrixwire_apm_trace       = isset( $issue['sampleTrace'] ) && is_array( $issue['sampleTrace'] ) ? $issue['sampleTrace'] : null;
$metrixwire_apm_spans       = isset( $issue['sampleSpans'] ) && is_array( $issue['sampleSpans'] ) ? $issue['sampleSpans'] : array();
$metrixwire_apm_detail      = isset( $issue['detail'] ) && is_array( $issue['detail'] ) ? $issue['detail'] : array();
$metrixwire_apm_occurrences = isset( $issue['occurrences'] ) && is_array( $issue['occurrences'] ) ? $issue['occurrences'] : array();
$metrixwire_apm_paths       = isset( $issue['paths'] ) && is_array( $issue['paths'] ) ? $issue['paths'] : array();
$metrixwire_apm_severity    = (string) ( $issue['severity'] ?? 'low' );
$metrixwire_apm_trace_meta  = null !== $metrixwire_apm_trace && isset( $metrixwire_apm_trace['meta'] ) && is_array( $metrixwire_apm_trace['meta'] ) ? $metrixwire_apm_trace['meta'] : array();

// Evidence: the detector's own measurements, only those it recorded.
$metrixwire_apm_facts = array();
$metrixwire_apm_d     = $metrixwire_apm_detail;
if ( isset( $metrixwire_apm_d['statusCode'] ) && is_numeric( $metrixwire_apm_d['statusCode'] ) ) {
	$metrixwire_apm_facts[ __( 'HTTP status', 'metrixwire-apm' ) ] = (string) (int) $metrixwire_apm_d['statusCode'];
}
if ( ! empty( $metrixwire_apm_d['exceptionType'] ) ) {
	$metrixwire_apm_facts[ __( 'Exception', 'metrixwire-apm' ) ] = (string) $metrixwire_apm_d['exceptionType'] . ( isset( $metrixwire_apm_d['message'] ) ? ': ' . (string) $metrixwire_apm_d['message'] : '' );
}
if ( ! empty( $metrixwire_apm_d['topFrame'] ) ) {
	$metrixwire_apm_facts[ __( 'Thrown at', 'metrixwire-apm' ) ] = (string) $metrixwire_apm_d['topFrame'];
}
if ( isset( $metrixwire_apm_d['durationMs'] ) && is_numeric( $metrixwire_apm_d['durationMs'] ) ) {
	/* translators: %s: request duration in milliseconds. */
	$metrixwire_apm_facts[ __( 'Duration', 'metrixwire-apm' ) ] = sprintf( __( '%s ms', 'metrixwire-apm' ), number_format_i18n( (float) $metrixwire_apm_d['durationMs'] ) );
}
if ( isset( $metrixwire_apm_d['spanCount'] ) && is_numeric( $metrixwire_apm_d['spanCount'] ) ) {
	$metrixwire_apm_facts[ __( 'Operations before failing', 'metrixwire-apm' ) ] = number_format_i18n( (int) $metrixwire_apm_d['spanCount'] );
}
if ( isset( $metrixwire_apm_d['count'] ) && is_numeric( $metrixwire_apm_d['count'] ) ) {
	$metrixwire_apm_facts[ __( 'Count in one request', 'metrixwire-apm' ) ] = number_format_i18n( (int) $metrixwire_apm_d['count'] );
}
if ( isset( $metrixwire_apm_d['rows'] ) && is_numeric( $metrixwire_apm_d['rows'] ) ) {
	$metrixwire_apm_facts[ __( 'Row count', 'metrixwire-apm' ) ] = number_format_i18n( (int) $metrixwire_apm_d['rows'] );
}
if ( isset( $metrixwire_apm_d['memoryMb'] ) && is_numeric( $metrixwire_apm_d['memoryMb'] ) ) {
	/* translators: %s: memory in megabytes. */
	$metrixwire_apm_facts[ __( 'Memory', 'metrixwire-apm' ) ] = sprintf( __( '%s MB', 'metrixwire-apm' ), number_format_i18n( (int) $metrixwire_apm_d['memoryMb'] ) );
}
if ( isset( $metrixwire_apm_d['responseBytes'] ) && is_numeric( $metrixwire_apm_d['responseBytes'] ) ) {
	$metrixwire_apm_facts[ __( 'Response size', 'metrixwire-apm' ) ] = size_format( (int) $metrixwire_apm_d['responseBytes'] );
}
if ( ! empty( $metrixwire_apm_d['path'] ) ) {
	$metrixwire_apm_facts[ __( 'Request path', 'metrixwire-apm' ) ] = (string) $metrixwire_apm_d['path'];
}
$metrixwire_apm_related = $metrixwire_apm_d['sampleQuery'] ?? $metrixwire_apm_d['query'] ?? $metrixwire_apm_d['url'] ?? null;
$metrixwire_apm_stack   = isset( $metrixwire_apm_d['stack'] ) && is_string( $metrixwire_apm_d['stack'] ) ? $metrixwire_apm_d['stack'] : '';

// Activity over the last 30 days, one column per UTC day, in the issue's severity colour.
$metrixwire_apm_daily = array();
if ( isset( $issue['history']['daily'] ) && is_array( $issue['history']['daily'] ) ) {
	foreach ( $issue['history']['daily'] as $metrixwire_apm_row ) {
		$metrixwire_apm_daily[ (string) ( $metrixwire_apm_row['day'] ?? '' ) ] = (int) ( $metrixwire_apm_row['count'] ?? 0 );
	}
}
$metrixwire_apm_days  = array();
$metrixwire_apm_total = 0;
for ( $metrixwire_apm_i = 29; $metrixwire_apm_i >= 0; $metrixwire_apm_i-- ) {
	$metrixwire_apm_date   = gmdate( 'Y-m-d', time() - ( $metrixwire_apm_i * DAY_IN_SECONDS ) );
	$metrixwire_apm_count  = $metrixwire_apm_daily[ $metrixwire_apm_date ] ?? 0;
	$metrixwire_apm_total += $metrixwire_apm_count;
	$metrixwire_apm_days[] = array(
		'date'                   => $metrixwire_apm_date,
		$metrixwire_apm_severity => $metrixwire_apm_count,
	);
}

// The waterfall is drawn relative to the slowest span, so one very slow query
// reads as a full bar and everything else is proportional to it.
$metrixwire_apm_slowest = 0.0;
foreach ( $metrixwire_apm_spans as $metrixwire_apm_span ) {
	$metrixwire_apm_slowest = max( $metrixwire_apm_slowest, (float) ( $metrixwire_apm_span['durationMs'] ?? 0 ) );
}
$metrixwire_apm_slowest = max( $metrixwire_apm_slowest, 0.001 );
?>

	<p><a href="<?php echo esc_url( Admin::url( 'issues' ) ); ?>">&larr; <?php esc_html_e( 'Back to issues', 'metrixwire-apm' ); ?></a></p>

	<div class="mw-card">
		<div class="mw-issue__head">
			<h2><?php echo esc_html( (string) ( $issue['title'] ?? '' ) ); ?></h2>
			<?php echo View::severity_badge( $metrixwire_apm_severity ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>

		<table class="mw-facts">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Route', 'metrixwire-apm' ); ?></th>
					<td><code><?php echo esc_html( (string) ( $issue['route'] ?? '' ) ); ?></code></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Detector', 'metrixwire-apm' ); ?></th>
					<td><?php echo esc_html( View::humanize( (string) ( $issue['type'] ?? '' ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Affected requests', 'metrixwire-apm' ); ?></th>
					<td><?php echo esc_html( number_format_i18n( (int) ( $issue['occurrenceCount'] ?? 0 ) ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'First seen', 'metrixwire-apm' ); ?></th>
					<td><?php echo esc_html( View::datetime( isset( $issue['firstSeenAt'] ) ? (string) $issue['firstSeenAt'] : null ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Last seen', 'metrixwire-apm' ); ?></th>
					<td><?php echo esc_html( View::datetime( isset( $issue['lastSeenAt'] ) ? (string) $issue['lastSeenAt'] : null ) ); ?></td>
				</tr>
			</tbody>
		</table>
	</div>

	<div class="mw-grid mw-grid--split">
		<div class="mw-card">
			<h2><?php esc_html_e( 'What is happening', 'metrixwire-apm' ); ?></h2>
			<p><?php echo esc_html( str_replace( '`', '', (string) ( $issue['description'] ?? '' ) ) ); ?></p>
			<?php if ( ! empty( $issue['rule'] ) ) : ?>
				<p class="description">
					<strong><?php esc_html_e( 'Why this was flagged:', 'metrixwire-apm' ); ?></strong>
					<?php echo esc_html( str_replace( '`', '', (string) $issue['rule'] ) ); ?>
				</p>
			<?php endif; ?>
		</div>
		<div class="mw-card mw-card--suggestion">
			<h2><?php esc_html_e( 'Suggested fix', 'metrixwire-apm' ); ?></h2>
			<p><?php echo esc_html( str_replace( '`', '', (string) ( $issue['suggestion'] ?? '' ) ) ); ?></p>
		</div>
	</div>

	<?php if ( ! empty( $metrixwire_apm_facts ) || null !== $metrixwire_apm_related || '' !== $metrixwire_apm_stack ) : ?>
		<div class="mw-card">
			<h2><?php esc_html_e( 'Evidence from the latest occurrence', 'metrixwire-apm' ); ?></h2>
			<?php if ( ! empty( $metrixwire_apm_facts ) ) : ?>
				<table class="mw-facts">
					<tbody>
						<?php foreach ( $metrixwire_apm_facts as $metrixwire_apm_label => $metrixwire_apm_value ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $metrixwire_apm_label ); ?></th>
								<td><code><?php echo esc_html( $metrixwire_apm_value ); ?></code></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php if ( null !== $metrixwire_apm_related ) : ?>
				<p><strong><?php esc_html_e( 'Related query or call', 'metrixwire-apm' ); ?></strong></p>
				<pre class="mw-code"><?php echo esc_html( (string) $metrixwire_apm_related ); ?></pre>
			<?php endif; ?>
			<?php if ( '' !== $metrixwire_apm_stack ) : ?>
				<p><strong><?php esc_html_e( 'Stack trace', 'metrixwire-apm' ); ?></strong></p>
				<pre class="mw-code"><?php echo esc_html( $metrixwire_apm_stack ); ?></pre>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="mw-card">
		<h2><?php esc_html_e( 'Activity in the last 30 days', 'metrixwire-apm' ); ?></h2>
		<p class="mw-muted">
			<?php
			printf(
				/* translators: %s: number of affected requests. */
				esc_html( _n( '%s affected request', '%s affected requests', $metrixwire_apm_total, 'metrixwire-apm' ) ),
				esc_html( number_format_i18n( $metrixwire_apm_total ) )
			);
			?>
		</p>
		<?php
		// Chart markup is built by View::day_chart() from numbers the API
		// returned; every interpolated value is escaped there.
		echo View::day_chart( $metrixwire_apm_days, __( 'Affected requests per day over the last 30 days', 'metrixwire-apm' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>

		<?php if ( ! empty( $metrixwire_apm_paths ) ) : ?>
			<p><strong><?php esc_html_e( 'Concrete paths seen', 'metrixwire-apm' ); ?></strong></p>
			<ul class="mw-list">
				<?php foreach ( $metrixwire_apm_paths as $metrixwire_apm_path ) : ?>
					<li><code><?php echo esc_html( (string) ( $metrixwire_apm_path['path'] ?? '' ) ); ?></code> &times;<?php echo esc_html( number_format_i18n( (int) ( $metrixwire_apm_path['count'] ?? 0 ) ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<?php if ( ! empty( $metrixwire_apm_occurrences ) ) : ?>
		<div class="mw-card">
			<h2><?php esc_html_e( 'Recent occurrences', 'metrixwire-apm' ); ?></h2>
			<table class="widefat striped mw-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'When', 'metrixwire-apm' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Request', 'metrixwire-apm' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'metrixwire-apm' ); ?></th>
						<th scope="col" class="mw-num"><?php esc_html_e( 'Duration', 'metrixwire-apm' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $metrixwire_apm_occurrences as $metrixwire_apm_occ ) : ?>
						<tr>
							<td><?php echo esc_html( View::datetime( isset( $metrixwire_apm_occ['seenAt'] ) ? (string) $metrixwire_apm_occ['seenAt'] : null ) ); ?></td>
							<td>
								<code><?php echo esc_html( (string) ( $metrixwire_apm_occ['path'] ?? $issue['route'] ?? '' ) ); ?></code>
								<?php if ( ! empty( $metrixwire_apm_occ['exception']['type'] ) ) : ?>
									<br /><span class="mw-muted"><?php echo esc_html( (string) $metrixwire_apm_occ['exception']['type'] . ': ' . (string) ( $metrixwire_apm_occ['exception']['message'] ?? '' ) ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( isset( $metrixwire_apm_occ['statusCode'] ) ? (string) (int) $metrixwire_apm_occ['statusCode'] : '—' ); ?></td>
							<td class="mw-num">
								<?php
								printf(
									/* translators: %s: request duration in milliseconds. */
									esc_html__( '%s ms', 'metrixwire-apm' ),
									esc_html( number_format_i18n( (int) ( $metrixwire_apm_occ['durationMs'] ?? 0 ) ) )
								);
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<?php if ( null !== $metrixwire_apm_trace ) : ?>
		<div class="mw-card">
			<h2><?php esc_html_e( 'Sample request', 'metrixwire-apm' ); ?></h2>
			<p class="mw-muted">
				<code><?php echo esc_html( (string) ( $metrixwire_apm_trace_meta['path'] ?? $metrixwire_apm_trace['route'] ?? '' ) ); ?></code>
				<span class="mw-strip__sep">·</span>
				<?php
				printf(
					/* translators: %s: request duration in milliseconds. */
					esc_html__( '%s ms', 'metrixwire-apm' ),
					esc_html( number_format_i18n( (int) ( $metrixwire_apm_trace['durationMs'] ?? 0 ) ) )
				);
				?>
				<?php if ( isset( $metrixwire_apm_trace_meta['statusCode'] ) ) : ?>
					<span class="mw-strip__sep">·</span>
					<?php
					printf(
						/* translators: %s: HTTP status code. */
						esc_html__( 'HTTP %s', 'metrixwire-apm' ),
						esc_html( (string) (int) $metrixwire_apm_trace_meta['statusCode'] )
					);
					?>
				<?php endif; ?>
				<span class="mw-strip__sep">·</span>
				<?php echo esc_html( View::datetime( isset( $metrixwire_apm_trace['startedAt'] ) ? (string) $metrixwire_apm_trace['startedAt'] : null ) ); ?>
			</p>

			<?php if ( empty( $metrixwire_apm_spans ) ) : ?>
				<p class="description">
					<?php esc_html_e( 'No database queries were captured for this trace.', 'metrixwire-apm' ); ?>
				</p>
			<?php else : ?>
				<ul class="mw-waterfall">
					<?php foreach ( $metrixwire_apm_spans as $metrixwire_apm_span ) : ?>
						<?php $metrixwire_apm_ms = (float) ( $metrixwire_apm_span['durationMs'] ?? 0 ); ?>
						<li>
							<span class="mw-waterfall__type"><?php echo esc_html( View::humanize( (string) ( $metrixwire_apm_span['type'] ?? '' ) ) ); ?></span>
							<span class="mw-waterfall__bar">
								<span class="mw-waterfall__fill" style="width:<?php echo esc_attr( (string) round( ( $metrixwire_apm_ms / $metrixwire_apm_slowest ) * 100, 2 ) ); ?>%"></span>
							</span>
							<span class="mw-waterfall__ms"><?php echo esc_html( number_format_i18n( $metrixwire_apm_ms, 1 ) ); ?> ms</span>
							<code class="mw-waterfall__desc"><?php echo esc_html( (string) ( $metrixwire_apm_span['description'] ?? '' ) ); ?></code>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
