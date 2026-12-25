<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
lumen_breadcrumbs($this);
$catalogEnabled = lumen_option('catalog', 'open') === 'post' && isset($this->fields) && !empty($this->fields->catalog);
$lumenUpdatedHtml = lumen_updated_date($this);
?>
<article class="post">
<h1 class="post-title"><?php $this->title(); ?></h1>
<?php if ($lumenUpdatedHtml !== ''): ?>
<ul class="post-meta">
<?php echo $lumenUpdatedHtml . PHP_EOL; ?>
</ul>
<?php endif; ?>
<div class="post-content"<?php if ($catalogEnabled): ?> data-catalog-enabled="1"<?php endif; ?>>
<?php $this->content(); ?>
</div>
</article>
<?php $this->need('comments.php'); ?>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
