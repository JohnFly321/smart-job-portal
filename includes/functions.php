<?php
// Trim input; use prepared statements for SQL and escape values when rendering HTML.
function sanitize($data) {
    return trim($data);
}

// Hash password
function hash_password($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Verify password
function verify_password($password, $hash) {
    return password_verify($password, $hash);
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function require_valid_csrf_token() {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid request token. Please reload the page and try again.');
    }
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Check role
function check_role($role) {
    if (!is_logged_in()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }

    global $conn;
    $stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || $user['status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . SITE_URL . '/login.php?error=unauthorized');
        exit;
    }

    if ($_SESSION['user_role'] !== $role) {
        header('Location: ' . SITE_URL . '/login.php?error=unauthorized');
        exit;
    }
}

// Redirect helper
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Log activity
function log_activity($user_id, $action, $details = '') {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO activity_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $details, $ip);
    $stmt->execute();
}

// Format date
function format_date($date) {
    return date('M d, Y', strtotime($date));
}

// Time ago function - THIS WAS MISSING!
function time_ago($datetime) {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// =====================================================
// SKILL MATCHING ALGORITHM
// =====================================================
function score_candidate_job_match($candidate_skills, $candidate_experience, $job_skills, $experience_level) {
    if (empty($job_skills)) {
        return [
            'score' => 0,
            'matched' => [],
            'missing' => [],
            'breakdown' => 'No job skills are listed'
        ];
    }

    $proficiency_weights = [
        'beginner' => 0.25,
        'intermediate' => 0.5,
        'advanced' => 0.8,
        'expert' => 1.0
    ];
    $required_skills = [];
    $other_skills = [];
    $matched_skills = [];
    $missing_required = [];

    foreach ($job_skills as $job_skill) {
        $skill_id = (int)$job_skill['skill_id'];
        $candidate_skill = $candidate_skills[$skill_id] ?? null;
        $proficiency = $candidate_skill
            ? ($proficiency_weights[$candidate_skill['proficiency']] ?? 0)
            : 0;
        $importance = $job_skill['importance'];

        if ($importance === 'required') {
            $required_skills[] = $proficiency;
            if ($candidate_skill) {
                $matched_skills[] = $job_skill['name'];
            } else {
                $missing_required[] = $job_skill['name'];
            }
        } else {
            $weight = $importance === 'preferred' ? 1.0 : 0.25;
            $other_skills[] = ['score' => $proficiency, 'weight' => $weight];
            if ($candidate_skill) {
                $matched_skills[] = $job_skill['name'];
            }
        }
    }

    $has_required = !empty($required_skills);
    $has_other = !empty($other_skills);
    // Keep non-required skills in a bounded share whenever required skills exist.
    $required_capacity = $has_required ? ($has_other ? 80 : 90) : 0;
    $other_capacity = $has_other ? ($has_required ? 10 : 90) : 0;
    $required_average = $has_required ? array_sum($required_skills) / count($required_skills) : 0;
    $other_weight = array_sum(array_column($other_skills, 'weight'));
    $other_average = $other_weight > 0
        ? array_sum(array_map(function ($skill) {
            return $skill['score'] * $skill['weight'];
        }, $other_skills)) / $other_weight
        : 0;

    $required_points = $required_average * $required_capacity;
    $other_points = $other_average * $other_capacity;
    // Map the existing experience labels to conservative year thresholds.
    $experience_targets = [
        'Entry' => 0,
        'Mid' => 2,
        'Senior' => 5,
        'Lead' => 7,
        'Executive' => 10
    ];
    $target_experience = $experience_targets[$experience_level] ?? null;
    if ($candidate_experience === null || $candidate_experience === '' || $target_experience === null) {
        $experience_points = 5;
    } elseif ($target_experience === 0) {
        $experience_points = 10;
    } else {
        $experience_points = min(max((float)$candidate_experience, 0) / $target_experience, 1) * 10;
    }

    $final_score = min(100, $required_points + $other_points + $experience_points);
    $matched_skills = array_values(array_unique($matched_skills));
    $missing_required = array_values(array_unique($missing_required));
    sort($matched_skills, SORT_STRING);
    sort($missing_required, SORT_STRING);

    return [
        'score' => round($final_score, 1),
        'matched' => $matched_skills,
        'missing' => $missing_required,
        'breakdown' => 'Required skills: ' . round($required_points, 1) . '/' . $required_capacity
            . ' | Preferred/optional: ' . round($other_points, 1) . '/' . $other_capacity
            . ' | Experience fit: ' . round($experience_points, 1) . '/10'
    ];
}

function get_candidate_match_profile($candidate_id) {
    global $conn;

    $stmt = $conn->prepare("SELECT c.experience_years, cs.skill_id, cs.proficiency, s.name
                            FROM candidates c
                            LEFT JOIN candidate_skills cs ON cs.candidate_id = c.id
                            LEFT JOIN skills s ON s.id = cs.skill_id
                            WHERE c.id = ?");
    $stmt->bind_param("i", $candidate_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $candidate_skills = [];

    foreach ($rows as $row) {
        if ($row['skill_id'] !== null) {
            $candidate_skills[(int)$row['skill_id']] = [
                'proficiency' => $row['proficiency'],
                'name' => $row['name']
            ];
        }
    }

    return [
        'skills' => $candidate_skills,
        'experience' => $rows[0]['experience_years'] ?? null
    ];
}

function calculate_match_score($candidate_id, $job_id) {
    global $conn;

    $candidate = get_candidate_match_profile($candidate_id);
    $stmt = $conn->prepare("SELECT js.skill_id, js.importance, s.name, j.experience_level
                            FROM jobs j
                            LEFT JOIN job_skills js ON js.job_id = j.id
                            LEFT JOIN skills s ON s.id = js.skill_id
                            WHERE j.id = ?");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $job_skills = array_values(array_filter($rows, function ($row) {
        return $row['skill_id'] !== null;
    }));

    return score_candidate_job_match(
        $candidate['skills'],
        $candidate['experience'],
        $job_skills,
        $rows[0]['experience_level'] ?? ''
    );
}

function generate_recommendations($candidate_id, $limit = 10) {
    global $conn;

    $candidate = get_candidate_match_profile($candidate_id);
    $jobs_sql = "SELECT j.id, j.experience_level, j.title, j.location, j.job_type, j.category, e.company_name
                 FROM jobs j
                 JOIN employers e ON j.employer_id = e.id
                 WHERE j.status = 'active' AND (j.deadline IS NULL OR j.deadline >= CURRENT_DATE)";
    $jobs = $conn->query($jobs_sql)->fetch_all(MYSQLI_ASSOC);
    $job_skill_rows = $conn->query("SELECT js.job_id, js.skill_id, js.importance, s.name
                                    FROM job_skills js
                                    JOIN skills s ON js.skill_id = s.id
                                    JOIN jobs j ON js.job_id = j.id
                                    WHERE j.status = 'active'
                                      AND (j.deadline IS NULL OR j.deadline >= CURRENT_DATE)")
        ->fetch_all(MYSQLI_ASSOC);
    $job_skills_by_id = [];
    foreach ($job_skill_rows as $job_skill) {
        $job_skills_by_id[$job_skill['job_id']][] = $job_skill;
    }

    $scores = [];
    foreach ($jobs as $job) {
        $match = score_candidate_job_match(
            $candidate['skills'],
            $candidate['experience'],
            $job_skills_by_id[$job['id']] ?? [],
            $job['experience_level']
        );
        $scores[] = [
            'job_id' => $job['id'],
            'score' => $match['score'],
            'breakdown' => $match['breakdown'],
            'matched' => $match['matched'],
            'missing' => $match['missing'],
            'job' => $job
        ];
    }

    usort($scores, function($a, $b) {
        $score_order = $b['score'] <=> $a['score'];
        return $score_order !== 0 ? $score_order : ($a['job_id'] <=> $b['job_id']);
    });
    return array_slice($scores, 0, max(0, (int)$limit));
}
?>