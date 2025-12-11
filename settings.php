<?php

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Добавьте ваши настройки здесь. $settings уже является admin_settingpage для модуля.

    // Настройка для почты пользователя (email)
    $setting = new admin_setting_configtext('mod_dion/email',
        get_string('email', 'mod_dion'),
        get_string('emaildescription', 'mod_dion'),
        '',  // Значение по умолчанию (пустое)
        "/^[^\s@]+@[^\s@]+\.[^\s@]+$/" // Валидация email
    );

    $settings->add($setting);

    // Настройка для API-токена как пароль (скрытый ввод)
    $setting = new admin_setting_configtext('mod_dion/apitoken',
        get_string('apitoken', 'mod_dion'),
        get_string('apitokendescription', 'mod_dion'),
        '',  // Значение по умолчанию (пустое)
        "/^.+$/" // Валидация (Хотя бы один символ)
    );

    $settings->add($setting);

    // Добавьте другие настройки модуля здесь, если нужно.
    // Например:
    // $settings->add(new admin_setting_configcheckbox('mod_dion/enablefeature', ...));
}