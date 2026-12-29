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
 * Graz University of Technology specific subplugin for Open Educational Resources Plugin.
 *
 * @package    oercourseinfo_tugraz
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2023 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace oercourseinfo_tugraz;

use coursesync_lectures\course_syncer;
use coursesync_lectures\module;
use local_coursesync\currentcourse;
use local_oer\metadata\courseinfo;
use local_oer\testcourse;
use local_tugrazonlinewebservice\gatewayapi_trait;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../../tests/helper/testcourse.php');
require_once(__DIR__ . '/../../../tests/helper/fromform.php');
require_once(__DIR__ . '/../../../../tugrazonlinewebservice/tests/helper/gatewayapi_trait.php');

/**
 * Class info_test
 *
 * @covers \oercourseinfo_tugraz\info
 */
final class info_test extends \advanced_testcase {
    use gatewayapi_trait;

    /**
     * The testcourse created in setup.
     *
     * @var array
     */
    private $course = null;

    /**
     * Set up a testing environment.
     *
     * Since this plugin loads data from TUGRAZonline to add to the OER metadata, it has some dependencies to other Moodle plugins
     * used at Graz University of Technology. The test environment is set up to use classes and methods from these additional
     * plugins. These plugins are not shared, so Travis does not have access to them and the tests will fail on Github. Moodle
     * cannot be installed in the Travis test environment because of the dependencies of this plugin.
     *
     * @return void
     * @throws \dml_exception
     */
    public function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        // Set up local_coursesync, coursesync_lectures and local_tugrazonlinewebservice to have useful metadata.
        set_config('current_semester', 'w', 'coursesync_lectures');
        set_config('current_year', 2023, 'coursesync_lectures');
        set_config('metadataaggregator', 'tugraz', 'local_oer');
        // Create mapping for course.
        $syncer = new course_syncer();
        // This uses the testfile courses_2023_w_0.json, with a link to teachers_132456_0.json and organisation_123_0.json.
        $syncer->sync_courses(2023, 'w');
        // This test will use already defined testdata from local_tugrazonlinewebservice.
        // If the test fails please check if someone edited the testdata.
        // This should not happen, as other plugins need those testfiles too.
        $helper = new testcourse();
        $course = $helper->generate_testcourse($this->getDataGenerator());
        $module = new module($course->id, 'lectures');
        $module->create_mapping('MAT123');
        $module->store_default_settings();
        $fromform = new \stdClass();
        $fromform->submodule = $module->get_submodule_type();
        $fromform->syncenabled = 1;
        currentcourse::set_course_type($course->id, $fromform);
        $this->course = $course;

        $this->getDataGenerator()->create_user([
            'username' => 'lect111',
            'firstname' => 'Test',
            'lastname' => 'Teacher',
        ]);
        $issuer = $this->set_oauth2_service();
        $this->set_access_token($issuer->get('id'));
    }

    /**
     * Test load_data method.
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_load_data(): void {
        $this->resetAfterTest();
        $info = new info();
        $result = [];
        $info->load_data($this->course->id, $result);
        $this->assertCount(1, $result);
        $courseinfo = reset($result);
        $this->assertEquals('132456', $courseinfo->external_courseid);
        $this->assertEquals('-1', $courseinfo->external_sourceid);
        $this->assertEquals('MAT123', $courseinfo->coursecode);
        $this->assertEquals('Testcase for phpunit loader', $courseinfo->coursename);
        $this->assertEquals('Seminar (SE)', $courseinfo->structure);
        $this->assertEquals('Load this data into unit test', $courseinfo->description);
        $this->assertEquals('Load data  and verify it', $courseinfo->objectives);
        $this->assertEquals('de', $courseinfo->language);
        $this->assertEquals('Test Teacher', $courseinfo->lecturer);
        $this->assertEquals('tugraz', $courseinfo->subplugin);
        $this->assertSame('', $courseinfo->organisation, 'The organisation is not part of the test data.');
    }

    /**
     * Test add_metadata_fields method.
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_add_metadata_fields(): void {
        $this->resetAfterTest();

        $result = info::add_metadata_fields($this->course->id);
        $this->assertCount(2, $result);
        $this->assertEquals('WS', $result['semester']);
        $this->assertEquals(2023, $result['year']);

        $helper = new testcourse();
        $helper->sync_course_info($this->course->id);

        $result = info::add_metadata_fields($this->course->id);
        $this->assertCount(2, $result);
        $this->assertEquals('WS', $result['semester']);
        $this->assertEquals(2023, $result['year']);
    }

    /**
     * Test that the name of the organisation is added.
     *
     * @return void
     */
    public function test_load_data_organisation(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->set_field('coursesync_lectures_courses', 'orgunitid', 100, ['courseid' => 132456]);
        $result = [];
        (new info())->load_data($this->course->id, $result);
        $this->assertSame('Institut für alles', $result['MAT123']->organisation);
    }

    /**
     * Test that lecturers without a Moodle account are skipped.
     *
     * @return void
     */
    public function test_load_data_unknown_lecturer(): void {
        global $DB;
        $this->resetAfterTest();
        delete_user($DB->get_record('user', ['username' => 'lect111'], '*', MUST_EXIST));
        $result = [];
        (new info())->load_data($this->course->id, $result);
        $this->assertSame('', $result['MAT123']->lecturer);
    }

    /**
     * Test a course without a mapping, already existing metadata must not be changed.
     *
     * @return void
     */
    public function test_course_without_mapping(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $result = ['existing' => new \stdClass()];
        (new info())->load_data($course->id, $result);
        $this->assertSame(['existing'], array_keys($result));

        // The global setting is used for the semester.
        $this->assertEquals(['semester' => 'WS', 'year' => 2023], info::add_metadata_fields($course->id));
    }

    /**
     * Additional mappings of the course and the expected semester.
     *
     * The course already has a mapping for the winter semester 2023.
     *
     * @return array
     */
    public static function mapping_provider(): array {
        return [
            'Older mapping' => [false, [['s', 2022]], 'WS', 2023],
            'Same year, winter semester is newer' => [false, [['s', 2023]], 'WS', 2023],
            'First mapping is ignored' => [true, [['s', 2022]], 'SS', 2022],
            'Newest mapping is in the middle' => [true, [['w', 2021], ['s', 2023], ['s', 2022]], 'SS', 2023],
            'All mappings are ignored' => [true, [], 'WS', 2023],
        ];
    }

    /**
     * Test that semester and year are from the newest mapping that is not ignored.
     *
     * @dataProvider mapping_provider
     * @param bool $ignorefirst Ignore the mapping created in setup
     * @param array $mappings Additional mappings
     * @param string $semester Expected semester
     * @param int $year Expected year
     * @return void
     */
    public function test_add_metadata_fields_multiple_mappings(
        bool $ignorefirst,
        array $mappings,
        string $semester,
        int $year
    ): void {
        global $DB;
        $this->resetAfterTest();
        (new testcourse())->sync_course_info($this->course->id);
        if ($ignorefirst) {
            $DB->set_field('local_oer_courseinfo', 'ignored', 1, ['courseid' => $this->course->id, 'coursecode' => 'MAT123']);
        }
        foreach ($mappings as $key => [$semestertime, $courseyear]) {
            $code = 'OER10' . $key;
            $DB->insert_record('coursesync_lectures_courses', [
                'courseid' => 900 + $key,
                'coursecode' => $code,
                'title' => $code,
                'semester' => $semestertime,
                'year' => $courseyear,
            ]);
            $DB->insert_record('coursesync_lectures_mapping', [
                'courseid' => $this->course->id,
                'identifier' => $code,
                'semesters' => 4,
                'semestertime' => $semestertime,
            ]);
            $courseinfo = courseinfo::get_default_metadata_object($this->course->id);
            $courseinfo->coursecode = $code;
            $courseinfo->coursename = $code;
            $DB->insert_record('local_oer_courseinfo', $courseinfo);
        }
        $this->assertEquals(
            ['semester' => $semester, 'year' => $year],
            info::add_metadata_fields($this->course->id)
        );
    }
}
