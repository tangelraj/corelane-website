
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

$menuItems = [
    'website-settings.php' => 'Website Settings',
    'navigation.php' => 'Navigation',
    'hero.php' => 'Hero Section',
    'service-benefits.php' => 'Service Benefits',
    'services.php' => 'Services',
    'product-categories.php' => 'Product Categories',
    'products-section.php' => 'Products Section',
    'products.php' => 'Products',
    'about.php' => 'About Us',
    'computer-sales.php' => 'Computer Sales',
    'solutions.php' => 'Computer Solutions',
    'solutions-items.php' => 'Solutions Categories',
    'why-choose-us.php' => 'Why Choose Us',
    'promotion.php' => 'Promotion Banner',
    'contact-settings.php' => 'Contact Settings',
    'enquiry-types.php' => 'Enquiry Types',
    'enquiries.php' => 'Customer Enquiries',
    'reviews.php' => 'Customer Reviews',
    'footer-settings.php' => 'Footer Settings',
    'footer-links.php' => 'Footer Links'
];

?>

<aside class="sidebar">

    <div class="sidebar-brand">

        <div class="brand-logo">
            C
            <span></span>
        </div>

        <div>
            <h2>Corelane</h2>
            <p>ADMIN PANEL</p>
        </div>

    </div>

    <div class="menu-label">
        MAIN MENU
    </div>

    <nav class="sidebar-menu">

        <a
            href="/admin/dashboard.php"
            class="menu-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
        >
            &#9638; Dashboard
        </a>

    </nav>

    <div class="menu-label">
        WEBSITE MANAGEMENT
    </div>

    <nav class="sidebar-menu">

        <?php foreach ($menuItems as $file => $label): ?>

            <?php
                $pagePath = __DIR__ . '/../pages/' . $file;

                $available = is_file($pagePath)
                    && filesize($pagePath) > 0;
            ?>

            <?php if ($available): ?>

                <a
                    href="/admin/pages/<?= escapeHtml($file) ?>"
                    class="menu-link <?= $currentPage === $file ? 'active' : '' ?>"
                >
                    &#8250; <?= escapeHtml($label) ?>
                </a>

            <?php else: ?>

                <span class="menu-link disabled">

                    &#8250; <?= escapeHtml($label) ?>

                </span>

            <?php endif; ?>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-logout">

        <form
            method="POST"
            action="/admin/logout.php"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapeHtml(csrfToken()) ?>"
            >

            <button
                type="submit"
                class="logout-button"
            >
                Logout
            </button>

        </form>

    </div>

</aside>
