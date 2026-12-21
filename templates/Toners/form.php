<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Toner $toner
 * @var iterable<\App\Model\Entity\Asset> $printers
 * @var array $colors
 * @var array $kinds
 */
$isNew = $toner->isNew();
$this->assign('title', $isNew ? 'Novi toner' : 'Izmena tonera');
$linked = array_map(fn($a) => (int)$a->id, (array)($toner->assets ?? []));
?>
<div class="page-head"><h1><?= $isNew ? 'Novi toner' : 'Izmena: ' . h($toner->name) ?></h1></div>
<div class="card" style="max-width: 900px">
    <?= $this->Form->create($toner) ?>
    <div class="form-grid">
        <div class="form-section">Toner</div>
        <?= $this->Form->control('name', ['label' => 'Naziv', 'placeholder' => 'npr. HP 59A crni', 'autofocus' => $isNew]) ?>
        <?= $this->Form->control('part_number', ['label' => 'Šifra proizvođača', 'placeholder' => 'npr. CF259A', 'class' => 'mono-input']) ?>
        <?= $this->Form->control('kind', ['label' => 'Vrsta', 'options' => $kinds]) ?>
        <?= $this->Form->control('color', ['label' => 'Boja', 'options' => $colors]) ?>
        <?= $this->Form->control('page_yield', ['label' => 'Broj strana (po specifikaciji)', 'type' => 'number', 'min' => 0, 'placeholder' => 'npr. 3000']) ?>
        <?= $this->Form->control('unit_price', ['label' => 'Cena po komadu', 'type' => 'number', 'step' => '0.01', 'min' => 0]) ?>

        <div class="form-section">Stanje</div>
        <?= $this->Form->control('min_stock', ['label' => 'Minimalna zaliha', 'type' => 'number', 'min' => 0]) ?>
        <?php if ($isNew): ?>
            <?= $this->Form->control('initial_stock', ['label' => 'Početno stanje (komada)', 'type' => 'number', 'min' => 0, 'value' => 0]) ?>
        <?php else: ?>
            <div class="input"><label>Na stanju</label><div class="static-value"><?= (int)$toner->stock ?> kom. <span class="muted">(menja se prijemom, izdavanjem ili korekcijom)</span></div></div>
        <?php endif; ?>
        <div class="full help" style="margin-top:-.5rem">Kad stanje padne na minimum, toner se ističe na listi i na pregledu.</div>

        <div class="form-section">Štampači u koje ide</div>
        <div class="full">
            <div class="checklist" data-checklist>
                <input type="search" class="checklist-filter" placeholder="Filtriraj štampače…" aria-label="Filtriraj štampače">
                <input type="hidden" name="assets[_ids]" value="">
                <div class="checklist-items">
                    <?php foreach ($printers as $p): ?>
                        <label class="checklist-item" data-text="<?= h(mb_strtolower($p->inventory_number . ' ' . $p->name . ' ' . ($p->location?->name ?? ''))) ?>">
                            <input type="checkbox" name="assets[_ids][]" value="<?= (int)$p->id ?>" <?= in_array((int)$p->id, $linked, true) ? 'checked' : '' ?>>
                            <span class="tag"><?= h($p->inventory_number) ?></span>
                            <span><?= h($p->name) ?></span>
                            <span class="muted small"><?= h($p->location?->name ?? $p->employee?->full_name ?? '') ?></span>
                        </label>
                    <?php endforeach; ?>
                    <?php if ($printers->isEmpty()): ?>
                        <p class="muted">Nema štampača u evidenciji. Štampači su sredstva u kategoriji „Štampač".</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="full"><?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'text']) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', $isNew ? ['action' => 'index'] : ['action' => 'view', $toner->id], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
