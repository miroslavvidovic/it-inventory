<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\AssetService $service
 * @var \App\Model\Entity\Asset $asset
 */
$this->assign('title', 'Servis ' . $asset->inventory_number);
?>
<nav class="crumbs">
    <?= $this->Html->link('Sredstva', ['controller' => 'Assets', 'action' => 'index']) ?> <span aria-hidden="true">/</span>
    <?= $this->Html->link($asset->inventory_number, ['controller' => 'Assets', 'action' => 'view', $asset->id]) ?> <span aria-hidden="true">/</span> Servis
</nav>
<div class="page-head"><h1>Servis: <?= h($service->problem) ?></h1></div>
<div class="card" style="max-width: 820px">
    <?= $this->Form->create($service) ?>
    <div class="form-grid">
        <div class="full"><?= $this->Form->control('problem', ['label' => 'Kvar / razlog']) ?></div>
        <?= $this->Form->control('sent_date', ['label' => 'Poslato / prijavljeno', 'type' => 'date']) ?>
        <div class="input date">
            <?= $this->Form->control('returned_date', ['label' => 'Vraćeno / završeno', 'type' => 'date', 'autofocus' => $service->is_open, 'templates' => ['inputContainer' => '{{content}}']]) ?>
            <?php if ($service->is_open && $asset->status === 'na_servisu'): ?>
                <div class="help">Kad upišete datum povratka, status sredstva se vraća na „<?= $asset->employee_id ? 'U upotrebi' : 'Na skladištu' ?>".</div>
            <?php endif; ?>
        </div>
        <?= $this->Form->control('vendor', ['label' => 'Serviser']) ?>
        <?= $this->Form->control('cost', ['label' => 'Trošak', 'type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
        <div class="full"><?= $this->Form->control('work_done', ['label' => 'Šta je urađeno', 'type' => 'textarea', 'rows' => 3]) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', ['controller' => 'Assets', 'action' => 'view', $asset->id, '#' => 'servis'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
