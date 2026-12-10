-- 5.8.2: the Chronological and Biographical stock plans' readings back on their days.
--
-- Their days were misread when the plans were converted from LivingWord 3.x, for each
-- reading whose 3.x description held an apostrophe. A day's reading is picked by its
-- position in day order, so both plans started with the readings left at day 0.
--
-- Each statement matches the plan, the reading's text and its wrong day exactly, so a
-- reading an admin has edited or moved stays as it is. Data only, no DDL.

UPDATE `#__livingword_plans_details` SET `ordering` = 25 WHERE `ordering` = 0 AND `reading` = 'Exodus 1:1-2:10' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'bio');
UPDATE `#__livingword_plans_details` SET `ordering` = 7 WHERE `ordering` = 9 AND `reading` = 'Deuteronomy 5-8,28-31,34' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 42 WHERE `ordering` = 0 AND `reading` = 'John 13-17' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 46 WHERE `ordering` = 0 AND `reading` = 'Galatians 3-6' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 48 WHERE `ordering` = 0 AND `reading` = '1 Thessalonians 2,4; 2 Thessalonians 3' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 49 WHERE `ordering` = 0 AND `reading` = '1 Corinthians 1-2,13' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 50 WHERE `ordering` = 0 AND `reading` = '2 Corinthians 4-5,8-9' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 51 WHERE `ordering` = 0 AND `reading` = 'Romans 5-8,12' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 52 WHERE `ordering` = 0 AND `reading` = 'Philemon 1; Ephesians 4-6' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 53 WHERE `ordering` = 0 AND `reading` = 'Colossians 1,3; Philippians 2,4' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 54 WHERE `ordering` = 0 AND `reading` = '1 Peter 1,4-5' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 55 WHERE `ordering` = 0 AND `reading` = '1 Timothy 1-3; Titus 2' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 56 WHERE `ordering` = 0 AND `reading` = 'Jude 1; 2 Peter 1' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 57 WHERE `ordering` = 0 AND `reading` = '2 Timothy 3-4' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 59 WHERE `ordering` = 0 AND `reading` = '1 John 1-3' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 60 WHERE `ordering` = 0 AND `reading` = '2 John 1; 3 John 1' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
UPDATE `#__livingword_plans_details` SET `ordering` = 61 WHERE `ordering` = 0 AND `reading` = 'Revelation 1-4,19-22' AND `plan_id` = (SELECT `id` FROM `#__livingword_plans` WHERE `alias` = 'chron');
