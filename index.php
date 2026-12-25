<?php
/**
 * Lumen - 清爽而有温度的 Typecho 主题
 * 极简但不冰冷，专注阅读与记录
 *
 * @package Lumen
 * @author JvZX
 * @version 1.0.12
 * @link https://jvzx.de
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$lumenCtx = lumen_list_context('');
$lumenStickyIds = lumen_parse_id_list(lumen_option('stickyPosts', ''));
$lumenStickySkip = !empty($lumenStickyIds) ? array_flip($lumenStickyIds) : array();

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

if ($this->_currentPage == 1 && lumen_has_flag('ShowWhisper', 'index')): ?>
<article class="post whisper-card">
<?php lumen_whisper(false); ?>
</article>
<?php endif; ?>
<?php
if ($this->_currentPage == 1 && !empty($lumenStickyIds)) {
    $lumenStickyPosts = lumen_get_sticky_posts($lumenStickyIds);
    foreach ($lumenStickyPosts as $lumenSticky) {
        lumen_render_list_card($lumenSticky, $lumenCtx, true);
    }
}
while ($this->next()) {
    if (!empty($lumenStickySkip) && isset($lumenStickySkip[(int)$this->cid])) {
        continue;
    }
    lumen_render_list_card($this, $lumenCtx, false);
}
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
