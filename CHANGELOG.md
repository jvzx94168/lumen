# Changelog · 更新日志

本文档记录 **Lumen** 主题的版本变更，格式参考 Keep a Changelog。

## [1.0.12] - 2026-12-25

内容运营、查阅提效与兼容性汇总版本（含置顶/相关文章链接修复及目录滚动偏移修复）；新增 `stickyPosts` 与 `showRelated` 两个可选配置项，可直接覆盖 `v1.0.11`。

### 新增 (Added)
- **首页文章置顶（`stickyPosts`）**：后台填写英文逗号分隔的文章 CID（如 `66, 68`），无需改动数据库结构即可在首页第 1 页顶部按指定顺序展示（标题前附克制的「置顶」徽章）；主列表与 Ajax 翻页自动跳过已置顶 CID 避免重复出现（归档页与 RSS 保持时间倒序）。
- **文末「相关文章」推荐（`showRelated`）**：可选开关（默认启用），在文章页底部展示最多 4 篇相关内容（优先按共同标签重叠数排序，不足时按同分类补齐，自动排除加密文章；计数排序在 PHP 层完成，兼容 MySQL 8 `ONLY_FULL_GROUP_BY` / PostgreSQL / SQLite）。
- **管理员专属「编辑」快捷按钮**：仅在已登录且具备编辑权限（管理员/编辑或作者本人）时，在文章、独立页面及归档/友链/轻语页面底部显示 `编辑` 胶囊按钮，一键跳转 `write-post.php` / `write-page.php`，普通访客不可见。
- **全局快捷搜索（`/` 或 `Ctrl/Cmd + K`）与关键词高亮**：非输入框聚焦及灯箱未打开时可直接唤起搜索框并全选输入（移动端同步展开抽屉菜单），按 `Esc` 收回；搜索结果标题与摘要匹配词自动包裹 `<mark class="search-hl">` 柔和高亮（安全跳过标签、属性、实体及代码块）。
- **归档页实时筛选框**：`page-archives.php` 顶部新增多关键词 AND 实时过滤框，即时匹配标题与日期、自动隐藏空年份并更新匹配篇数（移动端 `16px` 防缩放，打印模式自动隐藏）。

### 修复 (Fixed)
- **修复点击目录/锚点后高亮错位到上一小节及双倍顶部留白的问题**：移除 `.post-content h2, h3, h4` 与 `.post-content .code-block` 上重复叠加的 `scroll-margin-top`（`html { scroll-padding-top }` 仅作原生锚点定位）；将目录跳转、`#` 锚点与折叠代码块回视全部由 `scrollIntoView` 改为基于 `window.scrollTo` 的精确像素计算 `scrollToElement()`（彻底免疫旧样式/`CustomCSS` 残留的 `scroll-margin-top` 与浏览器子像素/兼容差异），`HeadFixed=0` 时自动对齐为 `18px`；同时为 TOC / `#` 锚点点击增加平滑滚动目标锁定并过滤触控板点击后的微弱惯性 `wheel` 抖动（主动滚轮、触摸、滚动键、拖动滚动条、`hashchange` 或顶/底按钮立即解锁）。
- **修复 Typecho 1.3.0 下置顶文章与相关推荐链接指向当前页/首页的问题**：新增 `lumen_is_valid_content_link()` 与 `lumen_hydrate_content_row()`，优先通过 `Helper::widgetById('Contents', $cid)` 读取对象属性 `->permalink` / `->hidden` / `->categories`（并按需补全分类链接），异常时依次回退至独立别名 `Widget_Abstract_Contents@lumen_row_{cid}` 与 `Router::url()`，统一覆盖置顶、相关文章、侧边栏列表、轻语与友链「更多…」入口并拦截空 `href` 输出。
- **修复短页面目录初始高亮误指末尾与减少动态效果一致性**：为目录底边判定增加 `scrollable > 60` 保护；抽离全局 `getScrollBehavior()` 统一应用于目录跳转、`#` 锚点、长代码块折叠回视与顶/底按钮。

### 优化与合并 (Changed & Refactored)
- **合并文章列表渲染与操作栏**：抽离 `lumen_list_context()`、`lumen_render_list_card()` 与 `lumen_render_post_actions()` 统一服务首页、归档、置顶卡片及各独立页面，消除重复模板代码。
- **静态资源自动防缓存（不升版本号）**：`lumen_asset_url()` 在本地文件存在时自动附加 `filemtime`（`?ver=1.0.12.<mtime>`），替换文件后即可强制刷新浏览器与 CDN 缓存。
- **列表页性能与配置收敛**：新增 `lumen_prime_views_cache()` 批量预热阅读量（单次 `IN` 查询消除 N+1），为 `lumen_find_contents()` 增加请求级静态缓存；抽离 `lumen_meta_defaults()` 修复多处硬编码默认键漂移，并新增 `lumen_get_prop()` 兼容 Typecho 1.1/1.2/1.3 魔法属性读取。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.12`，同步更新 `README.md` 配置表与特性说明。

## [1.0.11] - 2026-12-25

快捷导航与文章底部微操作补充版本，新增 1 个可选开关 `scrollBottom`（默认启用），可直接覆盖 `v1.0.10`。

### 新增 (Added)
- **对称的「回到底部」快捷按钮（`scrollBottom`）**：后台「外观 → 设置外观」新增 `scrollBottom` 开关（默认启用），在右下角工具栏提供与 `#back-to-top` 对称的向下箭头按钮；短页面（可滚动高度 `≤ 300px`）自动隐藏占位、接近底部（距底 `≤ 240px`）平滑淡出并移除 Tab 焦点；同时尊重 `prefers-reduced-motion` 并监听窗口缩放与代码块折叠/展开实时更新状态。
- **文章末尾「复制链接」与「打印 / PDF」轻量按钮**：仅在文章详情页 `post.php` 底部呈现克制的细边框胶囊按钮，一键复制纯净文章永久链接（`✓ 已复制` 微反馈，兼容 HTTP/HTTPS）或直接调用 `window.print()`，打印模式自动隐藏。

### 修复与优化 (Fixed & Changed)
- **修正移动端/紧凑模式下目录面板与工具按钮的定位重叠**：将 `.toc-mobile-panel` 移至 `.corner-tools` 左侧并对齐底部边距，避免多个快捷按钮同时出现时相互遮挡；补充 iOS `env(safe-area-inset-*)` 安全区适配。
- **升级 Favicon 标签写法**：`header.php` 从旧式 `rel="shortcut icon"` 升级为标准 `rel="icon"`，自动按路径后缀（`.svg` / `.png` / `.ico` / `.webp`，忽略 `?` 查询参数）补全 `type` 属性并过滤纯空白地址。
- **长代码块折叠后即时同步滚动状态**：点击展开/收起长代码块后立即刷新阅读进度条与顶部/底部快捷按钮状态。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.11`，同步更新 `README.md` 配置表与特性说明。

## [1.0.10] - 2026-12-25

稳定性收尾与阅读细节汇总版本，在 `metaOptions` 中新增 1 个可选子项 `showUpdated`（无新增独立表单），可直接覆盖 `v1.0.9`。

### 新增 (Added)
- **文章/独立页面最后更新日期改为可选开关（`showUpdated`）**：在 `metaOptions`（「文章元信息与空状态净化」）内新增 `showUpdated` 子项，统一由 `lumen_updated_date()` 驱动并覆盖 `post.php` 与 `page.php`（仅非加密且修改时间晚于发布时间超过 24 小时时输出 `更新于 YYYY-MM-DD`）。新安装默认勾选；从旧版升级的站点因已保存旧配置数组，按需前往后台勾选保存即可。
- **键盘与阅读排版细节汇总**：
  - 补充 `:focus-visible` 键盘焦点环（点击不显示外框，Tab 切换清晰可见，并适配 `#search` 与代码块工具栏按钮防裁切）；
  - `.table-wrap` 外层新增 `.table-shell`，窄屏表格实际产生横向溢出时左右边缘显示极淡渐隐提示（随滚动与窗口缩放实时更新）；
  - 新增 `<kbd>` 按键排版样式，适配浅色与暗黑模式；
  - 新增移动端 `<meta name="theme-color">`（`#fafafa` / `#0f131a`），在首帧初始化、手动切换与系统主题变更时实时同步。

### 修复 (Fixed)
- **修复暗黑模式打印 / 导出 PDF 低对比度问题**：在 `@media print` 内强制重置浅色 CSS 变量（覆盖 `:root[data-theme="dark"][data-accent]` 权重），将代码块与 Highlight.js 语法配色切换为白底深字，移除图片暗色滤镜与表格渐隐遮罩，并放开宽表横向打印溢出。
- **对齐归档页与页脚日期的站点时区**：`page-archives.php` 与 `footer.php` 改为使用 `gmdate(..., $ts + (int)$this->options->timezone)`，避免 UTC 服务器下深夜文章跨日或跨年偏移。
- **过滤常见爬虫/脚本对阅读量的虚增**：`lumen_track_post_views()` 新增常见 Bot / 爬虫 UA 判断（`bot` / `spider` / `crawl` / `curl` / `wget` 等），避免无 Cookie 抓取重复计入阅读次数。

### 优化 (Changed)
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.10`，同步更新 `README.md` 说明。

## [1.0.9] - 2026-12-25

解析与渲染兼容修复版本，**零后台配置变更**，可直接覆盖 `v1.0.8`。

### 修复 (Fixed)
- **修复多条 Callout 合并时 `[!INFO]`、`[!TIP]`、`[!WARNING]` 原样显示在正文的问题**：升级 `enhanceCallouts()`，自动识别并拆分同一 `<blockquote>` 内跨 `<p>` 或经 `<br>` / 换行分隔的多个提示块标记（保护 `<code>` / `<pre>` 不误拆）；兼容无 `<p>` 包裹、HTML 实体方括号（`&#91;` / `&#93;`）、`&nbsp;` / 零宽空格及中英文冒号（`:` / `：`）写法。
- **修复正文裸 URL 与未解析 `[https://...](https://...)` 不生成超链接的问题**：新增服务端 `lumen_auto_link()`（挂载至正文、摘要与轻语渲染，位于 `lumen_href_open()` 之前），安全跳过 `<pre>`、`<code>`、`<a>`、`script`、`style`、`textarea` 及 HTML 标签属性，智能剥离句末标点并保留 `&amp;` 实体与成对括号，同时兼容中文弯引号 `“”` 包裹的 URL。

### 优化 (Changed)
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 版本标识至 `1.0.9`，并补充 `README.md` Callout 书写提示。

## [1.0.8] - 2026-12-24

图片阅读与移动端导航细节优化版本，**零后台配置变更**，可直接覆盖 `v1.0.7`。

### 新增 (Added)
- **轻量原生图片灯箱**：正文图片支持点击放大预览（纯原生 ES5、懒创建单例弹窗，支持点击遮罩/大图/关闭按钮、`Esc` 与浏览器回退关闭，打开时锁定背景滚动并还原焦点）；自动识别指向图片文件的 `<a>` 链接以预览原图，并排除友链图标、打赏二维码、外链跳转图与 `data-no-lightbox` 图片；灯箱大图保持原色不降亮，打印模式自动隐藏。

### 修复与优化 (Fixed & Changed)
- **优化移动端抽屉菜单与分类排版**：调整 `#nav` 与 `.nav-menu` 垂直间距节奏，统一菜单项对称内边距；修复非链接分组标签（如「分类」）在当前分类页下显示大面积深色背景块且文字颜色被覆盖、与下方胶囊紧紧贴合的问题，改为柔和强调色文字并拉开 `8px`（文字间距 `18px`）呼吸感；新增当前激活子分类/子页面胶囊高亮（`li > ul li.current > a`）。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.8`，同步更新 `README.md` 图片灯箱说明。

## [1.0.7] - 2026-12-24

实用功能与时效补齐版本，无新增表单项，保持原有配置默认行为不变，可直接覆盖 `v1.0.6`。

### 新增 (Added)
- **侧边栏热门文章支持按阅读量排序**：`sidebarBlock` 中的 `ShowHotPosts` 调整为「热门文章」，紧跟新增缩进子项 `SortHotByViews`（「↪ 热门文章改为按阅读量排序」）；未勾选时维持原按评论数排序，勾选后按 `views DESC, created DESC` 排序，查询前自动校验 `views` 列并在不可用时安全回退至 `commentsNum`。
- **文章页「更新于」时效提示**：非加密文章的修改时间晚于发布时间超过 24 小时时，在 `.post-meta` 发布日期旁自动输出 `更新于 YYYY-MM-DD`（按站点 `timezone` 偏移换算日期，`datetime` 使用标准 UTC ISO 8601）。

### 修复 (Fixed)
- **恢复 RSS 2.0 / Atom 自动发现标签**：从 `header.php` 的 `$this->header()` 过滤参数中移除 `rss2` 与 `atom`，便于 RSS 阅读器直接通过站点首页地址识别订阅源。

### 优化 (Changed)
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 版本标识至 `1.0.7`，并同步更新 `README.md` 说明。

## [1.0.6] - 2026-12-24

写作表达增强版本，**零后台配置变更**，可直接覆盖 `v1.0.5`。

### 新增 (Added)
- **温和的 Markdown 提示块（Callout）**：原生识别正文引用中的 `> [!NOTE]`、`> [!INFO]`、`> [!TIP]` 与 `> [!WARNING]`（不区分大小写），渲染为低饱和度图标提示卡片，兼顾浅色与暗黑模式对比度，支持无 JS 时优雅退化为普通引用块；打印模式补充 `break-inside: avoid` 避免跨页截断。

### 优化 (Changed)
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.6`，自动刷新静态资源缓存。
- `README.md` 补充 Callout 语法示例与特性说明。

## [1.0.5] - 2026-12-24

代码块体验进阶版本，新增 1 个可选开关 `codeFold`（默认开启），保持 `index.php` `@link https://jvzx.de` 同步，可直接覆盖 `v1.0.4`。

### 新增 (Added)
- **代码块工具栏微光圆点**：语言标签左侧新增 `6px` 圆点（`.code-lang-dot`），使用 `--accent-marker` 保证浅色/极简灰主题在深色终端底色上依然清晰；暗黑模式联动 `--accent-glow` 微光。
- **复制状态微反馈**：点击复制按钮后切换为柔绿 `✓ 已复制`（失败时切换为柔红 `复制失败`），并清理上一次定时器以防快速连点提前复位。
- **长代码块自动折叠（`codeFold`）**：后台「外观 → 设置外观」新增 `codeFold` 开关（默认启用），仅对高度 `> 480px` 且不少于 `22` 行的长代码块生效，底部提供渐隐遮罩与「展开全部 / 收起代码」按钮；收起且代码块顶边被遮挡时自动平滑回视（附 `scroll-margin-top` 避让固定顶栏）；复制按钮始终复制完整代码，打印模式自动展开全文。

### 优化 (Changed)
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.5`，自动刷新静态资源缓存。
- 同步更新 `README.md` 中的代码块特性说明与 `codeFold` 配置项。

## [1.0.4] - 2026-12-24

阅读导航微交互版本，**零后台配置变更**，保持 `index.php` `@link https://jvzx.de` 同步，可直接覆盖 `v1.0.3`。

### 新增 (Added)
- **桌面悬浮目录滑轨指示条**：为右侧悬浮目录（`.post-toc-list`）新增纵向平滑滑轨指示条（`.post-toc-indicator`），随阅读滚动柔和追踪当前小节（暗黑模式联动 `--accent-glow` 微光，窄屏拉宽后自动同步位置）。
- **小节标题 `#` 锚点复制**：单篇文章的 `h2`/`h3` 标题悬停时淡入 `#` 锚点链接，点击即可平滑定位并复制完整小节 URL（柔绿 `✓` 短暂反馈；移动端与打印模式自动隐藏，且目录文本自动过滤锚点字符，不污染目录）。

### 变更 (Changed)
- 移除 `README.md` 中的「开源协议与声明」小节，保留「署名与鸣谢」并将作者链接（`https://jvzx.de`）与项目仓库链接归并至该小节末尾；同步补充目录滑轨与锚点复制说明。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.4`，自动刷新静态资源缓存。

## [1.0.3] - 2026-12-24

轻量体验优化版本，**零后台配置变更**，可直接覆盖 `v1.0.2`。

### 优化 (Changed)
- **放缓并柔化明暗切换过渡**：将 View Transitions 圆形扩散动画从 `420ms`（急促起手 `cubic-bezier(0.22, 1, 0.36, 1)`）调整为 `680ms` 平滑缓动（`cubic-bezier(0.4, 0, 0.2, 1)`），补充 `fill: "forwards"` 与 `2px` 半径余量防止收尾闪烁或边角裁切，回退清理延时同步调至 `760ms`；不支持 View Transitions 的浏览器 `body` 配色过渡同步放缓至 `0.45s`。
- **更新主题后台作者链接**：将 `index.php` 头部 `@link` 调整为 `https://jvzx.de`（同步更新 `README.md` 作者链接，页脚主题链接继续指向 GitHub 仓库）。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.3`，自动刷新静态资源缓存。

## [1.0.2] - 2026-12-24

轻量视觉打磨版本，**零后台配置变更**，可直接覆盖 `v1.0.1`。

### 优化 (Changed)
- **暗黑模式克制微光**：新增 `--accent-glow` 变量并联动全部 4 套强调色，仅在暗黑模式下为顶部阅读进度条、滚动后顶栏底边、目录当前高亮项及悬停工具按钮补充极淡微光；浅色模式保持利落无光晕。

### 新增 (Added)
- **原生 View Transitions 圆形扩散换肤**：点击顶栏明暗切换按钮时，以按钮为中心柔和扩散切换（不支持的浏览器及开启 `prefers-reduced-motion` 时自动回退为原有渐变，并加入连点序列保护防止状态残留）。
- **纯 CSS 极淡几何点阵**：以 `radial-gradient` + 渐隐遮罩点缀在 404 错误页与页脚顶端，呼应 `screenshot.png` 视觉风格（正文阅读区保持纯色干净背景，打印模式自动隐藏）。
- 提升 `LUMEN_VERSION`、`index.php`、`lumen.css` 与 `lumen.js` 至 `1.0.2`，自动刷新静态缓存。

## [1.0.1] - 2026-12-24

### 修复 (Fixed)
- **后台「设置外观」页截断**：转义 `functions.php` 中 `themeConfig()` 标题与选项内的原始 `<style>` 与 `<!--more-->` 标签为 `&lt;style&gt;` 与 `&lt;!--more--&gt;`，避免被浏览器解析为未闭合样式标签或注释。
- **右下角目录按钮（`#toc-mobile-btn`）空显示与缓存失效**：
  - 提高 `lumen.css` 中 `.tool-btn.toc-mobile-btn` 选择器权重，防止被 `.tool-btn { display: inline-flex; }` 覆盖；
  - 在 `footer.php` 中为 `#toc-mobile-btn` 增加默认 `hidden` 属性，仅在 `lumen.js` 检测到 `>= 2` 个 `h2`/`h3` 标题、生成面板并绑定点击事件后才移除 `hidden` 并添加 `.is-ready`；
  - 为 `list.scrollTo` 增加 `clientHeight > 0` 与旧浏览器降级保护；
  - 提升 `LUMEN_VERSION` 至 `1.0.1`，自动刷新浏览器与 CDN 对 `lumen.css` / `lumen.js` 的缓存。

## [1.0.0] - 2026-12-24

Lumen 首个独立发布版本，基于上游项目 [Initial v2.5.5](https://github.com/jielive/initial)（2023-02-20）完成全面架构重构、静态审计与体验升级。

### 新增 (Added)
- **独立静态资源架构**：样式与脚本全部迁入 `assets/css/lumen.css` 与 `assets/js/lumen.js`，从根源避免向数据库 `typecho_options` 写入大段 CSS/JS 触发 `Database Query Error`。
- **设计令牌与 4 套强调色预设**：内置科技蓝（默认）、墨青、靛紫、极简灰，统一联动标题竖条、链接、引用块、目录高亮与按钮颜色。
- **无闪屏深浅色模式**：`<head>` 内同步初始化 `data-theme`，支持「跟随系统 / 默认浅色 / 默认暗黑」与访客手动切换记忆。
- **固定毛玻璃顶栏与阅读进度条**：动态同步 `--header-offset`，并在暗黑模式滚动状态下提供极淡微光边线；新增顶部 `2px` 强调色进度条。
- **精细化头部品牌分工**：拆分「头部可见副标题（`headerSubtitle`）」「首页浏览器标签副标题（`subTitle`）」与站点 SEO 描述。
- **自适应双形态文章目录（TOC）**：宽屏且右侧留白充足时悬浮右侧；窄屏或用户设置超宽 `contentWidth` 时自动切换为右下角目录按钮与面板，支持 `Escape` 关闭。
- **固定顶部工具栏的代码块**：用 `.code-block` 包裹 `<pre>`，横向滚动长代码时语言标签与一键复制按钮始终固定在右上角（附非 HTTPS 降级兼容）。
- **移动端紧凑抽屉**：左对齐下拉抽屉 + 毛玻璃蒙层 + 内联圆角胶囊分类（兼容三级嵌套分类）；搜索框、密码框与评论框统一 `16px` 字号与 `enterkeyhint="search"`，杜绝 iOS 唤起键盘自动缩放。
- **原生 PHP 净化与打印样式**：确定性支持 `<!--more-->` 手动摘要、预计阅读时长估算、友链图标失败回退（`✦`）、空状态净化开关（隐藏「暂无评论」「评论已关闭」「标签: none」）及精简 `@media print` 打印布局。
- **全新原创标识与封面**：`800×450` PNG 预览图 `screenshot.png`（深灰圆角几何双短线与蓝点徽章）。

### 变更 (Changed)
- 全部标识符、常量、函数、CSS/JS 命名空间与 Cookie 键名统一为 `Lumen` / `lumen_*`（如 `LUMEN_VERSION`、`Lumen_Widget_Comments_Recent`、`lumen_views`、`lumen-theme`、`window.LUMEN_CONFIG`）。
- 外部 CDN 与备案链接升级为 `https://`，仅在显式开启 Highlight.js / Pjax / Ajax 翻页时按需加载。
- 阅读量 Cookie 上限保留最近 100 篇文章，防止 Cookie 膨胀；`themeInit` 在响应头发出前完成计数并缓存，减少重复查询。
- 归档、友链、轻语与 404 模板完成现代排版重构；页脚标注维护仓库 [jvzx94168/lumen](https://github.com/jvzx94168/lumen)。

### 修复 (Fixed)
- **阅读量写 Cookie 隐患**：将 `Typecho_Cookie::set` 从文章正文输出阶段迁至 `themeInit`，并补充 `headers_sent()` 保护及 PostgreSQL / SQLite 建列引号兼容。
- **友链匿名写库隐患**：移除 `lumen_links()` 在 GET 请求中自动 `INSERT` 数据表的逻辑，避免并发重复行或只读库报错，并强化 URL 协议校验。
- **摘要 `<!--more-->` 确定性截取**：改为基于 `content` 按 `<!--more-->` 分割并调用 `fixHtml` 补全闭合标签，同时应用 `AttUrlReplace`。
- **HTML 压缩正则缺陷**：改用非贪婪注释匹配与 `\b` 边界标签跳过（保护 `pre`/`textarea`/`script`/`style`/条件注释），改用独立输出缓冲标志避免干扰 Typecho 核心缓冲。
- **Pjax 与 Ajax 交互缺陷**：拦截 `e.isDefaultPrevented()` 防止空搜索回车触发空请求；改用 `DOMParser` 解析翻页 HTML；修复从文章页 Pjax 返回首页后 `ajaxload.auto` 失效、高亮重复执行、`aria-expanded` 与导航高亮未同步及退出/后台链接被拦截的问题。
- **背景音乐队列缺陷**：修复 `canplay` 重复入队与全部失效时无限循环报错的问题。
- **轻语模板与评论边界**：修复编辑者在轻语页点击回复再取消时丢失表单 `action` 的问题；修复嵌套轻语回复 `flex-wrap` 导致正文换行错位的问题；补充 `TypechoComment` 空元素保护与待审核提示暗黑配色。
- **CSS 细节修复**：修复桌面三级下拉菜单悬停缝隙、移动端打赏二维码左侧裁切、暗黑模式下友链小图标被降亮、`post-near` 长标题撑爆网格及 `GravatarUrl` 键名类型问题；补充旧版 Safari `matchMedia.addListener` 与 `inset` 降级。

### 移除 (Removed)
- 移除已不稳定的 `Staticfile` 公共资源源与失效风险较高的七牛 Gravatar 源。
- 移除原版加密文章对 `#token` 隐藏域与 jQuery 抖动脚本的强耦合，改用标准表单提交。
- 移除服务器端 `createCatalog` / `getCatalog` 内联锚点脚本。

### 升级与迁移提醒
- 从旧版 Initial 或后台注入补丁方案迁移时，请在后台清空「自定义样式」与「底部自定义内容」中原有的大段 CSS/JS，仅保留统计代码等极简片段。

---

## 上游基线 (Upstream Baseline)

- **Initial v2.5.5**（2023-02-20）及更早版本历史（2018-09-04 起），作者：**JIElive**。
- 上游仓库：[https://github.com/jielive/initial](https://github.com/jielive/initial)（原发布站：[https://www.offodd.com/](https://www.offodd.com/)）。
