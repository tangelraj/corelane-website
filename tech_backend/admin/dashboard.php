
<?php

require_once __DIR__ . '/includes/auth.php';

requireAdmin();

$db = adminDatabase();

$stats = [
    'products' => 0,
    'services' => 0,
    'enquiries' => 0,
    'reviews' => 0,
    'pending_reviews' => 0
];

$dashboardError = '';

try {

    $stats['products'] = (int) $db->query(
        "SELECT COUNT(*) FROM products
         WHERE is_active = 1"
    )->fetchColumn();

    $stats['services'] = (int) $db->query(
        "SELECT COUNT(*) FROM services
         WHERE is_active = 1"
    )->fetchColumn();

    $stats['enquiries'] = (int) $db->query(
        "SELECT COUNT(*) FROM contact_enquiries"
    )->fetchColumn();

    $stats['reviews'] = (int) $db->query(
        "SELECT COUNT(*) FROM customer_reviews"
    )->fetchColumn();

    $stats['pending_reviews'] = (int) $db->query(
        "SELECT COUNT(*) FROM customer_reviews
         WHERE status = 'pending'"
    )->fetchColumn();

} catch (Throwable $exception) {

    error_log($exception->getMessage());

    $dashboardError =
        'Unable to load all dashboard statistics.';

}

$adminName = $_SESSION['admin_name'];

$adminRole = $_SESSION['admin_role'] === 'superadmin'
    ? 'Super Admin'
    : 'Admin';

$menuItems = [
    'Website Settings',
    'Navigation',
    'Hero Section',
    'Service Benefits',
    'Services',
    'Product Categories',
    'Products',
    'About Us',
    'Computer Sales',
    'Computer Solutions',
    'Why Choose Us',
    'Promotion Banner',
    'Contact Settings',
    'Customer Enquiries',
    'Customer Reviews',
    'Footer Settings',
    'Footer Links'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dashboard | Corelane Admin</title>

    <link
        rel="stylesheet"
        href="/admin/assets/admin.css"
    >

</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR -->

    <?php require __DIR__ . '/includes/sidebar.php'; ?>


    <!-- MAIN CONTENT -->

    <main class="admin-main">

        <header class="topbar">

            <h2>Dashboard</h2>

            <div class="admin-profile">

                <div class="admin-avatar">

                    <?= escapeHtml(
                        mb_strtoupper(
                            mb_substr($adminName, 0, 1)
                        )
                    ) ?>

                </div>

                <div>

                    <strong>
                        <?= escapeHtml($adminName) ?>
                    </strong>

                    <small>
                        <?= escapeHtml($adminRole) ?>
                    </small>

                </div>

            </div>

        </header>

        <div class="dashboard-content">

            <section class="welcome-banner">

                <h1>

                    Welcome, <?= escapeHtml($adminName) ?>!

                </h1>

                <p>

                    Manage your Corelane website content,
                    products, services, customer enquiries
                    and reviews from one place.

                </p>

            </section>

            <?php if ($dashboardError !== ''): ?>

                <div class="error-message">

                    <?= escapeHtml($dashboardError) ?>

                </div>

            <?php endif; ?>

            <section class="stats-grid">

                <div class="stat-card">

                    <div class="stat-icon">&#9635;</div>

                    <h3>Active Products</h3>

                    <strong>
                        <?= $stats['products'] ?>
                    </strong>

                </div>

                <div class="stat-card">

                    <div class="stat-icon">&#9881;</div>

                    <h3>Active Services</h3>

                    <strong>
                        <?= $stats['services'] ?>
                    </strong>

                </div>

                <div class="stat-card">

                    <div class="stat-icon">&#9993;</div>

                    <h3>Total Enquiries</h3>

                    <strong>
                        <?= $stats['enquiries'] ?>
                    </strong>

                </div>

                <div class="stat-card">

                    <div class="stat-icon">&#9733;</div>

                    <h3>Customer Reviews</h3>

                    <strong>
                        <?= $stats['reviews'] ?>
                    </strong>

                </div>

            </section>

            <section class="dashboard-panel">

                <h2>System Status</h2>

                <div class="status-row">

                    <span>PHP Backend</span>

                    <span class="status-success">
                        Running
                    </span>

                </div>

                <div class="status-row">

                    <span>MySQL Database</span>

                    <span class="status-success">
                        Connected
                    </span>

                </div>

                <div class="status-row">

                    <span>Admin Authentication</span>

                    <span class="status-success">
                        Active
                    </span>

                </div>

                <div class="status-row">

                    <span>Content Management</span>

                    <span class="status-pending">
                        In Development
                    </span>

                </div>

            </section>

            <section class="dashboard-panel">

                <h2>Customer Activity</h2>

                <div class="status-row">

                    <span>Total Customer Enquiries</span>

                    <strong>
                        <?= $stats['enquiries'] ?>
                    </strong>

                </div>

                <div class="status-row">

                    <span>Reviews Awaiting Approval</span>

                    <strong>
                        <?= $stats['pending_reviews'] ?>
                    </strong>

                </div>

            </section>

        </div>

    </main>

</div>

</body>

</html>
