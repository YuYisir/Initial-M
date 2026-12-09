# Initial-M主题更新日志

## v3.6.0 (2026-12-09)

#### 1. 后台设置页目录导航
- **admin-settings.css / admin-settings.js**: 新增设置页左侧目录，按字段 name 归为 10 个分组，支持点击定位、滚动高亮、开关依赖置灰与窄屏抽屉
- **functions.php**: 仅在外观设置页输出目录样式与脚本；设置项按分组重排、命名统一，Google reCAPTCHA 链接替换移入广告设置

#### 2. 检查更新
- **functions.php**: 新增 `initialFetchLatestRelease()`，读取 GitHub Releases 最新版本，接口不可用时经 jsDelivr 读取版本常量兜底
- **functions.php**: 新增 `initialUpdateCache()`，结果缓存到选项表，避免频繁请求；后台展示当前版本、最新版本与更新说明

#### 3. 自定义导航按钮
- **functions.php**: 新增 `NavCustom` 与 `NavCustomPosition` 设置项
- **header.php**: 新增 `initialCustomNavItems()` 输出，支持 `名称|链接|blank` 格式，可选“首页之后”或“导航末尾”

#### 4. LOGO 显示高度
- **functions.php**: 新增 `logoSize` 设置项（8～50px），用于 LOGO 图片偏小时放大显示
- **header.php**: 按设置输出内联高度，宽度等比缩放，覆盖默认 `max-height:30px`

#### 5. 问题修复
- **functions.php**: 恢复默认设置改为直接把表单默认值写入配置，修复恢复后前台异常、必须再点保存才生效的问题
- **header.php**: 修复“固定侧边栏”开启后不生效
- **footer.php**: 修复 LazyLoad 关闭时输出孤立 `</script>`
- **page-archives.php**: 修复无文章时输出残缺 `</ul>`

#### 6. 资源与代码整理
- 静态资源统一迁入 `assets/css`、`assets/js`、`assets/img`，页面与 `functions.php` 引用同步更新
- 删除无用函数与冗余样式，清理注释与失效代码

> **完整对比**: [v3.5.0...v3.6.0](https://github.com/YuYisir/Initial-M/compare/v3.5.0...v3.6.0)

## v3.5.0 (2026-08-30)

#### 1. 回复可见内容访问控制修复（[PR #13](https://github.com/YuYisir/Initial-M/pull/13) by @NHPT）
- **functions.php**: 重构回复可见内容的访问控制逻辑，修复权限校验漏洞
- **header.php** / **post.php**: 配合调整内容输出结构

#### 2. 导航栏多级分类菜单（[PR #5](https://github.com/YuYisir/Initial-M/pull/5) by @NHPT）
- **functions.php**: 新增 `NavigationCategories()` 函数，支持聚合/展开两种模式与当前分类高亮
- **header.php**: 分类菜单输出改由函数生成，按需加载样式
- **navigation-category-tree.css**: 新增多级分类下拉样式

#### 3. 全局明暗主题切换（[PR #7](https://github.com/YuYisir/Initial-M/pull/7) by @NHPT）
- **theme-switch.css** / **theme-switch.js**: 新增亮/暗/自动三档主题切换
- **header.php** / **footer.php**: 引入切换组件与初始化脚本
- **functions.php**: 添加主题切换相关配置项

#### 4. 推荐文章展示（[PR #9](https://github.com/YuYisir/Initial-M/pull/9) by @NHPT）
- **functions.php**: 新增 `InitialRelatedPosts()`，优先推荐同标签/分类文章，不足时以最新文章补齐
- **related-posts.css**: 新增推荐文章样式
- **post.php** / **header.php**: 文章版权声明之后输出推荐内容，按需加载样式

#### 5. 样式与资源调整（by @YuYisir）
- **navigation-category-tree.css**: 分类菜单样式恢复原版风格（半透明面板、三角箭头、二级菜单左侧滑出动画、移动端 75% 宽度）
- **theme-switch.css**: 明暗主题颜色适配，暗色模式下文章与侧栏背景微调
- **code-block-tools.css / code-block-tools.js / navigation-category-tree.css / related-posts.css / theme-switch.css / theme-switch.js**: PR 新增静态资源统一压缩处理

> **完整对比**: [v3.4.0...v3.5.0](https://github.com/YuYisir/Initial-M/compare/v3.4.0...v3.5.0)

## v3.4.1 (2026-08-30)

#### 1. 新增「近期更新」Badge 功能
- **functions.php**: 新增 `recentlyUpdatedBadge()` 公共函数 + `RecentlyUpdatedBadge` 开关 + `RecentlyUpdatedDays` 天数设置（默认15天）
- **post.php**: 文章详情页标题右侧显示 Badge
- **index.php**: 首页文章列表标题右侧显示 Badge
- **archive.php**: 分类/标签/日期/搜索归档列表标题右侧显示 Badge
- **page-archives.php**: 归档自定义模板列表标题右侧显示 Badge
- **style.min.css**: 新增 `.recently-updated` Badge 样式
- **判断逻辑**: 复用 `$this->modified`，仅当最后修改时间在设定天数以内、修改时间有效且不晚于当前时间时显示

## v3.4.0 (2026-08-24)

#### 1. 代码块语言标识与复制功能（[PR #8](https://github.com/YuYisir/Initial-M/pull/8) by @NHPT）
- **code-block-tools.css**: 新增代码块工具样式
- **code-block-tools.js**: 新增代码块复制按钮与语言标签功能
- **functions.php**: 添加相关配置项
- **header.php**: 引入代码块工具资源

#### 2. 代码块经典与增强样式切换（by @YuYisir）
- **code-block-tools.css**: 新增经典与增强两种代码块样式
- **code-block-tools.js**: 支持样式切换逻辑
- **functions.php**: 添加样式切换配置
- **header.php**: 引入样式资源

#### 3. 代码高亮解析与语言支持修复（[PR #14](https://github.com/YuYisir/Initial-M/pull/14) by @NHPT）
- **footer.php**: 修复代码高亮初始化逻辑
- **main.min.js**: 修正语言识别与高亮解析

#### 4. 懒加载图片重复 src 属性修复（[PR #12](https://github.com/YuYisir/Initial-M/pull/12) by @NHPT）
- **functions.php**: 避免懒加载图片生成重复 src 属性

> **完整对比**: [v3.3.0...v3.4.0](https://github.com/YuYisir/Initial-M/compare/v3.3.0...v3.4.0)

## v3.3.0 (2026-08-15)

#### 1. SEO 元数据修复（[PR #1](https://github.com/YuYisir/Initial-M/pull/1) by @NHPT）
- **header.php**: 修复分页标题、canonical 与 SEO 元数据输出，补齐 Open Graph 与 Twitter Card，使用 json_encode 安全生成 JSON-LD
- **functions.php**: 补充 SEO 描述字段与缩略图 alt 属性

#### 2. 安全问题修复（[PR #2](https://github.com/YuYisir/Initial-M/pull/2) by @NHPT）
- **page-whisper.php**: 修复轻语 XSS、权限绕过、验证码绕过与相关安全问题

#### 3. GitHub 安全审计工作流（[PR #4](https://github.com/YuYisir/Initial-M/pull/4) by @NHPT）
- 新增 GitHub 安全审计工作流

#### 4. 静态资源缓存刷新修复（[PR #10](https://github.com/YuYisir/Initial-M/pull/10) by @NHPT）
- 修复：按文件修改时间刷新静态资源缓存

> **新贡献者**: @NHPT 在 [PR #1](https://github.com/YuYisir/Initial-M/pull/1) 中首次贡献  
> **完整对比**: [v3.2.9...v3.3.0](https://github.com/YuYisir/Initial-M/compare/v3.2.9...v3.3.0)

## v3.2.9 (2026-08-02)

#### 1. 侧边栏评论链接修复
- **sidebar.php**: 修复未登录时独立页面评论链接不显示的问题，简化判断逻辑并添加 permalink 兜底

#### 2. 返回顶部功能修复
- **main.min.js**: 修复动画参数错误、接近顶部卡死、pjax切换后失效、移动端无法打断动画等问题

## v3.2.8 (2026-04-08)

#### 1. 主题设置备份功能优化
- **functions.php**: 添加操作确认对话框防止误操作
- **functions.php**: 使用不同颜色区分按钮类型，提高操作辨识度
- **functions.php**: 实现版本管理，自动保留最近2个备份
- **functions.php**: 添加备份列表显示，方便查看现有备份
- **功能特点**: 更安全、更直观的备份管理界面，大幅减少误操作风险

## v3.2.7 (2026-03-20)

#### 1. 导航下拉菜单Bug修复
- **style.min.css**: 为 `.menu-parent ul` 添加 `z-index:999`，修复下拉菜单被侧边栏遮挡的问题
- **问题描述**: 当侧边栏开启时，鼠标从菜单项缓慢滑向下拉菜单，经过间隙时菜单异常消失

## v3.2.6 (2026-03-17)

#### 1. 文章时效性过期提醒功能
- **functions.php**: 新增文章过期提醒天数设置选项，默认180天
- **functions.php**: 新增 `expireNotice` 函数，计算文章发表天数与设置天数的对比
- **post.php**: 添加文章时效性过期提醒显示，显示"本文已超过xx天未更新，部分内容可能具有时效性，请注意核实最新情况。"
- **功能特点**: 主题设置中可自定义提醒天数，到期后在文章顶部显示提示信息

## v3.2.5 (2026-03-15)

#### 1. 回复可见功能优化
- **post.php**: 按需执行“回复可见”模块[hidden][/hidden]标签的数据库查询，避免每次加载都执行查询，提升性能
- **功能特点**: 先用 strpos 判断文章内容中是否包含 [hidden]，只有包含时才去查库验证权限。strpos 在 PHP 中执行速度极快。


## v3.2.4 (2026-03-06)

#### 1. 图片懒加载功能优化
- **functions.php**: 优化 `lazyLoadImages` 函数，首图片不懒加载，优化 CLS 和 SEO 表现
- **functions.php**: 优化 `postThumb` 函数，统一懒加载图片格式，添加 `loading="lazy"` 属性
- **footer.php**: 优化 lazysizes 库加载逻辑，按需加载 JS 文件，避免无懒加载图片的页面加载不必要的资源
- **功能特点**: 更智能的懒加载策略，首屏图片立即加载优化 CLS 和 SEO，后续图片延迟加载，且只在需要时加载 lazysizes 库，提升性能和用户体验

## v3.2.3 (2026-03-04)

#### 1. 图片懒加载功能
- **functions.php**: 添加图片懒加载开关选项，默认关闭，用户可根据需要启用
- **functions.php**: 修改themeInit和postThumb函数，根据LazyLoad设置决定是否应用懒加载
- **footer.php**: 根据LazyLoad设置决定是否加载lazysizes库，避免不必要的资源加载
- **功能特点**: 支持自动检测视口内的图片并延迟加载，提升页面加载速度和用户体验

#### 2. 回复可见功能优化
- **post.php**: 修复代码块中的[hidden]标签被误处理的问题，保护代码块内容不被替换
- **functions.php**: 修改myyodux类，在处理摘要时也保护代码块中的[hidden]标签
- **功能特点**: 代码块（```和<pre>）中的[hidden]标签现在会被正确保留，不会触发回复可见功能

## v3.2.2 (2026-02-28)

#### 1. 侧边栏自定义代码功能
- **functions.php**: 添加侧边栏自定义代码设置选项，包括开关、内容输入和位置选择
- **sidebar.php**: 支持在侧边栏不同位置显示自定义代码
- **功能特点**: 支持HTML、CSS和JavaScript代码，可自由选择显示位置，提升主题扩展性

## v3.2.1 (2026-02-27)

#### 1. HTML5语义化标签完善
- **header.php/sidebar.php/footer.php**: 使用HTML5语义化标签（`<main>`/`<nav>`/`<aside>`）替代`<div>`，修复`sidebar-fixed`类名写法，提升语义化和无障碍访问支持
- **优化效果**: 提升HTML语义化标准，增强无障碍访问支持，满足PageSpeed Insights检测要求

#### 2. Open Graph标签完善
- **header.php**: 添加Open Graph标签（`og:title`/`og:description`/`og:image`/`og:site_name`）及文章专用标签（`article:author`/`article:published_time`/`article:modified_time`），修复ahrefs SEO检测问题，提升社交分享效果

#### 3. Canonical URL标签完善
- **header.php**: 为非文章/页面添加canonical URL标签，使用`Typecho\Common::url()`方法处理URL，修复ahrefs SEO检测问题，防止重复内容，集中页面权重

#### 4. 无障碍访问优化
- **header.php**: 为`<html>`标签添加`lang="zh-CN"`语言属性，为导航切换按钮添加`aria-label`无障碍标签，提升无障碍访问体验

#### 5. 分页按钮样式优化
- **style.min.css**: 优化分页按钮部分样式

## v3.2.0 (2026-02-26)

#### 1. 白屏问题修复
- **header.php**: 修复了由于变量未定义和JSON语法错误导致的白屏问题
- **header.php**: 添加了完善的容错处理，确保即使某些选项未设置也能正常运行
- **header.php**: 修复了Google Rich Results测试中发现的结构化数据问题
- **post.php**: 修复了Google Rich Results测试中发现的结构化数据问题
- **post.php**: 修复了面包屑导航中缺少item字段的问题

#### 2. 主题设置选项默认值兼容性修复
- **functions.php**: 修复了后台设置中"首页显示链接"、"显示最新的'轻语'"、"侧边栏显示"等选项无法选中的问题
- **functions.php**: 为`ShowLinks`选项添加了默认值`array('footer')`，确保页脚默认显示链接模块
- **functions.php**: 为`ShowWhisper`选项添加了默认值`array('sidebar')`，确保侧边栏默认显示轻语模块


## v3.1.2 (2026-02-26)

### 主要修复内容

#### 1. 验证码代码优化与错误修复
- **functions.php**: 删除错误的全局作用域函数调用 `$comment = spam_protection_pre($comment, $post, $result);`，该调用会导致变量未定义错误
- **functions.php**: 删除旧的 `spam_protection_pre()` 函数，避免代码重复
- **functions.php**: 创建新的 `CommentProtection` 验证类，提供更规范的验证码验证逻辑
- **functions.php**: 通过 Typecho 插件工厂正确注册验证逻辑，确保在评论提交时自动触发验证

### 主要功能更新

#### 1. 文章排版样式优化
- **style.min.css**: 新增 `.widget-title` 样式优化，添加下划线和装饰效果
- **style.min.css**: 新增 `.post-content p` 段落样式，设置段落间距和对齐方式
- **style.min.css**: 新增 `.post-content h2`、`.post-content h3`、`.post-content h4` 标题样式，优化标题层级和间距
- **style.min.css**: 新增 `.post-content blockquote` 引用样式，添加背景色和左侧边框
- **style.min.css**: 新增 `.post-content ul`、`.post-content ol`、`.post-content li` 列表样式，优化列表项间距和悬停效果
- **style.min.css**: 新增 `.post-content img` 图片样式，添加阴影效果和居中显示
- **style.min.css**: 新增 `.post-content table` 表格样式，优化表格布局和悬停效果
- **style.min.css**: 新增 `.post-content hr` 分隔线样式，调整分隔线宽度
- **style.min.css**: 新增响应式设计的媒体查询，在不同屏幕尺寸下自动调整样式
- **修改效果**: 文章内容排版更加美观，阅读体验显著提升，支持响应式布局

#### 2. SEO优化与结构化数据
- **header.php**: 为主题添加完整的Schema.org结构化数据支持，包括JSON-LD格式
- **header.php**: 添加了统一的描述获取与清洗逻辑，确保JSON-LD结构有效
- **header.php**: 添加了统一的封面图获取逻辑，确保所有页面都有合适的封面图
- **post.php**: 为面包屑导航添加了完整的BreadcrumbList结构化数据
- **post.php**: 为文章页面添加了Article类型的结构化数据，包含标题、日期、评论数等属性
- **修改效果**: 提升了网站在搜索引擎中的表现，改善了社交分享时的显示效果

### 技术变更

#### 1. 验证码实现优化
- **优化方式**: 将验证码验证逻辑从简单函数改为规范的类实现
- **注册方式**: 使用 Typecho 插件工厂钩子注册验证函数，符合 Typecho 开发标准
- **验证时机**: 验证逻辑在评论提交时自动触发，而非在主题加载时调用
- **代码质量**: 代码结构更清晰，逻辑更规范，符合现代 PHP 开发标准

#### 2. 样式代码优化
- **响应式设计**: 实现完整的响应式排版，适配不同屏幕尺寸
- **视觉效果**: 通过阴影、边框、颜色等元素提升视觉层次感
- **用户体验**: 优化交互反馈，如链接悬停、表格行悬停等效果

#### 3. 结构化数据实现
- **实现方式**: 同时使用Microdata和JSON-LD两种格式的结构化数据
- **数据清洗**: 添加了描述内容的数据清洗和转义逻辑，确保JSON-LD结构有效
- **容错处理**: 添加了完善的容错处理，确保即使某些选项未设置也能正常运行
- **页面类型适配**: 根据页面类型自动生成不同的结构化数据

## v3.1.1 (2026-02-25)

### 侧边栏样式与功能优化

#### 1. 新增随机文章模块
- **functions.php**: 新增 `Contents_Post_Random()` 函数，实现随机文章获取
- **sidebar.php**: 新增随机文章侧边栏模块，显示随机文章列表
- **修改效果**: 侧边栏现在可以显示随机文章推荐，增加网站内容曝光率

#### 2. 新增统计模块
- **functions.php**: 新增 `getSiteStats()` 函数，实现网站统计功能，包括文章数量、评论数量、运行时间、总计码字
- **functions.php**: 新增站点运行时间设置选项，支持使用第一篇文章日期或自定义日期
- **sidebar.php**: 新增统计模块侧边栏，显示网站各项统计数据
- **修改效果**: 侧边栏现在可以显示网站统计信息

## v3.1.0 (2026-02-23)

### 主要功能更新

#### 1. 公告栏功能
- **functions.php**: 新增公告栏设置选项，包括开关和内容输入
- **header.php**: 在页面顶部实现公告栏显示
- **functions.php**: 在公告栏设置中添加CSS类名提示和示例样式
- **修改效果**: 支持在网站顶部显示公告内容，支持HTML标签，并提供CSS样式提示
- **使用方法**: 在主题设置中开启公告栏并输入内容即可显示，可使用提供的CSS类名自定义样式

#### 2. Google广告初始化优化
- **post.php**: 在文章底部广告后添加独立的广告初始化 push 语句
- **sidebar.php**: 在侧边栏广告后添加独立的广告初始化 push 语句
- **footer.php**: 删除重复的统一 push 语句，改为各广告位自行初始化
- **修改效果**: 广告初始化更规范、更灵活，只在实际有广告位时才初始化
- **优化原理**: 每个广告位独立管理自己的初始化，避免不必要的重复 push

### 主要修复内容

#### 1. Typecho 1.3.0兼容性修复
- **functions.php**: 优化 `FindContent` 和 `FindContents` 函数，确保返回安全数据类型，避免 null 值传递
- **functions.php**: 修复 `Whisper` 函数中的 null 值传递问题，直接查询数据库并正确处理结果
- **sidebar.php**: 修复最近回复区域的 `FindContent` 使用问题，增加完整的空值检查和 widget 处理
- **sidebar.php**: 修复链接区域的 `FindContents` 使用问题，增加空值检查
- **footer.php**: 修复链接区域的「更多...」链接的 `FindContents` 使用问题，采用安全处理方式
- **修改效果**: 解决 `Widget\Base\Contents::push(): Argument #1 ($value) must be of type array, null given` 错误，确保在 Typecho 1.3.0 环境下正常运行

#### 2. 链接跳转问题修复
- **sidebar.php**: 优化最近回复区域的链接生成逻辑，确保只有在内容有效时才显示链接
- **修改效果**: 修复 a 标签链接无法跳转的问题

#### 3. Gravatar头像源优化
- **functions.php**: 更新Gravatar头像源选项，新增更稳定的国内头像源
- **新增源**: cravatar.com、weavatar.com、cdn.sep.cc
- **移除源**: 移除了一些不可用或速度较慢的旧头像源
- **修改效果**: 提升头像加载速度和稳定性

#### 4. 轻语图片显示修复
- **page-whisper.php**: 修复子评论中图片不显示的问题，使用 `Markdown::convert()` 转换并允许 `<img>` 标签
- **functions.php**: 修复 `Whisper` 函数中 `strip_tags()` 的调用格式
- **修改效果**: 轻语中的图片现在可以正常显示

### 技术变更

#### 1. 兼容性
- 确保在 Typecho 1.1 和 1.3.0 环境下都能正常运行
- 采用向下兼容的空值检查策略，不使用 Typecho 1.3.0 特有 API

### 注意事项

1. **向下兼容性**: 本版本完全兼容 Typecho 1.1，无需担心升级问题
2. **问题原因**: Typecho 1.3.0 对 `Widget_Abstract_Contents::push()` 方法增加了严格的数组类型检查
3. **修复原理**: 在所有使用 `FindContent` 和 `FindContents` 的地方增加空值检查，确保只有有效数据才传递给 `push()` 方法

---

## v3.0.0 (2026-02-15)

### 主要更新内容

#### 1. 分页导航优化
- **archive.php**: 将分页导航显示页码数量从0改为2，使分页更友好
- **index.php**: 将分页导航显示页码数量从0改为2，使分页更友好
- **修改效果**: 首页、分类页、标签页、搜索结果页的分页导航现在会显示更多页码，提升用户体验

#### 2. 标题链接优化
- **archive.php**: 为文章标题链接添加`title`属性，值为文章标题
- **修改效果**: 提升用户体验和SEO效果

#### 3. 回复可见功能
- **functions.php**: 添加回复可见功能，支持使用`[hidden]`标签隐藏内容
- **post.php**: 实现回复可见功能的具体逻辑，只有登录用户或评论回复后才能查看隐藏内容
- **修改效果**: 增强文章互动性，提升用户参与度

#### 4. 主题设置备份功能
- **functions.php**: 添加主题设置备份功能，支持备份、还原和删除主题设置数据
- **修改效果**: 方便用户在修改主题设置前进行备份，避免设置丢失，提升用户体验

#### 5. 评论验证码功能
- **comments.php**: 添加数学验证码防垃圾评论功能，使用`spam_protection_math()`函数
- **functions.php**: 实现评论验证码功能的具体逻辑，包括生成数学验证码和验证用户输入
- **修改效果**: 有效防止垃圾评论，提升网站安全性

#### 6. 公安备案号功能
- **functions.php**: 添加公安备案号设置项
- **footer.php**: 修改备案号显示方式，实现ICP备案号和公安备案号并排显示
- **修改效果**: 支持同时显示ICP备案号和公安备案号，提升网站合规性
- **跳转链接**: 使用最新的备案查询链接，确保用户可以正确访问备案查询网站

#### 7. Google广告功能
- **functions.php**: 添加Google广告设置项，包括Client ID、文章底部广告完整代码、侧边栏广告完整代码、文章底部广告样式、侧边栏广告样式；为设置项增加详细的标识提示，说明后台已配置优化，无需填写完整广告代码
- **footer.php**: 添加Google广告脚本引入，使用延迟加载方式，提升页面加载速度；添加Google链接替换代码，确保reCAPTCHA在某些地区可以正常访问
- **post.php**: 添加文章底部广告代码，直接输出设置中的完整`&lt;ins&gt;`标签内容；支持自定义广告容器样式
- **sidebar.php**: 添加侧边栏广告代码，直接输出设置中的完整`&lt;ins&gt;`标签内容；支持自定义广告容器样式
- **修改效果**: 用户只需在主题设置中填写Google广告的Client ID和核心广告内容，即可自动生成广告代码，支持不同样式的广告，提升用户体验
- **加载方式**: 使用延迟加载广告脚本的方式，避免广告脚本阻塞页面渲染，提高页面加载速度
- **样式定制**: 用户可以在主题设置中为文章底部和侧边栏广告容器自定义CSS样式，提升广告展示效果

#### 8. Google链接替换功能
- **functions.php**: 添加Google reCAPTCHA链接替换设置开关，默认为开启状态
- **footer.php**: 添加Google链接替换代码，根据设置开关决定是否启用，将Google reCAPTCHA的链接从www.google.com替换为www.recaptcha.net
- **修改效果**: 确保reCAPTCHA在某些地区可以正常访问，提升用户体验
- **设置说明**: 在主题设置页面可以开启或关闭此功能，默认为开启状态

### 技术变更

#### 1. 兼容性
- 确保在Typecho 1.3.0环境下正常运行

### 注意事项

1. **升级前备份**: 升级前请备份原有主题文件和设置
2. **兼容性**: 本版本已在Typecho 1.3.0环境下测试通过
3. **回复可见功能使用方法**: 在文章中使用`[hidden]`和`[/hidden]`标签包裹需要隐藏的内容，只有登录用户或评论回复后才能查看
4. **主题设置备份功能使用方法**: 在主题设置页面底部，点击相应按钮即可备份、还原或删除主题设置数据
5. **评论验证码功能**: 已自动集成到评论表单中，无需额外配置
6. **公安备案号功能**: 在主题设置页面填写ICP备案号和公安备案号，会自动在底部并排显示
7. **Google广告功能使用方法**: 在主题设置页面填写Google广告的Client ID，以及文章底部和侧边栏广告的核心内容（如Slot ID或完整的`&lt;ins&gt;`标签内容），还可以为广告容器自定义CSS样式，即可自动生成广告代码；若留空，则广告代码不生效
8. **Google链接替换功能使用方法**: 在主题设置页面可以开启或关闭Google reCAPTCHA链接替换功能，默认为开启状态；开启后会将reCAPTCHA链接从www.google.com替换为www.recaptcha.net，确保在某些地区可以正常访问

### 鸣谢

- 感谢原作者JIElive创建的Initial主题

---

## 历史版本

### v2.5.5 (2023-02-20)
- 修复部分用户背景音乐播放音量无法设置的问题
- 适配返回顶部新算法,修复返回顶部后无法继续下拉的问题

### 更早版本
请参考README.md文件中的详细更新历史
