<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
if (!function_exists('threadedComments')) {
    function threadedComments($comments, $options) {
        $commentClass = '';
        if ($comments->authorId) {
            $commentClass .= ($comments->authorId == $comments->ownerId) ? ' comment-by-author' : ' comment-by-user';
        }
?>
<li id="li-<?php $comments->theId(); ?>" class="comment-body<?php
if ($comments->levels > 0) {
    echo ' comment-child';
    $comments->levelsAlt(' comment-level-odd', ' comment-level-even');
} else {
    echo ' comment-parent';
}
$comments->alt(' comment-odd', ' comment-even');
echo $commentClass;
?>">
<div id="<?php $comments->theId(); ?>">
<div class="comment-author">
<?php $comments->gravatar('32'); ?>
<strong><?php lumen_comment_author($comments); ?></strong>
<?php if ($comments->authorId && $comments->authorId == $comments->ownerId): ?>
<span class="author-icon">作者</span>
<?php endif; ?>
<?php if ($comments->status === 'waiting'): ?>
<em>您的评论正等待审核。</em>
<?php endif; ?>
</div>
<div class="comment-meta">
<time><?php $comments->date(); ?></time>
</div>
<div class="comment-content">
<?php $comments->content(); ?>
</div>
<div class="comment-reply">
<?php $comments->reply(); ?>
</div>
</div>
<?php if ($comments->children): ?>
<div class="comment-children">
<?php $comments->threadedComments($options); ?>
</div>
<?php endif; ?>
</li>
<?php
    }
}

$this->comments()->to($comments);
$hasComments = $comments->have();
$allowComment = $this->allow('comment');
$hideClosed = lumen_has_flag('metaOptions', 'hideClosedNotice', array('hideZeroComments', 'showViews', 'showReadTime', 'hideClosedNotice', 'hideEmptyTags'));

if ($hasComments || $allowComment || !$hideClosed):
?>
<div id="comments">
<?php if ($hasComments): ?>
<h3><?php $this->commentsNum(_t('暂无评论'), _t('已有 <span class="comment-num">%d</span> 条评论')); ?></h3>
<?php $comments->listComments(); ?>
<?php $comments->pageNav('上一页', '下一页', 0, '…'); ?>
<?php endif; ?>
<?php if ($allowComment): ?>
<div id="<?php $this->respondId(); ?>" class="respond">
<div class="cancel-comment-reply">
<?php $comments->cancelReply(); ?>
</div>
<h3 id="response">添加新评论</h3>
<form method="post" action="<?php $this->commentUrl(); ?>" id="comment-form" class="comment-form<?php if ($this->user->hasLogin()): ?> is-logged-in<?php endif; ?>">
<?php if ($this->user->hasLogin()): ?>
<p>当前登录：<a href="<?php $this->options->profileUrl(); ?>" target="_blank" rel="noopener noreferrer"><?php $this->user->screenName(); ?></a> · <a href="<?php $this->options->logoutUrl(); ?>"<?php if (lumen_is_on('PjaxOption', false)): ?> no-pjax<?php endif; ?>>退出</a></p>
<?php endif; ?>
<p class="textarea">
<textarea name="text" id="textarea" placeholder="加入讨论……" required><?php $this->remember('text'); ?></textarea>
</p>
<p class="textbutton">
<?php if (!$this->user->hasLogin()): ?>
<input type="text" name="author" id="author" class="text" placeholder="称呼 *" value="<?php $this->remember('author'); ?>" required />
<input type="email" name="mail" id="mail" class="text" placeholder="邮箱<?php if ($this->options->commentsRequireMail): ?> *<?php endif; ?>" value="<?php $this->remember('mail'); ?>"<?php if ($this->options->commentsRequireMail): ?> required<?php endif; ?> />
<input type="url" name="url" id="url" class="text" placeholder="https://<?php if ($this->options->commentsRequireURL): ?> *<?php endif; ?>" value="<?php $this->remember('url'); ?>"<?php if ($this->options->commentsRequireURL): ?> required<?php endif; ?> />
<?php endif; ?>
<button type="submit" class="submit">提交评论</button>
</p>
</form>
</div>
<?php if ($this->options->commentsThreaded): ?>
<script>(function(){var rid=<?php echo json_encode((string)$this->respondId); ?>;window.TypechoComment={dom:function(id){return document.getElementById(id)},create:function(tag,attr){var el=document.createElement(tag);for(var key in attr){el.setAttribute(key,attr[key])}return el},reply:function(cid,coid){var comment=this.dom(cid),response=this.dom(rid);if(!comment||!response)return false;var input=this.dom('comment-parent'),form=response.tagName==='FORM'?response:response.getElementsByTagName('form')[0],textarea=response.getElementsByTagName('textarea')[0];if(!form)return false;if(!input){input=this.create('input',{type:'hidden',name:'parent',id:'comment-parent'});form.appendChild(input)}input.setAttribute('value',coid);if(!this.dom('comment-form-place-holder')){var holder=this.create('div',{id:'comment-form-place-holder'});response.parentNode.insertBefore(holder,response)}comment.appendChild(response);var cancel=this.dom('cancel-comment-reply-link');if(cancel)cancel.style.display='';if(textarea&&textarea.name==='text')textarea.focus();return false},cancelReply:function(){var response=this.dom(rid),holder=this.dom('comment-form-place-holder'),input=this.dom('comment-parent');if(input&&input.parentNode)input.parentNode.removeChild(input);if(!response||!holder)return true;var cancel=this.dom('cancel-comment-reply-link');if(cancel)cancel.style.display='none';holder.parentNode.insertBefore(response,holder);return false}}})();</script>
<?php endif; ?>
<?php elseif (!$hideClosed): ?>
<h3>评论已关闭</h3>
<?php endif; ?>
</div>
<?php endif; ?>
