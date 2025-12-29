<?php
// mod/dion/lib.php

function dion_add_instance($dion) {
    global $DB;

    $transaction = $DB->start_delegated_transaction();

    if(!$DB->get_record('dion_rooms', ['course' => $dion->course])) {
        $payload = json_encode([
            'event_params' => ['guest_access', 'auto_record_two_users', 'phone_call_beeps'],
            'is_on_cloud'   => true,
            'link_settings' => ['is_impersonal_slug' => false, 'slug' => 'c' . $dion->course],
            'owner_email'   => get_config('mod_dion', 'email'),
        ]);

        $ch = curl_init('https://api-integration.dion.vc/v1/events');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Client-Access-Token: ' . get_config('mod_dion', 'apitoken'),
            ],
            CURLOPT_TIMEOUT        => 15
        ]);

        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno || $httpcode < 200 || $httpcode >= 300) {
            $msg = $errno ? "cURL#$errno: $error" : "HTTP $httpcode: " . substr($response ?? '', 0, 200);
            $transaction->rollback(new Exception($msg));
        }

        $DB->insert_record('dion_rooms', array(
            'course' => $dion->course,
            'eventid' => json_decode($response)->id
        ));
        }

    // Вставляем данные в таблицу dion
    $dion->id = $DB->insert_record('dion', array(
        'course' => $dion->course,  // course ID берется из формы
        'name' => $dion->name,
        'starttime' => $dion->starttime,
        'finishtime' => $dion->finishtime,
    ));

    $transaction->allow_commit();

    return $dion->id;
}

// Функция для обновления экземпляра модуля
function dion_update_instance($dion) {
    global $DB;

    $dion->id = $dion->instance;  // instance ID из course_modules
    $DB->delete_records('dion_links', array('lesson' => $dion->id));

    return $DB->update_record('dion', $dion);
}

// Функция для удаления экземпляра модуля
function dion_delete_instance($id) {
    global $DB;

    $DB->delete_records('dion_links', array('lesson' => $id));
    $DB->delete_records('dion', array('id' => $id));
    return true;
}
