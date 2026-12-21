<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Toner|null $toner
 * @var array $tonerList
 */
$this->assign('title', 'Prijem tonera');
?>
<nav class="crumbs"><?= $this->Html->link('Toneri', ['action' => 'index']) ?> <span aria-hidden="true">/</span> Prijem</nav>
<div class="page-head">
    <div>
        <h1>Prijem tonera</h1>
        <div class="sub">Nabavljeni toneri se dodaju na stanje.</div>
    </div>
</div>
<?php if (!$tonerList): ?>
    <div class="panel empty">Prvo dodajte toner u šifarnik. <?= $this->Html->link('Novi toner', ['action' => 'add']) ?></div>
<?php else: ?>
<div class="card" style="max-width: 720px">
    <?= $this->Form->create(null) ?>
    <div class="form-grid">
        <div class="full"><?= $this->Form->control('toner_id', ['label' => 'Toner', 'options' => $tonerList, 'value' => $toner?->id, 'empty' => '— izaberite —', 'required' => true]) ?></div>
        <?= $this->Form->control('quantity', ['label' => 'Količina (komada)', 'type' => 'number', 'min' => 1, 'value' => 1, 'required' => true, 'autofocus' => (bool)$toner]) ?>
        <?= $this->Form->control('movement_date', ['label' => 'Datum prijema', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
        <?= $this->Form->control('unit_price', ['label' => 'Cena po komadu', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'value' => $toner?->unit_price]) ?>
        <?= $this->Form->control('supplier', ['label' => 'Dobavljač', 'type' => 'text', 'placeholder' => 'npr. naziv dobavljača']) ?>
        <div class="full"><?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'text', 'placeholder' => 'npr. broj računa ili otpremnice']) ?></div>
    </div>
    <p class="help">Upisana cena postaje i nova cena tonera, koja se koristi za obračun potrošnje.</p>
    <div class="form-actions">
        <?= $this->Form->button('Upiši prijem') ?>
        <?= $this->Html->link('Odustani', $toner ? ['action' => 'view', $toner->id] : ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
<?php endif; ?>
