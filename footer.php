<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$lumenShowMusic = lumen_option('MusicSet', '0') !== '0' && trim((string)$this->options->MusicUrl) !== '';
$lumenShowTop = lumen_is_on('scrollTop', true);
$lumenShowBottom = lumen_is_on('scrollBottom', true);
$lumenCatalogMode = (string)lumen_option('catalog', 'open');
$lumenNeedJq = lumen_is_on('PjaxOption', false) || (lumen_option('AjaxLoad', '0') !== '0');
$lumenCdn = lumen_option('cjCDN', 'jd');
?>
</div>
</div>
<footer id="footer">
<div class="container">
<?php if (lumen_has_flag('ShowLinks', 'footer')): ?>
<ul class="links">
<?php lumen_links($this->options->IndexLinksSort); ?>
<?php $linksPage = lumen_find_contents('page-links.php', 'order', 'a', 1); if ($linksPage && !empty($linksPage[0]['permalink'])): ?>
<li><a href="<?php echo htmlspecialchars((string)$linksPage[0]['permalink'], ENT_QUOTES, 'UTF-8'); ?>">更多…</a></li>
<?php endif; ?>
</ul>
<?php endif; ?>
<p>&copy; <?php echo gmdate('Y', time() + (int)$this->options->timezone); ?> <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>. Powered by <a href="https://typecho.org" target="_blank" rel="noopener noreferrer">Typecho</a> &amp; <a href="https://github.com/jvzx94168/lumen" target="_blank" rel="noopener noreferrer">Lumen</a>.</p>
<?php if ($this->options->footerText): ?>
<p><?php echo $this->options->footerText; ?></p>
<?php endif; ?>
<?php if ($this->options->ICPbeian): ?>
<p><a href="https://beian.miit.gov.cn" class="icpnum" target="_blank" rel="noopener noreferrer"><?php $this->options->ICPbeian(); ?></a></p>
<?php endif; ?>
</div>
</footer>
<?php if ($lumenShowTop || $lumenShowBottom || $lumenShowMusic || $lumenCatalogMode !== '0'): ?>
<div class="corner-tools">
<?php if ($lumenCatalogMode !== '0'): ?>
<button type="button" id="toc-mobile-btn" class="tool-btn toc-mobile-btn" aria-label="文章目录" aria-expanded="false" title="文章目录" hidden>
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
</button>
<?php endif; ?>
<?php if ($lumenShowMusic): ?>
<button type="button" id="music" class="tool-btn" aria-label="背景音乐" title="播放背景音乐">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
<span class="music-progress"><i></i></span>
</button>
<audio id="audio" data-src="<?php lumen_playlist(); ?>"<?php if ($this->options->MusicVol !== null && $this->options->MusicVol !== ''): ?> data-vol="<?php echo htmlspecialchars((string)$this->options->MusicVol, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> preload="none"></audio>
<?php endif; ?>
<?php if ($lumenShowTop): ?>
<button type="button" id="back-to-top" class="tool-btn scroll-btn back-to-top" aria-label="回到顶部" title="回到顶部">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
</button>
<?php endif; ?>
<?php if ($lumenShowBottom): ?>
<button type="button" id="back-to-bottom" class="tool-btn scroll-btn back-to-bottom" aria-label="回到底部" title="回到底部">
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
</button>
<?php endif; ?>
</div>
<?php endif; ?>
<script>
window.LUMEN_CONFIG = <?php echo json_encode(array(
    'defaultTheme' => (string)lumen_option('colorTheme', 'auto'),
    'catalog'      => $lumenCatalogMode,
    'codeCopy'     => lumen_is_on('codeCopy', true),
    'codeFold'     => lumen_is_on('codeFold', true),
)); ?>;
</script>
<?php if ($lumenNeedJq): ?>
<script src="https://<?php echo $lumenCdn === 'cf' ? 'cdnjs.cloudflare.com/ajax/libs/jquery/2.1.4/jquery.min.js' : 'cdn.jsdelivr.net/npm/jquery@2.1.4/dist/jquery.min.js'; ?>"></script>
<?php endif; ?>
<?php if (lumen_is_on('PjaxOption', false)): ?>
<script src="https://<?php echo $lumenCdn === 'cf' ? 'cdnjs.cloudflare.com/ajax/libs/jquery.pjax/2.0.1/jquery.pjax.min.js' : 'cdn.jsdelivr.net/npm/jquery-pjax@2.0.1/jquery.pjax.min.js'; ?>"></script>
<?php endif; ?>
<?php if (lumen_is_on('Highlight', false)): ?>
<script src="https://<?php echo $lumenCdn === 'cf' ? 'cdnjs.cloudflare.com/ajax/libs/highlight.js/10.2.0/highlight.min.js' : 'cdn.jsdelivr.net/gh/highlightjs/cdn-release@10.2.0/build/highlight.min.js'; ?>"></script>
<?php endif; ?>
<script src="<?php lumen_asset_url('assets/js/lumen.js'); ?>"></script>
<?php $this->footer(); ?>
<?php if ($this->options->CustomContent): echo $this->options->CustomContent . "\n"; endif; ?>
</body>
</html><?php
if (!empty($GLOBALS['LUMEN_OB_STARTED']) && ob_get_level() > 0) {
    $html = ob_get_clean();
    if ($html !== false) {
        echo lumen_compress_html($html);
    }
    unset($GLOBALS['LUMEN_OB_STARTED']);
}
?>
