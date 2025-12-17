<?php
session_start();
include 'config/db.php'; // if needed for other DB operations

// Grab modal and toast info
$activeForm   = $_SESSION['active_form'] ?? 'login';
$toast_message = $_SESSION['toast_message'] ?? '';
$toast_type    = $_SESSION['toast_type'] ?? 'success';
$register_error = $_SESSION['register_error'] ?? '';
$login_error = $_SESSION['login_error'] ?? '';



// --- Capture toast messages & active form before unsetting ---
$activeForm = $_SESSION['active_form'] ?? 'login';
$toast_message = $_SESSION['toast_message'] ?? '';
$toast_type    = $_SESSION['toast_type'] ?? 'success';
$error = [
    "login" => $_SESSION['login_error'] ?? '',
    "register" => $_SESSION['register_error'] ?? ''
];

// --- Now safe to clear session variables ---
unset($_SESSION['register_error'], $_SESSION['login_error'], $_SESSION['active_form'], $_SESSION['toast_message'], $_SESSION['toast_type']);

// --- Handle Contact Form Submission ---
$contact_success = $contact_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $message = trim($_POST['message']);

    if ($name && $email && $message) {
        $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $name, $email, $message);
        if ($stmt->execute()) {
            $contact_success = "Your message has been sent!";
        } else {
            $contact_error = "Failed to send message. Please try again.";
        }
        $stmt->close();
    } else {
        $contact_error = "Please fill out all fields.";
    }
}

// --- Helper functions ---
function showError($error) {
    return !empty($error) ? "<p class='error-message'>{$error}</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Retrieva - Lost & Found System</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
<style>
:root {
  --primary: #0077b6;
  --primary-hover: #005c8a;
  --glass-bg: rgba(255,255,255,0.6);
  --glass-border: rgba(255,255,255,0.7);
  --dark-bg: #0d1b2a;
  --dark-panel: rgba(255,255,255,0.05);
  --dark-text: #e0e0e0;
  --modal-width: 400px;
}
* {margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body {background:#eef6ff;color:#111;transition:0.25s;}
body.dark{background:var(--dark-bg);color:var(--dark-text);}

/* Header */
header {
  width:100%;
  position:fixed;
  top:0; left:0;
  padding:15px 30px;
  display:flex;
  align-items:center;
  gap:40px;
  backdrop-filter:blur(12px);
  background:var(--glass-bg);
  border-bottom:1px solid var(--glass-border);
  z-index:1000;
}
body.dark header{background:rgba(8,12,20,0.5);border-color:rgba(255,255,255,0.04);}
.logo {display:flex;align-items:center;font-size:22px;font-weight:700;color:var(--primary);}
.logo img{width:44px;height:44px;margin-right:10px;border-radius:50%;object-fit:cover;}
nav ul {list-style:none;display:flex;gap:30px;}
nav ul li a {text-decoration:none;color:inherit;font-weight:500;transition:0.2s;}
nav ul li a:hover{color:var(--primary);}
.controls{margin-left:auto;}
.toggle-dark{cursor:pointer;font-size:18px;background:transparent;border:none;}

/* Main Hero */
main{padding-top:110px;}
.hero{height:90vh;display:flex;justify-content:center;align-items:center;position:relative;padding:20px;}
.hero::before{content:'';position:absolute;inset:0;background:#f0f7ff;z-index:1;border-radius:20px;}
.hero-content{position:relative;z-index:2;display:flex;flex-wrap:wrap;gap:40px;max-width:1200px;margin:auto;align-items:center;}
.hero-text{flex:1;min-width:300px;}
.hero-text h1{font-size:65px;line-height:1.2;color:#003049;margin-bottom:12px;}
.hero-text p{font-size:18px;color:#333;margin-bottom:20px;}
.primary-cta{display:inline-block;background:var(--primary);color:#fff;padding:14px 28px;border-radius:12px;font-weight:600;text-decoration:none;transition:0.3s;}
.primary-cta:hover{background:var(--primary-hover);}

.hero-image img{width:100%;max-width:450px;border-radius:20px;box-shadow:0 15px 40px rgba(0,0,0,0.15);animation:float 6s ease-in-out infinite;}
@keyframes float{0%,100%{transform:translateY(0);}50%{transform:translateY(-15px);}}


.hero-image {
  position: relative;
  flex: 1;
  min-width: 300px;
  max-width: 550px;
  overflow: hidden;
  border-radius: 20px;
  display: flex;
  justify-content: center;
  align-items: center;

  background: transparent; /* make background transparent */
  box-shadow: none;         /* remove any shadow behind card if present */
}

.slider {
  display: flex;
  transition: transform 0.6s ease-in-out;
}

.slide {
  min-width: 100%;
  flex-shrink: 0;
  object-fit: contain; /* keep true size */
  max-height: 400px;
  border-radius: 20px;
  background: transparent; /* transparent background */
  box-shadow: none;        /* remove shadow if exists */

}


/* Buttons */
.slide-btn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(0,0,0,0.4);
  color: #fff;
  border: none;
  padding: 8px 12px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 20px;
  transition: 0.3s;
}
.slide-btn:hover { background: rgba(0,0,0,0.6); }
.prev { left: 10px; }
.next { right: 10px; }

/* Dots */
.dots {
  position: absolute;
  bottom: 15px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 10px;
}

.dot {
  width: 12px;
  height: 12px;
  background: rgba(255,255,255,0.6);
  border-radius: 50%;
  cursor: pointer;
  transition: 0.3s;
}

.dot.active {
  background: var(--primary);
}

/* Sections */
.section {
  padding: 100px 20px;
  max-width: 1200px;
  margin: auto;
  text-align: center;
}

.section h2 {
  font-size: 36px;
  margin-bottom: 25px;
  color: #003049; /* default light mode color */
}

.section p {
  font-size: 18px;
  color: #444; /* default light mode color */
  line-height: 1.6;
  margin-bottom: 40px;
}

/* Cards */
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 30px;
}

.card {
  background: var(--glass-bg);
  backdrop-filter: blur(12px);
  border-radius: 16px;
  padding: 25px;
  transition: 0.3s;
  box-shadow: 0 12px 30px rgba(0,0,0,0.18);
  
}

.card:hover {
  transform: translateY(-8px);
  box-shadow: 0 16px 40px rgba(0,0,0,0.25);
}

.card img {
  width: 64px;
  height: 64px;
  margin-bottom: 15px;
}

.card h3 {
  font-size: 20px;
  margin-bottom: 10px;
  color: #003049; /* default light mode color */
}

.card p {
  color: #333; /* default light mode color */
  font-size: 16px;
}

/* --- Dark Mode Overrides --- */
body.dark .section h2,
body.dark .section p {
  color: #fff; /* lighter text for dark mode */
}
body.dark .card h3,
body.dark .card p {
  color: #003049; /* text becomes white in dark mode */
}

body.dark .card {
  background: #fff; /* darker card background for dark mode */
  box-shadow: 0 12px 30px rgba(0,0,0,0.4); /* optional: stronger shadow */
}


/* Modal */
.modal-bg{
  position: fixed;
  top:0; left:0;
  width:100%; height:100%;
  background: rgba(0,0,0,0.6);
  display:none;
  justify-content:center;
  align-items:center;
  z-index:2000;
  padding:20px;
}
.modal-bg.active{display:flex;}
.modal{
  background:#fff;
  backdrop-filter:blur(16px);
  width:var(--modal-width);
  max-width:95%;
  padding:30px;
  border-radius:16px;
  position:relative;
  box-shadow:0 20px 50px rgba(0,0,0,0.25);
  display:flex;
  flex-direction:column;
  gap:15px;
  transition:0.3s;
}
body.dark .modal{background:rgba(20,30,45,0.95);color:var(--dark-text);}
.close-btn{
  position:absolute;top:12px;right:12px;
  font-size:24px;
  cursor:pointer;
  color:#444;
  background:transparent;
  border:none;
}
.close-btn:hover{color:#000;}

.modal h2{margin-bottom:20px;text-align:center;font-size:28px;color:#003049;}
body.dark .modal h2{color:#e0e0e0;}
form{display:none;flex-direction:column;gap:12px;}
form.active{display:flex;}
.input{width:100%;padding:14px 16px;border-radius:12px;border:1px solid #c0c5d2;background:#fff;transition:0.3s;box-shadow:inset 0 2px 6px rgba(0,0,0,0.05);}
body.dark .input{background:rgba(255,255,255,0.02);border-color:rgba(255,255,255,0.08);color:var(--dark-text);}
.input:focus{border-color:var(--primary);outline:none;box-shadow:0 0 16px rgba(0,119,182,0.25);}
.btn-primary{width:100%;padding:14px;border-radius:12px;border:none;background:var(--primary);color:#fff;font-weight:700;font-size:16px;cursor:pointer;transition:0.3s;box-shadow:0 10px 30px rgba(0,119,182,0.25);}
.btn-primary:hover{background:var(--primary-hover);box-shadow:0 12px 35px rgba(0,119,182,0.35);}
.error-message{background:#ffe3e3;color:#d62828;padding:10px;border-radius:8px;font-size:0.9rem;text-align:center;margin-bottom:10px;}
.toggle-link{text-align:center;font-size:0.9rem;}
.toggle-link a{color:var(--primary);text-decoration:none;font-weight:500;}
.toggle-link a:hover{text-decoration:underline;}


/* Contact Form & Messages */
.contact-form {max-width:600px;margin:auto;display:flex;flex-direction:column;gap:15px;margin-top:20px;}
.messages-panel {display:flex;flex-direction:column;gap:15px;margin-top:20px;}
.message-card {background:rgba(255,255,255,0.6);backdrop-filter:blur(12px);padding:15px;border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,0.1);}
.message-card p {margin-bottom:5px;}
.message-card small {color:#555;}
body.dark .message-card {background:rgba(20,30,45,0.85);color:#e0e0e0;}
.success-message {color:green;text-align:center;}
.error-message {color:red;text-align:center;}
</style>
</head>
<body>
<header>
  <div class="logo"><img src="logo.jpg" alt="Retrieva">Retrieva</div>
  <nav>
    <ul>
      <li><a href="#">Home</a></li>
      <li><a href="#services">Services</a></li>
      <li><a href="#contact">Contact</a></li>
    </ul>
  </nav>
  <div class="controls">
    <button class="toggle-dark" id="toggleDark">🌙</button>
    
    
  </div>
</header>

<main>
  <!-- Hero Section -->
  <section class="hero" data-aos="fade-up">
    <div class="hero-content">
      <div class="hero-text">
        <h1>Find it. Claim it. Retrieva.</h1>
        <p>Report, track, and reclaim lost belongings effortlessly.</p>
        <a class="primary-cta" id="openLogin">Get Started</a>
      </div>
      <div class="hero-image">
  <div class="hero-image">
  <div class="slider">
    <img src="http://norsu.edu.ph/img/cover4w.jpg" alt="Lost and Found Illustration" class="slide">
    <img src="http://norsu.edu.ph/img/top-logo.png" alt="Lost Item Illustration" class="slide">
    <img src="https://3.files.edl.io/89e5/21/03/17/205832-3c86f63f-d7c6-4278-9790-82b6b95d50d8.jpg" alt="Recovered Items" class="slide">
  </div>

  <!-- Navigation Buttons -->
  <button class="slide-btn prev">&#10094;</button>
  <button class="slide-btn next">&#10095;</button>

  <!-- Dots Indicators -->
  <div class="dots">
    <span class="dot active" data-index="0"></span>
    <span class="dot" data-index="1"></span>
    <span class="dot" data-index="2"></span>
  </div>
</div>
    </div>
  </section>

  <!-- Services -->
  <section class="section" id="services" data-aos="fade-up">
    <h2>Our Services</h2>
    <div class="cards">
      <div class="card">
        <img src="https://cdn-icons-png.flaticon.com/64/2913/2913461.png" alt="Report Items">
        <h3>Report Items</h3>
        <p>Easily report lost or found items through our portal.</p>
      </div>
      <div class="card">
        <img src="https://cdn-icons-png.flaticon.com/64/2913/2913483.png" alt="Track Items">
        <h3>Track Items</h3>
        <p>Track the status of your reported items in real-time.</p>
      </div>
      <div class="card">
        <img src="https://cdn-icons-png.flaticon.com/64/2913/2913512.png" alt="Recover Quickly">
        <h3>Recover Quickly</h3>
        <p>Get notifications and reclaim your items faster.</p>
      </div>
    </div>
  </section>

 <!-- Contact Section -->
<section class="section" id="contact" data-aos="fade-up">
    <h2>Contact Admin</h2>
    <p>Reach out for support or inquiries about lost items and our services.</p>

    <!-- Contact Form -->
    <form method="POST" class="contact-form">
        <input type="text" name="name" class="input" placeholder="Your Name" required>
        <input type="email" name="email" class="input" placeholder="Your Email" required>
        <textarea name="message" class="input" rows="5" placeholder="Your Message" required></textarea>
        <button type="submit" name="contact_submit" class="btn-primary">Send Message</button>
        <?php if($contact_success) echo "<p class='success-message'>{$contact_success}</p>"; ?>
        <?php if($contact_error) echo "<p class='error-message'>{$contact_error}</p>"; ?>
    </form>

  <script>
document.addEventListener('DOMContentLoaded', () => {
  const successMsg = document.querySelector('.success-message');
  if(successMsg){
    setTimeout(() => {
      successMsg.style.transition = "opacity 0.5s";
      successMsg.style.opacity = 0;
      setTimeout(() => successMsg.remove(), 500); // remove from DOM after fade out
    }, 3000); // 3 seconds
  }
});

</script>

</section>
</main>

<!-- MODAL LOGIN/REGISTER -->
<div class="modal-bg" id="modalBg">
  <div class="modal">
    <button class="close-btn" onclick="closeModal()">×</button>

    <!-- LOGIN FORM -->
    <form id="login-form" class="<?= isActiveForm('login', $activeForm); ?>" action="login_register.php" method="POST">
      <h2>Login</h2>
     
      <?= showError($error['login']); ?>
      <input type="text" class="input" name="login_input" placeholder="Username or Email" required>
      <input type="password" class="input" name="password" placeholder="Password" required>
      <label><input type="checkbox" name="remember"> Remember Me</label>
      <button type="submit" name="login" class="btn-primary">Login</button>
      <p class="toggle-link">No account? <a href="#" onclick="switchForm('register-form')">Register</a></p>
    </form>

    <!-- REGISTER FORM -->
    <form id="register-form" class="<?= isActiveForm('register', $activeForm); ?>" action="login_register.php" method="POST">
      <h2>Register</h2>
      
      <?= showError($error['register']); ?>
      <input type="text" class="input" name="name" placeholder="Full Name" required>
      
      <!-- Username -->
      <input type="text" class="input" name="username" placeholder="Username" required>
      <span id="username-feedback" class="username-feedback"></span>
      
      <input type="email" class="input" name="email" placeholder="Email" required>
      <input type="password" class="input" name="password" placeholder="Password" required>
      
      <!-- Password Strength -->
      <div id="password-strength-wrapper">
        <div id="password-strength"></div>
      </div>
      <small id="password-text"></small>
      
      <select class="input" name="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="user">User</option>
        <option value="admin">Admin</option>
      </select>
      <button type="submit" name="register" class="btn-primary">Register</button>
      <p class="toggle-link">Already have an account? <a href="#" onclick="switchForm('login-form')">Login</a></p>
    </form>
  </div>
</div>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  // --- DARK MODE ---
  const toggleDark = document.getElementById('toggleDark');

  // Apply saved dark mode on load
  if(localStorage.getItem('darkMode') === 'enabled') {
    document.body.classList.add('dark');
    toggleDark.textContent = '☀️';
  } else {
    toggleDark.textContent = '🌙';
  }

  toggleDark.addEventListener('click', () => {
    document.body.classList.toggle('dark');
    if(document.body.classList.contains('dark')){
      localStorage.setItem('darkMode', 'enabled');
      toggleDark.textContent = '☀️';
    } else {
      localStorage.setItem('darkMode', 'disabled');
      toggleDark.textContent = '🌙';
    }
  });

  // AUTO OPEN LOGIN/REGISTER MODAL BASED ON PHP SESSION
document.addEventListener('DOMContentLoaded', () => {
    const modalBg = document.getElementById('modalBg');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');

    const activeFormFromPHP = '<?= $activeForm ?>';
    if(activeFormFromPHP === 'login' || activeFormFromPHP === 'register'){
        modalBg.classList.add('active');
        loginForm.classList.remove('active');
        registerForm.classList.remove('active');
        document.getElementById(activeFormFromPHP + '-form').classList.add('active');
    }
});


  // --- MODAL LOGIN/REGISTER ---
  const modalBg = document.getElementById('modalBg');
  const loginForm = document.getElementById('login-form');
  const registerForm = document.getElementById('register-form');
  const openLoginBtn = document.getElementById('openLogin');

  function openModal() { modalBg.classList.add('active'); }
  function closeModal() { modalBg.classList.remove('active'); }
  window.closeModal = closeModal;

  function switchForm(id) {
    loginForm.classList.remove('active');
    registerForm.classList.remove('active');
    document.getElementById(id).classList.add('active');
  }
  window.switchForm = switchForm;

  openLoginBtn.addEventListener('click', openModal);
  modalBg.addEventListener('click', e => { if(e.target === modalBg) closeModal(); });
  document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });

  // --- HERO SLIDER ---
  const slider = document.querySelector('.slider');
  const slides = document.querySelectorAll('.slide');
  const nextBtn = document.querySelector('.next');
  const prevBtn = document.querySelector('.prev');
  const dots = document.querySelectorAll('.dot');
  let current = 0;
  let startX = 0;
  let isDragging = false;

  function updateSlide() {
    slider.style.transform = `translateX(-${current * 100}%)`;
    dots.forEach(dot => dot.classList.remove('active'));
    dots[current].classList.add('active');
  }

  function nextSlide() {
    current = (current + 1) % slides.length;
    updateSlide();
  }

  function prevSlide() {
    current = (current - 1 + slides.length) % slides.length;
    updateSlide();
  }

  nextBtn.addEventListener('click', nextSlide);
  prevBtn.addEventListener('click', prevSlide);

  // Dots click
  dots.forEach(dot => {
    dot.addEventListener('click', () => {
      current = parseInt(dot.dataset.index);
      updateSlide();
    });
  });

  // Auto-slide every 5 seconds
  let slideInterval = setInterval(nextSlide, 5000);

  // Swipe gestures
  slider.addEventListener('touchstart', e => {
    startX = e.touches[0].clientX;
    isDragging = true;
  });

  slider.addEventListener('touchmove', e => {
    if(!isDragging) return;
    let moveX = e.touches[0].clientX - startX;
    slider.style.transform = `translateX(calc(-${current * 100}% + ${moveX}px))`;
  });

  slider.addEventListener('touchend', e => {
    isDragging = false;
    let endX = e.changedTouches[0].clientX;
    let diff = endX - startX;
    if(diff > 50) prevSlide();
    else if(diff < -50) nextSlide();
    else updateSlide(); // snap back if small swipe
  });

  // --- CONTACT FORM SUCCESS MESSAGE ---
  const successMsg = document.querySelector('.success-message');
  if(successMsg){
    setTimeout(() => {
      successMsg.style.transition = "opacity 0.5s";
      successMsg.style.opacity = 0;
      setTimeout(() => successMsg.remove(), 500);
    }, 3000);
  }

  // --- AOS INIT ---
  if(window.AOS) AOS.init();
});

 // --- USERNAME AJAX CHECK ---
  const usernameInput = document.querySelector('input[name="username"]');
  const usernameFeedback = document.getElementById('username-feedback');

  usernameInput?.addEventListener('input', () => {
    const username = usernameInput.value.trim();
    if(username.length < 3) {
      usernameFeedback.textContent = '';
      return;
    }
    fetch(`check_username.php?username=${username}`)
      .then(res => res.json())
      .then(data => {
        usernameFeedback.textContent = data.available ? '✅ Available' : '❌ Taken';
        usernameFeedback.style.color = data.available ? 'green' : 'red';
      });
  });

  document.addEventListener('DOMContentLoaded', () => {
  const modalBg = document.getElementById('modalBg');

  // Open modal if PHP set activeForm
  <?php if(isset($activeForm)) { ?>
    modalBg.classList.add('active');
  <?php } ?>
});

// --- PASSWORD STRENGTH METER ---
  const passwordInput = document.querySelector('input[name="password"]');
  const strengthBar = document.getElementById('password-strength');
  const strengthText = document.getElementById('password-text');  
  passwordInput?.addEventListener('input', () => {
    const password = passwordInput.value;
    let strength = 0;

    if(password.length >= 8) strength++;
    if(/[A-Z]/.test(password)) strength++;
    if(/[0-9]/.test(password)) strength++;
    if(/[\W]/.test(password)) strength++;

    switch(strength) {
      case 0:
      case 1:
        strengthBar.style.width = '25%';
        strengthBar.style.background = 'red';
        strengthText.textContent = 'Weak';
        break;
      case 2:
        strengthBar.style.width = '50%';
        strengthBar.style.background = 'orange';
        strengthText.textContent = 'Fair';
        break;
      case 3:
        strengthBar.style.width = '75%';
        strengthBar.style.background = 'yellowgreen';
        strengthText.textContent = 'Good';
        break;
      case 4:
        strengthBar.style.width = '100%';
        strengthBar.style.background = 'green';
        strengthText.textContent = 'Strong';
        break;
    }
  });


  document.addEventListener('DOMContentLoaded', () => {
  // Select all messages
  const messages = document.querySelectorAll('.success-message, .error-message');

  messages.forEach(msg => {
    setTimeout(() => {
      // fade out
      msg.style.transition = "opacity 0.5s";
      msg.style.opacity = 0;
      // remove from DOM after fade
      setTimeout(() => msg.remove(), 500);
    }, 3000); // <-- 3 seconds delay before fade
  });
});

</script>

</body>
</html>
