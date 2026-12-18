<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="paginator">
    <span><?= $this->Paginator->counter('Prikazano {{start}}–{{end}} od {{count}}') ?></span>
    <?php if ($this->Paginator->hasPage(2)): ?>
    <ul class="pagination">
        <?= $this->Paginator->prev('‹') ?>
        <?= $this->Paginator->numbers(['modulus' => 6]) ?>
        <?= $this->Paginator->next('›') ?>
    </ul>
    <?php endif; ?>
</div>
