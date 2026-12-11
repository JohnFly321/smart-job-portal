-- =========================================================
-- SKILLBRIDGE - DATABASE SCHEMA
-- =========================================================
CREATE DATABASE IF NOT EXISTS smart_job_portal;
USE smart_job_portal;

-- USERS TABLE (stores all user accounts)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('candidate','employer','admin') NOT NULL DEFAULT 'candidate',
    status ENUM('active','inactive','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CANDIDATES TABLE (extended candidate info)
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    phone VARCHAR(20),
    location VARCHAR(150),
    headline VARCHAR(200),
    summary TEXT,
    experience_years INT DEFAULT 0,
    education VARCHAR(200),
    resume_path VARCHAR(255),
    profile_image VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- EMPLOYERS TABLE (company info)
CREATE TABLE employers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_name VARCHAR(200) NOT NULL,
    company_website VARCHAR(200),
    industry VARCHAR(100),
    company_size VARCHAR(50),
    location VARCHAR(150),
    description TEXT,
    logo_path VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SKILLS TABLE (master list of skills)
CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CANDIDATE SKILLS (skills a candidate has)
CREATE TABLE candidate_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    skill_id INT NOT NULL,
    proficiency ENUM('beginner','intermediate','advanced','expert') DEFAULT 'intermediate',
    years_experience DECIMAL(3,1) DEFAULT 0,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cand_skill (candidate_id, skill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- JOBS TABLE
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    responsibilities TEXT,
    requirements TEXT,
    location VARCHAR(150),
    job_type ENUM('Full-time','Part-time','Contract','Internship','Remote') DEFAULT 'Full-time',
    experience_level ENUM('Entry','Mid','Senior','Lead','Executive') DEFAULT 'Mid',
    salary_min DECIMAL(10,2),
    salary_max DECIMAL(10,2),
    category VARCHAR(100),
    status ENUM('active','closed','expired') DEFAULT 'active',
    posted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deadline DATE,
    FOREIGN KEY (employer_id) REFERENCES employers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- JOB SKILLS (skills required for a job)
CREATE TABLE job_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    skill_id INT NOT NULL,
    importance ENUM('required','preferred','optional') DEFAULT 'required',
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE KEY unique_job_skill (job_id, skill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- APPLICATIONS TABLE
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    job_id INT NOT NULL,
    cover_letter TEXT,
    status ENUM('pending','reviewed','shortlisted','rejected','hired') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_application (candidate_id, job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- RECOMMENDATIONS TABLE (cached match scores)
CREATE TABLE recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    job_id INT NOT NULL,
    match_score DECIMAL(5,2) NOT NULL,
    skill_breakdown TEXT,
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_rec (candidate_id, job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ACTIVITY LOG TABLE
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- SAMPLE DATA
-- =========================================================

-- Admin user (password: admin123)
INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@portal.com', '$2y$10$WJp8UCmUwzegteBFuL0f6uF2anYIQiAqOVa4EZd4Ao4avV/v6on5m', 'admin');

-- Employer users (password: employer123)
INSERT INTO users (name, email, password, role) VALUES
('John Employer', 'john@techcorp.com', '$2y$10$6g2tOXU2GmXsXfpzydTndeamS7IAYg1OTvUnj9GvQ3kBwyIJm0ugy', 'employer'),
('Sarah Manager', 'sarah@innovate.io', '$2y$10$6g2tOXU2GmXsXfpzydTndeamS7IAYg1OTvUnj9GvQ3kBwyIJm0ugy', 'employer');

-- Candidate users (password: candidate123)
INSERT INTO users (name, email, password, role) VALUES
('Alice Johnson', 'alice@example.com', '$2y$10$CrRhkhpkOB8oPmP2hfTcNOk6Q2N42w0v627RHQWlaXqwD6pQ5PAqO', 'candidate'),
('Bob Smith', 'bob@example.com', '$2y$10$CrRhkhpkOB8oPmP2hfTcNOk6Q2N42w0v627RHQWlaXqwD6pQ5PAqO', 'candidate');

-- Additional fictional employers provide non-technology sample listings.
INSERT INTO users (name, email, password, role) VALUES
('Demo Health Recruiter', 'health-demo@example.test', '$2y$10$6g2tOXU2GmXsXfpzydTndeamS7IAYg1OTvUnj9GvQ3kBwyIJm0ugy', 'employer'),
('Demo Education Recruiter', 'education-demo@example.test', '$2y$10$6g2tOXU2GmXsXfpzydTndeamS7IAYg1OTvUnj9GvQ3kBwyIJm0ugy', 'employer'),
('Demo Finance Recruiter', 'finance-demo@example.test', '$2y$10$6g2tOXU2GmXsXfpzydTndeamS7IAYg1OTvUnj9GvQ3kBwyIJm0ugy', 'employer');

INSERT INTO employers (user_id, company_name, company_website, industry, company_size, location, description) VALUES
(2, 'TechCorp Solutions', 'https://techcorp.com', 'Information Technology', '100-500', 'New York, USA', 'Leading software development company.'),
(3, 'Innovate Labs', 'https://innovate.io', 'Technology', '50-100', 'San Francisco, USA', 'Innovation-driven tech startup.'),
(6, 'Community Health Demo', NULL, 'Healthcare & Wellness', '11-50', 'Ibadan, Oyo State, Nigeria', 'Fictional sample employer for demonstrating healthcare roles.'),
(7, 'BrightPath Learning Demo', NULL, 'Education & Training', '11-50', 'Ibadan, Oyo State, Nigeria', 'Fictional sample employer for demonstrating education roles.'),
(8, 'Northstar Accounting Demo', NULL, 'Accounting & Finance', '1-10', 'Ibadan, Oyo State, Nigeria', 'Fictional sample employer for demonstrating finance roles.');

INSERT INTO candidates (user_id, phone, location, headline, summary, experience_years, education) VALUES
(4, '+1-555-0101', 'New York, USA', 'Full-Stack Developer', 'Passionate developer with 4 years of experience in web technologies.', 4, 'B.Sc. Computer Science'),
(5, '+1-555-0102', 'San Francisco, USA', 'Data Scientist', 'Data enthusiast with strong ML and analytics background.', 3, 'M.Sc. Data Science');

-- Skills
INSERT INTO skills (name, category) VALUES
('PHP', 'Programming'), ('JavaScript', 'Programming'), ('Python', 'Programming'),
('MySQL', 'Database'), ('HTML/CSS', 'Web'), ('Bootstrap', 'Web'),
('React', 'Frontend'), ('Node.js', 'Backend'), ('Machine Learning', 'Data Science'),
('Data Analysis', 'Data Science'), ('SQL', 'Database'), ('Java', 'Programming'),
('Laravel', 'Framework'), ('REST APIs', 'Backend'), ('Git', 'Tools'),
('Microsoft Excel', 'Business & Administration'), ('Data Entry', 'Business & Administration'),
('Office Administration', 'Business & Administration'), ('Records Management', 'Business & Administration'),
('Scheduling', 'Business & Administration'), ('Project Coordination', 'Business & Administration'),
('Procurement', 'Business & Administration'),
('Bookkeeping', 'Accounting & Finance'), ('Accounting', 'Accounting & Finance'),
('Payroll Processing', 'Accounting & Finance'), ('Budgeting', 'Accounting & Finance'),
('Financial Reporting', 'Accounting & Finance'),
('Customer Service', 'Customer Service'), ('Communication', 'Customer Service'),
('Active Listening', 'Customer Service'), ('Complaint Resolution', 'Customer Service'),
('Call Handling', 'Customer Service'),
('Teaching', 'Education & Training'), ('Lesson Planning', 'Education & Training'),
('Classroom Management', 'Education & Training'), ('Training Facilitation', 'Education & Training'),
('Patient Care', 'Healthcare & Wellness'), ('First Aid', 'Healthcare & Wellness'),
('Patient Communication', 'Healthcare & Wellness'), ('Health Records Management', 'Healthcare & Wellness'),
('Appointment Coordination', 'Healthcare & Wellness'),
('Sales', 'Sales & Marketing'), ('Lead Generation', 'Sales & Marketing'),
('Customer Relationship Management (CRM)', 'Sales & Marketing'), ('Digital Marketing', 'Sales & Marketing'),
('Social Media Management', 'Sales & Marketing'), ('Content Writing', 'Sales & Marketing'),
('Market Research', 'Sales & Marketing'),
('Food Safety', 'Hospitality & Retail'), ('Front Desk Service', 'Hospitality & Retail'),
('Retail Operations', 'Hospitality & Retail'), ('Inventory Management', 'Hospitality & Retail'),
('Cash Handling', 'Hospitality & Retail'),
('Graphic Design', 'Creative & Media'), ('Photography', 'Creative & Media'),
('Video Editing', 'Creative & Media'), ('Copywriting', 'Creative & Media'),
('Warehouse Operations', 'Logistics & Skilled Trades'), ('Driving', 'Logistics & Skilled Trades'),
('Workplace Safety', 'Logistics & Skilled Trades'), ('Quality Control', 'Logistics & Skilled Trades'),
('Maintenance', 'Logistics & Skilled Trades');

-- Candidate skills
INSERT INTO candidate_skills (candidate_id, skill_id, proficiency, years_experience) VALUES
(1, 1, 'advanced', 4.0), (1, 2, 'advanced', 4.0), (1, 4, 'intermediate', 3.0),
(1, 5, 'expert', 5.0), (1, 6, 'advanced', 3.0), (1, 13, 'advanced', 3.0),
(2, 3, 'advanced', 3.0), (2, 9, 'intermediate', 2.0), (2, 10, 'advanced', 3.0),
(2, 11, 'advanced', 3.0), (2, 1, 'intermediate', 1.5);

-- Jobs
INSERT INTO jobs (employer_id, title, description, responsibilities, requirements, location, job_type, experience_level, salary_min, salary_max, category, status, deadline) VALUES
(1, 'Senior PHP Developer', 'We are looking for a senior PHP developer to join our team.', 'Develop and maintain web applications using PHP and Laravel.', '5+ years PHP, Laravel, MySQL experience.', 'New York, USA', 'Full-time', 'Senior', 80000, 120000, 'IT', 'active', '2026-12-31'),
(1, 'Frontend Developer', 'Seeking a frontend developer with strong React skills.', 'Build responsive UI components.', '3+ years React, JavaScript, HTML/CSS.', 'Remote', 'Remote', 'Mid', 60000, 90000, 'IT', 'active', '2026-12-31'),
(2, 'Data Scientist', 'Join our data team to build ML models.', 'Analyze data, build predictive models.', 'Python, ML, SQL, Data Analysis.', 'San Francisco, USA', 'Full-time', 'Mid', 90000, 130000, 'Data Science', 'active', '2026-12-31'),
(3, 'Patient Services Assistant', 'Help patients and visitors navigate appointments and everyday service questions at a community clinic.', 'Coordinate appointments, welcome visitors, maintain accurate records, and direct clinical questions to qualified staff.', 'Strong communication, organization, and discretion. Previous customer-facing experience is helpful. This is a non-clinical support role.', 'Ibadan, Oyo State, Nigeria', 'Full-time', 'Entry', NULL, NULL, 'Healthcare & Wellness', 'active', '2027-12-31'),
(4, 'Primary School Teacher', 'Support pupils learning core subjects in a welcoming primary school environment.', 'Prepare lessons, guide classroom activities, assess progress, and communicate with families and colleagues.', 'Teaching qualification or equivalent relevant experience, clear communication, and a commitment to pupil wellbeing.', 'Ibadan, Oyo State, Nigeria', 'Full-time', 'Mid', NULL, NULL, 'Education & Training', 'active', '2027-12-31'),
(5, 'Bookkeeper', 'Help small organisations keep their financial records accurate and up to date.', 'Record transactions, reconcile statements, prepare routine summaries, and organize supporting documents.', 'Experience with bookkeeping principles, careful attention to detail, and confidence using spreadsheets. Accounting software experience is an advantage.', 'Ibadan, Oyo State, Nigeria', 'Part-time', 'Entry', NULL, NULL, 'Accounting & Finance', 'active', '2027-12-31');

-- Job skills
INSERT INTO jobs (employer_id, title, description, responsibilities, requirements, location, job_type, experience_level, salary_min, salary_max, category, status, deadline)
SELECT e.id,
       'Junior Software Engineer',
       'DEMO LISTING: This fictional sample role demonstrates TechCorp Solutions job posting and candidate applications. It is not a real vacancy. Join a collaborative product team to build, test, and improve web application features while learning from experienced developers.',
       'Implement and maintain application features; write readable, tested code; work with relational databases and APIs; troubleshoot bugs; participate in code reviews and team planning.',
       '0–2 years of experience or equivalent project work; familiarity with PHP or JavaScript; basic MySQL and REST API knowledge; Git fundamentals; clear communication and willingness to learn. A portfolio or personal project is welcome.',
       'New York, USA (Hybrid)',
       'Full-time',
       'Entry',
       65000,
       85000,
       'Software Development',
       'active',
       '2027-02-28'
FROM employers e
WHERE e.company_name = 'TechCorp Solutions'
  AND NOT EXISTS (
      SELECT 1 FROM jobs existing
      WHERE existing.employer_id = e.id
        AND existing.title = 'Junior Software Engineer'
  );

INSERT INTO job_skills (job_id, skill_id, importance) VALUES
(1, 1, 'required'), (1, 4, 'required'), (1, 13, 'required'), (1, 14, 'preferred'),
(2, 2, 'required'), (2, 5, 'required'), (2, 7, 'required'), (2, 6, 'preferred'),
(3, 3, 'required'), (3, 9, 'required'), (3, 10, 'required'), (3, 11, 'preferred');

INSERT INTO job_skills (job_id, skill_id, importance)
SELECT 4, id, 'required' FROM skills
WHERE name IN ('Patient Care', 'Patient Communication', 'Health Records Management', 'Appointment Coordination', 'Communication');

INSERT INTO job_skills (job_id, skill_id, importance)
SELECT 5, id, 'required' FROM skills
WHERE name IN ('Teaching', 'Lesson Planning', 'Classroom Management', 'Communication');

INSERT INTO job_skills (job_id, skill_id, importance)
SELECT 6, id, 'required' FROM skills
WHERE name IN ('Bookkeeping', 'Accounting', 'Microsoft Excel', 'Financial Reporting');

INSERT INTO job_skills (job_id, skill_id, importance)
SELECT j.id, s.id, 'required'
FROM jobs j
JOIN employers e ON e.id = j.employer_id
JOIN skills s ON s.name IN ('PHP', 'JavaScript', 'MySQL', 'Git', 'REST APIs')
WHERE e.company_name = 'TechCorp Solutions'
  AND j.title = 'Junior Software Engineer';

-- Activity log
INSERT INTO activity_log (user_id, action, details, ip_address) VALUES
(1, 'login', 'Admin logged in', '127.0.0.1');