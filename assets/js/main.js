document.addEventListener('DOMContentLoaded', function () {
    const menuToggle = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('.main-nav');

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', function () {
            const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', String(!isOpen));
            navigation.classList.toggle('is-open', !isOpen);
        });
    }

    document.querySelectorAll('.save-button').forEach(function (button) {
        button.addEventListener('click', function () {
            const saved = button.classList.toggle('is-saved');
            button.textContent = saved ? '♥' : '♡';
            button.setAttribute('aria-pressed', String(saved));
        });

    });

    const submissionTypeInputs = document.querySelectorAll('input[name="submission_type"]');
    const suggestionFields = document.querySelector('.suggestion-fields');
    const messageLabel = document.querySelector('.submission-message-label');
    const messageField = document.querySelector('textarea[name="description"]');
    const submitLabel = document.querySelector('.submission-button-label');

    function updateSubmissionFields() {
        const selected = document.querySelector('input[name="submission_type"]:checked');
        if (!selected || !suggestionFields || !messageLabel || !messageField || !submitLabel) return;
        const isSuggestion = selected.value === 'suggestion';
        suggestionFields.hidden = !isSuggestion;
        messageLabel.textContent = isSuggestion ? 'Tell us about this opportunity' : 'Your complaint';
        messageField.placeholder = isSuggestion ? 'Explain why this benefit should be added.' : 'Describe the issue or concern you would like us to review.';
        submitLabel.textContent = isSuggestion ? 'Send suggestion' : 'Submit complaint';
    }

    submissionTypeInputs.forEach(function (input) {
        input.addEventListener('change', updateSubmissionFields);
    });
    updateSubmissionFields();

    setupOnboardingDialog();
    setupReviewForm();
});

function setupOnboardingDialog() {
    const dialog = document.getElementById('onboarding-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    const form = dialog.querySelector('form');
    const steps = dialog.querySelectorAll('[data-step]');
    const indicators = dialog.querySelectorAll('[data-step-indicator]');
    const nextButton = dialog.querySelector('[data-step-next]');
    const backButton = dialog.querySelector('[data-step-back]');
    const submitButton = dialog.querySelector('[data-step-submit]');
    const skipButton = dialog.querySelector('[data-skip-button]');
    const interestError = dialog.querySelector('[data-interest-error]');
    const hasProfile = dialog.dataset.hasProfile === '1';
    let current = 1;

    function showStep(step) {
        current = step;
        steps.forEach(function (el) { el.hidden = Number(el.dataset.step) !== step; });
        indicators.forEach(function (el) { el.classList.toggle('is-active', Number(el.dataset.stepIndicator) <= step); });
        backButton.hidden = step === 1;
        nextButton.hidden = step === steps.length;
        submitButton.hidden = step !== steps.length;
    }

    function stepIsValid(step) {
        const fields = dialog.querySelectorAll('[data-step="' + step + '"] [required]');
        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }
        return true;
    }

    nextButton.addEventListener('click', function () {
        if (stepIsValid(current)) showStep(current + 1);
    });
    backButton.addEventListener('click', function () { showStep(current - 1); });

    form.addEventListener('submit', function (event) {
        const action = event.submitter ? event.submitter.value : 'save';
        if (action === 'skip') {
            // Students who already have a profile just close the editor.
            if (hasProfile) {
                event.preventDefault();
                dialog.close();
            }
            return;
        }
        if (!stepIsValid(1)) {
            event.preventDefault();
            showStep(1);
            stepIsValid(1);
            return;
        }
        if (!form.querySelector('input[name="interests[]"]:checked')) {
            event.preventDefault();
            interestError.hidden = false;
        }
    });
    form.querySelectorAll('input[name="interests[]"]').forEach(function (input) {
        input.addEventListener('change', function () { interestError.hidden = true; });
    });

    // Pressing Escape counts as "skip" for new students so it doesn't reopen on every page.
    dialog.addEventListener('cancel', function (event) {
        if (!hasProfile) {
            event.preventDefault();
            skipButton.click();
        }
    });

    document.querySelectorAll('[data-open-onboarding]').forEach(function (button) {
        button.addEventListener('click', function () {
            showStep(1);
            dialog.showModal();
        });
    });

    showStep(1);
    if (dialog.dataset.autoOpen === '1') dialog.showModal();
}

function setupReviewForm() {
    const form = document.querySelector('.review-form');
    if (!form) return;
    const ratingGroup = form.querySelector('.rating-input');
    const ratingInputs = form.querySelectorAll('input[name="rating"]');

    function updateRatingVisibility() {
        const experience = form.querySelector('input[name="experience"]:checked');
        const taken = !experience || experience.value === 'taken';
        ratingGroup.hidden = !taken;
        ratingInputs.forEach(function (input) { input.required = taken; });
    }

    form.querySelectorAll('input[name="experience"]').forEach(function (input) {
        input.addEventListener('change', updateRatingVisibility);
    });
    updateRatingVisibility();
}
