<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Employee $employee
 * @var iterable $sectors
 */
$isNew = $employee->isNew();
$this->assign('title', $isNew ? 'Novi zaposleni' : 'Izmena zaposlenog');
?>
<div class="page-head"><h1><?= $isNew ? 'Novi zaposleni' : 'Izmena: ' . h($employee->full_name) ?></h1></div>
<div class="card" style="max-width: 820px">
    <?= $this->Form->create($employee) ?>
    <div class="form-grid">
        <?= $this->Form->control('first_name', ['label' => 'Ime', 'autofocus' => $isNew]) ?>
        <?= $this->Form->control('last_name', ['label' => 'Prezime']) ?>
        <?= $this->Form->control('position', ['label' => 'Radno mesto']) ?>
        <?= $this->Form->control('sector_id', ['label' => 'Sektor', 'options' => $sectors, 'empty' => '— bez sektora —']) ?>
        <?= $this->Form->control('email', ['label' => 'E-mail']) ?>
        <?= $this->Form->control('phone', ['label' => 'Telefon']) ?>
        <div class="full"><?= $this->Form->control('active', ['label' => 'Aktivan (radi u firmi)', 'type' => 'checkbox']) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', $isNew ? ['action' => 'index'] : ['action' => 'view', $employee->id], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
