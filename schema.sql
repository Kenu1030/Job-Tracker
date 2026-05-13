Refactor my AI Resume Analyzer page (/ai/analyze.php) to fix UI/UX issues and make it look like a modern SaaS dashboard.

GOAL:
Transform the current clunky layout into a clean, structured, professional AI tool interface similar to Notion, Linear, or modern admin dashboards.

---

UI STRUCTURE (IMPORTANT):
Redesign the page into 3 clear sections:

1. HEADER SECTION

* Title: "AI Resume Analyzer"
* Subtitle explaining feature
* Clean spacing and alignment
* Add icon or badge (AI / beta style)

---

2. INPUT SECTION (SIDE BY SIDE LAYOUT)

* Use Bootstrap grid (2 columns on desktop, stacked on mobile)

Left Card:

* Resume input (textarea or file text)
* Card style with padding, border radius, shadow

Right Card:

* Job description input
* Same styling consistency

Both inputs should:

* Have proper labels
* Have placeholder text
* Have focus glow effect
* Be visually balanced

---

3. ACTION SECTION

* Centered "Analyze with AI" button
* Add loading spinner state
* Add hover animation (slight scale + shadow)

---

4. RESULTS SECTION (VERY IMPORTANT)
   Replace plain text output with structured cards:

* Match Score Card (large, prominent, with progress bar)
* Strengths Card (green accent)
* Missing Skills Card (red/orange accent)
* Suggestions Card (blue/neutral accent)

Each card should:

* Have consistent spacing
* Rounded corners
* Soft shadow
* Proper typography hierarchy

---

DESIGN IMPROVEMENTS:

* Add consistent spacing system (padding/margins)
* Use Bootstrap 5 + custom CSS
* Add subtle background color for page (light gray or soft gradient)
* Add hover effects for cards (lift + shadow)
* Add smooth transitions (0.2–0.3s ease)

---

UX IMPROVEMENTS:

* Show loading state while AI is processing
* Disable button during request
* Show friendly empty state before analysis
* Make error messages styled (not plain text)

---

BONUS (if possible):

* Add icon set (Bootstrap Icons or Font Awesome)
* Add small “AI processing” animation
* Improve readability and visual hierarchy

---

IMPORTANT:

* Do NOT change backend PHP logic
* Only refactor UI/HTML/CSS
* Keep functionality intact
* Focus on making it look like a real SaaS product

OUTPUT:
Return fully updated /ai/analyze.php with clean modern UI.
-- Database schema for Job Application Tracker
-- Create the database first, then run this script.

CREATE DATABASE IF NOT EXISTS job_application_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE job_application_tracker;

CREATE TABLE IF NOT EXISTS applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    company VARCHAR(255) NOT NULL,
    role VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Applied',
    notes TEXT NULL,
    applied_date DATE NOT NULL,
    resume VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_applications_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE applications
    ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL AFTER id;

ALTER TABLE applications
    ADD COLUMN IF NOT EXISTS resume VARCHAR(255) NULL AFTER applied_date;

ALTER TABLE applications
    ADD INDEX IF NOT EXISTS idx_applications_user_id (user_id);
