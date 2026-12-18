<?php
/**
 * @var \App\View\AppView $this
 */
use Cake\Core\Configure;

$company = (string)Configure::read('Company.name', '');
?>
<!DOCTYPE html>
<html lang="sr-Latn">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava – IT inventar</title>
    <?= $this->element('head_icons') ?>
    <?= $this->Html->css(['normalize.min', 'app']) ?>
</head>
<body class="login">
<div class="login-shell">
    <section class="login-side" aria-hidden="true">
        <div class="login-mark">
            <img src="<?= $this->Url->build('/favicon.svg') ?>" alt="" width="40" height="40">
            <span>IT inventar</span>
        </div>

        <div class="login-stage">
            <div class="ltag ltag-a">
                <span class="ltag-code">PC-RAC-05</span><span class="ltag-bars"></span>
                <span class="ltag-row"><i class="led on"></i>U upotrebi</span>
            </div>
            <div class="ltag ltag-b">
                <span class="ltag-code">LT-0142</span><span class="ltag-bars"></span>
                <span class="ltag-row"><i class="led warn"></i>Na servisu</span>
            </div>
            <div class="ltag ltag-c">
                <span class="ltag-code">MON-0388</span><span class="ltag-bars"></span>
                <span class="ltag-row"><i class="led idle"></i>Na skladištu</span>
            </div>
        </div>

        <div class="login-copy">
            <h2>Svaki računar, monitor i telefon, i kod koga je.</h2>
            <p>Evidencija opreme, zaduženja sa reversom za potpis i istorija svake promene.</p>
        </div>
        <?php if ($company !== ''): ?><div class="login-company"><?= h($company) ?></div><?php endif; ?>
    </section>

    <main class="login-main">
        <div class="login-box">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </div>
    </main>
</div>
</body>
</html>
