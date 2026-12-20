# Copy 2024_lv_sound forms into 2025_sound (merge of the 2024 and 2025 sound surveys).
#
# Question mapping (verified by diffing in2/2024_lv_sound.xml against out/2025_sound/2025_sound.xml):
#   quest0_* .. quest194*  -> same key (questions 1-194 are identical: text, type, scale, answers)
#   quest195* .. quest198* -> +24 (quest219* .. quest222*); 2025 inserted 24 new questions
#                             (195-207 AI attitudes, 208-218 PTSD screening) before the final block
#   2025 questions 195-218 have no 2024 equivalent -> stay empty for copied forms
#
# Scope: ALL non-admin forms of 2024_lv_sound, including ones filled after the
#        2025-04 publication cut-off. Admin forms (id_worker = 585858) are not copied.
#
# Safe to re-run: forms already copied (recorded in frm_form_moves) are skipped.
# Same mechanics as merge_forms.sql (id_worker_old as a temporary link, frm_form_moves as the log).

SET @from_file = (SELECT id_file FROM rsrch_files WHERE name = '2024_lv_sound');
SET @to_file   = (SELECT id_file FROM rsrch_files WHERE name = '2025_sound');
SELECT @from_file, @to_file;  # both must be non-NULL before continuing


# ---------------------------------------------------------------------------
# 0. Pre-flight checks (read-only)
# ---------------------------------------------------------------------------

# 0a. Forms that will be copied / already copied
SELECT sum(NOT already) AS to_copy, sum(already) AS already_copied
FROM (SELECT f.id_form,
             EXISTS (SELECT 1
                     FROM frm_form_moves m
                              INNER JOIN frm_forms c ON c.id_form = m.copy_id_form
                     WHERE m.orig_id_form = f.id_form
                       AND c.id_file = @to_file) AS already
      FROM frm_forms f
      WHERE f.id_file = @from_file
        AND f.id_worker != 585858) x;

# 0b. Source keys outside the expected range (expected: no rows)
SELECT `key`, count(*)
FROM frm_questions
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @from_file AND id_worker != 585858)
  AND NOT (`key` REGEXP '^quest[0-9]+(_|$)'
      AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS UNSIGNED) BETWEEN 0 AND 198)
GROUP BY `key`;

# 0c. Respondents present in both surveys (possible duplicates after the merge; for the researcher)
SELECT f24.id_worker, group_concat(DISTINCT f24.id_form) AS forms_2024, group_concat(DISTINCT f25.id_form) AS forms_2025
FROM frm_forms f24
         INNER JOIN frm_forms f25 ON f25.id_worker = f24.id_worker AND f25.id_file = @to_file
WHERE f24.id_file = @from_file
  AND f24.id_worker != 585858
  AND NOT EXISTS (SELECT 1 FROM frm_form_moves m WHERE m.copy_id_form = f25.id_form)
GROUP BY f24.id_worker;


# ---------------------------------------------------------------------------
# 1. Copy
# ---------------------------------------------------------------------------
START TRANSACTION;

# 1a. Duplicate forms into the 2025 file; keep the source id_form in id_worker_old temporarily
INSERT INTO frm_forms(id_worker, id_worker_old, id_device, internal_id, id_file, `real`, inputter, address, phone, photo, status, priority)
SELECT id_worker,
       id_form  AS id_worker_old,
       id_device,
       internal_id,
       @to_file AS id_file,
       `real`,
       inputter,
       address,
       phone,
       photo,
       status,
       priority
FROM frm_forms f
WHERE f.id_file = @from_file
  AND f.id_worker != 585858
  AND NOT EXISTS (SELECT 1
                  FROM frm_form_moves m
                           INNER JOIN frm_forms c ON c.id_form = m.copy_id_form
                  WHERE m.orig_id_form = f.id_form
                    AND c.id_file = @to_file);

# 1b. Duplicate answers, renumbering quest195-198 -> quest219-222 on the fly
INSERT INTO frm_questions (id_form, `key`, value, time)
SELECT c.id_form,
       CASE
           WHEN q.`key` REGEXP '^quest[0-9]+(_|$)'
               AND cast(replace(substring_index(q.`key`, '_', 1), 'quest', '') AS UNSIGNED) BETWEEN 195 AND 198
               THEN concat('quest',
                           cast(replace(substring_index(q.`key`, '_', 1), 'quest', '') AS UNSIGNED) + 24,
                           substring(q.`key`, length(substring_index(q.`key`, '_', 1)) + 1))
           ELSE q.`key`
           END AS `key`,
       q.value,
       q.time
FROM frm_questions q
         INNER JOIN frm_forms c ON c.id_worker_old = q.id_form
WHERE c.id_file = @to_file;

# 1c. Log the mapping
INSERT INTO frm_form_moves(orig_id_form, copy_id_form)
SELECT id_worker_old, id_form
FROM frm_forms
WHERE id_file = @to_file
  AND id_worker_old IS NOT NULL;

# 1d. Verify before committing: every copied form has the same number of answers as its source
#     (expected: no rows)
SELECT *
FROM (SELECT m.orig_id_form,
             m.copy_id_form,
             (SELECT count(*) FROM frm_questions WHERE id_form = m.orig_id_form) AS src_answers,
             (SELECT count(*) FROM frm_questions WHERE id_form = m.copy_id_form) AS copy_answers
      FROM frm_forms c
               INNER JOIN frm_form_moves m ON m.copy_id_form = c.id_form
      WHERE c.id_file = @to_file
        AND c.id_worker_old IS NOT NULL) x
WHERE src_answers != copy_answers;

# 1e. Spot check of the renumbering (expected: quest219-222 present, quest195-198 absent in copies)
SELECT `key`, count(*)
FROM frm_questions
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS UNSIGNED) >= 195
GROUP BY `key`
ORDER BY `key`;

# 1f. Cleanup temporary link
UPDATE frm_forms
SET id_worker_old = NULL
WHERE id_file = @to_file
  AND id_worker_old IS NOT NULL;

COMMIT;
# If anything above looked wrong, run ROLLBACK instead of COMMIT
# (frm tables on MyISAM ignore transactions -> use the rollback section below).

# Then recalc the bulletin:
#   https://questionary.iris-psy.org.ua/bulletin.php?ind_type=all&bulletin_id=2025_sound&recalc=1


# ---------------------------------------------------------------------------
# Rollback (removes ONLY the copies made by this script; 2025 originals are untouched)
# ---------------------------------------------------------------------------
# DELETE q
# FROM frm_questions q
#          INNER JOIN frm_form_moves m ON m.copy_id_form = q.id_form
#          INNER JOIN frm_forms c ON c.id_form = m.copy_id_form AND c.id_file = @to_file
#          INNER JOIN frm_forms o ON o.id_form = m.orig_id_form AND o.id_file = @from_file;
# DELETE c
# FROM frm_forms c
#          INNER JOIN frm_form_moves m ON m.copy_id_form = c.id_form
#          INNER JOIN frm_forms o ON o.id_form = m.orig_id_form AND o.id_file = @from_file
# WHERE c.id_file = @to_file;
# DELETE m
# FROM frm_form_moves m
#          INNER JOIN frm_forms o ON o.id_form = m.orig_id_form AND o.id_file = @from_file
# WHERE NOT EXISTS (SELECT 1 FROM frm_forms c WHERE c.id_form = m.copy_id_form);
