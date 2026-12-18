<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $logs
 * @var array $filters
 * @var array $actions
 */
$this->assign('title', 'Istorija');
$field = ['inputContainer' => '<div class="field">{{content}}</div>'];
?>
<div class="page-head">
    <div>
        <h1>Istorija izmena</h1>
        <div class="sub">Svi unosi, izmene, zaduženja i brisanja sredstava</div>
    </div>
</div>
<?= $this->Form->create(null, ['type' => 'get', 'class' => 'filters', 'data-live' => true, 'valueSources' => ['query']]) ?>
<?= $this->Form->control('q', ['label' => false, 'type' => 'search', 'placeholder' => 'Inventarni broj ili naziv…', 'templates' => $field]) ?>
<?= $this->Form->control('action', ['label' => false, 'options' => $actions, 'empty' => 'Sve radnje', 'templates' => $field]) ?>
<?= $this->Form->control('user', ['label' => false, 'type' => 'text', 'placeholder' => 'Korisnik…', 'templates' => $field]) ?>
<?= $this->Form->button('Traži') ?>
<?= $this->Html->link('Poništi', ['action' => 'index'], ['class' => 'btn btn-secondary']) ?>
<?= $this->Form->end() ?>
<div data-live-results>
<?= $this->element('log_table', ['logs' => $logs, 'showAsset' => true]) ?>
<?= $this->element('paginator') ?>
</div>
