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
 * View all student results for an H5P activity
 *
 * @package    local_hvpreport
 * @copyright  2025 Brian A. Pool
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/hvp/locallib.php');

global $DB, $OUTPUT, $PAGE;

// Get parameters from URL.
$id = required_param('id', PARAM_INT); // Course Module ID.
$groupid = optional_param('group', 0, PARAM_INT); // Group ID (0 = all groups).

// Get course module and verify access.
$cm = get_coursemodule_from_id('hvp', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$hvp = $DB->get_record('hvp', array('id' => $cm->instance), '*', MUST_EXIST);

// Require login and check permissions.
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/hvp:viewallresults', $context);

// Set up the page.
$PAGE->set_url('/local/hvpreport/report.php', array('id' => $id, 'group' => $groupid));
$PAGE->set_title(format_string($hvp->name) . ' - Student Results');
$PAGE->set_heading($course->fullname);
$PAGE->set_context($context);

// Output header.
echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($hvp->name) . ' - Student Results');

// Get all groups for this course.
$groups = groups_get_all_groups($course->id);

// Display group selector if groups exist.
if (!empty($groups)) {
    echo '<div class="mb-3">';
    echo '<form method="get" action="report.php" class="form-inline">';
    echo '<input type="hidden" name="id" value="' . $id . '" />';
    echo '<label for="group" class="mr-2"><strong>' . get_string('filterbygroup', 'local_hvpreport') . ':</strong></label>';
    echo '<select name="group" id="group" class="custom-select" onchange="this.form.submit()">';
    echo '<option value="0"' . ($groupid == 0 ? ' selected' : '') . '>' . get_string('allgroups') . '</option>';
    
    foreach ($groups as $group) {
        $selected = ($groupid == $group->id) ? ' selected' : '';
        echo '<option value="' . $group->id . '"' . $selected . '>' . format_string($group->name) . '</option>';
    }
    
    echo '</select>';
    echo '<noscript><input type="submit" value="' . get_string('go') . '" class="btn btn-primary ml-2" /></noscript>';
    echo '</form>';
    echo '</div>';
}

// Get all students enrolled in this course, filtered by group if selected.
if ($groupid > 0) {
    // Get students from specific group.
    $students = get_enrolled_users($context, 'mod/hvp:saveresults', $groupid, 
        'u.id, u.firstname, u.lastname, u.email', 'u.lastname ASC, u.firstname ASC');
} else {
    // Get all students.
    $students = get_enrolled_users($context, 'mod/hvp:saveresults', 0, 
        'u.id, u.firstname, u.lastname, u.email', 'u.lastname ASC, u.firstname ASC');
}

// Check if any students are enrolled.
if (empty($students)) {
    echo $OUTPUT->notification(get_string('nostudentsfound', 'moodle'), 'notifymessage');
    echo $OUTPUT->footer();
    exit;
}

// Get only the parent records (complete attempts) for this H5P activity.
// parent_id IS NULL means it's the main attempt record, not an individual question.
$sql = "SELECT x.id, x.user_id, x.raw_score, x.max_score
        FROM {hvp_xapi_results} x
        WHERE x.content_id = :contentid
        AND x.parent_id IS NULL
        ORDER BY x.user_id, x.id DESC";

$results = $DB->get_records_sql($sql, array('contentid' => $hvp->id));

// Get the grade item for this H5P activity to calculate scores.
$gradeitem = $DB->get_record('grade_items', array(
    'itemtype' => 'mod',
    'itemmodule' => 'hvp',
    'iteminstance' => $hvp->id
));

// Group results by user - these are actual attempts, not individual questions.
$userresults = array();
foreach ($results as $result) {
    if (!isset($userresults[$result->user_id])) {
        $userresults[$result->user_id] = array();
    }
    $userresults[$result->user_id][] = $result;
}

// Start the results table.
echo '<div class="table-responsive">';
echo '<table class="generaltable">';
echo '<thead>';
echo '<tr>';
echo '<th>' . get_string('fullname') . '</th>';
echo '<th>' . get_string('email') . '</th>';
echo '<th>' . get_string('attempts', 'quiz') . '</th>';
echo '<th>' . get_string('percentage', 'grades') . '</th>';
echo '<th>' . get_string('grade', 'local_hvpreport') . '</th>';
echo '<th>' . get_string('lastmodified') . '</th>';
echo '<th>' . get_string('actions') . '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

// Loop through each student and display their results.
foreach ($students as $student) {
    $userid = $student->id;
    $fullname = fullname($student);
    
    echo '<tr>';
    echo '<td>' . $fullname . '</td>';
    echo '<td>' . $student->email . '</td>';
    
    // Check if student has any attempts.
    if (isset($userresults[$userid]) && !empty($userresults[$userid])) {
        $attempts = $userresults[$userid];
        $attemptcount = count($attempts);
        
        // Get the gradebook score directly.
        $graderecord = $DB->get_record('grade_grades', array(
            'itemid' => $gradeitem->id ?? 0,
            'userid' => $userid
        ));
        
        if ($graderecord && $graderecord->finalgrade !== null) {
            // Calculate percentage and score from gradebook.
            $gradebookscore = $graderecord->finalgrade;
            $grademax = $gradeitem->grademax ?? 100;
            $percentage = ($gradebookscore / $grademax) * 100;
            $percentagetext = round($percentage, 1) . '%';
            $scoretext = round($gradebookscore, 2) . '/' . round($grademax, 2);
            
            // Format the timestamp.
            $timestamp = userdate($graderecord->timemodified, get_string('strftimedatetime', 'langconfig'));
        } else {
            // No grade recorded yet.
            $percentagetext = '-';
            $scoretext = '-';
            $timestamp = get_string('nodate', 'moodle');
        }
        
        echo '<td>' . $attemptcount . '</td>';
        echo '<td>' . $percentagetext . '</td>';
        echo '<td>' . $scoretext . '</td>';
        echo '<td>' . $timestamp . '</td>';
        echo '<td>';
        
        // Link to detailed review page - opens in new tab.
        $reviewurl = new moodle_url('/mod/hvp/review.php', array('id' => $hvp->id, 'user' => $userid));
        echo '<a href="' . $reviewurl . '" class="btn btn-sm btn-primary" target="_blank">' . 
             get_string('viewdetails', 'local_hvpreport') . '</a>';
        
        echo '</td>';
    } else {
        // No attempts yet - display empty cells.
        echo '<td>0</td>';
        echo '<td>-</td>';
        echo '<td>-</td>';
        echo '<td>' . get_string('noattempts', 'quiz') . '</td>';
        echo '<td>-</td>';
    }
    
    echo '</tr>';
}

echo '</tbody>';
echo '</table>';
echo '</div>';

// Add a back button.
echo '<div class="mt-3">';
$backurl = new moodle_url('/mod/hvp/view.php', array('id' => $id));
echo $OUTPUT->single_button($backurl, get_string('back'), 'get', array('class' => 'btn-secondary'));
echo '</div>';

echo $OUTPUT->footer();
