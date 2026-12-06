<?php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/enrollib.php');

const DEMO_PASSWORD = 'password';
const DEMO_COURSE_SHORTNAME = 'DEMO101';
const LEGACY_DEMO_USERNAMES = ['docente.demo', 'estudiante.demo', 'visitante.demo'];

$demousers = [
    'docente' => ['firstname' => 'Docente', 'email' => 'diufram007@gmail.com', 'idnumber' => '1000009', 'role' => 'editingteacher'],
    'estudiante' => ['firstname' => 'Estudiante', 'email' => 'yefhuarachi27@gmail.com', 'idnumber' => '13999032', 'role' => 'student'],
];

function delete_legacy_demo_users(): void {
    global $CFG, $DB;
    foreach (LEGACY_DEMO_USERNAMES as $username) {
        $legacy = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
        if ($legacy) {
            delete_user($legacy);
        }
    }
}

function set_demo_password(int $userid): void {
    global $DB;
    $DB->set_field('user', 'password', hash_internal_user_password(DEMO_PASSWORD), ['id' => $userid]);
}

function create_or_update_demo_user(string $username, string $firstname, string $email, string $idnumber): int {
    global $CFG, $DB;
    $existing = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0]);
    if (!$existing) {
        $userid = (int) user_create_user((object) [
            'username' => $username,
            'firstname' => $firstname,
            'lastname' => 'Demo',
            'email' => $email,
            'idnumber' => $idnumber,
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ], false, false);
        set_demo_password($userid);
        return $userid;
    }
    $existing->email = $email;
    $existing->idnumber = $idnumber;
    user_update_user($existing, false, false);
    set_demo_password((int) $existing->id);
    return (int) $existing->id;
}

function find_or_create_demo_course(): int {
    global $DB;
    $existing = $DB->get_record('course', ['shortname' => DEMO_COURSE_SHORTNAME]);
    if ($existing) {
        return (int) $existing->id;
    }
    return (int) create_course((object) [
        'fullname' => 'Curso de prueba',
        'shortname' => DEMO_COURSE_SHORTNAME,
        'category' => core_course_category::get_default()->id,
    ])->id;
}

delete_legacy_demo_users();
$courseid = find_or_create_demo_course();

foreach ($demousers as $username => $definition) {
    $userid = create_or_update_demo_user($username, $definition['firstname'], $definition['email'], $definition['idnumber']);
    $roleid = $DB->get_field('role', 'id', ['shortname' => $definition['role']], MUST_EXIST);
    enrol_try_internal_enrol($courseid, $userid, $roleid);
    echo "$username (id $userid)\n";
}
