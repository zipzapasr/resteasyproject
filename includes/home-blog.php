<?php
$homeBlogPosts = array();
try {
    require_once __DIR__ . '/blog/posts.php';
    $homeBlogPosts = blog_posts(1, 3);
} catch (Throwable $e) {
    $homeBlogPosts = array();
}

if (empty($homeBlogPosts)) {
    return;
}
?>
        <!-- home blog section -->
        <section class="home-blog" id="blog">
            <div class="container">
                <div class="sec-title text-center">
                    <div class="sub-title">
                        <div class="text">
                            <span>BLOG</span>
                        </div>
                    </div>
                    <h2>Cleaning tips and guides</h2>
                    <p class="home-blog__intro">Practical advice from the Rest Easy team for a cleaner, easier home.</p>
                </div>

                <div class="blog-grid home-blog__grid">
                    <?php foreach ($homeBlogPosts as $post): ?>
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
                                    <?php echo blog_e(!empty($post['category_name']) ? $post['category_name'] : 'Cleaning tips'); ?>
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
        <!-- home blog section end -->
