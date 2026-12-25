<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".wordpress-org/og-1200x630-dark.png">
    <source media="(prefers-color-scheme: light)" srcset=".wordpress-org/og-1200x630.png">
    <img alt="文派头像（WPAvatar）" src=".wordpress-org/og-1200x630.png" width="100%">
  </picture>
</p>

# 文派头像（WPAvatar）

以初认头像（Cravatar）替代默认 Gravatar 源，为 WordPress 单站点与多站点网络提供高速稳定的头像分发、本地磁盘缓存、失效兜底与简码导航工具。

## 核心能力

- **多区域高速头像源**：默认接入 Cravatar 智能调度线路，兼容 SHA-256 与 MD5 摘要以及原生评论、BuddyPress 与 Ultimate Member。
- **安全本地磁盘缓存**：支持按周期缓存与定时自动清理，严格限制缓存目录位于 `wp-content` 内部并阻断软链接越界。
- **多站点网络策略**：支持全网统一锁定头像源或完整锁定全部配置，并与文派叶子自动协同。
- **菜单标签与简码**：支持导航菜单头像占位标签与 `[wpavatar]` 简码调用。

## 相关链接

- 产品主页：https://wpcy.com/avatar
- 使用文档：https://wpcy.com/document
- 社区支持：https://meta.cyberforums.com/c/wenpai-org/2

## 本地验证

```bash
bash scripts/gate.sh verify-all
```
