<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

define('LUMEN_VERSION', '1.0.12');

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
 * 文章元信息多选框默认开启项（全站单一数据源）
 */
function lumen_meta_defaults() {
    return array('hideZeroComments', 'showViews', 'showReadTime', 'showUpdated', 'hideClosedNotice', 'hideEmptyTags');
}

/**
 * 安全读取对象或数组属性（绕开 Typecho 1.1/1.2 magic __isset 差异）
 */
function lumen_get_prop($obj, $key, $default = null) {
    if (is_array($obj)) {
        return array_key_exists($key, $obj) ? $obj[$key] : $default;
    }
    if (!is_object($obj)) {
        return $default;
    }
    $val = $obj->{$key};
    return $val === null ? $default : $val;
}

/**
 * 校验内容永久链接是否有效（排除空串、危险协议与误回退至首页的地址）
 */
function lumen_is_valid_content_link($url, $siteBase, $indexBase) {
    $clean = lumen_safe_url($url);
    if ($clean === '') {
        return false;
    }
    $trimmed = rtrim($clean, '/');
    if ($trimmed === '') {
        return false;
    }
    if ($siteBase !== '' && $trimmed === $siteBase) {
        return false;
    }
    if ($indexBase !== '' && $trimmed === $indexBase) {
        return false;
    }
    return true;
}

/**
 * 兼容 Typecho 1.1 / 1.2 / 1.3.0 补全内容行的 permalink / hidden / categories
 */
function lumen_hydrate_content_row($row, $withCats = false) {
    if (!is_array($row) || empty($row['cid'])) {
        return $row;
    }
    $cid = (int)$row['cid'];
    if ($cid <= 0) {
        return $row;
    }

    $options = Helper::options();
    $siteBase = rtrim((string)$options->siteUrl, '/');
    $indexBase = rtrim((string)$options->index, '/');

    $existing = isset($row['permalink']) ? trim((string)$row['permalink']) : '';
    $needLink = !lumen_is_valid_content_link($existing, $siteBase, $indexBase);
    $needHidden = !array_key_exists('hidden', $row);
    $needCats = false;
    $needCatLinks = false;

    if ($withCats) {
        if (!isset($row['categories']) || !is_array($row['categories'])) {
            $needCats = true;
        } else {
            foreach ($row['categories'] as $c) {
                $cLink = (is_array($c) && isset($c['permalink'])) ? (string)$c['permalink'] : '';
                if (!lumen_is_valid_content_link($cLink, $siteBase, $indexBase)) {
                    $needCatLinks = true;
                    break;
                }
            }
        }
    }

    if (!$needLink && !$needHidden && !$needCats && !$needCatLinks) {
        return $row;
    }

    $widget = null;
    if (class_exists('Helper') && method_exists('Helper', 'widgetById')) {
        try {
            $w = Helper::widgetById('Contents', $cid);
            if (is_object($w) && (!method_exists($w, 'have') || $w->have())) {
                $widget = $w;
            }
        } catch (Throwable $e) {
            $widget = null;
        }
    }

    /* Fallback 1: isolated alias widget (never pollute unaliased singleton) */
    if (!$widget) {
        try {
            $w = Typecho_Widget::widget('Widget_Abstract_Contents@lumen_row_' . $cid);
            if (is_object($w)) {
                $w->push($row);
                $widget = $w;
            }
        } catch (Throwable $e) {
            $widget = null;
        }
    }

    if ($widget) {
        if ($needLink) {
            $link = trim((string)lumen_get_prop($widget, 'permalink', ''));
            if (lumen_is_valid_content_link($link, $siteBase, $indexBase)) {
                $row['permalink'] = $link;
                $needLink = false;
            }
        }
        if ($needHidden) {
            $row['hidden'] = (bool)lumen_get_prop($widget, 'hidden', false);
        }
        if ($withCats && ($needCats || $needCatLinks)) {
            $cats = lumen_get_prop($widget, 'categories', null);
            if (is_array($cats)) {
                $row['categories'] = $cats;
                $needCats = false;
            }
        }
    }

    /* Fill missing category permalinks via Helper::widgetById('Metas', $mid) */
    if ($withCats && isset($row['categories']) && is_array($row['categories']) && class_exists('Helper') && method_exists('Helper', 'widgetById')) {
        foreach ($row['categories'] as $ci => $cat) {
            if (!is_array($cat)) {
                continue;
            }
            $cLink = isset($cat['permalink']) ? (string)$cat['permalink'] : '';
            if (!lumen_is_valid_content_link($cLink, $siteBase, $indexBase) && isset($cat['mid']) && (int)$cat['mid'] > 0) {
                try {
                    $metaW = Helper::widgetById('Metas', (int)$cat['mid']);
                    if (is_object($metaW)) {
                        $mLink = trim((string)lumen_get_prop($metaW, 'permalink', ''));
                        if (lumen_is_valid_content_link($mLink, $siteBase, $indexBase)) {
                            $row['categories'][$ci]['permalink'] = $mLink;
                        }
                    }
                } catch (Throwable $e) {
                    /* ignore */
                }
            }
        }
    }

    /* Fallback 2: pure Router::url() reconstruction (zero DB queries) */
    if ($needLink) {
        $rowType = (isset($row['type']) && ($row['type'] === 'post' || $row['type'] === 'page')) ? (string)$row['type'] : 'post';
        $routeRow = $row;
        $created = isset($row['created']) ? (int)$row['created'] : 0;
        $tzOffset = (int)$options->timezone;
        if ($created > 0) {
            if (!isset($routeRow['year'])) {
                $routeRow['year'] = gmdate('Y', $created + $tzOffset);
            }
            if (!isset($routeRow['month'])) {
                $routeRow['month'] = gmdate('m', $created + $tzOffset);
            }
            if (!isset($routeRow['day'])) {
                $routeRow['day'] = gmdate('d', $created + $tzOffset);
            }
        }
        if (empty($routeRow['category']) && isset($row['categories'][0]['slug'])) {
            $routeRow['category'] = (string)$row['categories'][0]['slug'];
        }
        if (empty($routeRow['directory']) && isset($row['categories'][0]['directory'])) {
            $routeRow['directory'] = (string)$row['categories'][0]['directory'];
        }
        try {
            $routed = '';
            $nsRouter = '\Typecho\Router';
            if (class_exists($nsRouter) && method_exists($nsRouter, 'url')) {
                $routed = (string)call_user_func(array($nsRouter, 'url'), $rowType, $routeRow, $options->index);
            } elseif (class_exists('Typecho_Router') && method_exists('Typecho_Router', 'url')) {
                $routed = (string)Typecho_Router::url($rowType, $routeRow, $options->index);
            }
            if (lumen_is_valid_content_link($routed, $siteBase, $indexBase)) {
                $row['permalink'] = $routed;
            }
        } catch (Throwable $e) {
            /* keep row unchanged */
        }
    }

    return $row;
}

/**
 * 解析逗号/空格分隔的正整数 CID 列表（保序去重）
 */
function lumen_parse_id_list($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return array();
    }
    $parts = preg_split('/[\s,，;；]+/', $raw);
    if (!is_array($parts)) {
        return array();
    }
    $ids = array();
    $seen = array();
    foreach ($parts as $p) {
        if ($p !== '' && ctype_digit($p)) {
            $id = (int)$p;
            if ($id > 0 && !isset($seen[$id])) {
                $seen[$id] = true;
                $ids[] = $id;
            }
        }
    }
    return $ids;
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

    $stickyPosts = new Typecho_Widget_Helper_Form_Element_Text(
        'stickyPosts', null, null,
        _t('首页置顶文章 CID'),
        _t('填入要置顶的文章 CID，多个用英文逗号分隔（如 66, 68），按填写顺序显示在首页第 1 页顶部；留空则关闭。')
    );
    $form->addInput($stickyPosts);

    $showRelated = new Typecho_Widget_Helper_Form_Element_Radio(
        'showRelated',
        array(1 => _t('启用'), 0 => _t('关闭')),
        1,
        _t('文末「相关文章」推荐'),
        _t('在文章详情页底部展示最多 4 篇相关文章（优先匹配共同标签，不足时按同分类补齐，自动排除加密文章）。')
    );
    $form->addInput($showRelated);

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
        lumen_meta_defaults(),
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
    $cid = (int)lumen_get_prop($archive, 'cid', 0);
    if ($cid <= 0 || !$archive->is('single') || (bool)lumen_get_prop($archive, 'hidden', false)) {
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
 * 批量预热阅读量缓存（单次 IN 查询消除列表页 N+1 查询）
 */
function lumen_prime_views_cache($cids) {
    if (!is_array($cids) || empty($cids)) {
        return;
    }
    $missing = array();
    foreach ($cids as $cid) {
        $id = (int)$cid;
        if ($id > 0 && !isset($GLOBALS['LUMEN_VIEW_CACHE'][$id])) {
            $missing[$id] = $id;
        }
    }
    if (empty($missing)) {
        return;
    }
    $db = Typecho_Db::get();
    if (!lumen_ensure_views_column($db)) {
        return;
    }
    $inList = implode(',', array_values($missing));
    try {
        $rows = $db->fetchAll(
            $db->select('cid', 'views')
                ->from('table.contents')
                ->where('cid IN (' . $inList . ')')
        );
        foreach ($missing as $id) {
            $GLOBALS['LUMEN_VIEW_CACHE'][$id] = 0;
        }
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['cid'])) {
                    $GLOBALS['LUMEN_VIEW_CACHE'][(int)$row['cid']] = isset($row['views']) ? (int)$row['views'] : 0;
                }
            }
        }
    } catch (Exception $e) {
        /* 回退到按篇查询 */
    }
}

/**
 * 输出文章阅读量（读取缓存或按需查询，不再于正文中写 Cookie）
 */
function lumen_post_views_by_cid($cid) {
    $cid = (int)$cid;
    if ($cid <= 0) {
        return '暂无阅读';
    }
    if (isset($GLOBALS['LUMEN_VIEW_CACHE'][$cid])) {
        $views = (int)$GLOBALS['LUMEN_VIEW_CACHE'][$cid];
    } else {
        $db = Typecho_Db::get();
        if (!lumen_ensure_views_column($db)) {
            return '暂无阅读';
        }
        $row = $db->fetchRow($db->select('views')->from('table.contents')->where('cid = ?', $cid));
        $views = (is_array($row) && isset($row['views'])) ? (int)$row['views'] : 0;
        $GLOBALS['LUMEN_VIEW_CACHE'][$cid] = $views;
    }
    return $views === 0 ? '暂无阅读' : $views . ' 次阅读';
}

function lumen_post_views($archive) {
    $cid = (int)lumen_get_prop($archive, 'cid', 0);
    echo lumen_post_views_by_cid($cid);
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
    $rel = ltrim((string)$path, '/');
    $ver = LUMEN_VERSION;
    $localFile = __DIR__ . '/' . $rel;
    if (@is_file($localFile)) {
        $mtime = @filemtime($localFile);
        if ($mtime) {
            $ver .= '.' . (int)$mtime;
        }
    }
    $query = '?ver=' . $ver;
    if ($options->cjcdnAddress) {
        echo htmlspecialchars(rtrim((string)$options->cjcdnAddress, '/') . '/' . $rel . $query, ENT_QUOTES, 'UTF-8');
    } else {
        $options->themeUrl($rel . $query);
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
 * 安全高亮搜索关键词（跳过 HTML 标签、属性、实体及代码块）
 */
function lumen_highlight_keywords($html, $keywords) {
    $html = (string)$html;
    $keywords = trim((string)$keywords);
    if ($html === '' || $keywords === '') {
        return $html;
    }
    $rawTerms = preg_split('/\s+/u', $keywords);
    if (!is_array($rawTerms)) {
        return $html;
    }
    $terms = array();
    $seen = array();
    foreach ($rawTerms as $t) {
        $t = trim($t);
        if ($t === '') {
            continue;
        }
        $key = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
        if (!isset($seen[$key])) {
            $seen[$key] = true;
            $terms[] = htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
        }
        if (count($terms) >= 5) {
            break;
        }
    }
    if (empty($terms)) {
        return $html;
    }
    usort($terms, function ($a, $b) {
        $la = function_exists('mb_strlen') ? mb_strlen($a, 'UTF-8') : strlen($a);
        $lb = function_exists('mb_strlen') ? mb_strlen($b, 'UTF-8') : strlen($b);
        return $lb - $la;
    });
    $escaped = array_map(function ($t) {
        return preg_quote($t, '/');
    }, $terms);
    $termRegex = '/(' . implode('|', $escaped) . ')/iu';

    $parts = preg_split(
        '/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>|<mark\b[^>]*>.*?<\/mark>)/is',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );
    if (!is_array($parts)) {
        return $html;
    }
    foreach ($parts as &$part) {
        if ($part === '' || preg_match('/^<(?:pre|code|script|style|mark)\b/i', $part)) {
            continue;
        }
        $tokens = preg_split('/(<[^>]+>|&(?:#[0-9]+|#x[0-9a-f]+|[a-z][a-z0-9]+);)/i', $part, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($tokens)) {
            continue;
        }
        foreach ($tokens as &$tok) {
            if ($tok === '' || $tok[0] === '<' || $tok[0] === '&') {
                continue;
            }
            $replaced = preg_replace($termRegex, '<mark class="search-hl">$1</mark>', $tok);
            if ($replaced !== null) {
                $tok = $replaced;
            }
        }
        unset($tok);
        $part = implode('', $tokens);
    }
    unset($part);
    return implode('', $parts);
}

/**
 * 纯文本摘要截取（兼容有无 mbstring 环境）
 */
function lumen_plain_excerpt($html, $len = 200, $more = '…') {
    $plain = html_entity_decode(strip_tags((string)$html), ENT_QUOTES, 'UTF-8');
    $plain = trim((string)preg_replace('/\s+/u', ' ', $plain));
    if ($plain === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($plain, 'UTF-8') > $len) {
            return htmlspecialchars(mb_substr($plain, 0, $len, 'UTF-8') . $more, ENT_QUOTES, 'UTF-8');
        }
        return htmlspecialchars($plain, ENT_QUOTES, 'UTF-8');
    }
    preg_match_all('/./us', $plain, $chars);
    if (isset($chars[0]) && count($chars[0]) > $len) {
        return htmlspecialchars(implode('', array_slice($chars[0], 0, $len)) . $more, ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars($plain, ENT_QUOTES, 'UTF-8');
}

/**
 * 将数据库内容行转换为 HTML（支持 Markdown 与纯文本回退）
 */
function lumen_row_to_html($row) {
    if (isset($row['content']) && is_string($row['content']) && $row['content'] !== '') {
        return $row['content'];
    }
    $text = isset($row['text']) ? (string)$row['text'] : '';
    if (strpos($text, '<!--markdown-->') === 0) {
        $md = substr($text, 15);
        if (class_exists('Markdown')) {
            return (string)Markdown::convert($md);
        }
        if (class_exists('\Utils\Markdown')) {
            return (string)\Utils\Markdown::convert($md);
        }
        return $md;
    }
    return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
}

/**
 * 通用摘要渲染（同时支持 Widget_Archive 对象与置顶数组行）
 */
function lumen_render_excerpt_data($rawText, $htmlContent, $archiveObj = null, $highlightKw = '') {
    $mode = lumen_option('excerptMode', 'more');
    $len = (int)lumen_option('excerptLength', 200);
    if ($len < 20) {
        $len = 200;
    }
    $options = Helper::options();

    if ($mode === 'full') {
        $html = (string)$htmlContent;
        if ($options->AttUrlReplace) {
            $html = lumen_url_replace($html);
        }
        $out = lumen_href_open(lumen_auto_link($html));
        echo $highlightKw !== '' ? lumen_highlight_keywords($out, $highlightKw) : $out;
        return;
    }

    if ($mode === 'more' && strpos((string)$rawText, '<!--more-->') !== false) {
        $parts = explode('<!--more-->', (string)$htmlContent, 2);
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
        $out = lumen_href_open(lumen_auto_link($summary));
        echo $highlightKw !== '' ? lumen_highlight_keywords($out, $highlightKw) : $out;
        return;
    }

    if (is_object($archiveObj) && method_exists($archiveObj, 'excerpt')) {
        if ($highlightKw !== '') {
            ob_start();
            $archiveObj->excerpt($len, '…');
            $buf = (string)ob_get_clean();
            echo '<p>' . lumen_highlight_keywords($buf, $highlightKw) . '</p>';
            return;
        }
        echo '<p>';
        $archiveObj->excerpt($len, '…');
        echo '</p>';
        return;
    }

    $plain = lumen_plain_excerpt($htmlContent, $len, '…');
    echo '<p>' . ($highlightKw !== '' ? lumen_highlight_keywords($plain, $highlightKw) : $plain) . '</p>';
}

/**
 * 列表摘要渲染（确定性支持 <!--more--> 分割，兼容 Typecho 1.1 / 1.2 / 1.3）
 */
function lumen_render_excerpt($archive) {
    lumen_render_excerpt_data((string)$archive->text, (string)$archive->content, $archive, '');
}

/**
 * 按原始文本估算预计阅读时长
 */
function lumen_reading_time_from_text($raw) {
    $plain = trim(strip_tags((string)$raw));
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
 * 预计阅读时长估算
 */
function lumen_reading_time($archive) {
    return lumen_reading_time_from_text((string)$archive->text);
}

/**
 * 获取文章/独立页面最后更新日期 HTML（可选开关，且仅修改晚于发布超过 24 小时时返回）
 */
function lumen_updated_date($archive) {
    if (!lumen_has_flag('metaOptions', 'showUpdated', lumen_meta_defaults()) || (bool)lumen_get_prop($archive, 'hidden', false)) {
        return '';
    }
    $created = (int)lumen_get_prop($archive, 'created', 0);
    $modified = (int)lumen_get_prop($archive, 'modified', 0);
    if ($created <= 0 || ($modified - $created) <= 86400) {
        return '';
    }
    $tzOffset = (int)Helper::options()->timezone;
    $iso = htmlspecialchars(gmdate('c', $modified), ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars(gmdate('Y-m-d', $modified + $tzOffset), ENT_QUOTES, 'UTF-8');
    return '<li>更新于 <time datetime="' . $iso . '">' . $label . '</time></li>';
}

/**
 * 构建自定义缩略图 HTML
 */
function lumen_build_thumb_html($thumb, $htmlContent, $title) {
    $thumb = trim((string)$thumb);
    if ($thumb === '') {
        return false;
    }
    if (is_numeric($thumb)) {
        preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', (string)$htmlContent, $matches);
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
    $alt = htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8');
    return '<img src="' . htmlspecialchars($safeThumb, ENT_QUOTES, 'UTF-8') . '" alt="' . $alt . '" loading="lazy" />';
}

/**
 * 自定义缩略图
 */
function lumen_post_thumb($obj) {
    $fields = lumen_get_prop($obj, 'fields', null);
    $thumbVal = is_object($fields) ? lumen_get_prop($fields, 'thumb', '') : '';
    if ((string)$thumbVal === '') {
        return false;
    }
    return lumen_build_thumb_html($thumbVal, (string)lumen_get_prop($obj, 'content', ''), (string)lumen_get_prop($obj, 'title', ''));
}

/**
 * 批量读取文章 thumb 自定义字段
 */
function lumen_get_thumb_map($cids) {
    $map = array();
    $clean = lumen_parse_id_list(is_array($cids) ? implode(',', $cids) : '');
    if (empty($clean)) {
        return $map;
    }
    try {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'str_value')
                ->from('table.fields')
                ->where('name = ?', 'thumb')
                ->where('cid IN (' . implode(',', $clean) . ')')
        );
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['cid']) && isset($row['str_value']) && trim((string)$row['str_value']) !== '') {
                    $map[(int)$row['cid']] = trim((string)$row['str_value']);
                }
            }
        }
    } catch (Exception $e) {
        /* 忽略字段读取异常 */
    }
    return $map;
}

/**
 * 批量获取首页置顶文章（按配置 CID 顺序返回，单次主查询 + 预热 thumb/views）
 */
function lumen_get_sticky_posts($ids) {
    static $cache = array();
    if (!is_array($ids) || empty($ids)) {
        return array();
    }
    $cacheKey = implode(',', $ids);
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }
    $db = Typecho_Db::get();
    $options = Helper::options();
    $inList = implode(',', array_map('intval', $ids));
    $rows = $db->fetchAll(
        $db->select()->from('table.contents')
            ->where('cid IN (' . $inList . ')')
            ->where('type = ? AND status = ? AND created < ?', 'post', 'publish', $options->time),
        array(Typecho_Widget::widget('Widget_Abstract_Contents'), 'filter')
    );
    $indexed = array();
    $validCids = array();
    if (is_array($rows)) {
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['cid'])) {
                $row = lumen_hydrate_content_row($row, true);
                $id = (int)$row['cid'];
                $indexed[$id] = $row;
                $validCids[] = $id;
                if (array_key_exists('views', $row)) {
                    $GLOBALS['LUMEN_VIEW_CACHE'][$id] = (int)$row['views'];
                }
            }
        }
    }
    $thumbs = lumen_get_thumb_map($validCids);
    $ordered = array();
    foreach ($ids as $id) {
        if (!isset($indexed[$id])) {
            continue;
        }
        $post = $indexed[$id];
        $post['lumen_thumb'] = isset($thumbs[$id]) ? $thumbs[$id] : '';
        $ordered[] = $post;
    }
    $cache[$cacheKey] = $ordered;
    return $ordered;
}

/**
 * 构建列表页统一渲染上下文（复用 index.php 与 archive.php）
 */
function lumen_list_context($searchKw = '') {
    $metaDefaults = lumen_meta_defaults();
    $options = Helper::options();
    return array(
        'hideZeroComments' => lumen_has_flag('metaOptions', 'hideZeroComments', $metaDefaults),
        'showViews'        => lumen_has_flag('metaOptions', 'showViews', $metaDefaults),
        'showReadTime'     => lumen_has_flag('metaOptions', 'showReadTime', $metaDefaults),
        'showMoreBtn'      => lumen_is_on('showMoreBtn', true) && lumen_option('excerptMode', 'more') !== 'full',
        'dateFormat'       => $options->postDateFormat ? (string)$options->postDateFormat : 'Y-m-d',
        'tzOffset'         => (int)$options->timezone,
        'searchKw'         => trim((string)$searchKw),
    );
}

/**
 * 渲染单张文章列表卡片（兼容 Widget_Archive 与置顶数组行）
 */
function lumen_render_list_card($item, $ctx, $isSticky = false) {
    $isObj = is_object($item);
    $cid = $isObj ? (int)$item->cid : (isset($item['cid']) ? (int)$item['cid'] : 0);
    $permalink = $isObj ? (string)$item->permalink : (isset($item['permalink']) ? (string)$item['permalink'] : '');
    $title = $isObj ? (string)$item->title : (isset($item['title']) ? (string)$item['title'] : '');
    $created = $isObj ? (int)$item->created : (isset($item['created']) ? (int)$item['created'] : 0);
    $hidden = (bool)lumen_get_prop($item, 'hidden', false);
    $commentsNum = $isObj ? (int)$item->commentsNum : (isset($item['commentsNum']) ? (int)$item['commentsNum'] : 0);
    $rawText = $isObj ? (string)$item->text : (isset($item['text']) ? (string)$item['text'] : '');

    $cleanPermalink = lumen_safe_url($permalink);
    $safePermalink = htmlspecialchars($cleanPermalink, ENT_QUOTES, 'UTF-8');
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $searchKw = isset($ctx['searchKw']) ? (string)$ctx['searchKw'] : '';
    $titleHtml = $searchKw !== '' ? lumen_highlight_keywords($safeTitle, $searchKw) : $safeTitle;

    $dateIso = htmlspecialchars(gmdate('c', $created), ENT_QUOTES, 'UTF-8');
    $dateLabel = htmlspecialchars(gmdate($ctx['dateFormat'], $created + $ctx['tzOffset']), ENT_QUOTES, 'UTF-8');

    $catHtml = '';
    if ($isObj) {
        ob_start();
        $item->category(', ', true);
        $catHtml = (string)ob_get_clean();
    } elseif (isset($item['categories']) && is_array($item['categories'])) {
        $catLinks = array();
        foreach ($item['categories'] as $cat) {
            if (is_array($cat) && isset($cat['name'])) {
                $catName = htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8');
                $catLink = isset($cat['permalink']) ? lumen_safe_url((string)$cat['permalink']) : '';
                $catLinks[] = $catLink !== ''
                    ? '<a href="' . htmlspecialchars($catLink, ENT_QUOTES, 'UTF-8') . '">' . $catName . '</a>'
                    : '<span>' . $catName . '</span>';
            }
        }
        $catHtml = implode(', ', $catLinks);
    }

    $articleCls = 'post' . ($isSticky ? ' is-sticky' : '') . ($hidden ? ' protected' : '');
    echo '<article class="' . $articleCls . '">' . PHP_EOL;
    echo '<h2 class="post-title">';
    if ($isSticky) {
        echo '<span class="sticky-badge">置顶</span>';
    }
    echo ($safePermalink !== '' ? '<a href="' . $safePermalink . '">' . $titleHtml . '</a>' : '<span>' . $titleHtml . '</span>') . '</h2>' . PHP_EOL;

    echo '<ul class="post-meta">' . PHP_EOL;
    echo '<li><time datetime="' . $dateIso . '">' . $dateLabel . '</time></li>' . PHP_EOL;
    if ($catHtml !== '') {
        echo '<li>' . $catHtml . '</li>' . PHP_EOL;
    }
    if ($commentsNum > 0 || empty($ctx['hideZeroComments'])) {
        echo '<li>' . ($commentsNum === 0 ? '暂无评论' : $commentsNum . ' 条评论') . '</li>' . PHP_EOL;
    }
    if (!empty($ctx['showViews'])) {
        echo '<li>' . lumen_post_views_by_cid($cid) . '</li>' . PHP_EOL;
    }
    if (!empty($ctx['showReadTime']) && !$hidden) {
        echo '<li>' . lumen_reading_time_from_text($rawText) . '</li>' . PHP_EOL;
    }
    echo '</ul>' . PHP_EOL;

    echo '<div class="post-content">' . PHP_EOL;
    if ($hidden) {
        $tokenUrl = htmlspecialchars((string)Typecho_Widget::widget('Widget_Security')->getTokenUrl($permalink), ENT_QUOTES, 'UTF-8');
        echo '<form class="protected-form" action="' . $tokenUrl . '" method="post">' . PHP_EOL;
        echo '<p class="word">本文已加密，请输入密码访问：</p>' . PHP_EOL;
        echo '<div class="protected-row">' . PHP_EOL;
        echo '<input type="password" class="text" name="protectPassword" placeholder="输入访问密码" required />' . PHP_EOL;
        echo '<input type="submit" class="submit" value="解锁" />' . PHP_EOL;
        echo '</div>' . PHP_EOL . '</form>' . PHP_EOL;
    } else {
        $htmlContent = $isObj ? (string)$item->content : lumen_row_to_html($item);
        $thumb = $isObj
            ? lumen_post_thumb($item)
            : lumen_build_thumb_html(isset($item['lumen_thumb']) ? $item['lumen_thumb'] : '', $htmlContent, $title);
        if ($thumb) {
            echo '<p class="thumb">' . $thumb . '</p>' . PHP_EOL;
        }
        lumen_render_excerpt_data($rawText, $htmlContent, $isObj ? $item : null, $searchKw);
        if (!empty($ctx['showMoreBtn']) && $safePermalink !== '') {
            echo '<p class="more"><a href="' . $safePermalink . '" title="' . $safeTitle . '">阅读全文</a></p>' . PHP_EOL;
        }
    }
    echo '</div>' . PHP_EOL . '</article>' . PHP_EOL;
}

/**
 * 判断当前登录用户是否可编辑指定内容（管理员/编辑或作者本人）
 */
function lumen_can_edit($archive) {
    $user = Typecho_Widget::widget('Widget_User');
    if (!$user->hasLogin()) {
        return false;
    }
    if ($user->pass('editor', true)) {
        return true;
    }
    $uid = (int)lumen_get_prop($user, 'uid', 0);
    $authorId = (int)lumen_get_prop($archive, 'authorId', -1);
    return $uid > 0 && $authorId === $uid;
}

/**
 * 渲染文章/独立页底部轻量操作栏（复制链接 / 打印 PDF / 管理员专属编辑）
 */
function lumen_render_post_actions($archive, $isPage = false, $editOnly = false) {
    $canEdit = lumen_can_edit($archive);
    if ($editOnly && !$canEdit) {
        return;
    }
    echo '<div class="post-actions">' . PHP_EOL;
    if (!$editOnly) {
        $safeUrl = htmlspecialchars((string)$archive->permalink, ENT_QUOTES, 'UTF-8');
        echo '<button type="button" id="copy-post-link" class="post-action-btn" data-url="' . $safeUrl . '" aria-label="复制链接">' . PHP_EOL;
        echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>' . PHP_EOL;
        echo '<span>复制链接</span>' . PHP_EOL . '</button>' . PHP_EOL;
        echo '<button type="button" id="print-post-btn" class="post-action-btn" aria-label="打印或导出 PDF">' . PHP_EOL;
        echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>' . PHP_EOL;
        echo '<span>打印 / PDF</span>' . PHP_EOL . '</button>' . PHP_EOL;
    }
    if ($canEdit && (int)lumen_get_prop($archive, 'cid', 0) > 0) {
        $writeFile = $isPage ? 'write-page.php' : 'write-post.php';
        $editUrl = htmlspecialchars(rtrim((string)Helper::options()->adminUrl, '/') . '/' . $writeFile . '?cid=' . (int)$archive->cid, ENT_QUOTES, 'UTF-8');
        echo '<a href="' . $editUrl . '" class="post-action-btn post-action-edit" target="_blank" rel="noopener noreferrer" no-pjax aria-label="编辑当前内容">' . PHP_EOL;
        echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>' . PHP_EOL;
        echo '<span>编辑</span>' . PHP_EOL . '</a>' . PHP_EOL;
    }
    echo '</div>' . PHP_EOL;
}

/**
 * 渲染文末相关文章（优先共同标签匹配，不足按同分类补齐，PHP 排序无 GROUP BY 兼容隐患）
 */
function lumen_render_related_posts($archive, $limit = 4) {
    if (!lumen_is_on('showRelated', true) || (bool)lumen_get_prop($archive, 'hidden', false)) {
        return;
    }
    $cid = (int)lumen_get_prop($archive, 'cid', 0);
    if ($cid <= 0) {
        return;
    }
    $tagMids = array();
    $archiveTags = lumen_get_prop($archive, 'tags', array());
    if (!empty($archiveTags) && is_array($archiveTags)) {
        foreach ($archiveTags as $t) {
            if (is_array($t) && isset($t['mid']) && (int)$t['mid'] > 0) {
                $tagMids[(int)$t['mid']] = (int)$t['mid'];
            }
        }
    }
    $catMids = array();
    $archiveCats = lumen_get_prop($archive, 'categories', array());
    if (!empty($archiveCats) && is_array($archiveCats)) {
        foreach ($archiveCats as $c) {
            if (is_array($c) && isset($c['mid']) && (int)$c['mid'] > 0) {
                $catMids[(int)$c['mid']] = (int)$c['mid'];
            }
        }
    }
    if (empty($tagMids) && empty($catMids)) {
        return;
    }

    $db = Typecho_Db::get();
    $options = Helper::options();
    $now = $options->time;
    $picked = array();

    /* 1. Match shared tags (rank by overlap count DESC, created DESC) */
    if (!empty($tagMids)) {
        try {
            $tagRows = $db->fetchAll(
                $db->select('table.contents.cid', 'table.contents.created')
                    ->from('table.relationships')
                    ->join('table.contents', 'table.relationships.cid = table.contents.cid')
                    ->where('table.relationships.mid IN (' . implode(',', array_values($tagMids)) . ')')
                    ->where('table.contents.cid <> ?', $cid)
                    ->where('table.contents.type = ? AND table.contents.status = ? AND table.contents.created < ?', 'post', 'publish', $now)
                    ->where("(table.contents.password IS NULL OR table.contents.password = '')")
            );
            $scores = array();
            if (is_array($tagRows)) {
                foreach ($tagRows as $r) {
                    if (!is_array($r) || !isset($r['cid'])) {
                        continue;
                    }
                    $rid = (int)$r['cid'];
                    if (!isset($scores[$rid])) {
                        $scores[$rid] = array('cnt' => 0, 'created' => isset($r['created']) ? (int)$r['created'] : 0);
                    }
                    $scores[$rid]['cnt']++;
                }
            }
            if (!empty($scores)) {
                $cidsArr = array_keys($scores);
                usort($cidsArr, function ($a, $b) use ($scores) {
                    if ($scores[$a]['cnt'] !== $scores[$b]['cnt']) {
                        return $scores[$b]['cnt'] - $scores[$a]['cnt'];
                    }
                    return $scores[$b]['created'] - $scores[$a]['created'];
                });
                foreach ($cidsArr as $rid) {
                    $picked[$rid] = $rid;
                    if (count($picked) >= $limit) {
                        break;
                    }
                }
            }
        } catch (Exception $e) {
            /* 忽略异常并尝试分类补齐 */
        }
    }

    /* 2. Fill remaining slots from same category */
    if (count($picked) < $limit && !empty($catMids)) {
        try {
            $exclude = array_values($picked);
            $exclude[] = $cid;
            $catRows = $db->fetchAll(
                $db->select('table.contents.cid', 'table.contents.created')
                    ->from('table.relationships')
                    ->join('table.contents', 'table.relationships.cid = table.contents.cid')
                    ->where('table.relationships.mid IN (' . implode(',', array_values($catMids)) . ')')
                    ->where('table.contents.cid NOT IN (' . implode(',', array_map('intval', $exclude)) . ')')
                    ->where('table.contents.type = ? AND table.contents.status = ? AND table.contents.created < ?', 'post', 'publish', $now)
                    ->where("(table.contents.password IS NULL OR table.contents.password = '')")
                    ->order('table.contents.created', Typecho_Db::SORT_DESC)
                    ->limit($limit * 3)
            );
            if (is_array($catRows)) {
                foreach ($catRows as $r) {
                    if (!is_array($r) || !isset($r['cid'])) {
                        continue;
                    }
                    $rid = (int)$r['cid'];
                    if (!isset($picked[$rid])) {
                        $picked[$rid] = $rid;
                        if (count($picked) >= $limit) {
                            break;
                        }
                    }
                }
            }
        } catch (Exception $e) {
            /* 忽略异常 */
        }
    }

    if (empty($picked)) {
        return;
    }

    $orderedIds = array_values($picked);
    $posts = $db->fetchAll(
        $db->select()->from('table.contents')
            ->where('cid IN (' . implode(',', array_map('intval', $orderedIds)) . ')')
            ->where('type = ? AND status = ?', 'post', 'publish'),
        array(Typecho_Widget::widget('Widget_Abstract_Contents'), 'filter')
    );
    $byId = array();
    if (is_array($posts)) {
        foreach ($posts as $p) {
            if (is_array($p) && isset($p['cid'])) {
                $p = lumen_hydrate_content_row($p, false);
                if (empty($p['hidden']) && !empty($p['permalink'])) {
                    $byId[(int)$p['cid']] = $p;
                }
            }
        }
    }
    if (empty($byId)) {
        return;
    }

    $tzOffset = (int)$options->timezone;
    $itemsHtml = '';
    foreach ($orderedIds as $rid) {
        if (!isset($byId[$rid])) {
            continue;
        }
        $p = $byId[$rid];
        $cleanHref = lumen_safe_url((string)$p['permalink']);
        if ($cleanHref === '') {
            continue;
        }
        $ts = isset($p['created']) ? (int)$p['created'] : 0;
        $safeHref = htmlspecialchars($cleanHref, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8');
        $itemsHtml .= '<li><a href="' . $safeHref . '">' . $safeTitle . '</a>';
        if ($ts > 0) {
            $itemsHtml .= '<time datetime="' . htmlspecialchars(gmdate('c', $ts), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(gmdate('Y-m-d', $ts + $tzOffset), ENT_QUOTES, 'UTF-8') . '</time>';
        }
        $itemsHtml .= '</li>' . PHP_EOL;
    }
    if ($itemsHtml === '') {
        return;
    }
    echo '<section class="post-related" aria-label="相关文章">' . PHP_EOL;
    echo '<h3 class="post-related-title">相关文章</h3>' . PHP_EOL;
    echo '<ul class="post-related-list">' . PHP_EOL . $itemsHtml . '</ul>' . PHP_EOL . '</section>' . PHP_EOL;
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
    $url = lumen_safe_url(lumen_get_prop($obj, 'url', ''));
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
            $post = lumen_hydrate_content_row($post, false);
            $hidden = !empty($post['hidden']);
            $safeLink = isset($post['permalink']) ? htmlspecialchars(lumen_safe_url((string)$post['permalink']), ENT_QUOTES, 'UTF-8') : '';
            $href = ($safeLink === '' || ($hidden && lumen_is_on('PjaxOption', false))) ? '' : ' href="' . $safeLink . '"';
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
    return is_array($row) ? lumen_hydrate_content_row($row, false) : null;
}

/**
 * 按模板查找内容列表
 */
function lumen_find_contents($template = null, $order = 'order', $sort = 'a', $publish = null) {
    static $cache = array();
    $key = ($template === null ? '*' : (string)$template) . '|' . (string)$order . '|' . (string)$sort . '|' . ($publish ? '1' : '0');
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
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
    if (!empty($content) && is_array($content)) {
        foreach ($content as $idx => $row) {
            if (is_array($row)) {
                $content[$idx] = lumen_hydrate_content_row($row, false);
            }
        }
    }
    $cache[$key] = empty($content) ? null : $content;
    return $cache[$key];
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
        $pLinkRaw = isset($page['permalink']) ? lumen_safe_url((string)$page['permalink']) : '';
        $pLink = htmlspecialchars($pLinkRaw, ENT_QUOTES, 'UTF-8');
        $titleHtml = $sidebar
            ? '<h3 class="widget-title">' . $pTitle . '</h3>'
            : ($pLink !== ''
                ? '<h2 class="post-title"><a href="' . $pLink . '">' . $pTitle . '</a><a class="more-dot" href="' . $pLink . '">···</a></h2>'
                : '<h2 class="post-title">' . $pTitle . '</h2>');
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
            if ($sidebar && $pLink !== '') {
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
