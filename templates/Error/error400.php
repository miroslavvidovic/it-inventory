<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->setLayout('error');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error400.php');

    $this->start('file');
    echo $this->element('auto_table_warning');
    $this->end();
endif;
?>
<h2>Stranica nije pronađena</h2>
<p class="error">Tražena adresa ne postoji ili je zapis obrisan.</p>
<p><a href="<?= $this->Url->build('/') ?>">Nazad na početnu</a></p>
