<?php
// mod/dion/lib.php

// ... (другие функции, если есть)

// Функция для добавления экземпляра модуля
function dion_add_instance($dion) {
    global $DB;

    // Вставляем данные в таблицу dion
    $dion->id = $DB->insert_record('dion', array(
        'course' => $dion->course,  // course ID берется из формы
        'name' => $dion->name,
        'starttime' => $dion->starttime,
        'finishtime' => $dion->finishtime,
    ));

    return $dion->id;
}

// Функция для обновления экземпляра модуля
function dion_update_instance($dion) {
    global $DB;

    $dion->id = $dion->instance;  // instance ID из course_modules

    return $DB->update_record('dion', $dion);
}

// Функция для удаления экземпляра модуля
function dion_delete_instance($id) {
    global $DB;

    $DB->delete_records('dion_links', array('lesson' => $id));
    $DB->delete_records('dion', array('id' => $id));
    return true;
}
