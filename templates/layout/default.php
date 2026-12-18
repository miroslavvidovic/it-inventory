<?php
/**
 * @var \App\View\AppView $this
 * @var mixed $currentUser
 * @var bool $canEdit
 */
$controller = $this->request->getParam('controller');
$groups = [
    'Evidencija' => [
        'Assets' => ['Sredstva', ['controller' => 'Assets', 'action' => 'index']],
        'Reverses' => ['Reversi', ['controller' => 'Reverses', 'action' => 'index']],
        'Employees' => ['Zaposleni', ['controller' => 'Employees', 'action' => 'index']],
    ],
    'Šifarnici' => [
        'Categories' => ['Kategorije', ['controller' => 'Categories', 'action' => 'index']],
        'Locations' => ['Lokacije', ['controller' => 'Locations', 'action' => 'index']],
        'Sectors' => ['Sektori', ['controller' => 'Sectors', 'action' => 'index']],
    ],
    'Sistem' => [
        'AssetLogs' => ['Istorija izmena', ['controller' => 'AssetLogs', 'action' => 'index']],
    ],
];
if ($canEdit) {
    $groups['Sistem']['Users'] = ['Korisnici', ['controller' => 'Users', 'action' => 'index']];
}
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($this->fetch('title')) ?> – IT inventar</title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
    <?= $this->fetch('css') ?>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="<?= $this->Url->build('/') ?>"><span class="brand-mark" aria-hidden="true"></span>IT inventar</a>
        <nav class="nav" aria-label="Glavni meni">
            <?php foreach ($groups as $groupName => $items): ?>
            <div class="nav-group">
                <div class="nav-group-title"><?= h($groupName) ?></div>
                <?php foreach ($items as $key => [$label, $url]): ?>
                    <?= $this->Html->link($label, $url, [
                        'class' => $controller === $key ? 'active' : null,
                        'aria-current' => $controller === $key ? 'page' : null,
                    ]) ?>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </nav>
        <?php if ($currentUser): ?>
        <div class="sidebar-user">
            <div>
                <div class="name"><?= h($currentUser['full_name']) ?></div>
                <div class="role"><?= $canEdit ? 'Editor' : 'Samo pregled' ?></div>
            </div>
            <div class="links">
                <?= $this->Html->link('Lozinka', ['controller' => 'Users', 'action' => 'password']) ?>
                <?= $this->Html->link('Odjava', ['controller' => 'Users', 'action' => 'logout']) ?>
            </div>
        </div>
        <?php endif; ?>
    </aside>
    <div class="content">
        <main>
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </main>
    </div>
</div>
<?= $this->fetch('script') ?>
</body>
</html>
