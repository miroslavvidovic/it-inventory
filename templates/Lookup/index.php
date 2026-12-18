<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $items
 * @var string $title
 * @var string $singular
 * @var string $usedByLabel
 * @var bool $hasNote
 * @var bool $canEdit
 */
$this->assign('title', $title);
?>
<div class="page-head">
    <h1><?= h($title) ?></h1>
    <?php if ($canEdit): ?>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('plus') . 'Dodaj', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
    </div>
    <?php endif; ?>
</div>
<div class="table-wrap" style="max-width: 820px">
    <table>
        <thead><tr><th>Naziv</th><?php if ($hasNote): ?><th>Napomena</th><?php endif; ?><th class="num"><?= h($usedByLabel) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= h($item->name) ?></td>
                <?php if ($hasNote): ?><td><?= h($item->note) ?></td><?php endif; ?>
                <td class="num"><?= (int)$item->used ?></td>
                <td class="row-actions">
                    <?php if ($canEdit): ?>
                        <?= $this->Html->link('Izmeni', ['action' => 'edit', $item->id]) ?>
                        <?= $this->Ui->deleteButton(
                            ['action' => 'delete', $item->id],
                            'Obrisati: ' . $item->name . '?' . ((int)$item->used ? ' Koristi se na ' . (int)$item->used . ' mesta; tamo će ostati prazno.' : ''),
                            'Obriši',
                            'btn-link'
                        ) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($items->isEmpty()): ?>
            <tr><td colspan="4" class="empty">Nema unosa.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
