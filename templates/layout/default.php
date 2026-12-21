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
        'Toners' => ['Toneri', ['controller' => 'Toners', 'action' => 'index'], 'printer'],
    ],
    'Šifarnici' => [
        'Categories' => ['Kategorije', ['controller' => 'Categories', 'action' => 'index'], 'grid'],
        'Tags' => ['Tagovi', ['controller' => 'Tags', 'action' => 'index'], 'tag'],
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
    <?= $this->element('head_icons') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
    <?= $this->fetch('css') ?>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="<?= $this->Url->build('/') ?>"><img class="brand-logo" src="<?= $this->Url->build('/favicon.svg') ?>" alt="" width="28" height="28">IT inventar</a>
        <button type="button" class="quick-search" id="open-palette" aria-haspopup="dialog">
            <?= $this->Ui->icon('search') ?>
            <span>Pretraga</span>
            <kbd>Ctrl K</kbd>
        </button>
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
            <?= $this->fetch('content') ?>
        </main>
    </div>
</div>
<div class="toasts" role="status" aria-live="polite"><?= $this->Flash->render() ?></div>

<dialog class="palette" id="palette" aria-label="Pretraga">
    <div class="palette-input">
        <?= $this->Ui->icon('search') ?>
        <input type="text" id="palette-q" placeholder="Inventarni broj, serijski broj, model, zaposleni, revers…" autocomplete="off" spellcheck="false"
               data-url="<?= $this->Url->build(['controller' => 'Search', 'action' => 'index']) ?>">
        <kbd>Esc</kbd>
    </div>
    <div class="palette-results" id="palette-results" role="listbox"></div>
    <div class="palette-foot">
        <span><kbd>↑</kbd><kbd>↓</kbd> izbor</span><span><kbd>Enter</kbd> otvori</span>
        <span class="palette-all"></span>
    </div>
</dialog>
<script type="application/json" id="palette-actions"><?= json_encode(array_values(array_filter([
    $canEdit ? ['title' => 'Dodaj sredstvo', 'url' => $this->Url->build(['controller' => 'Assets', 'action' => 'add']), 'icon' => 'plus'] : null,
    $canEdit ? ['title' => 'Novo zaduženje (revers)', 'url' => $this->Url->build(['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'zaduzenje']]), 'icon' => 'arrow-in'] : null,
    $canEdit ? ['title' => 'Novo razduženje (revers)', 'url' => $this->Url->build(['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'razduzenje']]), 'icon' => 'arrow-out'] : null,
    $canEdit ? ['title' => 'Novi zaposleni', 'url' => $this->Url->build(['controller' => 'Employees', 'action' => 'add']), 'icon' => 'users'] : null,
    ['title' => 'Preuzmi CSV svih sredstava', 'url' => $this->Url->build(['controller' => 'Assets', 'action' => 'export']), 'icon' => 'download'],
    ['title' => 'Istorija izmena', 'url' => $this->Url->build(['controller' => 'AssetLogs', 'action' => 'index']), 'icon' => 'history'],
])), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<script type="application/json" id="icon-paths"><?= json_encode(\App\View\Helper\UiHelper::ICONS, JSON_HEX_TAG) ?></script>
<?= $this->fetch('script') ?>
<?= $this->Html->script('app') ?>
</body>
</html>
