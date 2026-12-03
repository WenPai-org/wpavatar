<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
			<div class="wpavatar-section" id="wpavatar-section-shortcodes" style="<?php echo $active_tab !== 'shortcodes' ? 'display: none;' : ''; ?>">
				<h2><?php esc_html_e( '简码设置', 'wpavatar' ); ?></h2>
				<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像简码的默认参数和预览效果。', 'wpavatar' ); ?></p>

				<?php if ( is_multisite() && $network_enabled ) : ?>
				<div class="wpavatar-network-notice">
					<p>
						<?php if ( in_array( 'wpavatar_shortcode_size', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '默认头像大小', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_shortcode_class', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '默认CSS类名', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_shortcode_shape', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '默认头像形状', 'wpavatar' ); ?><br>
						<?php endif; ?>

						<?php if ( array_intersect( array( 'wpavatar_shortcode_size', 'wpavatar_shortcode_class', 'wpavatar_shortcode_shape' ), $network_controlled_options ) ) : ?>
							<em><?php esc_html_e( '以上选项由网络管理员控制，您的更改将不会生效。', 'wpavatar' ); ?></em>
						<?php endif; ?>
					</p>
				</div>
				<?php endif; ?>

				<div class="wpavatar-preview-container">
					<h3><?php esc_html_e( '头像预览', 'wpavatar' ); ?></h3>
					<div class="wpavatar-preview-wrapper">
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '方形', 'wpavatar' ); ?></h4>
							<?php echo wp_kses_post( \WPAvatar\Shortcode::generate_preview( get_current_user_id(), 'square', 80 ) ); ?>
						</div>
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '圆角', 'wpavatar' ); ?></h4>
							<?php echo wp_kses_post( \WPAvatar\Shortcode::generate_preview( get_current_user_id(), 'rounded', 80 ) ); ?>
						</div>
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '圆形', 'wpavatar' ); ?></h4>
							<?php echo wp_kses_post( \WPAvatar\Shortcode::generate_preview( get_current_user_id(), 'circle', 80 ) ); ?>
						</div>
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '方形', 'wpavatar' ); ?></h4>
							<img src="<?php echo esc_url( WPAVATAR_PLUGIN_URL ); ?>assets/images/wapuu-china.png" width="80" height="80" class="avatar-square">
						</div>
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '圆角', 'wpavatar' ); ?></h4>
							<img src="<?php echo esc_url( WPAVATAR_PLUGIN_URL ); ?>assets/images/wapuu-china.png" width="80" height="80" class="avatar-rounded" style="border-radius:8px">
						</div>
						<div class="wpavatar-preview-item">
							<h4><?php esc_html_e( '圆形', 'wpavatar' ); ?></h4>
							<img src="<?php echo esc_url( WPAVATAR_PLUGIN_URL ); ?>assets/images/wapuu-china.png" width="80" height="80" class="avatar-circle" style="border-radius:50%">
						</div>
					</div>
					<p class="description"><?php esc_html_e( '预览使用当前登录账户的头像和示例图片', 'wpavatar' ); ?></p>
				</div>

				<form method="post" action="options.php" id="wpavatar-shortcodes-form">
					<?php
					settings_fields( 'wpavatar_shortcodes' );

					// Get option values using wpavatar_get_option instead of get_option
					$shortcode_size  = wpavatar_get_option( 'wpavatar_shortcode_size', 96 );
					$shortcode_class = wpavatar_get_option( 'wpavatar_shortcode_class', 'wpavatar' );
					$shortcode_shape = wpavatar_get_option( 'wpavatar_shortcode_shape', 'square' );

					// Determine if fields should be disabled in multisite
					$disabled_shortcode_size  = ( is_multisite() && $network_enabled && in_array( 'wpavatar_shortcode_size', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_shortcode_class = ( is_multisite() && $network_enabled && in_array( 'wpavatar_shortcode_class', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_shortcode_shape = ( is_multisite() && $network_enabled && in_array( 'wpavatar_shortcode_shape', $network_controlled_options, true ) ) ? 'disabled' : '';
					?>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( '默认头像大小', 'wpavatar' ); ?></th>
							<td>
								<input type="number" name="wpavatar_shortcode_size" value="<?php echo esc_attr( $shortcode_size ); ?>" min="16" max="512" class="small-text wpavatar-input" <?php echo esc_attr( $disabled_shortcode_size ); ?>>
								<p class="description"><?php esc_html_e( '简码默认头像大小（像素）', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '默认CSS类名', 'wpavatar' ); ?></th>
							<td>
								<input type="text" name="wpavatar_shortcode_class" value="<?php echo esc_attr( $shortcode_class ); ?>" class="regular-text wpavatar-input" <?php echo esc_attr( $disabled_shortcode_class ); ?>>
								<p class="description"><?php esc_html_e( '简码生成的头像默认CSS类', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '默认头像形状', 'wpavatar' ); ?></th>
							<td>
								<select name="wpavatar_shortcode_shape" class="wpavatar-select" <?php echo esc_attr( $disabled_shortcode_shape ); ?>>
									<option value="square" <?php selected( $shortcode_shape, 'square' ); ?>><?php esc_html_e( '方形', 'wpavatar' ); ?></option>
									<option value="rounded" <?php selected( $shortcode_shape, 'rounded' ); ?>><?php esc_html_e( '圆角方形', 'wpavatar' ); ?></option>
									<option value="circle" <?php selected( $shortcode_shape, 'circle' ); ?>><?php esc_html_e( '圆形', 'wpavatar' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( '简码生成的头像默认形状', 'wpavatar' ); ?></p>
							</td>
						</tr>
					</table>

					<div class="wpavatar-submit-wrapper">
						<?php wp_nonce_field( 'wpavatar_shortcodes_nonce', 'wpavatar_shortcodes_nonce' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
					</div>

					<div class="wpavatar-card shortcode-docs">
						<h3><?php esc_html_e( '可用简码', 'wpavatar' ); ?></h3>
						<div class="wpavatar-table-wrapper">
							<table class="widefat wpavatar-table">
								<thead>
									<tr>
										<th><?php esc_html_e( '简码', 'wpavatar' ); ?></th>
										<th><?php esc_html_e( '描述', 'wpavatar' ); ?></th>
										<th><?php esc_html_e( '参数', 'wpavatar' ); ?></th>
										<th><?php esc_html_e( '示例', 'wpavatar' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td><code>[wpavatar]</code></td>
										<td><?php esc_html_e( '显示用户头像', 'wpavatar' ); ?></td>
										<td>
											<ul>
												<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
												<li><code>user_id</code> - <?php esc_html_e( '用户ID，默认为当前用户', 'wpavatar' ); ?></li>
												<li><code>class</code> - <?php esc_html_e( 'CSS类名', 'wpavatar' ); ?></li>
												<li><code>shape</code> - <?php esc_html_e( '形状：square(方形)、rounded(圆角)、circle(圆形)', 'wpavatar' ); ?></li>
												<li><code>title</code> - <?php esc_html_e( '可选的标题文本', 'wpavatar' ); ?></li>
											</ul>
										</td>
										<td><code>[wpavatar size="128" user_id="1" shape="circle" class="my-avatar"]</code></td>
									</tr>
									<tr>
										<td><code>[wpavatar_username]</code></td>
										<td><?php esc_html_e( '显示用户名', 'wpavatar' ); ?></td>
										<td>
											<ul>
												<li><code>user_id</code> - <?php esc_html_e( '用户ID，默认为当前用户', 'wpavatar' ); ?></li>
												<li><code>before</code> - <?php esc_html_e( '用户名前的文本', 'wpavatar' ); ?></li>
												<li><code>after</code> - <?php esc_html_e( '用户名后的文本', 'wpavatar' ); ?></li>
											</ul>
										</td>
										<td><code>[wpavatar_username before="欢迎，" after="！"]</code></td>
									</tr>
								</tbody>
							</table>
							<h4><?php esc_html_e( '在菜单项中使用', 'wpavatar' ); ?></h4>
							<p><?php esc_html_e( '您可以在菜单项的标题中使用特殊标记来插入头像和用户名：', 'wpavatar' ); ?></p>
							<ul>
								<li><code>{wpavatar}</code> - <?php esc_html_e( '插入当前用户的头像（圆形，32像素）', 'wpavatar' ); ?></li>
								<li><code>{wpavatar_username}</code> - <?php esc_html_e( '插入当前用户的用户名', 'wpavatar' ); ?></li>
							</ul>
						</div>
					</div>
				</form>
			</div>

			<!-- 营销组件标签页 -->
			<div class="wpavatar-section" id="wpavatar-section-marketing" style="<?php echo $active_tab !== 'marketing' ? 'display: none;' : ''; ?>">
				<h2><?php esc_html_e( '营销组件设置', 'wpavatar' ); ?></h2>
				<p class="wpavatar-section-desc"><?php esc_html_e( '配置营销组件简码和显示效果。', 'wpavatar' ); ?></p>

				<?php if ( is_multisite() && $network_enabled ) : ?>
				<div class="wpavatar-network-notice">
					<p>
						<?php if ( in_array( 'wpavatar_commenters_count', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '评论者数量', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_commenters_size', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '评论者头像大小', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_users_count', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '用户数量', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_users_size', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '用户头像大小', 'wpavatar' ); ?><br>
						<?php endif; ?>

						<?php if ( array_intersect( array( 'wpavatar_commenters_count', 'wpavatar_commenters_size', 'wpavatar_users_count', 'wpavatar_users_size' ), $network_controlled_options ) ) : ?>
							<em><?php esc_html_e( '以上选项由网络管理员控制，您的更改将不会生效。', 'wpavatar' ); ?></em>
						<?php endif; ?>
					</p>
				</div>
				<?php endif; ?>

				<?php \WPAvatar\Marketing::render_admin_page(); ?>
			</div>
		</div>
				</div>
				<style>
				.wpavatar-preview-container {
					background: #f9f9f9;
					border-radius: 4px;
					padding: 15px;
					margin-bottom: 20px;
				}

				.wpavatar-preview-wrapper {
					display: flex;
					flex-wrap: wrap;
					gap: 30px;
					margin: 15px 0;
				}

				.wpavatar-preview-item {
					text-align: center;
				}

				.wpavatar-preview-item h4 {
					margin-bottom: 10px;
					font-weight: normal;
				}

				.avatar-circle {
					border-radius: 50% !important;
					overflow: hidden;
				}

				.avatar-rounded {
					border-radius: 8px !important;
					overflow: hidden;
				}

				.default-avatar-options {
					display: flex;
					flex-wrap: wrap;
					gap: 15px;
					margin-bottom: 15px;
				}
				.default-avatar-options label {
					display: flex;
					flex-direction: column;
					align-items: center;
					cursor: pointer;
					padding: 8px;
					border: 2px solid transparent;
					border-radius: 5px;
					width: 80px;
					text-align: center;
				}
				.default-avatar-options label:hover {
					background-color: #f0f0f1;
				}
				.default-avatar-options input[type="radio"] {
					margin-bottom: 8px;
				}
				.default-avatar-options input[type="radio"]:checked + img {
					border: 2px solid #2271b1;
					border-radius: 50%;
				}
				.avatar-option-name {
					margin-top: 5px;
					font-size: 12px;
					line-height: 1.3;
				}

				.wpavatar-network-notice {
					margin: 0 0 20px;
					padding: 10px 12px;
					background: #f0f6fc;
					border-left: 4px solid #72aee6;
				}
				.wpavatar-network-notice .dashicons-lock {
					color: #72aee6;
					margin-right: 5px;
				}
				.wpavatar-network-notice em {
					display: block;
					margin-top: 5px;
					color: #666;
				}
				</style>
