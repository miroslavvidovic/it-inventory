<?php
/**
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $item
 * @var string $title
 * @var string $singular
 * @var bool $hasNote
 */
$heading = $item->isNew() ? 'Nova ' . $singular : 'Izmena: ' . $item->name;
if ($item->isNew() && $singular === 'sektor') {
    $heading = 'Novi sektor';
}
$this->assign('title', $title);
?>
<div class="page-head"><h1><?= h($heading) ?></h1></div>
<div class="card" style="max-width: 560px">
    <?= $this->Form->create($item) ?>
    <?= $this->Form->control('name', ['label' => 'Naziv', 'autofocus' => true]) ?>
    <?php if ($hasNote): ?>
        <?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'text']) ?>
    <?php endif; ?>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
