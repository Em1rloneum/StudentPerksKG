<?php
declare(strict_types=1);

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/profile.php';
require_login();

$pageTitle = 'My recommendations — StudentPerks KG';
$activePage = 'recommendations';
$user = current_user();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$profile = get_user_profile($pdo, (int) $user['id']);
$recommendations = $profile ? recommend_benefits($pdo, $profile, (int) $user['id']) : [];

$interestNames = [];
if ($profile && $profile['interests'] !== []) {
    $placeholders = implode(',', array_fill(0, count($profile['interests']), '?'));
    $names = $pdo->prepare("SELECT name FROM categories WHERE id IN ($placeholders) ORDER BY name");
    $names->execute($profile['interests']);
    $interestNames = $names->fetchAll(PDO::FETCH_COLUMN);
}

require __DIR__ . '/includes/header.php';
?>
<main id="main-content">
    <section class="page-intro">
        <div class="container">
            <span class="section-kicker">PICKED FOR YOU</span>
            <h1>My <em>recommendations.</em></h1>
            <p>Opportunities matched to your studies, interests and what students like you are saving.</p>
        </div>
    </section>
    <section class="directory-section">
        <div class="container">
            <?php if ($flash !== ''): ?><div class="notice" role="status"><?= e($flash) ?></div><?php endif; ?>

            <?php if ($profile === null): ?>
                <div class="empty-state">
                    <h2>Tell us about yourself first</h2>
                    <p>Answer four quick questions — your university, year, field and interests — and we’ll pick perks for you.</p>
                    <button class="button button-dark" type="button" data-open-onboarding>Set up my profile</button>
                </div>
            <?php else: ?>
                <div class="profile-summary">
                    <div class="profile-summary-main">
                        <span class="profile-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></span>
                        <div>
                            <strong><?= e($user['name']) ?></strong>
                            <span><?= e($profile['university']) ?> · <?= e(STUDY_YEARS[$profile['study_year']] ?? '') ?> · <?= e(FIELDS_OF_STUDY[$profile['field_of_study']]['label'] ?? '') ?></span>
                        </div>
                    </div>
                    <div class="profile-summary-tags">
                        <?php foreach ($interestNames as $name): ?><span class="tag tag-green"><?= e($name) ?></span><?php endforeach; ?>
                        <?php foreach ($profile['preferred_types'] as $type): ?><span class="tag tag-yellow"><?= e(BENEFIT_TYPE_LABELS[$type] ?? $type) ?></span><?php endforeach; ?>
                    </div>
                    <button class="button button-small button-ghost" type="button" data-open-onboarding>Edit preferences</button>
                </div>

                <?php if ($recommendations === []): ?>
                    <div class="empty-state"><h2>No matches yet</h2><p>Try choosing more interests, or browse the whole directory.</p><a class="button button-dark" href="benefits.php">Discover benefits</a></div>
                <?php else: ?>
                    <p class="results-count"><?= count($recommendations) ?> opportunit<?= count($recommendations) === 1 ? 'y' : 'ies' ?> picked for you, best matches first</p>
                    <div class="benefit-grid directory-grid benefits-grid">
                        <?php foreach ($recommendations as $benefit): ?>
                            <article class="benefit-card recommendation-card">
                                <div class="card-topline">
                                    <span class="tool-icon tool-blue"><?= e(strtoupper(substr($benefit['provider'], 0, 2))) ?></span>
                                    <?php if ($benefit['is_saved']): ?><span class="save-button is-saved" aria-label="Saved">♥</span><?php endif; ?>
                                </div>
                                <p class="card-provider"><?= e($benefit['provider']) ?></p>
                                <h3><a href="benefit.php?slug=<?= urlencode($benefit['slug']) ?>"><?= e($benefit['title']) ?></a></h3>
                                <div class="card-rating"><?= render_stars($benefit['avg_rating'] !== null ? (float) $benefit['avg_rating'] : null) ?><span><?= (int) $benefit['rating_count'] > 0 ? number_format((float) $benefit['avg_rating'], 1) . ' (' . (int) $benefit['rating_count'] . ')' : 'No ratings yet' ?></span></div>
                                <ul class="match-reasons">
                                    <?php foreach (array_slice($benefit['reasons'], 0, 3) as $reason): ?><li><?= e($reason) ?></li><?php endforeach; ?>
                                </ul>
                                <div class="card-meta"><span class="tag tag-green"><?= e(ucfirst($benefit['benefit_type'])) ?></span><span><?= e($benefit['category_name']) ?></span></div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
