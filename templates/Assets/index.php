<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Asset> $assets
 * @var array $filters
 * @var array $counts
 * @var iterable $categories
 * @var iterable $locations
 * @var iterable $employees
 * @var array $statuses
 * @var bool $canEdit
 */
$this->assign('title', 'Sredstva');
$field = ['inputContainer' => '<div class="field">{{content}}</div>'];
$activeFilters = array_filter($filters, fn($v) => $v !== '');
?>
<?php
$total = array_sum($counts);
$plural = static function (int $n): string {
    $m10 = $n % 10; $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) { return 'sredstvo'; }
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) { return 'sredstva'; }
    return 'sredstava';
};
?>
<div class="page-head">
    <h1>IT sredstva</h1>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('download') . 'Preuzmi CSV', ['action' => 'export', '?' => $activeFilters], ['class' => 'btn btn-secondary', 'title' => 'Trenutna lista, sa filterima, za Excel', 'escape' => false]) ?>
        <?php if ($canEdit): ?>
            <?= $this->Html->link($this->Ui->icon('plus') . 'Dodaj sredstvo', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
        <?php endif; ?>
    </div>
</div>

<section class="fleet" aria-label="Raspodela po statusu">
    <div class="fleet-total"><span class="num"><?= $total ?></span><span class="lbl"><?= $plural($total) ?> u evidenciji</span></div>
    <div class="fleet-bar" role="img" aria-label="Raspodela sredstava po statusu">
        <?php foreach ($statuses as $key => $label): $n = (int)($counts[$key] ?? 0); if (!$n) continue; ?>
            <span class="seg-<?= h($key) ?>" style="flex: <?= $n ?>" title="<?= h($label) ?>: <?= $n ?>"></span>
        <?php endforeach; ?>
    </div>
    <div class="fleet-legend">
        <?php foreach ($statuses as $key => $label): ?>
            <?= $this->Html->link(
                '<span class="status status-' . h($key) . '">' . h($label) . '</span><span class="n">' . (int)($counts[$key] ?? 0) . '</span>',
                ['action' => 'index', '?' => ['status' => $filters['status'] === $key ? null : $key]],
                ['escape' => false, 'class' => $filters['status'] === $key ? 'on' : null]
            ) ?>
        <?php endforeach; ?>
    </div>
</section>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Inv. broj, model, serijski broj, zaposleni…', 'templates' => $field]) ?>
<?= $this->Form->control('category_id', ['label' => false, 'options' => $categories, 'empty' => 'Sve kategorije', 'templates' => $field]) ?>
<?= $this->Form->control('status', ['label' => false, 'options' => $statuses, 'empty' => 'Svi statusi', 'templates' => $field]) ?>
<?= $this->Form->control('location_id', ['label' => false, 'options' => ['none' => '— bez lokacije —'] + $locations->toArray(), 'empty' => 'Sve lokacije', 'templates' => $field]) ?>
<?= $this->Form->control('employee_id', ['label' => false, 'options' => ['none' => '— nezaduženo —'] + $employees->toArray(), 'empty' => 'Svi zaposleni', 'templates' => $field]) ?>
<?= $this->Form->button('Traži') ?>
<?php if ($activeFilters): ?><?= $this->Html->link('Poništi', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?><?php endif; ?>
<?= $this->Form->end() ?>

<div class="table-wrap">
    <table>
        <thead><tr>
            <th><?= $this->Paginator->sort('Assets.inventory_number', 'Inv. broj') ?></th>
            <th><?= $this->Paginator->sort('Categories.name', 'Kategorija') ?></th>
            <th><?= $this->Paginator->sort('Assets.manufacturer', 'Naziv') ?></th>
            <th><?= $this->Paginator->sort('Assets.serial_number', 'Serijski broj') ?></th>
            <th><?= $this->Paginator->sort('Assets.status', 'Status') ?></th>
            <th><?= $this->Paginator->sort('Employees.last_name', 'Zadužen') ?></th>
            <th><?= $this->Paginator->sort('Locations.name', 'Lokacija') ?></th>
            <th><?= $this->Paginator->sort('Assets.warranty_until', 'Garancija do') ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($assets as $a): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $a->id]) ?>">
                <td class="nowrap"><?= $this->Ui->tag($a->inventory_number, ['action' => 'view', $a->id]) ?></td>
                <td><?= h($a->category?->name) ?></td>
                <td><?= h(trim($a->manufacturer . ' ' . $a->model)) ?></td>
                <td class="mono"><?= h($a->serial_number) ?></td>
                <td><?= $this->Ui->status($a->status) ?></td>
                <td class="nowrap"><?= $a->employee ? $this->Ui->avatar($a->employee->full_name, 'sm') . ' ' . $this->Html->link($a->employee->full_name, ['controller' => 'Employees', 'action' => 'view', $a->employee->id]) : '' ?></td>
                <td><?= h($a->location?->name) ?></td>
                <td class="nowrap"><?= $this->Ui->warranty($a->warranty_until) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($assets->count() === 0): ?>
            <tr><td colspan="8" class="empty">
                <?php if ($activeFilters): ?>Nijedno sredstvo ne odgovara filterima. <?= $this->Html->link('Prikaži sva sredstva', ['action' => 'index']) ?>
                <?php elseif ($canEdit): ?>Evidencija je prazna. Unesite prvo sredstvo.<br><?= $this->Html->link('Dodaj sredstvo', ['action' => 'add'], ['class' => 'btn']) ?>
                <?php else: ?>Evidencija je prazna.<?php endif; ?>
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->element('paginator') ?>
