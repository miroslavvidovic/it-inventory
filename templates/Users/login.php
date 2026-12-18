<?php
/**
 * @var \App\View\AppView $this
 */
?>
<div class="login-mobile-mark">
    <img src="<?= $this->Url->build('/favicon.svg') ?>" alt="" width="36" height="36">
    <span>IT inventar</span>
</div>
<h1>Prijava</h1>
<p class="login-lead">Prijavite se korisničkim imenom i lozinkom za IT inventar.</p>

<?= $this->Form->create(null, ['class' => 'login-form', 'novalidate' => false]) ?>
<?= $this->Form->control('username', [
    'label' => 'Korisničko ime',
    'required' => true,
    'autofocus' => true,
    'autocomplete' => 'username',
    'autocapitalize' => 'none',
    'spellcheck' => 'false',
]) ?>
<div class="input password required">
    <label for="password">Lozinka</label>
    <div class="pw-wrap">
        <input type="password" name="password" id="password" required autocomplete="current-password">
        <button type="button" class="pw-toggle" aria-controls="password" aria-pressed="false">Prikaži</button>
    </div>
    <div class="caps-warn" id="caps-warn" hidden>Uključen je Caps Lock.</div>
</div>
<?= $this->Form->button('Prijavi se', ['class' => 'login-submit']) ?>
<?= $this->Form->end() ?>

<p class="login-help">Zaboravili ste lozinku? Javite se IT službi da vam postavi novu.</p>

<script>
(function () {
    var pw = document.getElementById('password');
    var btn = document.querySelector('.pw-toggle');
    var caps = document.getElementById('caps-warn');
    btn.addEventListener('click', function () {
        var show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Sakrij' : 'Prikaži';
        btn.setAttribute('aria-pressed', show);
        pw.focus();
    });
    function checkCaps(e) { if (e.getModifierState) { caps.hidden = !e.getModifierState('CapsLock'); } }
    pw.addEventListener('keydown', checkCaps);
    pw.addEventListener('keyup', checkCaps);
    document.querySelector('.login-form').addEventListener('submit', function () {
        var b = document.querySelector('.login-submit');
        b.disabled = true; b.textContent = 'Prijavljivanje…';
    });
})();
</script>
