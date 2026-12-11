<?php $page_title = 'About Us'; require_once 'config/config.php'; include 'includes/header.php'; ?>
<div class="container py-5">
    <div class="row align-items-center">
        <div class="col-md-6">
            <h1 class="fw-bold text-primary">About SkillBridge</h1>
            <p class="lead text-muted">Bridging the gap between talent and opportunity.</p>
            <p>SkillBridge is a recruitment platform for candidates and employers across industries—not only technology. Opportunities can come from fields such as healthcare, education, finance, customer service, sales, hospitality, skilled trades, and technology.</p>
            <p>Candidates can showcase technical, professional, practical, and transferable skills. Employers choose the skills relevant to each role, and match scores compare those requirements with a candidate’s proficiency and experience.</p>
        </div>
        <div class="col-md-6 text-center">
            <i class="fas fa-handshake fa-10x text-primary opacity-25"></i>
        </div>
    </div>
    
    <div class="row mt-5 g-4">
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-chart-simple"></i></div>
                <h5>Skills-Based Matching</h5>
                <p class="small text-muted">Match scores use skills, proficiency levels, and experience to compare candidates with open roles.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-shield-alt"></i></div>
                <h5>Secure & Private</h5>
                <p class="small text-muted">Enterprise-grade security with bcrypt password hashing and prepared SQL statements.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="feature-card">
                <div class="icon"><i class="fas fa-mobile-alt"></i></div>
                <h5>Fully Responsive</h5>
                <p class="small text-muted">Access your dashboard, apply for jobs, or manage candidates from any device.</p>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>