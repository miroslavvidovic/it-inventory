<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Asset> $assets
 * @var array $filters
 * @var array $counts
 * @var iterable $categories
 * @var iterable $locations
 * @var iterable $employees
 * @var array $statuses
 * @var bool $canEdit
 */
$this->assign('title', 'Sredstva');
$field = ['inputContainer' => '<div class="field">{{content}}</div>'];
$activeFilters = array_filter($filters, fn($v) => $v !== '');
?>
<?php
$total = array_sum($counts);
$plural = static function (int $n): string {
    $m10 = $n % 10; $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) { return 'sredstvo'; }
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 12 || $m100 > 14)) { return 'sredstva'; }
    return 'sredstava';
};
?>
<div class="page-head">
    <h1>IT sredstva</h1>
    <div class="actions">
        <?= $this->Html->link($this->Ui->icon('download') . 'Preuzmi CSV', ['action' => 'export', '?' => $activeFilters], ['class' => 'btn btn-secondary', 'title' => 'Trenutna lista, sa filterima, za Excel', 'escape' => false]) ?>
        <?php if ($canEdit): ?>
            <?= $this->Html->link($this->Ui->icon('tag') . 'Nalepnice', ['action' => 'labels', '?' => $activeFilters], ['class' => 'btn btn-secondary', 'escape' => false, 'target' => '_blank', 'title' => 'Nalepnice sa QR kodom za sva sredstva iz trenutne pretrage']) ?>
            <?= $this->Html->link($this->Ui->icon('plus') . 'Dodaj sredstvo', ['action' => 'add'], ['class' => 'btn', 'escape' => false]) ?>
        <?php endif; ?>
    </div>
</div>

<section class="fleet" aria-label="Raspodela po statusu">
    <div class="fleet-total"><span class="num"><?= $total ?></span><span class="lbl"><?= $plural($total) ?> u evidenciji</span></div>
    <div class="fleet-bar" role="img" aria-label="Raspodela sredstava po statusu">
        <?php foreach ($statuses as $key => $label): $n = (int)($counts[$key] ?? 0); if (!$n) continue; ?>
            <span class="seg-<?= h($key) ?>" style="flex: <?= $n ?>" title="<?= h($label) ?>: <?= $n ?>"></span>
        <?php endforeach; ?>
    </div>
    <div class="fleet-legend">
        <?php foreach ($statuses as $key => $label): ?>
            <?= $this->Html->link(
                '<span class="status status-' . h($key) . '">' . h($label) . '</span><span class="n">' . (int)($counts[$key] ?? 0) . '</span>',
                ['action' => 'index', '?' => ['status' => $filters['status'] === $key ? null : $key]],
                ['escape' => false, 'class' => $filters['status'] === $key ? 'on' : null]
            ) ?>
        <?php endforeach; ?>
    </div>
</section>

<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'data-live' => true, 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Inv. broj, naziv, model, serijski, IP, zaposleni…', 'templates' => $field]) ?>
<?= $this->Form->control('category_id', ['label' => false, 'options' => $categories, 'empty' => 'Sve kategorije', 'templates' => $field]) ?>
<?= $this->Form->control('status', ['label' => false, 'options' => $statuses, 'empty' => 'Svi statusi', 'templates' => $field]) ?>
<?= $this->Form->control('location_id', ['label' => false, 'options' => ['none' => '— bez lokacije —'] + $locations->toArray(), 'empty' => 'Sve lokacije', 'templates' => $field]) ?>
<?= $this->Form->control('employee_id', ['label' => false, 'options' => ['none' => '— nezaduženo —'] + $employees->toArray(), 'empty' => 'Svi zaposleni', 'templates' => $field]) ?>
<?php if (!$allTags->isEmpty()): ?><?= $this->Form->control('tag_id', ['label' => false, 'options' => $allTags->combine('id', 'name')->toArray(), 'empty' => 'Svi tagovi', 'templates' => $field]) ?><?php endif; ?>
<?php if ($oses): ?><?= $this->Form->control('os', ['label' => false, 'options' => ['none' => '— bez OS-a —'] + $oses, 'empty' => 'Svi OS', 'templates' => $field]) ?><?php endif; ?>
<?= $this->Form->button('Traži') ?>
<?= $this->Form->end() ?>

<div data-live-results>
<?php
$chipLabels = [
    'q' => fn($v) => 'Pretraga: ' . $v,
    'category_id' => fn($v) => 'Kategorija: ' . ($categories->toArray()[$v] ?? $v),
    'status' => fn($v) => 'Status: ' . ($statuses[$v] ?? $v),
    'location_id' => fn($v) => 'Lokacija: ' . ($v === 'none' ? 'bez lokacije' : ($locations->toArray()[$v] ?? $v)),
    'employee_id' => fn($v) => 'Zadužen: ' . ($v === 'none' ? 'niko' : ($employees->toArray()[$v] ?? $v)),
    'os' => fn($v) => 'OS: ' . ($v === 'none' ? 'nije unet' : $v),
    'tag_id' => fn($v) => 'Tag: ' . ($allTags->combine('id', 'name')->toArray()[$v] ?? $v),
];
?>
<?php if ($activeFilters): ?>
<div class="chips" aria-label="Aktivni filteri">
    <?php foreach ($activeFilters as $key => $val): ?>
        <?= $this->Html->link(
            h($chipLabels[$key]($val)) . '<span class="x" aria-hidden="true">×</span>',
            ['action' => 'index', '?' => array_diff_key($activeFilters, [$key => 1])],
            ['class' => 'chip', 'escape' => false, 'title' => 'Ukloni filter']
        ) ?>
    <?php endforeach; ?>
    <?php if (count($activeFilters) > 1): ?><?= $this->Html->link('Ukloni sve', ['action' => 'index'], ['class' => 'chip-clear']) ?><?php endif; ?>
</div>
<?php endif; ?>

<div class="table-wrap">
    <table class="assets-table">
        <thead><tr>
            <?php if ($canEdit): ?><th class="check"><input type="checkbox" id="check-all" aria-label="Izaberi sve na stranici"></th><?php endif; ?>
            <th><?= $this->Paginator->sort('Assets.inventory_number', 'Inv. broj') ?></th>
            <th><?= $this->Paginator->sort('Categories.name', 'Kategorija') ?></th>
            <th><?= $this->Paginator->sort('Assets.title', 'Naziv') ?></th>
            <th><?= $this->Paginator->sort('Assets.serial_number', 'Serijski broj') ?></th>
            <th><?= $this->Paginator->sort('Assets.status', 'Status') ?></th>
            <th><?= $this->Paginator->sort('Employees.last_name', 'Zadužen') ?></th>
            <th><?= $this->Paginator->sort('Locations.name', 'Lokacija') ?></th>
            <th><?= $this->Paginator->sort('Assets.warranty_until', 'Garancija do') ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($assets as $a): ?>
            <tr data-href="<?= $this->Url->build(['action' => 'view', $a->id]) ?>">
                <?php if ($canEdit): ?><td class="check"><input type="checkbox" name="ids[]" value="<?= (int)$a->id ?>" form="bulk-form" aria-label="Izaberi <?= h($a->inventory_number) ?>"></td><?php endif; ?>
                <td class="nowrap"><?= $this->Ui->tag($a->inventory_number, ['action' => 'view', $a->id]) ?></td>
                <td><?= h($a->category?->name) ?></td>
                <td class="name-cell"<?php if ($canEdit): ?> data-rename="<?= $this->Url->build(['action' => 'rename', $a->id]) ?>" data-title="<?= h($a->title) ?>"<?php endif; ?>>
                    <div class="name-view">
                        <?php if ($a->title): ?>
                            <div class="name-title"><?= h($a->title) ?></div>
                            <?php if ($a->hardware): ?><div class="name-hw"><?= h($a->hardware) ?></div><?php endif; ?>
                        <?php elseif ($a->hardware): ?>
                            <div><?= h($a->hardware) ?></div>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                        <?= $this->Ui->tagList($a->tags, true) ?>
                        <?php if ($canEdit): ?>
                            <button type="button" class="rename-btn<?= $a->title ? '' : ' add' ?>" title="<?= $a->title ? 'Izmeni naziv' : 'Dodaj naziv' ?>"><?= $this->Ui->icon('edit') ?><span><?= $a->title ? '' : 'Dodaj naziv' ?></span></button>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="mono"><?= h($a->serial_number) ?></td>
                <td><?= $this->Ui->status($a->status) ?></td>
                <td class="nowrap"><?= $a->employee ? $this->Ui->avatar($a->employee->full_name, 'sm') . ' ' . $this->Html->link($a->employee->full_name, ['controller' => 'Employees', 'action' => 'view', $a->employee->id]) : '' ?></td>
                <td><?= h($a->location?->name) ?></td>
                <td class="nowrap"><?= $this->Ui->warranty($a->warranty_until) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($assets->count() === 0): ?>
            <tr><td colspan="<?= $canEdit ? 9 : 8 ?>" class="empty">
                <?php if ($activeFilters): ?>Nijedno sredstvo ne odgovara filterima. <?= $this->Html->link('Prikaži sva sredstva', ['action' => 'index']) ?>
                <?php elseif ($canEdit): ?>Evidencija je prazna. Unesite prvo sredstvo.<br><?= $this->Html->link('Dodaj sredstvo', ['action' => 'add'], ['class' => 'btn']) ?>
                <?php else: ?>Evidencija je prazna.<?php endif; ?>
            </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?= $this->element('paginator') ?>
</div>

<?php if ($canEdit): ?>
<?= $this->Form->create(null, ['url' => ['action' => 'bulk'], 'id' => 'bulk-form', 'class' => 'bulk-bar', 'hidden' => true]) ?>
    <span class="bulk-count"><strong id="bulk-n">0</strong> izabrano</span>
    <select name="field" id="bulk-field" aria-label="Šta menjate">
        <option value="status">Promeni status</option>
        <option value="location_id">Promeni lokaciju</option>
        <option value="category_id">Promeni kategoriju</option>
        <?php if (!$allTags->isEmpty()): ?>
        <option value="tag_add">Dodaj tag</option>
        <option value="tag_remove">Ukloni tag</option>
        <?php endif; ?>
        <option value="delete">Obriši</option>
    </select>
    <select name="value" data-for="status" aria-label="Novi status">
        <?php foreach ($statuses as $k => $label): ?><option value="<?= h($k) ?>"><?= h($label) ?></option><?php endforeach; ?>
    </select>
    <select name="value" data-for="location_id" aria-label="Nova lokacija" disabled hidden>
        <option value="">— bez lokacije —</option>
        <?php foreach ($locations as $k => $label): ?><option value="<?= h($k) ?>"><?= h($label) ?></option><?php endforeach; ?>
    </select>
    <select name="value" data-for="category_id" aria-label="Nova kategorija" disabled hidden>
        <option value="">— bez kategorije —</option>
        <?php foreach ($categories as $k => $label): ?><option value="<?= h($k) ?>"><?= h($label) ?></option><?php endforeach; ?>
    </select>
    <?php foreach (['tag_add', 'tag_remove'] as $tf): ?>
    <select name="value" data-for="<?= $tf ?>" aria-label="Tag" disabled hidden>
        <?php foreach ($allTags as $t): ?><option value="<?= (int)$t->id ?>"><?= h($t->name) ?></option><?php endforeach; ?>
    </select>
    <?php endforeach; ?>
    <button type="submit" id="bulk-apply">Primeni</button>
    <span class="bulk-sep" aria-hidden="true"></span>
    <button type="submit" class="bulk-alt" formaction="<?= $this->Url->build(['action' => 'labels']) ?>" formmethod="get" formtarget="_blank" formnovalidate data-noconfirm><?= $this->Ui->icon('tag') ?>Nalepnice</button>
    <button type="button" class="btn-link bulk-cancel" id="bulk-cancel">Poništi izbor</button>
<?= $this->Form->end() ?>
<script>
(function () {
    /* Brza izmena naziva direktno u listi */
    var csrf = (document.querySelector('#bulk-form input[name="_csrfToken"]') || {}).value;
    function esc(t) { var d = document.createElement('div'); d.textContent = t || ''; return d.innerHTML; }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.rename-btn');
        if (!btn) { return; }
        e.preventDefault();
        var cell = btn.closest('td[data-rename]');
        if (cell.querySelector('.rename-input')) { return; }
        var view = cell.querySelector('.name-view');
        var input = document.createElement('input');
        input.type = 'text'; input.className = 'rename-input'; input.maxLength = 150;
        input.value = cell.getAttribute('data-title') || '';
        input.placeholder = 'Naziv, npr. Laptop direktora finansija';
        view.hidden = true;
        cell.appendChild(input);
        input.focus(); input.select();
        var done = false;
        function finish(save) {
            if (done) { return; }
            done = true;
            if (!save || input.value.trim() === (cell.getAttribute('data-title') || '')) { input.remove(); view.hidden = false; return; }
            input.disabled = true;
            var body = new URLSearchParams(); body.append('title', input.value.trim()); body.append('_csrfToken', csrf);
            fetch(cell.getAttribute('data-rename'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res.ok) { throw new Error(res.error || 'Naziv nije sačuvan.'); }
                    cell.setAttribute('data-title', res.title || '');
                    var html = res.title
                        ? '<div class="name-title">' + esc(res.title) + '</div>' + (res.hardware ? '<div class="name-hw">' + esc(res.hardware) + '</div>' : '')
                        : (res.hardware ? '<div>' + esc(res.hardware) + '</div>' : '<span class="muted">—</span>');
                    var tagsEl = view.querySelector('.tchips');
                    view.innerHTML = html + (tagsEl ? tagsEl.outerHTML : '') + btn.outerHTML;
                    var nb = view.querySelector('.rename-btn');
                    nb.querySelector('span').textContent = res.title ? '' : 'Dodaj naziv';
                    nb.classList.toggle('add', !res.title);
                    nb.title = res.title ? 'Izmeni naziv' : 'Dodaj naziv';
                    cell.classList.add('saved'); setTimeout(function () { cell.classList.remove('saved'); }, 1200);
                })
                .catch(function (err) { window.alert(err.message || 'Naziv nije sačuvan.'); })
                .finally(function () { input.remove(); view.hidden = false; });
        }
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { ev.preventDefault(); finish(true); }
            else if (ev.key === 'Escape') { finish(false); }
        });
        input.addEventListener('blur', function () { finish(true); });
    });

    var form = document.getElementById('bulk-form');
    var n = document.getElementById('bulk-n');
    var field = document.getElementById('bulk-field');
    var apply = document.getElementById('bulk-apply');
    function boxes() { return Array.prototype.slice.call(document.querySelectorAll('input[name="ids[]"]')); }
    function sync() {
        var list = boxes(), all = document.getElementById('check-all');
        var c = list.filter(function (b) { return b.checked; }).length;
        n.textContent = c;
        form.hidden = c === 0;
        if (all) { all.checked = c > 0 && c === list.length; all.indeterminate = c > 0 && c < list.length; }
        list.forEach(function (b) { b.closest('tr').classList.toggle('picked', b.checked); });
    }
    function syncField() {
        form.querySelectorAll('select[data-for]').forEach(function (s) {
            var on = s.getAttribute('data-for') === field.value;
            s.hidden = !on; s.disabled = !on;
        });
        apply.textContent = field.value === 'delete' ? 'Obriši izabrano' : 'Primeni';
        apply.classList.toggle('danger', field.value === 'delete');
    }
    document.addEventListener('change', function (e) {
        if (e.target.id === 'check-all') { boxes().forEach(function (b) { b.checked = e.target.checked; }); sync(); }
        else if (e.target.name === 'ids[]') { sync(); }
    });
    document.addEventListener('live:updated', sync);
    field.addEventListener('change', syncField);
    document.getElementById('bulk-cancel').addEventListener('click', function () { boxes().forEach(function (b) { b.checked = false; }); sync(); });
    form.addEventListener('submit', function (e) {
        if (e.submitter && e.submitter.hasAttribute('data-noconfirm')) { return; }
        var c = n.textContent;
        var msg = field.value === 'delete'
            ? 'Trajno obrisati ' + c + ' sredstava? Istorija i reversi ostaju sačuvani.'
            : 'Primeniti izmenu na ' + c + ' sredstava?';
        if (!window.confirm(msg)) { e.preventDefault(); }
    });
    syncField(); sync();
})();
</script>
<?php endif; ?>
