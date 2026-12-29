-- com_cwmreadingplans's schema as it stood at 5.0.0.
--
-- The second half of the cwm-schema-replay baseline: the oldest release this
-- project still supports upgrading from, and the oldest tag this repository
-- has.
--
-- Copied verbatim from `git show v5.0.0:admin/sql/install.mysql.utf8.sql`,
-- with only this header added. It is committed rather than extracted at run
-- time on purpose: a baseline pulled out of git history when the check runs is
-- not reviewable in a pull request, and this file decides what "every
-- migration passes" means. Changing it changes the claim.
--
-- Do not "fix" anything in here. Its value is being wrong in exactly the ways
-- a 5.0.0 site is wrong -- that is the schema the migrations have to cope
-- with. Every defect the replay finds is a defect a real upgrading site meets.
--
-- Paired with joomla-core.sql, which supplies the core tables the migrations
-- reference and this file does not create. Order matters: core first.
--
-- Raising the floor (dropping 5.0.x upgrade support) means replacing this with
-- the install SQL of the new oldest supported release and moving `from` to
-- match, not editing this one.

-- CWM Reading Plans v5.2.0 Schema

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_plans` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `alias` varchar(50) NOT NULL DEFAULT '' COMMENT 'URL-safe slug (e.g. comp, newtest, bio)',
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT 'Display name or language key',
  `description` text NOT NULL COMMENT 'Plan description (may be language key)',
  `message` text NOT NULL COMMENT 'Introductory message (HTML or language key)',
  `audio` tinyint NOT NULL DEFAULT 0 COMMENT 'Enable audio player (0/1)',
  `audio_version` varchar(20) NOT NULL DEFAULT '' COMMENT 'BibleBrain fileset code',
  `testament` tinyint NOT NULL DEFAULT 0 COMMENT '0=full, 1=NT, 2=OT',
  `duration_type` varchar(20) NOT NULL DEFAULT 'annual' COMMENT 'annual, fixed, or self_paced',
  `total_days` int DEFAULT NULL COMMENT 'Total days for fixed/self_paced (NULL = auto from readings count)',
  `published` tinyint NOT NULL DEFAULT 0,
  `checked_out` int UNSIGNED DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_alias` (`alias`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_plans_details` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` int UNSIGNED NOT NULL DEFAULT 0 COMMENT 'FK to plans.id',
  `ordering` int NOT NULL DEFAULT 0 COMMENT 'Day number within the plan',
  `reading` varchar(255) NOT NULL DEFAULT '' COMMENT 'Human-readable passage (e.g. Genesis 1-3; Psalm 23)',
  `audio` varchar(255) NOT NULL DEFAULT '' COMMENT 'Optional audio URL override',
  `descrip` text NOT NULL DEFAULT ('') COMMENT 'Optional reading description',
  PRIMARY KEY (`id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_plan_ordering` (`plan_id`, `ordering`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_users` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL DEFAULT 0 COMMENT 'FK to #__users.id',
  `plan_id` int UNSIGNED NOT NULL DEFAULT 0 COMMENT 'FK to plans.id',
  `bible_version` varchar(20) NOT NULL DEFAULT '' COMMENT 'Translation code (e.g. kjv)',
  `audio_version` varchar(20) NOT NULL DEFAULT '' COMMENT 'Preferred audio Bible fileset code',
  `email` tinyint NOT NULL DEFAULT 0 COMMENT 'Receive daily reading email (0/1)',
  `unsubscribe_token` varchar(64) DEFAULT NULL COMMENT 'One-click email unsubscribe token',
  `action_token` varchar(64) DEFAULT NULL COMMENT 'Token for email-based reading completion',
  `plan_view` tinyint NOT NULL DEFAULT 0 COMMENT '0=default, 1=list, 2=calendar',
  `start_date` date DEFAULT NULL COMMENT 'Reading plan start date',
  `date_offset` int NOT NULL DEFAULT 0 COMMENT 'Day offset adjustment',
  `streak_current` int NOT NULL DEFAULT 0 COMMENT 'Current consecutive days read',
  `streak_best` int NOT NULL DEFAULT 0 COMMENT 'Best streak ever achieved',
  `streak_last_date` date DEFAULT NULL COMMENT 'Last date a reading was completed',
  `email_hour` tinyint NOT NULL DEFAULT 6 COMMENT 'Preferred email hour (0-23)',
  `timezone` varchar(50) NOT NULL DEFAULT '' COMMENT 'User timezone (e.g. America/Chicago)',
  `accountability_partner_id` int DEFAULT NULL COMMENT 'FK to #__users.id — paired partner',
  `share_progress` tinyint NOT NULL DEFAULT 0 COMMENT 'Share progress with partner (0/1)',
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_id` (`user_id`),
  KEY `idx_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_progress` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT 'FK to #__users.id',
  `plan_id` int UNSIGNED NOT NULL COMMENT 'FK to plans.id',
  `day` int UNSIGNED NOT NULL COMMENT '1-based day number',
  `passage_index` smallint UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-based passage index within the day reading',
  `completed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_plan_day_passage` (`user_id`, `plan_id`, `day`, `passage_index`),
  KEY `idx_user_plan` (`user_id`, `plan_id`),
  KEY `idx_user_plan_day` (`user_id`, `plan_id`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_links` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL DEFAULT '',
  `url` varchar(200) NOT NULL DEFAULT '',
  `category` varchar(100) NOT NULL DEFAULT '',
  `target` tinyint NOT NULL DEFAULT 0 COMMENT '0=same window, 2=new window',
  `published` tinyint NOT NULL DEFAULT 0,
  `checked_out` int UNSIGNED DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_tools` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL DEFAULT '',
  `description` varchar(500) NOT NULL DEFAULT '',
  `url` varchar(200) NOT NULL DEFAULT '',
  `icon` varchar(100) NOT NULL DEFAULT '' COMMENT 'CSS icon class',
  `color` varchar(100) NOT NULL DEFAULT '' COMMENT 'CSS color class',
  `catid` int UNSIGNED NOT NULL DEFAULT 0,
  `published` tinyint NOT NULL DEFAULT 0,
  `checked_out` int UNSIGNED DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_published` (`published`),
  KEY `idx_catid` (`catid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_groups` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL DEFAULT '' COMMENT 'Group display name',
  `description` text NOT NULL COMMENT 'Group description',
  `plan_id` int UNSIGNED NOT NULL DEFAULT 0 COMMENT 'FK to #__cwmreadingplans_plans.id',
  `start_date` date DEFAULT NULL COMMENT 'Group reading plan start date',
  `invite_token` varchar(64) NOT NULL DEFAULT '' COMMENT 'Token for invite link',
  `join_mode` varchar(20) NOT NULL DEFAULT 'open' COMMENT 'open, request, or private',
  `created_by` int NOT NULL DEFAULT 0 COMMENT 'FK to #__users.id (creator)',
  `published` tinyint NOT NULL DEFAULT 1,
  `checked_out` int UNSIGNED DEFAULT NULL,
  `checked_out_time` datetime DEFAULT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_invite_token` (`invite_token`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_published` (`published`),
  KEY `idx_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_group_members` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` int UNSIGNED NOT NULL COMMENT 'FK to #__cwmreadingplans_groups.id',
  `user_id` int NOT NULL COMMENT 'FK to #__users.id',
  `role` varchar(20) NOT NULL DEFAULT 'member' COMMENT 'member or leader',
  `joined_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_group_user` (`group_id`, `user_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__cwmreadingplans_notes` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL COMMENT 'FK to #__users.id',
  `plan_id` int UNSIGNED NOT NULL COMMENT 'FK to plans.id',
  `day` int UNSIGNED NOT NULL COMMENT '1-based day number',
  `note_text` text NOT NULL COMMENT 'User journal/reflection text',
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modified` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_plan_day` (`user_id`, `plan_id`, `day`),
  KEY `idx_user_plan` (`user_id`, `plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- CWM Reading Plans Seed Data (v5.2.0 schema)

INSERT INTO `#__cwmreadingplans_plans` (`id`, `alias`, `title`, `description`, `message`, `audio`, `testament`, `published`, `ordering`) VALUES
(1, 'bio', 'Biographical', 'Follow the lives of key Bible figures from Genesis to Revelation.', '<p>This plan guides you through Scripture by focusing on the people whose stories shaped biblical history.</p>', 0, 0, 1, 1),
(2, 'chron', 'Chronological', 'Read the Bible in the order events occurred.', '<p>Experience Scripture as an unfolding story, with books and passages arranged by historical timeline.</p>', 0, 0, 1, 2),
(3, 'comp', 'Comprehensive', 'Read through the entire Bible in one year.', '<p>A complete journey through every book of the Bible, Old and New Testament, in 365 daily readings.</p>', 1, 0, 1, 3),
(4, 'newtest', 'New Testament', 'Read through the New Testament in one year.', '<p>Focus on the Gospels, Acts, the Epistles, and Revelation with daily readings through the New Testament.</p>', 1, 1, 1, 4),
(5, 'oldtest', 'Old Testament', 'Read through the Old Testament in one year.', '<p>Journey through the Law, the Prophets, the Psalms, and the Writings of the Old Testament.</p>', 1, 2, 1, 5),
(6, 'ontp', 'New Testament & Psalms', 'Read the New Testament and Psalms in one year.', '<p>Combine daily New Testament readings with the Psalms for a year of worship and teaching.</p>', 1, 0, 1, 6),
(7, 'surv', 'Survey', 'A survey of the major themes and books of the Bible.', '<p>Sample key chapters from every major section of Scripture for a broad overview of the Bible''s message.</p>', 0, 0, 1, 7),
(8, 'ttb', 'Thru the Bible', 'Read through the Bible from Genesis to Revelation.', '<p>A straight-through reading from the first verse of Genesis to the last verse of Revelation.</p>', 1, 0, 1, 8);

INSERT INTO `#__cwmreadingplans_links` (`name`, `url`, `category`, `target`, `published`, `ordering`) VALUES
('Blue Letter Bible', 'https://www.blueletterbible.org', 'Bible Study', 2, 1, 1),
('Bible Hub', 'https://biblehub.com', 'Bible Study', 2, 1, 2),
('Bible Project', 'https://bibleproject.com', 'Bible Study', 2, 1, 3),
('Got Questions', 'https://www.gotquestions.org', 'Bible Study', 2, 1, 4),
('Enduring Word Commentary', 'https://enduringword.com', 'Bible Study', 2, 1, 5),
('Bible For Children', 'https://www.bibleforchildren.org', 'Just For Kids', 2, 1, 1),
('Keys for Kids', 'https://www.keysforkids.org', 'Just For Kids', 2, 1, 2),
('Superbook Kids', 'https://www.superbook.cbn.com', 'Just For Kids', 2, 1, 3),
('Bible App for Kids', 'https://bibleappforkids.com', 'Just For Kids', 2, 1, 4);

INSERT INTO `#__cwmreadingplans_tools` (`name`, `description`, `url`, `icon`, `color`, `published`, `ordering`) VALUES
('Bible Dictionary', 'Look up definitions of Bible words and terms.', 'https://www.blueletterbible.org/lexicon/', 'icon-book', 'text-primary', 1, 1),
('Bible Commentary', 'Read commentary and study notes.', 'https://enduringword.com/bible-commentary/', 'icon-file-alt', 'text-info', 1, 2),
('Bible Concordance', 'Search for words and phrases across the entire Bible.', 'https://www.blueletterbible.org/search.cfm', 'icon-search', 'text-success', 1, 3),
('Bible Maps', 'Explore geographic locations mentioned in Scripture.', 'https://www.openbible.info/geo/', 'icon-location', 'text-warning', 1, 4);
