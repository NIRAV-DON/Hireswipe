<?php /* shared account fields: expects $old and $errors */ ?>
<div class="field field-wide"><label for="name">Full name</label>
    <input id="name" name="name" type="text" autocomplete="name" value="<?= v($old, 'name') ?>"><?php err($errors, 'name'); ?></div>
<div class="field"><label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="email" value="<?= v($old, 'email') ?>"><?php err($errors, 'email'); ?></div>
<div class="field"><label for="mobile">Mobile number</label>
    <input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel" value="<?= v($old, 'mobile') ?>"><?php err($errors, 'mobile'); ?></div>
<div class="field"><label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="new-password"><?php err($errors, 'password'); ?></div>
<div class="field"><label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password" autocomplete="new-password"><?php err($errors, 'confirm'); ?></div>
