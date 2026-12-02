<?php
declare(strict_types=1);

/**
 * Handles the onboarding pop-up (includes/onboarding_modal.php):
 * saves the student's profile and interests, or remembers that they skipped it.
 */
require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/profile.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: recommendations.php');
    exit;
}

$user = current_user();
$returnTo = redirect_after_login();

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $_SESSION['flash'] = 'Your form session expired. Please try again.';
    header('Location: ' . $returnTo);
    exit;
}

if (($_POST['action'] ?? '') === 'skip') {
    $_SESSION['onboarding_skipped'] = true;
    header('Location: ' . $returnTo);
    exit;
}

$university = trim((string) ($_POST['university'] ?? ''));
$studyYear = (string) ($_POST['study_year'] ?? '');
$field = (string) ($_POST['field_of_study'] ?? '');
$types = array_values(array_intersect(array_keys(BENEFIT_TYPE_LABELS), (array) ($_POST['preferred_types'] ?? [])));
$validCategoryIds = array_map('intval', $pdo->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN));
$interests = array_values(array_intersect($validCategoryIds, array_map('intval', (array) ($_POST['interests'] ?? []))));

$errors = [];
if (mb_strlen($university) < 2 || mb_strlen($university) > 150) {
    $errors[] = 'Enter your university.';
}
if (!array_key_exists($studyYear, STUDY_YEARS)) {
    $errors[] = 'Choose your year of study.';
}
if (!array_key_exists($field, FIELDS_OF_STUDY)) {
    $errors[] = 'Choose your field of study.';
}
if ($interests === []) {
    $errors[] = 'Pick at least one thing you are interested in.';
}

if ($errors !== []) {
    $_SESSION['onboarding_errors'] = $errors;
    $_SESSION['onboarding_old'] = $_POST;
    header('Location: ' . $returnTo);
    exit;
}

$pdo->beginTransaction();
try {
    $save = $pdo->prepare(
        'INSERT INTO user_profiles (user_id, university, study_year, field_of_study, preferred_types)
         VALUES (:user_id, :university, :study_year, :field, :types)
         ON DUPLICATE KEY UPDATE university = VALUES(university), study_year = VALUES(study_year),
             field_of_study = VALUES(field_of_study), preferred_types = VALUES(preferred_types)'
    );
    $save->execute([
        ':user_id' => $user['id'],
        ':university' => $university,
        ':study_year' => $studyYear,
        ':field' => $field,
        ':types' => implode(',', $types),
    ]);
    $pdo->prepare('DELETE FROM user_interests WHERE user_id = :id')->execute([':id' => $user['id']]);
    $addInterest = $pdo->prepare('INSERT INTO user_interests (user_id, category_id) VALUES (:user_id, :category_id)');
    foreach ($interests as $categoryId) {
        $addInterest->execute([':user_id' => $user['id'], ':category_id' => $categoryId]);
    }
    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

unset($_SESSION['onboarding_skipped'], $_SESSION['onboarding_errors'], $_SESSION['onboarding_old']);
$_SESSION['flash'] = 'Your preferences are saved. Here is what we picked for you.';
header('Location: recommendations.php');
exit;
