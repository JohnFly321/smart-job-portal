USE smart_job_portal;

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/job-junior-software-engineer.jpg'
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Junior Software Engineer';

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/job-frontend-developer.jpg'
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Frontend Developer';

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/job-data-scientist.jpg'
WHERE e.company_name = 'Innovate Labs'
  AND j.title = 'Data Scientist';

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/job-patient-services-assistant.jpg'
WHERE e.company_name = 'Community Health Demo'
  AND j.title = 'Patient Services Assistant';

UPDATE jobs j
JOIN employers e ON e.id = j.employer_id
SET j.image = 'assets/images/job-primary-school-teacher.jpg'
WHERE e.company_name = 'BrightPath Learning Demo'
  AND j.title = 'Primary School Teacher';
