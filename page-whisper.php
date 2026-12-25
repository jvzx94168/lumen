<?php
/**
 * 轻语
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
$this->options->commentsThreaded = true;
$this->options->commentsMaxNestingLevels = '3';
lumen_breadcrumbs($this);
?>
<article class="post">
<h1 class="post-title"><?php $this->title(); ?></h1>
<div class="post-content">
<?php $this->content(); ?>
</div>
<?php lumen_render_post_actions($this, true, true); ?>
</article>
<?php
if (!function_exists('threadedComments')) {
    function threadedComments($comments, $options) {
        $commentClass = '';
        if ($comments->authorId) {
            $commentClass .= ($comments->authorId == $comments->ownerId) ? ' comment-by-author' : ' comment-by-user';
        }
        $canReply = !empty($comments->parameter->allowComment) || Typecho_Widget::widget('Widget_User')->pass('editor', true);
        $commentIdAttr = htmlspecialchars((string)$comments->theId, ENT_QUOTES, 'UTF-8');
?>
<li id="li-<?php echo $commentIdAttr; ?>" class="<?php
if ($comments->levels == 0) {
    echo 'whisper-body';
} elseif ($comments->levels == 1) {
    echo 'comment-body comment-parent';
} else {
    echo 'comment-body comment-child';
}
echo $commentClass;
?>">
<div id="<?php echo $commentIdAttr; ?>"<?php if ($comments->levels > 0): ?> class="comment-whisper"<?php endif; ?>>
<?php if ($comments->levels == 0): ?>
<div class="comment-author">
<?php $comments->gravatar('32'); ?>
<strong><?php lumen_comment_author($comments); ?></strong>
<?php if ($comments->status === 'waiting'): ?>
<em>内容待审核，请前往后台通过审核。</em>
<?php endif; ?>
</div>
<div class="comment-content">
<?php
$whisperHtml = Markdown::convert((string)$comments->text);
if (Helper::options()->AttUrlReplace) {
    $whisperHtml = lumen_url_replace($whisperHtml);
}
$whisperHtml = lumen_href_open(lumen_auto_link($whisperHtml));
echo strip_tags($whisperHtml, '<p><br><strong><a><img><pre><code>' . (string)Helper::options()->commentsHTMLTagAllowed);
?>
</div>
<div class="comment-meta">
<time><?php $comments->dateWord(); ?></time>
<?php if ($canReply): ?>
<a class="whisper-reply" onclick="return TypechoComment.reply('<?php echo $commentIdAttr; ?>', <?php echo (int)$comments->coid; ?>);">回复</a>
<?php endif; ?>
</div>
<?php else: ?>
<div class="comment-author comment-content">
<a<?php if ($canReply): ?> class="whisper-reply" title="@<?php echo htmlspecialchars((string)$comments->author, ENT_QUOTES, 'UTF-8'); ?>" onclick="return TypechoComment.reply('<?php echo $commentIdAttr; ?>', <?php echo (int)$comments->coid; ?>);"<?php endif; ?>><?php $comments->gravatar('18'); ?></a>
<strong><?php lumen_comment_author($comments); ?>:</strong>
<span<?php if ($canReply): ?> class="whisper-reply" onclick="return TypechoComment.reply('<?php echo $commentIdAttr; ?>', <?php echo (int)$comments->coid; ?>);"<?php endif; ?>><?php if ($comments->levels > 1) { lumen_comment_at($comments->coid); } echo strip_tags(str_replace(array("\r\n", "\r", "\n"), '<br>', (string)$comments->text), '<br>'); ?></span>
<?php if ($comments->status === 'waiting'): ?>
<em>待审核</em>
<?php endif; ?>
</div>
<?php endif; ?>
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
$isEditor = $this->user->pass('editor', true);
$whisperActionUrl = $this->commentUrl;
?>
<div id="comments" class="whisper<?php if ($isEditor): ?> permission<?php endif; ?>">
<?php $this->comments()->to($comments); ?>
<?php if ($comments->have()): ?>
<?php $comments->listComments(); ?>
<?php $comments->pageNav('上一页', '下一页', 0, '…'); ?>
<?php endif; ?>
<?php if ($this->allow('comment') || $isEditor): ?>
<div id="<?php $this->respondId(); ?>" class="respond">
<div class="cancel-comment-reply">
<?php $comments->cancelReply('取消回复'); ?>
</div>
<h3 id="response">发表<?php echo $isEditor ? '轻语' : '回复'; ?></h3>
<form method="post"<?php if ($isEditor): ?> action="<?php echo htmlspecialchars((string)$whisperActionUrl, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> id="comment-form" class="comment-form<?php if ($this->user->hasLogin()): ?> is-logged-in<?php endif; ?>">
<p class="textarea">
<textarea name="text" id="textarea" placeholder="说点什么……" required><?php $this->remember('text'); ?></textarea>
</p>
<p class="textbutton">
<?php if (!$this->user->hasLogin()): ?>
<input type="text" name="author" id="author" class="text" placeholder="称呼 *" value="<?php $this->remember('author'); ?>" required />
<input type="email" name="mail" id="mail" class="text" placeholder="邮箱<?php if ($this->options->commentsRequireMail): ?> *<?php endif; ?>" value="<?php $this->remember('mail'); ?>"<?php if ($this->options->commentsRequireMail): ?> required<?php endif; ?> />
<input type="url" name="url" id="url" class="text" placeholder="https://<?php if ($this->options->commentsRequireURL): ?> *<?php endif; ?>" value="<?php $this->remember('url'); ?>"<?php if ($this->options->commentsRequireURL): ?> required<?php endif; ?> />
<?php endif; ?>
<button type="submit" class="submit">发布</button>
</p>
</form>
</div>
<script>(function(){var rid=<?php echo json_encode((string)$this->respondId); ?>,act=<?php echo json_encode((string)$whisperActionUrl); ?>,isEd=<?php echo $isEditor ? 'true' : 'false'; ?>;window.TypechoComment={dom:function(id){return document.getElementById(id)},create:function(tag,attr){var el=document.createElement(tag);for(var key in attr){el.setAttribute(key,attr[key])}return el},reply:function(cid,coid){var comment=this.dom(cid),response=this.dom(rid);if(!comment||!response)return false;var input=this.dom('comment-parent'),form=response.tagName==='FORM'?response:response.getElementsByTagName('form')[0],textarea=response.getElementsByTagName('textarea')[0];if(!form)return false;if(!input){input=this.create('input',{type:'hidden',name:'parent',id:'comment-parent'});form.appendChild(input)}input.setAttribute('value',coid);if(!this.dom('comment-form-place-holder')){var holder=this.create('div',{id:'comment-form-place-holder'});response.parentNode.insertBefore(holder,response)}form.setAttribute('action',act);if(isEd&&this.dom('response'))this.dom('response').textContent='回复轻语';comment.appendChild(response);var cancel=this.dom('cancel-comment-reply-link');if(cancel)cancel.style.display='';if(textarea&&textarea.name==='text')textarea.focus();return false},cancelReply:function(){var response=this.dom(rid),holder=this.dom('comment-form-place-holder'),input=this.dom('comment-parent');if(input&&input.parentNode)input.parentNode.removeChild(input);if(!response||!holder)return true;var form=response.tagName==='FORM'?response:response.getElementsByTagName('form')[0];if(form){if(isEd){form.setAttribute('action',act)}else{form.removeAttribute('action')}}if(isEd&&this.dom('response'))this.dom('response').textContent='发表轻语';var cancel=this.dom('cancel-comment-reply-link');if(cancel)cancel.style.display='none';holder.parentNode.insertBefore(response,holder);return false}}})();</script>
<?php endif; ?>
</div>
</div>
<?php if (!lumen_is_on('OneCOL', true)): $this->need('sidebar.php'); endif; ?>
<?php $this->need('footer.php'); ?>
