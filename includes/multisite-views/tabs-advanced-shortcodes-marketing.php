<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
				<!-- Advanced Settings Section -->
				<div class="wpavatar-section" id="wpavatar-section-advanced" style="<?php echo $active_tab !== 'advanced' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '高级设置', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像的SEO和备用方案，应用于所有网络站点。', 'wpavatar' ); ?></p>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-advanced-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="advanced">

						<table class="form-table">
							<tr>
								<th><?php esc_html_e( 'SEO替代文本', 'wpavatar' ); ?></th>
								<td>
									<input type="text" name="wpavatar_seo_alt" value="<?php echo esc_attr( get_site_option( 'wpavatar_seo_alt', '%s的头像' ) ); ?>" class="regular-text wpavatar-input">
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
										<input type="checkbox" name="wpavatar_fallback_mode" value="1" <?php checked( get_site_option( 'wpavatar_fallback_mode', 1 ) ); ?>>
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
										<?php
										$local_avatars   = \WPAvatar\Cravatar::get_local_avatars();
										$fallback_avatar = get_site_option( 'wpavatar_fallback_avatar', 'default' );

										foreach ( $local_avatars as $key => $avatar ) :
											?>
										<label>
											<input type="radio" name="wpavatar_fallback_avatar" value="<?php echo esc_attr( $key ); ?>" <?php checked( $fallback_avatar, $key ); ?>>
											<img src="<?php echo esc_url( $avatar['url'] ); ?>" alt="<?php echo esc_attr( $avatar['name'] ); ?>" width="48" height="48">
											<span class="avatar-option-name"><?php echo esc_html( $avatar['name'] ); ?></span>
										</label>
										<?php endforeach; ?>
									</div>
									<p class="description"><?php esc_html_e( '选择您的故障备用头像', 'wpavatar' ); ?></p>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
							<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
						</div>
					</form>
				</div>

				<!-- Shortcode Settings Section -->
				<div class="wpavatar-section" id="wpavatar-section-shortcodes" style="<?php echo $active_tab !== 'shortcodes' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '简码设置', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '配置头像简码的默认参数，应用于所有网络站点。', 'wpavatar' ); ?></p>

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
						</div>
						<p class="description"><?php esc_html_e( '预览使用当前登录账户的头像', 'wpavatar' ); ?></p>
					</div>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-shortcodes-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="shortcodes">

						<table class="form-table">
							<tr>
								<th><?php esc_html_e( '默认头像大小', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_shortcode_size" value="<?php echo esc_attr( get_site_option( 'wpavatar_shortcode_size', 96 ) ); ?>" min="16" max="512" class="small-text wpavatar-input">
									<p class="description"><?php esc_html_e( '简码默认头像大小（像素）', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '默认CSS类名', 'wpavatar' ); ?></th>
								<td>
									<input type="text" name="wpavatar_shortcode_class" value="<?php echo esc_attr( get_site_option( 'wpavatar_shortcode_class', 'wpavatar' ) ); ?>" class="regular-text wpavatar-input">
									<p class="description"><?php esc_html_e( '简码生成的头像默认CSS类', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '默认头像形状', 'wpavatar' ); ?></th>
								<td>
									<select name="wpavatar_shortcode_shape" class="wpavatar-select">
										<option value="square" <?php selected( get_site_option( 'wpavatar_shortcode_shape', 'square' ), 'square' ); ?>><?php esc_html_e( '方形', 'wpavatar' ); ?></option>
										<option value="rounded" <?php selected( get_site_option( 'wpavatar_shortcode_shape', 'square' ), 'rounded' ); ?>><?php esc_html_e( '圆角方形', 'wpavatar' ); ?></option>
										<option value="circle" <?php selected( get_site_option( 'wpavatar_shortcode_shape', 'square' ), 'circle' ); ?>><?php esc_html_e( '圆形', 'wpavatar' ); ?></option>
									</select>
									<p class="description"><?php esc_html_e( '简码生成的头像默认形状', 'wpavatar' ); ?></p>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
							<button type="submit" class="button button-primary"><?php esc_html_e( '保存设置', 'wpavatar' ); ?></button>
						</div>
					</form>
				</div>

				<!-- Marketing Settings Section -->
				<div class="wpavatar-section" id="wpavatar-section-marketing" style="<?php echo $active_tab !== 'marketing' ? 'display: none;' : ''; ?>">
					<h2><?php esc_html_e( '营销组件设置', 'wpavatar' ); ?></h2>
					<p class="wpavatar-section-desc"><?php esc_html_e( '配置营销组件简码和显示效果，应用于所有网络站点。', 'wpavatar' ); ?></p>

					<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-marketing-form">
						<?php wp_nonce_field( 'wpavatar_network_settings' ); ?>
						<input type="hidden" name="tab" value="marketing">

						<table class="form-table">
							<tr>
								<th colspan="2"><h3><?php esc_html_e( '最近评论者设置', 'wpavatar' ); ?></h3></th>
							</tr>
							<tr>
								<th><?php esc_html_e( '显示数量', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_commenters_count" value="<?php echo esc_attr( get_site_option( 'wpavatar_commenters_count', 15 ) ); ?>" min="1" max="50" class="small-text wpavatar-input">
									<p class="description"><?php esc_html_e( '显示的最近评论者数量', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '头像大小', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_commenters_size" value="<?php echo esc_attr( get_site_option( 'wpavatar_commenters_size', 45 ) ); ?>" min="20" max="150" class="small-text wpavatar-input">
									<p class="description"><?php esc_html_e( '评论者头像大小（像素）', 'wpavatar' ); ?></p>
								</td>
							</tr>

							<tr>
								<th colspan="2"><h3><?php esc_html_e( '用户头像设置', 'wpavatar' ); ?></h3></th>
							</tr>
							<tr>
								<th><?php esc_html_e( '显示数量', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_users_count" value="<?php echo esc_attr( get_site_option( 'wpavatar_users_count', 15 ) ); ?>" min="1" max="50" class="small-text wpavatar-input">
									<p class="description"><?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( '头像大小', 'wpavatar' ); ?></th>
								<td>
									<input type="number" name="wpavatar_users_size" value="<?php echo esc_attr( get_site_option( 'wpavatar_users_size', 40 ) ); ?>" min="20" max="150" class="small-text wpavatar-input">
									<p class="description"><?php esc_html_e( '用户头像大小（像素）', 'wpavatar' ); ?></p>
								</td>
							</tr>
						</table>

						<div class="wpavatar-submit-wrapper">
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
											<td><code>[wpavatar_latest_commenters]</code></td>
											<td><?php esc_html_e( '显示最近评论者头像', 'wpavatar' ); ?></td>
											<td>
												<ul>
													<li><code>number</code> - <?php esc_html_e( '显示的评论者数量', 'wpavatar' ); ?></li>
													<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
												</ul>
											</td>
											<td><code>[wpavatar_latest_commenters number="10" size="50"]</code></td>
										</tr>
										<tr>
											<td><code>[wpavatar_latest_users]</code></td>
											<td><?php esc_html_e( '显示最新注册的用户头像', 'wpavatar' ); ?></td>
											<td>
												<ul>
													<li><code>number</code> - <?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></li>
													<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
												</ul>
											</td>
											<td><code>[wpavatar_latest_users number="12" size="40"]</code></td>
										</tr>
										<tr>
											<td><code>[wpavatar_random_users]</code></td>
											<td><?php esc_html_e( '显示随机用户头像', 'wpavatar' ); ?></td>
											<td>
												<ul>
													<li><code>number</code> - <?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></li>
													<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
												</ul>
											</td>
											<td><code>[wpavatar_random_users number="12" size="40"]</code></td>
										</tr>
										<tr>
											<td><code>[wpavatar_author]</code></td>
											<td><?php esc_html_e( '显示当前文章作者头像', 'wpavatar' ); ?></td>
											<td>
												<ul>
													<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
												</ul>
											</td>
											<td><code>[wpavatar_author size="96"]</code></td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>
					</form>
				</div>
