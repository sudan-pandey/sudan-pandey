<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// index.php - Main Platform Landing Page
// ==========================================

$active_nav = 'home';
$page_title = "No-Code Storefront Builder for Small Businesses";
require_once 'includes/db.php';

// Fetch registered businesses to display in dynamic storefront list
$sql_stores = "SELECT b.id, b.name, b.description, b.theme, u.username
               FROM businesses b
               JOIN users u ON b.user_id = u.id
               ORDER BY b.created_at DESC LIMIT 6";
$result_stores = mysqli_query($conn, $sql_stores);

include_once 'includes/header.php';
?>

<!-- Hero Section -->
<section style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; padding: 80px 40px; border-radius: 12px; margin-bottom: 60px; text-align: center; position: relative; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.3);">
    <div style="position: relative; z-index: 2; max-width: 850px; margin: 0 auto;">
        <span style="background-color: rgba(255, 255, 255, 0.2); color: white; padding: 6px 16px; border-radius: 50px; font-size: 0.85rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-bottom: 20px;">
            🇳🇵 Made for Local Nepali Entrepreneurs
        </span>
        <h1 style="color: white; font-size: 3rem; font-weight: 800; line-height: 1.2; margin-bottom: 20px; letter-spacing: -1px;">
            Create Your Professional Online Store Without Coding
        </h1>
        <p style="font-size: 1.25rem; color: rgba(255, 255, 255, 0.9); margin-bottom: 35px; font-weight: 400; max-width: 700px; margin-left: auto; margin-right: auto;">
            Launch your e-commerce storefront in seconds. Just enter your shop details, upload products, and start receiving orders instantly. Absolutely simple and free.
        </p>
        <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
            <a href="register.php" class="btn btn-secondary" style="padding: 14px 28px; font-size: 1.05rem; background-color: #f8fafc; color: #1e3a8a; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                🚀 Build Your Free Store
            </a>
            <a href="#how-it-works" class="btn btn-outline" style="padding: 14px 28px; font-size: 1.05rem; border-color: white; color: white;">
                Learn How It Works
            </a>
        </div>
    </div>
</section>

<!-- Stats Showcase -->
<section style="margin-bottom: 70px; text-align: center;">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3>3+</h3>
                <p>Built-in Themes</p>
            </div>
            <div class="stat-icon">🎨</div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>100%</h3>
                <p>No-Code Simple</p>
            </div>
            <div class="stat-icon">⚡</div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>Zero</h3>
                <p>Setup Cost</p>
            </div>
            <div class="stat-icon">💰</div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3>10x</h3>
                <p>Digital Growth</p>
            </div>
            <div class="stat-icon">📈</div>
        </div>
    </div>
</section>

<!-- Discover Local Stores Section -->
<section style="margin-bottom: 80px;">
    <div style="text-align: center; margin-bottom: 45px;">
        <h2 style="font-size: 2.2rem; font-weight: 800;">🌐 Explore Live Local Stores</h2>
        <p style="color: var(--light-text); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">
            Every single one of these online shops was created instantly by business owners using our platform with no technical help!
        </p>
    </div>

    <div class="grid">
        <?php if (mysqli_num_rows($result_stores) > 0): ?>
            <?php while ($store = mysqli_fetch_assoc($result_stores)): ?>
                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <span class="badge badge-confirmed" style="background-color: #eff6ff; color: #2563eb; padding: 4px 10px; font-size: 0.75rem; font-weight: 700; border-radius: 50px;">
                                Theme: <?php echo ucfirst($store['theme']); ?>
                            </span>
                            <span style="font-size: 0.85rem; color: var(--light-text);">@<?php echo db_escape_html($store['username']); ?></span>
                        </div>
                        <h3 style="font-size: 1.35rem; margin-bottom: 10px;"><?php echo db_escape_html($store['name']); ?></h3>
                        <p style="color: var(--light-text); font-size: 0.95rem; margin-bottom: 20px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; height: 65px;">
                            <?php echo db_escape_html($store['description']); ?>
                        </p>
                    </div>
                    <div>
                        <a href="store.php?business=<?php echo $store['id']; ?>" target="_blank" class="btn btn-primary" style="width: 100%; padding: 10px; text-align: center; display: block;">
                            🛍️ Visit Storefront
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; background: white; border-radius: 8px; border: 1px dashed var(--border-color);">
                <p style="color: var(--light-text); font-size: 1.1rem;">No stores registered yet. Be the first to build yours!</p>
                <a href="register.php" class="btn btn-primary" style="margin-top: 15px;">Create My Shop</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" style="background-color: var(--white); padding: 60px 40px; border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 80px; box-shadow: var(--box-shadow);">
    <div style="text-align: center; margin-bottom: 50px;">
        <h2 style="font-size: 2.2rem; font-weight: 800;">⚡ Launch Your Shop In 3 Easy Steps</h2>
        <p style="color: var(--light-text); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Creating a professional online presence is as simple as filling out a registration form.</p>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px;">
        <div style="text-align: center;">
            <div style="width: 70px; height: 70px; background-color: rgba(59, 130, 246, 0.1); color: #3b82f6; font-size: 2rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin: 0 auto 20px; font-weight: bold;">1</div>
            <h3 style="font-size: 1.25rem; margin-bottom: 10px;">Register Your Account</h3>
            <p style="color: var(--light-text); font-size: 0.95rem;">Enter your basic business information, shop name, and email. Your account and customized shop sub-URL will be created immediately.</p>
        </div>
        <div style="text-align: center;">
            <div style="width: 70px; height: 70px; background-color: rgba(16, 185, 129, 0.1); color: #10b981; font-size: 2rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin: 0 auto 20px; font-weight: bold;">2</div>
            <h3 style="font-size: 1.25rem; margin-bottom: 10px;">Customize and Add Products</h3>
            <p style="color: var(--light-text); font-size: 0.95rem;">Upload your logo, banner, configure social links, select from three gorgeous themes, and list your product catalog with images, descriptions, and pricing.</p>
        </div>
        <div style="text-align: center;">
            <div style="width: 70px; height: 70px; background-color: rgba(139, 92, 246, 0.1); color: #8b5cf6; font-size: 2rem; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin: 0 auto 20px; font-weight: bold;">3</div>
            <h3 style="font-size: 1.25rem; margin-bottom: 10px;">Accept Order Requests</h3>
            <p style="color: var(--light-text); font-size: 0.95rem;">Customers browse your catalog, add items to their local cart, and place cash-on-delivery orders. You manage status right in your dashboard.</p>
        </div>
    </div>
</section>

<!-- Beautiful Built-in Themes Preview -->
<section style="margin-bottom: 80px;">
    <div style="text-align: center; margin-bottom: 45px;">
        <h2 style="font-size: 2.2rem; font-weight: 800;">🎨 Beautiful Distinctive Built-in Themes</h2>
        <p style="color: var(--light-text); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Switch themes in one click from your control panel. No CSS editing required.</p>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px;">
        <div class="card" style="border-top: 5px solid #1e3a8a;">
            <h3 style="font-size: 1.3rem; margin-bottom: 5px; color: #1e3a8a;">📜 Theme 1: Classic</h3>
            <p style="color: var(--light-text); font-size: 0.9rem; margin-bottom: 15px;">Traditional look with warm colors and beautiful serif headers.</p>
            <div style="background-color: #fdfbf7; border: 1px solid #cbd5e1; padding: 15px; border-radius: 4px; font-family: Georgia, serif;">
                <div style="border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 10px; font-weight: bold; color: #1e3a8a;">LAKESIDE TRADERS</div>
                <div style="font-size: 0.9rem; margin-bottom: 5px; font-weight: 700;">Handcrafted Singing Bowl Set</div>
                <div style="color: #b45309; font-size: 0.85rem; font-weight: bold; font-family: sans-serif;">NPR 6,500.00</div>
            </div>
        </div>

        <div class="card" style="border-top: 5px solid #3b82f6;">
            <h3 style="font-size: 1.3rem; margin-bottom: 5px; color: #3b82f6;">🚀 Theme 2: Modern</h3>
            <p style="color: var(--light-text); font-size: 0.9rem; margin-bottom: 15px;">High-contrast layout, rounded inputs, bold fonts, active grid lines.</p>
            <div style="background-color: #f8fafc; border: 1px solid #3b82f6; padding: 15px; border-radius: 12px; font-family: sans-serif;">
                <div style="background-color: rgba(59,130,246,0.1); color: #3b82f6; padding: 5px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: bold; display: inline-block; margin-bottom: 10px;">Tech-Hub Store</div>
                <div style="font-size: 0.9rem; margin-bottom: 5px; font-weight: 800;">Everest Blend Coffee</div>
                <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">NPR 850.00</div>
            </div>
        </div>

        <div class="card" style="border-top: 5px solid #111111;">
            <h3 style="font-size: 1.3rem; margin-bottom: 5px; color: #111111;">🎯 Theme 3: Minimal</h3>
            <p style="color: var(--light-text); font-size: 0.9rem; margin-bottom: 15px;">Monochrome, clean borders, minimal layouts, boutique styling.</p>
            <div style="background-color: #ffffff; border: 1px solid #e5e5e5; padding: 15px; font-family: sans-serif; letter-spacing: 1px;">
                <div style="text-transform: uppercase; font-size: 0.8rem; border-bottom: 1px solid #000; padding-bottom: 5px; margin-bottom: 10px;">Elegance Boutique</div>
                <div style="font-size: 0.85rem; text-transform: uppercase; margin-bottom: 5px;">Pure Cashmere Shawl</div>
                <div style="font-weight: 500; font-size: 0.9rem;">NPR 7,500</div>
            </div>
        </div>
    </div>
</section>

<!-- Client Testimonials -->
<section style="margin-bottom: 80px; background-color: #f1f5f9; padding: 60px 40px; border-radius: 12px; border: 1px solid var(--border-color);">
    <div style="text-align: center; margin-bottom: 45px;">
        <h2 style="font-size: 2.1rem; font-weight: 800;">💬 What Local Store Owners Say</h2>
        <p style="color: var(--light-text); font-size: 1.1rem; max-width: 600px; margin: 10px auto 0;">Real feedback from sellers who built their stores on our platform.</p>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;">
        <div class="card" style="background-color: white; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <p style="font-style: italic; color: var(--dark-text); font-size: 0.95rem; margin-bottom: 20px;">"I had absolutely no idea about web programming, but using this platform, I was able to create an online storefront for Pokhara Handicrafts in minutes. Customers can see all products and directly submit order details. Cash on Delivery is perfect for our city!"</p>
            <h4 style="margin-bottom: 2px; font-size: 1rem;">Niranjan Gurung</h4>
            <p style="color: var(--light-text); font-size: 0.85rem;">Founder, Pokhara Handicrafts</p>
        </div>

        <div class="card" style="background-color: white; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <p style="font-style: italic; color: var(--dark-text); font-size: 0.95rem; margin-bottom: 20px;">"Selling Jumla Organic Red Rice and Mustang apples online was a dream. Real web developers requested huge amounts of money. This tool is free, procedural, super fast, and easy for non-programmers like me to manage!"</p>
            <h4 style="margin-bottom: 2px; font-size: 1rem;">Arun Thapa</h4>
            <p style="color: var(--light-text); font-size: 0.85rem;">Owner, Himalayan Organic Store</p>
        </div>

        <div class="card" style="background-color: white; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
            <p style="font-style: italic; color: var(--dark-text); font-size: 0.95rem; margin-bottom: 20px;">"My Dhaka clothing collection needed a classy digital showcase. The Modern and Classic themes look so professional. I can upload new arrivals on my phone and change the pricing instantly. Highly recommended!"</p>
            <h4 style="margin-bottom: 2px; font-size: 1rem;">Sita Shrestha</h4>
            <p style="color: var(--light-text); font-size: 0.85rem;">Owner, Local Fashion House</p>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section style="background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%); color: white; padding: 60px; border-radius: 12px; text-align: center; margin-bottom: 30px;">
    <h2 style="color: white; font-size: 2.2rem; font-weight: 800; margin-bottom: 15px;">Ready to Take Your Business Online?</h2>
    <p style="color: #cbd5e1; font-size: 1.15rem; max-width: 600px; margin: 0 auto 30px;">Join hundreds of small local businesses in Nepal. Launch your free storefront today.</p>
    <a href="register.php" class="btn btn-primary" style="padding: 14px 35px; font-size: 1.1rem; border-radius: 50px;">🚀 Register and Setup My Store Now</a>
</section>

<?php include_once 'includes/footer.php'; ?>
