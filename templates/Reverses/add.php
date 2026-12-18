<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reverse $reverse
 * @var iterable<\App\Model\Entity\Employee> $employees
 * @var iterable<\App\Model\Entity\Asset> $assets
 * @var array $selected
 * @var array $types
 */
$this->assign('title', 'Novi revers');
$employeeOptions = [];
foreach ($employees as $e) {
    $employeeOptions[$e->id] = $e->last_name . ' ' . $e->first_name . ($e->sector ? ' — ' . $e->sector->name : '');
}
$selected = array_map('strval', $selected);
?>
<div class="page-head">
    <div>
        <h1>Novi revers</h1>
        <div class="sub">Broj reversa se dodeljuje automatski pri snimanju.</div>
    </div>
</div>
<?= $this->Form->create($reverse, ['id' => 'reverse-form']) ?>
<div class="card">
    <div class="form-grid">
        <?= $this->Form->control('type', ['label' => 'Vrsta', 'options' => $types, 'id' => 'rev-type']) ?>
        <?= $this->Form->control('issue_date', ['label' => 'Datum', 'type' => 'date']) ?>
        <?= $this->Form->control('employee_id', ['label' => 'Zaposleni', 'options' => $employeeOptions, 'empty' => '— izaberite zaposlenog —', 'id' => 'rev-employee']) ?>
        <?= $this->Form->control('note', ['label' => 'Napomena (štampa se na reversu)', 'type' => 'text']) ?>
    </div>
</div>

<h2>Sredstva</h2>
<p class="muted" style="margin-top:-.4rem"><span id="picker-hint"></span> <span class="picker-count" id="picker-count"></span></p>
<div class="filters">
    <input type="search" id="asset-search" placeholder="Filtriraj po inv. broju, nazivu, serijskom broju…">
</div>
<div class="table-wrap asset-picker">
    <table>
        <thead><tr><th></th><th>Inv. broj</th><th>Kategorija</th><th>Naziv</th><th>Serijski broj</th><th>Trenutno zadužen</th></tr></thead>
        <tbody id="asset-rows">
        <?php foreach ($assets as $a): ?>
            <tr data-employee="<?= (int)$a->employee_id ?>"
                data-text="<?= h(mb_strtolower($a->inventory_number . ' ' . $a->name . ' ' . $a->serial_number . ' ' . ($a->category?->name ?? ''))) ?>">
                <td><input type="checkbox" name="asset_ids[]" value="<?= (int)$a->id ?>" <?= in_array((string)$a->id, $selected, true) ? 'checked' : '' ?>></td>
                <td class="nowrap"><?= $this->Ui->tag($a->inventory_number) ?></td>
                <td><?= h($a->category?->name) ?></td>
                <td><?= h($a->name) ?></td>
                <td class="mono"><?= h($a->serial_number) ?></td>
                <td><?= h($a->employee?->full_name) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr id="no-assets" class="hidden"><td colspan="6" class="empty"></td></tr>
        </tbody>
    </table>
</div>
<div class="form-actions" style="margin-top:1rem">
    <?= $this->Form->button('Kreiraj revers') ?>
    <?= $this->Html->link('Odustani', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
</div>
<?= $this->Form->end() ?>

<script>
(function () {
    var type = document.getElementById('rev-type');
    var employee = document.getElementById('rev-employee');
    var search = document.getElementById('asset-search');
    var rows = Array.prototype.slice.call(document.querySelectorAll('#asset-rows tr[data-employee]'));
    var empty = document.getElementById('no-assets');
    var hint = document.getElementById('picker-hint');
    var counter = document.getElementById('picker-count');

    function updateCount() {
        var n = 0;
        rows.forEach(function (row) {
            var on = row.querySelector('input').checked;
            row.classList.toggle('picked', on);
            if (on) { n++; }
        });
        counter.textContent = n ? 'Izabrano: ' + n : '';
    }
    rows.forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.tagName === 'INPUT') { updateCount(); return; }
            var box = row.querySelector('input');
            box.checked = !box.checked;
            updateCount();
        });
    });

    function refresh() {
        var isAssign = type.value === 'zaduzenje';
        var emp = employee.value || '';
        var q = search.value.trim().toLowerCase();
        var visible = 0;
        hint.textContent = isAssign
            ? 'Prikazana su sredstva koja nisu ni na koga zadužena.'
            : (emp ? 'Prikazana su sredstva zadužena na izabranog zaposlenog.' : 'Izaberite zaposlenog da biste videli njegova sredstva.');
        rows.forEach(function (row) {
            var box = row.querySelector('input');
            var owner = row.getAttribute('data-employee');
            var ok = isAssign ? owner === '0' : (emp !== '' && owner === emp);
            if (ok && q && row.getAttribute('data-text').indexOf(q) === -1) { ok = false; }
            if (box.checked && (isAssign ? owner === '0' : owner === emp)) { ok = true; }
            if (!ok && box.checked) { box.checked = false; }
            row.classList.toggle('hidden', !ok);
            if (ok) { visible++; }
        });
        empty.classList.toggle('hidden', visible > 0);
        updateCount();
        empty.firstElementChild.textContent = isAssign ? 'Nema slobodnih sredstava.' : (emp ? 'Izabrani zaposleni nema zaduženih sredstava.' : 'Izaberite zaposlenog.');
    }
    type.addEventListener('change', refresh);
    employee.addEventListener('change', refresh);
    search.addEventListener('input', refresh);
    refresh();
})();
</script>
