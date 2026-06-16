<link rel="stylesheet" href="modules/addons/iransmsotp/assets/css/client.css">

<div class="iransmsotp-login" dir="{if $language eq 'farsi' || $language eq 'persian'}rtl{else}ltr{/if}">
    <div class="iransmsotp-panel">
        <h1>{$iransmsotp_lang.page_title}</h1>

        {if $iransmsotp_alert}
            <div class="alert alert-info">{$iransmsotp_alert}</div>
        {/if}

        {if $iransmsotp_step eq 'verify'}
            <form method="post" action="index.php?m=iransmsotp">
                <input type="hidden" name="token" value="{$token}">
                <input type="hidden" name="phone" value="{$iransmsotp_phone}">

                <label for="iransmsotp_otp">{$iransmsotp_lang.otp_label}</label>
                <input id="iransmsotp_otp" class="form-control" type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="8" required>

                <button class="btn btn-primary btn-block" type="submit" name="verify_otp" value="1">{$iransmsotp_lang.verify_button}</button>
                <button class="btn btn-default btn-block" type="submit" name="send_otp" value="1">{$iransmsotp_lang.resend_button}</button>
            </form>
        {else}
            <form method="post" action="index.php?m=iransmsotp">
                <input type="hidden" name="token" value="{$token}">

                <label for="iransmsotp_phone">{$iransmsotp_lang.phone_label}</label>
                <input id="iransmsotp_phone" class="form-control" type="tel" name="phone" inputmode="tel" autocomplete="tel" placeholder="09123456789" value="{$iransmsotp_phone}" required>

                <button class="btn btn-primary btn-block" type="submit" name="send_otp" value="1">{$iransmsotp_lang.send_button}</button>
            </form>
        {/if}

        <a class="iransmsotp-password-link" href="login.php">{$iransmsotp_lang.password_login}</a>
    </div>
</div>
