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
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin settings for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_chatbot', get_string('pluginname', 'local_chatbot'));
    $ADMIN->add('localplugins', $settings);

    // Services.
    $settings->add(new admin_setting_heading('local_chatbot/servicesheading',
        get_string('servicesheading', 'local_chatbot'), ''));

    $settings->add(new admin_setting_configtext(
        'local_chatbot/chaturl',
        get_string('chaturl', 'local_chatbot'),
        get_string('chaturl_desc', 'local_chatbot'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_chatbot/ticketurl',
        get_string('ticketurl', 'local_chatbot'),
        get_string('ticketurl_desc', 'local_chatbot'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_chatbot/prioritiesurl',
        get_string('prioritiesurl', 'local_chatbot'),
        get_string('prioritiesurl_desc', 'local_chatbot'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_chatbot/categoriesurl',
        get_string('categoriesurl', 'local_chatbot'),
        get_string('categoriesurl_desc', 'local_chatbot'),
        '',
        PARAM_URL
    ));

    // Authentication.
    $settings->add(new admin_setting_heading('local_chatbot/authheading',
        get_string('authheading', 'local_chatbot'), ''));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_chatbot/apitoken',
        get_string('apitoken', 'local_chatbot'),
        get_string('apitoken_desc', 'local_chatbot'),
        ''
    ));
}
