<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Promena lozinke');
?>
<div class="page-head"><h1>Promena lozinke</h1></div>
<div class="card" style="max-width: 420px">
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('current_password', ['label' => 'Trenutna lozinka', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?= $this->Form->control('new_password', ['label' => 'Nova lozinka (najmanje 8 znakova)', 'type' => 'password', 'required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
    <?= $this->Form->control('repeat_password', ['label' => 'Ponovite novu lozinku', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <div class="form-actions">
        <?= $this->Form->button('Promeni lozinku') ?>
        <?= $this->Html->link('Odustani', '/', ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
