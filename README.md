# PTAdmin Admin

`ptadmin/admin` 是 PTAdmin 的基础 Laravel 应用壳，用于通过 `composer create-project` 创建一个可直接进入安装向导的最小宿主。

仓库只负责 Laravel 应用入口、运行目录、宿主路由与扩展位置；后台认证、权限、Schema、插件生命周期、安装向导和已构建 Admin Shell 统一由 `ptadmin/core` 提供。这里不重复维护 Core 实现，也不再依赖历史 `ptadmin/admin`、`ptadmin/addon`、`ptadmin/schema` 或 Easy 包。

当前基础壳版本为 `v0.20.0`，依赖 `ptadmin/core:^0.20.0`，锁定 Core `v0.20.0`，配套官方 Shell `0.18.0`，支持版本检查、安全公告以及符合条件的 Core 和 Shell 在线更新。官方版本目录通过固定 HTTPS 接口读取，无需配置发行签名公钥。运行基线为 PHP `>=8.2 <9.0`、Laravel `>=12.68 <13.0`，不延续历史 Admin 内核的版本或旧运行环境支持。

0.20.0 配套 Shell 0.18.0。通知场景、渠道与内置模板改由代码注册，数据库保存模板覆盖、消息、接收人和投递记录。历史模板及其启停状态保留。旧 `biz_key` 不转换为事件幂等键。

从 0.19.0 升级前，请核对扩展兼容性，暂停通知写入并备份应用和整库。更新依赖后先执行 `php artisan migrate --force`，移除旧场景表和渠道表。已安装论坛的站点需随后更新论坛至 0.5.0，转换有回执的历史接收人。同步 Shell，执行 `php artisan ptadmin:sync` 和 `php artisan runtime:cache`，重启常驻进程，复核收件箱后恢复写入。非空通知表不支持直接回滚，迁移后回退需同时恢复整库和配套代码。

从 0.19.0 升级时，首次 `php artisan ptadmin:sync` 可能因旧资源仍引用已移除的字段而返回非零状态。备份后核对变更清单，确认两项资源都由业务迁移维护（`migration_owner=domain`），且通知表迁移已成功。只对实际列出且已核对的通知草稿执行以下命令，再重新同步。遇到其他资源变更请单独检查。

```bash
php artisan schema:publish admin.notification_messages --force
php artisan schema:publish admin.notification_templates --force
php artisan ptadmin:sync
```

通过官方在线更新的站点在原任务中核对并确认 Schema 变更，等待同步完成。首次安装没有这两项旧资源，无需强制发布。

0.19.0 使用集中注册的 Core 服务提供者，Laravel 自动发现唯一入口 `PTAdmin\Providers\PTAdminServiceProvider`。旧类已移除，手工登记过入口的项目请先改为新类名或恢复包自动发现。从 0.18.1 升级无需新增迁移。更新依赖后通过宿主 `post-autoload-dump` 脚本重建包发现缓存，同步 Shell 0.17.1 并重启常驻进程。

0.18.1 同步更新 Laravel 12、Symfony 7.4、Guzzle 7 等生产依赖的锁定版本。从 0.18.0 升级无需新增数据库迁移。已使用 Composer 二次开发的项目需要更新自己的锁文件，部署前运行 `composer audit --locked --no-dev` 并验证实际安装的依赖。

0.18.0 配套统一授权接口和数据范围编辑器。宿主和插件可注册会员验证、角色、任职和授权策略。已有权限中间件可继续使用，自定义查询仍需应用数据范围。从 0.17.2 升级无需新增迁移。

0.17.2 修复资源同步误停用后台配置的问题。手工升级前备份数据库并保留原 `resources/config.*.json`，先执行 `php artisan migrate --force` 添加配置定义来源，再执行 `php artisan ptadmin:sync`。旧配置的值和启停状态保持不变。遇到同名来源冲突时先核对原始定义，历史误停项需单独确认后恢复。

0.17.1 在安装迁移前检查同前缀的字典表和字典项表冲突。编辑导航时可以清空父级，局部更新保留未提交的字段。由 0.17.0 升级无需新增数据库迁移。

0.17.0 按需加载插件能力，支持公共、插件和资源级 Schema Hook，并缓存后台授权定义。新安装可跳过默认前台会员表，后续通过 `php artisan ptadmin:user:install` 补装。已有安装继续启用会员迁移。

升级前请备份并核对插件兼容性。独立 iframe 插件需升级至 Sparq SDK 0.9.0 并重新构建。升级后清理配置缓存，执行 `php artisan runtime:cache` 重建 Runtime 缓存，再重启常驻进程。多节点部署应共用授权缓存。

0.16.2 批量读取菜单、Schema 引用及字典选项，减少资源同步和树排序查询。新建模型时，Shell 和 Core 均按设计流程确定命名空间。

0.16.1 批量加载授权关联数据与角色来源，移除历史元数据兼容读取；配套 Shell 0.15.3 取消“其他操作”分组。新增授权元数据迁移，升级前备份数据库；CMS 废弃权限清理由 CMS 插件新版本独立交付。官方完整包与从 0.16.0 构建升级的补丁使用相同 Core 和 Shell。

0.15.1 修复新建模型时插件设计流程被命名空间过滤的问题，先选择设计流程，再自动确定其命名空间；后端同步校验设计流程权限。交付配套 Shell 0.15.1，无新增数据库迁移，并提供从正式 0.15.0 构建升级的精确来源补丁。

0.15.0 支持插件安装、插件更新和 Core 更新中的 Schema 变更确认续行，修复首次安装失败后的续装、表前缀误冲突和更新诊断丢失。

0.14.4 修复 Windows 路径匹配、主题及插件模板指令加载和安装流异常提示。官网交付完整安装包和 full 升级包，用户安装和后台更新无需 Composer；同时提供从官方 0.14.3 构建升级的精确来源 patch。未修改依赖的标准 Composer 安装可主动核验当前版本完整包，首次后台更新使用 full 并切换为生产依赖。后台 Core 更新仍要求 Unix 进程环境，Windows 或自定义依赖项目按 Composer 部署流程更新。部署后执行 `php artisan view:clear`，使用视图预编译时重新运行 `php artisan view:cache`；本版无新增迁移。

0.13.1 修复 Composer 包发现提前创建私有运行目录导致 Web 安装权限不足的问题；目录改为实际写入时创建，沿用 Shell 0.13.1，无新增迁移。历史 root 属主目录需部署人员修正属主，升级不自动更改权限。

0.13.0 新增 ptadmin Guard 和 AdminAuth 统一用户、角色与权限入口，支持 anyRole、hasPerm；同步导航可编辑规则和外链 view 授权，配套 Shell 0.13.1 直接新标签页打开外链。已有宿主必须显式增加 ptadmin-session Guard 配置，备份后执行迁移与资源同步；CMS 0.3.0 等仅声明兼容 Core 0.12.x 的插件须先升级至兼容版本。

0.12.2 修复安装向导的 HTTPS 请求、表单校验、断线执行、错误日志显示与环境配置持久化；在建库前检查前端发布目录权限，并保留安装数据库密码的首尾空格。从 0.12.1 升级无新增数据库迁移，沿用 Shell 0.12.0；已有失败安装的残留数据库与损坏配置不会被自动清理或覆盖。

0.11.0 提供通知批量发送、投递查询与认证回执接口。现有宿主升级时需备份并执行新增通知投递字段迁移，短信插件使用支持 Core 0.11.x 的版本。

## 创建应用

```bash
composer create-project ptadmin/admin your-project-name "0.20.0"
cd your-project-name
```

将 Web 根目录指向项目的 `public/`，并确保 PHP-FPM 用户可以写入以下位置：

- `.env`
- `addons/`
- `bootstrap/cache/`
- `public/`
- `storage/`

首次安装未指定后台入口时，生成首位为字母的 12 位随机小写字母和数字组合，不再添加固定的 `admin_` 前缀。安装失败重试和已有安装继续使用已保存的入口。

首次访问任意页面时，Core 会重定向到 `/__ptadmin__/install`。安装向导负责写入环境配置、生成 `APP_KEY`、创建应用身份和随机后台入口、执行迁移并发布 Admin Shell；不要在安装前手工执行 `key:generate` 或 `migrate`。

安装向导默认使用简体中文，语言区域为 `zh_CN`，与 Core 中文语言包目录一致。可通过 `APP_LOCALE` 显式选择语言，例如 `en`；`APP_FALLBACK_LOCALE` 默认是 `en`。已有应用若仍配置为 `zh-cn`，应改为 `zh_CN`，并在使用配置缓存时执行 `php artisan config:clear`；无需重新安装数据库。

## 应用边界

0.10.0 使用 Core 的 `PTAdmin\User\Models\User` 和 `UserIdentityInterface`；会员表、默认身份实现和失效事件由 Core 统一提供，基础壳不重复定义模型或建表迁移。宿主 `config/auth.php` 显式配置前台 `web` guard、`users` provider 及密码重置 broker，provider 使用 Core `User`。此配套调整随 0.10.0 交付。

宿主可在 `config/auth.php` 替换 `web` 对应 provider 的用户模型，或通过容器绑定替换 Core 会员接口，所有插件复用同一个实现。安装向导只创建后台创始人，不创建默认会员；本次不包含前台注册、登录页面。已有会员表与数据由迁移保留，使用自定义结构的宿主需提供适配器。

- `app/`：宿主业务代码与应用级扩展
- `addons/`：通过正常安装流程获得的插件实例
- `database/`：宿主自己的迁移和数据初始化
- `public/`：Web 根目录及安装后发布的后台、插件前端资源
- `routes/`：宿主公开页面和 API
- `templates/`：基础前台落地页，可由业务应用替换
- `tests/`：宿主启动、安装前隔离和基础路由契约

后台前端默认由 Core 随包提供并发布到 `public/{随机后台前缀}/`。业务应用前端应按应用模块协议发布到该目录的 `modules/app/`，插件前端发布到 `plugins/{code}/`；基础壳不内置 `app.ptadmin.com` 的前端源码工作区。

## 安装后的更新

创始人可在后台“系统信息 → 版本与更新”检查版本。有更高的兼容版本且环境允许时，点击“更新至 X.Y.Z”，确认后在任务中心查看进度。Core 更新前须完成数据库备份；更新期间应用会进入维护状态，成功后刷新后台。

官方完整安装包包含生产 vendor，无需 Composer 或 Node。保持官方依赖基线的项目使用完整包或精确来源补丁在线更新，需要 Unix PHP CLI、ZIP、进程能力及目录写权限；`PTADMIN_UPDATE_PHP_BINARY` 指定 PHP 路径。修改依赖后使用页面提供的 Composer 命令。Git/CI 交付、自定义 Shell 或受限环境继续使用项目部署流程，不通过调整权限或版本号绕过检查。

本版安装的是 Core 正式包携带的 Shell `0.18.0`，包含依赖基线和更新资格说明、完整包与补丁更新进度，以及自定义依赖的 Composer 指引。安装产物与官方 Shell 构建包使用同一文件摘要，避免宿主预览已更新而新安装仍使用旧界面。重新安装最新版后，没有更高版本时不显示更新按钮。验证升级流程须使用更高的正式目标版本。

## 开发与测试

```bash
composer install
composer test
```

安装完成前，Provider、路由和业务构造函数不得读取业务数据库。安装状态只由 `storage/app/ptadmin/install/` 中的文件状态管理；应用业务代码应继续遵守这一启动边界。

完整安装与升级产物由 `scripts/build-release.php` 在干净正式标签上构建。打包机需要 Composer，生成 install/full 和可选精确来源 patch；用户运行期间不调用 Composer。参见聚合工作区 `ptadmin-docs/reference/official-application-packages.md`。
