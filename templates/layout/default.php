<?php
/**
 * @var \App\View\AppView $this
 * @var mixed $currentUser
 * @var bool $canEdit
 */
$controller = $this->request->getParam('controller');
$menu = [
    'Assets' => ['Sredstva', ['controller' => 'Assets', 'action' => 'index']],
    'Reverses' => ['Reversi', ['controller' => 'Reverses', 'action' => 'index']],
    'Employees' => ['Zaposleni', ['controller' => 'Employees', 'action' => 'index']],
    'Categories' => ['Kategorije', ['controller' => 'Categories', 'action' => 'index']],
    'Locations' => ['Lokacije', ['controller' => 'Locations', 'action' => 'index']],
    'Sectors' => ['Sektori', ['controller' => 'Sectors', 'action' => 'index']],
    'AssetLogs' => ['Istorija', ['controller' => 'AssetLogs', 'action' => 'index']],
];
if ($canEdit) {
    $menu['Users'] = ['Korisnici', ['controller' => 'Users', 'action' => 'index']];
}
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($this->fetch('title')) ?> · IT inventar</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
    <?= $this->fetch('css') ?>
</head>
<body>
<header class="topbar">
    <?= $this->Html->link('IT inventar', '/', ['class' => 'brand']) ?>
    <nav class="nav">
        <?php foreach ($menu as $key => [$label, $url]): ?>
            <?= $this->Html->link($label, $url, ['class' => $controller === $key ? 'active' : null]) ?>
        <?php endforeach; ?>
    </nav>
    <?php if ($currentUser): ?>
    <div class="userbox">
        <span><?= h($currentUser['full_name']) ?></span>
        <span class="role"><?= $canEdit ? 'editor' : 'pregled' ?></span>
        <?= $this->Html->link('Lozinka', ['controller' => 'Users', 'action' => 'password']) ?>
        <?= $this->Html->link('Odjava', ['controller' => 'Users', 'action' => 'logout']) ?>
    </div>
    <?php endif; ?>
</header>
<main>
    <?= $this->Flash->render() ?>
    <?= $this->fetch('content') ?>
</main>
<?= $this->fetch('script') ?>
</body>
</html>
