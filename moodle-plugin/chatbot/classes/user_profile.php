<?php

namespace local_chatbot;

class user_profile {
    const TEACHER = 'teacher';
    const STUDENT = 'student';
    const SELECTABLE_TYPES = [self::TEACHER, self::STUDENT];

    const TEACHER_ARCHETYPES = ['editingteacher', 'teacher'];
    const STUDENT_ARCHETYPES = ['student'];

    const CI_PATTERN = '/^[0-9A-Za-z-]{4,30}$/';

    public static function get_email(): string {
        return self::get_account_field('email');
    }

    public static function get_contact_email(string $submittedemail): string {
        return requester::is_authenticated() ? self::get_email() : $submittedemail;
    }

    public static function get_ci(): string {
        $idnumber = trim(self::get_account_field('idnumber'));
        return preg_match(self::CI_PATTERN, $idnumber) === 1 ? $idnumber : '';
    }

    public static function get_contact_ci(string $submittedci): string {
        $accountci = self::get_ci();
        return $accountci !== '' ? $accountci : $submittedci;
    }

    public static function get_first_name(): string {
        return self::get_account_field('firstname');
    }

    public static function get_last_name(): string {
        return self::get_account_field('lastname');
    }

    public static function get_contact_first_name(string $submittedname): string {
        return requester::is_authenticated() ? self::get_first_name() : $submittedname;
    }

    public static function get_contact_last_name(string $submittedname): string {
        return requester::is_authenticated() ? self::get_last_name() : $submittedname;
    }

    public static function get_detected_user_type(): string {
        if (!requester::is_authenticated()) {
            return '';
        }
        $archetypes = self::get_role_archetypes();
        if (array_intersect($archetypes, self::TEACHER_ARCHETYPES)) {
            return self::TEACHER;
        }
        if (array_intersect($archetypes, self::STUDENT_ARCHETYPES)) {
            return self::STUDENT;
        }
        return '';
    }

    public static function get_contact_user_type(string $submittedtype): string {
        $detected = self::get_detected_user_type();
        return $detected !== '' ? $detected : $submittedtype;
    }

    private static function get_account_field(string $field): string {
        global $USER;
        if (!requester::is_authenticated()) {
            return '';
        }
        $account = \core_user::get_user($USER->id, 'id, firstname, lastname, email, idnumber');
        return $account ? (string) $account->{$field} : '';
    }

    private static function get_role_archetypes(): array {
        global $DB, $USER;
        return $DB->get_fieldset_sql(
            'SELECT DISTINCT r.archetype
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
              WHERE ra.userid = :userid',
            ['userid' => $USER->id]
        );
    }
}
