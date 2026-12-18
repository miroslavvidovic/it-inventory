<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Reverse> $reverses
 * @var array $filters
 * @var array $types
 * @var bool $canEdit
 */
$this->assign('title', 'Reversi');
$field = ['inputContainer' => '<div class="field">{{content}}</div>'];
?>
<div class="page-head">
    <div>
        <h1>Reversi</h1>
        <div class="sub">Zaduženja i razduženja opreme sa PDF-om za potpis</div>
    </div>
    <?php if ($canEdit): ?>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('arrow-out') . 'Razduženje', ['action' => 'add', '?' => ['type' => 'razduzenje']], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
        <?= $this->Html->link($this->Ui->icon('arrow-in') . 'Zaduženje', ['action' => 'add', '?' => ['type' => 'zaduzenje']], ['class' => 'btn', 'escape' => false]) ?>
    </div>
    <?php endif; ?>
</div>
<?php if ($canEdit && $uncovered > 0): ?>
<div class="callout">
    <div><strong><?= $uncovered ?> <?= $uncovered === 1 ? 'zaposleni ima' : 'zaposlenih ima' ?> zaduženu opremu bez reversa.</strong>
        <span class="muted">Napravite reverse za sve odjednom i odštampajte ih u jednom PDF-u.</span></div>
    <?= $this->Html->link('Napravi reverse', ['action' => 'bulk'], ['class' => 'btn']) ?>
</div>
<?php endif; ?>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'data-live' => true, 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Broj, zaposleni, sektor…', 'templates' => $field]) ?>
<?= $this->Form->control('type', ['label' => false, 'options' => $types, 'empty' => 'Sve vrste', 'templates' => $field]) ?>
<?= $this->Form->button('Traži') ?>
<?= $this->Html->link('Poništi', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
<?= $this->Form->end() ?>
<div data-live-results>
<div class="table-wrap">
    <table>
        <thead><tr>
            <th><?= $this->Paginator->sort('Reverses.number', 'Broj') ?></th>
            <th><?= $this->Paginator->sort('Reverses.issue_date', 'Datum') ?></th>
            <th><?= $this->Paginator->sort('Reverses.type', 'Vrsta') ?></th>
            <th><?= $this->Paginator->sort('Reverses.employee_name', 'Zaposleni') ?></th>
            <th>Sektor</th>
            <th class="num">Stavki</th>
            <th>Izdao</th>
            <th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($reverses as $r): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $r->id]) ?>">
                <td class="nowrap"><?= $this->Html->link($r->number, ['action' => 'view', $r->id], ['class' => 'mono']) ?></td>
                <td class="nowrap"><?= $this->Ui->date($r->issue_date) ?></td>
                <td><?= $this->Ui->reverseType($r->type) ?></td>
                <td class="nowrap"><?= $this->Ui->avatar($r->employee_name, 'sm') ?> <?= $r->employee_id ? $this->Html->link($r->employee_name, ['controller' => 'Employees', 'action' => 'view', $r->employee_id]) : h($r->employee_name) ?></td>
                <td><?= h($r->sector_name) ?></td>
                <td class="num"><?= count($r->reverse_items) ?></td>
                <td><?= h($r->issued_by) ?></td>
                <td class="row-actions"><?= $this->Html->link($this->Ui->icon('printer'), ['action' => 'pdf', $r->id], ['target' => '_blank', 'escape' => false, 'title' => 'Otvori PDF', 'class' => 'icon-link']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($reverses->count() === 0): ?>
            <tr><td colspan="8" class="empty">Nema reversa.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->element('paginator') ?>
</div>
