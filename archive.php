<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$lumenSearchKw = '';
if ($this->is('search')) {
    if (method_exists($this, 'getArchiveTitle')) {
        $lumenSearchKw = (string)$this->getArchiveTitle();
    }
    $lumenReq = lumen_get_prop($this, 'request', null);
    if (trim($lumenSearchKw) === '' && is_object($lumenReq)) {
        $lumenSearchKw = (string)$lumenReq->get('s');
    }
    $lumenSearchKw = trim(strip_tags(html_entity_decode($lumenSearchKw, ENT_QUOTES, 'UTF-8')));
}
$lumenCtx = lumen_list_context($lumenSearchKw);

$lumenStack = lumen_get_prop($this, 'stack', array());
if ($lumenCtx['showViews'] && !empty($lumenStack) && is_array($lumenStack)) {
    $lumenPageCids = array();
    foreach ($lumenStack as $lumenRow) {
        if (is_array($lumenRow) && isset($lumenRow['cid'])) {
            $lumenPageCids[] = (int)$lumenRow['cid'];
        }
    }
    lumen_prime_views_cache($lumenPageCids);
}
?>
<nav class="breadcrumbs" aria-label="面包屑"><a href="<?php $this->options->siteUrl(); ?>">首页</a> &raquo; <?php $this->archiveTitle(array(
    'category' => _t('分类 %s 下的文章'),
    'search'   => _t('包含关键字 %s 的文章'),
    'tag'      => _t('标签 %s 下的文章'),
    'date'     => _t('在 %s 发布的文章'),
    'author'   => _t('作者 %s 发布的文章')
), '', ''); ?></nav>
<?php if ($this->have()): ?>
<?php while ($this->next()): lumen_render_list_card($this, $lumenCtx, false); endwhile; ?>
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
