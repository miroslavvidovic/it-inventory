<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Asset> $printers
 * @var iterable<\App\Model\Entity\Toner> $tonerList
 * @var mixed $selectedToner
 * @var mixed $selectedAsset
 * @var string $back
 */
$this->assign('title', 'Izdavanje tonera');
$printerOptions = [];
$printerAttrs = [];
foreach ($printers as $p) {
    $holder = $p->employee?->full_name ?? $p->location?->name;
    $printerOptions[$p->id] = $p->inventory_number . ' – ' . $p->name . ($holder ? ' (' . $holder . ')' : '');
    $printerAttrs[$p->id] = array_map(fn($t) => (int)$t->id, (array)$p->toners);
}
?>
<nav class="crumbs"><?= $this->Html->link('Toneri', ['action' => 'index']) ?> <span aria-hidden="true">/</span> Izdavanje</nav>
<div class="page-head">
    <div>
        <h1>Izdavanje tonera</h1>
        <div class="sub">Toner se skida sa stanja i beleži kao potrošnja štampača.</div>
    </div>
</div>
<?php if ($tonerList->isEmpty()): ?>
    <div class="panel empty">Prvo dodajte toner u šifarnik. <?= $this->Html->link('Novi toner', ['action' => 'add']) ?></div>
<?php elseif (!$printerOptions): ?>
    <div class="panel empty">Nema štampača u evidenciji. Štampači su sredstva u kategoriji „Štampač".</div>
<?php else: ?>
<div class="card" style="max-width: 760px">
    <?= $this->Form->create(null) ?>
    <input type="hidden" name="back" value="<?= h($back) ?>">
    <div class="form-grid">
        <div class="full"><?= $this->Form->control('asset_id', ['label' => 'Štampač', 'options' => $printerOptions, 'value' => $selectedAsset, 'empty' => '— izaberite štampač —', 'required' => true, 'id' => 'issue-printer']) ?></div>
        <div class="full">
            <div class="input select required">
                <label for="issue-toner">Toner</label>
                <select name="toner_id" id="issue-toner" required data-search>
                    <option value="">— izaberite toner —</option>
                    <?php foreach ($tonerList as $t): ?>
                        <option value="<?= (int)$t->id ?>" data-stock="<?= (int)$t->stock ?>" <?= (string)$t->id === (string)$selectedToner ? 'selected' : '' ?>><?= h($t->label) ?> (na stanju: <?= (int)$t->stock ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="help" id="compat-hint"></div>
            </div>
        </div>
        <?= $this->Form->control('quantity', ['label' => 'Količina (komada)', 'type' => 'number', 'min' => 1, 'value' => 1, 'required' => true]) ?>
        <?= $this->Form->control('movement_date', ['label' => 'Datum', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
        <div class="full"><?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'text', 'placeholder' => 'npr. ko je preuzeo']) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Izdaj toner') ?>
        <?= $this->Html->link('Odustani', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
<script>
(function () {
    var compat = <?= json_encode($printerAttrs) ?>;
    var printer = document.getElementById('issue-printer');
    var toner = document.getElementById('issue-toner');
    var hint = document.getElementById('compat-hint');
    var names = {};
    Array.prototype.forEach.call(toner.options, function (o) { if (o.value) { names[o.value] = o.text.replace(/ \(na stanju.*$/, ''); } });
    function refresh(auto) {
        var ids = (compat[printer.value] || []).map(String);
        if (!printer.value) { hint.textContent = ''; return; }
        if (!ids.length) {
            hint.textContent = 'Za ovaj štampač još nije povezan nijedan toner; izabrani toner će se povezati pri izdavanju.';
            return;
        }
        hint.textContent = 'Ide u ovaj štampač: ' + ids.map(function (i) { return names[i]; }).filter(Boolean).join(', ');
        if (auto && ids.indexOf(toner.value) === -1) {
            toner.value = ids[0];
            toner.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
    printer.addEventListener('change', function () { refresh(true); });
    refresh(!toner.value);
})();
</script>
<?php endif; ?>
