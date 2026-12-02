<?php
/**
 * Onboarding pop-up for logged-in students. Included from footer.php.
 * Opens automatically for students without a profile (unless they skipped it
 * this session) and on demand from any element with [data-open-onboarding].
 */
declare(strict_types=1);

require_once __DIR__ . '/profile.php';

$onboardingUser = current_user();
$onboardingProfile = get_user_profile($pdo, (int) $onboardingUser['id']);
$onboardingErrors = $_SESSION['onboarding_errors'] ?? [];
$onboardingOld = $_SESSION['onboarding_old'] ?? null;
unset($_SESSION['onboarding_errors'], $_SESSION['onboarding_old']);

$onboardingAutoOpen = $onboardingErrors !== []
    || ($onboardingProfile === null && empty($_SESSION['onboarding_skipped']) && ($onboardingUser['role'] ?? '') !== 'admin');

// Prefill from a failed submission first, then the saved profile.
$prefill = [
    'university' => (string) ($onboardingOld['university'] ?? $onboardingProfile['university'] ?? ''),
    'study_year' => (string) ($onboardingOld['study_year'] ?? $onboardingProfile['study_year'] ?? ''),
    'field_of_study' => (string) ($onboardingOld['field_of_study'] ?? $onboardingProfile['field_of_study'] ?? ''),
    'interests' => array_map('intval', (array) ($onboardingOld['interests'] ?? $onboardingProfile['interests'] ?? [])),
    'preferred_types' => (array) ($onboardingOld['preferred_types'] ?? $onboardingProfile['preferred_types'] ?? []),
];
$onboardingCategories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$firstName = explode(' ', trim($onboardingUser['name']))[0];
?>
<dialog class="onboarding-dialog" id="onboarding-dialog" aria-labelledby="onboarding-title" data-auto-open="<?= $onboardingAutoOpen ? '1' : '0' ?>" data-has-profile="<?= $onboardingProfile ? '1' : '0' ?>">
    <form method="post" action="onboarding.php" class="onboarding-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">

        <div class="onboarding-header">
            <div>
                <span class="section-kicker"><?= $onboardingProfile ? 'YOUR PREFERENCES' : 'WELCOME, ' . e(mb_strtoupper($firstName)) ?></span>
                <h2 id="onboarding-title"><?= $onboardingProfile ? 'Update your profile' : 'Let’s personalise your perks' ?></h2>
                <p>Tell us a little about your studies and we’ll recommend opportunities that fit you.</p>
            </div>
            <button type="submit" name="action" value="skip" class="onboarding-close" formnovalidate aria-label="Close">×</button>
        </div>

        <ol class="onboarding-progress" aria-label="Progress">
            <li class="is-active" data-step-indicator="1">About you</li>
            <li data-step-indicator="2">Your interests</li>
        </ol>

        <?php if ($onboardingErrors !== []): ?>
            <div class="form-errors" role="alert"><?php foreach ($onboardingErrors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
        <?php endif; ?>

        <div class="onboarding-step" data-step="1">
            <label class="onboarding-label">University
                <input type="text" name="university" list="kg-universities" value="<?= e($prefill['university']) ?>" placeholder="Start typing, e.g. AUCA" maxlength="150" required>
            </label>
            <datalist id="kg-universities">
                <?php foreach (KG_UNIVERSITIES as $university): ?><option value="<?= e($university) ?>"><?php endforeach; ?>
            </datalist>

            <label class="onboarding-label">Year of study
                <select name="study_year" required>
                    <option value="">Choose your year</option>
                    <?php foreach (STUDY_YEARS as $value => $label): ?>
                        <option value="<?= e((string) $value) ?>" <?= $prefill['study_year'] === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <fieldset class="chip-group">
                <legend>What do you study?</legend>
                <?php foreach (FIELDS_OF_STUDY as $value => $field): ?>
                    <label class="chip"><input type="radio" name="field_of_study" value="<?= e($value) ?>" <?= $prefill['field_of_study'] === $value ? 'checked' : '' ?> required><span><?= e($field['label']) ?></span></label>
                <?php endforeach; ?>
            </fieldset>
        </div>

        <div class="onboarding-step" data-step="2" hidden>
            <fieldset class="chip-group">
                <legend>What are you interested in? <small>Pick at least one</small></legend>
                <?php foreach ($onboardingCategories as $category): ?>
                    <label class="chip"><input type="checkbox" name="interests[]" value="<?= (int) $category['id'] ?>" <?= in_array((int) $category['id'], $prefill['interests'], true) ? 'checked' : '' ?>><span><?= e($category['name']) ?></span></label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset class="chip-group">
                <legend>What kind of opportunities do you want? <small>Optional</small></legend>
                <?php foreach (BENEFIT_TYPE_LABELS as $value => $label): ?>
                    <label class="chip"><input type="checkbox" name="preferred_types[]" value="<?= e($value) ?>" <?= in_array($value, $prefill['preferred_types'], true) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                <?php endforeach; ?>
            </fieldset>
            <p class="onboarding-hint" data-interest-error hidden role="alert">Pick at least one interest so we can recommend something.</p>
        </div>

        <div class="onboarding-actions">
            <button type="submit" name="action" value="skip" class="button button-ghost" formnovalidate data-skip-button><?= $onboardingProfile ? 'Cancel' : 'Skip for now' ?></button>
            <div class="onboarding-actions-right">
                <button type="button" class="button button-ghost" data-step-back hidden>← Back</button>
                <button type="button" class="button button-dark" data-step-next>Next →</button>
                <button type="submit" name="action" value="save" class="button button-dark" data-step-submit hidden>See my recommendations →</button>
            </div>
        </div>
    </form>
</dialog>
