<div id="login-container">
    <div>
        <img id="login-logo" src="/assets/icons/motion.svg" class="mediumopacity-cst" />

        <div id="login-form">
            <form action="/login" method="post">
                <div class="flex flex-direction-column row-gap-5">
                    <input type="text" name="username" placeholder="<?= __('Username') ?>" autocomplete="username" required autofocus />
                    <input type="password" name="password" placeholder="<?= __('Password') ?>" autocomplete="current-password" required />
                    <?php
                    // Note: the Android app checks this checkbox when it exists, and then does not store the user password ?>
                    <label id="login-remember">
                        <input type="checkbox" name="remember" value="1" />
                        <span><?= __('Remember me') ?></span>
                    </label>
                    <button class="btn-large-green margin-top-10" type="submit"><?= __('Login') ?></button>
                </div>
            </form>
        </div>

        <?php
        // Display authentication errors if any
        // Note: the #login-error div must only exist when there is an error, the Android app relies on its absence to auto-login
        if (!empty($loginError)) : ?>
            <div id="login-error">
                <p class="font-size-14"><?= $loginError ?></p>
            </div>
            <?php
        endif ?>
    </div>
</div>
