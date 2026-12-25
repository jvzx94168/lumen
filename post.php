<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$metaDefaults = lumen_meta_defaults();
$hideZeroComments = lumen_has_flag('metaOptions', 'hideZeroComments', $metaDefaults);
$showViews = lumen_has_flag('metaOptions', 'showViews', $metaDefaults);
$showReadTime = lumen_has_flag('metaOptions', 'showReadTime', $metaDefaults);
$hideEmptyTags = lumen_has_flag('metaOptions', 'hideEmptyTags', $metaDefaults);
$bcDefaults = array('Postshow', 'Text', 'Pageshow');
$lumenFields = lumen_get_prop($this, 'fields', null);
$catalogEnabled = lumen_option('catalog', 'open') === 'post' && is_object($lumenFields) && (bool)lumen_get_prop($lumenFields, 'catalog', false);
$lumenUpdatedHtml = lumen_updated_date($this);
?>
<?php if (lumen_has_flag('Breadcrumbs', 'Postshow', $bcDefaults)): ?>
<nav class="breadcrumbs" aria-label="面包屑">
<a href="<?php $this->options->siteUrl(); ?>">首页</a> &raquo; <?php $this->category(', '); ?> &raquo; <?php echo lumen_has_flag('Breadcrumbs', 'Text', $bcDefaults) ? '正文' : htmlspecialchars((string)$this->title, ENT_QUOTES, 'UTF-8'); ?>
</nav>
<?php endif; ?>
<article class="post<?php if ($this->hidden): ?> protected<?php endif; ?>">
<h1 class="post-title"><?php $this->title(); ?></h1>
<ul class="post-meta">
<li><time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time></li>
<?php if ($lumenUpdatedHtml !== ''): echo $lumenUpdatedHtml . PHP_EOL; endif; ?>
<li><?php $this->category(', ', true); ?></li>
<?php if ($this->commentsNum > 0 || !$hideZeroComments): ?>
<li><a href="<?php $this->permalink(); ?>#comments"><?php $this->commentsNum('暂无评论', '%d 条评论'); ?></a></li>
<?php endif; ?>
<?php if ($showViews): ?>
<li><?php lumen_post_views($this); ?></li>
<?php endif; ?>
<?php if ($showReadTime && !$this->hidden): ?>
<li><?php echo lumen_reading_time($this); ?></li>
<?php endif; ?>
</ul>
<div class="post-content"<?php if ($catalogEnabled): ?> data-catalog-enabled="1"<?php endif; ?>>
<?php $this->content(); ?>
</div>
<?php if ($this->options->WeChat || $this->options->Alipay): ?>
<div class="post-rewards">
<span>打赏支持：</span>
<?php if ($this->options->WeChat): ?>
<span class="reward-item" tabindex="0">微信<img src="<?php echo htmlspecialchars((string)$this->options->WeChat, ENT_QUOTES, 'UTF-8'); ?>" alt="微信收款二维码" loading="lazy" /></span>
<?php endif; ?>
<?php if ($this->options->Alipay): ?>
<span class="reward-item" tabindex="0">支付宝<img src="<?php echo htmlspecialchars((string)$this->options->Alipay, ENT_QUOTES, 'UTF-8'); ?>" alt="支付宝收款二维码" loading="lazy" /></span>
<?php endif; ?>
</div>
<?php endif; ?>
<?php $lumenPostTags = lumen_get_prop($this, 'tags', array()); if (!empty($lumenPostTags) || !$hideEmptyTags): ?>
<div class="post-tags">
<?php if (!empty($lumenPostTags)): ?>
<span class="post-tags-label">标签</span>
<?php foreach ($lumenPostTags as $tag): ?>
<a href="<?php echo htmlspecialchars((string)$tag['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)$tag['name'], ENT_QUOTES, 'UTF-8'); ?></a>
<?php endforeach; ?>
<?php else: ?>
<span class="post-tags-label">暂无标签</span>
<?php endif; ?>
</div>
<?php endif; ?>
<?php if ($this->options->LicenseInfo !== '0'): ?>
<div class="post-license"><?php echo $this->options->LicenseInfo ? $this->options->LicenseInfo : '本作品采用 <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="license noopener noreferrer">知识共享署名-相同方式共享 4.0 国际许可协议</a> 进行许可。'; ?></div>
<?php endif; ?>
<?php lumen_render_post_actions($this, false); ?>
</article>
<?php $this->need('comments.php'); ?>
<ul class="post-near">
<li><span class="post-near-label">&larr; 上一篇</span><span><?php $this->thePrev('%s', '没有了'); ?></span></li>
<li><span class="post-near-label">下一篇 &rarr;</span><span><?php $this->theNext('%s', '没有了'); ?></span></li>
</ul>
<?php lumen_render_related_posts($this, 4); ?>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
