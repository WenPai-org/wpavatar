<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
			<div class="wpavatar-section" id="wpavatar-section-basic" style="<?php echo $active_tab !== 'basic' ? 'display: none;' : ''; ?>">
				<h2><?php esc_html_e( '基础设置', 'wpavatar' ); ?></h2>
				<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像服务和CDN设置。', 'wpavatar' ); ?></p>

				<?php if ( is_multisite() && $network_enabled ) : ?>
				<div class="wpavatar-network-notice">
					<p>
						<?php if ( in_array( 'wpavatar_enable_cravatar', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '启用初认头像', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_cdn_type', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '线路选择', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_cravatar_route', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Cravatar官方源', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_third_party_mirror', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '第三方镜像', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_custom_cdn', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '自定义CDN', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_timeout', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '超时设置', 'wpavatar' ); ?><br>
						<?php endif; ?>

						<?php if ( array_intersect( array( 'wpavatar_enable_cravatar', 'wpavatar_cdn_type', 'wpavatar_cravatar_route', 'wpavatar_third_party_mirror', 'wpavatar_custom_cdn', 'wpavatar_timeout' ), $network_controlled_options ) ) : ?>
							<em><?php esc_html_e( '以上选项由网络管理员控制，您的更改将不会生效。', 'wpavatar' ); ?></em>
						<?php endif; ?>
					</p>
				</div>
				<?php endif; ?>

				<form method="post" action="options.php" id="wpavatar-basic-form">
					<?php
					settings_fields( 'wpavatar_basic' );

					// Get option values using wpavatar_get_option instead of get_option
					$enable_cravatar    = wpavatar_get_option( 'wpavatar_enable_cravatar', 1 );
					$cdn_type           = wpavatar_get_option( 'wpavatar_cdn_type', 'cravatar_route' );
					$cravatar_route     = wpavatar_get_option( 'wpavatar_cravatar_route', 'cravatar.com' );
					$third_party_mirror = wpavatar_get_option( 'wpavatar_third_party_mirror', 'weavatar.com' );
					$custom_cdn         = wpavatar_get_option( 'wpavatar_custom_cdn', '' );
					$timeout            = wpavatar_get_option( 'wpavatar_timeout', 5 );

					// Determine if fields should be disabled in multisite
					$disabled_enable_cravatar    = ( is_multisite() && $network_enabled && in_array( 'wpavatar_enable_cravatar', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_cdn_type           = ( is_multisite() && $network_enabled && in_array( 'wpavatar_cdn_type', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_cravatar_route     = ( is_multisite() && $network_enabled && in_array( 'wpavatar_cravatar_route', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_third_party_mirror = ( is_multisite() && $network_enabled && in_array( 'wpavatar_third_party_mirror', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_custom_cdn         = ( is_multisite() && $network_enabled && in_array( 'wpavatar_custom_cdn', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_timeout            = ( is_multisite() && $network_enabled && in_array( 'wpavatar_timeout', $network_controlled_options, true ) ) ? 'disabled' : '';
					?>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( '启用初认头像', 'wpavatar' ); ?></th>
							<td>
								<label class="wpavatar-switch">
									<input type="checkbox" name="wpavatar_enable_cravatar" value="1" <?php checked( $enable_cravatar ); ?> <?php echo esc_attr( $disabled_enable_cravatar ); ?>>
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
									<input type="radio" name="wpavatar_cdn_type" value="cravatar_route" <?php checked( $cdn_type, 'cravatar_route' ); ?> <?php echo esc_attr( $disabled_cdn_type ); ?>>
									<span class="wpavatar-radio-label"><?php esc_html_e( 'Cravatar自选线路', 'wpavatar' ); ?></span>
								</label><br>
								<label class="wpavatar-radio">
									<input type="radio" name="wpavatar_cdn_type" value="third_party" <?php checked( $cdn_type, 'third_party' ); ?> <?php echo esc_attr( $disabled_cdn_type ); ?>>
									<span class="wpavatar-radio-label"><?php esc_html_e( '第三方镜像', 'wpavatar' ); ?></span>
								</label><br>
								<label class="wpavatar-radio">
									<input type="radio" name="wpavatar_cdn_type" value="custom" <?php checked( $cdn_type, 'custom' ); ?> <?php echo esc_attr( $disabled_cdn_type ); ?>>
									<span class="wpavatar-radio-label"><?php esc_html_e( '自定义CDN', 'wpavatar' ); ?></span>
								</label>
							</td>
						</tr>
						<tr class="cdn-option cravatar-route-option" <?php echo $cdn_type !== 'cravatar_route' ? 'style="display:none;"' : ''; ?>>
							<th><?php esc_html_e( 'Cravatar官方源', 'wpavatar' ); ?></th>
							<td>
								<select name="wpavatar_cravatar_route" class="wpavatar-select" <?php echo esc_attr( $disabled_cravatar_route ); ?>>
									<option value="cravatar.cn" <?php selected( $cravatar_route, 'cravatar.cn' ); ?>><?php esc_html_e( '默认线路 (cravatar.com)', 'wpavatar' ); ?></option>
									<option value="cn.cravatar.com" <?php selected( $cravatar_route, 'cn.cravatar.com' ); ?>><?php esc_html_e( '中国 (cn.cravatar.com)', 'wpavatar' ); ?></option>
									<option value="hk.cravatar.com" <?php selected( $cravatar_route, 'hk.cravatar.com' ); ?>><?php esc_html_e( '香港 (hk.cravatar.com)', 'wpavatar' ); ?></option>
									<option value="en.cravatar.com" <?php selected( $cravatar_route, 'en.cravatar.com' ); ?>><?php esc_html_e( '国际 (en.cravatar.com)', 'wpavatar' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( '选择适合您网站访客的Cravatar线路', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr class="cdn-option third-party-option" <?php echo $cdn_type !== 'third_party' ? 'style="display:none;"' : ''; ?>>
							<th><?php esc_html_e( '第三方镜像', 'wpavatar' ); ?></th>
							<td>
								<select name="wpavatar_third_party_mirror" class="wpavatar-select" <?php echo esc_attr( $disabled_third_party_mirror ); ?>>
									<option value="weavatar.com" <?php selected( $third_party_mirror, 'weavatar.com' ); ?>><?php esc_html_e( 'WeAvatar (weavatar.com)', 'wpavatar' ); ?></option>
									<option value="libravatar.org" <?php selected( $third_party_mirror, 'libravatar.org' ); ?>><?php esc_html_e( 'Libravatar (libravatar.org)', 'wpavatar' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( '选择第三方头像镜像站', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr class="cdn-option custom-cdn-option" <?php echo $cdn_type !== 'custom' ? 'style="display:none;"' : ''; ?>>
							<th><?php esc_html_e( '自定义CDN', 'wpavatar' ); ?></th>
							<td>
								<input type="text" name="wpavatar_custom_cdn" value="<?php echo esc_attr( $custom_cdn ); ?>" class="regular-text wpavatar-input" <?php echo esc_attr( $disabled_custom_cdn ); ?>>
								<p class="description"><?php esc_html_e( '输入自定义CDN域名，例如：cdn.example.com', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '超时设置', 'wpavatar' ); ?></th>
							<td>
								<input type="number" name="wpavatar_timeout" value="<?php echo esc_attr( $timeout ); ?>" min="1" max="30" class="small-text wpavatar-input" <?php echo esc_attr( $disabled_timeout ); ?>>
								<?php esc_html_e( '秒', 'wpavatar' ); ?>
								<p class="description"><?php esc_html_e( '头像请求的最大等待时间，超过后将使用备用头像', 'wpavatar' ); ?></p>
							</td>
						</tr>
					</table>
					<div class="wpavatar-submit-wrapper">
						<?php wp_nonce_field( 'wpavatar_basic_nonce', 'wpavatar_basic_nonce' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
					</div>
				</form>
			</div>

			<div class="wpavatar-section" id="wpavatar-section-cache" style="<?php echo $active_tab !== 'cache' ? 'display: none;' : ''; ?>">
				<h2><?php esc_html_e( '缓存控制', 'wpavatar' ); ?></h2>
				<p class="wpavatar-section-desc"><?php esc_html_e( '管理头像缓存设置和操作。', 'wpavatar' ); ?></p>

				<?php if ( is_multisite() && $network_enabled ) : ?>
				<div class="wpavatar-network-notice">
					<p>
						<?php if ( in_array( 'wpavatar_enable_cache', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '启用本地缓存', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_cache_path', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '缓存目录', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_cache_expire', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '缓存过期时间', 'wpavatar' ); ?><br>
						<?php endif; ?>

						<?php if ( array_intersect( array( 'wpavatar_enable_cache', 'wpavatar_cache_path', 'wpavatar_cache_expire' ), $network_controlled_options ) ) : ?>
							<em><?php esc_html_e( '以上选项由网络管理员控制，您的更改将不会生效。', 'wpavatar' ); ?></em>
						<?php endif; ?>
					</p>
				</div>
				<?php endif; ?>

				<div class="wpavatar-stats-card">
					<h3><?php esc_html_e( '缓存统计', 'wpavatar' ); ?></h3>
					<div id="cache-stats" class="cache-stats-wrapper"></div>
					<div class="wpavatar-action-buttons">
						<button type="button" id="check-cache" class="button button-secondary"><?php esc_html_e( '检查缓存状态', 'wpavatar' ); ?></button>
						<button type="button" id="purge-cache" class="button button-secondary"><?php esc_html_e( '清空缓存', 'wpavatar' ); ?></button>
					</div>
				</div>

				<form method="post" action="options.php" id="wpavatar-cache-form">
					<?php
					settings_fields( 'wpavatar_cache' );

					// Get option values using wpavatar_get_option instead of get_option
					$enable_cache = wpavatar_get_option( 'wpavatar_enable_cache', 1 );
					$cache_path   = wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
					$cache_expire = wpavatar_get_option( 'wpavatar_cache_expire', 7 );

					// Determine if fields should be disabled in multisite
					$disabled_enable_cache = ( is_multisite() && $network_enabled && in_array( 'wpavatar_enable_cache', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_cache_path   = ( is_multisite() && $network_enabled && in_array( 'wpavatar_cache_path', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_cache_expire = ( is_multisite() && $network_enabled && in_array( 'wpavatar_cache_expire', $network_controlled_options, true ) ) ? 'disabled' : '';
					?>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( '启用本地缓存', 'wpavatar' ); ?></th>
							<td>
								<label class="wpavatar-switch">
									<input type="checkbox" name="wpavatar_enable_cache" value="1" <?php checked( $enable_cache ); ?> <?php echo esc_attr( $disabled_enable_cache ); ?>>
									<span class="wpavatar-slider"></span>
									<span class="wpavatar-switch-label"><?php esc_html_e( '缓存头像到本地服务器', 'wpavatar' ); ?></span>
								</label>
								<p class="description"><?php esc_html_e( '将头像缓存到本地可以减少外部请求，提高网站加载速度', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '缓存目录', 'wpavatar' ); ?></th>
							<td>
								<input type="text" name="wpavatar_cache_path" value="<?php echo esc_attr( $cache_path ); ?>" class="regular-text wpavatar-input" <?php echo esc_attr( $disabled_cache_path ); ?>>
								<?php if ( is_multisite() ) : ?>
								<p class="description">
									<?php
									/* translators: %s: Site-specific avatar cache directory. */
									printf( esc_html__( '确保目录可写，当前站点将创建子目录：%s', 'wpavatar' ), esc_html( trailingslashit( $cache_path ) . 'site-' . get_current_blog_id() ) );
									?>
								</p>
								<?php else : ?>
								<p class="description"><?php esc_html_e( '确保目录可写，建议路径：/wp-content/uploads/cravatar', 'wpavatar' ); ?></p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '缓存过期时间', 'wpavatar' ); ?></th>
							<td>
								<input type="number" name="wpavatar_cache_expire" value="<?php echo esc_attr( $cache_expire ); ?>" min="1" max="30" class="small-text wpavatar-input" <?php echo esc_attr( $disabled_cache_expire ); ?>>
								<?php esc_html_e( '天', 'wpavatar' ); ?>
								<p class="description"><?php esc_html_e( '头像缓存的有效期，过期后将重新获取', 'wpavatar' ); ?></p>
							</td>
						</tr>
					</table>
					<div class="wpavatar-submit-wrapper">
						<?php wp_nonce_field( 'wpavatar_cache_nonce', 'wpavatar_cache_nonce' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
					</div>
				</form>
			</div>

			<div class="wpavatar-section" id="wpavatar-section-advanced" style="<?php echo $active_tab !== 'advanced' ? 'display: none;' : ''; ?>">
				<h2><?php esc_html_e( '高级设置', 'wpavatar' ); ?></h2>
				<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像的SEO和备用方案。', 'wpavatar' ); ?></p>

				<?php if ( is_multisite() && $network_enabled ) : ?>
				<div class="wpavatar-network-notice">
					<p>
						<?php if ( in_array( 'wpavatar_seo_alt', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'SEO替代文本', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_fallback_mode', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '头像加载失败处理', 'wpavatar' ); ?><br>
						<?php endif; ?>
						<?php if ( in_array( 'wpavatar_fallback_avatar', $network_controlled_options, true ) ) : ?>
							<span class="dashicons dashicons-lock"></span> <?php esc_html_e( '备用头像选择', 'wpavatar' ); ?><br>
						<?php endif; ?>

						<?php if ( array_intersect( array( 'wpavatar_seo_alt', 'wpavatar_fallback_mode', 'wpavatar_fallback_avatar' ), $network_controlled_options ) ) : ?>
							<em><?php esc_html_e( '以上选项由网络管理员控制，您的更改将不会生效。', 'wpavatar' ); ?></em>
						<?php endif; ?>
					</p>
				</div>
				<?php endif; ?>

				<form method="post" action="options.php" id="wpavatar-advanced-form">
					<?php
					settings_fields( 'wpavatar_advanced' );

					// Get option values using wpavatar_get_option instead of get_option
					$seo_alt         = wpavatar_get_option( 'wpavatar_seo_alt', '%s的头像' );
					$fallback_mode   = wpavatar_get_option( 'wpavatar_fallback_mode', 1 );
					$fallback_avatar = wpavatar_get_option( 'wpavatar_fallback_avatar', 'default' );

					$local_avatars = \WPAvatar\Cravatar::get_local_avatars();

					// Determine if fields should be disabled in multisite
					$disabled_seo_alt         = ( is_multisite() && $network_enabled && in_array( 'wpavatar_seo_alt', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_fallback_mode   = ( is_multisite() && $network_enabled && in_array( 'wpavatar_fallback_mode', $network_controlled_options, true ) ) ? 'disabled' : '';
					$disabled_fallback_avatar = ( is_multisite() && $network_enabled && in_array( 'wpavatar_fallback_avatar', $network_controlled_options, true ) ) ? 'disabled' : '';
					?>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'SEO替代文本', 'wpavatar' ); ?></th>
							<td>
								<input type="text" name="wpavatar_seo_alt" value="<?php echo esc_attr( $seo_alt ); ?>" class="regular-text wpavatar-input" <?php echo esc_attr( $disabled_seo_alt ); ?>>
								<p class="description">
									<?php
									/* translators: %s: Literal placeholder replaced by the avatar user name. */
									esc_html_e( '头像的ALT文本，%s将被替换为用户名', 'wpavatar' );
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '头像加载失败处理', 'wpavatar' ); ?></th>
							<td>
								<label class="wpavatar-switch">
									<input type="checkbox" name="wpavatar_fallback_mode" value="1" <?php checked( $fallback_mode ); ?> <?php echo esc_attr( $disabled_fallback_mode ); ?>>
									<span class="wpavatar-slider"></span>
									<span class="wpavatar-switch-label"><?php esc_html_e( '启用备用头像', 'wpavatar' ); ?></span>
								</label>
								<p class="description"><?php esc_html_e( '当头像服务器无法访问或加载超时时，自动使用本地备用头像，避免拖慢网站加载速度', 'wpavatar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( '备用头像选择', 'wpavatar' ); ?></th>
							<td>
								<div class="default-avatar-options">
									<?php foreach ( $local_avatars as $key => $avatar ) : ?>
									<label>
										<input type="radio" name="wpavatar_fallback_avatar" value="<?php echo esc_attr( $key ); ?>" <?php checked( $fallback_avatar, $key ); ?> <?php echo esc_attr( $disabled_fallback_avatar ); ?>>
										<img src="<?php echo esc_url( $avatar['url'] ); ?>" alt="<?php echo esc_attr( $avatar['name'] ); ?>" width="48" height="48">
										<span class="avatar-option-name"><?php echo esc_html( $avatar['name'] ); ?></span>
									</label>
									<?php endforeach; ?>
								</div>
								<p class="description">
									<?php
									$wpcy_installed = class_exists( 'WP_China_Yes' ); // 检查是否安装了文派叶子插件
									$wpcy_link      = $wpcy_installed
										? admin_url( 'admin.php?page=wp-china-yes' )
										: 'https://wpcy.com';

									echo wp_kses_post(
										sprintf(
											/* translators: %s is a link to the WP-China-Yes plugin. */
											__( '选择您的故障备用头像，如需智能线路切换，请使用%s。', 'wpavatar' ),
											'<a href="' . esc_url( $wpcy_link ) . '" target="_blank" rel="noopener noreferrer">' .
												esc_html__( '文派叶子（WPCY.COM）', 'wpavatar' ) .
											'</a>'
										)
									);
									?>
								</p>
							</td>
						</tr>
					</table>
					<div class="wpavatar-submit-wrapper">
						<?php wp_nonce_field( 'wpavatar_advanced_nonce', 'wpavatar_advanced_nonce' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
					</div>
				</form>
			</div>
