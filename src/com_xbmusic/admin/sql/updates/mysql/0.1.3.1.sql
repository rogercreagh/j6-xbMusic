#adding column azuracast track id in xbmusic_tracks
SET FOREIGN_KEY_CHECKS=0; -- to disable them

ALTER TABLE `#__xbmusic_tracks` ADD `station_id` INT(10) NOT NULL DEFAULT '0' COMMENT 'ID from azstations table' AFTER `alias`;

SET FOREIGN_KEY_CHECKS=1; -- to re-enable them
