<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Tag $tag
 * @var array $colors
 */
$isNew = $tag->isNew();
$this->assign('title', 'Tagovi');
?>
<div class="page-head"><h1><?= $isNew ? 'Novi tag' : 'Izmena taga' ?></h1></div>
<div class="card" style="max-width: 560px">
    <?= $this->Form->create($tag) ?>
    <?= $this->Form->control('name', ['label' => 'Naziv', 'autofocus' => true, 'maxlength' => 50, 'id' => 'tag-name']) ?>
    <fieldset class="color-pick">
        <legend>Boja</legend>
        <?php foreach ($colors as $key => $label): ?>
            <label class="swatch tchip-<?= h($key) ?>" title="<?= h($label) ?>">
                <input type="radio" name="color" value="<?= h($key) ?>" <?= $tag->color === $key ? 'checked' : '' ?>>
                <span class="tchip-dot"></span><span class="sr"><?= h($label) ?></span>
            </label>
        <?php endforeach; ?>
    </fieldset>
    <div class="tag-preview">Izgled: <span class="tchip tchip-<?= h($tag->color) ?>" id="tag-preview"><span class="tchip-dot"></span><span><?= h($tag->name ?: 'Naziv taga') ?></span></span></div>
    <div class="form-actions">
        <?= $this->Form->button('Sačuvaj') ?>
        <?= $this->Html->link('Odustani', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
<script>
(function () {
    var prev = document.getElementById('tag-preview');
    var name = document.getElementById('tag-name');
    function sync() {
        var c = (document.querySelector('input[name=color]:checked') || {}).value || 'gray';
        prev.className = 'tchip tchip-' + c;
        prev.lastElementChild.textContent = name.value.trim() || 'Naziv taga';
    }
    document.querySelectorAll('input[name=color]').forEach(function (r) { r.addEventListener('change', sync); });
    name.addEventListener('input', sync);
})();
</script>
