=== Candela Parohiei – Orthodox Service Schedule ===
Contributors: candelaparohiei
Donate link: https://candelaparohiei.gumroad.com/
Tags: orthodox, church, liturgical calendar, service schedule, easter
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Orthodox service schedule for parish websites: usual week, fasts and feasts on the new or old calendar, month view, printable list, feast countdown.

== Description ==

**Candela Parohiei – Orthodox Service Schedule** (in Romanian: Program slujbe ortodoxe) shows the services of an Orthodox parish on any WordPress site. The priest fills in the usual week once; the plugin works out the rest by itself, every year:

* **The usual week**: Vespers on Saturday, Matins and the Divine Liturgy on Sunday, the Paraclesis on the first and third Wednesday of the month, catechesis and choir as activities.
* **Fasts and special periods**: Great Lent, Holy Week, Bright Week, the Apostles' Fast, the Dormition Fast and the Nativity Fast. Tick the ones your church keeps; each one either adds services (the Presanctified Liturgy in Lent) or replaces the usual week (Holy Week). The Paschal periods move with Pascha by themselves.
* **Feasts with the Divine Liturgy added automatically** when they fall on a weekday (great feasts only, or great feasts and great saints), plus your church's patron feast.
* **Changes on a date**: an extra service, or a cancelled one.
* **New or old calendar**: Orthodox Pascha on the Julian Paschalion for everyone; the fixed feasts and fasts on the new calendar (Revised Julian: the Nativity on 25 December) or on the old calendar (Julian: the Nativity on 7 January, the Nativity Fast from 28 November to 6 January). Dates are always shown in the civil calendar, with the old style date in brackets if you want it. Computed locally and checked for every year from 1900 to 2099.
* **Fast calendar**: the four fasts, Wednesdays and Fridays, the fast-free weeks and the strict fast days.

= Blocks (and shortcodes for classic themes) =

* **Service schedule**: the next days as cards, a list by day, a month calendar, a printable list for the church notice board, the next service in one line, or a summary of the usual week. Shortcode: `[candela_schedule view="days" days="7"]` (views: `days`, `days-list`, `month`, `list`, `next`, `week`).
* **Feast countdown**: "12 days until the Nativity of the Lord". Count down to the next feast, the next great feast, Pascha or your patron feast. Shortcode: `[candela_countdown target="pascha"]`.
* **Today**: the date, the feast of the day (or the next feast), the fast and the next service. Shortcode: `[candela_today]`.

The earlier shortcodes `[program_slujbe]`, `[program_slujbe_countdown]` and `[program_slujbe_today]` keep working, with the same attributes.

= Private and light =

* No external requests, no tracking, no accounts, no ads. Everything is computed on your server.
* One option in the database (`program_slujbe_ortodoxe_settings`), removed when you delete the plugin.
* No build step: the block editor scripts are plain, readable JavaScript.
* A small credit link under the schedule exists, but it is **off** unless you turn it on.

= Languages =

English, fully internationalized, block editor included. Translations are managed on translate.wordpress.org; Romanian, Greek, Bulgarian, Russian, Serbian (Cyrillic), Ukrainian and Georgian translations have been prepared and will be contributed there. Corrections and new languages are welcome.

= Want a complete parish website? =

This plugin is the schedule part of the Candela parish website template (news, gallery, names for prayer, sacrament bookings, donations). You do not need the template to use the plugin, and the plugin does not depend on it.

= Help with the setup =

Need help setting it up? We can install and configure the schedule for your parish (usual week, fasts, patron feast) so it is ready on day one: https://researchmind.org/site-parohie/?ref=wporg-setup

== Installation ==

1. Install the plugin from the Plugins screen (search for "Candela Parohiei") or upload the zip, then activate it.
2. Open **Candela Parohiei – Orthodox Service Schedule** in the admin menu.
3. Choose the church calendar (new or old), fill in the usual week, tick the fasts and periods your church keeps, set the time of the feast-day Liturgy, and save.
4. Add the **Service schedule**, **Feast countdown** or **Today** block to a page (or use the shortcodes with a classic theme).

== Frequently Asked Questions ==

= Which calendar does it use? =

You choose. The new calendar (Revised Julian) is used by the Romanian, Greek, Bulgarian and Antiochian Churches, among others: Christmas on 25 December. The old calendar (Julian) is used by the Russian, Serbian, Georgian and Jerusalem Churches, among others: Christmas on 25 December old style, which is 7 January in the civil calendar. Pascha and the movable feasts follow the Julian Paschalion on both, as in all Orthodox Churches.

= Does it work for Old Calendar parishes? =

Yes. Choose «Old calendar (Julian)» on the settings page. Every fixed feast and fast moves 13 days later in the civil calendar (Theophany on 19 January, the Dormition on 28 August, the Dormition Fast from 14 to 27 August), your patron feast moves with it, and the Apostles' Fast runs until 11 July. Dates on the website stay civil dates; tick «Also show the old style (Julian) date in brackets» to see both.

= Why is the Apostles' Fast missing in some years? =

It begins on the Monday after the Sunday of All Saints and ends on the eve of Saints Peter and Paul. On the new calendar, when Pascha is late, the fast lasts a single day (2027, 2032) or does not occur at all (for example 2024 and 2040). On the old calendar it always lasts at least eight days.

= Does it show the saint of every day? =

Not yet. It shows the great feasts, the great saints and your patron feast. A synaxarion needs verified texts; another plugin can supply the saint of the day through the `program_slujbe_ortodoxe_saint_of_the_day` filter.

= Does it count the fasting allowances (fish, wine and oil)? =

No. These differ between calendars and are best taken from the printed church calendar. The plugin shows which fast is running, the fast days and the fast-free weeks.

= Who can edit the schedule? =

Editors and administrators. Developers can change the capability with the `program_slujbe_ortodoxe_capability` filter.

= Can I add local saints or diocesan feasts? =

Yes, with the `program_slujbe_ortodoxe_extra_feasts` filter: `key => array( 'MM-DD', 'major', 'Name' )`. The date is the church calendar date; on the old calendar it moves by itself.

= Does it conflict with the Candela parish template plugins? =

No. It uses its own prefix (`program_slujbe_ortodoxe_`), its own block names and its own option, so it can run beside them.

= Can I change the colours? =

Yes. The blocks use CSS custom properties, for example `.pso { --pso-accent: #1d4e89; }` in your theme or in Appearance > Customize > Additional CSS.

== Screenshots ==

1. The next days as cards, with the period of the year (here the Nativity Fast) and the feast-day Liturgy added by itself.
2. The month calendar with feasts, periods and services.
3. The «Today» card and the feast countdown.
4. The admin page: the usual week, feasts, fasts and periods, changes on a date.

== Changelog ==

= 1.1.2 =
* The admin menu item now uses the default position, below the core WordPress items.
* Translation files are no longer bundled; translations come from translate.wordpress.org.

= 1.1.1 =
* Renamed for WordPress.org: Candela Parohiei – Orthodox Service Schedule.
* New shortcodes `[candela_schedule]`, `[candela_countdown]` and `[candela_today]`; the earlier ones keep working.

= 1.1.0 =
* New: old calendar (Julian) option. Pascha stays the same; fixed feasts, the fixed fasts, the strict fast days, the fast-free Christmastide and the patron feast move 13 days later in the civil calendar; the Apostles' Fast is longer and never vanishes.
* New: optional old style (Julian) date in brackets next to the civil date.
* New: complete translations for Greek, Bulgarian, Russian, Serbian (Cyrillic), Ukrainian and Georgian, including the block editor.
* Tests: a table of dates checked on both calendars (1900 and 2026 to 2035), the Julian conversion for every day from 1900 to 2099.

= 1.0.0 =
* First release: usual week, fasts and periods from the Paschalion, feast-day Liturgy, patron feast, changes on a date; blocks and shortcodes for the schedule (six views), the feast countdown and the «Today» card; Romanian translation.

== Upgrade Notice ==

= 1.1.2 =
Review fixes: default admin menu position, translations from translate.wordpress.org.

= 1.1.1 =
New name: Candela Parohiei – Orthodox Service Schedule. Your settings and the earlier shortcodes stay as they are.

= 1.1.0 =
Old calendar support and six new languages. Existing sites stay on the new calendar.

= 1.0.0 =
First release.
