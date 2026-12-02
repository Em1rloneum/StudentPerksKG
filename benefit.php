<?php
declare(strict_types=1);

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/profile.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$statement = $pdo->prepare(
    'SELECT b.*, c.name AS category_name
     FROM benefits b
     JOIN categories c ON c.id = b.category_id
     WHERE b.slug = :slug
     LIMIT 1'
);
$statement->execute([':slug' => $slug]);
$benefit = $statement->fetch();

if (!$benefit) {
    http_response_code(404);
    $pageTitle = 'Benefit not found — StudentPerks KG';
    require __DIR__ . '/includes/header.php';
    ?>
    <main id="main-content">
        <section class="empty-state page-empty">
            <div class="container">
                <h1>Benefit not found</h1>
                <p>This opportunity may have been removed or the link may be incorrect.</p>
                <a class="button button-dark" href="benefits.php">Back to benefits</a>
            </div>
        </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $benefit['title'] . ' — StudentPerks KG';
$activePage = 'discover';
$saveMessage = '';
$reviewErrors = [];
$reviewOld = null;
$reviewMessage = isset($_GET['reviewed']) ? 'Thanks! Your review is posted.' : (isset($_GET['review_deleted']) ? 'The review was deleted.' : '');
if (isset($_GET['reported'])) {
    $saveMessage = 'Thanks. Your report has been sent to the StudentPerks team.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $saveMessage = 'Your form session expired. Please try again.';
    } else {
        $saveAction = $_POST['save_action'] ?? '';
        $reviewAction = $_POST['review_action'] ?? '';
        if ($reviewAction === 'save') {
            $experience = (string) ($_POST['experience'] ?? '');
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            $comment = trim((string) ($_POST['comment'] ?? ''));
            $reviewOld = ['experience' => $experience, 'rating' => $rating ?: null, 'comment' => $comment];
            if (!in_array($experience, ['taken', 'planning'], true)) {
                $reviewErrors[] = 'Tell us whether you used this opportunity or are planning to.';
            }
            if ($experience === 'taken' && $rating === false) {
                $reviewErrors[] = 'Choose a star rating from 1 to 5.';
            }
            if (mb_strlen($comment) < 3 || mb_strlen($comment) > 1000) {
                $reviewErrors[] = 'Write a comment between 3 and 1000 characters.';
            }
            if ($reviewErrors === []) {
                $saveReview = $pdo->prepare(
                    'INSERT INTO benefit_reviews (user_id, benefit_id, experience, rating, comment)
                     VALUES (:user_id, :benefit_id, :experience, :rating, :comment)
                     ON DUPLICATE KEY UPDATE experience = VALUES(experience), rating = VALUES(rating), comment = VALUES(comment)'
                );
                $saveReview->execute([
                    ':user_id' => current_user()['id'],
                    ':benefit_id' => $benefit['id'],
                    ':experience' => $experience,
                    ':rating' => $experience === 'taken' ? $rating : null,
                    ':comment' => $comment,
                ]);
                header('Location: benefit.php?slug=' . urlencode($benefit['slug']) . '&reviewed=1#reviews');
                exit;
            }
        } elseif ($reviewAction === 'delete') {
            $reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
            $isAdmin = (current_user()['role'] ?? '') === 'admin';
            $deleteReview = $pdo->prepare(
                'DELETE FROM benefit_reviews WHERE id = :id AND benefit_id = :benefit_id' . ($isAdmin ? '' : ' AND user_id = :user_id')
            );
            $deleteParameters = [':id' => $reviewId ?: 0, ':benefit_id' => $benefit['id']];
            if (!$isAdmin) {
                $deleteParameters[':user_id'] = current_user()['id'];
            }
            $deleteReview->execute($deleteParameters);
            header('Location: benefit.php?slug=' . urlencode($benefit['slug']) . '&review_deleted=1#reviews');
            exit;
        } elseif ($saveAction === 'save') {
            $save = $pdo->prepare('INSERT IGNORE INTO saved_benefits (user_id, benefit_id) VALUES (:user_id, :benefit_id)');
            $save->execute([':user_id' => current_user()['id'], ':benefit_id' => $benefit['id']]);
            $saveMessage = 'Benefit saved to your collection.';
        } elseif ($saveAction === 'remove') {
            $remove = $pdo->prepare('DELETE FROM saved_benefits WHERE user_id = :user_id AND benefit_id = :benefit_id');
            $remove->execute([':user_id' => current_user()['id'], ':benefit_id' => $benefit['id']]);
            $saveMessage = 'Benefit removed from your collection.';
        } elseif ($saveAction === 'register') {
            $startedOn = (string) ($_POST['started_on'] ?? '');
            $endsOn = trim((string) ($_POST['ends_on'] ?? ''));
            $validStart = DateTime::createFromFormat('Y-m-d', $startedOn);
            $validEnd = $endsOn === '' ? true : DateTime::createFromFormat('Y-m-d', $endsOn);
            if (!$validStart || ($endsOn !== '' && (!$validEnd || $endsOn < $startedOn))) {
                $saveMessage = 'Enter valid dates. The end date must be on or after the start date.';
            } else {
                $register = $pdo->prepare('INSERT INTO user_registrations (user_id, benefit_id, started_on, ends_on) VALUES (:user_id, :benefit_id, :started_on, :ends_on) ON DUPLICATE KEY UPDATE started_on = VALUES(started_on), ends_on = VALUES(ends_on), reminder_sent_at = NULL');
                $register->execute([':user_id' => current_user()['id'], ':benefit_id' => $benefit['id'], ':started_on' => $startedOn, ':ends_on' => $endsOn !== '' ? $endsOn : null]);
                $saveMessage = 'Added to your schedule.';
            }
        }
    }
}
$statusLabels = [
    'confirmed' => ['Confirmed in Kyrgyzstan', 'availability-confirmed'],
    'needs_verification' => ['Needs verification', 'availability-review'],
    'not_available' => ['Not currently available', 'availability-unavailable'],
];
$availability = $statusLabels[$benefit['kyrgyzstan_status']] ?? $statusLabels['needs_verification'];
$isSaved = false;
$registration = false;
if (is_logged_in()) {
    $savedCheck = $pdo->prepare('SELECT 1 FROM saved_benefits WHERE user_id = :user_id AND benefit_id = :benefit_id');
    $savedCheck->execute([':user_id' => current_user()['id'], ':benefit_id' => $benefit['id']]);
    $isSaved = (bool) $savedCheck->fetchColumn();
    $registrationCheck = $pdo->prepare('SELECT started_on, ends_on FROM user_registrations WHERE user_id = :user_id AND benefit_id = :benefit_id');
    $registrationCheck->execute([':user_id' => current_user()['id'], ':benefit_id' => $benefit['id']]);
    $registration = $registrationCheck->fetch();
}

$reviewStatement = $pdo->prepare(
    'SELECT r.*, u.name AS author_name, p.university AS author_university
     FROM benefit_reviews r
     JOIN users u ON u.id = r.user_id
     LEFT JOIN user_profiles p ON p.user_id = r.user_id
     WHERE r.benefit_id = :benefit_id
     ORDER BY r.created_at DESC'
);
$reviewStatement->execute([':benefit_id' => $benefit['id']]);
$reviews = $reviewStatement->fetchAll();

$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$ratingTotal = 0;
$takenCount = 0;
$planningCount = 0;
$myReview = null;
foreach ($reviews as $review) {
    if ($review['rating'] !== null) {
        $ratingCounts[(int) $review['rating']]++;
        $ratingTotal += (int) $review['rating'];
    }
    $review['experience'] === 'taken' ? $takenCount++ : $planningCount++;
    if (is_logged_in() && (int) $review['user_id'] === (int) current_user()['id']) {
        $myReview = $review;
    }
}
$ratingCount = array_sum($ratingCounts);
$averageRating = $ratingCount > 0 ? $ratingTotal / $ratingCount : null;
$reviewForm = $reviewOld ?? [
    'experience' => $myReview['experience'] ?? 'taken',
    'rating' => isset($myReview['rating']) ? (int) $myReview['rating'] : null,
    'comment' => $myReview['comment'] ?? '',
];

require __DIR__ . '/includes/header.php';
?>
<main id="main-content">
    <section class="detail-section">
        <div class="container">
            <a class="back-link" href="benefits.php">← Back to all benefits</a>
            <div class="detail-layout">
                <article class="detail-card">
                    <div class="detail-card-top">
                        <span class="tool-icon tool-blue"><?= htmlspecialchars(strtoupper(substr($benefit['provider'], 0, 2)), ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="save-action <?= $isSaved ? 'is-saved' : '' ?>">
                            <span class="save-label">Save</span>
                            <?php if (is_logged_in()): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="save_action" value="<?= $isSaved ? 'remove' : 'save' ?>">
                                    <button class="save-button <?= $isSaved ? 'is-saved' : '' ?>" type="submit" aria-label="<?= $isSaved ? 'Remove this benefit from saved benefits' : 'Save this benefit' ?>"><?= $isSaved ? '♥' : '♡' ?></button>
                                </form>
                            <?php else: ?>
                                <a class="save-button" href="login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'benefit.php') ?>" aria-label="Sign in to save this benefit">♡</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <p class="card-provider"><?= htmlspecialchars($benefit['provider'], ENT_QUOTES, 'UTF-8') ?></p>
                    <h1><?= htmlspecialchars($benefit['title'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="detail-tags"><span class="tag tag-green"><?= htmlspecialchars(ucfirst($benefit['benefit_type']), ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($benefit['category_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <a class="detail-rating" href="#reviews"><?= render_stars($averageRating) ?><span><?= $averageRating !== null ? number_format($averageRating, 1) . ' · ' . $ratingCount . ' rating' . ($ratingCount === 1 ? '' : 's') : 'No ratings yet' ?><?= count($reviews) > 0 ? ' · ' . count($reviews) . ' comment' . (count($reviews) === 1 ? '' : 's') : '' ?></span></a>
                    <p class="detail-description"><?= htmlspecialchars($benefit['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    <a class="button button-dark detail-claim" href="<?= htmlspecialchars($benefit['official_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Visit official website <span>↗</span></a>
                    <?php if (is_logged_in()): ?><form method="post" class="registration-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="save_action" value="register"><h2><?= $registration ? 'Update your schedule entry' : 'Add to your schedule' ?></h2><label>Start / registration date<input type="date" name="started_on" value="<?= htmlspecialchars($registration['started_on'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required></label><label>End / expiry date<input type="date" name="ends_on" value="<?= htmlspecialchars($registration['ends_on'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label><button class="button button-dark" type="submit">Save dates</button></form><?php else: ?><p><a href="login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'benefit.php') ?>">Sign in</a> to add this opportunity to your schedule.</p><?php endif; ?>
                </article>
                <aside class="detail-aside">
                    <div class="verification-panel"><?php if ($saveMessage !== ''): ?><div class="notice" role="status"><?= htmlspecialchars($saveMessage, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><span class="section-kicker">AVAILABILITY IN KG</span><div class="availability <?= htmlspecialchars($availability[1], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($availability[0], ENT_QUOTES, 'UTF-8') ?></div><p>We do not assume an offer is available in Kyrgyzstan until its regional terms have been checked.</p></div>
                    <div class="detail-info"><h2>Eligibility</h2><p><?= nl2br(htmlspecialchars($benefit['eligibility_requirements'], ENT_QUOTES, 'UTF-8')) ?></p><h2>Student verification</h2><p><?= nl2br(htmlspecialchars($benefit['verification_requirements'], ENT_QUOTES, 'UTF-8')) ?></p><h2>How to claim</h2><p><?= nl2br(htmlspecialchars($benefit['claiming_instructions'], ENT_QUOTES, 'UTF-8')) ?></p></div>
                    <div class="report-panel"><strong>Something looks outdated?</strong><p>Help us keep this directory accurate by reporting an issue.</p><a href="report.php?slug=<?= urlencode($benefit['slug']) ?>">Report an issue</a></div>
                </aside>
            </div>

            <section class="reviews-section" id="reviews" aria-labelledby="reviews-title">
                <div class="reviews-heading">
                    <div>
                        <span class="section-kicker">STUDENT REVIEWS</span>
                        <h2 id="reviews-title">What students say</h2>
                    </div>
                    <p><?= $takenCount ?> used it · <?= $planningCount ?> planning to</p>
                </div>

                <?php if ($reviewMessage !== ''): ?><div class="notice" role="status"><?= e($reviewMessage) ?></div><?php endif; ?>

                <div class="reviews-layout">
                    <div class="reviews-side">
                        <div class="rating-summary">
                            <div class="rating-average">
                                <strong><?= $averageRating !== null ? number_format($averageRating, 1) : '–' ?></strong>
                                <?= render_stars($averageRating, 'stars-large') ?>
                                <span><?= $ratingCount ?> rating<?= $ratingCount === 1 ? '' : 's' ?></span>
                            </div>
                            <ul class="rating-bars">
                                <?php foreach ($ratingCounts as $stars => $count): ?>
                                    <li><span><?= $stars ?> ★</span><span class="rating-bar"><span style="width: <?= $ratingCount > 0 ? round($count / $ratingCount * 100) : 0 ?>%"></span></span><span><?= $count ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <?php if (is_logged_in()): ?>
                            <form method="post" action="benefit.php?slug=<?= urlencode($benefit['slug']) ?>#reviews" class="review-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="review_action" value="save">
                                <h3><?= $myReview ? 'Edit your review' : 'Share your experience' ?></h3>
                                <?php if ($reviewErrors !== []): ?><div class="form-errors" role="alert"><?php foreach ($reviewErrors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
                                <fieldset class="experience-toggle">
                                    <legend class="sr-only">Your experience</legend>
                                    <label><input type="radio" name="experience" value="taken" <?= $reviewForm['experience'] === 'taken' ? 'checked' : '' ?>><span>I used it</span></label>
                                    <label><input type="radio" name="experience" value="planning" <?= $reviewForm['experience'] === 'planning' ? 'checked' : '' ?>><span>I’m planning to</span></label>
                                </fieldset>
                                <fieldset class="rating-input">
                                    <legend>Your rating</legend>
                                    <div class="rating-input-stars">
                                        <?php for ($star = 5; $star >= 1; $star--): ?>
                                            <input type="radio" id="rating-<?= $star ?>" name="rating" value="<?= $star ?>" <?= $reviewForm['rating'] === $star ? 'checked' : '' ?>>
                                            <label for="rating-<?= $star ?>" title="<?= $star ?> star<?= $star === 1 ? '' : 's' ?>"><span class="sr-only"><?= $star ?> star<?= $star === 1 ? '' : 's' ?></span>★</label>
                                        <?php endfor; ?>
                                    </div>
                                </fieldset>
                                <label class="review-comment-label">Comment
                                    <textarea name="comment" rows="4" maxlength="1000" minlength="3" required placeholder="How did it go? Any tips for claiming it in Kyrgyzstan, or questions for students who used it?"><?= e($reviewForm['comment']) ?></textarea>
                                </label>
                                <button class="button button-dark" type="submit"><?= $myReview ? 'Update review' : 'Post review' ?></button>
                            </form>
                        <?php else: ?>
                            <div class="review-login"><p><a href="login.php?redirect=<?= urlencode($_SERVER['REQUEST_URI'] ?? 'benefit.php') ?>">Sign in</a> to rate this opportunity and leave a comment.</p></div>
                        <?php endif; ?>
                    </div>

                    <div class="review-list">
                        <?php if ($reviews === []): ?>
                            <div class="empty-state review-empty"><h3>No reviews yet</h3><p>Be the first to tell other students how it went.</p></div>
                        <?php else: ?>
                            <?php foreach ($reviews as $review): ?>
                                <article class="review-card">
                                    <header class="review-card-header">
                                        <span class="profile-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($review['author_name'], 0, 1))) ?></span>
                                        <div class="review-author">
                                            <strong><?= e($review['author_name']) ?><?php if ($myReview && (int) $review['id'] === (int) $myReview['id']): ?> <small>(you)</small><?php endif; ?></strong>
                                            <span><?= $review['author_university'] ? e($review['author_university']) . ' · ' : '' ?><time datetime="<?= e(date('Y-m-d', strtotime($review['created_at']))) ?>"><?= e(date('M j, Y', strtotime($review['created_at']))) ?></time></span>
                                        </div>
                                        <span class="tag <?= $review['experience'] === 'taken' ? 'tag-green' : 'tag-yellow' ?>"><?= $review['experience'] === 'taken' ? 'Used it' : 'Planning to' ?></span>
                                    </header>
                                    <?php if ($review['rating'] !== null): ?><?= render_stars((float) $review['rating']) ?><?php endif; ?>
                                    <p class="review-comment"><?= nl2br(e($review['comment'])) ?></p>
                                    <?php if (is_logged_in() && ((int) $review['user_id'] === (int) current_user()['id'] || (current_user()['role'] ?? '') === 'admin')): ?>
                                        <form method="post" action="benefit.php?slug=<?= urlencode($benefit['slug']) ?>" class="review-delete" onsubmit="return confirm('Delete this review?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="review_action" value="delete">
                                            <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                            <button type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
