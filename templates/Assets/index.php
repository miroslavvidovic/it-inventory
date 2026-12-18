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
<div class="page-head">
    <div>
        <h1>IT sredstva</h1>
        <div class="sub">Ukupno: <?= array_sum($counts) ?></div>
    </div>
    <div class="actions">
        <?= $this->Html->link('Export u Excel (CSV)', ['action' => 'export', '?' => $activeFilters], ['class' => 'btn btn-secondary']) ?>
        <?php if ($canEdit): ?>
            <?= $this->Html->link('+ Novo sredstvo', ['action' => 'add'], ['class' => 'btn']) ?>
        <?php endif; ?>
    </div>
</div>

<div class="stats">
    <?php foreach ($statuses as $key => $label): ?>
        <?= $this->Html->link(
            '<div class="num">' . (int)($counts[$key] ?? 0) . '</div><div class="lbl">' . h($label) . '</div>',
            ['action' => 'index', '?' => ['status' => $key]],
            ['class' => 'stat', 'escape' => false]
        ) ?>
    <?php endforeach; ?>
</div>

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
            <tr>
                <td class="nowrap"><?= $this->Html->link($a->inventory_number, ['action' => 'view', $a->id]) ?></td>
                <td><?= h($a->category?->name) ?></td>
                <td><?= h(trim($a->manufacturer . ' ' . $a->model)) ?></td>
                <td><?= h($a->serial_number) ?></td>
                <td><?= $this->Ui->status($a->status) ?></td>
                <td><?= $a->employee ? $this->Html->link($a->employee->full_name, ['controller' => 'Employees', 'action' => 'view', $a->employee->id]) : '' ?></td>
                <td><?= h($a->location?->name) ?></td>
                <td class="nowrap"><?= $this->Ui->date($a->warranty_until) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($assets->count() === 0): ?>
            <tr><td colspan="8" class="empty">Nema sredstava za zadate filtere.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->element('paginator') ?>
