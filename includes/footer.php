</main>
<footer class="footer bg-dark text-white py-5 mt-5">
    <div class="container">
        <div class="row g-4">
            <!-- Brand Section -->
            <div class="col-lg-3 col-md-6 mb-3">
                <h5 class="fw-bold mb-3 text-white">
                    <i class="fas fa-briefcase me-2 text-primary"></i><?= SITE_NAME ?>
                </h5>
                <p class="text-white-50 small mb-3">
                    Find opportunities, share your skills, and connect with employers through a simpler job search.
                </p>
            </div>
            
            <!-- Quick Links Section -->
            <div class="col-lg-2 col-md-6 mb-3">
                <h6 class="fw-bold mb-3 text-white">Quick Links</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="<?= SITE_URL ?>/index.php" class="text-white-50 text-decoration-none">Home</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/about.php" class="text-white-50 text-decoration-none">About</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/contact.php" class="text-white-50 text-decoration-none">Contact</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/login.php" class="text-white-50 text-decoration-none">Login</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/register.php" class="text-white-50 text-decoration-none">Register</a></li>
                </ul>
            </div>
            
            <!-- For Candidates -->
            <div class="col-lg-2 col-md-6 mb-3">
                <h6 class="fw-bold mb-3 text-white">For Candidates</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="<?= SITE_URL ?>/candidate/browse_jobs.php" class="text-white-50 text-decoration-none">Browse jobs</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/candidate/recommendations.php" class="text-white-50 text-decoration-none">Recommendations</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/candidate/my_applications.php" class="text-white-50 text-decoration-none">My applications</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/candidate/profile.php" class="text-white-50 text-decoration-none">My profile</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 mb-3">
                <h6 class="fw-bold mb-3 text-white">For Employers</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="<?= SITE_URL ?>/employer/post_job.php" class="text-white-50 text-decoration-none">Post a job</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/employer/manage_jobs.php" class="text-white-50 text-decoration-none">Manage jobs</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/employer/dashboard.php" class="text-white-50 text-decoration-none">Dashboard</a></li>
                    <li class="mb-2"><a href="<?= SITE_URL ?>/register.php" class="text-white-50 text-decoration-none">Create an account</a></li>
                </ul>
            </div>
            
            <!-- Contact Section -->
            <div class="col-lg-3 col-md-6 mb-3">
                <h6 class="fw-bold mb-3 text-white">Contact Us</h6>
                <ul class="list-unstyled text-white-50 small">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                        Oke Itunu, Ibadan
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-phone me-2 text-primary"></i>
                        <a href="tel:+2349018924908" class="text-white-50 text-decoration-none">+234 901 892 4908</a>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-envelope me-2 text-primary"></i>
                        <a href="mailto:support@skillbridge.com" class="text-white-50 text-decoration-none">support@skillbridge.com</a>
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-clock me-2 text-primary"></i>
                        Mon - Fri: 9:00 AM - 6:00 PM
                    </li>
                </ul>
            </div>
        </div>
        
        <hr class="border-secondary my-4">
        
        <!-- Bottom Bar -->
        <div class="row">
            <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                <p class="text-white-50 small mb-0">
                    &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
                </p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <p class="text-white-50 small mb-0">Connecting talent with opportunity</p>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
</body>
</html>