<?php
/**
 * @var \App\View\AppView $this
 * @var array $rows
 * @var \Cake\I18n\Date $from
 * @var \Cake\I18n\Date $to
 * @var string $group
 * @var string $groupLabel
 * @var array $groups
 */
$this->assign('title', 'Potrošnja tonera');
$totalQty = array_sum(array_map(fn($r) => (int)$r['qty'], $rows));
$totalCost = array_sum(array_map(fn($r) => (float)$r['cost'], $rows));
$unpriced = array_sum(array_map(fn($r) => (int)$r['unpriced'], $rows));
$max = max(array_map(fn($r) => (int)$r['qty'], $rows) ?: [1]);
$params = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'group' => $group];
$year = (int)date('Y');
$presets = [
    'Ova godina' => [date('Y-01-01'), date('Y-m-d')],
    'Prošla godina' => [($year - 1) . '-01-01', ($year - 1) . '-12-31'],
    'Ovaj mesec' => [date('Y-m-01'), date('Y-m-d')],
    'Poslednjih 12 meseci' => [date('Y-m-d', strtotime('-12 months')), date('Y-m-d')],
];
?>
<nav class="crumbs"><?= $this->Html->link('Toneri', ['action' => 'index']) ?> <span aria-hidden="true">/</span> Potrošnja</nav>
<div class="page-head">
    <div>
        <h1>Potrošnja tonera</h1>
        <div class="sub">Izdati toneri od <?= $from->format('d.m.Y.') ?> do <?= $to->format('d.m.Y.') ?></div>
    </div>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('download') . 'Preuzmi CSV', ['action' => 'consumption', '?' => $params + ['format' => 'csv']], ['class' => 'btn btn-secondary', 'escape' => false]) ?>
    </div>
</div>

<form method="get" class="filters report-filters">
    <label>Od <input type="date" name="from" value="<?= h($params['from']) ?>"></label>
    <label>Do <input type="date" name="to" value="<?= h($params['to']) ?>"></label>
    <label>Po
        <select name="group">
            <?php foreach ($groups as $key => $label): ?><option value="<?= h($key) ?>" <?= $key === $group ? 'selected' : '' ?>><?= h(mb_strtolower($label)) ?></option><?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Prikaži</button>
    <span class="presets">
        <?php foreach ($presets as $label => [$f, $t]): ?>
            <?= $this->Html->link($label, ['action' => 'consumption', '?' => ['from' => $f, 'to' => $t, 'group' => $group]], ['class' => 'chip' . ($params['from'] === $f && $params['to'] === $t ? ' on' : '')]) ?>
        <?php endforeach; ?>
    </span>
</form>

<section class="kpis kpis-3">
    <div class="kpi"><span class="kpi-label">Izdato komada</span><span class="kpi-value"><?= $totalQty ?></span><span class="kpi-note">u izabranom periodu</span></div>
    <div class="kpi"><span class="kpi-label">Trošak</span><span class="kpi-value"><?= $this->Ui->money($totalCost) ?: '0,00' ?></span>
        <span class="kpi-note"><?= $unpriced ? $unpriced . ' kom. bez cene nije uračunato' : 'po ceni u trenutku izdavanja' ?></span></div>
    <div class="kpi"><span class="kpi-label"><?= h($groupLabel) ?></span><span class="kpi-value"><?= count($rows) ?></span><span class="kpi-note">sa potrošnjom</span></div>
</section>

<div class="table-wrap">
    <table>
        <thead><tr><th><?= h($groupLabel) ?></th><th style="width:40%"></th><th class="num">Komada</th><th class="num">Trošak</th><th class="num">Udeo</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $group === 'month' ? h(\Cake\I18n\Date::parse($r['label'] . '-01')->format('m.Y.')) : h($r['label']) ?></td>
                <td><span class="bar-track"><span class="bar-fill" style="width: <?= round((int)$r['qty'] / $max * 100) ?>%"></span></span></td>
                <td class="num"><strong><?= (int)$r['qty'] ?></strong></td>
                <td class="num"><?= $this->Ui->money($r['cost']) ?></td>
                <td class="num muted"><?= $totalQty ? round((int)$r['qty'] / $totalQty * 100) : 0 ?>%</td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="empty">U ovom periodu nije izdat nijedan toner.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($rows): ?>
        <tfoot><tr><th>Ukupno</th><th></th><th class="num"><?= $totalQty ?></th><th class="num"><?= $this->Ui->money($totalCost) ?></th><th></th></tr></tfoot>
        <?php endif; ?>
    </table>
</div>
<p class="help">Sektor i lokacija su oni koje je štampač imao u trenutku izdavanja tonera.</p>
