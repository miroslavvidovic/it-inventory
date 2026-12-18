<?php
/**
 * Raspored za štampu (nalepnice, zbirni dokumenti): bez menija.
 *
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($this->fetch('title')) ?> – IT inventar</title>
    <?= $this->element('head_icons') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
    <?= $this->fetch('css') ?>
</head>
<body class="print-page">
<?= $this->fetch('content') ?>
<?= $this->fetch('script') ?>
</body>
</html>
