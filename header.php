<?php
require_once __DIR__ . '/functions.php';

$islog = current_user_id() > 0;
$isAdmin = ($_SESSION['user_role'] ?? '') === 'admin';
$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
?>

<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm bb-navbar px-4">
<div class="container-fluid bb-header-inner">
  <a class="navbar-brand fw-bold" href="home.php">
    BorrowBox
  </a>

  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse" id="navbarNav">
    <ul class="navbar-nav bb-nav-center">
      <li class="nav-item">
        <a class="nav-link <?php echo $currentPage === 'home.php' ? 'active' : ''; ?>" href="home.php">Home</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentPage === 'browse.php' ? 'active' : ''; ?>" href="browse.php">Browse</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentPage === 'categories.php' ? 'active' : ''; ?>" href="categories.php">Categories</a>
      </li>
      <?php if ($isAdmin): ?>
      <li class="nav-item">
        <a class="nav-link <?php echo in_array($currentPage, ['admin_users.php', 'admin_reports.php'], true) ? 'active' : ''; ?>" href="admin_users.php">Admin Console</a>
      </li>
      <?php endif; ?>
      <?php if ($islog): ?>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentPage === 'product_list.php' ? 'active' : ''; ?>" href="product_list.php">My Products</a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?php echo $currentPage === 'borrow_requests.php' ? 'active' : ''; ?>" href="borrow_requests.php">My Requests</a>
      </li>
      <?php endif; ?>
    </ul>

    <div class="bb-nav-actions">
      <?php if ($islog): ?>
        <span class="bb-nav-welcome text-muted">
          Welcome,
          <strong>
            <?php echo e($_SESSION['user_name'] ?? 'User'); ?>
          </strong>
        </span>
        <a href="profile.php" class="btn btn-outline-primary btn-sm">
          Profile
        </a>
        <form action="logout.php" method="post" class="d-inline">
          <?php echo csrf_field(); ?>
          <button type="submit" class="btn btn-outline-danger btn-sm">
            Logout
          </button>
        </form>
      <?php else: ?>
        <a href="login.php" class="btn btn-outline-primary btn-sm">
          Login
        </a>
        <a href="regi.php" class="btn btn-primary btn-sm">
          Sign Up
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>
</nav>
