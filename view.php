<?php
// view.php — отображение конференции в модуле Dion для Moodle 4.5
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

/* ---------- серверная логика таймера и состояния ---------- */

// приводим к int (безопасно)
$starttime = (int)$lesson->starttime;
$finishtime = (int)$lesson->finishtime;
$now = time();

// определяем состояние
if ($now < $starttime) {
    $state = 'notstarted';
    $remaining = $starttime - $now; // секунды до старта
} else if ($now >= $starttime && $now < $finishtime) {
    $state = 'ongoing';
    $remaining = $finishtime - $now; // секунды до окончания
} else {
    $state = 'finished';
    $remaining = 0;
}

// строки из языковых файлов
$str_label_start = get_string('label_start_time', 'mod_dion');
$str_label_finish = get_string('label_finish_time', 'mod_dion');
$str_notstarted = get_string('status_not_started', 'mod_dion');
$str_ongoing = get_string('status_ongoing', 'mod_dion');
$str_finished = get_string('status_finished', 'mod_dion');
$str_join = get_string('join_button', 'mod_dion');

// генерируем join URL (замените поле, если в вашей таблице другое имя)
$joinurl = "#";

// Цвет/класс таймера в зависимости от состояния
$timerclass = '';
switch ($state) {
    case 'notstarted':
        $statustext = $str_notstarted;
        $timerclass = 'dion-timer notstarted';
        break;
    case 'ongoing':
        $statustext = $str_ongoing;
        $timerclass = 'dion-timer ongoing';
        break;
    default:
        $statustext = $str_finished;
        $timerclass = 'dion-timer finished';
        break;
}

// Подготовим безопасные значения для JS
$remainingsecs = (int)$remaining;
$stateforjs = json_encode($state);
$joinurljson = json_encode($joinurl);
$statustextsafe = s($statustext);
$joinlabel = s($str_join);

echo $OUTPUT->header();

// Название и времена
echo html_writer::tag('p', html_writer::tag('strong', $str_label_start . ' ') . userdate($starttime));
echo html_writer::tag('p', html_writer::tag('strong', $str_label_finish . ' ') . userdate($finishtime));

// Стили (минимальные)
echo <<<HTML
<style>
.dion-status { margin-top: 20px; text-align: center; }
.dion-message { font-size: 20px; margin-bottom: 10px; }
.dion-timer { font-size: 64px; font-weight: 700; letter-spacing: 1px; }
.dion-timer.ongoing { color: #0b8a3e; } /* зелёный */
.dion-timer.notstarted { color: #2b6fb0; } /* синий */
.dion-timer.finished { color: #c43d2f; } /* красный */
.dion-join { margin-top: 20px; }
</style>
HTML;

// Основной блок: сообщение, таймер, кнопка join (если ongoing)
// Добавляем data-remaining для передачи секунд в JS
echo html_writer::start_tag('div', [
    'class' => 'dion-status',
    'id' => 'dion-status',
    'data-remaining' => $remainingsecs,
    'data-state' => $state
]);

echo html_writer::tag('div', $statustextsafe, ['class' => 'dion-message', 'id' => 'dion-message']);
echo html_writer::tag('div', null, ['class' => $timerclass, 'id' => 'dion-timer']);

// Кнопка присоединиться — показываем только если ongoing
if ($state === 'ongoing') {
    $attrs = ['class' => 'btn btn-primary', 'id' => 'dion-join-button', 'target' => '_blank', 'rel' => 'noopener noreferrer', 'href' => $joinurl];
    // html_writer::link ожидает ссылку в первом аргументе -> используем напрямую
    echo html_writer::start_tag('div', ['class' => 'dion-join', 'id' => 'dion-join']);
    echo html_writer::link($joinurl, $joinlabel, ['class' => 'btn btn-primary', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
    echo html_writer::end_tag('div');
}

echo html_writer::end_tag('div'); // dion-status

/* Клиентский динамический отсчёт */
$maxrefresh = 24 * 3600; // максимум 24 часа для setTimeout перезагрузки
$refreshseconds = ($remainingsecs > 0 && $remainingsecs <= $maxrefresh) ? ($remainingsecs + 1) : 0;

// Передаём в JS также join url и state
echo <<<HTML
<script>
(function(){
    var container = document.getElementById('dion-status');
    var timerEl = document.getElementById('dion-timer');
    var msgEl = document.getElementById('dion-message');
    var remaining = parseInt(container.getAttribute('data-remaining'), 10) || 0;
    var state = container.getAttribute('data-state') || {$stateforjs};

    // Форматирует секунды в "Xd HH:MM:SS" или "HH:MM:SS"
    function formatDurationSeconds(sec) {
        sec = Math.max(0, Math.floor(sec));
        var days = Math.floor(sec / 86400);
        sec -= days * 86400;
        var hours = Math.floor(sec / 3600);
        sec -= hours * 3600;
        var mins = Math.floor(sec / 60);
        var secs = sec - mins * 60;
        function pad(n){ return (n < 10 ? '0' + n : String(n)); }
        var time = pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        return (days > 0 ? (days + 'д. ') : '') + time;
    }

    // Инициалный рендер (серверный формат уже выведен, но на всякий обновим)
    timerEl.textContent = formatDurationSeconds(remaining);

    // Если ещё не началась или идёт — запускаем интервал уменьшения
    if (state === 'notstarted' || state === 'ongoing') {
        var iv = setInterval(function(){
            remaining--;
            if (remaining < 0) {
                clearInterval(iv);
                // перезагрузим страницу, чтобы сервер выдал новое состояние
                location.reload(true);
                return;
            }
            timerEl.textContent = formatDurationSeconds(remaining);
        }, 1000);
    }

    // Дополнительно: защищённая от очень долгих интервалов автоматическая перезагрузка
    var refreshSeconds = {$refreshseconds};
    if (refreshSeconds > 0) {
        setTimeout(function(){
            location.reload(true);
        }, refreshSeconds * 1000);
    }
})();
</script>
HTML;

echo $OUTPUT->footer();