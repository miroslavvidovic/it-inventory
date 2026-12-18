<?php
declare(strict_types=1);

namespace App\View\Helper;

use App\Model\Table\AssetsTable;
use App\Model\Table\ReversesTable;
use Cake\View\Helper;

/**
 * Sitni pomoćnici za prikaz.
 *
 * @property \Cake\View\Helper\FormHelper $Form
 */
class UiHelper extends Helper
{
    protected array $helpers = ['Form'];

    public function status(?string $status): string
    {
        if (!$status) {
            return '';
        }
        $label = AssetsTable::STATUSES[$status] ?? $status;

        return '<span class="badge badge-' . h($status) . '">' . h($label) . '</span>';
    }

    public function reverseType(?string $type): string
    {
        $label = ReversesTable::TYPES[$type] ?? (string)$type;

        return '<span class="badge badge-' . h((string)$type) . '">' . h($label) . '</span>';
    }

    public function date(mixed $value): string
    {
        return $value ? h($value->format('d.m.Y.')) : '';
    }

    public function dateTime(mixed $value): string
    {
        return $value ? h($value->format('d.m.Y. H:i')) : '';
    }

    public function money(mixed $value): string
    {
        return $value === null || $value === '' ? '' : number_format((float)$value, 2, ',', '.');
    }

    /**
     * Dugme za brisanje sa potvrdom.
     */
    public function deleteButton(array $url, string $confirm, string $label = 'Obriši', string $class = 'btn btn-danger'): string
    {
        return $this->Form->postLink($label, $url, [
            'confirm' => $confirm,
            'class' => $class,
        ]);
    }
}
