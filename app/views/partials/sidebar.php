<?php
$currentUri = $_SERVER['REQUEST_URI'];
$menuItems = [
    '/' => 'Generate Receipt',
    '/sales' => 'Sales History',
    '/products' => 'Products',
    '/reports' => 'Reports'
];
?>
<div class="sidebar">
    <div class="sidebar-header">
        <h2>Smart Photo and Watches</h2>
    </div>
    <div class="sidebar-menu">
        <?php foreach ($menuItems as $uri => $label): ?>
            <a href="<?= $uri ?>"
                class="<?= ($currentUri == $uri || ($uri != '/' && strpos($currentUri, $uri) === 0)) ? 'active' : '' ?>">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>