<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
				<!-- Tools Section -->
				<div class="wpavatar-section" id="wpavatar-section-tools" style="<?php echo $active_tab !== 'tools' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '工具', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '网络管理工具和操作。', 'wpavatar' ); ?></p>

					<div class="wpavatar-card tools-card">
						<h3><?php esc_html_e( '从站点导入设置', 'wpavatar' ); ?></h3>
						<p><?php esc_html_e( '将网络中的任意站点的WPAvatar设置导入为网络默认设置。', 'wpavatar' ); ?></p>

						<form method="post" action="edit.php?action=wpavatar_import_site_settings" id="wpavatar-import-site-form">
							<?php wp_nonce_field( 'wpavatar_import_site_settings' ); ?>

							<select name="import_blog_id" class="wpavatar-select">
								<?php
								$sites = get_sites( array( 'number' => 100 ) );
								foreach ( $sites as $site ) {
									switch_to_blog( (int) $site->blog_id );
									$blog_name = get_bloginfo( 'name' );
									restore_current_blog();

									echo '<option value="' . esc_attr( $site->blog_id ) . '">' .
										esc_html( $blog_name ) . ' (' . esc_html( $site->domain . $site->path ) . ')</option>';
								}
								?>
							</select>

							<div class="wpavatar-submit-wrapper" style="padding-top:10px; border-top:none;">
								<button type="submit" class="button button-primary" id="import-site-settings"><?php esc_html_e( '导入设置', 'wpavatar' ); ?></button>
							</div>
						</form>
					</div>

					<div class="wpavatar-card tools-card">
						<h3><?php esc_html_e( '批量操作', 'wpavatar' ); ?></h3>
						<p><?php esc_html_e( '对网络中的所有站点进行批量操作。', 'wpavatar' ); ?></p>

						<form method="post" action="edit.php?action=wpavatar_apply_to_all_sites" id="wpavatar-bulk-action-form">
							<?php wp_nonce_field( 'wpavatar_apply_to_all_sites' ); ?>

							<p><strong><?php esc_html_e( '将当前网络设置应用到所有站点', 'wpavatar' ); ?></strong></p>
							<p class="description"><?php esc_html_e( '这将覆盖每个站点的现有设置，使其与网络设置保持一致。', 'wpavatar' ); ?></p>

							<div class="wpavatar-submit-wrapper" style="padding-top:10px; border-top:none;">
								<button type="submit" class="button button-primary" id="apply-to-all-sites"><?php esc_html_e( '应用到所有站点', 'wpavatar' ); ?></button>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>

		<style>
		.network-control-options {
			display: flex;
			flex-wrap: wrap;
			gap: 20px;
			margin-bottom: 15px;
		}
		.option-group {
			flex: 1;
			min-width: 200px;
			background: #f9f9f9;
			padding: 30px;
			border-radius: 5px;
		}
		.option-group h4 {
			margin-top: 0;
			margin-bottom: 10px;
			padding-bottom: 5px;
			border-bottom: 1px solid #eee;
		}
		.wpavatar-checkbox {
			display: flex;
			align-items: center;
			margin-bottom: 8px;
		}
		.wpavatar-checkbox-label {
			margin-left: 8px;
		}
		.tools-card {
			margin-bottom: 20px;
		}
		@media (max-width: 782px) {
			.network-control-options {
				flex-direction: column;
			}
		}
		</style>
		<script>
		jQuery(document).ready(function($) {
			// Select/deselect all network controlled options
			$('#select-all-options').on('click', function() {
				$('input[name="wpavatar_network_controlled_options[]"]').prop('checked', true);
			});

			$('#deselect-all-options').on('click', function() {
				$('input[name="wpavatar_network_controlled_options[]"]').prop('checked', false);
			});

			$('#reset-default-options').on('click', function() {
				if (confirm(wpavatar_l10n.confirm_reset)) {
					var defaultOptions = ['wpavatar_enable_cravatar', 'wpavatar_cdn_type', 'wpavatar_cravatar_route', 'wpavatar_third_party_mirror', 'wpavatar_custom_cdn'];

					$('input[name="wpavatar_network_controlled_options[]"]').each(function() {
						$(this).prop('checked', defaultOptions.indexOf($(this).val()) !== -1);
					});
				}
			});

			// Network cache management
			$('#check-all-cache').on('click', function() {
				var $button = $(this);
				var $stats = $('#cache-stats');

				$button.prop('disabled', true).text(wpavatar_l10n.checking);
				$stats.html('<p>' + wpavatar_l10n.checking_status + '</p>');

				$.ajax({
					type: 'POST',
					url: wpavatar.ajaxurl,
					data: {
						action: 'wpavatar_check_all_cache',
						nonce: wpavatar.nonce
					},
					success: function(response) {
						if (response.success) {
							$stats.html(response.data);
						} else {
							$stats.html('<div class="error"><p>' + (response.data || wpavatar_l10n.check_failed) + '</p></div>');
						}
					},
					error: function() {
						$stats.html('<div class="error"><p>' + wpavatar_l10n.request_failed + '</p></div>');
					},
					complete: function() {
						$button.prop('disabled', false).text('<?php echo esc_js( __( '检查所有站点缓存', 'wpavatar' ) ); ?>');
					}
				});
			});

			$('#purge-all-cache').on('click', function() {
				var $button = $(this);
				var $stats = $('#cache-stats');
				var $status = $('#wpavatar-status');

				if (!confirm(wpavatar_l10n.confirm_purge)) {
					return;
				}

				$button.prop('disabled', true).text(wpavatar_l10n.purging);
				$stats.html('<p>' + wpavatar_l10n.purging_cache + '</p>');

				$.ajax({
					type: 'POST',
					url: wpavatar.ajaxurl,
					data: {
						action: 'wpavatar_purge_all_cache',
						nonce: wpavatar.nonce
					},
					success: function(response) {
						if (response.success) {
							$status.removeClass('notice-error')
									.addClass('notice-success')
									.text(response.data)
									.show()
									.delay(3000)
									.fadeOut();

							setTimeout(function() {
								$('#check-all-cache').trigger('click');
							}, 1000);
						} else {
							$status.removeClass('notice-success')
									.addClass('notice-error')
									.text(response.data || wpavatar_l10n.purge_failed)
									.show();
						}
					},
					error: function() {
						$status.removeClass('notice-success')
								.addClass('notice-error')
								.text(wpavatar_l10n.request_failed)
								.show();
					},
					complete: function() {
						$button.prop('disabled', false).text('<?php echo esc_js( __( '清空所有站点缓存', 'wpavatar' ) ); ?>');
					}
				});
			});

			// Import site settings confirmation
			$('#import-site-settings').on('click', function(e) {
				if (!confirm(wpavatar_l10n.confirm_import)) {
					e.preventDefault();
					return false;
				}
				return true;
			});

			// Apply to all sites confirmation
			$('#apply-to-all-sites').on('click', function(e) {
				if (!confirm('<?php echo esc_js( __( '确定要将网络设置应用到所有站点吗？此操作将覆盖每个站点的现有设置。', 'wpavatar' ) ); ?>')) {
					e.preventDefault();
					return false;
				}
				return true;
			});

			// Check cache stats on load if on cache tab
			if ($('#wpavatar-section-cache').is(':visible')) {
				setTimeout(function() {
					$('#check-all-cache').trigger('click');
				}, 300);
			}
		});
		</script>
