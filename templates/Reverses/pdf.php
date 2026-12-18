<?php
/**
 * HTML za mPDF (A4). mPDF podržava ograničen CSS: tabele, fontove, ivice.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Reverse $reverse
 * @var string $company
 */
$isAssign = $reverse->type === 'zaduzenje';
$title = $isAssign ? 'REVERS – ZADUŽENJE OPREME' : 'REVERS – RAZDUŽENJE OPREME';
?>
<style>
    body { font-family: dejavusans; font-size: 10pt; color: #111; }
    .company { font-size: 11pt; font-weight: bold; }
    .head { width: 100%; border-bottom: 1px solid #333; padding-bottom: 6px; margin-bottom: 18px; }
    .head td { vertical-align: bottom; }
    h1 { font-size: 15pt; text-align: center; margin: 10px 0 4px; letter-spacing: .5px; }
    .number { text-align: center; font-size: 11pt; margin-bottom: 18px; }
    table.info { width: 100%; margin-bottom: 16px; }
    table.info td { padding: 3px 0; }
    table.info td.l { width: 32%; color: #444; }
    table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    table.items th, table.items td { border: 0.5px solid #555; padding: 5px 6px; }
    table.items th { background: #eee; font-size: 9pt; text-align: left; }
    .statement { text-align: left; line-height: 1.5; margin-bottom: 14px; }
    .note { margin-bottom: 14px; }
    table.sign { width: 100%; margin-top: 50px; }
    table.sign td { width: 50%; text-align: center; vertical-align: top; padding: 0 18px; }
    table.line { width: 100%; margin-top: 45px; }
    table.line td { border-top: 0.5px solid #111; padding-top: 4px; text-align: center; }
    .small { font-size: 8.5pt; color: #555; }
</style>

<table class="head">
    <tr>
        <td class="company"><?= h($company) ?></td>
        <td style="text-align:right" class="small">Datum: <?= h($reverse->issue_date->format('d.m.Y.')) ?></td>
    </tr>
</table>

<h1><?= $title ?></h1>
<div class="number">Broj: <strong><?= h($reverse->number) ?></strong></div>

<table class="info">
    <tr><td class="l">Zaposleni:</td><td><strong><?= h($reverse->employee_name) ?></strong></td></tr>
    <tr><td class="l">Radno mesto:</td><td><?= h($reverse->employee_position) ?: '—' ?></td></tr>
    <tr><td class="l">Sektor:</td><td><?= h($reverse->sector_name) ?: '—' ?></td></tr>
</table>

<p><?= $isAssign
    ? 'Zaposlenom se danas predaje na korišćenje sledeća oprema:'
    : 'Zaposleni danas vraća sledeću opremu:' ?></p>

<table class="items">
    <thead>
        <tr>
            <th style="width:9%">R. br.</th>
            <th style="width:20%">Inventarni broj</th>
            <th>Naziv</th>
            <th style="width:26%">Serijski broj</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($reverse->reverse_items as $i => $item): ?>
        <tr>
            <td style="text-align:center"><?= $i + 1 ?>.</td>
            <td><?= h($item->inventory_number) ?></td>
            <td><?= h($item->description) ?></td>
            <td><?= h($item->serial_number) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($reverse->note): ?>
<div class="note"><strong>Napomena:</strong> <?= nl2br(h($reverse->note)) ?></div>
<?php endif; ?>

<div class="statement">
<?php if ($isAssign): ?>
    Svojim potpisom potvrđujem da sam navedenu opremu preuzeo/la u ispravnom stanju. Obavezujem se da ću opremu
    koristiti isključivo u službene svrhe, čuvati je sa pažnjom dobrog domaćina, ne ustupati je trećim licima i
    vratiti je na zahtev poslodavca ili najkasnije po prestanku radnog odnosa. O svakom kvaru, oštećenju ili gubitku
    opreme odmah ću obavestiti IT službu.
<?php else: ?>
    Svojim potpisima potvrđujemo da je navedena oprema vraćena i preuzeta. Eventualna oštećenja ili nedostaci
    navedeni su u napomeni.
<?php endif; ?>
</div>

<table class="sign">
    <tr>
        <td>
            <table class="line"><tr><td><?= $isAssign ? 'Predao (IT služba)' : 'Predao (zaposleni)' ?></td></tr></table>
            <div class="small"><?= h($isAssign ? $reverse->issued_by : $reverse->employee_name) ?></div>
        </td>
        <td>
            <table class="line"><tr><td><?= $isAssign ? 'Preuzeo (zaposleni)' : 'Preuzeo (IT služba)' ?></td></tr></table>
            <div class="small"><?= h($isAssign ? $reverse->employee_name : $reverse->issued_by) ?></div>
        </td>
    </tr>
</table>
