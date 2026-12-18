<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="card">
    <h1>IT inventar</h1>
    <p class="sub">Prijavite se da nastavite</p>
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('username', ['label' => 'Korisničko ime', 'required' => true, 'autofocus' => true, 'autocomplete' => 'username']) ?>
    <?= $this->Form->control('password', ['label' => 'Lozinka', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?= $this->Form->button('Prijava') ?>
    <?= $this->Form->end() ?>
</div>
