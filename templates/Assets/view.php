<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var iterable $reverses
 * @var bool $canEdit
 */
$this->assign('title', $asset->inventory_number);
?>
<nav class="crumbs"><?= $this->Html->link('Sredstva', ['action' => 'index']) ?> <span aria-hidden="true">/</span> <?= h($asset->inventory_number) ?></nav>

<div class="page-head">
    <div class="asset-head">
        <h1 class="asset-label"><span class="code"><?= h($asset->inventory_number) ?></span><span class="bars" aria-hidden="true"></span></h1>
        <div class="title"><?= h($asset->name ?: 'Bez naziva') ?></div>
        <?php if ($asset->title && $asset->hardware): ?><div class="muted"><?= h($asset->hardware) ?></div><?php endif; ?>
        <?php if ($asset->tags): ?><div><?= $this->Ui->tagList($asset->tags, true) ?></div><?php endif; ?>
    </div>
    <div class="actions">
        <?php if ($canEdit): ?>
            <?php if ($asset->employee_id): ?>
                <?= $this->Html->link($this->Ui->icon('arrow-out') . 'Razduži', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'razduzenje', 'employee_id' => $asset->employee_id, 'asset_id' => $asset->id]], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
            <?php elseif ($asset->status !== 'otpisano'): ?>
                <?= $this->Html->link($this->Ui->icon('arrow-in') . 'Zaduži', ['controller' => 'Reverses', 'action' => 'add', '?' => ['type' => 'zaduzenje', 'asset_id' => $asset->id]], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
            <?php endif; ?>
            <?= $this->Html->link($this->Ui->icon('tag') . 'Nalepnica', ['action' => 'labels', '?' => ['ids' => [$asset->id]]], ['class' => 'btn btn-secondary', 'escape' => false, 'target' => '_blank']) ?>
            <?= $this->Html->link($this->Ui->icon('edit') . 'Izmeni', ['action' => 'edit', $asset->id], ['class' => 'btn', 'escape' => false]) ?>
        <?php endif; ?>
    </div>
</div>

<div class="facts">
    <div class="fact">
        <span class="fact-label">Status</span>
        <span class="fact-value"><?= $this->Ui->status($asset->status) ?></span>
    </div>
    <div class="fact">
        <span class="fact-label">Zadužen</span>
        <span class="fact-value">
            <?php if ($asset->employee): ?>
                <?= $this->Ui->avatar($asset->employee->full_name, 'sm') ?>
                <?= $this->Html->link($asset->employee->full_name, ['controller' => 'Employees', 'action' => 'view', $asset->employee->id]) ?>
            <?php else: ?><span class="muted">Niko</span><?php endif; ?>
        </span>
    </div>
    <div class="fact">
        <span class="fact-label">Lokacija</span>
        <span class="fact-value"><?= h($asset->location?->name) ?: '<span class="muted">—</span>' ?></span>
    </div>
    <div class="fact">
        <span class="fact-label">Garancija do</span>
        <span class="fact-value"><?= $this->Ui->warranty($asset->warranty_until) ?></span>
    </div>
</div>

<div class="detail-grid">
    <div>
        <section class="panel">
            <header class="panel-head"><h2>Podaci</h2></header>
            <dl class="details">
                <dt>Naziv</dt><dd><?= h($asset->title) ?: '<span class="muted">nije unet</span>' ?></dd>
                <dt>Kategorija</dt><dd><?= h($asset->category?->name) ?: '—' ?></dd>
                <dt>Proizvođač</dt><dd><?= h($asset->manufacturer) ?: '—' ?></dd>
                <dt>Model</dt><dd><?= h($asset->model) ?: '—' ?></dd>
                <dt>Serijski broj</dt><dd class="mono"><?= h($asset->serial_number) ?: '—' ?></dd>
                <dt>Sektor korisnika</dt><dd><?= h($asset->employee?->sector?->name) ?: '—' ?></dd>
                <dt>Datum nabavke</dt><dd><?= $this->Ui->date($asset->purchase_date) ?: '—' ?></dd>
                <dt>Nabavna cena</dt><dd><?= $this->Ui->money($asset->purchase_price) ?: '—' ?></dd>
                <?php if ($asset->note): ?><dt>Napomena</dt><dd><?= nl2br(h($asset->note)) ?></dd><?php endif; ?>
            </dl>
        </section>


        <?php
        $tech = array_filter([
            'Operativni sistem' => h($asset->os),
            'IP adresa' => $asset->ip_address ? '<span class="mono">' . h($asset->ip_address) . '</span>' : '',
            'MAC adresa' => $asset->mac_address ? '<span class="mono">' . h($asset->mac_address) . '</span>' : '',
            'Procesor' => h($asset->cpu),
            'RAM' => h($asset->ram),
            'Disk' => h($asset->storage),
        ]);
        ?>
        <?php if ($tech): ?>
        <section class="panel">
            <header class="panel-head"><h2>Tehnički podaci</h2></header>
            <dl class="details">
                <?php foreach ($tech as $label => $value): ?><dt><?= h($label) ?></dt><dd><?= $value ?></dd><?php endforeach; ?>
            </dl>
        </section>
        <?php endif; ?>

        <?php if ($isPrinter): ?><?= $this->element('printer_toners', ['asset' => $asset]) ?><?php endif; ?>
        <?= $this->element('asset_services', ['asset' => $asset]) ?>
        <?= $this->element('asset_files', ['asset' => $asset]) ?>

        <section class="panel">
            <header class="panel-head"><h2>Reversi</h2></header>
            <?php if ($reverses->isEmpty()): ?>
                <p class="muted">Sredstvo još nije bilo na reversu.</p>
            <?php else: ?>
            <ul class="item-list">
                <?php foreach ($reverses as $r): ?>
                <li>
                    <?= $this->Html->link($r->number, ['controller' => 'Reverses', 'action' => 'view', $r->id], ['class' => 'mono']) ?>
                    <span class="item-name"><?= $this->Ui->reverseType($r->type) ?> <?= h($r->employee_name) ?></span>
                    <span class="item-meta"><?= $this->Ui->date($r->issue_date) ?> <?= $this->Html->link($this->Ui->icon('printer'), ['controller' => 'Reverses', 'action' => 'pdf', $r->id], ['escape' => false, 'target' => '_blank', 'title' => 'PDF', 'class' => 'icon-link']) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <?php if ($canEdit): ?>
        <section class="danger-zone">
            <div>
                <strong>Brisanje sredstva</strong>
                <p class="muted">Sredstvo se uklanja iz evidencije zajedno sa servisnim zapisima i prilozima. Istorija i reversi ostaju sačuvani.</p>
            </div>
            <?= $this->Ui->deleteButton(['action' => 'delete', $asset->id], 'Trajno obrisati sredstvo ' . $asset->inventory_number . '? Brišu se i servisni zapisi i prilozi; istorija i reversi ostaju.', 'Obriši sredstvo') ?>
        </section>
        <?php endif; ?>
    </div>

    <section class="panel">
        <header class="panel-head"><h2>Istorija</h2></header>
        <?= $this->element('timeline', ['logs' => $asset->asset_logs]) ?>
    </section>
</div>
