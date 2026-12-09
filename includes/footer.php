</main>

<?php $footerCategories = get_categories($pdo); ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <a href="index.php" class="brand brand--light">
                <span class="brand__mark"><i class="fa-solid fa-recycle"></i></span>
                <span class="brand__text">Re<b>Market</b></span>
            </a>
            <p>ReMarket is a trusted second hand marketplace where people buy and sell pre-loved products locally. Give things a second life, save money and reduce waste.</p>
            <div class="socials">
                <a href="#" aria-label="Facebook" onclick="return false;"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram" onclick="return false;"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" aria-label="X / Twitter" onclick="return false;"><i class="fa-brands fa-x-twitter"></i></a>
                <a href="#" aria-label="LinkedIn" onclick="return false;"><i class="fa-brands fa-linkedin-in"></i></a>
            </div>
        </div>

        <div class="footer-col">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="listings.php">Browse Ads</a></li>
                <li><a href="post-ad.php">Post Your Ad</a></li>
                <li><a href="my-ads.php">My Ads</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact Us</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Categories</h4>
            <ul>
                <?php foreach ($footerCategories as $c): ?>
                    <li><a href="listings.php?category=<?= (int) $c['id'] ?>"><?= e($c['category_name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact</h4>
            <ul class="footer-contact">
                <li><i class="fa-solid fa-location-dot"></i> 21, Vijay Nagar, Indore, Madhya Pradesh 452010</li>
                <li><i class="fa-solid fa-phone"></i> <a href="tel:+919876500000">+91 98765 00000</a></li>
                <li><i class="fa-solid fa-envelope"></i> <a href="mailto:support@remarket.example">support@remarket.example</a></li>
                <li><i class="fa-regular fa-clock"></i> Mon – Sat, 9:00 AM – 6:00 PM</li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom__inner">
            <span>&copy; <?= date('Y') ?> ReMarket – Second Hand Marketplace. All rights reserved.</span>
            <span>Sample product photos: <a href="https://commons.wikimedia.org" target="_blank" rel="noopener noreferrer" style="color:#5eead4">Wikimedia Commons</a> (free licences)</span>
        </div>
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>
