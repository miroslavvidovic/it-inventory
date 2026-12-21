<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Toner> $toners
 * @var array $filters
 * @var array $issued
 * @var array $colors
 * @var int $lowCount
 * @var string $year
 * @var bool $canEdit
 */
$this->assign('title', 'Toneri');
$field = ['inputContainer' => '<div class="field">{{content}}</div>'];
?>
<div class="page-head">
    <div>
        <h1>Toneri</h1>
        <div class="sub">Stanje potrošnog materijala za štampače, prijem i izdavanje.</div>
    </div>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('history') . 'Potrošnja', ['action' => 'consumption'], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
        <?php if ($canEdit): ?>
            <?= $this->Html->link($this->Ui->icon('arrow-in') . 'Prijem', ['action' => 'receive'], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
            <?= $this->Html->link($this->Ui->icon('printer') . 'Izdaj toner', ['action' => 'issue'], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
            <?= $this->Html->link($this->Ui->icon('plus') . 'Novi toner', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($lowCount > 0 && $filters['low'] !== '1'): ?>
<div class="callout warn">
    <div><strong><?= $lowCount ?> <?= $lowCount === 1 ? 'toner je' : 'tonera je' ?> na minimumu ili ispod njega.</strong>
        <span class="muted">Vreme je za nabavku.</span></div>
    <?= $this->Html->link('Prikaži', ['action' => 'index', '?' => ['low' => 1]], ['class' => 'btn btn-secondary']) ?>
</div>
<?php endif; ?>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Naziv, šifra, štampač…', 'templates' => $field]) ?>
<?= $this->Form->control('color', ['label' => false, 'options' => $colors, 'empty' => 'Sve boje', 'templates' => $field]) ?>
<?= $this->Form->control('low', ['label' => false, 'options' => ['1' => 'Samo pri kraju'], 'empty' => 'Sva stanja', 'templates' => $field]) ?>
<?= $this->Form->button('Traži') ?>
<?= $this->Form->end() ?>

<div class="table-wrap">
    <table>
        <thead><tr>
            <th>Toner</th>
            <th>Za štampače</th>
            <th class="num">Na stanju</th>
            <th class="num">Minimum</th>
            <th class="num">Izdato <?= h($year) ?>.</th>
            <th class="num">Cena</th>
            <th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($toners as $t): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $t->id]) ?>" class="<?= $t->is_low ? 'low-row' : '' ?>">
                <td>
                    <div class="toner-name"><span class="ink ink-<?= h($t->color) ?>" title="<?= h($t->color_label) ?>"></span>
                        <?= $this->Html->link($t->name, ['action' => 'view', $t->id]) ?></div>
                    <?php if ($t->part_number): ?><div class="mono muted small"><?= h($t->part_number) ?></div><?php endif; ?>
                </td>
                <td class="tag-cell">
                    <?php foreach (array_slice((array)$t->assets, 0, 4) as $p): ?>
                        <?= $this->Ui->tag($p->inventory_number, ['controller' => 'Assets', 'action' => 'view', $p->id]) ?>
                    <?php endforeach; ?>
                    <?php if (count((array)$t->assets) > 4): ?><span class="muted small">+<?= count($t->assets) - 4 ?></span><?php endif; ?>
                    <?php if (!$t->assets): ?><span class="muted small">nije povezan</span><?php endif; ?>
                </td>
                <td class="num"><span class="stock <?= $t->is_low ? 'stock-low' : '' ?>"><?= (int)$t->stock ?></span></td>
                <td class="num muted"><?= (int)$t->min_stock ?></td>
                <td class="num"><?= (int)($issued[$t->id] ?? 0) ?></td>
                <td class="num"><?= $this->Ui->money($t->unit_price) ?></td>
                <td class="row-actions">
                    <?php if ($canEdit): ?>
                        <?= $this->Html->link('Izdaj', ['action' => 'issue', $t->id]) ?>
                        <?= $this->Html->link('Prijem', ['action' => 'receive', $t->id]) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($toners->isEmpty()): ?>
            <tr><td colspan="7" class="empty">
                <?php if ($filters['q'] !== '' || $filters['low'] !== '' || $filters['color'] !== ''): ?>Nijedan toner ne odgovara filterima.
                <?php elseif ($canEdit): ?>Još nema tonera. Dodajte prvi i povežite ga sa štampačima.<br><?= $this->Html->link('Novi toner', ['action' => 'add'], ['class' => 'btn']) ?>
                <?php else: ?>Još nema tonera.<?php endif; ?>
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
