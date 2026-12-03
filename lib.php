<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Openverse repository: search openly licensed images and copy them into Moodle with their licence and creator.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/repository/lib.php');

use core\di;
use core\http_client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;
use repository_openverse\local\client;
use repository_openverse\local\item;

/**
 * Openverse repository.
 *
 * @package    repository_openverse
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class repository_openverse extends repository {
    /** @var string[] Licence filter choices: form value => language string. */
    public const LICENCE_FILTERS = [
        '' => 'licence_all',
        'commercial' => 'licence_commercial',
        'modification' => 'licence_modification',
        'commercial,modification' => 'licence_both',
    ];

    /** @var string The words being searched for. */
    protected $keyword = '';

    /**
     * Settings for the repository type.
     *
     * @return string[]
     */
    public static function get_type_option_names() {
        return ['clientid', 'clientsecret', 'licencefilter', 'pluginname'];
    }

    /**
     * The settings form: optional client credentials and the default licence filter.
     *
     * @param moodleform $mform
     * @param string $classname
     */
    public static function type_config_form($mform, $classname = 'repository') {
        parent::type_config_form($mform, $classname);
        $mform->addElement('text', 'clientid', get_string('clientid', 'repository_openverse'), ['size' => 40]);
        $mform->setType('clientid', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('clientid', 'clientid', 'repository_openverse');
        $mform->addElement('passwordunmask', 'clientsecret', get_string('clientsecret', 'repository_openverse'));
        $mform->setType('clientsecret', PARAM_RAW_TRIMMED);
        $mform->addElement(
            'select',
            'licencefilter',
            get_string('licencefilter', 'repository_openverse'),
            self::licence_choices()
        );
        $mform->addHelpButton('licencefilter', 'licencefilter', 'repository_openverse');
    }

    /**
     * The search form is the login form: there is no account to sign in to.
     *
     * @return bool whether there are words to search for
     */
    public function check_login() {
        global $SESSION;
        $this->keyword = optional_param('openverse_keyword', '', PARAM_RAW_TRIMMED);
        if ($this->keyword === '') {
            $this->keyword = optional_param('s', '', PARAM_RAW_TRIMMED);
        }
        $key = 'openverse_' . $this->id;
        if ($this->keyword !== '') {
            $SESSION->{$key} = ['keyword' => $this->keyword, 'licence' => $this->licence_filter()];
        } else if (optional_param('page', '', PARAM_RAW) && isset($SESSION->{$key})) {
            // Another page of the last search.
            $this->keyword = $SESSION->{$key}['keyword'];
            $_POST['openverse_licence'] = $SESSION->{$key}['licence'];
        }
        return $this->keyword !== '';
    }

    /**
     * The search form: words, the licence filter (site default first, since the picker selects the first option),
     * and the notice Openverse asks for.
     *
     * @return array|void
     */
    public function print_login() {
        $default = $this->site_licence_filter();
        $options = [];
        foreach (self::licence_choices() as $value => $label) {
            $option = (object) ['value' => $value, 'label' => $label];
            if ($value === $default) {
                array_unshift($options, $option);
            } else {
                $options[] = $option;
            }
        }
        $fields = [
            (object) ['type' => 'text', 'id' => 'openverse_keyword', 'name' => 'openverse_keyword',
                'label' => get_string('keyword', 'repository_openverse'), 'value' => ''],
            (object) ['type' => 'select', 'id' => 'openverse_licence', 'name' => 'openverse_licence',
                'label' => get_string('licence', 'repository_openverse'), 'options' => $options],
        ];
        if (!empty($this->options['ajax'])) {
            return [
                'login' => $fields,
                'nologin' => true,
                'norefresh' => true,
                'nosearch' => true,
                'allowcaching' => false,
                'message' => get_string('notendorsed', 'repository_openverse'),
            ];
        }
        echo html_writer::tag('p', get_string('notendorsed', 'repository_openverse'));
        echo html_writer::label(get_string('keyword', 'repository_openverse'), 'openverse_keyword');
        echo html_writer::empty_tag('input', ['type' => 'text', 'id' => 'openverse_keyword', 'name' => 'openverse_keyword']);
        echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('search')]);
    }

    /**
     * Back to the search form.
     *
     * @return array|void
     */
    public function logout() {
        return $this->print_login();
    }

    /**
     * One page of results for the words from the search form.
     *
     * @param string $path unused
     * @param int|string $page
     * @return array
     */
    public function get_listing($path = '', $page = '') {
        return $this->search($this->keyword, (int) $page);
    }

    /**
     * Search Openverse and list the images that can be copied into Moodle.
     *
     * @param string $searchtext
     * @param int $page
     * @return array
     */
    public function search($searchtext, $page = 0) {
        $page = max(1, (int) $page);
        try {
            $data = (new client())->search((string) $searchtext, $page, $this->licence_filter());
        } catch (repository_exception $e) {
            if (empty($this->options['ajax'])) {
                throw $e;
            }
            // Back to the search form with the reason, so people can wait and search again.
            return ['message' => $e->getMessage()] + $this->print_login();
        }
        $list = [];
        foreach ($data['results'] ?? [] as $result) {
            $entry = item::from_result($result);
            if ($entry !== null) {
                $list[] = $entry;
            }
        }
        return [
            'list' => $list,
            'page' => $page,
            'pages' => (int) ($data['page_count'] ?? 0),
            'nologin' => true,
            'norefresh' => true,
            'nosearch' => true,
            'message' => get_string('notendorsed', 'repository_openverse'),
        ];
    }

    /**
     * Download a picked image. The source is an Openverse id; the address comes from Openverse, not from the request.
     *
     * @param string $source the image id
     * @param string $filename
     * @return array path and url
     */
    public function get_file($source, $filename = '') {
        global $CFG;

        $image = (new client())->image((string) $source);
        $url = (string) ($image['url'] ?? '');
        if (!preg_match('~^https?://~i', $url)) {
            throw new repository_exception('invalidid', 'repository_openverse');
        }

        $path = $this->prepare_file($filename);
        try {
            $response = di::get(http_client::class)->get($url, [
                RequestOptions::SINK => $path,
                RequestOptions::TIMEOUT => $CFG->repositorygetfiletimeout,
                RequestOptions::HTTP_ERRORS => false,
            ]);
            $status = $response->getStatusCode();
        } catch (GuzzleException $e) {
            $status = 0;
        }
        if ($status !== 200) {
            if (file_exists($path)) {
                unlink($path);
            }
            throw new moodle_exception('cannotdownload', 'repository');
        }
        return ['path' => $path, 'url' => $url];
    }

    /**
     * What Moodle records as the file's source: the image's page on openverse.org, with its credit and licence.
     *
     * @param string $source the image id
     * @return string
     */
    public function get_file_source_info($source) {
        return 'https://openverse.org/image/' . $source;
    }

    /**
     * Copies only: a link would not keep the licence and creator.
     *
     * @return int
     */
    public function supported_returntypes() {
        return FILE_INTERNAL;
    }

    /**
     * Images only.
     *
     * @return array
     */
    public function supported_filetypes() {
        return ['web_image'];
    }

    /**
     * Search results are public images.
     *
     * @return bool
     */
    public function contains_private_data() {
        return false;
    }

    /**
     * Not part of the file picker's search across repositories, to save the shared request limit.
     *
     * @return bool
     */
    public function global_search() {
        return false;
    }

    /**
     * The licence filter for this request: the person's choice if it is one we offer, else the site default.
     *
     * @return string
     */
    private function licence_filter(): string {
        $choice = optional_param('openverse_licence', null, PARAM_RAW);
        if ($choice !== null && array_key_exists($choice, self::LICENCE_FILTERS)) {
            return $choice;
        }
        return $this->site_licence_filter();
    }

    /**
     * The site's default licence filter.
     *
     * @return string
     */
    private function site_licence_filter(): string {
        $value = (string) get_config('openverse', 'licencefilter');
        return array_key_exists($value, self::LICENCE_FILTERS) ? $value : '';
    }

    /**
     * Licence filter choices with their labels.
     *
     * @return array
     */
    private static function licence_choices(): array {
        $choices = [];
        foreach (self::LICENCE_FILTERS as $value => $string) {
            $choices[$value] = get_string($string, 'repository_openverse');
        }
        return $choices;
    }
}
