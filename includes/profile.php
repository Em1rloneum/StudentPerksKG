<?php
declare(strict_types=1);

/**
 * Student profile options, the recommendation engine, and star-rating helpers.
 */

const STUDY_YEARS = [
    '1' => '1st year',
    '2' => '2nd year',
    '3' => '3rd year',
    '4' => '4th year',
    '5' => '5th year or later',
    'masters' => "Master's",
    'phd' => 'PhD',
];

const BENEFIT_TYPE_LABELS = [
    'free' => 'Free tools & software',
    'discounted' => 'Discounts',
    'premium' => 'Premium subscriptions',
    'trial' => 'Free trials',
    'event' => 'Events & meetups',
];

/**
 * Each field of study: label, the category slugs it usually needs,
 * and keywords that make a benefit relevant even outside those categories.
 */
const FIELDS_OF_STUDY = [
    'software' => ['label' => 'Software engineering / CS', 'categories' => ['software', 'courses', 'productivity'], 'keywords' => ['developer', 'code', 'coding', 'programming', 'github', 'ide', 'cloud', 'hosting', 'jetbrains']],
    'data' => ['label' => 'Data science & AI', 'categories' => ['software', 'courses', 'productivity'], 'keywords' => ['data', 'ai', 'machine learning', 'python', 'analytics', 'cloud']],
    'design' => ['label' => 'Design & media', 'categories' => ['design', 'productivity'], 'keywords' => ['design', 'figma', 'adobe', 'video', 'creative', 'illustration', 'photo']],
    'business' => ['label' => 'Business & economics', 'categories' => ['productivity', 'courses', 'discounts'], 'keywords' => ['business', 'marketing', 'finance', 'excel', 'office', 'management']],
    'engineering' => ['label' => 'Engineering', 'categories' => ['software', 'courses'], 'keywords' => ['engineering', 'cad', 'autodesk', 'matlab', 'simulation']],
    'health' => ['label' => 'Medicine & health', 'categories' => ['courses', 'productivity'], 'keywords' => ['medical', 'health', 'biology', 'research']],
    'social' => ['label' => 'Law & social sciences', 'categories' => ['productivity', 'courses'], 'keywords' => ['research', 'writing', 'law', 'notes']],
    'languages' => ['label' => 'Languages & humanities', 'categories' => ['courses', 'productivity', 'entertainment'], 'keywords' => ['language', 'english', 'writing', 'reading', 'ielts', 'toefl']],
    'other' => ['label' => 'Something else', 'categories' => [], 'keywords' => []],
];

/** Universities offered as suggestions; students can still type any name. */
const KG_UNIVERSITIES = [
    'American University of Central Asia (AUCA)',
    'Kyrgyz-Russian Slavic University (KRSU)',
    'Kyrgyz National University (KNU)',
    'Kyrgyz State Technical University (KSTU)',
    'Kyrgyz-Turkish Manas University',
    'Ala-Too International University',
    'International University of Central Asia (IUCA)',
    'Bishkek State University (BSU)',
    'Kyrgyz State Medical Academy (KSMA)',
    'Osh State University',
    'University of Central Asia (UCA)',
    'International Ataturk-Alatoo University',
];

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Returns the profile with an `interests` array of category ids, or null. */
function get_user_profile(PDO $pdo, int $userId): ?array
{
    $statement = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = :id');
    $statement->execute([':id' => $userId]);
    $profile = $statement->fetch();
    if (!$profile) {
        return null;
    }
    $interests = $pdo->prepare('SELECT category_id FROM user_interests WHERE user_id = :id');
    $interests->execute([':id' => $userId]);
    $profile['interests'] = array_map('intval', $interests->fetchAll(PDO::FETCH_COLUMN));
    $profile['preferred_types'] = $profile['preferred_types'] === '' ? [] : explode(',', $profile['preferred_types']);

    return $profile;
}

/**
 * Scores every available benefit against the profile and returns the best
 * matches, each with a `score` and human-readable `reasons`.
 */
function recommend_benefits(PDO $pdo, array $profile, int $userId, int $limit = 12): array
{
    $field = FIELDS_OF_STUDY[$profile['field_of_study']] ?? FIELDS_OF_STUDY['other'];

    $statement = $pdo->prepare(
        'SELECT b.*, c.name AS category_name, c.slug AS category_slug,
                r.avg_rating, COALESCE(r.rating_count, 0) AS rating_count,
                COALESCE(peers.peer_saves, 0) AS peer_saves,
                (s.user_id IS NOT NULL) AS is_saved
         FROM benefits b
         JOIN categories c ON c.id = b.category_id
         LEFT JOIN (
             SELECT benefit_id, AVG(rating) AS avg_rating, COUNT(rating) AS rating_count
             FROM benefit_reviews GROUP BY benefit_id
         ) r ON r.benefit_id = b.id
         LEFT JOIN (
             SELECT sb.benefit_id, COUNT(*) AS peer_saves
             FROM saved_benefits sb
             JOIN user_profiles p ON p.user_id = sb.user_id
             WHERE p.field_of_study = :field AND sb.user_id <> :peer_user
             GROUP BY sb.benefit_id
         ) peers ON peers.benefit_id = b.id
         LEFT JOIN saved_benefits s ON s.benefit_id = b.id AND s.user_id = :saved_user
         WHERE b.kyrgyzstan_status <> \'not_available\'
           AND (b.expiration_date IS NULL OR b.expiration_date >= CURDATE())'
    );
    $statement->execute([':field' => $profile['field_of_study'], ':peer_user' => $userId, ':saved_user' => $userId]);

    $results = [];
    foreach ($statement->fetchAll() as $benefit) {
        $score = 0;
        $reasons = [];

        if (in_array((int) $benefit['category_id'], $profile['interests'], true)) {
            $score += 4;
            $reasons[] = 'You are interested in ' . $benefit['category_name'];
        }
        if (in_array($benefit['category_slug'], $field['categories'], true)) {
            $score += 2;
            $reasons[] = 'Useful for ' . $field['label'] . ' students';
        }
        $haystack = mb_strtolower($benefit['title'] . ' ' . $benefit['provider'] . ' ' . $benefit['description']);
        foreach ($field['keywords'] as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/u', $haystack)) {
                $score += 2;
                if (!in_array('Useful for ' . $field['label'] . ' students', $reasons, true)) {
                    $reasons[] = 'Matches your field: ' . $field['label'];
                }
                break;
            }
        }
        if (in_array($benefit['benefit_type'], $profile['preferred_types'], true)) {
            $score += 2;
            $reasons[] = 'You are looking for ' . mb_strtolower(BENEFIT_TYPE_LABELS[$benefit['benefit_type']]);
        }
        if ((int) $benefit['peer_saves'] > 0) {
            $score += min(3, (int) $benefit['peer_saves']);
            $reasons[] = 'Saved by ' . (int) $benefit['peer_saves'] . ' other ' . $field['label'] . ' student' . ((int) $benefit['peer_saves'] === 1 ? '' : 's');
        }
        if ($score === 0) {
            continue;
        }
        if ($benefit['avg_rating'] !== null && (float) $benefit['avg_rating'] >= 4) {
            $score += 1;
            $reasons[] = 'Highly rated by students';
        }
        if ($benefit['kyrgyzstan_status'] === 'confirmed') {
            $score += 1;
        }

        $benefit['score'] = $score;
        $benefit['reasons'] = $reasons;
        $results[] = $benefit;
    }

    usort($results, static fn (array $a, array $b): int => [$b['score'], $b['featured'], $a['title']] <=> [$a['score'], $a['featured'], $b['title']]);

    return array_slice($results, 0, $limit);
}

/** Renders read-only stars, e.g. ★★★★☆, with an accessible label. */
function render_stars(?float $rating, string $extraClass = ''): string
{
    $rating = $rating ?? 0.0;
    $percent = max(0, min(100, $rating / 5 * 100));
    $label = $rating > 0 ? sprintf('Rated %.1f out of 5', $rating) : 'Not rated yet';

    return '<span class="stars ' . e($extraClass) . '" role="img" aria-label="' . e($label) . '">'
        . '<span class="stars-fill" style="width:' . number_format($percent, 1, '.', '') . '%">★★★★★</span>★★★★★</span>';
}
