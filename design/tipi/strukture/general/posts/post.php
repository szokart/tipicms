<?php
$post = is_array($post ?? null) ? $post : array();

if (
    trim((string) ($post['nazwa'] ?? '')) === ''
    && trim((string) ($post['tresc'] ?? '')) === ''
) {
    $fallbackSlug = trim((string) ($parameters[0] ?? ''));
    if ($fallbackSlug === '') {
        $fallbackPath = (string) parse_url((string) ($infosite['current'] ?? ($_SERVER['REQUEST_URI'] ?? '')), PHP_URL_PATH);
        $fallbackSlug = basename(trim($fallbackPath, '/'));
    }

    if ($fallbackSlug !== '' && class_exists('Db', false)) {
        $fallbackResult = Db::select('posts', array('url' => $fallbackSlug));
        $fallbackPost = Db::fetch($fallbackResult);
        if (is_array($fallbackPost)) {
            if (class_exists('ContentBuilder', false)) {
                $fallbackPost['tresc'] = ContentBuilder::render(
                    'post',
                    (int) ($fallbackPost['id'] ?? 0),
                    (string) ($fallbackPost['tresc'] ?? '')
                );
            }
            $post = $fallbackPost;
        }
        Db::close();
    }
}
?>
<div class="row">
	<div class="col-md-12 col-sm-12">
		<div class="single-blog blog-details two-column">
			<?php if (!empty($post['foto'])): ?>
			<div class="post-thumb">
				<img <?php echo (new Framework())->responsiveImage((string) $posts->getImg($post['foto'], ''), '(min-width: 992px) 800px, 100vw'); ?> class="img-fluid" loading="lazy" alt="<?php echo htmlspecialchars($post['nazwa'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
			</div>
			<?php endif; ?>
			<?php if (!empty($post['czasp'])): ?>
			<?php
				$czasTs = strtotime((string) $post['czasp']);
				$czasLabel = $czasTs ? date('d.m.Y', $czasTs) : (string) $post['czasp'];
			?>
			<p class="post-caption uppercase"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($czasLabel, ENT_QUOTES, 'UTF-8'); ?></p>
			<?php endif; ?>
			<div class="post-content overflow">
				<h2 class="post-title bold"><?php echo $post['nazwa']; ?></h2>
				<?php echo Wind::popTresc($post['tresc']); ?>
			</div>
		</div>
	</div>
</div>
