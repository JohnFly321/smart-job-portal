<?php $page_title = 'Page Not Found'; require_once 'config/config.php'; include 'includes/header.php'; ?>
<div class="container py-5 text-center">
    <p class="candidate-eyebrow">ERROR 404</p>
    <h1 class="display-1 fw-bold text-primary">404</h1>
    <h2 class="mb-4">Page not found</h2>
    <p class="text-muted mb-4">The page you are looking for might have been removed or is temporarily unavailable.</p>
    <a href="<?= SITE_URL ?>/index.php" class="btn btn-primary btn-lg"><i class="fas fa-home me-2"></i>Go Back Home</a>
</div>
<?php include 'includes/footer.php'; ?>