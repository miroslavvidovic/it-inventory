<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\AssetLog> $logs
 * @var bool $showAsset
 */
use App\Model\Table\AssetLogsTable;

$showAsset ??= true;
$count = 0;
?>
<div class="table-wrap">
    <table>
        <thead><tr>
            <th>Vreme</th>
            <?php if ($showAsset): ?><th>Sredstvo</th><?php endif; ?>
            <th>Radnja</th>
            <th>Izmene</th>
            <th>Korisnik</th>
        </tr></thead>
        <tbody>
        <?php foreach ($logs as $log): $count++; ?>
            <tr>
                <td class="nowrap"><?= $this->Ui->dateTime($log->created) ?></td>
                <?php if ($showAsset): ?>
                    <td><?= $log->asset_id
                        ? $this->Html->link($log->asset_label, ['controller' => 'Assets', 'action' => 'view', $log->asset_id])
                        : h($log->asset_label) . ' <span class="muted">(obrisano)</span>' ?></td>
                <?php endif; ?>
                <td class="nowrap"><span class="action action-<?= h($log->action) ?>"><?= h(AssetLogsTable::ACTIONS[$log->action] ?? $log->action) ?></span></td>
                <td>
                    <?php $changes = $log->changeList(); ?>
                    <?php if ($changes): ?>
                        <ul class="changes">
                        <?php foreach ($changes as $label => [$old, $new]): ?>
                            <li><span class="field-name"><?= h($label) ?>:</span> <span class="old"><?= h($old) ?></span> <span aria-hidden="true">→</span> <span class="new"><?= h($new) ?></span></li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </td>
                <td class="nowrap"><?= h($log->user_name) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($count === 0): ?>
            <tr><td colspan="<?= $showAsset ? 5 : 4 ?>" class="empty">Nema zapisa.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
