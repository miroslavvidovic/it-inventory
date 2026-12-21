<?php
/**
 * Lista promena stanja tonera.
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\TonerMovement> $movements
 * @var bool $showToner
 * @var bool $showPrinter
 * @var bool $canEdit
 */
$showToner ??= false;
$showPrinter ??= true;
$n = 0;
?>
<ul class="moves">
<?php foreach ($movements as $m): $n++; ?>
    <li class="move move-<?= h($m->type) ?>">
        <span class="move-qty"><?= $m->quantity > 0 ? '+' : '−' ?><?= abs((int)$m->quantity) ?></span>
        <div class="move-body">
            <div>
                <strong><?= h($m->type_label) ?></strong>
                <?php if ($showToner && $m->toner): ?> <?= $this->Html->link($m->toner->name, ['controller' => 'Toners', 'action' => 'view', $m->toner_id]) ?><?php endif; ?>
                <?php if ($showPrinter && $m->type === 'izdavanje'): ?>
                    za <?= $m->asset_id
                        ? $this->Html->link(explode(' – ', (string)$m->asset_label)[0], ['controller' => 'Assets', 'action' => 'view', $m->asset_id], ['class' => 'tag'])
                        : '<span class="tag">' . h(explode(' – ', (string)$m->asset_label)[0] ?: '?') . '</span>' ?>
                <?php endif; ?>
            </div>
            <div class="muted small">
                <?= implode(', ', array_filter([
                    $this->Ui->date($m->movement_date),
                    $m->type === 'izdavanje' ? h($m->sector_name ?: $m->location_name) : null,
                    $m->supplier ? h($m->supplier) : null,
                    $m->unit_price !== null ? $this->Ui->money($m->unit_price) . ' / kom.' : null,
                    h($m->note),
                    'stanje posle: ' . (int)$m->stock_after,
                    h($m->user_name),
                ])) ?>
            </div>
        </div>
        <?php if ($canEdit): ?>
            <?= $this->Form->postLink('Storno', ['controller' => 'Toners', 'action' => 'cancelMovement', $m->id], [
                'confirm' => 'Stornirati ovaj zapis? Stanje tonera se vraća za ' . (-(int)$m->quantity) . ' kom.',
                'class' => 'btn-link move-cancel',
            ]) ?>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
<?php if ($n === 0): ?><li class="muted">Još nema prijema ni izdavanja.</li><?php endif; ?>
</ul>
