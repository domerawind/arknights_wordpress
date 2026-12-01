# Arknights Terminal (`arknights-terminal` v1.1.0) 上线与迁移指南

本主题为 `https://d-w.fun/`（`tencent` 生产节点）定制，依据目录下 [arknights.md](arknights.md) 游戏内终端 UI 规范设计，并已在内网 `ubu` 隔离 Docker 测试节点完成全功能与多分辨率视觉回归测试。

---

## 一、交付物清单

- 主题源码目录：`arknights-terminal/`（当前版本 `1.1.0`）
- 发行安装包：`dist/arknights-terminal.zip`（可直接上传 WordPress 后台安装）
- 隔离测试环境：`http://<staging-host>:8088`（位于测试主机隔离 Docker Compose 目录 `~/docker/arknights-wp-test/`，使用临时测试凭证验证，与生产库隔离）

---

## 二、功能保留与取舍说明

### 已完整保留并兼容的原站点核心功能
1. **文章列表与分类体系**：支持「战术图文卡片 (`dossier`，对应原 `imageflow`)」与「紧凑日志清单 (`compact`，对应原 `standard`)」双模式；保留置顶标记、分类快速筛选、无 `/category/` 前缀 URL 重写规则（含旧链接 301 重定向）及分类封面图读取（`z_taxonomy_image*`）。
2. **缓存安全的浏览量与点赞**：直接读写原有 `views` 与 `specs_zan` postmeta；浏览量与点赞走 `admin-ajax.php` 异步更新，兼容 `tencent` 上的 Nginx `fastcgi_cache dwblog`。
3. **无刷新分页（AJAX Load More）与站内全屏检索**：纯原生 ES6 实现，支持 `/` 快捷键唤起搜索终端。
4. **完整评论系统**：支持 5 级嵌套评论、AJAX 无刷新提交、**私密评论（保留 `_private` 元数据及收发双方/管理员可见逻辑）**、防自动提交「打卡」验证、可选纯汉字校验、评论者系统/浏览器技术标签、国内 Gravatar 加速源（Cravatar/WeAvatar/V2EX）及管理员快捷删除。
5. **专用页面与插件兼容**：
   - 保留 `page-archive.php`（时间轴归档）、`page-links.php`（友链目录）、`page-shuo.php`（说说时间线及 `shuoshuo` CPT）；
   - 兼容 `Maika Gallery`（摄影/生活记录页）、`Enlighter`（代码高亮）、`WP Editor.md`、`Simple Embed Code`（`#bbtalk` 霜风哔哔）、`Font Awesome 4 Menus` 及 `e-aplayer`（暗色适配，默认折叠态隐藏浮层遮挡歌词）；
   - 新增面向 26–36 张胶片多图文章的**原生高清画廊灯箱**（键盘左右切换与 `01 / 36` 计数）及**自动吸顶目录（TOC）**。
6. **页脚与合规遥测**：支持 `{{YEAR}}` 动态版权、ICP 备案号、公安联网备案号及 `/layouts/beian.png`、自 `2021-02-10` 起的建站运行天数及 Sitemap 链接。

### 主动取舍的次要功能
- 舍弃内置 Live2D 看板娘与主题内置全局音乐条；
- 舍弃鼠标点击烟花/拖尾特效、切标签页卖萌标题与禁用右键脚本（便于技术博客代码阅读与复制）。

---

## 三、生产环境 (`tencent` / `https://d-w.fun/`) 上线步骤

> ⚠️ **注意**：在确认上线前，当前 `tencent` 服务器未被修改过任何文件或数据库记录。

### 1. 上传并启用主题
方式 A（WordPress 后台）：
1. 登录 `https://d-w.fun/` 后台（通过您的隐藏登录入口）。
2. 进入 **外观 -> 主题 -> 添加新主题 -> 上传主题**，上传 `dist/arknights-terminal.zip`。
3. 点击 **启用** `Arknights Terminal`。

方式 B（命令行 `scp` + `wp-cli`）：
```bash
scp dist/arknights-terminal.zip tencent:/tmp/arknights-terminal.zip
ssh tencent 'unzip -q -o /tmp/arknights-terminal.zip -d /var/www/www.domerawind.xyz/wp-content/themes/ && chown -R root:apache /var/www/www.domerawind.xyz/wp-content/themes/arknights-terminal && rm -f /tmp/arknights-terminal.zip'
ssh tencent 'cd /var/www/www.domerawind.xyz && wp --allow-root theme activate arknights-terminal'
```

### 2. 一键导入原 H-Siren 配置
启用主题后：
1. 进入 WordPress 后台 **外观 -> H-Siren 配置迁移**，点击 **立即导入 H-Siren 配置**（或命令行执行 `wp --allow-root eval 'print_r(ak_run_hsiren_migration());'`）。
2. 系统会自动读取 `optionsframework_h_siren_master` 中的头像、简介、7 项社交链接、微信/支付宝打赏码、列表与评论开关、ICP/公安备案及建站日期，不会删除原 H-Siren 配置（可随时切回原主题）。

### 3. 刷新固定链接与清理 Nginx FastCGI 缓存
1. 后台进入 **设置 -> 固定链接** 直接点击 **保存更改**（或 `wp --allow-root rewrite flush --hard`），确保无 `/category/` 前缀规则立即生效。
2. 触发生产环境 `dw-cache` 清理 Nginx 页面缓存：
```bash
ssh tencent 'touch /var/lib/dwblog/purge.flag'
```

### 4. 关于 `mu-plugins` 的兼容与可选清理
主题已内置两项自动防护，**直接切换即可零报错运行**：
- `dw-security.php` 第 40–48 行原将 `jquery` 硬编码指向旧主题不存在的 `/js/jquery-2.2.4.min.js`，新主题在 `inc/setup.php` 优先级 `1` 自动恢复 WordPress 核心自带的 `jquery`（使 Maika/Enlighter 正常工作）；
- `dw-modern.php` 注入的浅色主题暗红正文样式已在 `inc/setup.php` 优先级 `100` 自动注销（`wp_dequeue_style('dw-modern')`）。

待您确认新主题长期稳定运行后，可按需从 `tencent` 的 `/var/www/www.domerawind.xyz/wp-content/mu-plugins/` 中移除 `dw-modern.php` 与 `dw-security.php` 中的 `jquery-2.2.4.min.js` 遗留片段。

---

## 四、测试环境停机/清理指令（可选）

当您验收完毕不再需要 `ubu` 上的预览环境时，可执行以下命令彻底停止并回收容器卷：
```bash
ssh ubu 'cd /home/domerawind/docker/arknights-wp-test && docker compose down -v'
```
