<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Toner $toner
 */
$this->assign('title', 'Korekcija stanja');
?>
<nav class="crumbs"><?= $this->Html->link('Toneri', ['action' => 'index']) ?> <span aria-hidden="true">/</span> <?= $this->Html->link($toner->name, ['action' => 'view', $toner->id]) ?> <span aria-hidden="true">/</span> Korekcija</nav>
<div class="page-head">
    <div>
        <h1>Korekcija stanja: <?= h($toner->name) ?></h1>
        <div class="sub">Upišite koliko komada stvarno ima posle prebrojavanja. Razlika se beleži kao korekcija, ne kao potrošnja.</div>
    </div>
</div>
<div class="card" style="max-width: 520px">
    <?= $this->Form->create(null) ?>
    <div class="input"><label>Stanje u evidenciji</label><div class="static-value"><?= (int)$toner->stock ?> kom.</div></div>
    <?= $this->Form->control('actual_stock', ['label' => 'Stvarno stanje (komada)', 'type' => 'number', 'min' => 0, 'value' => (int)$toner->stock, 'required' => true, 'autofocus' => true]) ?>
    <?= $this->Form->control('note', ['label' => 'Razlog', 'type' => 'text', 'placeholder' => 'npr. godišnji popis, oštećen toner']) ?>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj stanje') ?>
        <?= $this->Html->link('Odustani', ['action' => 'view', $toner->id], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
