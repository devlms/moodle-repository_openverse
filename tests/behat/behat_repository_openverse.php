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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps for the Openverse repository.
 *
 * @package    repository_openverse
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_repository_openverse extends behat_base {
    /**
     * Point the repository at the fake API on this test site, and let Moodle's HTTP client reach the site itself.
     *
     * @Given /^the Openverse API is faked$/
     */
    public function the_openverse_api_is_faked(): void {
        global $CFG;
        set_config('apiurl', $CFG->wwwroot . '/repository/openverse/tests/fixtures/fake_api.php', 'openverse');
        set_config('curlsecurityblockedhosts', '');
        set_config('curlsecurityallowedport', '');
    }

    /**
     * Check the author and licence in the open file dialog (the file picker and file manager keep hidden copies too).
     *
     * @Then /^the open file dialogue shows author "(?P<author>(?:[^"]|\\")*)" and licence "(?P<licence>(?:[^"]|\\")*)"$/
     * @param string $author
     * @param string $licence the licence's full name as Moodle lists it
     */
    public function the_open_file_dialogue_shows(string $author, string $licence): void {
        $this->ensure_element_exists('.fp-setauthor input, .fp-author input', 'css_element');
        $authors = array_filter($this->find_all('css', '.fp-setauthor input, .fp-author input'), fn($n) => $n->isVisible());
        $licences = array_filter($this->find_all('css', '.fp-setlicense select, .fp-license select'), fn($n) => $n->isVisible());
        if (count($authors) !== 1 || count($licences) !== 1) {
            throw new \Behat\Mink\Exception\ExpectationException('Expected one open file dialogue', $this->getSession());
        }
        $shownauthor = reset($authors)->getValue();
        $select = reset($licences);
        $option = $select->find('xpath', '//option[@value=' . behat_context_helper::escape($select->getValue()) . ']');
        $shownlicence = $option ? trim($option->getText()) : '';
        if ($shownauthor !== $author || $shownlicence !== $licence) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "Shown: author '$shownauthor', licence '$shownlicence'",
                $this->getSession()
            );
        }
    }
}
