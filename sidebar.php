<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$sbDefaults = array('ShowRecentPosts', 'ShowRecentComments', 'ShowCategory', 'ShowTag', 'ShowArchive', 'ShowOther');
?>
<aside id="secondary"<?php if (lumen_is_on('SidebarFixed', false)): ?> data-sticky="1"<?php endif; ?>>
<?php if (lumen_has_flag('ShowWhisper', 'sidebar')): ?>
<section class="widget">
<?php lumen_whisper(true); ?>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowHotPosts', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">热门文章</h3>
<ul class="widget-list">
<?php lumen_sidebar_posts($this->options->postsListSize, lumen_has_flag('sidebarBlock', 'SortHotByViews', $sbDefaults) ? 'views' : 'commentsNum'); ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowRecentPosts', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">最新文章</h3>
<ul class="widget-list">
<?php lumen_sidebar_posts($this->options->postsListSize); ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowRecentComments', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">最近回复</h3>
<ul class="widget-list">
<?php $this->widget('Lumen_Widget_Comments_Recent', lumen_has_flag('sidebarBlock', 'IgnoreAuthor', $sbDefaults) ? 'ignoreAuthor=1' : '')->to($comments); ?>
<?php if ($comments->have()): ?>
<?php while ($comments->next()):
    $found = lumen_find_content($comments->cid);
    $isOwner = is_array($found) && isset($found['authorId']) && $this->user->hasLogin() && ((int)$found['authorId'] === (int)$this->user->uid);
    $isEditor = $this->user->pass('editor', true);
    $isPrivate = is_array($found) && isset($found['status']) && $found['status'] !== 'publish'
        && (!isset($found['template']) || $found['template'] !== 'page-whisper.php')
        && !$isOwner && !$isEditor;
    $isProtected = is_array($found) && !empty($found['hidden']);
    $hideLink = $isPrivate || ($isProtected && lumen_is_on('PjaxOption', false));
    $safeTitle = $isPrivate ? '此内容已被隐藏' : htmlspecialchars((string)$comments->title, ENT_QUOTES, 'UTF-8');
?>
<li><a<?php echo $hideLink ? '' : ' href="' . htmlspecialchars((string)$comments->permalink, ENT_QUOTES, 'UTF-8') . '"'; ?> title="来自：<?php echo $safeTitle; ?>"><?php $comments->author(false); ?></a>：<?php if ($isPrivate || $isProtected): ?><span>***</span><?php else: $comments->excerpt(35, '…'); endif; ?></li>
<?php endwhile; ?>
<?php else: ?>
<li>暂无回复</li>
<?php endif; ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowCategory', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">分类</h3>
<ul class="widget-tile">
<?php $this->widget('Widget_Metas_Category_List')->parse('<li><a href="{permalink}">{name}</a></li>'); ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowTag', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">标签</h3>
<ul class="widget-tile">
<?php $this->widget('Widget_Metas_Tag_Cloud', 'ignoreZeroCount=1&limit=30')->to($tags); ?>
<?php if ($tags->have()): ?>
<?php while ($tags->next()): ?>
<li><a href="<?php $tags->permalink(); ?>"><?php $tags->name(); ?></a></li>
<?php endwhile; ?>
<?php else: ?>
<li>暂无标签</li>
<?php endif; ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowArchive', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">归档</h3>
<ul class="widget-list">
<?php $this->widget('Widget_Contents_Post_Date', 'type=month&format=Y 年 n 月')->parse('<li><a href="{permalink}">{date}</a></li>'); ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('ShowLinks', 'sidebar')): ?>
<section class="widget">
<h3 class="widget-title">链接</h3>
<ul class="widget-tile">
<?php lumen_links($this->options->IndexLinksSort); ?>
<?php $linksPage = lumen_find_contents('page-links.php', 'order', 'a', 1); if ($linksPage && !empty($linksPage[0]['permalink'])): ?>
<li><a href="<?php echo htmlspecialchars((string)$linksPage[0]['permalink'], ENT_QUOTES, 'UTF-8'); ?>">更多…</a></li>
<?php endif; ?>
</ul>
</section>
<?php endif; ?>
<?php if (lumen_has_flag('sidebarBlock', 'ShowOther', $sbDefaults)): ?>
<section class="widget">
<h3 class="widget-title">其它</h3>
<ul class="widget-list">
<li><a href="<?php $this->options->feedUrl(); ?>" target="_blank" rel="noopener noreferrer">文章 RSS</a></li>
<li><a href="<?php $this->options->commentsFeedUrl(); ?>" target="_blank" rel="noopener noreferrer">评论 RSS</a></li>
<?php if ($this->user->hasLogin()): ?>
<li><a href="<?php $this->options->adminUrl(); ?>" target="_blank">进入后台（<?php $this->user->screenName(); ?>）</a></li>
<li><a href="<?php $this->options->logoutUrl(); ?>"<?php if (lumen_is_on('PjaxOption', false)): ?> no-pjax<?php endif; ?>>退出</a></li>
<?php endif; ?>
</ul>
</section>
<?php endif; ?>
</aside>
