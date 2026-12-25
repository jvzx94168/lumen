<?php
/**
 * 归档
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
lumen_breadcrumbs($this);
$publishedNum = (int)Typecho_Widget::widget('Widget_Stat')->publishedPostsNum;
$lumenTzOffset = (int)$this->options->timezone;
?>
<article class="post">
<h1 class="post-title"><?php $this->title(); ?></h1>
<div class="archive-list">
<div class="archive-toolbar">
<p class="archive-count" id="archive-count" data-total="<?php echo $publishedNum; ?>">共发布 <?php echo $publishedNum; ?> 篇文章</p>
<?php if ($publishedNum > 0): ?>
<input type="search" id="archive-filter" class="archive-filter" placeholder="筛选标题或日期……" aria-label="筛选归档文章" autocomplete="off" />
<?php endif; ?>
</div>
<?php
if ($publishedNum > 0) {
    $this->widget('Widget_Contents_Post_Recent', 'pageSize=' . $publishedNum)->to($archives);
    $year = 0;
    $opened = false;
    while ($archives->next()) {
        $yearTmp = (int)gmdate('Y', (int)$archives->created + $lumenTzOffset);
        if ($year !== $yearTmp) {
            if ($opened) {
                echo '</ul>';
            }
            $year = $yearTmp;
            $opened = true;
            echo '<h3>' . $year . ' 年</h3><ul>';
        }
        $dateStr = gmdate('m/d', (int)$archives->created + $lumenTzOffset);
        $title = htmlspecialchars((string)$archives->title, ENT_QUOTES, 'UTF-8');
        if (lumen_is_on('PjaxOption', false) && $archives->hidden) {
            echo '<li><span class="archive-date">' . $dateStr . '</span><span>' . $title . '</span></li>';
        } else {
            echo '<li><span class="archive-date">' . $dateStr . '</span><a href="' . htmlspecialchars((string)$archives->permalink, ENT_QUOTES, 'UTF-8') . '">' . $title . '</a></li>';
        }
    }
    if ($opened) {
        echo '</ul>';
    }
    echo '<p class="archive-empty" id="archive-empty" hidden>没有匹配的文章，换个关键词试试。</p>';
} else {
    echo '<p>暂无已发布的文章。</p>';
}
?>
</div>
<?php lumen_render_post_actions($this, true, true); ?>
</article>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
