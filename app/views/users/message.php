<?php
/** @var string $title */
/** @var string $message */
/** @var array $links list of [url, label] */
$e = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html>

<head>
    <?php $pageTitle = $title; include __DIR__ . '/../partials/head.php'; ?>
</head>

<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1><?= $e($title) ?></h1>
        </div>

        <div class="form-container">
            <p role="alert" class="alert alert-warning"><?= $e($message) ?></p>
            <div class="action-buttons action-buttons--start">
                <?php foreach ($links as $i => $link): ?>
                    <a href="<?= $e($link[0]) ?>" class="view-btn<?= $i > 0 ? ' view-btn--secondary' : '' ?>"><?= $e($link[1]) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>

</html>
