<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
error_reporting(0);
define('INITIAL_VERSION_NUMBER', '3.6.0');
if (Helper::options()->GravatarUrl) define('__TYPECHO_GRAVATAR_PREFIX__', Helper::options()->GravatarUrl);

/**
 * 返回「近期更新」Badge HTML，受后台开关与天数控制；无匹配时返回空字符串
 */
function recentlyUpdatedBadge($widget) {
    static $options = null;
    if (null === $options) $options = Helper::options();
    if (!$options->RecentlyUpdatedBadge) return '';
    $days = max(1, intval($options->RecentlyUpdatedDays ?? 15));
    $modified = (int)$widget->modified;
    $now = time();
    if ($modified > 0 && $modified <= $now && ($now - $modified) <= $days * 86400) {
        return '<span class="recently-updated">近期更新</span>';
    }
    return '';
}

/**
 * 清理旧的设置备份，只保留最近若干个
 */
if (!function_exists('cleanOldBackups')) {
	function cleanOldBackups($db, $name, $keepCount = 2) {
		$backups = $db->fetchAll(
			$db->select()->from('table.options')
			->where('name LIKE ?', 'theme:'.$name.'bf_%')
			->order('name', Typecho_Db::SORT_DESC)
		);

		if (count($backups) > $keepCount) {
			$backupsToDelete = array_slice($backups, $keepCount);
			foreach ($backupsToDelete as $backup) {
				$db->query($db->delete('table.options')->where('name = ?', $backup['name']));
			}
		}
	}
}

/**
 * 获取 GitHub 最新 Release
 */
if (!function_exists('initialFetchLatestRelease')) {
	function initialFetchLatestRelease() {
		$url = 'https://api.github.com/repos/YuYisir/Initial-M/releases/latest';
		$headers = array('User-Agent: Initial-M-Theme', 'Accept: application/vnd.github+json');
		$raw = false;

		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
			curl_setopt($ch, CURLOPT_TIMEOUT, 8);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			$raw = curl_exec($ch);
			curl_close($ch);
		} else {
			$context = stream_context_create(array('http' => array(
				'timeout' => 8,
				'header'  => implode("\r\n", $headers)
			)));
			$raw = @file_get_contents($url, false, $context);
		}

		if ($raw) {
			$data = json_decode($raw, true);
			if (is_array($data) && !empty($data['tag_name'])) {
				return array(
					'tag'       => (string) $data['tag_name'],
					'url'       => isset($data['html_url']) ? (string) $data['html_url'] : '',
					'published' => isset($data['published_at']) ? (string) $data['published_at'] : '',
					'body'      => isset($data['body']) ? (string) $data['body'] : '',
					'checked'   => time()
				);
			}
		}

		// 兜底：GitHub 不可达时，经 jsDelivr 读取仓库中的版本常量（只含版本号）
		$fallbackUrl = 'https://cdn.jsdelivr.net/gh/YuYisir/Initial-M@master/functions.php';
		$fallbackContext = stream_context_create(array('http' => array(
			'timeout' => 5,
			'header'  => "User-Agent: Initial-M-Theme\r\n"
		)));
		$source = @file_get_contents($fallbackUrl, false, $fallbackContext);
		if ($source && preg_match("/INITIAL_VERSION_NUMBER'\\s*,\\s*'([0-9.]+)'/", $source, $match)) {
			return array(
				'tag'       => 'v' . $match[1],
				'url'       => 'https://github.com/YuYisir/Initial-M/releases',
				'published' => '',
				'body'      => '',
				'checked'   => time()
			);
		}

		return null;
	}
}

/**
 * 读取/写入更新检查缓存（传 $data 为写入）
 */
if (!function_exists('initialUpdateCache')) {
	function initialUpdateCache($db, $theme, $data = null) {
		$key = 'theme:' . $theme . '_update';
		if ($data === null) {
			$row = $db->fetchRow($db->select()->from('table.options')->where('name = ?', $key));
			if (!$row || empty($row['value'])) {
				return null;
			}
			$cache = json_decode($row['value'], true);
			return is_array($cache) ? $cache : null;
		}
		$db->query($db->delete('table.options')->where('name = ?', $key));
		$db->query($db->insert('table.options')->rows(array(
			'name'  => $key,
			'user'  => '0',
			'value' => json_encode($data)
		)));
		return $data;
	}
}

/**
 * 输出后台配置的自定义导航项
 */
if (!function_exists('initialCustomNavItems')) {
	function initialCustomNavItems() {
		$raw = trim((string) Helper::options()->NavCustom);
		if ($raw === '') {
			return;
		}
		$lines = preg_split('/\r\n|\r|\n/', $raw);
		foreach ($lines as $line) {
			$line = trim($line);
			if ($line === '') {
				continue;
			}
			$parts = array_map('trim', explode('|', $line));
			$title = $parts[0];
			$url = isset($parts[1]) ? $parts[1] : '';
			if ($title === '' || !preg_match('~^(?:https?://|/|#|mailto:)~i', $url)) {
				continue;
			}
			$target = (isset($parts[2]) && strtolower($parts[2]) === 'blank') ? ' target="_blank" rel="noopener"' : '';
			echo '<li><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $target . '>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</a></li>';
		}
	}
}

function themeConfig($form) {
	// 后台设置页左侧导航（仅在后台外观设置页加载）
	if (defined('__TYPECHO_ADMIN__')) {
		$adminSettingsCSS = @file_get_contents(__DIR__ . '/assets/css/admin-settings.css');
		$adminSettingsJS = @file_get_contents(__DIR__ . '/assets/js/admin-settings.js');
		if ($adminSettingsCSS && $adminSettingsJS) {
			echo '<style id="initial-settings-style">' . $adminSettingsCSS . '</style>';
			echo '<script id="initial-settings-script">' . $adminSettingsJS . '</script>';
		}
	}

	// ===== 基础信息 =====

	$logoUrl = new Typecho_Widget_Helper_Form_Element_Text('logoUrl', NULL, NULL, _t('站点标题 LOGO 地址'), _t('在这里填入一个图片 URL 地址, 以显示网站标题 LOGO'));
	$form->addInput($logoUrl);

	$logoSize = new Typecho_Widget_Helper_Form_Element_Text('logoSize', NULL, NULL, _t('LOGO 显示高度（px）'), _t('留空则使用主题默认（最大 30px）。当 LOGO 图片偏小时可在此调大，宽度按原图比例自动缩放；最大 50，建议 20～40，设置过大可能贴近头部边缘。仅在上方填写了 LOGO 地址时生效。'));
	$logoSize->input->setAttribute('type', 'number');
	$logoSize->input->setAttribute('min', '8');
	$logoSize->input->setAttribute('max', '50');
	$form->addInput($logoSize);

	$customTitle = new Typecho_Widget_Helper_Form_Element_Text('customTitle', NULL, NULL, _t('自定义站点标题'), _t('仅用于替换页面头部位置的“标题”显示，和Typecho后台设置的站点名称不冲突，留空则显示默认站点名称'));
	$form->addInput($customTitle);

	$titleForm = new Typecho_Widget_Helper_Form_Element_Radio('titleForm', 
	array('title' => _t('仅文字'),
	'logo' => _t('仅LOGO'),
	'all' => _t('LOGO+文字')),
	'title', _t('站点标题显示内容'), _t('默认仅显示文字标题，若要显示LOGO，请在上方添加 LOGO 地址'));
	$form->addInput($titleForm);

	$subTitle = new Typecho_Widget_Helper_Form_Element_Text('subTitle', NULL, NULL, _t('自定义站点副标题'), _t('浏览器副标题，仅在当前页面为首页时显示，显示格式为：<b>标题 - 副标题</b>，留空则不显示副标题'));
	$form->addInput($subTitle);

	$favicon = new Typecho_Widget_Helper_Form_Element_Text('favicon', NULL, NULL, _t('Favicon 地址'), _t('在这里填入一个图片 URL 地址, 以添加一个Favicon，留空则不单独设置Favicon'));
	$form->addInput($favicon);

	// ===== 外观与布局 =====

	$ThemeMode = new Typecho_Widget_Helper_Form_Element_Radio('ThemeMode',
	array('auto' => _t('跟随系统'),
	'light' => _t('浅色'),
	'dark' => _t('深色')),
	'auto', _t('默认配色模式'), _t('访客可在前台切换配色，手动选择会保存在当前浏览器中'));
	$form->addInput($ThemeMode);

	$OneCOL = new Typecho_Widget_Helper_Form_Element_Radio('OneCOL', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('单栏模式'), _t('关闭侧边栏，仅显示主栏内容。'));
	$form->addInput($OneCOL);

	$HeadFixed = new Typecho_Widget_Helper_Form_Element_Radio('HeadFixed', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('固定头部'), _t('默认关闭，开启后页面滚动时头部固定在顶部'));
	$form->addInput($HeadFixed);

	$SidebarFixed = new Typecho_Widget_Helper_Form_Element_Radio('SidebarFixed', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('固定侧边栏'), _t('默认关闭，开启后页面滚动时侧边栏固定在可视区域'));
	$form->addInput($SidebarFixed);

	$CustomCSS = new Typecho_Widget_Helper_Form_Element_Textarea('CustomCSS', NULL, NULL, _t('自定义样式'), _t('在这里填入你的自定义样式（直接填入css，无需&lt;style&gt;标签）'));
	$CustomCSS->input->setAttribute('class', 'w-100');
	$form->addInput($CustomCSS);

	// ===== 导航与页脚 =====

	$Navset = new Typecho_Widget_Helper_Form_Element_Checkbox('Navset', 
	array('ShowCategory' => _t('显示分类'),
	'AggCategory' => _t('↪合并分类'),
	'ShowPage' => _t('显示页面'),
	'AggPage' => _t('↪合并页面')),
	array('ShowCategory', 'AggCategory', 'ShowPage'), _t('导航栏显示'), _t('默认显示合并的分类，显示页面'));
	$form->addInput($Navset->multiMode());

	$CategoryText = new Typecho_Widget_Helper_Form_Element_Text('CategoryText', NULL, NULL, _t('导航栏-分类 下拉菜单显示名称（使用“导航栏显示-合并分类”时生效）'), _t('在这里输入导航栏<b>分类</b>下拉菜单的显示名称,留空则默认显示为“分类”'));
	$form->addInput($CategoryText);

	$PageText = new Typecho_Widget_Helper_Form_Element_Text('PageText', NULL, NULL, _t('导航栏-页面 下拉菜单显示名称（使用“导航栏显示-合并页面”时生效）'), _t('在这里输入导航栏<b>页面</b>下拉菜单的显示名称,留空则默认显示为“其他”'));
	$form->addInput($PageText);

	$NavCustom = new Typecho_Widget_Helper_Form_Element_Textarea('NavCustom', NULL, NULL, _t('自定义导航按钮'), _t('每行一个，格式：<b>名称|链接</b>，第三段填 blank 表示新窗口打开。例如：<br>友链|https://example.com<br>GitHub|https://github.com/YuYisir|blank<br>仅支持 http、https、站内路径、# 锚点和 mailto 链接。'));
	$NavCustom->input->setAttribute('class', 'w-100');
	$form->addInput($NavCustom);

	$NavCustomPosition = new Typecho_Widget_Helper_Form_Element_Radio('NavCustomPosition',
	array('before' => _t('首页之后（分类/页面前）'),
	'after' => _t('导航末尾（页面之后）')),
	'before', _t('自定义导航位置'), _t('仅在上方填写了自定义导航时生效'));
	$form->addInput($NavCustomPosition);

	$Breadcrumbs = new Typecho_Widget_Helper_Form_Element_Checkbox('Breadcrumbs', 
	array('Postshow' => _t('文章内显示'),
	'Text' => _t('↪文章标题替换为“正文”'),
	'Pageshow' => _t('页面内显示')),
	array('Postshow', 'Text', 'Pageshow'), _t('面包屑导航显示'), _t('默认在文章与页面内显示，并将文章标题替换为“正文”'));
	$form->addInput($Breadcrumbs->multiMode());

	$InsideLinksIcon = new Typecho_Widget_Helper_Form_Element_Radio('InsideLinksIcon', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('显示链接图标（内页）'), _t('默认关闭，启用后内页（链接模板）链接将显示链接图标'));
	$form->addInput($InsideLinksIcon);

	$IndexLinksSort = new Typecho_Widget_Helper_Form_Element_Text('IndexLinksSort', NULL, NULL, _t('首页显示的链接分类（支持多分类，请用英文逗号“,”分隔）'), _t('若只需显示某分类下的链接，请输入链接分类名（建议使用字母形式的分类名），留空则默认显示全部链接'));
	$form->addInput($IndexLinksSort);

	$InsideLinksSort = new Typecho_Widget_Helper_Form_Element_Text('InsideLinksSort', NULL, NULL, _t('内页（链接模板）显示的链接分类（支持多分类，请用英文逗号“,”分隔）'), _t('若只需显示某分类下的链接，请输入链接分类名（建议使用字母形式的分类名），留空则默认显示全部链接'));
	$form->addInput($InsideLinksSort);

	$ShowLinks = new Typecho_Widget_Helper_Form_Element_Checkbox('ShowLinks', array('footer' => _t('页脚'), 'sidebar' => _t('侧边栏')), array('footer'), _t('首页显示链接'));
	$form->addInput($ShowLinks->multiMode());

	$ShowWhisper = new Typecho_Widget_Helper_Form_Element_Checkbox('ShowWhisper', array('index' => _t('首页'), 'sidebar' => _t('侧边栏')), array('sidebar'), _t('显示最新的"轻语"'));
	$form->addInput($ShowWhisper->multiMode());

	$ICPbeian = new Typecho_Widget_Helper_Form_Element_Text('ICPbeian', NULL, NULL, _t('ICP备案号'), _t('在这里输入ICP备案号,留空则不显示'));
	$form->addInput($ICPbeian);

	$Gonganbeian = new Typecho_Widget_Helper_Form_Element_Text('Gonganbeian', NULL, NULL, _t('公安备案号'), _t('在这里输入公安备案号,留空则不显示'));
	$form->addInput($Gonganbeian);

	$CustomContent = new Typecho_Widget_Helper_Form_Element_Textarea('CustomContent', NULL, NULL, _t('底部自定义内容'), _t('位于底部，footer之后body之前，适合放置一些JS内容，如网站统计代码等（若开启全站Pjax，目前支持Google和百度统计的回调，其余统计代码可能会不准确）'));
	$CustomContent->input->setAttribute('class', 'w-100');
	$form->addInput($CustomContent);

	// ===== 文章与阅读 =====

	$catalog = new Typecho_Widget_Helper_Form_Element_Radio('catalog', 
	array('post' => _t('使用文章内设定'),
	'open' => _t('全部启用'),
	0 => _t('全部关闭')),
	'post', _t('文章目录'), _t('一键开关全部文章目录，默认使用文章内的设定，（若文章内无任何标题，则不显示目录）'));
	$form->addInput($catalog);

	$RelatedPosts = new Typecho_Widget_Helper_Form_Element_Radio('RelatedPosts',
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('推荐文章'), _t('默认关闭，启用后在文章版权声明之后显示推荐内容'));
	$form->addInput($RelatedPosts);

	$RelatedPostsNumber = new Typecho_Widget_Helper_Form_Element_Select('RelatedPostsNumber',
	array(3 => _t('3 篇'),
	4 => _t('4 篇'),
	6 => _t('6 篇'),
	8 => _t('8 篇')),
	4, _t('推荐文章数量'), _t('需先开启上方「推荐文章」。优先推荐相同标签和分类的文章，不足时使用最新文章补齐'));
	$form->addInput($RelatedPostsNumber);

	$LicenseInfo = new Typecho_Widget_Helper_Form_Element_Text('LicenseInfo', NULL, NULL, _t('文章许可信息'), _t('填入后将在文章底部显示你填入的许可信息（支持HTML标签，输入数字"0"可关闭显示），留空则默认使用 (CC BY-SA 4.0)国际许可协议。'));
	$form->addInput($LicenseInfo);

	$ExpireNotice = new Typecho_Widget_Helper_Form_Element_Radio('ExpireNotice', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('文章过期提醒'), _t('默认关闭，启用后将在文章内容上方显示过期提醒'));
	$form->addInput($ExpireNotice);

	$ExpireNoticeDays = new Typecho_Widget_Helper_Form_Element_Text('ExpireNoticeDays', NULL, '180', _t('文章过期提醒天数'), _t('需先开启上方「文章过期提醒」。设置文章过期提醒的天数，默认为180天'));
	$form->addInput($ExpireNoticeDays);

	$RecentlyUpdatedBadge = new Typecho_Widget_Helper_Form_Element_Radio('RecentlyUpdatedBadge',
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('近期更新Badge'), _t('默认关闭，启用后在文章标题右侧显示「近期更新」标识（最后修改时间≤设定天数的文章）'));
	$form->addInput($RecentlyUpdatedBadge);

	$RecentlyUpdatedDays = new Typecho_Widget_Helper_Form_Element_Text('RecentlyUpdatedDays', NULL, '15', _t('近期更新判断天数'), _t('需先开启上方「近期更新Badge」。设置文章最后修改时间多少天内显示「近期更新」标识，默认为15天'));
	$form->addInput($RecentlyUpdatedDays);

	$defaultCover = new Typecho_Widget_Helper_Form_Element_Text('defaultCover', NULL, NULL, _t('SEO-文章封面图片'), _t('【网站不显示】用于没有自定义封面的页面，通过 og:image 标签提供给搜索引擎和社交平台，建议尺寸1200x630px。不填则使用内置默认封面。'));
	$form->addInput($defaultCover);

	$homeCover = new Typecho_Widget_Helper_Form_Element_Text('homeCover', NULL, NULL, _t('SEO-首页封面图片'), _t('【网站不显示】专门用于首页，通过 og:image 标签提供给搜索引擎和社交平台，建议使用品牌形象图片。不填则使用内置默认封面图片。'));
	$form->addInput($homeCover);

	$autoFetchCover = new Typecho_Widget_Helper_Form_Element_Radio('autoFetchCover', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	1, _t('SEO-自动抓取文章封面图'), _t('【网站不显示】自动抓取文章正文中的第一张图片作为封面图，通过 og:image 标签提供给搜索引擎和社交平台。'));
	$form->addInput($autoFetchCover);

	// ===== 侧边栏 =====

	$sidebarBlock = new Typecho_Widget_Helper_Form_Element_Checkbox('sidebarBlock', 
	array('ShowHotPosts' => _t('显示热门文章（根据评论数量排序）'),
	'ShowRecentPosts' => _t('显示最新文章'),
	'ShowRandomPosts' => _t('显示随机文章'),
	'ShowRecentComments' => _t('显示最近回复'),
	'IgnoreAuthor' => _t('↪不显示作者回复'),
	'ShowCategory' => _t('显示分类'),
	'ShowTag' => _t('显示标签'),
	'ShowArchive' => _t('显示归档'),
	'ShowSiteStats' => _t('显示站点统计'),
	'ShowOther' => _t('显示其它杂项')),
	array('ShowRecentPosts', 'ShowRecentComments', 'ShowCategory', 'ShowTag', 'ShowArchive', 'ShowOther'), _t('侧边栏显示'));
	$form->addInput($sidebarBlock->multiMode());

	$SidebarCustomCode = new Typecho_Widget_Helper_Form_Element_Radio('SidebarCustomCode', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('侧边栏自定义代码'), _t('在侧边栏添加自定义代码区域'));
	$form->addInput($SidebarCustomCode);

	$SidebarCustomCodePosition = new Typecho_Widget_Helper_Form_Element_Select('SidebarCustomCodePosition', 
	array('top' => _t('顶部'),
	'after_whisper' => _t('轻语之后'),
	'after_hot' => _t('热门文章之后'),
	'after_recent' => _t('最新文章之后'),
	'after_random' => _t('随机文章之后'),
	'after_comments' => _t('最近回复之后'),
	'after_category' => _t('分类之后'),
	'after_ad' => _t('广告之后'),
	'after_tag' => _t('标签之后'),
	'after_archive' => _t('归档之后'),
	'after_links' => _t('链接之后'),
	'after_stats' => _t('站点统计之后'),
	'after_other' => _t('其它之后'),
	'bottom' => _t('底部')),
	'bottom', _t('显示位置'), _t('选择自定义代码在侧边栏的显示位置'));
	$form->addInput($SidebarCustomCodePosition);

	$SidebarCustomCodeContent = new Typecho_Widget_Helper_Form_Element_Textarea('SidebarCustomCodeContent', NULL, NULL, _t('自定义代码内容'), _t('在这里输入自定义代码，支持HTML、CSS和JavaScript'));
	$SidebarCustomCodeContent->input->setAttribute('class', 'w-100');
	$form->addInput($SidebarCustomCodeContent);

	$SiteStatsDateType = new Typecho_Widget_Helper_Form_Element_Radio('SiteStatsDateType',
	array('first' => _t('使用第一篇文章日期'),
	'custom' => _t('使用自定义日期')),
	'first', _t('站点运行时间起始日期'), _t('选择站点运行时间的计算方式'));
	$form->addInput($SiteStatsDateType);

	$SiteStatsCustomDate = new Typecho_Widget_Helper_Form_Element_Text('SiteStatsCustomDate', NULL, NULL, _t('自定义起始日期'), _t('格式：2024-01-01，仅在选择\"使用自定义日期\"时生效'));
	$form->addInput($SiteStatsCustomDate);

	// ===== 交互与增强 =====

	$PjaxOption = new Typecho_Widget_Helper_Form_Element_Radio('PjaxOption', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('全站Pjax'), _t('默认关闭，启用则会强制关闭“反垃圾保护”，强制“将较新的的评论显示在前面”'));
	$form->addInput($PjaxOption);

	$AjaxLoad = new Typecho_Widget_Helper_Form_Element_Radio('AjaxLoad', 
	array('auto' => _t('自动'),
	'click' => _t('点击'),
	0 => _t('关闭')),
	0, _t('Ajax翻页'), _t('默认关闭，启用则会使用Ajax加载下一页的文章'));
	$form->addInput($AjaxLoad);

	$scrollTop = new Typecho_Widget_Helper_Form_Element_Radio('scrollTop', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('返回顶部'), _t('默认关闭，启用将在右下角显示“返回顶部”按钮'));
	$form->addInput($scrollTop);

	$MusicSet = new Typecho_Widget_Helper_Form_Element_Radio('MusicSet', 
	array('order' => _t('顺序播放'),
	'shuffle' => _t('随机播放'),
	0 => _t('关闭')),
	0, _t('背景音乐'), _t('默认关闭，启用后请填写音乐地址,否则开启无效'));
	$form->addInput($MusicSet);

	$MusicUrl = new Typecho_Widget_Helper_Form_Element_Textarea('MusicUrl', NULL, NULL, _t('背景音乐地址（建议使用mp3格式）'), _t('请输入完整的音频文件路径，例如：<br>https://music.163.com/song/media/outer/url?id=<b class="notice">{MusicID}</b>.mp3<br>可设置多个音频，换行即可，一行一个，留空则关闭背景音乐'));
	$MusicUrl->input->setAttribute('class', 'w-100');
	$form->addInput($MusicUrl);

	$MusicVol = new Typecho_Widget_Helper_Form_Element_Text('MusicVol', NULL, NULL, _t('背景音乐播放音量（输入范围：0~1）'), _t('请输入一个0到1之间的小数（0为静音  0.5为50%音量  1为100%最大音量）输入错误内容或留空则使用默认音量100%'));
	$form->addInput($MusicVol);

	$Announcement = new Typecho_Widget_Helper_Form_Element_Radio('Announcement', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('公告栏'), _t('默认关闭，启用后将在页面顶部显示公告栏'));
	$form->addInput($Announcement);

	$AnnouncementContent = new Typecho_Widget_Helper_Form_Element_Textarea('AnnouncementContent', NULL, NULL, _t('公告栏内容'), _t('在这里输入公告栏内容，支持HTML标签，留空则不显示公告栏<br><b class="notice">CSS类名提示：</b><br>• 公告栏容器：<code>.announcement</code><br>• 内容容器：<code>.announcement .container</code><br><b class="notice">示例样式（可复制到「自定义样式」）：</b><br><code>.announcement { background: #fff3cd; color: #856404; padding: 10px 0; margin-bottom: 20px; border-bottom: 1px solid #ffeeba; } .announcement .container { text-align: center; }</code>'));
	$AnnouncementContent->input->setAttribute('class', 'w-100');
	$form->addInput($AnnouncementContent);

	// ===== 打赏与评论 =====

	$WeChat = new Typecho_Widget_Helper_Form_Element_Text('WeChat', NULL, NULL, _t('微信打赏二维码（建议图片尺寸不低于240*240）'), _t('在这里填入一个图片 URL 地址, 以添加一个微信打赏二维码，留空则不设置微信打赏'));
	$form->addInput($WeChat);

	$Alipay = new Typecho_Widget_Helper_Form_Element_Text('Alipay', NULL, NULL, _t('支付宝打赏二维码（建议图片尺寸不低于240*240）'), _t('在这里填入一个图片 URL 地址, 以添加一个支付宝打赏二维码，留空则不设置支付宝打赏'));
	$form->addInput($Alipay);

	// ===== 代码与资源 =====

	$Highlight = new Typecho_Widget_Helper_Form_Element_Radio('Highlight', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('代码高亮'), _t('默认关闭，启用后渲染代码高亮，并显示语言和复制按钮'));
	$form->addInput($Highlight);

	$CodeBlockStyle = new Typecho_Widget_Helper_Form_Element_Radio('CodeBlockStyle',
	array(1 => _t('增强'),
	0 => _t('经典')),
	1, _t('代码块样式'), _t('默认使用增强样式，可切换为经典样式'));
	$form->addInput($CodeBlockStyle);

	$LazyLoad = new Typecho_Widget_Helper_Form_Element_Radio('LazyLoad', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('图片懒加载'), _t('默认关闭，启用则会延迟加载图片，提升页面加载速度'));
	$form->addInput($LazyLoad);

	$cjCDN = new Typecho_Widget_Helper_Form_Element_Radio('cjCDN', 
	array('jd' => _t('jsDelivr'),
	'sc' => _t('Staticfile'),
	'cf' => _t('CDNJS')),
	'cf', _t('公共静态资源来源'), _t('默认CDNJS，若JS文件异常，可尝试切换来源'));
	$form->addInput($cjCDN);

	$cjcdnAddress = new Typecho_Widget_Helper_Form_Element_Text('cjcdnAddress', NULL, NULL, _t('主题静态文件（css和js）的链接地址替换'), _t('请输入你的CDN云存储地址，例如：<b class="notice">//cdn.jsdelivr.net/gh/jielive/initial/</b><br><b>被替换的原地址为主题文件位置，即：http://www.example.com/usr/themes/initial-M/</b>'));
	$form->addInput($cjcdnAddress);

	$AttUrlReplace = new Typecho_Widget_Helper_Form_Element_Textarea('AttUrlReplace', NULL, NULL, _t('文章内的链接地址替换（建议用在图片等静态资源的链接上）'), _t('按照格式输入你的CDN链接以替换原链接，格式：<br><b class="notice">原地址=替换地址</b><br>原地址与新地址之间用等号“=”分隔，例如：<br><b>http://www.example.com/usr/uploads/=http://cdn.example.com/usr/uploads/</b><br>可设置多个规则，换行即可，一行一个'));
	$AttUrlReplace->input->setAttribute('class', 'w-100');
	$form->addInput($AttUrlReplace);

	$GravatarUrl = new Typecho_Widget_Helper_Form_Element_Radio('GravatarUrl', 
	array(false => _t('官方源'),
	'https://cravatar.com/avatar/' => _t('国内源'),
	'https://weavatar.com/avatar/' => _t('weavatar源'),
	'https://gravatar.loli.net/avatar/' => _t('loli源'),
	'https://cdn.sep.cc/avatar/' => _t('sep源'),
	'https://dn-qiniu-avatar.qbox.me/avatar/' => _t('七牛源')),
	'https://cravatar.com/avatar/', _t('Gravatar头像源'), _t('默认国内源，若头像显示异常，可尝试切换来源'));
	$form->addInput($GravatarUrl);

	$compressHtml = new Typecho_Widget_Helper_Form_Element_Radio('compressHtml', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('HTML压缩'), _t('默认关闭，启用则会对HTML代码进行压缩，可能与部分插件存在兼容问题，请酌情选择开启或者关闭'));
	$form->addInput($compressHtml);

	// ===== 广告设置 =====

	$GoogleAdClient = new Typecho_Widget_Helper_Form_Element_Text('GoogleAdClient', NULL, NULL, _t('Google Ad Client ID'), _t('在这里输入Google广告的Client ID，格式为：ca-pub-xxxxxxxxxxxxxxxx，留空则不显示广告'));
	$form->addInput($GoogleAdClient);

	$GoogleAdSlotPost = new Typecho_Widget_Helper_Form_Element_Textarea('GoogleAdSlotPost', NULL, NULL, _t('Google-文章底部广告代码'), _t('提示：后台已配置优化，无需填写完整广告代码<br>只需填写广告的核心内容，完整的&lt;ins&gt;标签内容<br>留空则不显示文章底部广告'));
	$GoogleAdSlotPost->input->setAttribute('class', 'w-100');
	$form->addInput($GoogleAdSlotPost);

	$GoogleAdPostStyle = new Typecho_Widget_Helper_Form_Element_Text('GoogleAdPostStyle', NULL, NULL, _t('Google-文章底部广告样式'), _t('在这里输入文章底部广告容器的CSS样式，如：margin: 20px 0; padding: 10px; background: #f5f5f5; 留空则使用默认样式'));
	$form->addInput($GoogleAdPostStyle);

	$GoogleAdSlotSidebar = new Typecho_Widget_Helper_Form_Element_Textarea('GoogleAdSlotSidebar', NULL, NULL, _t('Google-侧边栏广告代码'), _t('提示：后台已配置优化，无需填写完整广告代码<br>只需填写广告的核心内容，如Slot ID或完整的&lt;ins&gt;标签内容<br>留空则不显示侧边栏广告'));
	$GoogleAdSlotSidebar->input->setAttribute('class', 'w-100');
	$form->addInput($GoogleAdSlotSidebar);

	$GoogleAdSidebarStyle = new Typecho_Widget_Helper_Form_Element_Text('GoogleAdSidebarStyle', NULL, NULL, _t('Google-侧边栏广告样式'), _t('在这里输入侧边栏广告容器的CSS样式，如：margin: 20px 0; padding: 10px; background: #f5f5f5; 留空则使用默认样式'));
	$form->addInput($GoogleAdSidebarStyle);

	$GoogleRecaptchaReplace = new Typecho_Widget_Helper_Form_Element_Radio('GoogleRecaptchaReplace', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	1, _t('Google reCAPTCHA链接替换'), _t('默认启用，启用则会将Google reCAPTCHA的链接从www.google.com替换为www.recaptcha.net，确保reCAPTCHA在某些地区可以正常访问'));
	$form->addInput($GoogleRecaptchaReplace);

	// 主题设置备份开始
	$str1 = explode('/themes/', Helper::options()->themeUrl);
	$str2 = explode('/', $str1[1]);
	$name=$str2[0];
	$db = Typecho_Db::get();
	$sjdq=$db->fetchRow($db->select()->from ('table.options')->where ('name = ?', 'theme:'.$name));
	$ysj = $sjdq['value'];

	if(isset($_POST['type']))
	{ 
	// CSRF 校验：验证 Typecho 安全 token。
	$security = Typecho_Widget::widget('Widget_Security');
	$expected = $security->getToken('theme-backup');
	if (!isset($_POST['_']) || $_POST['_'] !== $expected) {
		echo '<div class="tongzhi col-mb-12 home">安全校验失败，请刷新页面后重试。</div>';
	} else {
	if($_POST["type"]=="备份模板设置数据"){
		// 创建带时间戳的备份
		$timestamp = time();
		$backupKey = 'theme:'.$name.'bf_'.$timestamp;
		
		if($ysj){
			$insert = $db->insert('table.options')
			->rows(array('name' => $backupKey,'user' => '0','value' => $ysj));
			$insertId = $db->query($insert);
			
			// 清理旧备份
			cleanOldBackups($db, $name, 2);
			
			echo '<div class="tongzhi col-mb-12 home">备份完成，请等待自动刷新！如果等不到请点击';
			?>	    
			<a href="<?php Helper::options()->adminUrl('options-theme.php'); ?>">这里</a></div>
			<script language="JavaScript">window.setTimeout("location='<?php Helper::options()->adminUrl('options-theme.php'); ?>'", 2500);</script>
			<?php
		}
				}
	if($_POST["type"]=="还原模板设置数据"){
		// 获取最新的备份
		$latestBackup = $db->fetchRow(
			$db->select()->from('table.options')
			->where('name LIKE ?', 'theme:'.$name.'bf_%')
			->order('name', Typecho_Db::SORT_DESC)
			->limit(1)
		);
		
		if($latestBackup){
			$bsj = $latestBackup['value'];
			$update = $db->update('table.options')->rows(array('value'=>$bsj))->where('name = ?', 'theme:'.$name);
			$updateRows= $db->query($update);
			echo '<div class="tongzhi col-mb-12 home">检测到模板备份数据，恢复完成，请等待自动刷新！如果等不到请点击';
			?>	    
			<a href="<?php Helper::options()->adminUrl('options-theme.php'); ?>">这里</a></div>
			<script language="JavaScript">window.setTimeout("location='<?php Helper::options()->adminUrl('options-theme.php'); ?>'", 2000);</script>
			<?php
		}else{
			echo '<div class="tongzhi col-mb-12 home">没有模板备份数据，恢复不了哦！</div>';
		}
	}
	if($_POST["type"]=="删除备份数据"){
		// 删除所有备份
		$delete = $db->delete('table.options')->where('name LIKE ?', 'theme:'.$name.'bf_%');
		$deletedRows = $db->query($delete);
		echo '<div class="tongzhi col-mb-12 home">删除成功，请等待自动刷新，如果等不到请点击';
		?>	    
		<a href="<?php Helper::options()->adminUrl('options-theme.php'); ?>">这里</a></div>
		<script language="JavaScript">window.setTimeout("location='<?php Helper::options()->adminUrl('options-theme.php'); ?>'", 2500);</script>
		<?php
	}
	if($_POST["type"]=="恢复默认设置"){
		// 延迟到所有选项定义完成后再写入默认值
		$GLOBALS['initialResetRequested'] = true;
		echo '<div class="tongzhi col-mb-12 home">已恢复默认设置，请等待自动刷新，如果等不到请点击';
		?>	    
		<a href="<?php Helper::options()->adminUrl('options-theme.php'); ?>">这里</a></div>
		<script language="JavaScript">window.setTimeout("location='<?php Helper::options()->adminUrl('options-theme.php'); ?>'", 2500);</script>
		<?php
	}
	if($_POST["type"]=="检查更新"){
		$release = initialFetchLatestRelease();
		if ($release) {
			initialUpdateCache($db, $name, $release);
		} else {
			echo '<div class="tongzhi col-mb-12 home">检查更新失败：无法访问 GitHub，请稍后重试，或直接前往 GitHub Releases 页面查看。</div>';
		}
	}
	}
		}

	// 获取备份列表
	$backups = $db->fetchAll(
		$db->select()->from('table.options')
		->where('name LIKE ?', 'theme:'.$name.'bf_%')
		->order('name', Typecho_Db::SORT_DESC)
	);
	
	echo '<style>
	.initial-backup-btn { padding: 5px 10px; border: 1px solid #ddd; border-radius: 3px; cursor: pointer; font-size: 14px; }
	.initial-backup-btn-primary { background-color: #4CAF50; color: white; border-color: #4CAF50; }
	.initial-backup-btn-warning { background-color: #ff9800; color: white; border-color: #ff9800; }
	.initial-backup-btn-danger { background-color: #f44336; color: white; border-color: #f44336; }
	.initial-backup-btn:hover { opacity: 0.8; }
	</style>
	<form class="protected home col-mb-12" action="?'.$name.'bf" method="post">
		<input type="hidden" name="_" value="' . Typecho_Widget::widget('Widget_Security')->getToken('theme-backup') . '" />
	<div>
	<h3>主题设置备份管理</h3>
	<div style="margin-bottom: 15px;">
		<input type="submit" name="type" class="initial-backup-btn initial-backup-btn-primary" value="备份模板设置数据" onclick="return confirm(\'确定要备份当前设置吗？\')" />&nbsp;&nbsp;
		<input type="submit" name="type" class="initial-backup-btn initial-backup-btn-warning" value="还原模板设置数据" onclick="return confirm(\'确定要恢复备份设置吗？这将覆盖当前的设置。\')" />&nbsp;&nbsp;
		<input type="submit" name="type" class="initial-backup-btn initial-backup-btn-danger" value="删除备份数据" onclick="return confirm(\'确定要删除所有备份数据吗？此操作不可恢复。\')" />&nbsp;&nbsp;
		<input type="submit" name="type" class="initial-backup-btn initial-backup-btn-danger" value="恢复默认设置" onclick="return confirm(\'确定要把所有主题设置恢复为默认值吗？\') && confirm(\'此操作会清空当前全部设置，已有备份不受影响，确定继续？\')" />
	</div>
	';
	
	// 显示备份列表
	if ($backups) {
		echo '<div style="margin-top: 15px;">
		<h4>备份列表（最近 ' . count($backups) . ' 个）</h4>
		<ul style="list-style: none; padding: 0;">';
		foreach ($backups as $backup) {
			$backupName = $backup['name'];
			$timestamp = str_replace('theme:'.$name.'bf_', '', $backupName);
			$backupTime = date('Y-m-d H:i:s', $timestamp);
			echo '<li style="margin: 5px 0; padding: 5px; background: #f5f5f5; border-radius: 3px;">
				<strong>备份时间：</strong>' . $backupTime . '<br>
				<strong>备份文件：</strong>' . $backupName . '
			</li>';
		}
		echo '</ul>
		</div>';
	} else {
		echo '<div style="margin-top: 15px; color: #999;">暂无备份数据</div>';
	}
	
	echo '</div>
	</form>';

	// 版本更新检查
	$currentVersion = defined('INITIAL_VERSION_NUMBER') ? INITIAL_VERSION_NUMBER : '';
	$updateCache = initialUpdateCache($db, $name);
	$latestVersion = ($updateCache && !empty($updateCache['tag'])) ? ltrim($updateCache['tag'], 'vV') : '';
	$hasUpdate = ($latestVersion && $currentVersion) ? version_compare($latestVersion, $currentVersion, '>') : false;
	$checkedAt = ($updateCache && !empty($updateCache['checked'])) ? date('Y-m-d H:i', (int) $updateCache['checked']) : '';
	$publishedAt = ($updateCache && !empty($updateCache['published'])) ? date('Y-m-d', strtotime($updateCache['published'])) : '';
	$releaseNotes = ($updateCache && !empty($updateCache['body'])) ? $updateCache['body'] : '';
	$releaseNotes = function_exists('mb_substr')
		? mb_substr($releaseNotes, 0, 1200, 'UTF-8')
		: substr($releaseNotes, 0, 1200);

	echo '<div style="margin-top: 20px; padding: 16px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px;">';
	echo '<h4 style="margin: 0 0 10px;">版本更新</h4>';
	echo '<p style="margin: 0 0 10px;">当前版本：<strong>v' . htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8') . '</strong></p>';
	if ($updateCache) {
		echo '<p style="margin: 0 0 10px;">最新版本：<strong>v' . htmlspecialchars($latestVersion, ENT_QUOTES, 'UTF-8') . '</strong>' . ($publishedAt ? '（发布于 ' . $publishedAt . '）' : '') . '</p>';
		if ($hasUpdate) {
			echo '<p style="margin: 0 0 10px; color: #2f855a; font-weight: 600;">发现新版本，请前往 GitHub 下载更新包。</p>';
		} else {
			echo '<p style="margin: 0 0 10px; color: #555;">当前已是最新版本。</p>';
		}
		if ($releaseNotes !== '') {
			echo '<details style="margin: 0 0 10px;"><summary style="cursor: pointer;">更新说明</summary><div style="margin-top: 8px; padding: 10px; background: #f7f8fa; border-radius: 6px; white-space: pre-wrap; font-size: 13px; max-height: 220px; overflow: auto;">' . htmlspecialchars($releaseNotes, ENT_QUOTES, 'UTF-8') . '</div></details>';
		}
		if ($checkedAt !== '') {
			echo '<p style="margin: 0 0 10px; color: #999; font-size: 12px;">上次检查：' . $checkedAt . '</p>';
		}
	} else {
		echo '<p style="margin: 0 0 10px; color: #999;">尚未检查更新。</p>';
	}
	echo '<form class="initial-update-form" action="?' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . 'bf" method="post" style="margin: 0;">';
	echo '<input type="hidden" name="_" value="' . Typecho_Widget::widget('Widget_Security')->getToken('theme-backup') . '" />';
	echo '<input type="submit" name="type" class="initial-backup-btn initial-backup-btn-primary" value="检查更新" />';
	if ($updateCache && !empty($updateCache['url'])) {
		echo '&nbsp;&nbsp;<a class="initial-backup-btn" style="text-decoration: none; display: inline-block;" href="' . htmlspecialchars($updateCache['url'], ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">查看 GitHub Release</a>';
	}
	echo '&nbsp;&nbsp;<a class="initial-backup-btn" style="text-decoration: none; display: inline-block;" href="https://www.886a.top/" target="_blank" rel="noopener">访问博客</a>';
	echo '</form>';
	echo '</div>';

	// 恢复默认设置：把所有选项的默认值写入配置，保证前台与设置页立即一致
	if (!empty($GLOBALS['initialResetRequested'])) {
		$defaults = method_exists($form, 'getValues') ? $form->getValues() : array();
		$configJson = json_encode($defaults);
		$existing = $db->fetchRow($db->select()->from('table.options')->where('name = ?', 'theme:'.$name));
		if ($existing) {
			$db->query($db->update('table.options')->rows(array('value' => $configJson))->where('name = ?', 'theme:'.$name));
		} else {
			$db->query($db->insert('table.options')->rows(array('name' => 'theme:'.$name, 'user' => '0', 'value' => $configJson)));
		}
		unset($GLOBALS['initialResetRequested']);
	}
	// 主题设置备份结束
}

function themeInit($archive) {
	$options = Helper::options();
	if ($archive->is('single') && $archive->allow('comment')) {
		startCommentSession();
	}
	$options->commentsAntiSpam = false;
	if ($options->PjaxOption || FindContents('page-whisper.php', 'commentsNum', 'd')) {
		$options->commentsOrder = 'DESC';
		$options->commentsPageDisplay = 'first';
	}
	if ($archive->is('single')) {
		$archive->content = hrefOpen($archive->content);
		if ($options->LazyLoad) {
			$archive->content = lazyLoadImages($archive->content);
		}
		if ($options->AttUrlReplace) {
			$archive->content = UrlReplace($archive->content);
		}
		if ($archive->is('post') && (($options->catalog == 'post' && $archive->fields->catalog) || $options->catalog == 'open')) {
			$archive->content = createCatalog($archive->content);
		}
	}
}

function cjUrl($path) {
	$options = Helper::options();
	$version = constant("INITIAL_VERSION_NUMBER");
	$assetPath = __DIR__ . '/' . ltrim($path, '/');
	$modified = is_file($assetPath) ? @filemtime($assetPath) : false;
	if ($modified) {
		$version .= '.' . $modified;
	}
	$ver = '?ver=' . rawurlencode($version);
	if ($options->cjcdnAddress) {
		echo rtrim($options->cjcdnAddress, '/').'/'.$path.$ver;
	} else {
		$options->themeUrl($path.$ver);
	}
}

function hrefOpen($obj) {
	return preg_replace('/<a\b([^>]+?)\bhref="((?!'.addcslashes(Helper::options()->index, '/._-+=#?&').'|\#).*?)"([^>]*?)>/i', '<a\1href="\2"\3 target="_blank">', $obj);
}
// 将普通img标签转换为支持lazysizes的格式
function lazyLoadImages($content) {
    if (!Helper::options()->LazyLoad) return $content;
    $count = 0;
    return preg_replace_callback('/<img([^>]+?)src=["\']([^"\']+)["\']([^>]*)>/i', function($matches) use (&$count) {
        $count++;
        $img = $matches[0];
        // 首图片不懒加载
        if ($count == 1) return $img;
        // 后续图片懒加载
        $img = preg_replace('/\s+src=["\'][^"\']+["\']/i', '', $img, 1);
        return str_replace('<img', '<img class="lazyload" data-src="'.$matches[2].'" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" loading="lazy"', $img);
    }, $content);
}

function UrlReplace($obj) {
	$list = explode(PHP_EOL, Helper::options()->AttUrlReplace);
	foreach ($list as $tmp) {
		list($old, $new) = explode('=', $tmp);
		$obj = str_replace($old, $new, $obj);
	}
	return $obj;
}

function postThumb($obj) {
	$thumb = $obj->fields->thumb;
	if (!$thumb) {
		return false;
	}
	if (is_numeric($thumb)) {
		preg_match_all('/<img.*?src="(.*?)".*?[\/]?>/i', $obj->content, $matches);
		if (isset($matches[1][$thumb-1])) {
			$thumb = $matches[1][$thumb-1];
		} else {
			return false;
		}
	}
	if (Helper::options()->AttUrlReplace) {
		$thumb = UrlReplace($thumb);
	}
	// 缩略图使用文章标题作为替代文本，避免列表图片缺少 alt。
	$alt = htmlspecialchars($obj->title, ENT_QUOTES, 'UTF-8');
    return Helper::options()->LazyLoad 
        ? '<img class="lazyload" data-src="'.$thumb.'" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" loading="lazy" alt="'.$alt.'" />'
        : '<img src="'.$thumb.'" alt="'.$alt.'" />';
}

function Postviews($archive) {
	$db = Typecho_Db::get();
	$cid = $archive->cid;
	if (!array_key_exists('views', $db->fetchRow($db->select()->from('table.contents')))) {
		$db->query('ALTER TABLE `'.$db->getPrefix().'contents` ADD `views` INT(10) DEFAULT 0;');
	}
	$exist = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid))['views'];
	if ($archive->is('single')) {
		$cookie = Typecho_Cookie::get('contents_views');
		$cookie = $cookie ? explode(',', $cookie) : array();
		if (!in_array($cid, $cookie)) {
			$db->query($db->update('table.contents')
				->rows(array('views' => (int)$exist+1))
				->where('cid = ?', $cid));
			$exist = (int)$exist+1;
			array_push($cookie, $cid);
			$cookie = implode(',', $cookie);
			Typecho_Cookie::set('contents_views', $cookie);
		}
	}
	echo $exist == 0 ? '暂无阅读' : $exist.' 次阅读';
}

function getSiteStats() {
    $db = Typecho_Db::get();
    $stat = Typecho_Widget::widget('Widget_Stat');
    $options = Helper::options();
    
    $stats = array();
    
    $stats['posts'] = $stat->publishedPostsNum;
    
    $commentCount = $db->fetchObject($db->select(array('COUNT(coid)' => 'num'))
        ->from('table.comments')
        ->where('status = ?', 'approved'));
    $stats['comments'] = $commentCount->num;
    
    $startTime = 0;
    
    if ($options->SiteStatsDateType == 'custom' && !empty($options->SiteStatsCustomDate)) {
        $startTime = strtotime($options->SiteStatsCustomDate);
    }
    
    if ($startTime <= 0) {
        $firstPost = $db->fetchRow($db->select('created')->from('table.contents')
            ->where('type = ?', 'post')
            ->where('status = ?', 'publish')
            ->order('created', Typecho_Db::SORT_ASC)
            ->limit(1));
        if ($firstPost) {
            $startTime = $firstPost['created'];
        }
    }
    
    if ($startTime > 0) {
        $days = floor((time() - $startTime) / 86400);
        $stats['runtime'] = $days . ' 天';
    } else {
        $stats['runtime'] = '0 天';
    }
    
    $totalWords = 0;
    $posts = $db->fetchAll($db->select('text')->from('table.contents')
        ->where('type = ?', 'post')
        ->where('status = ?', 'publish'));
    foreach ($posts as $post) {
        $text = strip_tags($post['text']);
        $text = preg_replace('/\[.*?\]/', '', $text);
        $text = preg_replace('/\s/', '', $text);
        $totalWords += mb_strlen($text, 'UTF-8');
    }
    
    if ($totalWords >= 10000) {
        $stats['words'] = round($totalWords / 10000, 1) . ' 万字';
    } else {
        $stats['words'] = $totalWords . ' 字';
    }
    
    return $stats;
}

function Breadcrumbs($archive) {
	$options = Helper::options();
	if (!empty($options->Breadcrumbs) && in_array('Pageshow', $options->Breadcrumbs)) {
		echo '<div class="breadcrumbs">'.PHP_EOL .'<a href="'.$options->siteUrl.'">首页</a> &raquo; '.$archive->title.PHP_EOL .'</div>'.PHP_EOL;
	}
}

function NavigationCategories($archive, $aggregate = false) {
	$currentCategory = 0;
	if ($archive->is('category')) {
		$currentCategory = (int) $archive->mid;
	} elseif ($archive->is('post')) {
		$categories = $archive->categories;
		if (is_array($categories) && !empty($categories)) {
			$currentCategory = (int) $categories[0]['mid'];
		}
	}

	ob_start();
	$archive->widget(
		'Widget_Metas_Category_List@navigation',
		'current=' . $currentCategory
	)->listCategories(array(
		'wrapClass' => 'nav-category-tree',
		'itemClass' => 'nav-category-item'
	));
	$tree = trim(ob_get_clean());

	if (!$tree) {
		return;
	}

	if ($aggregate) {
		$title = Helper::options()->CategoryText ?: '分类';
		echo '<li class="menu-parent nav-category-root"><a role="button" tabindex="0" aria-haspopup="true">'
			. htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</a>' . $tree . '</li>';
		return;
	}

	// 展开模式下复用当前导航 ul，只移除分类树最外层的包装标签。
	$tree = preg_replace('/^<ul\b[^>]*>/', '', $tree, 1);
	$tree = preg_replace('/<\/ul>$/', '', $tree, 1);
	echo $tree;
}

function createCatalog($obj) {
	global $catalog;
	global $catalog_count;
	$catalog = array();
	$catalog_count = 0;
	$obj = preg_replace_callback('/<h([1-6])(.*?)>(.*?)<\/h\1>/i', function($obj) {
		global $catalog;
		global $catalog_count;
		$catalog_count ++;
		$catalog[] = array('text' => trim(strip_tags($obj[3])), 'depth' => $obj[1], 'count' => $catalog_count);
		return '<h'.$obj[1].$obj[2].'><a class="cl-offset" name="cl-'.$catalog_count.'"></a>'.$obj[3].'</h'.$obj[1].'>';
	}, $obj);
	return $obj.PHP_EOL .getCatalog();
}

function getCatalog() {
	global $catalog;
	$index = '';
	if ($catalog) {
		$index = '<ul>'.PHP_EOL;
		$prev_depth = '';
		$to_depth = 0;
		foreach($catalog as $catalog_item) {
			$catalog_depth = $catalog_item['depth'];
			if ($prev_depth) {
				if ($catalog_depth == $prev_depth) {
					$index .= '</li>'.PHP_EOL;
				} elseif ($catalog_depth > $prev_depth) {
					$to_depth++;
					$index .= PHP_EOL .'<ul>'.PHP_EOL;
				} else {
					$to_depth2 = ($to_depth > ($prev_depth - $catalog_depth)) ? ($prev_depth - $catalog_depth) : $to_depth;
					if ($to_depth2) {
						for ($i=0; $i<$to_depth2; $i++) {
							$index .= '</li>'.PHP_EOL .'</ul>'.PHP_EOL;
							$to_depth--;
						}
					}
					$index .= '</li>'.PHP_EOL;
				}
			}
			$index .= '<li><a href="#cl-'.$catalog_item['count'].'" onclick="Catalogswith()">'.$catalog_item['text'].'</a>';
			$prev_depth = $catalog_depth;
		}
		for ($i=0; $i<=$to_depth; $i++) {
			$index .= '</li>'.PHP_EOL .'</ul>'.PHP_EOL;
		}
	$index = '<div id="catalog-col">'.PHP_EOL .'<b>文章目录</b>'.PHP_EOL .$index.'<script>function Catalogswith(){document.getElementById("catalog-col").classList.toggle("catalog");document.getElementById("catalog").classList.toggle("catalog")}</script>'.PHP_EOL .'</div>'.PHP_EOL;
	}
	return $index;
}

function CommentAuthor($obj, $autoLink = NULL, $noFollow = NULL) {
	$options = Helper::options();
	$autoLink = $autoLink ? $autoLink : $options->commentsShowUrl;
	$noFollow = $noFollow ? $noFollow : $options->commentsUrlNofollow;
	if ($obj->url && $autoLink) {
		echo '<a href="'.$obj->url.'"'.($noFollow ? ' rel="external nofollow"' : NULL).(strstr($obj->url, $options->index) == $obj->url ? NULL : ' target="_blank"').'>'.$obj->author.'</a>';
	} else {
		echo $obj->author;
	}
}

function CommentAt($coid){
	$db = Typecho_Db::get();
	$prow = $db->fetchRow($db->select('parent')->from('table.comments')
		->where('coid = ? AND status = ?', $coid, 'approved'));
	$parent = $prow['parent'];
	if ($prow && $parent != '0') {
		$arow = $db->fetchRow($db->select('author')->from('table.comments')
			->where('coid = ? AND status = ?', $parent, 'approved'));
		echo '<b class="comment-at">@'.$arow['author'].'</b>';
	}
}

function Contents_Post_Initial($limit = 10, $order = 'created') {
	$db = Typecho_Db::get();
	$options = Helper::options();
	$posts = $db->fetchAll($db->select()->from('table.contents')
		->where('type = ? AND status = ? AND created < ?', 'post', 'publish', $options->time)
		->order($order, Typecho_Db::SORT_DESC)
		->limit($limit));
	if ($posts) {
		$widget = Typecho_Widget::widget('Widget_Abstract_Contents');
		foreach($posts as $post) {
			$widget->push($post);
			echo '<li><a'.($widget->hidden && $options->PjaxOption ? '' : ' href="'.$widget->permalink.'"').'>'.htmlspecialchars($widget->title).'</a></li>'.PHP_EOL;
		}
	} else {
		echo '<li>暂无文章</li>'.PHP_EOL;
	}
}

function Contents_Post_Random($limit = 10) {
	$db = Typecho_Db::get();
	$options = Helper::options();
	$posts = $db->fetchAll($db->select()->from('table.contents')
		->where('type = ? AND status = ? AND created < ?', 'post', 'publish', $options->time)
		->order('RAND()')
		->limit($limit));
	if ($posts) {
		$widget = Typecho_Widget::widget('Widget_Abstract_Contents');
		foreach($posts as $post) {
			$widget->push($post);
			echo '<li><a'.($widget->hidden && $options->PjaxOption ? '' : ' href="'.$widget->permalink.'"').'>'.htmlspecialchars($widget->title).'</a></li>'.PHP_EOL;
		}
	} else {
		echo '<li>暂无文章</li>'.PHP_EOL;
	}
}

function InitialRelatedPosts($archive, $limit = 4) {
	if (!$archive->is('post') || $archive->hidden) {
		return;
	}

	$limit = max(1, min(8, (int) $limit));
	$db = Typecho_Db::get();
	$options = Helper::options();
	$posts = array();
	$excluded = array((int) $archive->cid);

	// 沿用 Typecho 核心 Related 组件的字段和过滤条件，分阶段补足推荐结果。
	$getMetaIds = function($metas) {
		$ids = array();
		if (!is_array($metas)) {
			return $ids;
		}

		foreach ($metas as $meta) {
			if (isset($meta['mid'])) {
				$ids[] = (int) $meta['mid'];
			}
		}

		return array_values(array_unique(array_filter($ids)));
	};

	$fetchByMetas = function($metaIds, $count) use ($db, $options, &$excluded) {
		if (!$metaIds || $count < 1) {
			return array();
		}

		$metaIds = array_map('intval', $metaIds);
		$excludedIds = array_map('intval', $excluded);
		$select = $db->select(
			'DISTINCT table.contents.cid',
			'table.contents.title',
			'table.contents.slug',
			'table.contents.created',
			'table.contents.authorId',
			'table.contents.modified',
			'table.contents.type',
			'table.contents.status',
			'table.contents.text',
			'table.contents.commentsNum',
			'table.contents.order',
			'table.contents.template',
			'table.contents.password',
			'table.contents.allowComment',
			'table.contents.allowPing',
			'table.contents.allowFeed'
		)->from('table.contents')
			->join('table.relationships', 'table.contents.cid = table.relationships.cid')
			->where('table.relationships.mid IN (' . implode(',', $metaIds) . ')')
			->where('table.contents.cid NOT IN (' . implode(',', $excludedIds) . ')')
			->where('table.contents.status = ?', 'publish')
			->where('table.contents.password IS NULL')
			->where('table.contents.created < ?', $options->time)
			->where('table.contents.type = ?', 'post')
			->order('table.contents.created', Typecho_Db::SORT_DESC)
			->limit($count);

		return $db->fetchAll($select);
	};

	$appendPosts = function($items) use (&$posts, &$excluded, $limit) {
		foreach ($items as $item) {
			$cid = isset($item['cid']) ? (int) $item['cid'] : 0;
			if (!$cid || in_array($cid, $excluded, true)) {
				continue;
			}

			$posts[] = $item;
			$excluded[] = $cid;

			if (count($posts) >= $limit) {
				break;
			}
		}
	};

	$appendPosts($fetchByMetas(
		$getMetaIds($archive->tags),
		$limit - count($posts)
	));
	$appendPosts($fetchByMetas(
		$getMetaIds($archive->categories),
		$limit - count($posts)
	));

	if (count($posts) < $limit) {
		$latest = $db->fetchAll(
			$db->select()->from('table.contents')
			->where('table.contents.cid NOT IN (' . implode(',', array_map('intval', $excluded)) . ')')
			->where('table.contents.status = ?', 'publish')
			->where('table.contents.password IS NULL')
			->where('table.contents.created < ?', $options->time)
			->where('table.contents.type = ?', 'post')
			->order('table.contents.created', Typecho_Db::SORT_DESC)
			->limit($limit - count($posts))
		);
		$appendPosts($latest);
	}

	if (!$posts) {
		return;
	}

	$widget = Typecho_Widget::widget('Widget_Abstract_Contents@relatedPosts');
	echo '<section class="related-posts" aria-labelledby="related-posts-title">' . PHP_EOL;
	echo '<h2 id="related-posts-title" class="related-posts__title">' . _t('推荐文章') . '</h2>' . PHP_EOL;
	echo '<ul class="related-posts__list">' . PHP_EOL;

	foreach ($posts as $post) {
		$widget->push($post);
		$title = htmlspecialchars(
			strip_tags(htmlspecialchars_decode($widget->title, ENT_QUOTES)),
			ENT_QUOTES,
			'UTF-8'
		);
		$permalink = htmlspecialchars($widget->permalink, ENT_QUOTES, 'UTF-8');
		$created = (int) $post['created'];

		echo '<li class="related-posts__item"><a href="' . $permalink . '">'
			. '<span class="related-posts__name">' . $title . '</span>'
			. '<time datetime="' . date('c', $created) . '">'
			. date('Y-m-d', $created) . '</time></a></li>' . PHP_EOL;
	}

	echo '</ul>' . PHP_EOL . '</section>' . PHP_EOL;
}

class Initial_Widget_Comments_Recent extends Widget_Abstract_Comments
{
	public function __construct($request, $response, $params = NULL) {
		parent::__construct($request, $response, $params);
		$this->parameter->setDefault(array('pageSize' => $this->options->commentsListSize, 'parentId' => 0, 'ignoreAuthor' => false));
	}
	public function execute() {
		$select  = $this->select()->limit($this->parameter->pageSize)
		->where('table.comments.status = ?', 'approved')
		->order('table.comments.coid', Typecho_Db::SORT_DESC);
		if ($this->parameter->parentId) {
			$select->where('cid = ?', $this->parameter->parentId);
		}
		if ($this->options->commentsShowCommentOnly) {
			$select->where('type = ?', 'comment');
		}
		if ($this->parameter->ignoreAuthor) {
			$select->where('ownerId <> authorId');
		}
		$page_whisper = FindContents('page-whisper.php', 'commentsNum', 'd');
		if ($page_whisper) {
			$select->where('cid <> ? OR (cid = ? AND parent <> ?)', $page_whisper[0]['cid'], $page_whisper[0]['cid'], '0');
		}
		$this->db->fetchAll($select, array($this, 'push'));
	}
}

function FindContents($val = NULL, $order = 'order', $sort = 'a', $publish = NULL) {
	$db = Typecho_Db::get();
	$sort_dir = ($sort == 'a') ? Typecho_Db::SORT_ASC : Typecho_Db::SORT_DESC;
	$select = $db->select()->from('table.contents')
		->where('created < ?', Helper::options()->time)
		->order($order, $sort_dir);
	if ($val) {
		$select->where('template = ?', $val);
	}
	if ($publish) {
		$select->where('status = ?','publish');
	}
	$rows = $db->fetchAll($select);
	return empty($rows) ? NULL : $rows;
}

// 使用 Typecho 的属性白名单过滤轻语内容，避免评论中的事件属性被执行。
function filterWhisperContent($content, $allowedTags) {
	$allowedTags .= '<a href="" title="" target=""><img src="" alt="" title="">' . Helper::options()->commentsHTMLTagAllowed;
	$content = Typecho_Common::stripTags($content, $allowedTags);
	return preg_replace_callback('/\s(href|src)\s*=\s*([\'"])(.*?)\2/is', function($matches) {
		$url = html_entity_decode($matches[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$normalized = preg_replace('/[\x00-\x20\x7f]+/', '', trim($url));
		$scheme = parse_url($normalized, PHP_URL_SCHEME);
		$allowed = strtolower($matches[1]) == 'href'
			? array('http', 'https', 'mailto')
			: array('http', 'https');
		if ($scheme !== NULL && $scheme !== false && !in_array(strtolower($scheme), $allowed, true)) {
			return '';
		}
		return $matches[0];
	}, $content);
}

function Whisper($sidebar = NULL) {
	$db = Typecho_Db::get();
	$options = Helper::options();
	
	$sort = Typecho_Db::SORT_DESC;
	$select = $db->select()->from('table.contents')
		->where('created < ?', $options->time)
		->where('template = ?', 'page-whisper.php')
		->order('commentsNum', $sort);
	$pages = $db->fetchAll($select);
	
	$p = $sidebar ? 'li' : 'p';
	$remind = '';
	
	if (Typecho_Widget::widget('Widget_User')->pass('editor', true) && (!$pages || isset($pages[1]))) {
		$remind = '<'.$p.' class="notice"><b>仅管理员可见: </b>'.($pages ? '发现多个"轻语"模板页面，已自动选取内容较多的页面来展示，请删除多余模板页面。' : '未找到"轻语"模板页面，请创建"轻语"模板页面。').'</'.$p.'>'.PHP_EOL;
	}
	
	if ($pages) {
		$widget = Typecho_Widget::widget('Widget_Abstract_Contents');
		$widget->push($pages[0]);
		
		$title = $sidebar ? '<h3 class="widget-title">'.$widget->title.'</h3>' : '<h2 class="post-title"><a href="'.$widget->permalink.'">'.$widget->title.'<span class="more">···</span></a></h2>';
		$comment = $db->fetchAll($db->select()->from('table.comments')
			->where('cid = ? AND status = ? AND parent = ?', $widget->cid, 'approved', '0')
			->order('coid', Typecho_Db::SORT_DESC)
			->limit(1));
		if ($comment) {
			$content = hrefOpen(Markdown::convert($comment[0]['text']));
			if ($options->AttUrlReplace) {
				$content = UrlReplace($content);
			}
			$content = filterWhisperContent($content, '<p><br><strong><pre><code>') . ($sidebar ? PHP_EOL .'<li class="more"><a href="'.$widget->permalink.'">查看更多...</a></li>' : '');
		} else {
			$content = '<'.$p.'>暂无内容</'.$p.'>';
		}
	} else {
		$title = $sidebar ? '<h3 class="widget-title">轻语</h3>' : '<h2 class="post-title"><a>轻语</a></h2>';
		$content = '<'.$p.'>暂无内容</'.$p.'>';
	}
	echo $title.PHP_EOL .($sidebar ? '<ul class="widget-list whisper">' : '<div class="post-content">').PHP_EOL .$content.PHP_EOL .$remind.($sidebar ? '</ul>' : '</div>').PHP_EOL;
}

function Links($sorts = NULL, $icon = 0) {
	$db = Typecho_Db::get();
	$link = NULL;
	$list = NULL;
	$page_links = FindContents('page-links.php', 'order', 'a');
	if ($page_links) {
		$exist = $db->fetchRow($db->select()->from('table.fields')
			->where('cid = ? AND name = ?', $page_links[0]['cid'], 'links'));
		if (empty($exist)) {
			$db->query($db->insert('table.fields')
				->rows(array(
					'cid'           =>  $page_links[0]['cid'],
					'name'          =>  'links',
					'type'          =>  'str',
					'str_value'     =>  NULL,
					'int_value'     =>  0,
					'float_value'   =>  0
				)));
			return NULL;
		}
		$list = $exist['str_value'];
	}
	if ($list) {
		$list = explode(PHP_EOL, $list);
		foreach ($list as $val) {
			list($name, $url, $description, $logo, $sort) = explode(',', $val);
			if ($sorts) {
				$arr = explode(',', $sorts);
				if ($sort && in_array($sort, $arr)) {
					$link .= '<li><a'.($url ? ' href="'.$url.'"' : '').($icon==1&&$url ? ' class="l_logo"' : '').' title="'.$description.'" target="_blank">'.($icon==1&&$url ? '<img src="'.($logo ? $logo : rtrim($url, '/').'/favicon.ico').'" onerror="erroricon(this)">' : '').'<span>'.($url ? $name : '<del>'.$name.'</del>').'</span></a></li>'.PHP_EOL;
				}
			} else {
				$link .= '<li><a'.($url ? ' href="'.$url.'"' : '').($icon==1&&$url ? ' class="l_logo"' : '').' title="'.$description.'" target="_blank">'.($icon==1&&$url ? '<img src="'.($logo ? $logo : rtrim($url, '/').'/favicon.ico').'" onerror="erroricon(this)">' : '').'<span>'.($url ? $name : '<del>'.$name.'</del>').'</span></a></li>'.PHP_EOL;
			}
		}
	}
	echo $link ? $link : '<li>暂无链接</li>'.PHP_EOL;
}

function Playlist() {
	$options = Helper::options();
	$arr = explode(PHP_EOL, $options->MusicUrl);
	if ($options->MusicSet == 'shuffle') {
		shuffle($arr);
	}
	echo implode(',', $arr);
}

function compressHtml($html_source) {
	$chunks = preg_split('/(<!--<nocompress>-->.*?<!--<\/nocompress>-->|<nocompress>.*?<\/nocompress>|<pre.*?\/pre>|<textarea.*?\/textarea>|<script.*?\/script>)/msi', $html_source, -1, PREG_SPLIT_DELIM_CAPTURE);
	$compress = '';
	foreach ($chunks as $c) {
		if (strtolower(substr($c, 0, 19)) == '<!--<nocompress>-->') {
			$c = substr($c, 19, strlen($c) - 19 - 20);
			$compress .= $c;
			continue;
		} else if (strtolower(substr($c, 0, 12)) == '<nocompress>') {
			$c = substr($c, 12, strlen($c) - 12 - 13);
			$compress .= $c;
			continue;
		} else if (strtolower(substr($c, 0, 4)) == '<pre' || strtolower(substr($c, 0, 9)) == '<textarea') {
			$compress .= $c;
			continue;
		} else if (strtolower(substr($c, 0, 7)) == '<script' && strpos($c, '//') != false && (strpos($c, PHP_EOL) !== false || strpos($c, PHP_EOL) !== false)) {
			$tmps = preg_split('/(\r|\n)/ms', $c, -1, PREG_SPLIT_NO_EMPTY);
			$c = '';
			foreach ($tmps as $tmp) {
				if (strpos($tmp, '//') !== false) {
					if (substr(trim($tmp), 0, 2) == '//') {
						continue;
					}
					$chars = preg_split('//', $tmp, -1, PREG_SPLIT_NO_EMPTY);
					$is_quot = $is_apos = false;
					foreach ($chars as $key => $char) {
						if ($char == '"' && $chars[$key - 1] != '\\' && !$is_apos) {
							$is_quot = !$is_quot;
						} else if ($char == '\'' && $chars[$key - 1] != '\\' && !$is_quot) {
							$is_apos = !$is_apos;
						} else if ($char == '/' && $chars[$key + 1] == '/' && !$is_quot && !$is_apos) {
							$tmp = substr($tmp, 0, $key);
							break;
						}
					}
				}
				$c .= $tmp;
			}
		}
		$c = preg_replace('/[\\n\\r\\t]+/', ' ', $c);
		$c = preg_replace('/\\s{2,}/', ' ', $c);
		$c = preg_replace('/>\\s</', '> <', $c);
		$c = preg_replace('/\\/\\*.*?\\*\\//i', '', $c);
		$c = preg_replace('/<!--[^!]*-->/', '', $c);
		$compress .= $c;
	}
	return $compress;
}

function themeFields($layout) {
	// 可选的文章级 SEO 描述，留空时自动使用正文摘要。
	$description = new Typecho_Widget_Helper_Form_Element_Textarea('description', NULL, NULL, _t('SEO 描述'), _t('用于搜索结果和社交分享，建议控制在 80～160 个字符；留空则自动使用正文摘要'));
	$description->input->setAttribute('class', 'w-100');
	$layout->addItem($description);

	$thumb = new Typecho_Widget_Helper_Form_Element_Text('thumb', NULL, NULL, _t('自定义缩略图'), _t('在这里填入一个图片 URL 地址, 以添加本文的缩略图，若填入纯数字，例如 <b>3</b> ，则使用文章第三张图片作为缩略图（对应位置无图则不显示缩略图），留空则默认不显示缩略图'));
	$thumb->input->setAttribute('class', 'w-100');
	$layout->addItem($thumb);

	$catalog = new Typecho_Widget_Helper_Form_Element_Radio('catalog', 
	array(1 => _t('启用'),
	0 => _t('关闭')),
	0, _t('文章目录'), _t('默认关闭，启用则会在文章内显示“文章目录”（若文章内无任何标题，则不显示目录），需要在“控制台-设置外观-文章目录”启用“使用文章内设定”后，方可生效'));
	$layout->addItem($catalog);
}
/*回复可见样式开始*/
Typecho_Plugin::factory('Widget_Abstract_Contents')->excerptEx = array('InitialHiddenContent', 'filterExcerpt');
Typecho_Plugin::factory('Widget_Abstract_Contents')->contentEx = array('InitialHiddenContent', 'filterContent');
Typecho_Plugin::factory('Widget_Feedback')->finishComment = array('InitialHiddenContent', 'grantAfterComment');
class InitialHiddenContent {
	const COOKIE_PREFIX = 'initial_hidden_';
	const COOKIE_LIFETIME = 2592000;

	private static function protectCode($text) {
		return preg_replace_callback('/(```[\s\S]*?```|`[^`]+`|<code[\s\S]*?<\/code>|<pre[\s\S]*?<\/pre>)/', function($matches) {
			return str_replace(
				array('[hidden]', '[/hidden]'),
				array('&#91;hidden&#93;', '&#91;/hidden&#93;'),
				$matches[0]
			);
		}, $text);
	}

	private static function replace($text, $visible, $showPlaceholder = false) {
		$text = self::protectCode($text);
		$text = preg_replace_callback('/\[hidden\](.*?)(?:\[\/hidden\]|$)/is', function($matches) use ($visible, $showPlaceholder) {
			if ($visible) {
				return '<div class="reply2view">'.$matches[1].'</div>';
			}
			return $showPlaceholder
				? '<div class="reply2view">此处内容需要评论回复后方可阅读</div>'
				: '';
		}, $text);
		return str_replace('[/hidden]', '', $text);
	}

	private static function cookieName($cid) {
		return self::COOKIE_PREFIX.(int) $cid;
	}

	private static function signature($cid, $coid, $expires) {
		return hash_hmac(
			'sha256',
			(int) $cid.'|'.(int) $coid.'|'.(int) $expires,
			(string) Helper::options()->secret
		);
	}

	public static function filterExcerpt($con, $obj, $text) {
		return self::replace(empty($text) ? $con : $text, false);
	}

	public static function filterContent($con, $obj, $text) {
		$text = empty($text) ? $con : $text;
		return $obj->is('single')
			? self::render($text, $obj->cid)
			: self::replace($text, false);
	}

	public static function strip($text) {
		return self::replace($text, false);
	}

	public static function canView($cid) {
		if (Typecho_Widget::widget('Widget_User')->hasLogin()) {
			return true;
		}

		$value = Typecho_Cookie::get(self::cookieName($cid));
		if (!$value || substr_count($value, '.') !== 2) {
			return false;
		}

		list($coid, $expires, $signature) = explode('.', $value, 3);
		if (!ctype_digit($coid) || !ctype_digit($expires) || (int) $expires < time()) {
			return false;
		}

		if (!hash_equals(self::signature($cid, $coid, $expires), $signature)) {
			return false;
		}

		$db = Typecho_Db::get();
		return (bool) $db->fetchRow(
			$db->select('coid')->from('table.comments')
				->where('coid = ? AND cid = ?', (int) $coid, (int) $cid)
				->where('type = ? AND status = ?', 'comment', 'approved')
				->limit(1)
		);
	}

	public static function render($text, $cid) {
		return self::replace($text, self::canView($cid), true);
	}

	public static function grantAfterComment($feedback) {
		if ($feedback->type !== 'comment') {
			return;
		}

		$expires = time() + self::COOKIE_LIFETIME;
		$value = (int) $feedback->coid.'.'.$expires.'.'.self::signature(
			$feedback->cid,
			$feedback->coid,
			$expires
		);
		Typecho_Cookie::set(self::cookieName($feedback->cid), $value, $expires);
	}
}/*回复可见样式结束*/
/* 增加评论验证*/
function startCommentSession() {
	if (session_status() === PHP_SESSION_NONE) {
		@session_start();
	}
	return session_status() === PHP_SESSION_ACTIVE;
}

function spam_protection_math($cid = 0) {
	if (!startCommentSession()) {
		echo '<p class="notice">验证码暂时不可用，请刷新页面后重试。</p>';
		return;
	}
    $num1 = rand(1, 15);$num2 = rand(1, 15);
	$captchaId = bin2hex(random_bytes(16));
	$now = time();
	if (!isset($_SESSION['initial_math_challenges']) || !is_array($_SESSION['initial_math_challenges'])) {
		$_SESSION['initial_math_challenges'] = array();
	}
	foreach ($_SESSION['initial_math_challenges'] as $key => $challenge) {
		if (empty($challenge['expires']) || $challenge['expires'] < $now) {
			unset($_SESSION['initial_math_challenges'][$key]);
		}
	}
	$_SESSION['initial_math_challenges'][$captchaId] = array(
		'answer' => $num1 + $num2,
		'cid' => (int) $cid,
		'expires' => $now + 600
	);
    echo "<div style=\"display:flex;flex-direction: column;align-items: flex-start;\"><p for=\"math\" id=\"Verification_code\" style=\"margin:0\"><code>$num1</code>+<code>$num2</code> 等于：</p><input type=\"text\" name=\"sum\" class=\"text\" value=\"\" size=\"25\" id=\"sum\" tabindex=\"4\" style=\"flex:1\" placeholder=\"计算结果 *\">\n</div>";
    echo "<input type=\"hidden\" name=\"captchaId\" value=\"$captchaId\">";
}
/* 增加评论验证结束*/
// 注册评论验证码验证
Typecho_Plugin::factory('Widget_Feedback')->comment = array('CommentProtection', 'verify');
Typecho_Plugin::factory('Widget_Feedback')->trackback = array('CommentProtection', 'verify');
Typecho_Plugin::factory('Widget_Feedback')->pingback = array('CommentProtection', 'verify');
class CommentProtection {
    public static function verify($comment, $post, $result) {
		// 轻语页面的顶级内容必须由 editor 在服务端授权。
		if ($post->template === 'page-whisper.php'
			&& empty($comment['parent'])
			&& !Typecho_Widget::widget('Widget_User')->pass('editor', true)) {
			throw new Typecho_Widget_Exception(_t('只有编辑可以发布轻语.', '评论失败'));
		}
        if ($_REQUEST['text'] != null) {
			if (!startCommentSession()) {
				throw new Typecho_Widget_Exception(_t('验证码异常.', '评论失败'));
			}
			$captchaId = isset($_POST['captchaId']) ? $_POST['captchaId'] : '';
			$sum = isset($_POST['sum']) ? $_POST['sum'] : '';
			$challenge = isset($_SESSION['initial_math_challenges'][$captchaId])
				? $_SESSION['initial_math_challenges'][$captchaId]
				: NULL;
			if (!$challenge || $challenge['expires'] < time()) {
				unset($_SESSION['initial_math_challenges'][$captchaId]);
				throw new Typecho_Widget_Exception(_t('验证码已过期，请刷新页面后重试.', '评论失败'));
			}
			unset($_SESSION['initial_math_challenges'][$captchaId]);
			if ((int) $post->cid !== (int) $challenge['cid']) {
				throw new Typecho_Widget_Exception(_t('验证码异常.', '评论失败'));
			}
			if ($sum === '') {
				throw new Typecho_Widget_Exception(_t('请输入验证码.', '评论失败'));
			}
			if (!ctype_digit((string) $sum) || (int) $sum !== (int) $challenge['answer']) {
				throw new Typecho_Widget_Exception(_t('验证码错误.', '评论失败'));
			}
        }return $comment;
    }
}
