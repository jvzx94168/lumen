<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
if (lumen_is_on('compressHtml', false) && empty($GLOBALS['LUMEN_OB_STARTED'])) {
    $GLOBALS['LUMEN_OB_STARTED'] = ob_start();
}
$lumenAccent = lumen_option('accentColor', 'blue');
$lumenDefaultTheme = lumen_option('colorTheme', 'auto');
$lumenContentWidth = (int)lumen_option('contentWidth', 760);
if ($lumenContentWidth < 640 || $lumenContentWidth > 1080) {
    $lumenContentWidth = 760;
}
$lumenOneCol = lumen_is_on('OneCOL', true);
$lumenHeadFixed = lumen_is_on('HeadFixed', true);
$lumenNavDefaults = array('ShowCategory', 'AggCategory', 'ShowPage', 'ShowSearch');
$lumenShowCat = lumen_has_flag('Navset', 'ShowCategory', $lumenNavDefaults);
$lumenAggCat = lumen_has_flag('Navset', 'AggCategory', $lumenNavDefaults);
$lumenShowPage = lumen_has_flag('Navset', 'ShowPage', $lumenNavDefaults);
$lumenAggPage = lumen_has_flag('Navset', 'AggPage', $lumenNavDefaults);
$lumenShowSearch = lumen_has_flag('Navset', 'ShowSearch', $lumenNavDefaults);
$lumenTitleForm = lumen_option('titleForm', 'title');
$lumenHeaderSub = trim((string)$this->options->headerSubtitle);
?>
<!DOCTYPE html>
<html lang="zh-CN" data-accent="<?php echo htmlspecialchars((string)$lumenAccent, ENT_QUOTES, 'UTF-8'); ?>">
<head>
<meta charset="<?php $this->options->charset(); ?>" />
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="color-scheme" content="light dark" />
<meta name="theme-color" id="lumen-theme-color" content="#fafafa" />
<?php $lumenFavicon = trim((string)$this->options->favicon); if ($lumenFavicon !== ''):
    $lumenFaviconSafe = htmlspecialchars($lumenFavicon, ENT_QUOTES, 'UTF-8');
    $lumenFaviconPath = strtolower((string)parse_url($lumenFavicon, PHP_URL_PATH));
    $lumenFaviconType = '';
    if (substr($lumenFaviconPath, -4) === '.svg') {
        $lumenFaviconType = ' type="image/svg+xml"';
    } elseif (substr($lumenFaviconPath, -4) === '.png') {
        $lumenFaviconType = ' type="image/png"';
    } elseif (substr($lumenFaviconPath, -4) === '.ico') {
        $lumenFaviconType = ' type="image/x-icon"';
    } elseif (substr($lumenFaviconPath, -5) === '.webp') {
        $lumenFaviconType = ' type="image/webp"';
    }
?>
<link rel="icon" href="<?php echo $lumenFaviconSafe; ?>"<?php echo $lumenFaviconType; ?> />
<?php endif; ?>
<title><?php
$this->archiveTitle(array(
    'category' => _t('分类 %s 下的文章'),
    'search'   => _t('搜索：%s'),
    'tag'      => _t('标签 %s 下的文章'),
    'date'     => _t('%s 归档'),
    'author'   => _t('作者 %s 的文章')
), '', ' - ');
$this->options->title();
if ($this->is('index') && $this->options->subTitle) {
    echo ' - ' . htmlspecialchars((string)$this->options->subTitle, ENT_QUOTES, 'UTF-8');
}
?></title>
<script>
(function(){try{var d=<?php echo json_encode((string)$lumenDefaultTheme); ?>,s=localStorage.getItem("lumen-theme"),m=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches,t=(s==="dark"||s==="light")?s:(d==="dark"||d==="light"?d:(m?"dark":"light"));document.documentElement.setAttribute("data-theme",t);var mc=document.getElementById("lumen-theme-color");if(mc)mc.setAttribute("content",t==="dark"?"#0f131a":"#fafafa")}catch(e){}})();
</script>
<?php $this->header('generator=&template=&pingback=&xmlrpc=&wlw=&commentReply=&rss1=&antiSpam='); ?>
<link rel="stylesheet" href="<?php lumen_asset_url('assets/css/lumen.css'); ?>" />
<?php if ($lumenContentWidth !== 760 || $this->options->CustomCSS): ?>
<style><?php
if ($lumenContentWidth !== 760) {
    echo ':root{--content-width:' . $lumenContentWidth . 'px;}';
}
if ($this->options->CustomCSS) {
    echo "\n" . $this->options->CustomCSS;
}
?></style>
<?php endif; ?>
</head>
<body class="<?php echo $lumenOneCol ? 'one-col' : 'bd'; ?><?php echo $lumenHeadFixed ? ' head-fixed' : ''; ?>">
<?php if (lumen_is_on('readingProgress', true)): ?>
<div id="reading-progress" class="reading-progress" aria-hidden="true"><span></span></div>
<?php endif; ?>
<header id="header">
<div class="container">
<div class="site-name">
<<?php echo ($this->is('post') || $this->is('page')) ? 'p' : 'h1'; ?> class="site-title">
<a id="logo" href="<?php $this->options->siteUrl(); ?>" rel="home"><?php
if ($this->options->logoUrl && ($lumenTitleForm === 'logo' || $lumenTitleForm === 'all')) {
    echo '<img src="' . htmlspecialchars((string)$this->options->logoUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars((string)$this->options->title, ENT_QUOTES, 'UTF-8') . '" />';
}
if (!($lumenTitleForm === 'logo' && $this->options->logoUrl)) {
    echo htmlspecialchars((string)($this->options->customTitle ? $this->options->customTitle : $this->options->title), ENT_QUOTES, 'UTF-8');
}
?></a>
</<?php echo ($this->is('post') || $this->is('page')) ? 'p' : 'h1'; ?>>
<?php if ($lumenHeaderSub !== ''): ?>
<p class="site-subtitle"><?php echo htmlspecialchars($lumenHeaderSub, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>
</div>
<div id="nav">
<?php if ($lumenShowSearch): ?>
<div id="site-search">
<form id="search" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
<input type="text" id="s" name="s" class="text" placeholder="输入关键字搜索" enterkeyhint="search" autocomplete="off" aria-keyshortcuts="/ Control+K Meta+K" required />
<button type="submit" aria-label="搜索" aria-expanded="false" title="搜索（/ 或 Ctrl/Cmd+K）"></button>
</form>
</div>
<?php endif; ?>
<ul class="nav-menu">
<li<?php if ($this->is('index')): ?> class="current"<?php endif; ?>><a href="<?php $this->options->siteUrl(); ?>">首页</a></li>
<?php if ($lumenShowCat): ?>
<?php if ($lumenAggCat): ?>
<li class="menu-parent<?php if ($this->is('category')): ?> current<?php endif; ?>"><a><?php echo htmlspecialchars((string)($this->options->CategoryText ? $this->options->CategoryText : '分类'), ENT_QUOTES, 'UTF-8'); ?></a>
<ul>
<?php endif; ?>
<?php
$this->widget('Widget_Metas_Category_List')->to($categorys);
while ($categorys->next()):
    if ($categorys->levels == 0):
        $children = $categorys->getAllChildren($categorys->mid);
        if (empty($children)):
?>
<li<?php if ($this->is('category', $categorys->slug)): ?> class="current"<?php endif; ?>><a href="<?php $categorys->permalink(); ?>" title="<?php $categorys->name(); ?>"><?php $categorys->name(); ?></a></li>
<?php else: ?>
<li class="menu-parent">
<a href="<?php $categorys->permalink(); ?>" title="<?php $categorys->name(); ?>"><?php $categorys->name(); ?></a>
<ul class="menu-child">
<?php foreach ($children as $mid): $child = $categorys->getCategory($mid); if (!is_array($child)) continue; ?>
<li><a href="<?php echo htmlspecialchars((string)$child['permalink'], ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars((string)$child['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$child['name'], ENT_QUOTES, 'UTF-8'); ?></a></li>
<?php endforeach; ?>
</ul>
</li>
<?php
        endif;
    endif;
endwhile;
?>
<?php if ($lumenAggCat): ?>
</ul>
</li>
<?php endif; ?>
<?php endif; ?>
<?php if ($lumenShowPage): ?>
<?php if ($lumenAggPage): ?>
<li class="menu-parent<?php if ($this->is('page')): ?> current<?php endif; ?>"><a><?php echo htmlspecialchars((string)($this->options->PageText ? $this->options->PageText : '其他'), ENT_QUOTES, 'UTF-8'); ?></a>
<ul>
<?php endif; ?>
<?php
$this->widget('Widget_Contents_Page_List')->to($pages);
while ($pages->next()):
?>
<li<?php if ($this->is('page', $pages->slug)): ?> class="current"<?php endif; ?>><a href="<?php $pages->permalink(); ?>" title="<?php $pages->title(); ?>"><?php $pages->title(); ?></a></li>
<?php endwhile; ?>
<?php if ($lumenAggPage): ?>
</ul>
</li>
<?php endif; ?>
<?php endif; ?>
</ul>
</div>
<button type="button" id="theme-toggle" class="theme-toggle-btn" aria-label="切换配色" title="切换配色"></button>
<button type="button" id="nav-switch" aria-label="菜单" aria-expanded="false"><span></span></button>
</div>
</header>
<div id="body"<?php if (lumen_is_on('PjaxOption', false)): ?> data-pjax="1"<?php endif; ?>>
<div class="container">
<div id="main">
