<?php
// view.php — отображение конференции в модуле Dion для Moodle 4.5
// Все текстовые строки берутся из языковых файлов (get_string).

require_once('../../config.php');

$id = optional_param('id', 0, PARAM_INT); // course_module id
$d  = optional_param('d', 0, PARAM_INT);  // instance id

global $DB, $PAGE, $OUTPUT, $CFG;

if ($id) {
    $cm = get_coursemodule_from_id('dion', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $lesson = $DB->get_record('dion', ['id' => $cm->instance], '*', MUST_EXIST);
} else if ($d) {
    $lesson = $DB->get_record('dion', ['id' => $d], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $lesson->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('dion', $lesson->id, $course->id, false, MUST_EXIST);
} else {
    throw new moodle_exception('invalidaccessparameter');
}

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/mod/dion/view.php', ['id' => $cm->id]));
$PAGE->set_title(get_string('pluginname', 'mod_dion') . ' - ' . format_string($lesson->name));
$PAGE->set_heading(format_string($course->fullname));

// Приводим времена из БД (целые unix timestamps)
$starttime = (int)$lesson->starttime;
$finishtime = (int)$lesson->finishtime;
$now = time();

// Определим начальное состояние на сервере
if ($now < $starttime) {
    $state = 'notstarted';
} else if ($now >= $starttime && $now < $finishtime) {
    $state = 'ongoing';
} else {
    $state = 'finished';
}

// Подготовим строки для вывода и передачи в JS
$str_label_start = get_string('label_start_time', 'mod_dion');
$str_label_finish = get_string('label_finish_time', 'mod_dion');
$str_notstarted = get_string('status_not_started', 'mod_dion');
$str_ongoing = get_string('status_ongoing', 'mod_dion');
$str_finished = get_string('status_finished', 'mod_dion');
$str_join = get_string('join_button', 'mod_dion');

echo $OUTPUT->header();

// Название, времена
echo html_writer::tag('p', html_writer::tag('strong', $str_label_start . ' ') . userdate($starttime));
echo html_writer::tag('p', html_writer::tag('strong', $str_label_finish . ' ') . userdate($finishtime));

// Контейнер для статуса и таймера
$initialstate = s($state);
$startms = $starttime * 1000;
$finishms = $finishtime * 1000;

// Формируем массив строк для JS
$jsstrings = [
    'notstarted' => $str_notstarted,
    'ongoing' => $str_ongoing,
    'finished' => $str_finished,
    'join' => $str_join,
];

// Кодируем в JSON безопасно (экранируем специальные символы)
$jsjson = json_encode($jsstrings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$timermarkup = <<<HTML
<style>
    .dion-status { margin-top: 20px; text-align: center; }
    .dion-message { font-size: 20px; margin-bottom: 10px; }
    .dion-timer { font-size: 84px; font-weight: 700; letter-spacing: 2px; }
    .dion-timer.green { color: #0b8a3e; }  /* зелёный */
    .dion-timer.red { color: #c43d2f; }    /* красный */
    .dion-join { margin-top: 20px; }
</style>

<div class="dion-status" id="dion-status" data-initial-state="{$initialstate}"
     data-start-ms="{$startms}" data-finish-ms="{$finishms}">
    <div class="dion-message" id="dion-message"></div>
    <div class="dion-timer" id="dion-timer"></div>
    <div class="dion-join" id="dion-join" style="display:none;">
        <a href="#" class="btn btn-primary" id="dion-join-button">{$str_join}</a>
    </div>
</div>

<script>
// Переданные из PHP строки:
var DION_STR = {$jsjson};
(function(){
    var container = document.getElementById('dion-status');
    var msg = document.getElementById('dion-message');
    var timerEl = document.getElementById('dion-timer');
    var joinEl = document.getElementById('dion-join');

    var startMs = parseInt(container.getAttribute('data-start-ms'), 10);
    var finishMs = parseInt(container.getAttribute('data-finish-ms'), 10);

    var initialState = container.getAttribute('data-initial-state');

    function pad(n) { return (n<10 ? '0' + n : n); }

    function formatDuration(ms) {
        if (ms < 0) ms = 0;
        var total = Math.floor(ms / 1000);
        var days = Math.floor(total / 86400);
        var hours = Math.floor((total % 86400) / 3600);
        var mins = Math.floor((total % 3600) / 60);
        var secs = total % 60;
        var parts = [];
        if (days > 0) parts.push(days + 'd');
        parts.push(pad(hours) + ':' + pad(mins) + ':' + pad(secs));
        return parts.join(' ');
    }

    function getState(now) {
        if (now < startMs) return 'notstarted';
        if (now >= startMs && now < finishMs) return 'ongoing';
        return 'finished';
    }

    var interval = setInterval(function(){
        var now = Date.now();
        var state = getState(now);

        if (state === 'notstarted') {
            var remaining = startMs - now;
            msg.textContent = DION_STR.notstarted;
            timerEl.textContent = formatDuration(remaining);
            timerEl.className = 'dion-timer green';
            joinEl.style.display = 'none';
        } else if (state === 'ongoing') {
            var remaining = finishMs - now;
            msg.textContent = DION_STR.ongoing;
            timerEl.textContent = formatDuration(remaining);
            timerEl.className = 'dion-timer red';
            joinEl.style.display = 'block';
        } else {
            msg.textContent = DION_STR.finished;
            timerEl.textContent = '';
            timerEl.className = 'dion-timer';
            joinEl.style.display = 'none';
        }

        // Если состояние изменилось по сравнению с серверным initialState — обновляем страницу
        if (state !== initialState) {
            clearInterval(interval);
            window.location.reload(true);
        }
    }, 1000);
})();
</script>
HTML;

echo $timermarkup;

echo $OUTPUT->footer();