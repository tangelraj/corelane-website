
<?php

require_once __DIR__ . '/auth.php';

requireAdmin();

$pageTitle = $pageTitle ?? 'Dashboard';

$adminName = $_SESSION['admin_name'] ?? 'Admin';

$adminRole = (
    $_SESSION['admin_role'] ?? ''
) === 'superadmin'
    ? 'Super Admin'
    : 'Admin';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= escapeHtml($pageTitle) ?> | Corelane Admin
    </title>

    <link
        rel="stylesheet"
        href="/admin/assets/admin.css"
    >

</head>

<body>

<div class="admin-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <header class="topbar">

            <h2>
                <?= escapeHtml($pageTitle) ?>
            </h2>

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
