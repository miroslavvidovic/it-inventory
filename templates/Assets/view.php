<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var iterable $reverses
 * @var bool $canEdit
 */
$this->assign('title', $asset->inventory_number);
?>
<div class="page-head">
    <div class="asset-head">
        <h1 class="asset-label"><span class="code"><?= h($asset->inventory_number) ?></span><span class="bars" aria-hidden="true"></span></h1>
        <div class="title"><?= h($asset->name ?: ($asset->category?->name ?? '')) ?></div>
        <div><?= $this->Ui->status($asset->status) ?><?php if ($asset->category && $asset->name !== $asset->category->name): ?> <span class="muted">&nbsp;&nbsp;<?= h($asset->category->name) ?></span><?php endif; ?></div>
    </div>
    <div class="actions">
        <?php if ($canEdit): ?>
            <?php if ($asset->employee_id): ?>
                <?= $this->Html->link('Razduži (revers)', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'razduzenje', 'employee_id' => $asset->employee_id, 'asset_id' => $asset->id]], ['class' => 'btn btn-secondary']) ?>
            <?php elseif ($asset->status !== 'otpisano'): ?>
                <?= $this->Html->link('Zaduži (revers)', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'zaduzenje', 'asset_id' => $asset->id]], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?= $this->Html->link('Izmeni', ['action' => 'edit', $asset->id], ['class' => 'btn']) ?>
            <?= $this->Ui->deleteButton(['action' => 'delete', $asset->id], 'Trajno obrisati sredstvo ' . $asset->inventory_number . '? Istorija i reversi ostaju sačuvani.') ?>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <dl class="details">
            <dt>Kategorija</dt><dd><?= h($asset->category?->name) ?: '—' ?></dd>
            <dt>Proizvođač</dt><dd><?= h($asset->manufacturer) ?: '—' ?></dd>
            <dt>Model</dt><dd><?= h($asset->model) ?: '—' ?></dd>
            <dt>Serijski broj</dt><dd class="mono"><?= h($asset->serial_number) ?: '—' ?></dd>
            <dt>Status</dt><dd><?= $this->Ui->status($asset->status) ?></dd>
        </dl>
    </div>
    <div class="card">
        <dl class="details">
            <dt>Zadužen</dt>
            <dd><?= $asset->employee
                ? $this->Html->link($asset->employee->full_name, ['controller' => 'Employees', 'action' => 'view', $asset->employee->id])
                    . ($asset->employee->sector ? '<br><span class="muted">' . h($asset->employee->sector->name) . '</span>' : '')
                : '—' ?></dd>
            <dt>Lokacija</dt><dd><?= h($asset->location?->name) ?: '—' ?></dd>
            <dt>Datum nabavke</dt><dd><?= $this->Ui->date($asset->purchase_date) ?: '—' ?></dd>
            <dt>Nabavna cena</dt><dd><?= $this->Ui->money($asset->purchase_price) ?: '—' ?></dd>
            <dt>Garancija do</dt><dd><?= $this->Ui->date($asset->warranty_until) ?: '—' ?></dd>
        </dl>
    </div>
</div>
<?php if ($asset->note): ?>
<div class="card" style="margin-top:1rem"><strong>Napomena</strong><br><?= nl2br(h($asset->note)) ?></div>
<?php endif; ?>

<?php if (!$reverses->isEmpty()): ?>
<h2>Reversi</h2>
<div class="table-wrap">
    <table>
        <thead><tr><th>Broj</th><th>Datum</th><th>Vrsta</th><th>Zaposleni</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reverses as $r): ?>
            <tr>
                <td><?= $this->Html->link($r->number, ['controller' => 'Reverses', 'action' => 'view', $r->id]) ?></td>
                <td><?= $this->Ui->date($r->issue_date) ?></td>
                <td><?= $this->Ui->reverseType($r->type) ?></td>
                <td><?= h($r->employee_name) ?></td>
                <td class="row-actions"><?= $this->Html->link('PDF', ['controller' => 'Reverses', 'action' => 'pdf', $r->id], ['target' => '_blank']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<h2>Istorija</h2>
<?= $this->element('log_table', ['logs' => $asset->asset_logs, 'showAsset' => false]) ?>
