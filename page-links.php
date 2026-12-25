<?php
/**
 * 链接
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
lumen_breadcrumbs($this);
?>
<article class="post">
<h1 class="post-title"><?php $this->title(); ?></h1>
<div class="post-content">
<?php $this->content(); ?>
<ul class="links">
<?php lumen_links($this->options->InsideLinksSort, lumen_is_on('InsideLinksIcon', true) ? 1 : 0); ?>
</ul>
</div>
<?php lumen_render_post_actions($this, true, true); ?>
</article>
<?php $this->need('comments.php'); ?>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
