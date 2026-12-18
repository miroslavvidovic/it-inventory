<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="card">
    <div class="login-brand">
        <span class="brand-mark" aria-hidden="true"></span>
        <div>
            <div class="t">IT inventar</div>
            <div class="s">Evidencija opreme i reversa</div>
        </div>
    </div>
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('username', ['label' => 'Korisničko ime', 'required' => true, 'autofocus' => true, 'autocomplete' => 'username']) ?>
    <?= $this->Form->control('password', ['label' => 'Lozinka', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?= $this->Form->button('Prijavi se') ?>
    <?= $this->Form->end() ?>
</div>
