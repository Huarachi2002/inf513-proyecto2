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

namespace local_chatbot\privacy;

use core_privacy\local\metadata\collection;

/**
 * Privacy provider for local_chatbot: nothing is stored in Moodle, but messages and contact
 * details are sent to the external support backend.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider {
    /**
     * Describes the data sent to the external backend.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('chatbot_backend', [
            'userid' => 'privacy:metadata:chatbot_backend:userid',
            'name' => 'privacy:metadata:chatbot_backend:name',
            'lang' => 'privacy:metadata:chatbot_backend:lang',
            'messages' => 'privacy:metadata:chatbot_backend:messages',
            'email' => 'privacy:metadata:chatbot_backend:email',
            'description' => 'privacy:metadata:chatbot_backend:description',
        ], 'privacy:metadata:chatbot_backend');
        return $collection;
    }
}
