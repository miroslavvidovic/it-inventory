<?php
/**
 * @var \App\View\AppView $this
 * @var mixed $currentUser
 * @var bool $canEdit
 */
$controller = $this->request->getParam('controller');
$groups = [
    '' => [
        'Dashboard' => ['Pregled', '/', 'home'],
    ],
    'Evidencija' => [
        'Assets' => ['Sredstva', ['controller' => 'Assets', 'action' => 'index'], 'laptop'],
        'Reverses' => ['Reversi', ['controller' => 'Reverses', 'action' => 'index'], 'file'],
        'Employees' => ['Zaposleni', ['controller' => 'Employees', 'action' => 'index'], 'users'],
    ],
    'Šifarnici' => [
        'Categories' => ['Kategorije', ['controller' => 'Categories', 'action' => 'index'], 'tag'],
        'Locations' => ['Lokacije', ['controller' => 'Locations', 'action' => 'index'], 'pin'],
        'Sectors' => ['Sektori', ['controller' => 'Sectors', 'action' => 'index'], 'building'],
    ],
    'Sistem' => [
        'AssetLogs' => ['Istorija izmena', ['controller' => 'AssetLogs', 'action' => 'index'], 'history'],
    ],
];
if ($canEdit) {
    $groups['Sistem']['Users'] = ['Korisnici', ['controller' => 'Users', 'action' => 'index'], 'shield'];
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
        <form class="quick-search" action="<?= $this->Url->build(['controller' => 'Assets', 'action' => 'index']) ?>" method="get" role="search">
            <?= $this->Ui->icon('search') ?>
            <input type="search" name="q" id="quick-search" placeholder="Pretraga sredstava" aria-label="Pretraga sredstava" autocomplete="off">
            <kbd title="Pritisnite / za pretragu">/</kbd>
        </form>
        <nav class="nav" aria-label="Glavni meni">
            <?php foreach ($groups as $groupName => $items): ?>
            <div class="nav-group">
                <?php if ($groupName !== ''): ?><div class="nav-group-title"><?= h($groupName) ?></div><?php endif; ?>
                <?php foreach ($items as $key => [$label, $url, $icon]): ?>
                    <?= $this->Html->link($this->Ui->icon($icon) . '<span>' . h($label) . '</span>', $url, [
                        'escape' => false,
                        'class' => $controller === $key ? 'active' : null,
                        'aria-current' => $controller === $key ? 'page' : null,
                    ]) ?>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </nav>
        <?php if ($currentUser): ?>
        <div class="sidebar-user">
            <?= $this->Ui->avatar($currentUser['full_name']) ?>
            <div class="who">
                <div class="name"><?= h($currentUser['full_name']) ?></div>
                <div class="role"><?= $canEdit ? 'Editor' : 'Samo pregled' ?></div>
            </div>
            <div class="links">
                <?= $this->Html->link($this->Ui->icon('key'), ['controller' => 'Users', 'action' => 'password'], ['escape' => false, 'title' => 'Promena lozinke', 'aria-label' => 'Promena lozinke']) ?>
                <?= $this->Html->link($this->Ui->icon('logout'), ['controller' => 'Users', 'action' => 'logout'], ['escape' => false, 'title' => 'Odjava', 'aria-label' => 'Odjava']) ?>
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
<script>
(function () {
    // "/" fokusira pretragu (kao u Linearu i GitHubu)
    var search = document.getElementById('quick-search');
    document.addEventListener('keydown', function (e) {
        var t = e.target.tagName;
        if (e.key === '/' && t !== 'INPUT' && t !== 'TEXTAREA' && t !== 'SELECT' && search) {
            e.preventDefault();
            search.focus();
        }
    });
    // Klik bilo gde u redu otvara zapis (ako red ima data-href)
    document.querySelectorAll('tr[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, form, label')) { return; }
            if (window.getSelection && String(window.getSelection())) { return; }
            window.location = row.getAttribute('data-href');
        });
    });
})();
</script>
</body>
</html>
