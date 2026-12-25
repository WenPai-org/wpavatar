# 更新日志（文派头像 WPAvatar）

## [1.9.7] - 2026-12-25

### 新增与更新
- 恢复文派更新通道声明 `Update URI: https://updates.wenpai.net`，补齐 `wenpai-plugin.json`、`AGENTS.md`、`scripts/gate.sh`、`README.md` 与 `SECURITY.md`。
- 升级内嵌双核依赖至 `wenpai-admin-ui v0.18.7` 与 `wenpai-plugin-core v0.4.5`，完成新后台界面、多站点 M1 锁项配置、演示数据与原生 S2 解锁门控接入。
- 新增 `wpavatar/status`（WordPress 6.9+ Abilities）与生态服务护栏，拆分核心运行类并将项目主页统一为 `https://wpcy.com/avatar`。
- 生成完整 `languages/wpavatar.pot` 翻译模板（覆盖 350+ 条可翻译字符串），更新 `zh_CN` / `zh_TW` 译文中的 `Cravatar.com` 域名。

### 修复
- 将 `load_plugin_textdomain` 移至 `init@1` 并延后 `SuiteRegistrar` 注册，修复启用文派聚合菜单时的后备菜单重复注册问题。
- 完善 `uninstall.php` 在单站点与多站点环境下的 `wpavatar_*` 临时缓存与定时任务清理。
- 修正发版打包清单，完整包含 `lib/wenpai-admin-ui` 与 `uninstall.php` 并排除开发脚本。

## [1.9.6] - 2026-11-18

### 修复与安全加固
- 修复多站点与单站点激活兼容性问题，加固自定义域名白名单、本地缓存目录边界与软链接校验。
