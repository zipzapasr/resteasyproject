<?php
$serviceBlogCategory = isset($serviceBlogCategory) ? trim((string) $serviceBlogCategory) : '';
$serviceBlogLimit = isset($serviceBlogLimit) ? max(1, (int) $serviceBlogLimit) : 3;
$serviceBlogTitle = isset($serviceBlogTitle) ? trim((string) $serviceBlogTitle) : '';
$serviceBlogIntro = isset($serviceBlogIntro) ? trim((string) $serviceBlogIntro) : '';

$serviceBlogPosts = array();
$serviceBlogCategoryName = '';

if ($serviceBlogCategory === '') {
    return;
}

try {
    require_once __DIR__ . '/blog/posts.php';
    $category = blog_category_by_slug($serviceBlogCategory);
    if (!$category) {
        return;
    }
    $serviceBlogCategoryName = (string) $category['name'];
    $serviceBlogPosts = blog_posts_by_category($serviceBlogCategory, $serviceBlogLimit);
} catch (Throwable $e) {
    $serviceBlogPosts = array();
}

if (empty($serviceBlogPosts)) {
    return;
}

if ($serviceBlogTitle === '') {
    $serviceBlogTitle = $serviceBlogCategoryName . ' tips and guides';
}
if ($serviceBlogIntro === '') {
    $serviceBlogIntro = 'Helpful articles from the Rest Easy team related to ' . $serviceBlogCategoryName . '.';
}
?>
        <!-- service category blog section -->
        <section class="home-blog" id="blog">
            <div class="container">
                <div class="sec-title text-center">
                    <div class="sub-title">
                        <div class="text">
                            <span>BLOG</span>
                        </div>
                    </div>
                    <h2><?php echo blog_e($serviceBlogTitle); ?></h2>
                    <p class="home-blog__intro"><?php echo blog_e($serviceBlogIntro); ?></p>
                </div>

                <div class="blog-grid home-blog__grid">
                    <?php foreach ($serviceBlogPosts as $post): ?>
                        <article class="blog-card">
                            <?php if (!empty($post['featured_image'])): ?>
                                <a class="blog-card__image" href="blog/<?php echo blog_e($post['slug']); ?>">
                                    <img
                                        src="uploads/blog/<?php echo blog_e($post['featured_image']); ?>"
                                        <?php if (!empty($post['image_width'])): ?>width="<?php echo (int) $post['image_width']; ?>"<?php endif; ?>
                                        <?php if (!empty($post['image_height'])): ?>height="<?php echo (int) $post['image_height']; ?>"<?php endif; ?>
                                        alt="<?php echo blog_e($post['title']); ?>"
                                        loading="lazy"
                                        decoding="async">
                                </a>
                            <?php endif; ?>
                            <div class="blog-card__body">
                                <div class="blog-card__meta">
                                    <?php echo blog_e(!empty($post['category_name']) ? $post['category_name'] : $serviceBlogCategoryName); ?>
                                    <?php if (!empty($post['published_at'])): ?>
                                        · <?php echo blog_e(date('j M Y', strtotime($post['published_at']))); ?>
                                    <?php endif; ?>
                                </div>
                                <h2>
                                    <a href="blog/<?php echo blog_e($post['slug']); ?>">
                                        <?php echo blog_e($post['title']); ?>
                                    </a>
                                </h2>
                                <?php if (!empty($post['excerpt'])): ?>
                                    <p><?php echo blog_e($post['excerpt']); ?></p>
                                <?php endif; ?>
                                <a class="blog-card__link" href="blog/<?php echo blog_e($post['slug']); ?>">View post</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="home-blog__cta">
                    <a class="thm-btn" href="blog">View all posts <span class="icon-right"></span></a>
                </div>
            </div>
        </section>
        <!-- service category blog section end -->
