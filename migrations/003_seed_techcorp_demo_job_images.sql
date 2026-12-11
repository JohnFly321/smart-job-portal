USE smart_job_portal;

UPDATE employers
SET logo_path = 'assets/images/techcorp-demo-logo.svg'
WHERE company_name = 'TechCorp Solutions'
  AND (logo_path IS NULL OR TRIM(logo_path) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/techcorp-junior-engineer-demo-banner.svg'
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Junior Software Engineer'
  AND (j.image IS NULL OR TRIM(j.image) = '');
