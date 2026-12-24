<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php'); ?>
<div class="error-page">
<p class="error-code">404</p>
<h2 class="post-title">页面没有找到</h2>
<p>你要查看的页面可能已被移动、删除或链接有误。</p>
<a class="error-back-btn" href="<?php $this->options->siteUrl(); ?>">返回首页</a>
</div>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
