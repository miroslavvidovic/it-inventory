<?php
/**
 * Prilozi na kartici sredstva.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Asset $asset
 * @var bool $canEdit
 */
$files = $asset->asset_files ?? [];
$icons = ['pdf' => 'PDF', 'doc' => 'DOC', 'docx' => 'DOC', 'xls' => 'XLS', 'xlsx' => 'XLS', 'txt' => 'TXT', 'zip' => 'ZIP'];
?>
<section class="panel" id="prilozi">
    <header class="panel-head">
        <h2>Prilozi</h2>
        <?php if ($files): ?><span class="muted"><?= count($files) ?></span><?php endif; ?>
    </header>

    <?php if (!$files): ?>
        <p class="muted">Nema priloga. Ovde čuvajte račun, garancijski list, fotografije ili zapisnik o otpisu.</p>
    <?php else: ?>
    <ul class="file-list">
        <?php foreach ($files as $f): ?>
        <li>
            <?php $url = ['controller' => 'AssetFiles', 'action' => 'view', $f->id]; ?>
            <a class="file-thumb" href="<?= $this->Url->build($url) ?>" target="_blank" rel="noopener">
                <?php if ($f->isImage() && $f->mime_type !== 'image/heic'): ?>
                    <img src="<?= $this->Url->build($url) ?>" alt="" loading="lazy">
                <?php else: ?>
                    <span class="file-ext"><?= h($icons[$f->extension()] ?? strtoupper($f->extension())) ?></span>
                <?php endif; ?>
            </a>
            <div class="file-info">
                <?= $this->Html->link($f->original_name, $url, ['target' => '_blank', 'rel' => 'noopener', 'class' => 'file-name']) ?>
                <div class="muted"><?= $f->description ? h($f->description) . ', ' : '' ?><?= $f->sizeLabel() ?>, <?= $this->Ui->date($f->created) ?>, <?= h($f->user_name) ?></div>
            </div>
            <div class="file-actions">
                <?= $this->Html->link($this->Ui->icon('download'), $url + ['?' => ['download' => 1]], ['escape' => false, 'class' => 'icon-link', 'title' => 'Preuzmi']) ?>
                <?php if ($canEdit): ?>
                    <?= $this->Form->postLink('×', ['controller' => 'AssetFiles', 'action' => 'delete', $f->id], [
                        'confirm' => 'Obrisati prilog ' . $f->original_name . '?',
                        'class' => 'icon-link file-del',
                        'title' => 'Obriši',
                    ]) ?>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <?php if ($canEdit): ?>
    <?= $this->Form->create(null, ['url' => ['controller' => 'AssetFiles', 'action' => 'add', $asset->id], 'type' => 'file', 'class' => 'upload-form']) ?>
        <label class="dropzone">
            <input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx,.txt,.zip">
            <?= $this->Ui->icon('download', 'icon up') ?>
            <span class="dz-text"><strong>Izaberite fajlove</strong> ili ih prevucite ovde</span>
            <span class="dz-hint">PDF, slike, Word, Excel, TXT ili ZIP, do 15 MB po fajlu</span>
        </label>
        <div class="upload-row" hidden>
            <input type="text" name="description" placeholder="Opis (nije obavezno), npr. Račun br. 145/2025" maxlength="255">
            <button type="submit">Otpremi</button>
        </div>
    <?= $this->Form->end() ?>
    <?php endif; ?>
</section>
