-- ============================================================
--  SoftBiz — V5 Migration (Neon-Purple Theme)
--  Switches the default theme palette from dark-engineering
--  green to futuristic neon-purple.
--
--  Existing custom palettes are PRESERVED — this only flips
--  values that still match the original engineering defaults,
--  so an admin who has already customized their theme keeps
--  their customization.
--
--  HOW TO IMPORT:
--    mysql -u root -p softbiz < database/upgrade_v5.sql
-- ============================================================
USE softbiz;

-- ---------- Backgrounds & panels ----------
UPDATE settings SET svalue = '#070014' WHERE skey = 'theme_bg'    AND svalue IN ('#0b0e0d','#0b0e10');
UPDATE settings SET svalue = '#0b001f' WHERE skey = 'theme_panel' AND svalue IN ('#13181a','#12181a');

-- ---------- Brand colors ----------
UPDATE settings SET svalue = '#ff4fd8' WHERE skey = 'theme_primary'   AND svalue = '#c6f24e';
UPDATE settings SET svalue = '#8b5cf6' WHERE skey = 'theme_secondary' AND svalue = '#7ad4ff';
UPDATE settings SET svalue = '#a855f7' WHERE skey = 'theme_accent'    AND svalue = '#ff7a59';

-- ---------- Text palette ----------
UPDATE settings SET svalue = '#ffffff' WHERE skey = 'theme_ink'           AND svalue = '#e9efe5';
UPDATE settings SET svalue = '#ffffff' WHERE skey = 'theme_heading_color' AND svalue = '#e9efe5';
UPDATE settings SET svalue = '#b7b3c9' WHERE skey = 'theme_body_color'    AND svalue = '#e9efe5';
UPDATE settings SET svalue = '#7a728f' WHERE skey = 'theme_muted_color'   AND svalue = '#7a8480';
UPDATE settings SET svalue = '#ff4fd8' WHERE skey = 'theme_link_color'    AND svalue = '#c6f24e';

-- Make sure the keys exist (in case someone upgrades very old install)
INSERT IGNORE INTO settings (skey, svalue) VALUES
  ('theme_primary',        '#ff4fd8'),
  ('theme_secondary',      '#8b5cf6'),
  ('theme_accent',         '#a855f7'),
  ('theme_bg',             '#070014'),
  ('theme_panel',          '#0b001f'),
  ('theme_ink',            '#ffffff'),
  ('theme_heading_color',  '#ffffff'),
  ('theme_body_color',     '#b7b3c9'),
  ('theme_muted_color',    '#7a728f'),
  ('theme_link_color',     '#ff4fd8');

-- ============================================================
--  Done.  Hard-refresh the browser (Ctrl+Shift+R) to see the
--  new neon-purple theme. To tweak it further, log into
--  Admin → Configuration → Theme & Fonts.
-- ============================================================
