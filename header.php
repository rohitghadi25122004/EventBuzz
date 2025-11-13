<?php
require 'session_init.php';
?>

  <!-- Navigation Bar -->
  <header>
    <nav class="navbar">
      <div class="logo">LocalBuzzz</div>
      <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="frmdiscoverevent.php">Discover Events</a></li>
        <li><a href="frmcreate_event.php">Create Event</a></li>
        <li><a href="frmbook_event.php">Book Event</a></li>
        <li><a href="frmFeedback.php">Feedback</a></li>
      </ul>
      <div class="search-bar">
      <form action="search_event.php" method="GET">
          <input type="text" name="query" placeholder="Search events..." required>
          <button type="submit">Search</button>
      </form>
  </div>
     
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
