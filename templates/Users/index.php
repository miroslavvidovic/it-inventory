<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\User> $users
 * @var array $roles
 * @var mixed $currentUser
 */
$this->assign('title', 'Korisnici');
?>
<div class="page-head">
    <div>
        <h1>Korisnici</h1>
        <div class="sub">Nalozi za prijavu u aplikaciju</div>
    </div>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('plus') . 'Novi korisnik', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
    </div>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Ime i prezime</th><th>Korisničko ime</th><th>Uloga</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td class="nowrap"><?= $this->Ui->avatar($user->full_name, 'sm') ?> <?= h($user->full_name) ?></td>
                <td><?= h($user->username) ?></td>
                <td><?= h($roles[$user->role] ?? $user->role) ?></td>
                <td><?= $user->active ? 'Aktivan' : '<span class="muted">Neaktivan</span>' ?></td>
                <td class="row-actions">
                    <?= $this->Html->link('Izmeni', ['action' => 'edit', $user->id]) ?>
                    <?php if ((int)$user->id !== (int)$currentUser->getIdentifier()): ?>
                        <?= $this->Ui->deleteButton(['action' => 'delete', $user->id], 'Obrisati korisnika ' . $user->full_name . '?', 'Obriši', 'btn-link') ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
