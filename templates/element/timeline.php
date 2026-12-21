<?php
/**
 * Istorija kao vremenska linija (asset view, pregled).
 *
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\AssetLog> $logs
 * @var bool $showAsset
 */
use App\Model\Table\AssetLogsTable;

$showAsset ??= false;
$icons = [
    'kreirano' => 'plus',
    'izmenjeno' => 'edit',
    'obrisano' => 'alert',
    'zaduzeno' => 'arrow-in',
    'razduzeno' => 'arrow-out',
    'servis' => 'alert',
    'prilog' => 'file',
    'toner' => 'printer',
];
$count = 0;
?>
<ol class="timeline">
<?php foreach ($logs as $log): $count++; ?>
    <li class="tl-item tl-<?= h($log->action) ?>">
        <span class="tl-dot"><?= $this->Ui->icon($icons[$log->action] ?? 'edit') ?></span>
        <div class="tl-body">
            <div class="tl-head">
                <strong><?= h($log->user_name) ?></strong>
                <span class="tl-verb"><?= h(mb_strtolower(AssetLogsTable::ACTIONS[$log->action] ?? $log->action)) ?></span>
                <?php if ($showAsset): ?>
                    <?= $log->asset_id
                        ? $this->Ui->tag($log->asset_label === '' ? '?' : explode(' – ', $log->asset_label)[0], ['controller' => 'Assets', 'action' => 'view', $log->asset_id])
                        : $this->Ui->tag(explode(' – ', $log->asset_label)[0]) ?>
                <?php endif; ?>
                <span class="tl-time"><?= $this->Ui->ago($log->created) ?></span>
            </div>
            <?php $changes = $log->changeList(); ?>
            <?php if ($changes): ?>
                <ul class="changes">
                <?php foreach ($changes as $label => [$old, $new]): ?>
                    <li><span class="field-name"><?= h($label) ?></span> <span class="old"><?= h($old) ?></span> <span aria-hidden="true">→</span> <span class="new"><?= h($new) ?></span></li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </li>
<?php endforeach; ?>
<?php if ($count === 0): ?>
    <li class="tl-empty muted">Još nema zabeleženih promena.</li>
<?php endif; ?>
</ol>
