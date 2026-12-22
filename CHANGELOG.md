# 更新日志（文派头像 WPAvatar）

## [1.9.7] - 2026-12-22

### 新增与修复
- 保持 WordPress.org 官方更新通道策略（主文件不声明自定义 `Update URI` 头），补齐 `wenpai-plugin.json`、`AGENTS.md`、`scripts/gate.sh`、`README.md` 与 `SECURITY.md`。
- 生成完整 `languages/wpavatar.pot` 翻译模板（覆盖 350+ 条可翻译字符串）。
- 完善 `uninstall.php` 在单站点与多站点环境下的 `wpavatar_*` 临时缓存与定时任务清理。
- 修复启用文派聚合菜单时的后备菜单重复注册问题。

## [1.9.6] - 2026-11-18

### 修复与安全加固
- 修复多站点与单站点激活兼容性问题，加固自定义域名白名单、本地缓存目录边界与软链接校验。
