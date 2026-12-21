<?php
/**
 * Toneri i potrošnja na kartici štampača.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var iterable $tonerMoves
 * @var array $tonerYear
 * @var bool $canEdit
 */
?>
<section class="panel" id="toneri">
    <header class="panel-head">
        <h2>Toneri i potrošnja</h2>
        <span class="muted"><?= date('Y') ?>: <?= (int)$tonerYear['qty'] ?> kom.<?= $tonerYear['cost'] > 0 ? ', ' . $this->Ui->money($tonerYear['cost']) : '' ?></span>
    </header>
    <?php if ($asset->toners): ?>
    <ul class="item-list">
        <?php foreach ($asset->toners as $t): ?>
        <li>
            <span class="ink ink-<?= h($t->color) ?>"></span>
            <?= $this->Html->link($t->name, ['controller' => 'Toners', 'action' => 'view', $t->id], ['class' => 'item-name']) ?>
            <span class="item-meta">na stanju <span class="stock <?= $t->is_low ? 'stock-low' : '' ?>"><?= (int)$t->stock ?></span>
                <?php if ($canEdit): ?><?= $this->Html->link('Izdaj', ['controller' => 'Toners', 'action' => 'issue', $t->id, '?' => ['asset_id' => $asset->id, 'back' => 'asset']]) ?><?php endif; ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
        <p class="muted">Nijedan toner nije povezan sa ovim štampačem. Poveže se u šifarniku tonera ili pri prvom izdavanju.</p>
    <?php endif; ?>

    <?php if (!empty($tonerMoves) && !(is_object($tonerMoves) && $tonerMoves->isEmpty())): ?>
        <h3 class="sub-h">Poslednja izdavanja</h3>
        <ul class="item-list compact">
            <?php foreach ($tonerMoves as $m): ?>
            <li>
                <span class="muted"><?= $this->Ui->date($m->movement_date) ?></span>
                <span class="item-name"><?= h($m->toner?->name) ?> × <?= abs((int)$m->quantity) ?></span>
                <span class="item-meta"><?= h($m->note) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <div class="panel-foot">
        <?= $this->Html->link($this->Ui->icon('printer') . 'Izdaj toner za ovaj štampač', ['controller' => 'Toners', 'action' => 'issue', '?' => ['asset_id' => $asset->id, 'back' => 'asset']], ['escape' => false, 'class' => 'btn btn-secondary']) ?>
        <?= $this->Html->link('Potrošnja svih štampača', ['controller' => 'Toners', 'action' => 'consumption']) ?>
    </div>
    <?php endif; ?>
</section>
