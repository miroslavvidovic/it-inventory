<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var array $roles
 * @var mixed $currentUser
 */
$isNew = $user->isNew();
$isSelf = !$isNew && (int)$user->id === (int)$currentUser->getIdentifier();
$this->assign('title', $isNew ? 'Novi korisnik' : 'Izmena korisnika');
?>
<div class="page-head">
    <h1><?= $isNew ? 'Novi korisnik' : 'Izmena korisnika: ' . h($user->full_name) ?></h1>
</div>
<div class="card" style="max-width: 720px">
    <?= $this->Form->create($user) ?>
    <div class="form-grid">
        <?= $this->Form->control('full_name', ['label' => 'Ime i prezime']) ?>
        <?= $this->Form->control('username', ['label' => 'Korisničko ime', 'autocomplete' => 'off']) ?>
        <?= $this->Form->control('password', [
            'label' => $isNew ? 'Lozinka' : 'Nova lozinka',
            'type' => 'password',
            'required' => $isNew,
            'autocomplete' => 'new-password',
        ]) ?>
        <?= $this->Form->control('role', ['label' => 'Uloga', 'options' => $roles, 'disabled' => $isSelf]) ?>
        <div class="full">
            <?= $this->Form->control('active', ['label' => 'Aktivan (može da se prijavi)', 'type' => 'checkbox', 'disabled' => $isSelf]) ?>
        </div>
    </div>
    <?php if (!$isNew): ?><p class="help">Lozinku ostavite praznu ako je ne menjate.</p><?php endif; ?>
    <?php if ($isSelf): ?><p class="help">Sopstvenu ulogu i status ne možete menjati.</p><?php endif; ?>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
