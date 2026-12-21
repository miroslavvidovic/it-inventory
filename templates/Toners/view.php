<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Toner $toner
 * @var iterable<\App\Model\Entity\TonerMovement> $movements
 * @var bool $canEdit
 */
$this->assign('title', $toner->name);
?>
<nav class="crumbs"><?= $this->Html->link('Toneri', ['action' => 'index']) ?> <span aria-hidden="true">/</span> <?= h($toner->name) ?></nav>
<div class="page-head">
    <div>
        <h1 class="toner-title"><span class="ink ink-<?= h($toner->color) ?>"></span><?= h($toner->name) ?></h1>
        <div class="sub"><?= h(implode(', ', array_filter([$toner->part_number, $toner->kind_label, $toner->color_label, $toner->page_yield ? number_format((int)$toner->page_yield, 0, ',', '.') . ' strana' : null]))) ?></div>
    </div>
    <?php if ($canEdit): ?>
    <div class="actions">
        <?= $this->Html->link('Korekcija stanja', ['action' => 'adjust', $toner->id], ['class' => 'btn btn-secondary']) ?>
        <?= $this->Html->link($this->Ui->icon('edit') . 'Izmeni', ['action' => 'edit', $toner->id], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
        <?= $this->Html->link($this->Ui->icon('arrow-in') . 'Prijem', ['action' => 'receive', $toner->id], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
        <?= $this->Html->link($this->Ui->icon('printer') . 'Izdaj', ['action' => 'issue', $toner->id], ['class' => 'btn', 'escape' => false]) ?>
    </div>
    <?php endif; ?>
</div>

<div class="facts">
    <div class="fact"><span class="fact-label">Na stanju</span><span class="fact-value"><span class="stock big <?= $toner->is_low ? 'stock-low' : '' ?>"><?= (int)$toner->stock ?></span>&nbsp;kom.</span></div>
    <div class="fact"><span class="fact-label">Minimum</span><span class="fact-value"><?= (int)$toner->min_stock ?> kom.<?= $toner->is_low ? '&nbsp;<span class="status status-na_servisu">naručiti</span>' : '' ?></span></div>
    <div class="fact"><span class="fact-label">Cena po komadu</span><span class="fact-value"><?= $this->Ui->money($toner->unit_price) ?: '<span class="muted">—</span>' ?></span></div>
    <div class="fact"><span class="fact-label">Vrednost zalihe</span><span class="fact-value"><?= $toner->unit_price !== null ? $this->Ui->money((int)$toner->stock * (float)$toner->unit_price) : '<span class="muted">—</span>' ?></span></div>
</div>

<div class="detail-grid">
    <div>
        <section class="panel">
            <header class="panel-head">
                <h2>Štampači</h2>
                <?php if ($canEdit): ?><?= $this->Html->link('Izmeni', ['action' => 'edit', $toner->id]) ?><?php endif; ?>
            </header>
            <?php if (!$toner->assets): ?>
                <p class="muted">Toner nije povezan ni sa jednim štampačem. Povezuje se u izmeni tonera ili automatski pri prvom izdavanju.</p>
            <?php else: ?>
            <ul class="item-list">
                <?php foreach ($toner->assets as $p): ?>
                <li>
                    <?= $this->Ui->tag($p->inventory_number, ['controller' => 'Assets', 'action' => 'view', $p->id]) ?>
                    <span class="item-name"><?= h($p->name) ?></span>
                    <span class="item-meta"><?= h($p->location?->name ?? $p->employee?->full_name ?? '') ?>
                        <?php if ($canEdit): ?><?= $this->Html->link('Izdaj', ['action' => 'issue', $toner->id, '?' => ['asset_id' => $p->id]]) ?><?php endif; ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
        <?php if ($toner->note): ?><section class="panel"><header class="panel-head"><h2>Napomena</h2></header><p style="margin:0"><?= h($toner->note) ?></p></section><?php endif; ?>
        <?php if ($canEdit): ?>
        <section class="danger-zone">
            <div>
                <strong>Brisanje tonera</strong>
                <p class="muted">Briše se i evidencija prijema i izdavanja, pa nestaje iz izveštaja o potrošnji.</p>
            </div>
            <?= $this->Ui->deleteButton(['action' => 'delete', $toner->id], 'Obrisati toner ' . $toner->name . ' i svu njegovu evidenciju?', 'Obriši toner') ?>
        </section>
        <?php endif; ?>
    </div>

    <section class="panel">
        <header class="panel-head"><h2>Prijem i izdavanje</h2></header>
        <?= $this->element('toner_movements', ['movements' => $movements, 'showToner' => false]) ?>
    </section>
</div>
