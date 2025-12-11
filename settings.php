<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You may have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    if ($ADMIN->fulltree) {
        // Добавьте ваши настройки здесь. $settings уже является admin_settingpage для модуля.

        // Настройка для API-токена с валидацией
        $setting = new admin_setting_configtext('mod_dion/apitoken',
            get_string('apitoken', 'mod_dion'),
            get_string('apitokendescription', 'mod_dion'),
            '',  // Значение по умолчанию (пустое)
            PARAM_TEXT,  // Тип параметра
            50  // Размер поля ввода
        );
        // Установите функцию валидации (определена в lib.php)
        $setting->set_updatedcallback('mod_dion_validate_apitoken');
        $settings->add($setting);

        // Добавьте другие настройки модуля здесь, если нужно.
        // Например:
        // $settings->add(new admin_setting_configcheckbox('mod_dion/enablefeature', ...));
    }
}
