<?php
require 'session_init.php';
?>

  <!-- Navigation Bar -->
  <header>
    <nav class="navbar">
      <div class="logo">LocalBuzzz</div>
      
     
  <h1 class="welcome-message">Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>


     <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Logout Button -->
        <a href="logout.php">
        <button class="login-btn">Logout</button>
        </a>
      <?php else: ?>
        <!-- Login/Sign Up Button -->
        <a href="register.php">
          <button class="login-btn">Login/Sign Up</button>
        </a>
      <?php endif; ?>
    </nav>
  </header>
