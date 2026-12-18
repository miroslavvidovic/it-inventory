<?php
/**
 * Nalepnice sa QR kodom. Mere su u milimetrima, štampati u stvarnoj veličini (100%).
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Asset> $assets
 * @var array<int, string> $codes
 * @var string $format
 * @var int $skip
 * @var array $formats
 * @var array $ids
 * @var array $filters
 * @var string $company
 */
$this->assign('title', 'Nalepnice');
[$fLabel, $w, $h, $cols, $rows, $top, $left, $gap] = $formats[$format];
$isRoll = $format === 'roll-62';
$count = $assets->count();
$perPage = $cols * $rows;
$cells = array_merge(array_fill(0, $isRoll ? 0 : $skip, null), $assets->toList());
$pages = array_chunk($cells, $perPage);
$qrSize = $h - 6; // QR je kvadrat skoro visine nalepnice
$query = $ids ? ['ids' => $ids] : $filters;
?>
<style>
    @page { size: <?= $isRoll ? "{$w}mm {$h}mm" : 'A4' ?>; margin: 0; }
    .sheet { width: <?= $isRoll ? $w : 210 ?>mm; height: <?= $isRoll ? $h : 297 ?>mm; padding: <?= $top ?>mm 0 0 <?= $left ?>mm;
             display: grid; grid-template-columns: repeat(<?= $cols ?>, <?= $w ?>mm); grid-auto-rows: <?= $h ?>mm; column-gap: <?= $gap ?>mm; }
    .label { width: <?= $w ?>mm; height: <?= $h ?>mm; }
    .label .qr { width: <?= $qrSize ?>mm; height: <?= $qrSize ?>mm; }
</style>

<div class="print-toolbar">
    <div class="pt-left">
        <?= $this->Html->link('← Nazad', $ids && count($ids) === 1 ? ['action' => 'view', $ids[0]] : ['action' => 'index', '?' => $filters], ['class' => 'btn btn-secondary']) ?>
        <div>
            <strong>Nalepnice: <?= $count ?></strong>
            <span class="muted"><?= $isRoll ? $count . ' nalepnica na traci' : count($pages) . ' ' . (count($pages) === 1 ? 'list' : 'lista') . ' A4' ?></span>
        </div>
    </div>
    <form method="get" class="pt-form">
        <?php foreach ($query as $k => $v): ?>
            <?php foreach ((array)$v as $vv): ?><input type="hidden" name="<?= h($k) ?><?= is_array($v) ? '[]' : '' ?>" value="<?= h($vv) ?>"><?php endforeach; ?>
        <?php endforeach; ?>
        <label>Format
            <select name="format" onchange="this.form.submit()">
                <?php foreach ($formats as $key => $f): ?><option value="<?= h($key) ?>" <?= $key === $format ? 'selected' : '' ?>><?= h($f[0]) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?php if (!$isRoll): ?>
        <label title="Ako je deo arka već iskorišćen, preskočite toliko polja">Preskoči polja
            <input type="number" name="skip" value="<?= $skip ?>" min="0" max="<?= $perPage - 1 ?>" onchange="this.form.submit()">
        </label>
        <?php endif; ?>
    </form>
    <button type="button" onclick="window.print()"><?= $this->Ui->icon('printer') ?>Štampaj</button>
</div>
<p class="print-hint">U prozoru za štampu izaberite <strong>veličinu 100 %</strong> (ne „Prilagodi stranici") i isključite zaglavlja i podnožja.</p>

<?php if ($count === 0): ?>
    <p class="print-hint">Nema sredstava za štampu.</p>
<?php endif; ?>

<?php foreach ($pages as $page): ?>
<div class="sheet<?= $isRoll ? ' roll' : '' ?>">
    <?php foreach ($page as $asset): ?>
        <?php if ($asset === null): ?><div class="label empty"></div><?php continue; endif; ?>
        <div class="label">
            <div class="qr"><?= $codes[$asset->id] ?></div>
            <div class="label-text">
                <?php $len = mb_strlen($asset->inventory_number); ?>
                <div class="label-code<?= $len > 13 ? ' xs' : ($len > 10 ? ' sm' : '') ?>"><?= h($asset->inventory_number) ?></div>
                <div class="label-name"><?= h($asset->name) ?></div>
                <?php if ($company !== ''): ?><div class="label-company"><?= h($company) ?></div><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
