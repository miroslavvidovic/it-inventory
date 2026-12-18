<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var iterable $categories
 * @var iterable $locations
 * @var iterable $employees
 * @var array $statuses
 */
$isNew = $asset->isNew();
$this->assign('title', $isNew ? 'Novo sredstvo' : 'Izmena sredstva');
?>
<div class="page-head"><h1><?= $isNew ? 'Novo sredstvo' : 'Izmena: ' . h($asset->inventory_number) ?></h1></div>
<div class="card" style="max-width: 900px">
    <?= $this->Form->create($asset) ?>
    <div class="form-grid">
        <div class="form-section">Identifikacija</div>
        <?= $this->Form->control('inventory_number', ['label' => 'Inventarni broj', 'autofocus' => $isNew]) ?>
        <?= $this->Form->control('title', ['label' => 'Naziv', 'placeholder' => 'npr. Laptop direktora finansija, PC vaga Silosi']) ?>
        <?= $this->Form->control('category_id', ['label' => 'Kategorija', 'options' => $categories, 'empty' => '— izaberite —']) ?>
        <?= $this->Form->control('manufacturer', ['label' => 'Proizvođač', 'placeholder' => 'npr. Dell']) ?>
        <?= $this->Form->control('model', ['label' => 'Model', 'placeholder' => 'npr. Latitude 5440']) ?>
        <?= $this->Form->control('serial_number', ['label' => 'Serijski broj']) ?>
        <div class="form-section">Status i zaduženje</div>
        <?= $this->Form->control('status', ['label' => 'Status', 'options' => $statuses]) ?>
        <?= $this->Form->control('location_id', ['label' => 'Lokacija', 'options' => $locations, 'empty' => '— bez lokacije —']) ?>
        <div class="input select">
            <?= $this->Form->control('employee_id', ['label' => 'Zadužen', 'options' => $employees, 'empty' => '— nije zaduženo —', 'templates' => ['inputContainer' => '{{content}}']]) ?>
            <div class="help">Za zaduženje sa potpisom koristite revers.</div>
        </div>
        <div></div>
        <div class="form-section">Nabavka</div>
        <?= $this->Form->control('purchase_date', ['label' => 'Datum nabavke', 'type' => 'date', 'empty' => true]) ?>
        <?= $this->Form->control('purchase_price', ['label' => 'Nabavna cena', 'type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
        <?= $this->Form->control('warranty_until', ['label' => 'Garancija do', 'type' => 'date', 'empty' => true]) ?>
        <div></div>
        <div class="full"><?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'textarea', 'rows' => 3]) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?php if ($isNew): ?>
            <?= $this->Form->button('Sačuvaj i dodaj novo', ['name' => 'save_and_new', 'value' => '1', 'class' => 'btn btn-secondary']) ?>
        <?php endif; ?>
        <?= $this->Html->link('Odustani', $isNew ? ['action' => 'index'] : ['action' => 'view', $asset->id], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
