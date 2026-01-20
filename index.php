<?php
require_once 'config.php';

// Initialize database on first run
initializeDatabase();

// Handle event form submission
$formSubmitted = false;
$successMessage = '';
$errorMessage = '';

// Handle contact form submission
$contactFormSubmitted = false;
$contactSuccessMessage = '';
$contactErrorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if it's a contact form submission
    if (isset($_POST['contactForm'])) {
        $contactName = htmlspecialchars(trim($_POST['contactName'] ?? ''));
        $contactEmail = filter_var(trim($_POST['contactEmail'] ?? ''), FILTER_SANITIZE_EMAIL);
        $contactSubject = htmlspecialchars(trim($_POST['contactSubject'] ?? ''));
        $contactMessage = htmlspecialchars(trim($_POST['contactMessage'] ?? ''));
        
        if (empty($contactName) || empty($contactEmail) || empty($contactMessage)) {
            $contactErrorMessage = 'Please fill in all required fields.';
        } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $contactErrorMessage = 'Please enter a valid email address.';
        } else {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("INSERT INTO contact_submissions (name, email, subject, message) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $contactName, $contactEmail, $contactSubject, $contactMessage);
                
                if ($stmt->execute()) {
                    $contactFormSubmitted = true;
                    $contactSuccessMessage = 'Thank you for your message! We will get back to you soon.';
                } else {
                    $contactErrorMessage = 'Sorry, there was an error submitting your message. Please try again.';
                }
                $stmt->close();
                $conn->close();
            } else {
                // Fallback to file storage if database fails
                $contactData = [
                    'name' => $contactName,
                    'email' => $contactEmail,
                    'subject' => $contactSubject,
                    'message' => $contactMessage,
                    'submitted_at' => date('Y-m-d H:i:s')
                ];
                
                $contactFile = 'submissions/' . date('Y-m-d') . '_contacts.json';
                if (!file_exists('submissions')) {
                    mkdir('submissions', 0777, true);
                }
                
                $existingContacts = [];
                if (file_exists($contactFile)) {
                    $existingContacts = json_decode(file_get_contents($contactFile), true) ?: [];
                }
                
                $existingContacts[] = $contactData;
                file_put_contents($contactFile, json_encode($existingContacts, JSON_PRETTY_PRINT));
                
                $contactFormSubmitted = true;
                $contactSuccessMessage = 'Thank you for your message! We will get back to you soon.';
            }
        }
    } else {
        // Handle event form submission
        $clientName = htmlspecialchars(trim($_POST['clientName'] ?? ''));
        $clientEmail = filter_var(trim($_POST['clientEmail'] ?? ''), FILTER_SANITIZE_EMAIL);
        $clientPhone = htmlspecialchars(trim($_POST['clientPhone'] ?? ''));
        $eventType = htmlspecialchars(trim($_POST['eventType'] ?? ''));
        $bestCallTime = htmlspecialchars(trim($_POST['bestCallTime'] ?? ''));
        $preferredDay = htmlspecialchars(trim($_POST['preferredDay'] ?? ''));
        
        // Validate required fields
        if (empty($clientName) || empty($clientEmail) || empty($clientPhone) || empty($eventType)) {
            $errorMessage = 'Please fill in all required fields.';
        } elseif (!filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Please enter a valid email address.';
        } else {
            // Collect all form data for JSON storage
            $formData = [];
            foreach ($_POST as $key => $value) {
                if (!in_array($key, ['clientName', 'clientEmail', 'clientPhone', 'eventType', 'bestCallTime', 'preferredDay'])) {
                    $formData[$key] = is_array($value) ? implode(', ', $value) : htmlspecialchars(trim($value));
                }
            }
            $formDataJson = json_encode($formData);
            
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("INSERT INTO event_submissions (client_name, client_email, client_phone, event_type, best_call_time, preferred_day, form_data) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $clientName, $clientEmail, $clientPhone, $eventType, $bestCallTime, $preferredDay, $formDataJson);
                
                if ($stmt->execute()) {
                    $formSubmitted = true;
                    $successMessage = 'Thank you! We have received your requirements and will contact you soon.';
                } else {
                    $errorMessage = 'Sorry, there was an error submitting your form. Please try again.';
                }
                $stmt->close();
                $conn->close();
            } else {
                // Fallback to file storage if database fails
                $formData = [
                    'client_name' => $clientName,
                    'client_email' => $clientEmail,
                    'client_phone' => $clientPhone,
                    'event_type' => $eventType,
                    'best_call_time' => $bestCallTime,
                    'preferred_day' => $preferredDay,
                    'submitted_at' => date('Y-m-d H:i:s')
                ];
                
                foreach ($_POST as $key => $value) {
                    if (!in_array($key, ['clientName', 'clientEmail', 'clientPhone', 'eventType', 'bestCallTime', 'preferredDay'])) {
                        $formData[$key] = is_array($value) ? implode(', ', $value) : htmlspecialchars(trim($value));
                    }
                }
                
                $dataFile = 'submissions/' . date('Y-m-d') . '_submissions.json';
                if (!file_exists('submissions')) {
                    mkdir('submissions', 0777, true);
                }
                
                $existingData = [];
                if (file_exists($dataFile)) {
                    $existingData = json_decode(file_get_contents($dataFile), true) ?: [];
                }
                
                $existingData[] = $formData;
                file_put_contents($dataFile, json_encode($existingData, JSON_PRETTY_PRINT));
                
                $formSubmitted = true;
                $successMessage = 'Thank you! We have received your requirements and will contact you soon.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wedding Moments - Capturing Your Special Day | Premium Photography</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;900&family=Cormorant+Garamond:wght@300;400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-pattern"></div>
        <div class="hero-overlay"></div>
        <div class="floating-elements">
            <div class="floating-element"></div>
            <div class="floating-element"></div>
            <div class="floating-element"></div>
        </div>
        <div class="hero-content">
            <div class="hero-badge">Est. 2009</div>
            <h1 class="hero-title">
                <span class="title-line">Wedding</span>
                <span class="title-line highlight">Moments</span>
            </h1>
            <p class="hero-subtitle">Capturing Life's Most Precious Memories</p>
            <p class="hero-years">15 Years of Excellence in Photography</p>
            <div class="hero-divider">
                <div class="divider-line"></div>
                <div class="divider-diamond"></div>
                <div class="divider-line"></div>
            </div>
            <p class="hero-description">Where every moment becomes a timeless masterpiece</p>
        </div>
        <div class="scroll-indicator">
            <span>Discover</span>
            <div class="arrow"></div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about">
        <div class="container">
            <div class="section-header">
                <span class="section-number">01</span>
                <h2>Our Story</h2>
                <div class="section-divider">
                    <div class="divider-line"></div>
                    <div class="divider-diamond"></div>
                    <div class="divider-line"></div>
                </div>
            </div>
            <div class="about-content">
                <p class="about-text">
                    For over <strong>15 years</strong>, Wedding Moments has been dedicated to capturing the essence of your most important celebrations. 
                    With a passion for storytelling and an eye for detail, we transform your special moments into breathtaking visual narratives 
                    that will be cherished for generations to come.
                </p>
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-icon">✨</div>
                        <div class="stat-number">15+</div>
                        <div class="stat-label">Years of Excellence</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">📸</div>
                        <div class="stat-number">1000+</div>
                        <div class="stat-label">Events Captured</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">🏆</div>
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Award-Winning Photographers</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services">
        <div class="container">
            <div class="section-header">
                <span class="section-number">02</span>
                <h2>Our Services</h2>
                <div class="section-divider">
                    <div class="divider-line"></div>
                    <div class="divider-diamond"></div>
                    <div class="divider-line"></div>
                </div>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">💒</div>
                    <h3>Weddings</h3>
                    <p>Complete wedding coverage from ceremony to reception with artistic precision</p>
                    <div class="service-overlay"></div>
                </div>
                <div class="service-card">
                    <div class="service-icon">🎉</div>
                    <h3>Engagements</h3>
                    <p>Romantic engagement sessions in stunning locations that tell your love story</p>
                    <div class="service-overlay"></div>
                </div>
                <div class="service-card">
                    <div class="service-icon">👶</div>
                    <h3>Maternity</h3>
                    <p>Celebrate the beautiful journey of expecting a new life with elegance</p>
                    <div class="service-overlay"></div>
                </div>
                <div class="service-card">
                    <div class="service-icon">🎂</div>
                    <h3>Birthdays</h3>
                    <p>Milestone celebrations and special occasions captured with joy and style</p>
                    <div class="service-overlay"></div>
                </div>
                <div class="service-card">
                    <div class="service-icon">🏢</div>
                    <h3>Corporate Events</h3>
                    <p>Professional coverage for business gatherings with sophisticated flair</p>
                    <div class="service-overlay"></div>
                </div>
                <div class="service-card">
                    <div class="service-icon">🎓</div>
                    <h3>Graduations</h3>
                    <p>Capture academic achievements and celebrations with pride and dignity</p>
                    <div class="service-overlay"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="container">
            <div class="section-header">
                <span class="section-number">03</span>
                <h2>Get In Touch</h2>
                <div class="section-divider">
                    <div class="divider-line"></div>
                    <div class="divider-diamond"></div>
                    <div class="divider-line"></div>
                </div>
                <p class="contact-description">Ready to capture your special moments? We'd love to hear from you.</p>
            </div>
            
            <div class="contact-content">
                <div class="contact-info">
                    <div class="info-card">
                        <div class="info-icon">📍</div>
                        <h3>Our Location</h3>
                        <p>45, Usman Road, T. Nagar<br>Chennai, Tamil Nadu 600017<br>India</p>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">📞</div>
                        <h3>Phone</h3>
                        <p><a href="tel:+914442345678">+91 44 4234 5678</a><br><a href="tel:+919876543210">+91 98765 43210</a></p>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">✉️</div>
                        <h3>Email</h3>
                        <p><a href="mailto:info@weddingmoments.com">info@weddingmoments.com</a><br><a href="mailto:bookings@weddingmoments.com">bookings@weddingmoments.com</a></p>
                    </div>
                    <div class="info-card">
                        <div class="info-icon">🕒</div>
                        <h3>Business Hours</h3>
                        <p>Monday - Friday: 9:00 AM - 7:00 PM<br>Saturday: 10:00 AM - 5:00 PM<br>Sunday: By Appointment</p>
                    </div>
                </div>
                
                <div class="contact-form-wrapper">
                    <?php if ($contactFormSubmitted): ?>
                        <div class="contact-success-message">
                            <div class="success-icon">✓</div>
                            <h3>Message Sent!</h3>
                            <p><?php echo $contactSuccessMessage; ?></p>
                            <button onclick="location.reload()" class="submit-btn" style="margin-top: 20px; max-width: 200px; margin-left: auto; margin-right: auto;">Send Another Message</button>
                        </div>
                    <?php else: ?>
                        <form class="contact-form" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>#contact">
                            <input type="hidden" name="contactForm" value="1">
                            <?php if ($contactErrorMessage): ?>
                                <div class="error-message"><?php echo $contactErrorMessage; ?></div>
                            <?php endif; ?>
                            <div class="form-group">
                                <label for="contactName">Your Name <span style="color: red;">*</span></label>
                                <input type="text" id="contactName" name="contactName" required>
                            </div>
                            <div class="form-group">
                                <label for="contactEmail">Email Address <span style="color: red;">*</span></label>
                                <input type="email" id="contactEmail" name="contactEmail" required>
                            </div>
                            <div class="form-group">
                                <label for="contactSubject">Subject</label>
                                <input type="text" id="contactSubject" name="contactSubject" placeholder="Optional">
                            </div>
                            <div class="form-group">
                                <label for="contactMessage">Message <span style="color: red;">*</span></label>
                                <textarea id="contactMessage" name="contactMessage" rows="6" required></textarea>
                            </div>
                            <button type="submit" class="submit-btn">Send Message</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="map-container">
                <h3 class="map-title">Find Us</h3>
                <div class="map-wrapper">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15551.234567890!2d80.23456789012345!3d13.04123456789012!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3a5266a1b2c3d4e5%3A0xf6g7h8i9j0k1l2m!2sUsman+Road%2C+T+Nagar%2C+Chennai%2C+Tamil+Nadu+600017!5e0!3m2!1sen!2sin!4v1234567890123!5m2!1sen!2sin" 
                        width="100%" 
                        height="450" 
                        style="border:0; border-radius: 15px;" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <h3>Wedding Moments</h3>
                    <p>15 Years of Capturing Life's Precious Moments</p>
                    <div class="social-links">
                        <a href="#" class="social-link" aria-label="Facebook">📘</a>
                        <a href="#" class="social-link" aria-label="Instagram">📷</a>
                        <a href="#" class="social-link" aria-label="Twitter">🐦</a>
                        <a href="#" class="social-link" aria-label="LinkedIn">💼</a>
                    </div>
                </div>
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#contact">Contact</a></li>
                        <li><a href="#gallery">Gallery</a></li>
                        <li><a href="admin/login.php" style="color: var(--primary-gold);">Admin Panel</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact Info</h4>
                    <p>📍 45, Usman Road, T. Nagar<br>Chennai, Tamil Nadu 600017</p>
                    <p>📞 <a href="tel:+914442345678">+91 44 4234 5678</a></p>
                    <p>✉️ <a href="mailto:info@weddingmoments.com">info@weddingmoments.com</a></p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Wedding Moments. All rights reserved.</p>
                <p>Established 2009 | Premium Photography Services</p>
            </div>
        </div>
    </footer>

    <!-- Popup Form Modal -->
    <div id="formModal" class="modal <?php echo (!$formSubmitted && !isset($_GET['submitted'])) ? 'show' : ''; ?>">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <div class="modal-header-pattern"></div>
                <h2>Tell Us About Your Event</h2>
                <p>Help us understand your requirements so we can provide the perfect photography experience</p>
            </div>
            <?php if ($formSubmitted || isset($_GET['submitted'])): ?>
                <div class="success-message">
                    <div class="success-icon">✓</div>
                    <h2>Thank You!</h2>
                    <p>We've received your requirements. Our team will contact you soon.</p>
                    <button onclick="window.location.href='<?php echo strtok($_SERVER["REQUEST_URI"], '?'); ?>'" class="submit-btn">Close</button>
                </div>
            <?php else: ?>
                <?php if ($errorMessage): ?>
                    <div class="error-message"><?php echo $errorMessage; ?></div>
                <?php endif; ?>
                <form id="eventForm" class="event-form" method="POST" action="">
                    <!-- Dynamic form fields will be inserted here -->
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
