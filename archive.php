<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$metaDefaults = array('hideZeroComments', 'showViews', 'showReadTime', 'hideClosedNotice', 'hideEmptyTags');
$hideZeroComments = lumen_has_flag('metaOptions', 'hideZeroComments', $metaDefaults);
$showViews = lumen_has_flag('metaOptions', 'showViews', $metaDefaults);
$showReadTime = lumen_has_flag('metaOptions', 'showReadTime', $metaDefaults);
$showMoreBtn = lumen_is_on('showMoreBtn', true) && lumen_option('excerptMode', 'more') !== 'full';
?>
<nav class="breadcrumbs" aria-label="面包屑"><a href="<?php $this->options->siteUrl(); ?>">首页</a> &raquo; <?php $this->archiveTitle(array(
    'category' => _t('分类 %s 下的文章'),
    'search'   => _t('包含关键字 %s 的文章'),
    'tag'      => _t('标签 %s 下的文章'),
    'date'     => _t('在 %s 发布的文章'),
    'author'   => _t('作者 %s 发布的文章')
), '', ''); ?></nav>
<?php if ($this->have()): ?>
<?php while ($this->next()): ?>
<article class="post<?php if ($this->hidden): ?> protected<?php endif; ?>">
<h2 class="post-title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h2>
<ul class="post-meta">
<li><time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time></li>
<li><?php $this->category(', ', true); ?></li>
<?php if ($this->commentsNum > 0 || !$hideZeroComments): ?>
<li><?php $this->commentsNum('暂无评论', '%d 条评论'); ?></li>
<?php endif; ?>
<?php if ($showViews): ?>
<li><?php lumen_post_views($this); ?></li>
<?php endif; ?>
<?php if ($showReadTime && !$this->hidden): ?>
<li><?php echo lumen_reading_time($this); ?></li>
<?php endif; ?>
</ul>
<div class="post-content">
<?php if ($this->hidden): ?>
<form class="protected-form" action="<?php echo Typecho_Widget::widget('Widget_Security')->getTokenUrl($this->permalink); ?>" method="post">
<p class="word">本文已加密，请输入密码访问：</p>
<div class="protected-row">
<input type="password" class="text" name="protectPassword" placeholder="输入访问密码" required />
<input type="submit" class="submit" value="解锁" />
</div>
</form>
<?php else: ?>
<?php $thumb = lumen_post_thumb($this); if ($thumb): ?>
<p class="thumb"><?php echo $thumb; ?></p>
<?php endif; ?>
<?php lumen_render_excerpt($this); ?>
<?php if ($showMoreBtn): ?>
<p class="more"><a href="<?php $this->permalink(); ?>" title="<?php $this->title(); ?>">阅读全文</a></p>
<?php endif; ?>
<?php endif; ?>
</div>
</article>
<?php endwhile; ?>
<?php else: ?>
<div class="error-page">
<h2 class="post-title">没有找到相关内容</h2>
<p>换个关键词试试，或返回首页浏览最新文章。</p>
<a class="error-back-btn" href="<?php $this->options->siteUrl(); ?>">返回首页</a>
</div>
<?php endif; ?>
<?php
$ajaxLoad = lumen_option('AjaxLoad', '0');
$this->pageNav(
    '上一页',
    $ajaxLoad !== '0' ? '查看更多' : '下一页',
    0,
    '…',
    $ajaxLoad !== '0'
        ? array('wrapClass' => $ajaxLoad === 'auto' ? 'page-navigator ajaxload auto' : 'page-navigator ajaxload')
        : array()
);
?>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
