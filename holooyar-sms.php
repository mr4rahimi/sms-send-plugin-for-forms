<?php
/*
Plugin Name: Holooyar SMS (MVP)
Description: ارسال پیامک پس از ارسال فرم‌های Gravity Forms
Version: 0.1.0
Author: Holooyar
*/

if (!defined('ABSPATH')) exit;

class Holooyar_SMS_MVP {

    const OPT_KEY = 'holooyar_sms_settings';

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'admin_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);

        // Gravity Forms hook
        add_action('gform_after_submission', [__CLASS__, 'after_submission'], 10, 2);
    }

    public static function default_settings() {
        return [
            'api_key'       => '',
            'sender'        => '',
            'registry_form' => 47,  
          
            'field_fullname'=> '5',
            'field_mobile'  => '1',
            'field_serial'  => '3',
            'support_phone' => '02166432432',
            'enabled'       => 1,
        ];
    }

    public static function get_settings() {
        $saved = get_option(self::OPT_KEY, []);
        return array_merge(self::default_settings(), is_array($saved) ? $saved : []);
    }

    public static function admin_menu() {
        add_menu_page(
            'Holooyar SMS',
            'Holooyar SMS',
            'manage_options',
            'holooyar-sms',
            [__CLASS__, 'settings_page'],
            'dashicons-email-alt2'
        );
    }

    public static function register_settings() {
        register_setting('holooyar_sms_group', self::OPT_KEY, [
            'type' => 'array',
            'sanitize_callback' => [__CLASS__, 'sanitize_settings']
        ]);
    }

    public static function sanitize_settings($input) {
        $out = self::get_settings();

        $out['api_key']        = isset($input['api_key']) ? sanitize_text_field($input['api_key']) : '';
        $out['sender']         = isset($input['sender']) ? sanitize_text_field($input['sender']) : '';
        $out['registry_form']  = isset($input['registry_form']) ? intval($input['registry_form']) : 47;

        $out['field_fullname'] = isset($input['field_fullname']) ? sanitize_text_field($input['field_fullname']) : '5';
        $out['field_mobile']   = isset($input['field_mobile']) ? sanitize_text_field($input['field_mobile']) : '1';
        $out['field_serial']   = isset($input['field_serial']) ? sanitize_text_field($input['field_serial']) : '3';

        $out['support_phone']  = isset($input['support_phone']) ? sanitize_text_field($input['support_phone']) : '02166432432';
        $out['enabled']        = !empty($input['enabled']) ? 1 : 0;

        return $out;
    }

    public static function settings_page() {
        if (!current_user_can('manage_options')) return;

        $s = self::get_settings();
        ?>
        <div class="wrap">
            <h1>Holooyar SMS (MVP)</h1>
            <p>برا ارسال پیامک فرم ها (طراحی شده توسط مهدی رحیمی)</p>

            <form method="post" action="options.php">
                <?php settings_fields('holooyar_sms_group'); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">فعال باشد</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPT_KEY); ?>[enabled]" value="1" <?php checked(1, intval($s['enabled'])); ?>>
                                ارسال پیامک فعال
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">API Key (Kavenegar)</th>
                        <td>
                            <input type="text" class="regular-text" name="<?php echo esc_attr(self::OPT_KEY); ?>[api_key]" value="<?php echo esc_attr($s['api_key']); ?>">
                            <p class="description">کد API رو وارد کنید.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Sender</th>
                        <td>
                            <input type="text" class="regular-text" name="<?php echo esc_attr(self::OPT_KEY); ?>[sender]" value="<?php echo esc_attr($s['sender']); ?>">
                            <p class="description">خط پیامکی ارسال</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Form ID (کد رجیستری)</th>
                        <td>
                            <input type="number" name="<?php echo esc_attr(self::OPT_KEY); ?>[registry_form]" value="<?php echo esc_attr($s['registry_form']); ?>">
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">Field IDs</th>
                        <td>
                            <label>نام کامل:
                                <input type="text" name="<?php echo esc_attr(self::OPT_KEY); ?>[field_fullname]" value="<?php echo esc_attr($s['field_fullname']); ?>" style="width:80px">
                            </label>
                            &nbsp;&nbsp;
                            <label>موبایل:
                                <input type="text" name="<?php echo esc_attr(self::OPT_KEY); ?>[field_mobile]" value="<?php echo esc_attr($s['field_mobile']); ?>" style="width:80px">
                            </label>
                            &nbsp;&nbsp;
                            <label>شماره سریال:
                                <input type="text" name="<?php echo esc_attr(self::OPT_KEY); ?>[field_serial]" value="<?php echo esc_attr($s['field_serial']); ?>" style="width:80px">
                            </label>
                            <p class="description">اگر ساختار فرم عوض شد، فقط این مقادیر را تغییر بدهید.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">شماره پشتیبانی</th>
                        <td>
                            <input type="text" class="regular-text" name="<?php echo esc_attr(self::OPT_KEY); ?>[support_phone]" value="<?php echo esc_attr($s['support_phone']); ?>">
                        </td>
                    </tr>

                </table>

                <?php submit_button('ذخیره تنظیمات'); ?>
            </form>

            <hr>
            <h2>Log</h2>
            <p>لاگ‌ها در مسیر زیر نوشته می‌شوند:</p>
            <code><?php echo esc_html(self::log_path()); ?></code>
        </div>
        <?php
    }

    public static function after_submission($entry, $form) {
        $s = self::get_settings();
        if (intval($s['enabled']) !== 1) return;

        $form_id = isset($form['id']) ? intval($form['id']) : 0;
        if ($form_id !== intval($s['registry_form'])) return;

        // استخراج فیلدها
        $fullName = rgar($entry, $s['field_fullname']);
        $mobile   = rgar($entry, $s['field_mobile']);
        $serial   = rgar($entry, $s['field_serial']);

        // پیام
        $msg = trim($fullName) . " عزیز جهت پشتیبانی نرم افزار حسابداری هلو خود به شماره سریال " . trim($serial) .
               " با هلویار در تماس باشید.\n" . trim($s['support_phone']);

        // ارسال
        self::kavenegar_sms_send($s['api_key'], $mobile, $msg, $s['sender'], [
            'form_id'  => $form_id,
            'entry_id' => rgar($entry, 'id'),
        ]);
    }

    private static function kavenegar_sms_send($apiKey, $receptor, $message, $sender = '', $ctx = []) {
        $apiKey = trim((string)$apiKey);
        if ($apiKey === '') {
            self::log("KAVENEGAR: api_key empty", $ctx);
            return;
        }

        $url = "https://api.kavenegar.com/v1/{$apiKey}/sms/send.json";
        $postFields = [
            'receptor' => $receptor,
            'message'  => $message,
        ];
        if (trim($sender) !== '') {
            $postFields['sender'] = trim($sender);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($postFields),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HEADER         => true,
        ]);

        $response = curl_exec($ch);
        $info     = curl_getinfo($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        self::log([
            'provider' => 'kavenegar',
            'url'      => $url,
            'post'     => $postFields,
            'http_code'=> $info['http_code'] ?? null,
            'error'    => $error,
            'raw'      => $response,
        ], $ctx);
    }

    private static function log_path() {
        $upload = wp_upload_dir();
        $dir = trailingslashit($upload['basedir']) . 'holooyar-sms';
        if (!file_exists($dir)) {
            @wp_mkdir_p($dir);
        }
        return trailingslashit($dir) . 'sms-log.txt';
    }

    private static function log($data, $ctx = []) {
        $line = date('Y-m-d H:i:s') . "\n";
        if (!empty($ctx)) {
            $line .= "CTX: " . json_encode($ctx, JSON_UNESCAPED_UNICODE) . "\n";
        }
        $line .= is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);
        $line .= "\n-------------------------\n";

        @file_put_contents(self::log_path(), $line, FILE_APPEND);
        error_log("HOLOOYAR_SMS: " . (is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE)));
    }
}

Holooyar_SMS_MVP::init();