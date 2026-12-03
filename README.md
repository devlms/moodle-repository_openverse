# Openverse images (repository_openverse)

Search openly licensed images from Moodle's file picker and copy them in with their licence and creator.

[Openverse](https://openverse.org) indexes more than 900 million Creative Commons and public-domain images from 52 sources, among them Flickr, iNaturalist, Wikimedia Commons and Europeana (its stats endpoint, December 2026). Moodle's own Wikimedia repository covers one of those sources; this one searches all of them.

This plugin uses Openverse but is not endorsed or certified by Openverse.

## What it does

- **Openverse** appears in the file picker wherever images are accepted: pages, labels, forum posts, course images, private files.
- Search with words, and pick what the licence must allow: any open licence, commercial use, changes, or both. The site sets which choice the form starts with.
- When you pick an image, the file picker fills in the **author** (the creator) and the **licence**. Moodle stores them with the file, and the file's source is the image's page on openverse.org.
- Moodle ships Creative Commons 4.0 licences only. A CC 4.0 image gets the matching Moodle licence; CC0 and public-domain images get "Public domain". For older versions (many results are CC BY 2.0, as were all the Flickr photos in our test searches) the licence is left as "Licence not specified" and the exact licence goes in the author field, for example "NASA Goddard Photo and Video (CC BY 2.0)", so it is never mislabelled as 4.0.
- Images are copied into Moodle, never linked: a link would lose the credit.
- Sensitive results are always off.

The credit is recorded with the file. Showing it to learners next to the image is still up to the author of the page. Openverse does not check licences itself, so check an image's page before you rely on it.

## Settings

Site administration > Plugins > Repositories > Openverse:

- **Licence filter**: the choice the search form starts with.
- **Client ID / Client secret** (optional): without them the site searches anonymously, limited to 1,000 requests a day and 100 a minute for the whole site. A registered Openverse application gets a higher limit. When the limit is hit, the search form comes back with a message instead of an error.

The repository is turned on when the plugin is installed, like Moodle's Wikimedia repository.

## Privacy

The words people search for go to the Openverse API, and their browser loads thumbnails from Openverse. Nothing is stored about anyone.

## Tests

PHPUnit (21) mocks the API: licence mapping, file names, the licence filter, rate limits, registered-client tokens, and that a picked file is fetched only from the address Openverse gives for its id. Behat (3) runs the real file picker against a fake API on the test site: search, pick, save, and check the author and licence on the saved file.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
