-- StudentPerks KG: repair text that was imported without UTF-8.
-- Characters such as ü, ’, —, – and → were saved as "??" or "???".
-- Safe to run more than once.
SET NAMES utf8mb4;
USE studentperks_kg;

UPDATE benefits SET
    claiming_instructions = 'Check eligibility on Microsoft’s official education page using your institution email.'
WHERE slug = 'microsoft-365-education';

UPDATE benefits SET
    claiming_instructions = 'Sign up at notion.com with your university email, then switch to the Education Plan in Settings → Plans.'
WHERE slug = 'notion-education-plan';

UPDATE benefits SET
    description = 'Apply for financial aid to get full access and a shareable certificate for Coursera courses from universities and companies such as Google, IBM, Meta, Yale and Stanford — often completely free.'
WHERE slug = 'coursera-financial-aid';

UPDATE benefits SET
    description = 'Completely free courses in maths, statistics, physics, economics, computing and more — useful for catching up on university basics.'
WHERE slug = 'khan-academy';

UPDATE benefits SET
    description = 'Inter-university hackathon held in Bishkek in autumn and spring, where student teams from different universities build tech projects. The spring edition targets 1st–2nd year students.'
WHERE slug = 'inai-inter-university-hackathon';

UPDATE benefits SET
    title = 'Türkiye Scholarships',
    provider = 'Türkiye Burslari',
    description = 'Fully funded Turkish government scholarship for bachelor''s, master''s and PhD study in Türkiye, including tuition, monthly stipend, accommodation, health insurance, a Turkish language course and a flight ticket.',
    claiming_instructions = 'Apply online at turkiyeburslari.gov.tr during the annual application window (usually January–February).'
WHERE slug = 'turkiye-burslari';

UPDATE benefits SET
    description = 'More than 75,000 free e-books — classic literature and non-fiction whose copyright has expired — to read online or download for e-readers.'
WHERE slug = 'project-gutenberg';
