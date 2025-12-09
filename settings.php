
<?php
// settings.php - настройки для плагина mod_dion
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) { // только для админов
    $settings = new admin_settingpage('mod_dion_settings', get_string('pluginname', 'mod_dion'));

    // Ключ настройки
    $name = 'mod_dion/apitoken';
    $title = get_string('apitoken', 'mod_dion');
    $description = get_string('apitokendescription', 'mod_dion');

    // Используем admin_setting_configpassword для скрытия значения в UI.
    // По умолчанию пустая строка.
    $default = '';
    $maxlen = 100; // Максимальная длина токена API Dion.

    // Создаём настройку как password (скрытое поле)
    $setting = new admin_setting_configpasswordunmask($name, $title, $description, $default);
    // Валидация: обязательное поле и максимум 100 символов
    $setting->set_updatedcallback('mod_dion_validate_apitoken');

    $settings->add($setting);
    $ADMIN->add('modsetting', $settings);
}

/**
 * Валидация обязательного API токена (не пустой, max 100 символов)
 *
 * @param string $oldvalue
 * @param string $value
 * @return bool
 */
function mod_dion_validate_apitoken($oldvalue, $value) {
    $value = trim((string)$value);

    // Обязательное поле
    if ($value === '') {
        // Возвращаем false — Moodle не сохранит пустое значение
        // Можно показать сообщение администратору через debugging (не критично)
        debugging(get_string('apitokenrequired', 'mod_dion'), DEBUG_DEVELOPER);
        return false;
    }

    if (mb_strlen($value) > $maxlen) {
        debugging(get_string('apitokenmaxlen', 'mod_dion', $maxlen), DEBUG_DEVELOPER);
        return false;
    }

    return true;
}
