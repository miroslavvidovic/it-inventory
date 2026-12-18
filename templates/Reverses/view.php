<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reverse $reverse
 * @var bool $canEdit
 */
$this->assign('title', $reverse->number);
?>
<div class="page-head">
    <div>
        <h1>Revers <?= h($reverse->number) ?> <?= $this->Ui->reverseType($reverse->type) ?></h1>
        <div class="sub">Izdat <?= $this->Ui->date($reverse->issue_date) ?>, izdao <?= h($reverse->issued_by) ?></div>
    </div>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('printer') . 'Štampaj PDF', ['action' => 'pdf', $reverse->id], ['class' => 'btn', 'target' => '_blank', 'escape' => false]) ?>
        <?php if ($canEdit): ?>
            <?= $this->Ui->deleteButton(['action' => 'delete', $reverse->id], 'Obrisati revers ' . $reverse->number . '? Zaduženja na sredstvima se NE vraćaju automatski.') ?>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <dl class="details">
        <dt>Zaposleni</dt>
        <dd><?= $reverse->employee_id ? $this->Html->link($reverse->employee_name, ['controller' => 'Employees', 'action' => 'view', $reverse->employee_id]) : h($reverse->employee_name) ?></dd>
        <dt>Radno mesto</dt><dd><?= h($reverse->employee_position) ?: '—' ?></dd>
        <dt>Sektor</dt><dd><?= h($reverse->sector_name) ?: '—' ?></dd>
        <?php if ($reverse->note): ?><dt>Napomena</dt><dd><?= nl2br(h($reverse->note)) ?></dd><?php endif; ?>
    </dl>
</div>
<h2>Sredstva</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Inv. broj</th><th>Naziv</th><th>Serijski broj</th></tr></thead>
        <tbody>
        <?php foreach ($reverse->reverse_items as $i => $item): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= $this->Ui->tag($item->inventory_number, $item->asset_id ? ['controller' => 'Assets', 'action' => 'view', $item->asset_id] : null) ?></td>
                <td><?= h($item->description) ?></td>
                <td class="mono"><?= h($item->serial_number) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
