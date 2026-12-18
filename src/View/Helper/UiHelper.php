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
 * @property \Cake\View\Helper\HtmlHelper $Html
 */
class UiHelper extends Helper
{
    protected array $helpers = ['Form', 'Html'];

    public function status(?string $status): string
    {
        if (!$status) {
            return '';
        }
        $label = AssetsTable::STATUSES[$status] ?? $status;

        return '<span class="status status-' . h($status) . '">' . h($label) . '</span>';
    }

    /**
     * Inventarni broj kao nalepnica; sa linkom ako je dat URL.
     */
    public function tag(?string $number, array|string|null $url = null): string
    {
        if ($number === null || $number === '') {
            return '';
        }
        if ($url === null) {
            return '<span class="tag">' . h($number) . '</span>';
        }

        return $this->Html->link($number, $url, ['class' => 'tag']);
    }

    public function reverseType(?string $type): string
    {
        $label = ReversesTable::TYPES[$type] ?? (string)$type;

        return '<span class="kind kind-' . h((string)$type) . '">' . h($label) . '</span>';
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

    /**
     * Jednostavne linijske ikone (24x24, stroke).
     */
    public const ICONS = [
        'home' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'laptop' => 'M5 5h14a1 1 0 0 1 1 1v9H4V6a1 1 0 0 1 1-1z M2 19h20',
        'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z M14 3v5h5 M9 13h6 M9 17h6',
        'users' => 'M16 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 18.5V20 M10 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z M20 20v-1.5a3.5 3.5 0 0 0-2.5-3.35 M15.5 4.15a3.5 3.5 0 0 1 0 6.7',
        'tag' => 'M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z M7.5 7.5h.01',
        'pin' => 'M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z M12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
        'building' => 'M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17 M15 9h4a1 1 0 0 1 1 1v11 M3 21h18 M8 7h3 M8 11h3 M8 15h3',
        'history' => 'M3 12a9 9 0 1 0 3-6.7L3 8 M3 3v5h5 M12 7v5l3 2',
        'shield' => 'M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6z',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z M21 21l-4.3-4.3',
        'plus' => 'M12 5v14 M5 12h14',
        'download' => 'M12 4v11 M7 10l5 5 5-5 M5 20h14',
        'printer' => 'M7 9V3h10v6 M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2 M7 14h10v7H7z',
        'edit' => 'M4 20h4L19 9l-4-4L4 16z M13.5 6.5l4 4',
        'arrow-in' => 'M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5 M3 12h12 M11 8l4 4-4 4',
        'arrow-out' => 'M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5 M9 12h12 M17 8l4 4-4 4',
        'logout' => 'M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5 M15 8l4 4-4 4 M19 12H9',
        'key' => 'M14 10a4 4 0 1 0-1.2 2.8L21 21 M17 17l2-2 M19 19l1.5-1.5',
        'alert' => 'M12 3 2 20h20z M12 10v4 M12 17h.01',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z M12 7v5l3 2',
        'grid' => 'M4 4h7v7H4z M13 4h7v7h-7z M4 13h7v7H4z M13 13h7v7h-7z',
    ];

    public function icon(string $name, string $class = 'icon'): string
    {
        $d = self::ICONS[$name] ?? '';

        return '<svg class="' . h($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" '
            . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }

    /**
     * Krug sa inicijalima; boja zavisi od imena, pa je ista osoba uvek iste boje.
     */
    public function avatar(?string $name, string $size = ''): string
    {
        $name = trim((string)$name);
        if ($name === '') {
            return '';
        }
        $parts = preg_split('/\s+/u', $name) ?: [];
        $initials = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[count($parts) - 1] ?? '', 0, count($parts) > 1 ? 1 : 0));
        $hue = [222, 262, 190, 152, 28, 338, 205, 280][crc32($name) % 8];

        return '<span class="avatar ' . h($size) . '" style="--h:' . $hue . '" aria-hidden="true">' . h($initials) . '</span>';
    }

    /**
     * Garancija: datum, uz upozorenje ako ističe u 90 dana ili je istekla.
     */
    public function warranty(mixed $date): string
    {
        if (!$date) {
            return '<span class="muted">—</span>';
        }
        $days = (int)\Cake\I18n\Date::now()->diffInDays($date, false);
        $text = h($date->format('d.m.Y.'));
        if ($days < 0) {
            return '<span class="warranty expired" title="Garancija je istekla">' . $text . '</span>';
        }
        if ($days <= 90) {
            $left = $days === 0 ? 'ističe danas' : ($days === 1 ? 'još 1 dan' : 'još ' . $days . ' dana');

            return '<span class="warranty soon">' . $text . ' <small>' . $left . '</small></span>';
        }

        return '<span class="warranty">' . $text . '</span>';
    }

    /**
     * "pre 5 min", "juče u 14:20", "12.11.2026."
     */
    public function ago(mixed $time): string
    {
        if (!$time) {
            return '';
        }
        $now = \Cake\I18n\DateTime::now();
        $diff = $now->getTimestamp() - $time->getTimestamp();
        $full = h($time->format('d.m.Y. H:i'));
        if ($diff < 60) {
            $label = 'upravo sada';
        } elseif ($diff < 3600) {
            $label = 'pre ' . intdiv($diff, 60) . ' min';
        } elseif ($time->isToday()) {
            $label = 'danas u ' . $time->format('H:i');
        } elseif ($time->isYesterday()) {
            $label = 'juče u ' . $time->format('H:i');
        } else {
            $label = $time->format('d.m.Y.');
        }

        return '<time datetime="' . h($time->format('c')) . '" title="' . $full . '">' . h($label) . '</time>';
    }

    /**
     * Tag kao mala obojena oznaka; sa linkom na listu filtriranu po tom tagu ako je $link true.
     */
    public function tagChip(mixed $tag, bool $link = false): string
    {
        if (!$tag) {
            return '';
        }
        $color = preg_replace('/[^a-z]/', '', (string)($tag->color ?? 'gray'));
        $html = '<span class="tchip-dot" aria-hidden="true"></span>' . h($tag->name);
        if ($link) {
            return $this->Html->link($html, ['controller' => 'Assets', 'action' => 'index', '?' => ['tag_id' => $tag->id]], [
                'class' => 'tchip tchip-' . $color,
                'escape' => false,
                'title' => 'Sva sredstva sa tagom „' . $tag->name . '"',
            ]);
        }

        return '<span class="tchip tchip-' . $color . '">' . $html . '</span>';
    }

    /**
     * @param iterable<mixed>|null $tags
     */
    public function tagList(?iterable $tags, bool $link = false): string
    {
        $out = '';
        foreach ($tags ?? [] as $tag) {
            $out .= $this->tagChip($tag, $link) . ' ';
        }

        return $out === '' ? '' : '<span class="tchips">' . trim($out) . '</span>';
    }
}
