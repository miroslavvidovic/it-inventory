<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Employee> $employees
 * @var iterable $sectors
 * @var array $filters
 * @var bool $canEdit
 */
$this->assign('title', 'Zaposleni');
?>
<div class="page-head">
    <h1>Zaposleni</h1>
    <?php if ($canEdit): ?>
    <div class="actions"><?= $this->Html->link($this->Ui->icon('plus') . 'Novi zaposleni', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?></div>
    <?php endif; ?>
</div>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'data-live' => true, 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Ime, prezime, radno mesto, e-mail…', 'templates' => ['inputContainer' => '<div class="field">{{content}}</div>']]) ?>
<?= $this->Form->control('sector_id', ['label' => false, 'options' => $sectors, 'empty' => 'Svi sektori', 'templates' => ['inputContainer' => '<div class="field">{{content}}</div>']]) ?>
<?= $this->Form->control('active', ['label' => false, 'options' => ['1' => 'Aktivni', '0' => 'Neaktivni'], 'empty' => 'Svi', 'value' => $filters['active'], 'templates' => ['inputContainer' => '<div class="field">{{content}}</div>']]) ?>
<?= $this->Form->button('Traži') ?>
<?= $this->Html->link('Poništi', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
<?= $this->Form->end() ?>

<div data-live-results>
<div class="table-wrap">
    <table>
        <thead><tr>
            <th><?= $this->Paginator->sort('Employees.last_name', 'Prezime i ime') ?></th>
            <th><?= $this->Paginator->sort('Employees.position', 'Radno mesto') ?></th>
            <th><?= $this->Paginator->sort('Sectors.name', 'Sektor') ?></th>
            <th>Kontakt</th>
            <th class="num"><?= $this->Paginator->sort('asset_count', 'Zaduženo') ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($employees as $e): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $e->id]) ?>">
                <td class="nowrap">
                    <?= $this->Ui->avatar($e->full_name, 'sm') ?>
                    <?= $this->Html->link(h($e->last_name . ' ' . $e->first_name), ['action' => 'view', $e->id], ['escape' => false]) ?>
                    <?php if (!$e->active): ?> <span class="muted">(neaktivan)</span><?php endif; ?>
                </td>
                <td><?= h($e->position) ?></td>
                <td><?= h($e->sector?->name) ?></td>
                <td><?= h($e->email) ?><?= $e->email && $e->phone ? '<br>' : '' ?><span class="muted"><?= h($e->phone) ?></span></td>
                <td class="num"><?= (int)$e->asset_count ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($employees->count() === 0): ?>
            <tr><td colspan="5" class="empty">Nema zaposlenih za zadate filtere.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->element('paginator') ?>
</div>
