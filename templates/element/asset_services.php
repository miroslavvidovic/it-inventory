<?php
/**
 * Servis i kvarovi na kartici sredstva.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var bool $canEdit
 */
$services = $asset->asset_services ?? [];
$total = 0.0;
foreach ($services as $s) {
    $total += (float)$s->cost;
}
$open = array_filter($services, fn($s) => $s->is_open);
?>
<section class="panel" id="servis">
    <header class="panel-head">
        <h2>Servis i kvarovi</h2>
        <?php if ($services): ?>
            <span class="muted"><?= count($services) ?> <?= count($services) === 1 ? 'zapis' : 'zapisa' ?><?= $total > 0 ? ', ukupno ' . $this->Ui->money($total) : '' ?></span>
        <?php endif; ?>
    </header>

    <?php if (!$services): ?>
        <p class="muted">Nema zabeleženih kvarova ni servisa.</p>
    <?php else: ?>
    <ul class="service-list">
        <?php foreach ($services as $s): ?>
        <li class="<?= $s->is_open ? 'open' : '' ?>">
            <div class="service-head">
                <strong><?= h($s->problem) ?></strong>
                <?php if ($s->is_open): ?><span class="status status-na_servisu">Na servisu</span><?php endif; ?>
                <span class="service-cost"><?= $s->cost !== null ? $this->Ui->money($s->cost) : '' ?></span>
            </div>
            <div class="service-meta"><?= implode(', ', array_filter([
                $this->Ui->date($s->sent_date) . ($s->returned_date ? ' – ' . $this->Ui->date($s->returned_date) : ''),
                $s->returned_date ? null : 'još nije vraćeno',
                h($s->vendor),
            ])) ?><span class="muted">, upisao <?= h($s->user_name) ?></span></div>
            <?php if ($s->work_done): ?><div class="service-work"><?= nl2br(h($s->work_done)) ?></div><?php endif; ?>
            <?php if ($canEdit): ?>
            <div class="service-actions">
                <?= $this->Html->link($s->is_open ? 'Upiši povratak' : 'Izmeni', ['controller' => 'AssetServices', 'action' => 'edit', $s->id]) ?>
                <?= $this->Ui->deleteButton(['controller' => 'AssetServices', 'action' => 'delete', $s->id], 'Obrisati ovaj zapis o servisu?', 'Obriši', 'btn-link') ?>
            </div>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <details class="inline-form" <?= $services ? '' : 'open' ?>>
        <summary><?= $this->Ui->icon('plus') ?>Upiši kvar ili servis</summary>
        <?= $this->Form->create(null, ['url' => ['controller' => 'AssetServices', 'action' => 'add', $asset->id]]) ?>
        <div class="form-grid">
            <div class="full"><?= $this->Form->control('problem', ['label' => 'Kvar / razlog', 'required' => true, 'placeholder' => 'npr. Ne pali se, zamena diska, redovan servis']) ?></div>
            <?= $this->Form->control('sent_date', ['label' => 'Poslato / prijavljeno', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
            <?= $this->Form->control('returned_date', ['label' => 'Vraćeno / završeno', 'type' => 'date']) ?>
            <?= $this->Form->control('vendor', ['label' => 'Serviser', 'placeholder' => 'npr. IT služba, ovlašćeni servis']) ?>
            <?= $this->Form->control('cost', ['label' => 'Trošak', 'type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
            <div class="full"><?= $this->Form->control('work_done', ['label' => 'Šta je urađeno', 'type' => 'textarea', 'rows' => 2]) ?></div>
            <?php if ($asset->status !== 'na_servisu'): ?>
            <div class="full"><?= $this->Form->control('set_status', ['type' => 'checkbox', 'checked' => true, 'label' => 'Promeni status sredstva u „Na servisu" (ako nije unet datum povratka)']) ?></div>
            <?php endif; ?>
        </div>
        <div class="form-actions"><?= $this->Form->button('Sačuvaj servis') ?></div>
        <?= $this->Form->end() ?>
    </details>
    <?php endif; ?>
</section>
