<?php
/**
 * @var \App\View\AppView $this
 * @var array $groups
 * @var iterable $sectors
 * @var string $sectorId
 */
$this->assign('title', 'Reversi za postojeća zaduženja');
$assetCount = array_sum(array_map(fn($g) => count($g['assets']), $groups));
?>
<nav class="crumbs"><?= $this->Html->link('Reversi', ['action' => 'index']) ?> <span aria-hidden="true">/</span> Postojeća zaduženja</nav>
<div class="page-head">
    <div>
        <h1>Reversi za postojeća zaduženja</h1>
        <div class="sub">Oprema koja je zadužena na zaposlene, a nema revers o zaduženju, npr. posle uvoza iz PDQ-a.</div>
    </div>
</div>

<form method="get" class="filters">
    <select name="sector_id" onchange="this.form.submit()" aria-label="Sektor">
        <option value="">Svi sektori</option>
        <option value="none" <?= $sectorId === 'none' ? 'selected' : '' ?>>— bez sektora —</option>
        <?php foreach ($sectors as $id => $name): ?>
            <option value="<?= (int)$id ?>" <?= (string)$id === $sectorId ? 'selected' : '' ?>><?= h($name) ?></option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Prikaži</button></noscript>
</form>

<?php if (!$groups): ?>
    <div class="panel empty">Sva zaduženja<?= $sectorId !== '' ? ' u ovom sektoru' : '' ?> već imaju revers.</div>
<?php else: ?>
<?= $this->Form->create(null, ['id' => 'bulk-rev']) ?>
<div class="panel bulk-rev-head">
    <div class="form-grid">
        <?= $this->Form->control('issue_date', ['label' => 'Datum reversa', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
        <?= $this->Form->control('note', ['label' => 'Napomena na svim reversima (nije obavezno)', 'type' => 'text', 'placeholder' => 'npr. Revers za opremu zaduženu pre uvođenja evidencije']) ?>
    </div>
    <div class="bulk-rev-actions">
        <span><strong id="sel-emp"><?= count($groups) ?></strong> zaposlenih, <strong id="sel-assets"><?= $assetCount ?></strong> sredstava</span>
        <?= $this->Form->button('Kreiraj reverse', ['id' => 'bulk-rev-submit']) ?>
    </div>
</div>

<div class="table-wrap">
    <table>
        <thead><tr>
            <th class="check"><input type="checkbox" id="rev-all" checked aria-label="Izaberi sve"></th>
            <th>Zaposleni</th>
            <th>Sektor</th>
            <th>Sredstva bez reversa</th>
        </tr></thead>
        <tbody>
        <?php foreach ($groups as $eid => $g): ?>
            <tr class="picked">
                <td class="check"><input type="checkbox" name="employee_ids[]" value="<?= (int)$eid ?>" checked data-n="<?= count($g['assets']) ?>" aria-label="<?= h($g['employee']->full_name) ?>"></td>
                <td class="nowrap"><?= $this->Ui->avatar($g['employee']->full_name, 'sm') ?> <?= $this->Html->link($g['employee']->full_name, ['controller' => 'Employees', 'action' => 'view', $eid]) ?></td>
                <td><?= h($g['employee']->sector?->name) ?></td>
                <td class="tag-cell">
                    <?php foreach ($g['assets'] as $a): ?>
                        <?= $this->Ui->tag($a->inventory_number, ['controller' => 'Assets', 'action' => 'view', $a->id]) ?>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->Form->end() ?>
<script>
(function () {
    var boxes = Array.prototype.slice.call(document.querySelectorAll('input[name="employee_ids[]"]'));
    var all = document.getElementById('rev-all');
    function sync() {
        var e = 0, a = 0;
        boxes.forEach(function (b) { b.closest('tr').classList.toggle('picked', b.checked); if (b.checked) { e++; a += +b.getAttribute('data-n'); } });
        document.getElementById('sel-emp').textContent = e;
        document.getElementById('sel-assets').textContent = a;
        all.checked = e === boxes.length; all.indeterminate = e > 0 && e < boxes.length;
        var btn = document.getElementById('bulk-rev-submit');
        btn.disabled = e === 0;
        btn.textContent = e === 1 ? 'Kreiraj 1 revers' : 'Kreiraj ' + e + ' reversa';
    }
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
    document.getElementById('bulk-rev').addEventListener('submit', function (e) {
        if (!window.confirm('Kreirati reverse za ' + document.getElementById('sel-emp').textContent + ' zaposlenih?')) { e.preventDefault(); }
    });
    sync();
})();
</script>
<?php endif; ?>
