<?php
$pageTitle = 'StudentPerks KG — Student benefits, all in one place';
$activePage = 'home';
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/profile.php';

/** Picks a stable pastel icon colour for a provider name. */
function provider_tone(string $provider): string
{
    $tones = ['tool-blue', 'tool-sun', 'tool-green', 'tool-pink', 'tool-cream', 'tool-violet'];

    return $tones[crc32($provider) % count($tones)];
}

function provider_initials(string $provider): string
{
    return strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $provider) ?: $provider, 0, 2));
}

$ratingJoin = 'LEFT JOIN (SELECT benefit_id, AVG(rating) AS avg_rating, COUNT(rating) AS rating_count FROM benefit_reviews GROUP BY benefit_id) r ON r.benefit_id = b.id';

// "Popular right now": ranked by saves, reviews, ratings and the featured flag.
$popularBenefits = $pdo->query(
    "SELECT b.*, c.name AS category_name, r.avg_rating, COALESCE(r.rating_count, 0) AS rating_count,
            COALESCE(s.save_count, 0) AS save_count
     FROM benefits b
     JOIN categories c ON c.id = b.category_id
     $ratingJoin
     LEFT JOIN (SELECT benefit_id, COUNT(*) AS save_count FROM saved_benefits GROUP BY benefit_id) s ON s.benefit_id = b.id
     WHERE b.kyrgyzstan_status <> 'not_available'
       AND (b.expiration_date IS NULL OR b.expiration_date >= CURDATE())
     ORDER BY (COALESCE(s.save_count, 0) * 3 + COALESCE(r.rating_count, 0) * 2 + COALESCE(r.avg_rating, 0) + b.featured * 4) DESC,
              b.updated_at DESC
     LIMIT 12"
)->fetchAll();

$heroCards = $pdo->query(
    "SELECT b.title, b.slug, b.provider, b.benefit_type, c.name AS category_name
     FROM benefits b JOIN categories c ON c.id = b.category_id
     WHERE b.featured = 1 ORDER BY b.updated_at DESC, b.id LIMIT 3"
)->fetchAll();

$categories = $pdo->query(
    'SELECT c.name, c.slug, c.description, COUNT(b.id) AS benefit_count
     FROM categories c LEFT JOIN benefits b ON b.category_id = c.id
     GROUP BY c.id ORDER BY benefit_count DESC, c.name'
)->fetchAll();

$recentBenefits = $pdo->query(
    'SELECT b.*, c.name AS category_name
     FROM benefits b JOIN categories c ON c.id = b.category_id
     ORDER BY b.created_at DESC, b.id DESC LIMIT 5'
)->fetchAll();

$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(benefit_type = 'free') AS free_count,
            SUM(benefit_type = 'event') AS event_count,
            (SELECT COUNT(*) FROM categories) AS category_count,
            (SELECT COUNT(DISTINCT provider) FROM benefits) AS provider_count
     FROM benefits"
)->fetch();
$providers = $pdo->query('SELECT DISTINCT provider FROM benefits ORDER BY provider')->fetchAll(PDO::FETCH_COLUMN);

$categoryIcons = [
    'software' => '</>', 'productivity' => '⚡', 'design' => '✎', 'courses' => '▶',
    'entertainment' => '♫', 'discounts' => '%', 'programs' => '★',
];
$rotatorWords = ['software.', 'courses.', 'scholarships.', 'hackathons.', 'cloud credits.'];

require __DIR__ . '/includes/header.php';
?>
<main id="main-content" class="home">
    <section class="hero hero-v2">
        <div class="hero-bg" aria-hidden="true">
            <span class="blob blob-mint"></span>
            <span class="blob blob-sun"></span>
            <span class="blob blob-sky"></span>
            <span class="hero-grid-pattern"></span>
        </div>
        <div class="container hero-grid">
            <div class="hero-content">
                <div class="eyebrow eyebrow-pill"><span class="eyebrow-dot pulse"></span> Built for students in Kyrgyzstan</div>
                <h1>
                    Free <span class="word-rotator" data-words="<?= e(json_encode($rotatorWords)) ?>"><span class="word-rotator-text"><?= e($rotatorWords[0]) ?></span></span><br>
                    <em>Less searching.</em>
                </h1>
                <p class="hero-lead">Free software, student discounts, courses, scholarships and events — collected in one place and checked for students in Kyrgyzstan.</p>
                <form class="hero-search" action="benefits.php" method="get" role="search">
                    <label class="sr-only" for="hero-search-input">Search student benefits</label>
                    <span class="search-icon" aria-hidden="true"></span>
                    <input id="hero-search-input" type="search" name="q" placeholder="Try “Figma”, “cloud”, “scholarship”…" autocomplete="off">
                    <button class="button button-dark" type="submit">Search</button>
                </form>
                <div class="quick-chips" aria-label="Popular searches">
                    <a class="quick-chip" href="benefits.php?type=free">Free stuff</a>
                    <a class="quick-chip" href="benefits.php?category=courses">Courses</a>
                    <a class="quick-chip" href="benefits.php?type=event">Events</a>
                    <a class="quick-chip" href="benefits.php?category=programs">Scholarships</a>
                    <a class="quick-chip" href="benefits.php?category=design">Design tools</a>
                </div>
            </div>

            <div class="hero-visual hero-deck-wrap" aria-label="Featured opportunities">
                <span class="deck-ring ring-one" aria-hidden="true"></span>
                <span class="deck-ring ring-two" aria-hidden="true"></span>
                <div class="hero-deck">
                    <?php foreach ($heroCards as $i => $card): ?>
                        <a class="deck-card" data-pos="<?= $i ?>" href="benefit.php?slug=<?= urlencode($card['slug']) ?>" <?= $i > 0 ? 'tabindex="-1"' : '' ?>>
                            <span class="visual-card-top"><span class="mini-label">TRENDING NOW</span><span class="spark">✦</span></span>
                            <span class="visual-tool-icon <?= provider_tone($card['provider']) ?>"><?= e(provider_initials($card['provider'])) ?></span>
                            <strong class="deck-title"><?= e($card['title']) ?></strong>
                            <span class="deck-sub"><?= e($card['provider']) ?> · <?= e($card['category_name']) ?></span>
                            <span class="visual-card-footer"><span class="status-pill"><?= e(ucfirst($card['benefit_type'])) ?></span><span class="arrow-circle">↗</span></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="floating-card floating-card-top float-a"><span class="floating-icon">✦</span><div><strong><?= (int) $stats['total'] ?>+</strong><small>opportunities</small></div></div>
                <div class="floating-card floating-card-bottom float-b"><span class="floating-check">✓</span><div><strong><?= (int) $stats['free_count'] ?> free</strong><small>no payment needed</small></div></div>
            </div>
        </div>

        <div class="container">
            <dl class="hero-stats">
                <div><dt>Opportunities</dt><dd data-count-to="<?= (int) $stats['total'] ?>"><?= (int) $stats['total'] ?></dd></div>
                <div><dt>Completely free</dt><dd data-count-to="<?= (int) $stats['free_count'] ?>"><?= (int) $stats['free_count'] ?></dd></div>
                <div><dt>Events &amp; contests</dt><dd data-count-to="<?= (int) $stats['event_count'] ?>"><?= (int) $stats['event_count'] ?></dd></div>
                <div><dt>Providers</dt><dd data-count-to="<?= (int) $stats['provider_count'] ?>"><?= (int) $stats['provider_count'] ?></dd></div>
            </dl>
        </div>
    </section>

    <div class="provider-ticker" aria-label="Providers on StudentPerks KG">
        <div class="marquee" style="--marquee-duration: <?= max(30, count($providers) * 3) ?>s">
            <?php for ($copy = 0; $copy < 2; $copy++): ?>
                <ul class="marquee-track" <?= $copy ? 'aria-hidden="true"' : '' ?>>
                    <?php foreach ($providers as $provider): ?><li><?= e($provider) ?></li><?php endforeach; ?>
                </ul>
            <?php endfor; ?>
        </div>
    </div>

    <section class="section popular-section">
        <div class="container">
            <div class="section-heading reveal">
                <div><span class="section-kicker"><span class="live-dot"></span> LIVE RANKING</span><h2>Popular right now</h2><p class="section-sub">Ranked by what students save, rate and review this week.</p></div>
                <a class="text-link" href="benefits.php">View all benefits <span>→</span></a>
            </div>
        </div>
        <div class="carousel" aria-label="Popular opportunities">
            <div class="marquee marquee-cards" style="--marquee-duration: <?= max(40, count($popularBenefits) * 6) ?>s">
                <?php for ($copy = 0; $copy < 2; $copy++): ?>
                    <ul class="marquee-track" <?= $copy ? 'aria-hidden="true"' : '' ?>>
                        <?php foreach ($popularBenefits as $rank => $benefit): ?>
                            <li>
                                <a class="pop-card" href="benefit.php?slug=<?= urlencode($benefit['slug']) ?>" <?= $copy ? 'tabindex="-1"' : '' ?>>
                                    <span class="pop-rank">#<?= $rank + 1 ?></span>
                                    <span class="pop-top">
                                        <span class="tool-icon <?= provider_tone($benefit['provider']) ?>"><?= e(provider_initials($benefit['provider'])) ?></span>
                                        <span class="tag <?= $benefit['benefit_type'] === 'discounted' ? 'tag-yellow' : 'tag-green' ?>"><?= e(ucfirst($benefit['benefit_type'])) ?></span>
                                    </span>
                                    <span class="pop-provider"><?= e($benefit['provider']) ?></span>
                                    <strong class="pop-title"><?= e($benefit['title']) ?></strong>
                                    <span class="pop-desc"><?= e($benefit['description']) ?></span>
                                    <span class="pop-footer">
                                        <span class="pop-rating"><?= render_stars($benefit['avg_rating'] !== null ? (float) $benefit['avg_rating'] : null) ?> <?= (int) $benefit['rating_count'] > 0 ? number_format((float) $benefit['avg_rating'], 1) : 'New' ?></span>
                                        <?php if ((int) $benefit['save_count'] > 0): ?><span class="pop-saves" title="Saved by <?= (int) $benefit['save_count'] ?> student(s)">♥ <?= (int) $benefit['save_count'] ?></span><?php else: ?><span class="pop-category"><?= e($benefit['category_name']) ?></span><?php endif; ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <section class="section categories-section">
        <div class="container">
            <div class="section-heading compact-heading reveal"><div><span class="section-kicker">FIND YOUR THING</span><h2>Browse by category</h2></div></div>
            <div class="category-grid">
                <?php foreach ($categories as $i => $category): ?>
                    <a class="category-card cat-<?= e($category['slug']) ?> reveal" style="--reveal-delay: <?= $i * 60 ?>ms" href="benefits.php?category=<?= urlencode($category['slug']) ?>">
                        <span class="category-icon"><?= e($categoryIcons[$category['slug']] ?? '✦') ?></span>
                        <span class="category-name"><?= e($category['name']) ?></span>
                        <span class="category-desc"><?= e($category['description']) ?></span>
                        <span class="category-count"><?= (int) $category['benefit_count'] ?> <?= (int) $category['benefit_count'] === 1 ? 'opportunity' : 'opportunities' ?></span>
                        <span class="category-arrow">↗</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section steps-section">
        <div class="container">
            <div class="section-heading compact-heading reveal"><div><span class="section-kicker">HOW IT WORKS</span><h2>Your perks, sorted in three steps</h2></div></div>
            <ol class="steps">
                <li class="step reveal" style="--reveal-delay: 0ms"><span class="step-num">01</span><h3>Create a free account</h3><p>Tell us your university, year and what you study — it takes 30 seconds.</p></li>
                <li class="step reveal" style="--reveal-delay: 90ms"><span class="step-num">02</span><h3>Get picks made for you</h3><p>Your <strong>For you</strong> page recommends perks based on your field and interests.</p></li>
                <li class="step reveal" style="--reveal-delay: 180ms"><span class="step-num">03</span><h3>Never miss a deadline</h3><p>Save offers, plan them in your calendar, get email reminders and read reviews from other students.</p></li>
            </ol>
        </div>
    </section>

    <section class="section recent-section">
        <div class="container">
            <div class="section-heading reveal"><div><span class="section-kicker">JUST ADDED</span><h2>Fresh opportunities</h2></div><a class="text-link" href="benefits.php?sort=newest">See what's new <span>→</span></a></div>
            <div class="recent-list">
                <?php foreach ($recentBenefits as $i => $benefit): ?>
                    <a class="recent-item reveal" style="--reveal-delay: <?= $i * 50 ?>ms" href="benefit.php?slug=<?= urlencode($benefit['slug']) ?>">
                        <span class="tool-icon <?= provider_tone($benefit['provider']) ?>"><?= e(provider_initials($benefit['provider'])) ?></span>
                        <span class="recent-main"><strong><?= e($benefit['title']) ?></strong><small><?= e($benefit['provider']) ?></small></span>
                        <span class="recent-category"><?= e($benefit['category_name']) ?></span>
                        <span class="tag <?= $benefit['benefit_type'] === 'discounted' ? 'tag-yellow' : 'tag-green' ?>"><?= e(ucfirst($benefit['benefit_type'])) ?></span>
                        <span class="recent-arrow">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cta-section cta-v2">
        <span class="cta-glow" aria-hidden="true"></span>
        <div class="container cta-inner reveal">
            <div><span class="section-kicker">STAY IN THE LOOP</span><h2>Don’t miss out on<br><em>your next perk.</em></h2></div>
            <div class="cta-action">
                <?php if (is_logged_in()): ?>
                    <p>See the opportunities we picked for your studies and interests.</p>
                    <a class="button button-light" href="recommendations.php">Open my recommendations <span>→</span></a>
                <?php else: ?>
                    <p>Join students who are getting more from their education — it’s free.</p>
                    <a class="button button-light" href="register.php">Create a free account <span>→</span></a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
