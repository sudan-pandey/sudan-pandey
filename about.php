<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// about.php - About the Project
// ==========================================

$active_nav = 'about';
$page_title = "About This Project - TU BCA Curriculum";
require_once 'includes/db.php';

include_once 'includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto 50px;" class="animate-fade-in">
    <div style="text-align: center; margin-bottom: 40px;">
        <h1 style="font-size: 2.5rem; font-weight: 800; color: var(--secondary-color);">📚 About the Project</h1>
        <p style="color: var(--light-text); font-size: 1.15rem; margin-top: 10px;">A Full-Stack Web Application designed and built in accordance with the Tribhuvan University Bachelor in Computer Applications (BCA) 4th Semester Project guidelines.</p>
    </div>

    <!-- Brief Introduction -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="font-size: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 8px; margin-bottom: 15px;">🚀 Project Concept</h2>
        <p style="font-size: 1.05rem; margin-bottom: 15px;">
            The <strong>No-Code E-Commerce Website Builder for Small Local Businesses</strong> is an innovative web platform built to empower micro-merchants, local shop owners, and home sellers in Nepal.
        </p>
        <p style="font-size: 1.05rem; margin-bottom: 15px;">
            Instead of spending huge budgets on hiring developers, buying domains, or dealing with complicated hosting configurations, a non-technical entrepreneur can register on this platform, type in their shop description, select a theme, and immediately get a custom storefront link like:
            <code style="background-color: #f1f5f9; padding: 4px 8px; border-radius: 4px; font-weight: bold; color: var(--danger-color); font-size: 0.95rem;">store.php?business=1</code>.
        </p>
    </div>

    <!-- Constraints and Architecture -->
    <div class="card" style="margin-bottom: 30px; border-left: 5px solid var(--warning-color);">
        <h2 style="font-size: 1.5rem; margin-bottom: 15px;">🧱 Constraints & Compliance</h2>
        <p style="font-size: 1.05rem; margin-bottom: 15px;">
            To satisfy the rigid constraints of academic evaluations under Tribhuvan University's BCA practical guidelines, this system is engineered with the following unique strict architectural constraints:
        </p>
        <ul style="padding-left: 20px; line-height: 1.8; font-size: 1rem; color: var(--dark-text);">
            <li><strong>Procedural PHP Only:</strong> Built strictly using structural code, include/require blocks, and MySQLi procedures. No OOP, custom classes, extends, traits, or namespaces are used. This ensures absolute transparency and beginner-friendliness for university students.</li>
            <li><strong>No Heavy External CSS/JS Frameworks:</strong> Completely free from Tailwind, Bootstrap, jQuery, React, Vue, or Angular. Custom responsive layouts are written purely in hand-crafted CSS and vanilla DOM JavaScript.</li>
            <li><strong>No Composer/Third-party dependencies:</strong> Relies only on PHP built-in features, session handlers, and raw file system upload capabilities.</li>
            <li><strong>Prepared Statements (MySQLi):</strong> Safeguarded against SQL Injection vectors using parameter binding for all insert/update/delete operations.</li>
        </ul>
    </div>

    <!-- Features Overview -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="font-size: 1.5rem; border-bottom: 2px solid var(--success-color); padding-bottom: 8px; margin-bottom: 15px;">⭐ Core Modules Implemented</h2>
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">👥 User Authentication</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">Secure owner login/registration, password hashing via password_hash(), and robust procedural sessions.</p>
            </div>
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">🏢 Profile & Theme Selection</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">Business details CRUD operations, logo/banner image uploads, and on-the-fly toggling between Classic, Modern, and Minimal themes.</p>
            </div>
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">🛍️ Product & Category CRUD</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">Owner-specific dynamic categories and products with price, description, and photo uploader.</p>
            </div>
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">🛒 Storefront, Cart & Orders</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">Multi-tenancy single storefront page, store-specific customer cart via PHP Sessions, and full order lifecycle tracking.</p>
            </div>
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">🛡️ Security Guards</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">Output escaping via htmlspecialchars, prepared statements, file uploader validations, and protected directories.</p>
            </div>
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 5px;">🛠️ Comprehensive Admin Panel</h4>
                <p style="font-size: 0.95rem; color: var(--light-text);">A centralized portal for platform administrators to monitor general stats, manage users, and moderate inappropriate stores.</p>
            </div>
        </div>
    </div>

    <!-- Academic Sign-off -->
    <div style="background-color: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 25px; text-align: center;">
        <p style="font-size: 0.95rem; font-weight: 600; color: var(--secondary-color);">Tribhuvan University - BCA 4th Semester Project Demonstration</p>
        <p style="color: var(--light-text); font-size: 0.85rem; margin-top: 5px;">Evaluated on standard LAMP (Linux, Apache2, MariaDB/MySQL, PHP) environment.</p>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
