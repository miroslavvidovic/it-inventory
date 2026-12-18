<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var iterable $categories
 * @var iterable $locations
 * @var iterable $employees
 * @var array $statuses
 */
$isNew = $asset->isNew();
$this->assign('title', $isNew ? 'Novo sredstvo' : 'Izmena sredstva');
?>
<div class="page-head"><h1><?= $isNew ? 'Novo sredstvo' : 'Izmena: ' . h($asset->inventory_number) ?></h1></div>
<div class="card" style="max-width: 900px">
    <?= $this->Form->create($asset) ?>
    <div class="form-grid">
        <div class="form-section">Identifikacija</div>
        <?= $this->Form->control('inventory_number', ['label' => 'Inventarni broj', 'autofocus' => $isNew]) ?>
        <?= $this->Form->control('title', ['label' => 'Naziv', 'placeholder' => 'npr. Laptop direktora finansija, PC vaga Silosi']) ?>
        <?= $this->Form->control('category_id', ['label' => 'Kategorija', 'options' => $categories, 'empty' => '— izaberite —']) ?>
        <?= $this->Form->control('manufacturer', ['label' => 'Proizvođač', 'placeholder' => 'npr. Dell']) ?>
        <?= $this->Form->control('model', ['label' => 'Model', 'placeholder' => 'npr. Latitude 5440']) ?>
        <?= $this->Form->control('serial_number', ['label' => 'Serijski broj']) ?>
        <?php
        $selectedTagIds = array_map(fn($t) => (int)$t->id, (array)($asset->tags ?? []));
        $tagData = [];
        foreach ($allTags as $t) {
            $tagData[] = ['id' => (int)$t->id, 'name' => $t->name, 'color' => $t->color];
        }
        ?>
        <div class="full input tags-field">
            <label for="tag-input">Tagovi</label>
            <div class="tag-picker" data-tags="<?= h(json_encode($tagData, JSON_UNESCAPED_UNICODE)) ?>">
                <select name="tags[_ids][]" multiple class="tag-native" aria-label="Tagovi">
                    <?php foreach ($allTags as $t): ?>
                        <option value="<?= (int)$t->id ?>" <?= in_array((int)$t->id, $selectedTagIds, true) ? 'selected' : '' ?>><?= h($t->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="help">Upišite naziv i pritisnite Enter. Ako tag ne postoji, napraviće se pri snimanju.</div>
        </div>
        <div class="form-section">Status i zaduženje</div>
        <?= $this->Form->control('status', ['label' => 'Status', 'options' => $statuses]) ?>
        <?= $this->Form->control('location_id', ['label' => 'Lokacija', 'options' => $locations, 'empty' => '— bez lokacije —']) ?>
        <div class="input select">
            <?= $this->Form->control('employee_id', ['label' => 'Zadužen', 'options' => $employees, 'empty' => '— nije zaduženo —', 'templates' => ['inputContainer' => '{{content}}']]) ?>
            <div class="help">Za zaduženje sa potpisom koristite revers.</div>
        </div>
        <div></div>
        <div class="form-section">Tehnički podaci <span class="muted">(za računare i mrežnu opremu)</span></div>
        <?= $this->Form->control('os', ['label' => 'Operativni sistem', 'placeholder' => 'npr. Windows 11 Pro', 'list' => 'os-list']) ?>
        <?= $this->Form->control('cpu', ['label' => 'Procesor', 'placeholder' => 'npr. Intel Core i5-12500']) ?>
        <?= $this->Form->control('ip_address', ['label' => 'IP adresa', 'placeholder' => 'npr. 192.168.26.50', 'class' => 'mono-input']) ?>
        <?= $this->Form->control('mac_address', ['label' => 'MAC adresa', 'placeholder' => 'npr. 00:1A:2B:3C:4D:5E', 'class' => 'mono-input']) ?>
        <?= $this->Form->control('ram', ['label' => 'RAM', 'placeholder' => 'npr. 16 GB']) ?>
        <?= $this->Form->control('storage', ['label' => 'Disk', 'placeholder' => 'npr. 512 GB SSD']) ?>
        <datalist id="os-list">
            <?php foreach (['Windows 11 Pro', 'Windows 10 Pro', 'Windows 7 Professional', 'Windows Server 2022', 'Ubuntu 24.04 LTS', 'macOS', 'Android', 'iOS'] as $o): ?><option value="<?= h($o) ?>"><?php endforeach; ?>
        </datalist>
        <div class="form-section">Nabavka</div>
        <?= $this->Form->control('purchase_date', ['label' => 'Datum nabavke', 'type' => 'date', 'empty' => true]) ?>
        <?= $this->Form->control('purchase_price', ['label' => 'Nabavna cena', 'type' => 'number', 'step' => '0.01', 'min' => 0]) ?>
        <?= $this->Form->control('warranty_until', ['label' => 'Garancija do', 'type' => 'date', 'empty' => true]) ?>
        <div></div>
        <div class="full"><?= $this->Form->control('note', ['label' => 'Napomena', 'type' => 'textarea', 'rows' => 3]) ?></div>
    </div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?php if ($isNew): ?>
            <?= $this->Form->button('Sačuvaj i dodaj novo', ['name' => 'save_and_new', 'value' => '1', 'class' => 'btn btn-secondary']) ?>
        <?php endif; ?>
        <?= $this->Html->link('Odustani', $isNew ? ['action' => 'index'] : ['action' => 'view', $asset->id], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
