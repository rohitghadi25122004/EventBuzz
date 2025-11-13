<!-- Footer -->
<footer>
    <style>
        /* Footer Global Styling */
        footer {
            width: 100%;
            background: linear-gradient(to right, #00093c, #2d0b00);
            color: #fff;
            padding: 30px 20px 15px; /* Reduced Padding */
            border-top-left-radius: 125px;
            font-family: 'Poppins', sans-serif;
            line-height: 1.4; /* Reduced Line Height */
        }

        /* Footer Content Layout */
        .footer-content {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 Vertical Sections */
            gap: 20px; /* Reduced Gap */
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Footer Sections */
        .footer-section {
            display: flex;
            flex-direction: column;
        }

        .footer-section h3 {
            margin-bottom: 10px; /* Reduced Space */
            font-size: 16px; /* Smaller Title */
            color: #2fd7aa; /* Section Title Color */
        }

        /* Footer Links Styling */
        .footer-links a {
            color: white;
            text-decoration: none;
            margin-bottom: 3px; /* Reduced Space Between Links */
            font-size: 14px; /* Smaller Link Text */
            transition: color 0.3s ease;
        }

        .footer-links a:hover {
            color: #2fd7aa;
        }

        /* Social Media Icons */
        .social-media a img {
            width: 30px; /* Smaller Icon */
            height: 30px;
            border-radius: 50%;
            margin-right: 5px; /* Reduced Space */
            transition: transform 0.3s ease;
        }

        .social-media a:hover img {
            transform: scale(1.1);
        }

        /* Footer Bottom Text */
        .footer-bottom {
            text-align: center;
            margin-top: 20px; /* Reduced Space */
            font-size: 12px; /* Smaller Font */
            border-top: 1px solid #767676;
            padding-top: 8px; /* Reduced Padding */
        }

        /* Underline Animation */
        .footer-links a::after {
            content: "";
            display: block;
            width: 0;
            height: 2px;
            background: #2fd7aa;
            transition: width 0.3s ease-in-out;
        }

        .footer-links a:hover::after {
            width: 100%;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .footer-content {
                grid-template-columns: 1fr; /* Stack sections vertically */
                text-align: center;
            }

            .social-media a img {
                margin: 3px; /* Adjust spacing */
            }
        }
    </style>

    <!-- Footer Content -->
    <div class="footer-content">

        <!-- Quick Links Section -->
        <div class="footer-section footer-links">
            <h3>Quick Links</h3>
            <a href="AboutUs.php">About Us</a>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Help & Support</a>
        </div>

        <!-- Social Media Section -->
        <div class="footer-section social-media">
            <h3>Social Media</h3>
            <a href="https://www.facebook.com/">
                <img src="aseets/fb.png" alt="Facebook">
            </a>
            <a href="https://x.com/?lang=en&mx=2">
                <img src="aseets/tw.png" alt="Twitter">
            </a>
            <a href="https://www.instagram.com/">
                <img src="aseets/ins.png" alt="Instagram">
            </a>
        </div>

        <!-- About Us Section -->
        <div class="footer-section">
            <h3>About LocalBuzzz</h3>
            <p>LocalBuzzz is your one-stop platform for discovering local events, engaging with your community, and staying updated with the latest happenings around you.</p>
        </div>

    </div>

    <!-- Footer Bottom Section -->
    <div class="footer-bottom">
        <p>&copy; 2025 LocalBuzzz. All rights reserved.</p>
    </div>
</footer>
