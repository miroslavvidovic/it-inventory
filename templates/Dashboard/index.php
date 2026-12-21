<?php
/**
 * @var \App\View\AppView $this
 * @var array $counts
 * @var array $byCategory
 * @var iterable $warranty
 * @var iterable $attention
 * @var iterable $logs
 * @var int $reverseCount
 * @var int $employeeCount
 * @var int $assignedCount
 * @var array $statuses
 * @var string $year
 * @var bool $canEdit
 * @var mixed $currentUser
 */
$this->assign('title', 'Pregled');
$total = array_sum($counts);
$active = $total - (int)($counts['otpisano'] ?? 0);
$maxCat = max(array_column($byCategory, 'cnt') ?: [1]);
$firstName = explode(' ', (string)$currentUser['full_name'])[0];
$hour = (int)date('G');
$greeting = $hour < 10 ? 'Dobro jutro' : ($hour < 18 ? 'Dobar dan' : 'Dobro veče');
?>
<div class="page-head">
    <div>
        <h1><?= $greeting ?>, <?= h($firstName) ?></h1>
        <div class="sub">Stanje IT opreme na dan <?= date('d.m.Y.') ?></div>
    </div>
    <?php if ($canEdit): ?>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('file') . 'Novi revers', ['controller' => 'Reverses', 'action' => 'add'], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
        <?= $this->Html->link($this->Ui->icon('plus') . 'Dodaj sredstvo', ['controller' => 'Assets', 'action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
    </div>
    <?php endif; ?>
</div>

<section class="kpis">
    <a class="kpi" href="<?= $this->Url->build(['controller' => 'Assets', 'action' => 'index']) ?>">
        <span class="kpi-label">Aktivna sredstva</span>
        <span class="kpi-value"><?= $active ?></span>
        <span class="kpi-note">od ukupno <?= $total ?> u evidenciji</span>
    </a>
    <a class="kpi" href="<?= $this->Url->build(['controller' => 'Assets', 'action' => 'index', '?' => ['status' => 'u_upotrebi']]) ?>">
        <span class="kpi-label">Zaduženo na zaposlene</span>
        <span class="kpi-value"><?= $assignedCount ?></span>
        <span class="kpi-note"><?= $active ? round($assignedCount / $active * 100) : 0 ?>% aktivne opreme</span>
    </a>
    <a class="kpi" href="<?= $this->Url->build(['controller' => 'Employees', 'action' => 'index']) ?>">
        <span class="kpi-label">Aktivni zaposleni</span>
        <span class="kpi-value"><?= $employeeCount ?></span>
        <span class="kpi-note">u evidenciji</span>
    </a>
    <a class="kpi" href="<?= $this->Url->build(['controller' => 'Reverses', 'action' => 'index']) ?>">
        <span class="kpi-label">Reversi u <?= h($year) ?>.</span>
        <span class="kpi-value"><?= $reverseCount ?></span>
        <span class="kpi-note">zaduženja i razduženja</span>
    </a>
</section>

<div class="dash-grid">
    <section class="panel">
        <header class="panel-head"><h2>Po statusu</h2></header>
        <div class="fleet-bar" role="img" aria-label="Raspodela sredstava po statusu">
            <?php foreach ($statuses as $key => $label): $n = (int)($counts[$key] ?? 0); if (!$n) continue; ?>
                <span class="seg-<?= h($key) ?>" style="flex: <?= $n ?>" title="<?= h($label) ?>: <?= $n ?>"></span>
            <?php endforeach; ?>
        </div>
        <ul class="status-list">
            <?php foreach ($statuses as $key => $label): $n = (int)($counts[$key] ?? 0); ?>
            <li>
                <?= $this->Html->link($this->Ui->status($key), ['controller' => 'Assets', 'action' => 'index', '?' => ['status' => $key]], ['escape' => false]) ?>
                <span class="n"><?= $n ?></span>
                <span class="pct"><?= $total ? round($n / $total * 100) : 0 ?>%</span>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel">
        <header class="panel-head"><h2>Po kategoriji</h2><span class="muted">bez otpisanih</span></header>
        <?php if ($byCategory): ?>
        <ul class="bars">
            <?php foreach ($byCategory as $row): ?>
            <li>
                <?= $this->Html->link(
                    h($row['name'] ?? 'Bez kategorije'),
                    ['controller' => 'Assets', 'action' => 'index', '?' => ['category_id' => $row['category_id'] ?? '']],
                    ['class' => 'bar-label', 'escape' => false]
                ) ?>
                <span class="bar-track"><span class="bar-fill" style="width: <?= round((int)$row['cnt'] / $maxCat * 100) ?>%"></span></span>
                <span class="n"><?= (int)$row['cnt'] ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
            <p class="muted">Još nema unetih sredstava.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <header class="panel-head"><h2><?= $this->Ui->icon('alert') ?>Traži pažnju</h2></header>
        <?php if ($attention->isEmpty()): ?>
            <p class="muted">Ništa nije na servisu i sva oprema u upotrebi ima zaduženu osobu.</p>
        <?php else: ?>
        <ul class="item-list">
            <?php foreach ($attention as $a): ?>
            <li>
                <?= $this->Ui->tag($a->inventory_number, ['controller' => 'Assets', 'action' => 'view', $a->id]) ?>
                <span class="item-name"><?= h($a->name) ?></span>
                <span class="item-meta"><?= $a->status === 'na_servisu' ? $this->Ui->status('na_servisu') : '<span class="muted">u upotrebi, bez zaduženja</span>' ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <header class="panel-head"><h2><?= $this->Ui->icon('clock') ?>Garancija ističe</h2><span class="muted">narednih 90 dana</span></header>
        <?php if ($warranty->isEmpty()): ?>
            <p class="muted">Nijednoj aktivnoj opremi garancija ne ističe u naredna tri meseca.</p>
        <?php else: ?>
        <ul class="item-list">
            <?php foreach ($warranty as $a): ?>
            <li>
                <?= $this->Ui->tag($a->inventory_number, ['controller' => 'Assets', 'action' => 'view', $a->id]) ?>
                <span class="item-name"><?= h($a->name) ?></span>
                <span class="item-meta"><?= $this->Ui->warranty($a->warranty_until) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <?php if (!$lowToners->isEmpty()): ?>
    <section class="panel span-2">
        <header class="panel-head"><h2><?= $this->Ui->icon('printer') ?>Toneri pri kraju</h2><?= $this->Html->link('Svi toneri', ['controller' => 'Toners', 'action' => 'index', '?' => ['low' => 1]]) ?></header>
        <ul class="item-list">
            <?php foreach ($lowToners as $t): ?>
            <li>
                <span class="ink ink-<?= h($t->color) ?>"></span>
                <?= $this->Html->link($t->name, ['controller' => 'Toners', 'action' => 'view', $t->id], ['class' => 'item-name']) ?>
                <span class="item-meta">na stanju <span class="stock stock-low"><?= (int)$t->stock ?></span>, minimum <?= (int)$t->min_stock ?>
                    <?php if ($canEdit): ?><?= $this->Html->link('Prijem', ['controller' => 'Toners', 'action' => 'receive', $t->id]) ?><?php endif; ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <section class="panel span-2">
        <header class="panel-head">
            <h2>Poslednje promene</h2>
            <?= $this->Html->link('Cela istorija', ['controller' => 'AssetLogs', 'action' => 'index']) ?>
        </header>
        <?= $this->element('timeline', ['logs' => $logs, 'showAsset' => true]) ?>
    </section>
</div>
