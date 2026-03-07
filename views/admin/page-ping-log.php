<?php
/**
 * Google News Sitemap — Ping Log Tab
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

use GNS\Ping_Log;
use GNS\Admin\Ping_Log_Admin;

$filters = Ping_Log_Admin::current_filters();
$result  = Ping_Log::query( $filters );
$summary = Ping_Log::summary();
$rows    = $result['rows'];
$total   = $result['total'];
$pages   = $result['pages'];
$page    = $result['page'];

$base_url = admin_url( 'options-general.php?page=gns_news&tab=ping-log' );

$service_options = array(
	''         => __( 'All services', 'google-news-sitemap' ),
	'google'   => __( 'Google', 'google-news-sitemap' ),
	'indexnow' => __( 'IndexNow', 'google-news-sitemap' ),
);

$trigger_options = array(
	''       => __( 'All triggers', 'google-news-sitemap' ),
	'auto'   => __( 'Automatic', 'google-news-sitemap' ),
	'manual' => __( 'Manual', 'google-news-sitemap' ),
);

$success_options = array(
	''  => __( 'All results', 'google-news-sitemap' ),
	'1' => __( 'Success', 'google-news-sitemap' ),
	'0' => __( 'Failed', 'google-news-sitemap' ),
);
?>

<!-- Summary stats -->
<div class="gns-log-stats">
	<div class="gns-log-stat">
		<span class="gns-log-stat__value"><?php echo esc_html( number_format_i18n( $summary['total'] ) ); ?></span>
		<span class="gns-log-stat__label"><?php esc_html_e( 'Total pings', 'google-news-sitemap' ); ?></span>
	</div>
	<div class="gns-log-stat">
		<span class="gns-log-stat__value gns-log-stat__value--google"><?php echo esc_html( number_format_i18n( $summary['google_total'] ) ); ?></span>
		<span class="gns-log-stat__label"><?php esc_html_e( 'Google pings', 'google-news-sitemap' ); ?></span>
	</div>
	<div class="gns-log-stat">
		<span class="gns-log-stat__value gns-log-stat__value--indexnow"><?php echo esc_html( number_format_i18n( $summary['indexnow_total'] ) ); ?></span>
		<span class="gns-log-stat__label"><?php esc_html_e( 'IndexNow pings', 'google-news-sitemap' ); ?></span>
	</div>
	<div class="gns-log-stat">
		<span class="gns-log-stat__value gns-log-stat__value--success"><?php echo esc_html( number_format_i18n( $summary['google_success'] + $summary['indexnow_success'] ) ); ?></span>
		<span class="gns-log-stat__label"><?php esc_html_e( 'Successful', 'google-news-sitemap' ); ?></span>
	</div>
	<div class="gns-log-stat">
		<span class="gns-log-stat__value gns-log-stat__value--fail"><?php echo esc_html( number_format_i18n( $summary['google_fail'] + $summary['indexnow_fail'] ) ); ?></span>
		<span class="gns-log-stat__label"><?php esc_html_e( 'Failed', 'google-news-sitemap' ); ?></span>
	</div>
</div>

<div class="gns-card">
	<div class="gns-card__header">
		<h2 class="gns-card__title"><?php esc_html_e( 'Ping Log', 'google-news-sitemap' ); ?></h2>
		<p class="gns-card__desc">
			<?php
			printf(
				/* translators: %d: retention days */
				esc_html__( 'All outbound pings for the last %d days.', 'google-news-sitemap' ),
				(int) apply_filters( 'gns_ping_log_retention_days', \GNS\Ping_Log::DEFAULT_RETENTION_DAYS )
			);
			?>
		</p>
	</div>
	<div class="gns-card__body">

		<!-- Filters -->
		<form class="gns-log-filters" method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
			<input type="hidden" name="page" value="gns_news">
			<input type="hidden" name="tab"  value="ping-log">

			<select name="gns_service" class="gns-log-filter-select">
				<?php foreach ( $service_options as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $filters['service'], $val ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<select name="gns_trigger" class="gns-log-filter-select">
				<?php foreach ( $trigger_options as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $filters['triggered_by'], $val ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<select name="gns_success" class="gns-log-filter-select">
				<?php foreach ( $success_options as $val => $label ) : ?>
					<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $filters['success'], $val ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<?php submit_button( __( 'Filter', 'google-news-sitemap' ), 'secondary', '', false ); ?>

			<?php if ( $filters['service'] || $filters['triggered_by'] || $filters['success'] ) : ?>
				<a href="<?php echo esc_url( $base_url ); ?>" class="button">
					<?php esc_html_e( 'Reset', 'google-news-sitemap' ); ?>
				</a>
			<?php endif; ?>

			<button type="button" id="gns-clear-log" class="button gns-log-clear-btn" data-nonce="<?php echo esc_attr( wp_create_nonce( 'gns_clear_ping_log' ) ); ?>">
				<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				<?php esc_html_e( 'Clear log', 'google-news-sitemap' ); ?>
			</button>
		</form>

		<!-- Table -->
		<?php if ( empty( $rows ) ) : ?>
			<p class="gns-log-empty">
				<?php esc_html_e( 'No ping log entries found.', 'google-news-sitemap' ); ?>
			</p>
		<?php else : ?>

			<div class="gns-log-table-wrap">
				<table class="gns-log-table widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Post', 'google-news-sitemap' ); ?></th>
							<th><?php esc_html_e( 'Service', 'google-news-sitemap' ); ?></th>
							<th><?php esc_html_e( 'HTTP', 'google-news-sitemap' ); ?></th>
							<th><?php esc_html_e( 'Result', 'google-news-sitemap' ); ?></th>
							<th><?php esc_html_e( 'Trigger', 'google-news-sitemap' ); ?></th>
							<th><?php esc_html_e( 'Time (UTC)', 'google-news-sitemap' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td class="gns-log-col-post">
									<?php if ( ! empty( $row['post_url'] ) ) : ?>
										<a href="<?php echo esc_url( $row['post_url'] ); ?>" target="_blank" rel="noopener noreferrer">
											<?php echo esc_html( $row['post_title'] ?: __( '(no title)', 'google-news-sitemap' ) ); ?>
										</a>
									<?php else : ?>
										<?php echo esc_html( $row['post_title'] ?: '—' ); ?>
									<?php endif; ?>
								</td>
								<td>
									<span class="gns-log-badge gns-log-badge--<?php echo esc_attr( $row['service'] ); ?>">
										<?php echo 'google' === $row['service'] ? esc_html__( 'Google', 'google-news-sitemap' ) : esc_html__( 'IndexNow', 'google-news-sitemap' ); ?>
									</span>
								</td>
								<td class="gns-log-col-code">
									<code><?php echo esc_html( $row['http_code'] ?: '—' ); ?></code>
								</td>
								<td>
									<?php if ( (int) $row['success'] ) : ?>
										<span class="gns-log-result gns-log-result--success">
											<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
											<?php esc_html_e( 'Success', 'google-news-sitemap' ); ?>
										</span>
									<?php else : ?>
										<span class="gns-log-result gns-log-result--fail">
											<span class="dashicons dashicons-dismiss" aria-hidden="true"></span>
											<?php esc_html_e( 'Failed', 'google-news-sitemap' ); ?>
										</span>
									<?php endif; ?>
								</td>
								<td>
									<span class="gns-log-trigger gns-log-trigger--<?php echo esc_attr( $row['triggered_by'] ); ?>">
										<?php echo 'manual' === $row['triggered_by']
											? esc_html__( 'Manual', 'google-news-sitemap' )
											: esc_html__( 'Auto', 'google-news-sitemap' ); ?>
									</span>
								</td>
								<td class="gns-log-col-time">
									<time datetime="<?php echo esc_attr( $row['pinged_at'] ); ?>">
										<?php echo esc_html( date_i18n( 'Y-m-d H:i:s', strtotime( $row['pinged_at'] ) ) ); ?>
									</time>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<!-- Pagination -->
			<?php if ( $pages > 1 ) : ?>
				<div class="gns-log-pagination">
					<?php
					$pagination_args = array(
						'base'    => add_query_arg( 'paged', '%#%', $base_url ),
						'format'  => '',
						'current' => $page,
						'total'   => $pages,
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
					);

					// Carry filter params through pagination.
					foreach ( array( 'gns_service', 'gns_trigger', 'gns_success' ) as $param ) {
						$val = isset( $_GET[ $param ] ) ? sanitize_key( $_GET[ $param ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
						if ( $val ) {
							$pagination_args['base'] = add_query_arg( $param, $val, $pagination_args['base'] );
						}
					}

					echo wp_kses_post( paginate_links( $pagination_args ) );
					?>
					<span class="gns-log-pagination__info">
						<?php
						printf(
							/* translators: %1$d: total entries */
							esc_html( _n( '%1$d entry', '%1$d entries', $total, 'google-news-sitemap' ) ),
							(int) $total
						);
						?>
					</span>
				</div>
			<?php endif; ?>

		<?php endif; ?>

	</div><!-- .gns-card__body -->
</div><!-- .gns-card -->
