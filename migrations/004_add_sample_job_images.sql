USE smart_job_portal;

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/senior-php-developer-demo-banner.svg'
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Senior PHP Developer'
  AND (j.image IS NULL OR TRIM(j.image) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/frontend-developer-demo-banner.svg'
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Frontend Developer'
  AND (j.image IS NULL OR TRIM(j.image) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/data-scientist-demo-banner.svg'
WHERE e.company_name = 'Innovate Labs'
  AND j.title = 'Data Scientist'
  AND (j.image IS NULL OR TRIM(j.image) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/patient-services-assistant-demo-banner.svg'
WHERE e.company_name = 'Community Health Demo'
  AND j.title = 'Patient Services Assistant'
  AND (j.image IS NULL OR TRIM(j.image) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/primary-school-teacher-demo-banner.svg'
WHERE e.company_name = 'BrightPath Learning Demo'
  AND j.title = 'Primary School Teacher'
  AND (j.image IS NULL OR TRIM(j.image) = '');

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/bookkeeper-demo-banner.svg'
WHERE e.company_name = 'Northstar Accounting Demo'
  AND j.title = 'Bookkeeper'
  AND (j.image IS NULL OR TRIM(j.image) = '');
