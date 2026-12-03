Changelog
=========

2.0.0 (Unreleased)
------------------
- Enh: Compatibility with HumHub 1.20 (content card for the settings, Tabler icons in the icon picker; icons chosen before keep displaying and are saved under their Tabler name on the next save); HumHub 1.19 is no longer supported (use the 1.x versions)
- Chg: The label and icon of the "My spaces" menu are set through the new options of the HumHub space menu (humhub/humhub#8831) instead of replacing it with the module's own widget

1.2.1 (December 1, 2026)
------------------------
- Fix: The reset of the settings could be triggered by a link (now requires a POST request)
- Fix: The custom name of the "My spaces" menu entry was not escaped
- Fix: Reviewed French, German, Spanish, Portuguese, Brazilian Portuguese, Italian and Dutch translations (wrong meanings, HumHub terminology, consistent wording and form of address); Traditional Chinese is now actually in Traditional Chinese and Norwegian Nynorsk in Nynorsk (they were copies of Simplified Chinese and Bokmål)

1.2.0 (July 16, 2026)
------------------
- Fix: Compatibility with HumHub 1.19

1.1.3 (January 20, 2025)
--------------------
- Fix #13: Space Chooser in Enterprise Theme

1.1.2 (November 7, 2025)
--------------------
- Fix: "My Spaces" widget for Icon and Name, and remove the Sort Order field (as it's a separated widget, it's not part of the menu)

1.1.1 (September 7, 2025)
--------------------
- Enh: Add "My Spaces" widget

1.1.0 (September 3, 2025)
--------------------
- Enh: Migration to Bootstrap 5 for HumHub 1.18
- Enh: Use new `ControllerHelper::isActivePath` & `$module?->isEnabled`

1.0.1 (February 12, 2025)
--------------------
- Enh: Add Jitsi Meet module
- Enh: Better UI of the configuration page
- Enh: Add GitHub HumHub PHP workflows (tests & CS fixer)

1.0 (April 12, 2024)
--------------------
- Enh: Initial release
