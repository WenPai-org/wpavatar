<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
				<!-- Network Management Section -->
				<div class="wpavatar-section" id="wpavatar-section-network" style="<?php echo $active_tab !== 'network' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '网络管理设置', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '配置多站点网络的WPAvatar管理方式。', 'wpavatar' ); ?></p>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-network-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="network">

						<table class="form-table">
							<tr>
								<th><?php esc_html_e( '启用网络级管理', 'wpavatar' ); ?></th>
								<td>
									<label class="wpavatar-switch">
										<input type="checkbox" name="wpavatar_network_enabled" value="1" <?php checked( get_site_option( 'wpavatar_network_enabled', 1 ) ); ?>>
										<span class="wpavatar-slider"></span>
										<span class="wpavatar-switch-label"><?php esc_html_e( '在所有站点使用网络设置', 'wpavatar' ); ?></span>
									</label>
									<p class="description"><?php esc_html_e( '启用后，所有子站点将使用选定的网络设置，子站点的对应设置将被覆盖', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '强制使用网络设置', 'wpavatar' ); ?></th>
								<td>
									<label class="wpavatar-switch">
										<input type="checkbox" name="wpavatar_network_enforce" value="1" <?php checked( get_site_option( 'wpavatar_network_enforce', 0 ) ); ?>>
										<span class="wpavatar-slider"></span>
										<span class="wpavatar-switch-label"><?php esc_html_e( '完全禁用子站点设置页面', 'wpavatar' ); ?></span>
									</label>
									<p class="description"><?php esc_html_e( '启用后，子站点将无法访问WPAvatar设置页面，完全由网络管理', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '网络控制选项', 'wpavatar' ); ?></th>
								<td>
									<?php
									// Get current controlled options
									$controlled_options = get_site_option( 'wpavatar_network_controlled_options', self::$default_controlled_options );
									if ( ! is_array( $controlled_options ) ) {
										$controlled_options = explode( ',', $controlled_options );
									}

									// Define all available options with user-friendly labels
									$all_options = array(
										'wpavatar_enable_cravatar' => __( '启用初认头像', 'wpavatar' ),
										'wpavatar_cdn_type' => __( '线路选择', 'wpavatar' ),
										'wpavatar_cravatar_route' => __( 'Cravatar官方源', 'wpavatar' ),
										'wpavatar_third_party_mirror' => __( '第三方镜像', 'wpavatar' ),
										'wpavatar_custom_cdn' => __( '自定义CDN', 'wpavatar' ),
										'wpavatar_timeout' => __( '超时设置', 'wpavatar' ),
										'wpavatar_enable_cache' => __( '启用本地缓存', 'wpavatar' ),
										'wpavatar_cache_path' => __( '缓存目录', 'wpavatar' ),
										'wpavatar_cache_expire' => __( '缓存过期时间', 'wpavatar' ),
										'wpavatar_seo_alt' => __( 'SEO替代文本', 'wpavatar' ),
										'wpavatar_fallback_mode' => __( '头像加载失败处理', 'wpavatar' ),
										'wpavatar_fallback_avatar' => __( '备用头像选择', 'wpavatar' ),
										'wpavatar_shortcode_size' => __( '默认头像大小', 'wpavatar' ),
										'wpavatar_shortcode_class' => __( '默认CSS类名', 'wpavatar' ),
										'wpavatar_shortcode_shape' => __( '默认头像形状', 'wpavatar' ),
										'wpavatar_commenters_count' => __( '评论者数量', 'wpavatar' ),
										'wpavatar_commenters_size' => __( '评论者头像大小', 'wpavatar' ),
										'wpavatar_users_count' => __( '用户数量', 'wpavatar' ),
										'wpavatar_users_size' => __( '用户头像大小', 'wpavatar' ),
									);

									// Group options by category
									$option_groups = array(
										'basic'      => array(
											'title'   => __( '基础设置', 'wpavatar' ),
											'options' => array(
												'wpavatar_enable_cravatar',
												'wpavatar_cdn_type',
												'wpavatar_cravatar_route',
												'wpavatar_third_party_mirror',
												'wpavatar_custom_cdn',
												'wpavatar_timeout',
											),
										),
										'cache'      => array(
											'title'   => __( '缓存控制', 'wpavatar' ),
											'options' => array(
												'wpavatar_enable_cache',
												'wpavatar_cache_path',
												'wpavatar_cache_expire',
											),
										),
										'advanced'   => array(
											'title'   => __( '高级设置', 'wpavatar' ),
											'options' => array(
												'wpavatar_seo_alt',
												'wpavatar_fallback_mode',
												'wpavatar_fallback_avatar',
											),
										),
										'shortcodes' => array(
											'title'   => __( '头像简码', 'wpavatar' ),
											'options' => array(
												'wpavatar_shortcode_size',
												'wpavatar_shortcode_class',
												'wpavatar_shortcode_shape',
											),
										),
										'marketing'  => array(
											'title'   => __( '营销组件', 'wpavatar' ),
											'options' => array(
												'wpavatar_commenters_count',
												'wpavatar_commenters_size',
												'wpavatar_users_count',
												'wpavatar_users_size',
											),
										),
									);

									// Output options by group
									echo '<div class="network-control-options">';
									foreach ( $option_groups as $group => $group_data ) {
										echo '<div class="option-group">';
										echo '<h4>' . esc_html( $group_data['title'] ) . '</h4>';

										foreach ( $group_data['options'] as $option ) {
											echo '<label class="wpavatar-checkbox">';
											echo '<input type="checkbox" name="wpavatar_network_controlled_options[]" value="' . esc_attr( $option ) . '" ' .
												( in_array( $option, $controlled_options, true ) ? 'checked' : '' ) . '>';
											echo '<span class="wpavatar-checkbox-label">' . esc_html( $all_options[ $option ] ) . '</span>';
											echo '</label><br>';
										}

										echo '</div>';
									}
									echo '</div>';
									?>
									<p class="description"><?php esc_html_e( '选中的选项将在所有站点使用网络设置，未选中的选项可由站点管理员自定义。', 'wpavatar' ); ?></p>
									<div class="wpavatar-action-buttons" style="margin-top:10px;">
										<button type="button" id="select-all-options" class="button button-secondary"><?php esc_html_e( '全选', 'wpavatar' ); ?></button>
										<button type="button" id="deselect-all-options" class="button button-secondary"><?php esc_html_e( '取消全选', 'wpavatar' ); ?></button>
										<button type="button" id="reset-default-options" class="button button-secondary"><?php esc_html_e( '恢复默认', 'wpavatar' ); ?></button>
									</div>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
							<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
						</div>
					</form>
				</div>

				<!-- Basic Settings Section -->
				<div class="wpavatar-section" id="wpavatar-section-basic" style="<?php echo $active_tab !== 'basic' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '基础设置', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像服务和CDN设置，应用于所有网络站点。', 'wpavatar' ); ?></p>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-basic-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="basic">

						<table class="form-table">
							<tr>
								<th><?php esc_html_e( '启用初认头像', 'wpavatar' ); ?></th>
								<td>
									<label class="wpavatar-switch">
										<input type="checkbox" name="wpavatar_enable_cravatar" value="1" <?php checked( get_site_option( 'wpavatar_enable_cravatar', 1 ), 1 ); ?>>
										<span class="wpavatar-slider"></span>
										<span class="wpavatar-switch-label"><?php esc_html_e( '替换WordPress默认头像为Cravatar', 'wpavatar' ); ?></span>
									</label>
									<p class="description"><?php esc_html_e( '启用后将WordPress默认的Gravatar头像替换为Cravatar，提高国内访问速度', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '线路选择', 'wpavatar' ); ?></th>
								<td>
									<label class="wpavatar-radio">
										<input type="radio" name="wpavatar_cdn_type" value="cravatar_route" <?php checked( get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ), 'cravatar_route' ); ?>>
										<span class="wpavatar-radio-label"><?php esc_html_e( 'Cravatar自选线路', 'wpavatar' ); ?></span>
									</label><br>
									<label class="wpavatar-radio">
										<input type="radio" name="wpavatar_cdn_type" value="third_party" <?php checked( get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ), 'third_party' ); ?>>
										<span class="wpavatar-radio-label"><?php esc_html_e( '第三方镜像', 'wpavatar' ); ?></span>
									</label><br>
									<label class="wpavatar-radio">
										<input type="radio" name="wpavatar_cdn_type" value="custom" <?php checked( get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ), 'custom' ); ?>>
										<span class="wpavatar-radio-label"><?php esc_html_e( '自定义CDN', 'wpavatar' ); ?></span>
									</label>
								</td>
							</tr>
							<tr class="cdn-option cravatar-route-option" <?php echo get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ) !== 'cravatar_route' ? 'style="display:none;"' : ''; ?>>
								<th><?php esc_html_e( 'Cravatar官方源', 'wpavatar' ); ?></th>
								<td>
									<select name="wpavatar_cravatar_route" class="wpavatar-select">
										<option value="cravatar.cn" <?php selected( get_site_option( 'wpavatar_cravatar_route', 'cravatar.com' ), 'cravatar.cn' ); ?>><?php esc_html_e( '默认线路 (cravatar.com)', 'wpavatar' ); ?></option>
										<option value="cn.cravatar.com" <?php selected( get_site_option( 'wpavatar_cravatar_route', 'cravatar.com' ), 'cn.cravatar.com' ); ?>><?php esc_html_e( '中国 (cn.cravatar.com)', 'wpavatar' ); ?></option>
										<option value="hk.cravatar.com" <?php selected( get_site_option( 'wpavatar_cravatar_route', 'cravatar.com' ), 'hk.cravatar.com' ); ?>><?php esc_html_e( '香港 (hk.cravatar.com)', 'wpavatar' ); ?></option>
										<option value="en.cravatar.com" <?php selected( get_site_option( 'wpavatar_cravatar_route', 'cravatar.com' ), 'en.cravatar.com' ); ?>><?php esc_html_e( '国际 (en.cravatar.com)', 'wpavatar' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( '选择适合您网站访客的Cravatar线路', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr class="cdn-option third-party-option" <?php echo get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ) !== 'third_party' ? 'style="display:none;"' : ''; ?>>
								<th><?php esc_html_e( '第三方镜像', 'wpavatar' ); ?></th>
								<td>
									<select name="wpavatar_third_party_mirror" class="wpavatar-select">
										<option value="weavatar.com" <?php selected( get_site_option( 'wpavatar_third_party_mirror', 'weavatar.com' ), 'weavatar.com' ); ?>><?php esc_html_e( 'WeAvatar (weavatar.com)', 'wpavatar' ); ?></option>
										<option value="libravatar.org" <?php selected( get_site_option( 'wpavatar_third_party_mirror', 'weavatar.com' ), 'libravatar.org' ); ?>><?php esc_html_e( 'Libravatar (libravatar.org)', 'wpavatar' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( '选择第三方头像镜像站', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr class="cdn-option custom-cdn-option" <?php echo get_site_option( 'wpavatar_cdn_type', 'cravatar_route' ) !== 'custom' ? 'style="display:none;"' : ''; ?>>
								<th><?php esc_html_e( '自定义CDN', 'wpavatar' ); ?></th>
								<td>
									<input type="text" name="wpavatar_custom_cdn" value="<?php echo esc_attr( get_site_option( 'wpavatar_custom_cdn', '' ) ); ?>" class="regular-text wpavatar-input">
									<p class="description"><?php esc_html_e( '输入自定义CDN域名，例如：cdn.example.com', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '超时设置', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_timeout" value="<?php echo esc_attr( get_site_option( 'wpavatar_timeout', 5 ) ); ?>" min="1" max="30" class="small-text wpavatar-input">
									<?php esc_html_e( '秒', 'wpavatar' ); ?>
									<p class="description"><?php esc_html_e( '头像请求的最大等待时间，超过后将使用备用头像', 'wpavatar' ); ?></p>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
							<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
						</div>
					</form>
				</div>

				<!-- Cache Settings Section -->
				<div class="wpavatar-section" id="wpavatar-section-cache" style="<?php echo $active_tab !== 'cache' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '缓存控制', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '管理头像缓存设置和操作，应用于所有网络站点。', 'wpavatar' ); ?></p>

					<div class="wpavatar-stats-card">
						<h3><?php esc_html_e( '网络缓存统计', 'wpavatar' ); ?></h3>
						<div id="cache-stats" class="cache-stats-wrapper"></div>
						<div class="wpavatar-action-buttons">
							<button type="button" id="check-all-cache" class="button button-secondary"><?php echo esc_js( __( '检查所有站点缓存', 'wpavatar' ) ); ?></button>
							<button type="button" id="purge-all-cache" class="button button-secondary"><?php echo esc_js( __( '清空所有站点缓存', 'wpavatar' ) ); ?></button>
						</div>
					</div>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-cache-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="cache">

						<table class="form-table">
							<tr>
								<th><?php esc_html_e( '启用本地缓存', 'wpavatar' ); ?></th>
								<td>
									<label class="wpavatar-switch">
										<input type="checkbox" name="wpavatar_enable_cache" value="1" <?php checked( get_site_option( 'wpavatar_enable_cache', 1 ) ); ?>>
										<span class="wpavatar-slider"></span>
										<span class="wpavatar-switch-label"><?php esc_html_e( '缓存头像到本地服务器', 'wpavatar' ); ?></span>
									</label>
									<p class="description"><?php esc_html_e( '将头像缓存到本地可以减少外部请求，提高网站加载速度', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '缓存根目录', 'wpavatar' ); ?></th>
								<td>
									<input type="text" name="wpavatar_cache_path" value="<?php echo esc_attr( wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) ) ); ?>" class="regular-text wpavatar-input">
									<p class="description"><?php esc_html_e( '确保目录可写，每个站点将在此目录下创建独立的子目录', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '缓存过期时间', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_cache_expire" value="<?php echo esc_attr( get_site_option( 'wpavatar_cache_expire', 15 ) ); ?>" min="1" max="90" class="small-text wpavatar-input">
									<?php esc_html_e( '天', 'wpavatar' ); ?>
									<p class="description"><?php esc_html_e( '头像缓存的有效期，过期后将重新获取', 'wpavatar' ); ?></p>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
							<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
						</div>
					</form>
				</div>
