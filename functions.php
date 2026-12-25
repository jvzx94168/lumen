<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

define('LUMEN_VERSION', '1.0.11');

$lumenGravatar = Helper::options()->GravatarUrl;
if (!defined('__TYPECHO_GRAVATAR_PREFIX__') && !empty($lumenGravatar)) {
    define('__TYPECHO_GRAVATAR_PREFIX__', (string)$lumenGravatar);
}

/**
 * 安全读取主题配置（未保存或留空时返回默认值）
 */
function lumen_option($key, $default = null) {
    $val = Helper::options()->{$key};
    if ($val === null || $val === '') {
        return $default;
    }
    return $val;
}

/**
 * 读取开关型单选配置
 */
function lumen_is_on($key, $default = true) {
    $val = Helper::options()->{$key};
    if ($val === null || $val === '') {
        return (bool)$default;
    }
    return $val !== '0' && $val !== 0 && $val !== false;
}

/**
 * 读取多选框中的子项（首次启用未保存前使用默认数组）
 */
function lumen_has_flag($key, $flag, $defaults = array()) {
    $options = Helper::options();
    $val = $options->{$key};
    if ($val === null) {
        if ($options->lumenSaved) {
            return false;
        }
        return in_array($flag, $defaults, true);
    }
    return is_array($val) && in_array($flag, $val, true);
}

/**
 * 校验链接协议，防止输出 javascript: 等危险协议
 */
function lumen_safe_url($url) {
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }
    if (preg_match('/^(https?:\/\/|\/\/|\/(?!\/))/i', $url)) {
        return $url;
    }
    return '';
}

/**
 * 主题后台配置项
 */
function themeConfig($form) {
    $savedFlag = new Typecho_Widget_Helper_Form_Element_Hidden('lumenSaved', null, '1');
    $form->addInput($savedFlag);

    /* ---------- 品牌与头部 ---------- */
    $logoUrl = new Typecho_Widget_Helper_Form_Element_Text(
        'logoUrl', null, null,
        _t('站点 LOGO 地址'),
        _t('填入图片 URL 以显示 LOGO，留空仅显示文字标题。')
    );
    $form->addInput($logoUrl);

    $customTitle = new Typecho_Widget_Helper_Form_Element_Text(
        'customTitle', null, null,
        _t('自定义头部标题'),
        _t('仅替换页面左上角可见标题，与后台「站点名称」互不冲突，留空则使用站点名称。')
    );
    $form->addInput($customTitle);

    $titleForm = new Typecho_Widget_Helper_Form_Element_Radio(
        'titleForm',
        array('title' => _t('仅文字'), 'logo' => _t('仅 LOGO'), 'all' => _t('LOGO + 文字')),
        'title',
        _t('头部标题显示方式'),
        _t('选择 LOGO 模式前请先在上方填写 LOGO 地址。')
    );
    $form->addInput($titleForm);

    $headerSubtitle = new Typecho_Widget_Helper_Form_Element_Text(
        'headerSubtitle', null, null,
        _t('头部可见副标题（刊头签名）'),
        _t('直接渲染在头部主标题下方，带强调色圆点，不影响 SEO meta 描述；留空则隐藏。例如：您的短暂驻足，让这里更有温度')
    );
    $form->addInput($headerSubtitle);

    $subTitle = new Typecho_Widget_Helper_Form_Element_Text(
        'subTitle', null, null,
        _t('首页浏览器标签副标题'),
        _t('仅在首页的浏览器标签中显示，格式为：站点名称 - 副标题。')
    );
    $form->addInput($subTitle);

    $favicon = new Typecho_Widget_Helper_Form_Element_Text(
        'favicon', null, null,
        _t('Favicon 图标地址'),
        _t('填入图标 URL，留空则不单独设置。')
    );
    $form->addInput($favicon);

    /* ---------- 布局、配色与阅读体验 ---------- */
    $OneCOL = new Typecho_Widget_Helper_Form_Element_Radio(
        'OneCOL',
        array(1 => _t('单栏居中（推荐）'), 0 => _t('双栏（含侧边栏）')),
        1,
        _t('布局模式'),
        _t('Lumen 默认采用清爽专注的单栏居中布局，可随时切回双栏侧边栏模式。')
    );
    $form->addInput($OneCOL);

    $contentWidth = new Typecho_Widget_Helper_Form_Element_Text(
        'contentWidth', null, '760',
        _t('单栏正文最大宽度（px）'),
        _t('填入纯数字（范围 640 ~ 1080），默认 760。')
    );
    $form->addInput($contentWidth);

    $colorTheme = new Typecho_Widget_Helper_Form_Element_Radio(
        'colorTheme',
        array('auto' => _t('跟随系统'), 'light' => _t('默认浅色'), 'dark' => _t('默认暗黑')),
        'auto',
        _t('默认配色模式'),
        _t('访客仍可通过顶栏按钮随时手动切换并记忆偏好（无首帧闪屏）。')
    );
    $form->addInput($colorTheme);

    $accentColor = new Typecho_Widget_Helper_Form_Element_Radio(
        'accentColor',
        array('blue' => _t('科技蓝（默认）'), 'teal' => _t('墨青'), 'indigo' => _t('靛紫'), 'slate' => _t('极简灰')),
        'blue',
        _t('主题强调色'),
        _t('同时联动标题竖条、链接、目录高亮、按钮与引用框配色。')
    );
    $form->addInput($accentColor);

    $HeadFixed = new Typecho_Widget_Helper_Form_Element_Radio(
        'HeadFixed',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('固定毛玻璃顶栏'),
        _t('启用后顶栏固定在窗口上方无抖动，滚动时自动呈现半透明毛玻璃与轻阴影。')
    );
    $form->addInput($HeadFixed);

    $readingProgress = new Typecho_Widget_Helper_Form_Element_Radio(
        'readingProgress',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('顶部阅读进度条'),
        _t('窗口最顶端 2px 极细强调色进度条。')
    );
    $form->addInput($readingProgress);

    $scrollTop = new Typecho_Widget_Helper_Form_Element_Radio(
        'scrollTop',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('右下角回到顶部按钮'),
        _t('页面向下滚动超过 300px 时自动淡入显示。')
    );
    $form->addInput($scrollTop);

    $scrollBottom = new Typecho_Widget_Helper_Form_Element_Radio(
        'scrollBottom',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('右下角回到底部按钮'),
        _t('与回到顶部按钮对称显示，便于长文快速跳至文末或评论区；短页面或接近底部时自动隐藏。')
    );
    $form->addInput($scrollBottom);

    $catalog = new Typecho_Widget_Helper_Form_Element_Radio(
        'catalog',
        array('open' => _t('自动启用（推荐）'), 'post' => _t('按单篇设定'), 0 => _t('全部关闭')),
        'open',
        _t('悬浮文章目录（TOC）'),
        _t('桌面宽屏悬浮于正文右侧，窄屏或正文较宽时自动收纳为右下角按钮；文章内 h2/h3 标题少于 2 个时自动隐藏。')
    );
    $form->addInput($catalog);

    $codeCopy = new Typecho_Widget_Helper_Form_Element_Radio(
        'codeCopy',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('代码块语言标签与复制按钮'),
        _t('自动识别代码块语言并固定在顶部工具栏（横向滚动不遮挡，兼容 HTTP 与 HTTPS）。')
    );
    $form->addInput($codeCopy);

    $codeFold = new Typecho_Widget_Helper_Form_Element_Radio(
        'codeFold',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('长代码块自动折叠'),
        _t('仅对高度超过 480px 且不少于 22 行的长代码块生效，底部提供展开/收起按钮；复制按钮始终复制完整代码。')
    );
    $form->addInput($codeFold);

    /* ---------- 文章列表与元信息 ---------- */
    $excerptMode = new Typecho_Widget_Helper_Form_Element_Radio(
        'excerptMode',
        array('more' => _t('优先 &lt;!--more--&gt; 截断，否则按字数'), 'excerpt' => _t('始终按字数纯文本截断'), 'full' => _t('输出全文')),
        'more',
        _t('首页/归档摘要模式'),
        _t('推荐选择第一项：在文章内插入 &lt;!--more--&gt; 即可精准控制首页摘要长度。')
    );
    $form->addInput($excerptMode);

    $excerptLength = new Typecho_Widget_Helper_Form_Element_Text(
        'excerptLength', null, '200',
        _t('自动摘要字数'),
        _t('仅在纯文本截断时生效，默认 200。')
    );
    $form->addInput($excerptLength);

    $showMoreBtn = new Typecho_Widget_Helper_Form_Element_Radio(
        'showMoreBtn',
        array(1 => _t('显示'), 0 => _t('隐藏')),
        1,
        _t('列表「阅读全文」胶囊按钮'),
        _t('在首页与归档文章摘要下方显示胶囊样式的阅读全文按钮。')
    );
    $form->addInput($showMoreBtn);

    $metaOptions = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'metaOptions',
        array(
            'hideZeroComments' => _t('无评论时隐藏「暂无评论」'),
            'showViews'        => _t('显示文章阅读次数'),
            'showReadTime'     => _t('显示预计阅读时长'),
            'showUpdated'      => _t('显示文章/独立页面最后更新日期'),
            'hideClosedNotice' => _t('关闭评论且无留言时隐藏「评论已关闭」'),
            'hideEmptyTags'    => _t('无标签时隐藏「标签: none」'),
        ),
        array('hideZeroComments', 'showViews', 'showReadTime', 'showUpdated', 'hideClosedNotice', 'hideEmptyTags'),
        _t('文章元信息与空状态净化'),
        _t('原生 PHP 控制输出，不再依赖前端脚本隐藏无意义占位文字。')
    );
    $form->addInput($metaOptions->multiMode());

    $Breadcrumbs = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'Breadcrumbs',
        array(
            'Postshow' => _t('文章内显示'),
            'Text'     => _t('文章标题替换为「正文」'),
            'Pageshow' => _t('独立页面内显示'),
        ),
        array('Postshow', 'Text', 'Pageshow'),
        _t('面包屑导航显示')
    );
    $form->addInput($Breadcrumbs->multiMode());

    $LicenseInfo = new Typecho_Widget_Helper_Form_Element_Text(
        'LicenseInfo', null, null,
        _t('文章底部许可信息'),
        _t('支持 HTML；填入 0 可关闭；留空默认使用 CC BY-SA 4.0 国际许可协议卡片。')
    );
    $form->addInput($LicenseInfo);

    $WeChat = new Typecho_Widget_Helper_Form_Element_Text('WeChat', null, null, _t('微信打赏二维码 URL'), _t('留空则不显示。'));
    $form->addInput($WeChat);

    $Alipay = new Typecho_Widget_Helper_Form_Element_Text('Alipay', null, null, _t('支付宝打赏二维码 URL'), _t('留空则不显示。'));
    $form->addInput($Alipay);

    /* ---------- 导航与搜索 ---------- */
    $Navset = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'Navset',
        array(
            'ShowCategory' => _t('显示分类'),
            'AggCategory'  => _t('↪ 合并分类到下拉菜单'),
            'ShowPage'     => _t('显示独立页面'),
            'AggPage'      => _t('↪ 合并页面到下拉菜单'),
            'ShowSearch'   => _t('显示顶部搜索框'),
        ),
        array('ShowCategory', 'AggCategory', 'ShowPage', 'ShowSearch'),
        _t('导航栏与搜索显示')
    );
    $form->addInput($Navset->multiMode());

    $CategoryText = new Typecho_Widget_Helper_Form_Element_Text('CategoryText', null, null, _t('分类下拉菜单名称'), _t('留空默认显示「分类」。'));
    $form->addInput($CategoryText);

    $PageText = new Typecho_Widget_Helper_Form_Element_Text('PageText', null, null, _t('页面下拉菜单名称'), _t('留空默认显示「其他」。'));
    $form->addInput($PageText);

    /* ---------- 双栏、链接、轻语 ---------- */
    $SidebarFixed = new Typecho_Widget_Helper_Form_Element_Radio(
        'SidebarFixed', array(1 => _t('启用'), 0 => _t('关闭')), 0,
        _t('侧边栏吸顶跟随（双栏模式）')
    );
    $form->addInput($SidebarFixed);

    $sidebarBlock = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'sidebarBlock',
        array(
            'ShowHotPosts'       => _t('热门文章'),
            'SortHotByViews'     => _t('↪ 热门文章改为按阅读量排序'),
            'ShowRecentPosts'    => _t('最新文章'),
            'ShowRecentComments' => _t('最近回复'),
            'IgnoreAuthor'       => _t('↪ 不显示作者回复'),
            'ShowCategory'       => _t('分类'),
            'ShowTag'            => _t('标签'),
            'ShowArchive'        => _t('归档'),
            'ShowOther'          => _t('其它杂项'),
        ),
        array('ShowRecentPosts', 'ShowRecentComments', 'ShowCategory', 'ShowTag', 'ShowArchive', 'ShowOther'),
        _t('侧边栏模块（双栏模式）')
    );
    $form->addInput($sidebarBlock->multiMode());

    $InsideLinksIcon = new Typecho_Widget_Helper_Form_Element_Radio(
        'InsideLinksIcon', array(1 => _t('启用'), 0 => _t('关闭')), 1,
        _t('友情链接内页显示网站图标')
    );
    $form->addInput($InsideLinksIcon);

    $IndexLinksSort = new Typecho_Widget_Helper_Form_Element_Text('IndexLinksSort', null, null, _t('首页链接分类'), _t('多个分类用英文逗号分隔，留空显示全部。'));
    $form->addInput($IndexLinksSort);

    $InsideLinksSort = new Typecho_Widget_Helper_Form_Element_Text('InsideLinksSort', null, null, _t('链接页显示分类'), _t('多个分类用英文逗号分隔，留空显示全部。'));
    $form->addInput($InsideLinksSort);

    $ShowLinks = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'ShowLinks', array('footer' => _t('页脚'), 'sidebar' => _t('侧边栏')), null,
        _t('首页显示友情链接')
    );
    $form->addInput($ShowLinks->multiMode());

    $ShowWhisper = new Typecho_Widget_Helper_Form_Element_Checkbox(
        'ShowWhisper', array('index' => _t('首页'), 'sidebar' => _t('侧边栏')), null,
        _t('显示最新「轻语」')
    );
    $form->addInput($ShowWhisper->multiMode());

    /* ---------- 增强与加速 ---------- */
    $Highlight = new Typecho_Widget_Helper_Form_Element_Radio(
        'Highlight', array(1 => _t('启用'), 0 => _t('关闭')), 0,
        _t('Highlight.js 语法高亮（外部 CDN）'),
        _t('默认关闭（内置深色终端样式已零请求开箱即用）；开启后会按下方公共资源源加载 Highlight.js。')
    );
    $form->addInput($Highlight);

    $PjaxOption = new Typecho_Widget_Helper_Form_Element_Radio(
        'PjaxOption', array(1 => _t('启用'), 0 => _t('关闭')), 0,
        _t('全站 Pjax 无刷新'),
        _t('启用后自动加载 jQuery 与 Pjax，并关闭反垃圾保护以确保无刷新评论兼容。')
    );
    $form->addInput($PjaxOption);

    $AjaxLoad = new Typecho_Widget_Helper_Form_Element_Radio(
        'AjaxLoad', array('auto' => _t('自动滚动加载'), 'click' => _t('点击查看更多'), 0 => _t('关闭')), 0,
        _t('Ajax 翻页加载')
    );
    $form->addInput($AjaxLoad);

    $cjCDN = new Typecho_Widget_Helper_Form_Element_Radio(
        'cjCDN', array('jd' => _t('jsDelivr'), 'cf' => _t('CDNJS')), 'jd',
        _t('可选外部组件 CDN 源'),
        _t('仅在开启 Highlight.js / Pjax / Ajax 翻页时生效。')
    );
    $form->addInput($cjCDN);

    $GravatarUrl = new Typecho_Widget_Helper_Form_Element_Radio(
        'GravatarUrl',
        array(
            '' => _t('官方源'),
            'https://cn.gravatar.com/avatar/' => _t('cn.gravatar.com'),
            'https://gravatar.loli.net/avatar/' => _t('gravatar.loli.net'),
            'https://sdn.geekzu.org/avatar/' => _t('geekzu.org'),
        ),
        '',
        _t('Gravatar 头像源')
    );
    $form->addInput($GravatarUrl);

    $cjcdnAddress = new Typecho_Widget_Helper_Form_Element_Text(
        'cjcdnAddress', null, null,
        _t('主题静态文件 CDN 地址替换'),
        _t('留空则直接加载本地 assets/ 文件；如需 CDN 加速请填入主题静态根目录 URL。')
    );
    $form->addInput($cjcdnAddress);

    $AttUrlReplace = new Typecho_Widget_Helper_Form_Element_Textarea(
        'AttUrlReplace', null, null,
        _t('文章内资源链接替换'),
        _t('每行一条规则，格式：原地址=替换地址')
    );
    $form->addInput($AttUrlReplace);

    $compressHtml = new Typecho_Widget_Helper_Form_Element_Radio(
        'compressHtml', array(1 => _t('启用'), 0 => _t('关闭')), 0,
        _t('HTML 输出压缩'),
        _t('自动跳过 pre / textarea / script / style 标签；如与插件冲突可关闭。')
    );
    $form->addInput($compressHtml);

    /* ---------- 背景音乐 ---------- */
    $MusicSet = new Typecho_Widget_Helper_Form_Element_Radio(
        'MusicSet', array('order' => _t('顺序播放'), 'shuffle' => _t('随机播放'), 0 => _t('关闭')), 0,
        _t('背景音乐')
    );
    $form->addInput($MusicSet);

    $MusicUrl = new Typecho_Widget_Helper_Form_Element_Textarea('MusicUrl', null, null, _t('背景音乐地址'), _t('建议使用 mp3 直链，多个地址请换行分隔。'));
    $form->addInput($MusicUrl);

    $MusicVol = new Typecho_Widget_Helper_Form_Element_Text('MusicVol', null, null, _t('背景音乐音量（0~1）'), _t('例如 0.5 表示 50%，留空默认 1。'));
    $form->addInput($MusicVol);

    /* ---------- 页脚与高级 ---------- */
    $ICPbeian = new Typecho_Widget_Helper_Form_Element_Text('ICPbeian', null, null, _t('ICP 备案号'), _t('留空则不显示。'));
    $form->addInput($ICPbeian);

    $footerText = new Typecho_Widget_Helper_Form_Element_Text('footerText', null, null, _t('页脚自定义附加文字'), _t('支持简短 HTML，显示在版权信息下方，留空则不显示。'));
    $form->addInput($footerText);

    $CustomCSS = new Typecho_Widget_Helper_Form_Element_Textarea(
        'CustomCSS', null, null,
        _t('轻量自定义 CSS（无需 &lt;style&gt; 标签）'),
        _t('Lumen 已内置全套排版、暗黑模式与移动端适配，此处仅用于个人微调，请勿粘贴大段样式以免超出数据库字段长度。')
    );
    $form->addInput($CustomCSS);

    $CustomContent = new Typecho_Widget_Helper_Form_Element_Textarea(
        'CustomContent', null, null,
        _t('底部自定义 HTML / 统计代码'),
        _t('适合放置统计代码等少量脚本。')
    );
    $form->addInput($CustomContent);
}

/**
 * 确保 contents 表存在 views 列（兼容 MySQL / PostgreSQL / SQLite）
 */
function lumen_ensure_views_column($db) {
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    try {
        $db->fetchRow($db->select('views')->from('table.contents')->limit(1));
        $ready = true;
        return true;
    } catch (Exception $e) {
        $adapter = method_exists($db, 'getAdapterName') ? strtolower((string)$db->getAdapterName()) : 'mysql';
        $prefix = $db->getPrefix();
        try {
            if (strpos($adapter, 'pgsql') !== false || strpos($adapter, 'sqlite') !== false) {
                $db->query('ALTER TABLE "' . $prefix . 'contents" ADD "views" INTEGER DEFAULT 0;');
            } else {
                $db->query('ALTER TABLE `' . $prefix . 'contents` ADD `views` INT(10) DEFAULT 0;');
            }
            $ready = true;
        } catch (Exception $e2) {
            $ready = false;
        }
        return $ready;
    }
}

/**
 * 响应头发送前统计文章阅读量并写入 Cookie，避免 headers already sent
 */
function lumen_track_post_views($archive) {
    $cid = isset($archive->cid) ? (int)$archive->cid : 0;
    if ($cid <= 0 || !$archive->is('single') || !empty($archive->hidden)) {
        return;
    }
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string)$_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET') {
        return;
    }
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    if ($ua !== '' && preg_match('/bot|spider|crawl|slurp|mediapartners|bingpreview|headlesschrome|lighthouse|uptime|curl|wget|python-requests/i', $ua)) {
        return;
    }
    $db = Typecho_Db::get();
    if (!lumen_ensure_views_column($db)) {
        return;
    }
    $row = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid));
    $views = (is_array($row) && isset($row['views'])) ? (int)$row['views'] : 0;

    $cookie = (string)Typecho_Cookie::get('lumen_views');
    $ids = $cookie !== '' ? explode(',', $cookie) : array();
    if (!in_array((string)$cid, $ids, true)) {
        $views++;
        try {
            $db->query(
                $db->update('table.contents')
                    ->rows(array('views' => $views))
                    ->where('cid = ?', $cid)
            );
            $ids[] = (string)$cid;
            if (count($ids) > 100) {
                $ids = array_slice($ids, -100);
            }
            if (!headers_sent()) {
                Typecho_Cookie::set('lumen_views', implode(',', $ids));
            }
        } catch (Exception $e) {
            /* 忽略只读库写入异常，不影响正常阅读 */
        }
    }
    $GLOBALS['LUMEN_VIEW_CACHE'][$cid] = $views;
}

/**
 * 输出文章阅读量（读取缓存或按需查询，不再于正文中写 Cookie）
 */
function lumen_post_views($archive) {
    $cid = isset($archive->cid) ? (int)$archive->cid : 0;
    if ($cid <= 0) {
        echo '暂无阅读';
        return;
    }
    if (isset($GLOBALS['LUMEN_VIEW_CACHE'][$cid])) {
        $views = (int)$GLOBALS['LUMEN_VIEW_CACHE'][$cid];
    } else {
        $db = Typecho_Db::get();
        if (!lumen_ensure_views_column($db)) {
            echo '暂无阅读';
            return;
        }
        $row = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid));
        $views = (is_array($row) && isset($row['views'])) ? (int)$row['views'] : 0;
        $GLOBALS['LUMEN_VIEW_CACHE'][$cid] = $views;
    }
    echo $views === 0 ? '暂无阅读' : $views . ' 次阅读';
}

/**
 * 初始化钩子
 */
function themeInit($archive) {
    $options = Helper::options();
    if (lumen_is_on('PjaxOption', false)) {
        $options->commentsAntiSpam = false;
    }
    if (lumen_is_on('PjaxOption', false) || lumen_find_contents('page-whisper.php', 'commentsNum', 'd')) {
        $options->commentsOrder = 'DESC';
        $options->commentsPageDisplay = 'first';
    }
    if ($archive->is('single')) {
        lumen_track_post_views($archive);
        if ($options->AttUrlReplace) {
            $archive->content = lumen_url_replace($archive->content);
        }
        $archive->content = lumen_auto_link($archive->content);
        $archive->content = lumen_href_open($archive->content);
    }
}

/**
 * 静态资源 URL
 */
function lumen_asset_url($path) {
    $options = Helper::options();
    $ver = '?ver=' . LUMEN_VERSION;
    if ($options->cjcdnAddress) {
        echo htmlspecialchars(rtrim((string)$options->cjcdnAddress, '/') . '/' . ltrim((string)$path, '/') . $ver, ENT_QUOTES, 'UTF-8');
    } else {
        $options->themeUrl(ltrim((string)$path, '/') . $ver);
    }
}

/**
 * 自动将正文纯文本中的裸 URL 与未解析的 [https://...](https://...) 转为超链接（跳过代码、标签属性与已有链接）
 */
function lumen_auto_link($html) {
    if (!is_string($html) || $html === '') {
        return '';
    }
    if (stripos($html, 'http://') === false && stripos($html, 'https://') === false) {
        return $html;
    }
    $parts = preg_split(
        '/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|<a\b[^>]*>.*?<\/a>|<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>|<textarea\b[^>]*>.*?<\/textarea>)/is',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );
    if (!is_array($parts)) {
        return $html;
    }
    foreach ($parts as &$part) {
        if ($part === '' || preg_match('/^<(?:pre|code|a|script|style|textarea)\b/i', $part)) {
            continue;
        }
        $tokens = preg_split('/(<[^>]+>)/s', $part, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($tokens)) {
            continue;
        }
        foreach ($tokens as &$tok) {
            if ($tok === '' || $tok[0] === '<') {
                continue;
            }
            if (stripos($tok, 'http://') === false && stripos($tok, 'https://') === false) {
                continue;
            }
            $tok = (string)preg_replace_callback(
                '/\[(https?:\/\/[^\s\]<>"\'`]+)\]\((https?:\/\/[^\s\)<>"\'`]+)\)/i',
                function ($m) {
                    $rawUrl = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                    $cleanUrl = lumen_safe_url($rawUrl);
                    if ($cleanUrl === '' || preg_match('/[\s<>"\'`]/', $cleanUrl)) {
                        return $m[0];
                    }
                    $label = htmlspecialchars(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
                    return '<a href="' . htmlspecialchars($cleanUrl, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>';
                },
                $tok
            );
            $subTokens = preg_split('/(<a\b[^>]*>.*?<\/a>)/is', $tok, -1, PREG_SPLIT_DELIM_CAPTURE);
            if (!is_array($subTokens)) {
                continue;
            }
            foreach ($subTokens as &$st) {
                if ($st === '' || preg_match('/^<a\b/i', $st)) {
                    continue;
                }
                if (stripos($st, 'http://') === false && stripos($st, 'https://') === false) {
                    continue;
                }
                $st = (string)preg_replace_callback(
                    '/(?<![A-Za-z0-9_])(https?:\/\/[^\s<>"\'`\x{00a0}\x{2000}-\x{206f}\x{3000}-\x{303f}\x{4e00}-\x{9fff}\x{ff00}-\x{ffef}]+)/iu',
                    function ($m) {
                        $url = $m[1];
                        $trail = '';
                        while ($url !== '') {
                            $last = substr($url, -1);
                            if (strpos('.,;:!?)]}', $last) !== false) {
                                if ($last === ';' && preg_match('/&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]+);$/i', $url)) {
                                    break;
                                }
                                if ($last === ')' && substr_count($url, '(') >= substr_count($url, ')')) {
                                    break;
                                }
                                if ($last === ']' && substr_count($url, '[') >= substr_count($url, ']')) {
                                    break;
                                }
                                $trail = $last . $trail;
                                $url = substr($url, 0, -1);
                                continue;
                            }
                            break;
                        }
                        if ($url === '' || !preg_match('/^https?:\/\/[^\/\s]+/i', $url)) {
                            return $m[0];
                        }
                        $decoded = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
                        $clean = lumen_safe_url($decoded);
                        if ($clean === '' || preg_match('/[\s<>"\'`]/', $clean)) {
                            return $m[0];
                        }
                        $safe = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
                        return '<a href="' . $safe . '">' . $safe . '</a>' . $trail;
                    },
                    $st
                );
            }
            unset($st);
            $tok = implode('', $subTokens);
        }
        unset($tok);
        $part = implode('', $tokens);
    }
    unset($part);
    return implode('', $parts);
}

/**
 * 外链新窗口打开（跳过代码块与同站链接）
 */
function lumen_href_open($html) {
    if (!is_string($html) || $html === '') {
        return '';
    }
    $siteBase = preg_replace('#^https?://#i', '', rtrim((string)Helper::options()->index, '/'));
    $parts = preg_split('/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return $html;
    }
    foreach ($parts as &$part) {
        if ($part === '' || stripos($part, '<pre') === 0 || stripos($part, '<code') === 0) {
            continue;
        }
        $part = preg_replace_callback('/<a\b([^>]*?)href=(["\'])([^"\']+)\2([^>]*)>/i', function ($m) use ($siteBase) {
            $href = $m[3];
            $attrs = $m[1] . 'href=' . $m[2] . $href . $m[2] . $m[4];
            if (strpos($href, '#') === 0 || strpos($href, '/') === 0 || stripos($href, 'mailto:') === 0 || stripos($href, 'javascript:') === 0) {
                return '<a' . $attrs . '>';
            }
            if (!preg_match('/^https?:\/\//i', $href)) {
                return '<a' . $attrs . '>';
            }
            $hrefNoScheme = preg_replace('#^https?://#i', '', $href);
            if ($siteBase !== '' && stripos($hrefNoScheme, $siteBase) === 0) {
                $nextChar = substr($hrefNoScheme, strlen($siteBase), 1);
                if ($nextChar === '' || $nextChar === false || $nextChar === '/' || $nextChar === '?' || $nextChar === '#') {
                    return '<a' . $attrs . '>';
                }
            }
            if (stripos($attrs, 'target=') === false) {
                $attrs .= ' target="_blank"';
            }
            if (stripos($attrs, 'rel=') === false) {
                $attrs .= ' rel="noopener noreferrer"';
            }
            return '<a' . $attrs . '>';
        }, $part);
    }
    unset($part);
    return implode('', $parts);
}

/**
 * 资源链接替换（PHP 8 安全）
 */
function lumen_url_replace($content) {
    $raw = (string)Helper::options()->AttUrlReplace;
    if (!is_string($content) || $content === '' || $raw === '') {
        return $content;
    }
    $lines = preg_split('/\r\n|\r|\n/', $raw);
    if (!is_array($lines)) {
        return $content;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '=') === false) {
            continue;
        }
        list($old, $new) = explode('=', $line, 2);
        $old = trim($old);
        $new = trim($new);
        if ($old !== '') {
            $content = str_replace($old, $new, $content);
        }
    }
    return $content;
}

/**
 * 列表摘要渲染（确定性支持 <!--more--> 分割，兼容 Typecho 1.1 / 1.2 / 1.3）
 */
function lumen_render_excerpt($archive) {
    $mode = lumen_option('excerptMode', 'more');
    $len = (int)lumen_option('excerptLength', 200);
    if ($len < 20) {
        $len = 200;
    }
    $options = Helper::options();

    if ($mode === 'full') {
        $html = (string)$archive->content;
        if ($options->AttUrlReplace) {
            $html = lumen_url_replace($html);
        }
        echo lumen_href_open(lumen_auto_link($html));
        return;
    }

    if ($mode === 'more' && strpos((string)$archive->text, '<!--more-->') !== false) {
        $html = (string)$archive->content;
        $parts = explode('<!--more-->', $html, 2);
        $summary = (string)preg_replace('/<p[^>]*>\s*<\/p>\s*$/i', '', rtrim($parts[0]));
        if (preg_match('/<p[^>]*>\s*$/i', $summary)) {
            $summary = (string)preg_replace('/<p[^>]*>\s*$/i', '', $summary);
        }
        if (class_exists('\Typecho\Common') && method_exists('\Typecho\Common', 'fixHtml')) {
            $summary = \Typecho\Common::fixHtml($summary);
        } elseif (class_exists('Typecho_Common') && method_exists('Typecho_Common', 'fixHtml')) {
            $summary = Typecho_Common::fixHtml($summary);
        }
        if ($options->AttUrlReplace) {
            $summary = lumen_url_replace($summary);
        }
        echo lumen_href_open(lumen_auto_link($summary));
        return;
    }

    echo '<p>';
    $archive->excerpt($len, '…');
    echo '</p>';
}

/**
 * 预计阅读时长估算
 */
function lumen_reading_time($archive) {
    $raw = (string)$archive->text;
    $plain = trim(strip_tags($raw));
    if ($plain === '') {
        return '约 1 分钟';
    }
    preg_match_all('/[\x{4e00}-\x{9fff}]/u', $plain, $cjkMatches);
    $cjkCount = isset($cjkMatches[0]) ? count($cjkMatches[0]) : 0;
    $nonCjk = preg_replace('/[\x{4e00}-\x{9fff}]/u', ' ', $plain);
    $wordCount = str_word_count((string)$nonCjk, 0, '0123456789');
    $minutes = (int)ceil(($cjkCount / 300) + ($wordCount / 200));
    if ($minutes < 1) {
        $minutes = 1;
    }
    return '约 ' . $minutes . ' 分钟';
}

/**
 * 获取文章/独立页面最后更新日期 HTML（可选开关，且仅修改晚于发布超过 24 小时时返回）
 */
function lumen_updated_date($archive) {
    $metaDefaults = array('hideZeroComments', 'showViews', 'showReadTime', 'showUpdated', 'hideClosedNotice', 'hideEmptyTags');
    if (!lumen_has_flag('metaOptions', 'showUpdated', $metaDefaults) || !empty($archive->hidden)) {
        return '';
    }
    $created = isset($archive->created) ? (int)$archive->created : 0;
    $modified = isset($archive->modified) ? (int)$archive->modified : 0;
    if ($created <= 0 || ($modified - $created) <= 86400) {
        return '';
    }
    $tzOffset = (int)Helper::options()->timezone;
    $iso = htmlspecialchars(gmdate('c', $modified), ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars(gmdate('Y-m-d', $modified + $tzOffset), ENT_QUOTES, 'UTF-8');
    return '<li>更新于 <time datetime="' . $iso . '">' . $label . '</time></li>';
}

/**
 * 自定义缩略图
 */
function lumen_post_thumb($obj) {
    if (!isset($obj->fields) || empty($obj->fields->thumb)) {
        return false;
    }
    $thumb = trim((string)$obj->fields->thumb);
    if ($thumb === '') {
        return false;
    }
    if (is_numeric($thumb)) {
        preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', (string)$obj->content, $matches);
        $idx = (int)$thumb - 1;
        if (isset($matches[1][$idx])) {
            $thumb = $matches[1][$idx];
        } else {
            return false;
        }
    }
    if (Helper::options()->AttUrlReplace) {
        $thumb = lumen_url_replace($thumb);
    }
    $safeThumb = lumen_safe_url($thumb);
    if ($safeThumb === '') {
        return false;
    }
    $alt = htmlspecialchars((string)$obj->title, ENT_QUOTES, 'UTF-8');
    return '<img src="' . htmlspecialchars($safeThumb, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" loading="lazy" />';
}

/**
 * 独立页面面包屑
 */
function lumen_breadcrumbs($archive) {
    if (lumen_has_flag('Breadcrumbs', 'Pageshow', array('Postshow', 'Text', 'Pageshow'))) {
        $siteUrl = htmlspecialchars((string)Helper::options()->siteUrl, ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars((string)$archive->title, ENT_QUOTES, 'UTF-8');
        echo '<nav class="breadcrumbs" aria-label="面包屑"><a href="' . $siteUrl . '">首页</a> &raquo; ' . $title . '</nav>' . PHP_EOL;
    }
}

/**
 * 评论者昵称（外链协议与属性安全）
 */
function lumen_comment_author($obj, $autoLink = null, $noFollow = null) {
    $options = Helper::options();
    $autoLink = $autoLink !== null ? $autoLink : $options->commentsShowUrl;
    $noFollow = $noFollow !== null ? $noFollow : $options->commentsUrlNofollow;
    $author = htmlspecialchars((string)$obj->author, ENT_QUOTES, 'UTF-8');
    $url = isset($obj->url) ? lumen_safe_url($obj->url) : '';
    if ($url !== '' && $autoLink) {
        $isLocal = ($options->index !== '' && strpos($url, (string)$options->index) === 0);
        $rel = $noFollow ? 'external nofollow noopener noreferrer' : 'noopener noreferrer';
        $target = $isLocal ? '' : ' target="_blank"';
        echo '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" rel="' . $rel . '"' . $target . '>' . $author . '</a>';
    } else {
        echo $author;
    }
}

/**
 * 轻语/嵌套评论 @ 提示（PHP 8 空值安全）
 */
function lumen_comment_at($coid) {
    $db = Typecho_Db::get();
    $prow = $db->fetchRow(
        $db->select('parent')->from('table.comments')
            ->where('coid = ? AND status = ?', (int)$coid, 'approved')
    );
    if (is_array($prow) && isset($prow['parent']) && (int)$prow['parent'] > 0) {
        $arow = $db->fetchRow(
            $db->select('author')->from('table.comments')
                ->where('coid = ? AND status = ?', (int)$prow['parent'], 'approved')
        );
        if (is_array($arow) && isset($arow['author'])) {
            echo '<b class="comment-at">@' . htmlspecialchars((string)$arow['author'], ENT_QUOTES, 'UTF-8') . '</b>';
        }
    }
}

/**
 * 侧边栏文章列表
 */
function lumen_sidebar_posts($limit = 10, $order = 'created') {
    $db = Typecho_Db::get();
    $options = Helper::options();
    $order = ($order === 'views' || $order === 'commentsNum') ? $order : 'created';
    if ($order === 'views' && !lumen_ensure_views_column($db)) {
        $order = 'commentsNum';
    }
    $select = $db->select()->from('table.contents')
        ->where('type = ? AND status = ? AND created < ?', 'post', 'publish', $options->time)
        ->order($order, Typecho_Db::SORT_DESC);
    if ($order !== 'created') {
        $select->order('created', Typecho_Db::SORT_DESC);
    }
    $select->limit(max(1, (int)$limit));
    $posts = $db->fetchAll(
        $select,
        array(Typecho_Widget::widget('Widget_Abstract_Contents'), 'filter')
    );
    if ($posts) {
        foreach ($posts as $post) {
            $hidden = !empty($post['hidden']);
            $href = ($hidden && lumen_is_on('PjaxOption', false)) ? '' : ' href="' . htmlspecialchars((string)$post['permalink'], ENT_QUOTES, 'UTF-8') . '"';
            echo '<li><a' . $href . '>' . htmlspecialchars((string)$post['title'], ENT_QUOTES, 'UTF-8') . '</a></li>' . PHP_EOL;
        }
    } else {
        echo '<li>暂无文章</li>' . PHP_EOL;
    }
}

/**
 * 侧边栏最新评论 Widget（过滤轻语主条）
 */
class Lumen_Widget_Comments_Recent extends Widget_Abstract_Comments {
    public function __construct($request, $response, $params = null) {
        parent::__construct($request, $response, $params);
        $this->parameter->setDefault(array(
            'pageSize'     => $this->options->commentsListSize,
            'parentId'     => 0,
            'ignoreAuthor' => false,
        ));
    }

    public function execute() {
        $select = $this->select()
            ->limit($this->parameter->pageSize)
            ->where('table.comments.status = ?', 'approved')
            ->order('table.comments.coid', Typecho_Db::SORT_DESC);

        if ($this->parameter->parentId) {
            $select->where('cid = ?', (int)$this->parameter->parentId);
        }
        if ($this->options->commentsShowCommentOnly) {
            $select->where('type = ?', 'comment');
        }
        if ($this->parameter->ignoreAuthor) {
            $select->where('ownerId <> authorId');
        }
        $whisper = lumen_find_contents('page-whisper.php', 'commentsNum', 'd');
        if ($whisper && isset($whisper[0]['cid'])) {
            $cid = (int)$whisper[0]['cid'];
            $select->where('cid <> ? OR (cid = ? AND parent <> ?)', $cid, $cid, 0);
        }
        $this->db->fetchAll($select, array($this, 'push'));
    }
}

/**
 * 查找单条内容
 */
function lumen_find_content($cid) {
    $db = Typecho_Db::get();
    $row = $db->fetchRow(
        $db->select()->from('table.contents')
            ->where('cid = ?', (int)$cid)
            ->limit(1),
        array(Typecho_Widget::widget('Widget_Abstract_Contents'), 'filter')
    );
    return is_array($row) ? $row : null;
}

/**
 * 按模板查找内容列表
 */
function lumen_find_contents($template = null, $order = 'order', $sort = 'a', $publish = null) {
    $db = Typecho_Db::get();
    $dir = ($sort === 'a') ? Typecho_Db::SORT_ASC : Typecho_Db::SORT_DESC;
    $select = $db->select()->from('table.contents')
        ->where('created < ?', Helper::options()->time)
        ->order($order, $dir);
    if ($template) {
        $select->where('template = ?', $template);
    }
    if ($publish) {
        $select->where('status = ?', 'publish');
    }
    $content = $db->fetchAll($select, array(Typecho_Widget::widget('Widget_Abstract_Contents'), 'filter'));
    return empty($content) ? null : $content;
}

/**
 * 轻语展示模块
 */
function lumen_whisper($sidebar = false) {
    $db = Typecho_Db::get();
    $options = Helper::options();
    $pages = lumen_find_contents('page-whisper.php', 'commentsNum', 'd');
    $tag = $sidebar ? 'li' : 'p';
    $notice = '';

    if (Typecho_Widget::widget('Widget_User')->pass('editor', true) && (!$pages || isset($pages[1]))) {
        $msg = $pages
            ? '发现多个「轻语」模板页面，已自动选用评论数最多的页面，建议清理多余页面。'
            : '尚未创建「轻语」模板页面，请新建独立页面并选择「轻语」模板。';
        $notice = '<' . $tag . ' class="notice"><strong>仅管理员可见：</strong>' . $msg . '</' . $tag . '>' . PHP_EOL;
    }

    if ($pages && isset($pages[0]['cid'])) {
        $page = $pages[0];
        $pTitle = htmlspecialchars((string)$page['title'], ENT_QUOTES, 'UTF-8');
        $pLink = htmlspecialchars((string)$page['permalink'], ENT_QUOTES, 'UTF-8');
        $titleHtml = $sidebar
            ? '<h3 class="widget-title">' . $pTitle . '</h3>'
            : '<h2 class="post-title"><a href="' . $pLink . '">' . $pTitle . '</a><a class="more-dot" href="' . $pLink . '">···</a></h2>';
        $comment = $db->fetchAll(
            $db->select()->from('table.comments')
                ->where('cid = ? AND status = ? AND parent = ?', (int)$page['cid'], 'approved', 0)
                ->order('coid', Typecho_Db::SORT_DESC)
                ->limit(1)
        );
        if ($comment && isset($comment[0]['text'])) {
            $body = Markdown::convert((string)$comment[0]['text']);
            if ($options->AttUrlReplace) {
                $body = lumen_url_replace($body);
            }
            $body = lumen_href_open(lumen_auto_link($body));
            $allowed = '<p><br><strong><a><img><pre><code>' . (string)$options->commentsHTMLTagAllowed;
            $body = strip_tags($body, $allowed);
            if ($sidebar) {
                $body .= PHP_EOL . '<li class="more"><a href="' . $pLink . '">查看更多…</a></li>';
            }
        } else {
            $body = '<' . $tag . '>暂无内容</' . $tag . '>';
        }
    } else {
        $titleHtml = $sidebar ? '<h3 class="widget-title">轻语</h3>' : '<h2 class="post-title">轻语</h2>';
        $body = '<' . $tag . '>暂无内容</' . $tag . '>';
    }

    echo $titleHtml . PHP_EOL
        . ($sidebar ? '<ul class="widget-list whisper">' : '<div class="post-content">')
        . PHP_EOL . $body . PHP_EOL . $notice
        . ($sidebar ? '</ul>' : '</div>') . PHP_EOL;
}

/**
 * 友情链接渲染（纯只读查询，不在 GET 请求中写入数据库）
 */
function lumen_links($sorts = null, $icon = 0) {
    $db = Typecho_Db::get();
    $pages = lumen_find_contents('page-links.php', 'order', 'a');
    $rawList = '';

    if ($pages && isset($pages[0]['cid'])) {
        $exist = $db->fetchRow(
            $db->select()->from('table.fields')
                ->where('cid = ? AND name = ?', (int)$pages[0]['cid'], 'links')
        );
        if (is_array($exist) && isset($exist['str_value'])) {
            $rawList = (string)$exist['str_value'];
        }
    }

    $output = '';
    if ($rawList !== '') {
        $filter = $sorts ? array_filter(array_map('trim', explode(',', (string)$sorts))) : array();
        $lines = preg_split('/\r\n|\r|\n/', $rawList);
        if (is_array($lines)) {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $cols = array_pad(array_map('trim', explode(',', $line, 5)), 5, '');
                list($name, $url, $desc, $logo, $sort) = $cols;
                if ($name === '') {
                    continue;
                }
                if (!empty($filter) && ($sort === '' || !in_array($sort, $filter, true))) {
                    continue;
                }
                $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                $cleanUrl = lumen_safe_url($url);
                $safeUrl = htmlspecialchars($cleanUrl, ENT_QUOTES, 'UTF-8');
                $safeDesc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
                $iconHtml = '';
                if ((int)$icon === 1 && $cleanUrl !== '') {
                    $cleanLogo = lumen_safe_url($logo);
                    $iconSrc = $cleanLogo !== '' ? $cleanLogo : rtrim($cleanUrl, '/') . '/favicon.ico';
                    $iconHtml = '<img src="' . htmlspecialchars($iconSrc, ENT_QUOTES, 'UTF-8') . '" alt="" data-link-icon="1" loading="lazy">';
                }
                $hrefAttr = $cleanUrl !== '' ? ' href="' . $safeUrl . '"' : '';
                $inner = $cleanUrl !== '' ? '<span>' . $safeName . '</span>' : '<span><del>' . $safeName . '</del></span>';
                $output .= '<li><a' . $hrefAttr . ' title="' . $safeDesc . '" target="_blank" rel="noopener noreferrer">' . $iconHtml . $inner . '</a></li>' . PHP_EOL;
            }
        }
    }

    if ($output !== '') {
        echo $output;
    } else {
        echo '<li>暂无链接</li>' . PHP_EOL;
        if (Typecho_Widget::widget('Widget_User')->pass('editor', true) && !$pages) {
            echo '<li class="notice">仅管理员可见：请在后台新建使用「链接」模板的独立页面，并添加自定义字段 links。</li>' . PHP_EOL;
        }
    }
}

/**
 * 背景音乐播放列表
 */
function lumen_playlist() {
    $options = Helper::options();
    $raw = trim((string)$options->MusicUrl);
    if ($raw === '') {
        return;
    }
    $lines = preg_split('/\r\n|\r|\n/', $raw);
    $arr = array();
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $clean = lumen_safe_url($line);
            if ($clean !== '') {
                $arr[] = $clean;
            }
        }
    }
    if (empty($arr)) {
        return;
    }
    if ($options->MusicSet === 'shuffle') {
        shuffle($arr);
    }
    echo htmlspecialchars(implode(',', $arr), ENT_QUOTES, 'UTF-8');
}

/**
 * HTML 压缩（非贪婪注释匹配，保留 pre / textarea / script / style / 条件注释）
 */
function lumen_compress_html($html) {
    if (!is_string($html) || $html === '') {
        return '';
    }
    $chunks = preg_split(
        '/(<!--<nocompress>-->.*?<!--<\/nocompress>-->|<nocompress>.*?<\/nocompress>|<pre\b[^>]*>.*?<\/pre>|<textarea\b[^>]*>.*?<\/textarea>|<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>)/msi',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );
    if (!is_array($chunks)) {
        return $html;
    }
    $result = '';
    foreach ($chunks as $c) {
        if (stripos($c, '<!--<nocompress>-->') === 0) {
            $result .= substr($c, 19, -20);
            continue;
        }
        if (stripos($c, '<nocompress>') === 0) {
            $result .= substr($c, 12, -13);
            continue;
        }
        if (
            stripos($c, '<pre') === 0
            || stripos($c, '<textarea') === 0
            || stripos($c, '<script') === 0
            || stripos($c, '<style') === 0
        ) {
            $result .= $c;
            continue;
        }
        $c = preg_replace('/<!--(?!\[|!).*?-->/s', '', $c);
        $c = preg_replace('/[\n\r\t]+/', ' ', (string)$c);
        $c = preg_replace('/\s{2,}/', ' ', (string)$c);
        $c = preg_replace('/>\s+</', '> <', (string)$c);
        $result .= $c;
    }
    return $result;
}

/**
 * 文章编辑页自定义字段
 */
function themeFields($layout) {
    $thumb = new Typecho_Widget_Helper_Form_Element_Text(
        'thumb', null, null,
        _t('自定义缩略图'),
        _t('填入图片 URL，或填入纯数字（如 1）自动调用正文对应序号的图片。')
    );
    $thumb->input->setAttribute('class', 'w-100');
    $layout->addItem($thumb);

    $catalog = new Typecho_Widget_Helper_Form_Element_Radio(
        'catalog',
        array(1 => _t('启用'), 0 => _t('关闭')),
        0,
        _t('文章目录'),
        _t('仅在主题设置「悬浮文章目录」设为「按单篇设定」时生效。')
    );
    $layout->addItem($catalog);
}
