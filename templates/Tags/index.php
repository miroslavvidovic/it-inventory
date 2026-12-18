<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Tag> $tags
 * @var array $colors
 * @var bool $canEdit
 */
$this->assign('title', 'Tagovi');
?>
<div class="page-head">
    <div>
        <h1>Tagovi</h1>
        <div class="sub">Slobodne oznake za opremu, npr. „Rezerva", „Za otpis 2027", „Sala za sastanke". Jedno sredstvo može imati više tagova.</div>
    </div>
    <?php if ($canEdit): ?>
    <div class="actions"><?= $this->Html->link($this->Ui->icon('plus') . 'Novi tag', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?></div>
    <?php endif; ?>
</div>
<div class="table-wrap" style="max-width: 820px">
    <table>
        <thead><tr><th>Tag</th><th>Boja</th><th class="num">Sredstava</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($tags as $tag): ?>
            <tr>
                <td><?= $this->Ui->tagChip($tag, true) ?></td>
                <td class="muted"><?= h($colors[$tag->color] ?? $tag->color) ?></td>
                <td class="num"><?= (int)$tag->used ? $this->Html->link((string)(int)$tag->used, ['controller' => 'Assets', 'action' => 'index', '?' => ['tag_id' => $tag->id]]) : '0' ?></td>
                <td class="row-actions">
                    <?php if ($canEdit): ?>
                        <?= $this->Html->link('Izmeni', ['action' => 'edit', $tag->id]) ?>
                        <?= $this->Ui->deleteButton(
                            ['action' => 'delete', $tag->id],
                            'Obrisati tag „' . $tag->name . '"?' . ((int)$tag->used ? ' Biće uklonjen sa ' . (int)$tag->used . ' sredstava.' : ''),
                            'Obriši',
                            'btn-link'
                        ) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($tags->isEmpty()): ?>
            <tr><td colspan="4" class="empty">Još nema tagova.<?php if ($canEdit): ?> Napravite ih ovde ili direktno u formi sredstva, upisivanjem novog naziva.<?php endif; ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
