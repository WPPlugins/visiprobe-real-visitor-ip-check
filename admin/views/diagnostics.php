<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/** @var string $tab      Current tab: diagnostics|settings. */
/** @var array  $headers  */
/** @var array  $verdict  */
/** @var array  $wf       */
/** @var array  $compare  */
/** @var array  $labels   */
/** @var string $report   */
/** @var array  $settings */
/** @var string $saved    '' | '1' | 'reset' */
/** @var bool   $can_save */
/** @var bool   $has_wf   Whether Wordfence is active. */
$vprb_class = 'vprb-state-' . strtolower( $verdict['state'] );
?>
<div class="wrap vprb-wrap">
	<h1><?php esc_html_e( 'Visiprobe', 'visiprobe-real-visitor-ip-check' ); ?></h1>

	<h2 class="nav-tab-wrapper">
		<a href="<?php echo esc_url( VPRB_Admin_Page::page_url( 'diagnostics' ) ); ?>" class="nav-tab<?php echo 'diagnostics' === $tab ? ' nav-tab-active' : ''; ?>"<?php echo 'diagnostics' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Diagnostics', 'visiprobe-real-visitor-ip-check' ); ?></a>
		<a href="<?php echo esc_url( VPRB_Admin_Page::page_url( 'settings' ) ); ?>" class="nav-tab<?php echo 'settings' === $tab ? ' nav-tab-active' : ''; ?>"<?php echo 'settings' === $tab ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Settings', 'visiprobe-real-visitor-ip-check' ); ?></a>
	</h2>

	<?php if ( '1' === $saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'visiprobe-real-visitor-ip-check' ); ?></p></div>
	<?php elseif ( 'reset' === $saved ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings restored to their defaults.', 'visiprobe-real-visitor-ip-check' ); ?></p></div>
	<?php endif; ?>

<?php if ( 'settings' === $tab ) : ?>

	<p class="vprb-intro"><?php esc_html_e( 'These options only affect this plugin\'s own screen and report. Nothing here changes how your site, Wordfence or your CDN behave.', 'visiprobe-real-visitor-ip-check' ); ?></p>
	<?php if ( is_multisite() ) : ?>
		<p class="description"><?php esc_html_e( 'On multisite these settings apply to the whole network and can only be changed by network administrators.', 'visiprobe-real-visitor-ip-check' ); ?></p>
	<?php endif; ?>

	<?php if ( ! $can_save ) : ?>
		<p class="description"><?php esc_html_e( 'Only network administrators can change these settings.', 'visiprobe-real-visitor-ip-check' ); ?></p>
	<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="vprb_save_settings" />
		<?php wp_nonce_field( 'vprb_save_settings', 'vprb_nonce' ); ?>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Support report', 'visiprobe-real-visitor-ip-check' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><span><?php esc_html_e( 'Support report', 'visiprobe-real-visitor-ip-check' ); ?></span></legend>
							<label for="vprb-mask-report">
								<input type="checkbox" id="vprb-mask-report" name="mask_report" value="1" <?php checked( 1, (int) $settings['mask_report'] ); ?> />
								<?php esc_html_e( 'Hide part of each IP address in the copied report', 'visiprobe-real-visitor-ip-check' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Recommended. Shows 203.0.x.x instead of the full address, so you can paste the report into a public support forum without exposing visitor or server IPs. Turn it off only if a support person asks for the full addresses.', 'visiprobe-real-visitor-ip-check' ); ?></p>
							<p class="description"><?php esc_html_e( 'Default: on.', 'visiprobe-real-visitor-ip-check' ); ?></p>
						</fieldset>
					</td>
				</tr>
			</tbody>
		</table>
		<p class="submit">
			<button type="submit" class="button button-primary" name="vprb_save" value="1"><?php esc_html_e( 'Save settings', 'visiprobe-real-visitor-ip-check' ); ?></button>
			<button type="submit" class="button" name="vprb_reset" value="1" data-vprb-confirm="<?php echo esc_attr__( 'Restore all settings of this plugin to their defaults?', 'visiprobe-real-visitor-ip-check' ); ?>"><?php esc_html_e( 'Restore defaults', 'visiprobe-real-visitor-ip-check' ); ?></button>
		</p>
	</form>
	<?php endif; ?>

	<?php
	/**
	 * Lets the optional Pro add-on (or anyone) add sections to the Settings tab.
	 *
	 * @param array $settings Current settings.
	 */
	do_action( 'vprb_after_settings', $settings );
	?>

<?php else : ?>

	<p class="vprb-intro"><?php esc_html_e( 'This page shows what PHP and your proxy or CDN told WordPress about THIS request (yours, as an administrator), then explains which IP setting fits.', 'visiprobe-real-visitor-ip-check' ); ?></p>

	<div class="vprb-verdict <?php echo esc_attr( $vprb_class ); ?>">
		<span class="vprb-badge"><?php echo esc_html( $verdict['state'] ); ?></span>
		<div>
			<h2><?php echo esc_html( $verdict['title'] ); ?></h2>
			<p><?php echo esc_html( $verdict['summary'] ); ?></p>
			<?php if ( $has_wf && '' !== $verdict['expected'] ) : ?>
				<p><strong><?php esc_html_e( 'Recommended "How does Wordfence get IPs" value:', 'visiprobe-real-visitor-ip-check' ); ?></strong>
					<?php echo esc_html( isset( $labels[ $verdict['expected'] ] ) ? $labels[ $verdict['expected'] ] : $verdict['expected'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $verdict['origin_note'] ) ) : ?>
				<p class="vprb-note"><?php esc_html_e( 'Direct-origin warning: if your origin server also accepts requests that do not come through your CDN, any proxy header can be forged by the sender. Lock the origin down to your CDN where you can (host firewall or authenticated origin pulls).', 'visiprobe-real-visitor-ip-check' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<h2><?php esc_html_e( 'What this request carried', 'visiprobe-real-visitor-ip-check' ); ?></h2>
	<div class="vprb-scroll">
		<table class="widefat striped vprb-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Source', 'visiprobe-real-visitor-ip-check' ); ?></th>
					<th><?php esc_html_e( 'Raw value', 'visiprobe-real-visitor-ip-check' ); ?></th>
					<th><?php esc_html_e( 'First valid IP', 'visiprobe-real-visitor-ip-check' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( VPRB_Headers::keys() as $vprb_key => $vprb_label ) : ?>
				<?php
				$vprb_value = isset( $headers[ $vprb_key ] ) ? $headers[ $vprb_key ] : '';
				$vprb_first = ( 'HTTP_CF_RAY' === $vprb_key ) ? '' : VPRB_Headers::first_ip( $vprb_value );
				?>
				<tr>
					<td><code><?php echo esc_html( $vprb_label ); ?></code></td>
					<td><?php echo '' === $vprb_value ? '<em>' . esc_html__( '(not set)', 'visiprobe-real-visitor-ip-check' ) . '</em>' : '<code>' . esc_html( $vprb_value ) . '</code>'; ?></td>
					<td><?php echo '' === $vprb_first ? '&mdash;' : '<code>' . esc_html( $vprb_first ) . '</code>'; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<p class="description">
		<?php
		printf(
			/* translators: 1: month of the bundled Cloudflare range snapshot, e.g. 2025-01. 2: Yes or No. */
			esc_html__( 'REMOTE_ADDR inside the bundled Cloudflare ranges (snapshot %1$s)? %2$s', 'visiprobe-real-visitor-ip-check' ),
			esc_html( VPRB_Ranges::SNAPSHOT_DATE ),
			$verdict['remote_is_cf'] ? esc_html__( 'Yes', 'visiprobe-real-visitor-ip-check' ) : esc_html__( 'No', 'visiprobe-real-visitor-ip-check' )
		);
		?>
		<?php esc_html_e( 'Cloudflare can add ranges over time. If the snapshot is out of date, a new Cloudflare IP could be mistaken for a real visitor IP, so treat a green verdict with care and re-check after Cloudflare announces range changes.', 'visiprobe-real-visitor-ip-check' ); ?>
	</p>

	<?php if ( $has_wf ) : ?>
		<h2><?php esc_html_e( 'Wordfence setting', 'visiprobe-real-visitor-ip-check' ); ?></h2>
		<p class="vprb-compare vprb-compare-<?php echo esc_attr( $compare['status'] ); ?>"><?php echo esc_html( $compare['message'] ); ?></p>
		<p class="description"><?php esc_html_e( 'This plugin only reads the setting. It never changes Wordfence or hides its notices.', 'visiprobe-real-visitor-ip-check' ); ?></p>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Copy a report for a support topic', 'visiprobe-real-visitor-ip-check' ); ?></h2>
	<p class="description">
		<?php
		echo (int) $settings['mask_report']
			? esc_html__( 'IP addresses are partly hidden in this report. You can change that on the Settings tab.', 'visiprobe-real-visitor-ip-check' )
			: esc_html__( 'Warning: this report contains full IP addresses. Turn masking back on in the Settings tab before pasting it publicly.', 'visiprobe-real-visitor-ip-check' );
		?>
	</p>
	<label for="vprb-report" class="screen-reader-text"><?php esc_html_e( 'Diagnostic report', 'visiprobe-real-visitor-ip-check' ); ?></label>
	<textarea id="vprb-report" class="large-text code" rows="12" readonly><?php echo esc_textarea( $report ); ?></textarea>
	<p>
		<button type="button" class="button button-primary" id="vprb-copy"><?php esc_html_e( 'Copy report', 'visiprobe-real-visitor-ip-check' ); ?></button>
		<span id="vprb-copy-status" class="vprb-copy-status" aria-live="polite"></span>
	</p>

	<?php
	/**
	 * Lets the optional Pro add-on (or anyone) add sections under the diagnostics.
	 *
	 * @param array $verdict Verdict result.
	 */
	do_action( 'vprb_after_diagnostics', $verdict );
	?>

<?php endif; ?>
</div>
