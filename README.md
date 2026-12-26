<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".wordpress-org/og-1200x630-dark.png">
    <source media="(prefers-color-scheme: light)" srcset=".wordpress-org/og-1200x630.png">
    <img alt="文派头像（WPAvatar）" src=".wordpress-org/og-1200x630.png" width="100%">
  </picture>
</p>

# 文派头像（WPAvatar）

以初认头像（Cravatar）替代默认 Gravatar 源，为 WordPress 单站点与多站点网络提供高速稳定的头像分发、本地磁盘缓存、失效兜底与简码导航工具（当前版本 `1.9.7`）。

## 核心能力

- **多区域高速头像源**：默认接入 Cravatar 智能调度线路，兼容 SHA-256 与 MD5 摘要以及原生评论、BuddyPress 与 Ultimate Member。
- **安全本地磁盘缓存**：支持按周期缓存与定时自动清理，严格限制缓存目录位于 `wp-content` 内部并阻断软链接越界。
- **多站点网络策略**：支持全网统一锁定头像源或按项锁定网络配置，并与文派叶子自动协同。
- **菜单标签与简码**：支持导航菜单头像占位标签与 `[wpavatar]` 简码调用，满足常见社区与会员展示需求。

## 界面预览

![文派头像概览与解析校验台](.wordpress-org/screenshot-1.png)

## 运行要求

- WordPress 5.4 及以上（已测试至 7.2）
- PHP 7.4 及以上
- 支持单站点及多站点网络（`Network: true`）

## 安装与更新

1. 在 WordPress 后台进入「插件 → 安装插件」，搜索 `WPAvatar` 或上传安装包并激活。
2. 首次启用后无需额外配置即可自动切换至 Cravatar 头像源；如需调整缓存周期、默认兜底头像或多站点策略，可在「设置 → 头像」中进行配置。
3. 插件通过独立更新通道（`https://updates.wenpai.net`）提供版本检查与更新支持，卸载时自动清理插件生成的临时缓存与定时任务。

## 在线试用

无需本地部署，直接在浏览器中通过文派体验场（WordPress Playground）打开预装环境试用：

- [在文派体验场试用文派头像](https://play.wenpai.net/playground.html?blueprint-url=https://play.wenpai.net/blueprints/wpavatar.json&brand=wenpai)

## 相关链接

- 产品主页：https://wpcy.com/avatar
- 使用文档：https://wpcy.com/document
- 更新日志：https://wpcy.com/changelog/wpavatar
- 社区支持：https://meta.cyberforums.com/c/wenpai-org/2

## 本地验证

```bash
bash scripts/gate.sh verify-all
```

## 开源许可

本项目基于 [GPL-2.0-or-later](license.txt) 开源许可发布。
