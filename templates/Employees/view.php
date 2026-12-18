<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var bool $canEdit
 */
$this->assign('title', $employee->full_name);
?>
<div class="page-head">
    <div>
        <div class="person-head"><?= $this->Ui->avatar($employee->full_name, 'lg') ?><h1><?= h($employee->full_name) ?></h1></div>
        <div class="sub"><?= h(implode(', ', array_filter([$employee->position, $employee->sector?->name]))) ?><?= $employee->active ? '' : ' (neaktivan)' ?></div>
    </div>
    <div class="actions">
        <?php if ($canEdit): ?>
            <?= $this->Html->link($this->Ui->icon('arrow-in') . 'Zaduži opremu', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'zaduzenje', 'employee_id' => $employee->id]], ['class' => 'btn', 'escape' => false]) ?>
            <?php if ($employee->assets): ?>
                <?= $this->Html->link($this->Ui->icon('arrow-out') . 'Razduži opremu', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'razduzenje', 'employee_id' => $employee->id]], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
            <?php endif; ?>
            <?= $this->Html->link('Izmeni', ['action' => 'edit', $employee->id], ['class' => 'btn btn-secondary']) ?>
            <?= $this->Ui->deleteButton(['action' => 'delete', $employee->id], 'Obrisati zaposlenog ' . $employee->full_name . '? Sredstva koja su na njemu ostaće bez zaduženja; reversi ostaju sačuvani.') ?>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <dl class="details">
        <dt>E-mail</dt><dd><?= h($employee->email) ?: '—' ?></dd>
        <dt>Telefon</dt><dd><?= h($employee->phone) ?: '—' ?></dd>
    </dl>
</div>

<h2>Zadužena sredstva (<?= count($employee->assets) ?>)</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Inv. broj</th><th>Kategorija</th><th>Naziv</th><th>Serijski broj</th><th>Lokacija</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($employee->assets as $a): ?>
            <tr data-href="<?= $this->Url->build(['controller' => 'Assets', 'action' => 'view', $a->id]) ?>">
                <td class="nowrap"><?= $this->Ui->tag($a->inventory_number, ['controller' => 'Assets', 'action' => 'view', $a->id]) ?></td>
                <td><?= h($a->category?->name) ?></td>
                <td><?= h($a->name) ?></td>
                <td class="mono"><?= h($a->serial_number) ?></td>
                <td><?= h($a->location?->name) ?></td>
                <td><?= $this->Ui->status($a->status) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$employee->assets): ?><tr><td colspan="6" class="empty">Nema zaduženih sredstava.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<h2>Reversi</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Broj</th><th>Datum</th><th>Vrsta</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($employee->reverses as $r): ?>
            <tr>
                <td><?= $this->Html->link($r->number, ['controller' => 'Reverses', 'action' => 'view', $r->id]) ?></td>
                <td><?= $this->Ui->date($r->issue_date) ?></td>
                <td><?= $this->Ui->reverseType($r->type) ?></td>
                <td class="row-actions"><?= $this->Html->link('PDF', ['controller' => 'Reverses', 'action' => 'pdf', $r->id], ['target' => '_blank']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$employee->reverses): ?><tr><td colspan="4" class="empty">Nema reversa.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
