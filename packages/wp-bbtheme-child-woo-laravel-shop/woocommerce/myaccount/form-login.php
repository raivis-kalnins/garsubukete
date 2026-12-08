<?php
/** WP BB Home & Garden styled WooCommerce account login/register. */
defined('ABSPATH') || exit;
$registration_enabled = get_option('woocommerce_enable_myaccount_registration') === 'yes';
$registration_submitted = isset($_POST['register']);
do_action('woocommerce_before_customer_login_form');
?>
<div class="llg-account-auth" id="customer_login">
  <section class="llg-account-auth-card llg-login-card">
    <h2><?php echo esc_html(garsu_bukete_text('Ieiet kontā', 'Sign in', 'Войти')); ?></h2>
    <p class="llg-account-intro"><?php echo esc_html(garsu_bukete_text('Pieslēdzieties, lai apskatītu pasūtījumus un pārvaldītu savu kontu.', 'Sign in to see your orders and manage your account.', 'Войдите, чтобы просматривать заказы и управлять аккаунтом.')); ?></p>
    <form class="woocommerce-form woocommerce-form-login login" method="post">
      <?php do_action('woocommerce_login_form_start'); ?>
      <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="username"><?php echo esc_html(garsu_bukete_text('E-pasts vai lietotājvārds', 'Email or username', 'Электронная почта или имя пользователя')); ?> <span class="required">*</span></label>
        <input type="text" class="woocommerce-Input input-text" name="username" id="username" autocomplete="username" required value="<?php echo (!$registration_submitted && isset($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>" />
      </p>
      <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="password"><?php echo esc_html(garsu_bukete_text('Parole', 'Password', 'Пароль')); ?> <span class="required">*</span></label>
        <input class="woocommerce-Input input-text" type="password" name="password" id="password" autocomplete="current-password" required />
      </p>
      <?php do_action('woocommerce_login_form'); ?>
      <div class="llg-login-actions">
        <label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme"><input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php echo esc_html(garsu_bukete_text('Atcerēties mani', 'Remember me', 'Запомнить меня')); ?></span></label>
        <p class="woocommerce-LostPassword lost_password"><a href="<?php echo esc_url(wp_lostpassword_url()); ?>"><?php echo esc_html(garsu_bukete_text('Aizmirsāt paroli?', 'Forgot your password?', 'Забыли пароль?')); ?></a></p>
      </div>
      <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>
      <button type="submit" class="woocommerce-button button woocommerce-form-login__submit" name="login" value="1"><?php echo esc_html(garsu_bukete_text('Ieiet', 'Sign in', 'Войти')); ?></button>
      <?php do_action('woocommerce_login_form_end'); ?>
    </form>
    <?php if ($registration_enabled) : ?>
      <a class="gb-register-jump" href="#register"><?php echo esc_html(garsu_bukete_text('Izveidot kontu', 'Create an account', 'Создать аккаунт')); ?></a>
    <?php endif; ?>
  </section>

  <?php if ($registration_enabled) : ?>
  <section class="llg-account-auth-card llg-register-card" id="register" aria-labelledby="gb-registration-title" tabindex="-1">
    <h2 id="gb-registration-title"><?php echo esc_html(garsu_bukete_text('Izveidot kontu', 'Create an account', 'Создать аккаунт')); ?></h2>
    <p class="llg-account-intro"><?php echo esc_html(garsu_bukete_text('Ar kontu varēsiet ātrāk noformēt pasūtījumus un apskatīt pirkumu vēsturi.', 'Create an account for faster checkout and access to your order history.', 'С аккаунтом вы сможете быстрее оформлять заказы и просматривать историю покупок.')); ?></p>
    <form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action('woocommerce_register_form_tag'); ?>>
      <?php do_action('woocommerce_register_form_start'); ?>
      <?php if ('no' === get_option('woocommerce_registration_generate_username')) : ?>
      <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="reg_username"><?php echo esc_html(garsu_bukete_text('Lietotājvārds', 'Username', 'Имя пользователя')); ?> <span class="required">*</span></label>
        <input type="text" class="woocommerce-Input input-text" name="username" id="reg_username" autocomplete="username" required value="<?php echo ($registration_submitted && isset($_POST['username']) && is_string($_POST['username'])) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>" />
      </p>
      <?php endif; ?>
      <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="reg_email"><?php echo esc_html(garsu_bukete_text('E-pasta adrese', 'Email address', 'Электронная почта')); ?> <span class="required">*</span></label>
        <input type="email" class="woocommerce-Input input-text" name="email" id="reg_email" autocomplete="email" required value="<?php echo ($registration_submitted && isset($_POST['email']) && is_string($_POST['email'])) ? esc_attr(wp_unslash($_POST['email'])) : ''; ?>" />
      </p>
      <?php if ('no' === get_option('woocommerce_registration_generate_password')) : ?>
      <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
        <label for="reg_password"><?php echo esc_html(garsu_bukete_text('Parole', 'Password', 'Пароль')); ?> <span class="required">*</span></label>
        <input type="password" class="woocommerce-Input input-text" name="password" id="reg_password" autocomplete="new-password" required />
      </p>
      <?php else : ?>
        <p class="gb-registration-note"><?php echo esc_html(garsu_bukete_text('Nosūtīsim saiti paroles izveidei uz jūsu e-pastu.', 'We’ll email you a link to set your password.', 'Мы отправим вам ссылку для создания пароля.')); ?></p>
      <?php endif; ?>
      <?php do_action('woocommerce_register_form'); ?>
      <?php wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce'); ?>
      <input type="hidden" name="redirect" value="<?php echo esc_url(garsu_bukete_wc_page_url('myaccount')); ?>">
      <button type="submit" class="woocommerce-button button woocommerce-form-register__submit" name="register" value="1"><?php echo esc_html(garsu_bukete_text('Reģistrēties', 'Register', 'Зарегистрироваться')); ?></button>
      <?php do_action('woocommerce_register_form_end'); ?>
    </form>
  </section>
  <?php endif; ?>
</div>
<?php do_action('woocommerce_after_customer_login_form'); ?>
