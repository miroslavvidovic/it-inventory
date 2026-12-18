<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $reverses
 * @var array $ids
 */
$this->assign('title', 'Kreirani reversi');
$n = is_countable($reverses) ? count($reverses) : $reverses->count();
?>
<nav class="crumbs"><?= $this->Html->link('Reversi', ['action' => 'index']) ?> <span aria-hidden="true">/</span> Kreirani reversi</nav>
<div class="page-head">
    <div>
        <h1>Kreirano reversa: <?= $n ?></h1>
        <div class="sub">Odštampajte ih odjednom; svaki revers je na svojoj strani.</div>
    </div>
    <?php if ($n): ?>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('printer') . 'Zbirni PDF za štampu', ['action' => 'pdfBatch'], ['class' => 'btn', 'escape' => false, 'target' => '_blank']) ?>
    </div>
    <?php endif; ?>
</div>
<?php if ($n): ?>
<div class="table-wrap">
    <table>
        <thead><tr><th>Broj</th><th>Zaposleni</th><th>Sektor</th><th class="num">Stavki</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($reverses as $r): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $r->id]) ?>">
                <td class="nowrap"><?= $this->Html->link($r->number, ['action' => 'view', $r->id], ['class' => 'mono']) ?></td>
                <td class="nowrap"><?= $this->Ui->avatar($r->employee_name, 'sm') ?> <?= h($r->employee_name) ?></td>
                <td><?= h($r->sector_name) ?></td>
                <td class="num"><?= count($r->reverse_items) ?></td>
                <td class="row-actions"><?= $this->Html->link($this->Ui->icon('printer'), ['action' => 'pdf', $r->id], ['escape' => false, 'target' => '_blank', 'class' => 'icon-link', 'title' => 'PDF']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
