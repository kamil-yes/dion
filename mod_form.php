<?php
// mod/dion/mod_form.php

require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_dion_mod_form extends moodleform_mod {

    function definition() {
        global $CFG;

        $mform = $this->_form;

        // Поле для имени урока (name)
        $mform->addElement('text', 'name', get_string('lessonname', 'mod_dion'), array('size' => 50));
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addHelpButton('name', 'lessonname', 'mod_dion');

        // Поле для времени начала (starttime)
        $mform->addElement('date_time_selector', 'starttime', get_string('starttime', 'mod_dion'));
        $mform->setType('starttime', PARAM_INT); // Moodle хранит date_time_selector как timestamp
        $mform->addRule('starttime', null, 'required', null, 'client');
        $mform->addHelpButton('starttime', 'starttime', 'mod_dion');

        // Поле для времени окончания (finishtime)
        $mform->addElement('date_time_selector', 'finishtime', get_string('finishtime', 'mod_dion'));
        $mform->setType('finishtime', PARAM_INT);
        $mform->addRule('finishtime', null, 'required', null, 'client');
        $mform->addHelpButton('finishtime', 'finishtime', 'mod_dion');

        // Добавляем стандартные элементы (доступность, группы и т.д.)
        $this->standard_coursemodule_elements();

        // Добавляем кнопки (сохранить, отменить)
        $this->add_action_buttons();
    }

    // Валидация формы (опционально, но полезно)
    function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Проверка, что finishtime > starttime
        if ($data['finishtime'] <= $data['starttime']) {
            $errors['finishtime'] = get_string('finishtimeafterstart', 'mod_dion');
        }

        return $errors;
    }
}
