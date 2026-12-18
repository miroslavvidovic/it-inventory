<?php
/**
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava · IT inventar</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
</head>
<body class="login">
<div class="login-box">
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
</div>
</body>
</html>
