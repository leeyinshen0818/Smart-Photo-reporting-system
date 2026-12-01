<?php
$currentUri = $_SERVER['REQUEST_URI'];
$menuItems = [
    '/' => 'Generate Receipt',
    '/sales' => 'Sales History',
    '/products' => 'Products',
    '/reports' => 'Reports'
];
?>
<nav class="sidebar" aria-label="Main">
    <div class="sidebar-header">
        <h2>Smart Photo and Watches</h2>
    </div>
    <div class="sidebar-menu">
        <?php foreach ($menuItems as $uri => $label):
            $isActive = ($currentUri == $uri || ($uri != '/' && strpos($currentUri, $uri) === 0)); ?>
            <a href="<?= $uri ?>" class="<?= $isActive ? 'active' : '' ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                <?= htmlspecialchars($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
