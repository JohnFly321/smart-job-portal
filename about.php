<?php $page_title = 'About Us'; require_once 'config/config.php'; include 'includes/header.php'; ?>
<div class="container py-5">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="fw-bold text-primary">About SkillBridge</h1>
            <p class="lead text-muted">Recruitment shaped around skills and experience.</p>
            <p>SkillBridge brings candidates and employers together across fields including healthcare, education, finance, customer service, sales, hospitality, skilled trades, and technology.</p>
            <p>Candidates can present their experience and skills, search available roles, and follow their applications. Employers can publish vacancies, identify role requirements, and manage applications through a dedicated workspace.</p>
            <p>Recommendations compare the skills listed for a role with a candidate’s selected skills, proficiency, and experience. They are intended to help users review opportunities; employers remain responsible for their own hiring decisions.</p>
        </div>
        <div class="col-md-6 text-center">
            <i class="fas fa-handshake fa-10x text-primary opacity-25"></i>
        </div>
    </div>
    
    <div class="row mt-5 g-4">
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-chart-simple"></i></div>
                <h5>Role-Based Recommendations</h5>
                <p class="small text-muted">Candidates can review opportunities against the skills and experience listed for each role.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-shield-alt"></i></div>
                <h5>Hiring Workflows</h5>
                <p class="small text-muted">Employers can publish jobs, review applications, and update candidate statuses from their workspace.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-mobile-alt"></i></div>
                <h5>Candidate Tools</h5>
                <p class="small text-muted">Candidates can maintain a profile, browse jobs, submit applications, and follow application updates.</p>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>