<?php
// ... (заголовок, как выше)

defined('MOODLE_INTERNAL') || die();

// Другие функции модуля могут быть здесь, если есть.

/**
 * Валидация обязательного API токена (не пустой, max 100 символов)
 *
 * @param string $oldvalue Старое значение
 * @param string $value Новое значение
 * @return bool Возвращает true, если валидация прошла, иначе false
 */
function mod_dion_validate_apitoken($oldvalue, $value) {
    $value = trim((string)$value);

    // Обязательное поле
    if ($value === '') {
        debugging(get_string('apitokenrequired', 'mod_dion'), DEBUG_DEVELOPER);
        return false;
    }

    if (mb_strlen($value) > DION_API_TOKEN_MAX_LEN) {
        debugging(get_string('apitokenmaxlen', 'mod_dion', DION_API_TOKEN_MAX_LEN), DEBUG_DEVELOPER);
        return false;
    }

    return true;
}
