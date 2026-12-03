<?php
namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait MarketingAdminTrait {
	/**
	 * 渲染管理界面
	 */
	public static function render_admin_page() {
		// 使用wpavatar_get_option而不是get_option获取设置
		$commenters_count = wpavatar_get_option( 'wpavatar_commenters_count', 15 );
		$commenters_size  = wpavatar_get_option( 'wpavatar_commenters_size', 45 );
		$users_count      = wpavatar_get_option( 'wpavatar_users_count', 15 );
		$users_size       = wpavatar_get_option( 'wpavatar_users_size', 40 );

		// 检查多站点网络控制
		$is_option_disabled = false;
		if ( is_multisite() && get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			$network_controlled_options = get_site_option( 'wpavatar_network_controlled_options', array() );
			if ( ! is_array( $network_controlled_options ) ) {
				$network_controlled_options = explode( ',', $network_controlled_options );
			}

			// 检查营销组件选项是否由网络控制
			$is_commenters_count_disabled = in_array( 'wpavatar_commenters_count', $network_controlled_options, true ) ? 'disabled' : '';
			$is_commenters_size_disabled  = in_array( 'wpavatar_commenters_size', $network_controlled_options, true ) ? 'disabled' : '';
			$is_users_count_disabled      = in_array( 'wpavatar_users_count', $network_controlled_options, true ) ? 'disabled' : '';
			$is_users_size_disabled       = in_array( 'wpavatar_users_size', $network_controlled_options, true ) ? 'disabled' : '';

			// 检查是否强制使用网络设置
			if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
				$is_commenters_count_disabled = 'disabled';
				$is_commenters_size_disabled  = 'disabled';
				$is_users_count_disabled      = 'disabled';
				$is_users_size_disabled       = 'disabled';
			}
		} else {
			$is_commenters_count_disabled = '';
			$is_commenters_size_disabled  = '';
			$is_users_count_disabled      = '';
			$is_users_size_disabled       = '';
		}

		?>
		<form method="post" action="options.php" id="wpavatar-marketing-form">
			<?php settings_fields( 'wpavatar_marketing' ); ?>

			<table class="form-table">
				<tr>
					<th colspan="2"><h3><?php esc_html_e( '最近评论者设置', 'wpavatar' ); ?></h3></th>
				</tr>
				<tr>
					<th><?php esc_html_e( '显示数量', 'wpavatar' ); ?></th>
					<td>
						<input type="number" name="wpavatar_commenters_count" value="<?php echo esc_attr( $commenters_count ); ?>" min="1" max="50" class="small-text wpavatar-input" <?php echo esc_attr( $is_commenters_count_disabled ); ?>>
						<p class="description"><?php esc_html_e( '显示的最近评论者数量', 'wpavatar' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '头像大小', 'wpavatar' ); ?></th>
					<td>
						<input type="number" name="wpavatar_commenters_size" value="<?php echo esc_attr( $commenters_size ); ?>" min="20" max="150" class="small-text wpavatar-input" <?php echo esc_attr( $is_commenters_size_disabled ); ?>>
						<p class="description"><?php esc_html_e( '评论者头像大小（像素）', 'wpavatar' ); ?></p>
					</td>
				</tr>

				<tr>
					<th colspan="2"><h3><?php esc_html_e( '用户头像设置', 'wpavatar' ); ?></h3></th>
				</tr>
				<tr>
					<th><?php esc_html_e( '显示数量', 'wpavatar' ); ?></th>
					<td>
						<input type="number" name="wpavatar_users_count" value="<?php echo esc_attr( $users_count ); ?>" min="1" max="50" class="small-text wpavatar-input" <?php echo esc_attr( $is_users_count_disabled ); ?>>
						<p class="description"><?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( '头像大小', 'wpavatar' ); ?></th>
					<td>
						<input type="number" name="wpavatar_users_size" value="<?php echo esc_attr( $users_size ); ?>" min="20" max="150" class="small-text wpavatar-input" <?php echo esc_attr( $is_users_size_disabled ); ?>>
						<p class="description"><?php esc_html_e( '用户头像大小（像素）', 'wpavatar' ); ?></p>
					</td>
				</tr>
			</table>

			<div class="wpavatar-preview-container">
				<h3><?php esc_html_e( '预览效果', 'wpavatar' ); ?></h3>
				<?php echo wp_kses_post( self::generate_preview( 'circle', 45, 5 ) ); ?>
				<p class="description"><?php esc_html_e( '预览显示使用圆形头像样式', 'wpavatar' ); ?></p>
			</div>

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
										<li><code>show_names</code> - <?php esc_html_e( '是否显示用户名（true/false）', 'wpavatar' ); ?></li>
									</ul>
								</td>
								<td><code>[wpavatar_latest_commenters number="10" size="50" show_names="true"]</code></td>
							</tr>
							<tr>
								<td><code>[wpavatar_latest_users]</code></td>
								<td><?php esc_html_e( '显示最新注册的用户头像', 'wpavatar' ); ?></td>
								<td>
									<ul>
										<li><code>number</code> - <?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></li>
										<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
										<li><code>show_names</code> - <?php esc_html_e( '是否显示用户名（true/false）', 'wpavatar' ); ?></li>
									</ul>
								</td>
								<td><code>[wpavatar_latest_users number="12" size="40" show_names="true"]</code></td>
							</tr>
							<tr>
								<td><code>[wpavatar_random_users]</code></td>
								<td><?php esc_html_e( '显示随机用户头像', 'wpavatar' ); ?></td>
								<td>
									<ul>
										<li><code>number</code> - <?php esc_html_e( '显示的用户数量', 'wpavatar' ); ?></li>
										<li><code>size</code> - <?php esc_html_e( '头像大小（像素）', 'wpavatar' ); ?></li>
										<li><code>show_names</code> - <?php esc_html_e( '是否显示用户名（true/false）', 'wpavatar' ); ?></li>
									</ul>
								</td>
								<td><code>[wpavatar_random_users number="12" size="40" show_names="false"]</code></td>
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
				<h4><?php esc_html_e( '使用场景', 'wpavatar' ); ?></h4>
				<p><?php esc_html_e( '这些简码非常适合用于：', 'wpavatar' ); ?></p>
				<ul style="list-style-type: disc; margin-left: 20px;">
					<li><?php esc_html_e( '侧边栏挂件：展示活跃评论者和用户', 'wpavatar' ); ?></li>
					<li><?php esc_html_e( '文章底部：增强社区感并鼓励互动', 'wpavatar' ); ?></li>
					<li><?php esc_html_e( '关于页面：展示您的社区成员', 'wpavatar' ); ?></li>
					<li><?php esc_html_e( '会员页面：显示最新加入的会员', 'wpavatar' ); ?></li>
				</ul>
				<p><strong><?php esc_html_e( '提示：', 'wpavatar' ); ?></strong> <?php esc_html_e( '您可以将这些简码与其他WordPress挂件组合使用，创建更丰富的社区展示。', 'wpavatar' ); ?></p>
			</div>
		</form>

		<style>
		.wpavatar-preview-grid {
			display: flex;
			flex-direction: column;
			gap: 20px;
			margin-top: 15px;
		}
		.preview-section {
			background: #fff;
			border: 1px solid #ddd;
			border-radius: 5px;
			padding: 15px;
		}
		.preview-section h4 {
			margin-top: 0;
			margin-bottom: 15px;
			border-bottom: 1px solid #eee;
			padding-bottom: 10px;
		}
		.wpavatar-preview-commenters {
			display: flex;
			align-items: center;
			gap: 0;
		}
		.wpavatar-preview-commenters .preview-item {
			margin-right: -15px;
		}
		.wpavatar-preview-users {
			display: flex;
			flex-wrap: wrap;
			gap: 15px;
		}
		.wpavatar-preview-users .preview-item {
			display: flex;
			flex-direction: column;
			align-items: center;
			text-align: center;
		}
		.preview-avatar {
			margin-bottom: 5px;
		}
		.preview-name {
			font-size: 12px;
			margin-top: 5px;
			max-width: 80px;
			overflow: hidden;
			text-overflow: ellipsis;
			white-space: nowrap;
		}
		</style>
		<?php
	}
}
