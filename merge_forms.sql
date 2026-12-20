# From To files
SET @from_file = (SELECT id_file
                  FROM rsrch_files
                  WHERE name = '2026_vstup_sp');
SET @to_file = (SELECT id_file
                FROM rsrch_files
                WHERE name = '2026_usfu_sp');
SELECT @from_file, @to_file;

# Duplicate forms with a new file
# Save old id_form in id_worker_old temporarily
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
FROM frm_forms
WHERE id_file = @from_file;

# Duplicate answers with new forms
INSERT INTO frm_questions (id_form, `key`, value, time)
SELECT f.id_form, `key`, value, time
FROM frm_questions q
         INNER JOIN frm_forms f ON (f.id_worker_old = q.id_form)
WHERE id_file = @to_file;

# Save the mapping
INSERT INTO frm_form_moves(orig_id_form, copy_id_form)
SELECT id_worker_old, id_form
FROM frm_forms
WHERE id_file = @to_file
  AND id_worker_old IS NOT NULL;



# Fix the data format

# All keys ordered
SELECT DISTINCT `key`
FROM frm_questions
WHERE id_form IN (SELECT id_form
                  FROM frm_forms
                  WHERE id_file = @to_file
                    AND id_worker_old IS NOT NULL)
ORDER BY cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL), `key`;

# Delete admin records
DELETE
FROM frm_questions
WHERE id_form IN (SELECT id_form
                  FROM frm_forms
                  WHERE id_file = @to_file
                    AND id_worker = 585858
                    AND id_worker_old IS NOT NULL);


# 1. Remove deleted questions (16 items)
# These IDs exist in the source but have no corresponding text in the destination.
DELETE FROM frm_questions
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) IN (
                                                                                18, 33, 57, 63, 87, 104, 143, 146, 188, 242, 243, 247, 276, 286, 288, 310
    );

# 2. Shift Range 19-32 by -1 (becomes 18-31)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 1), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 19 AND 32;

# 3. Shift Range 34-56 by -2 (becomes 32-54)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 2), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 34 AND 56;

# 4. Shift Range 58-62 by -3 (becomes 55-59)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 3), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 58 AND 62;

# 5. Shift Range 64-86 by -4 (becomes 60-82)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 4), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 64 AND 86;

# 6. Shift Range 88-103 by -5 (becomes 83-98)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 5), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 88 AND 103;

# 7. Shift Range 105-142 by -6 (becomes 99-136)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 6), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 105 AND 142;

# 8. Shift Range 144-145 by -7 (becomes 137-138)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 7), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 144 AND 145;

# 9. Shift Range 147-187 by -8 (becomes 139-179)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 8), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 147 AND 187;

# 10. Shift Range 189-241 by -9 (becomes 180-232)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 9), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 189 AND 241;

# 11. Shift Range 244-246 by -11 (becomes 233-235)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 11), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 244 AND 246;

# 12. Shift Range 248-275 by -12 (becomes 236-263)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 12), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 248 AND 275;

# 13. Shift Range 277-285 by -13 (becomes 264-272)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 13), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 277 AND 285;

# 14. Shift Range 287-287 by -14 (becomes 273)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 14), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) = 287;

# 15. Shift Range 289-309 by -15 (becomes 274-294)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 15), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 289 AND 309;

# 16. Shift Range 311-321 by -16 (becomes 295-305)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 16), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 311 AND 321;

# 17. Shift Range 323-328 by -16 (becomes 307-312)
UPDATE frm_questions
SET `key` = concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) - 16), replace(`key`, substring_index(`key`, '_', 1), ''))
WHERE id_form IN (SELECT id_form FROM frm_forms WHERE id_file = @to_file AND id_worker_old IS NOT NULL)
  AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) BETWEEN 323 AND 328;



# # Add 28 questions at numbers starting from 8 and shift all other questions down
# SELECT *,
# # UPDATE frm_questions
# # SET `key`=
#        concat('quest', (cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) + 28), replace(`key`, substring_index(`key`, '_', 1), ''))
# FROM frm_questions
# WHERE id_form IN (SELECT id_form
#                   FROM frm_forms
#                   WHERE id_file = @to_file
#                     AND id_worker_old IS NOT NULL)
#   AND cast(replace(substring_index(`key`, '_', 1), 'quest', '') AS DECIMAL) >= 8;

# # SELECT * FROM frm_questions
# UPDATE frm_questions
# SET value=value * 1 + 1
# WHERE id_form IN (SELECT id_form
#                   FROM frm_forms
#                   WHERE id_file = @to_file
#                     AND id_worker_old IS NOT NULL)
#   AND `key` IN (
#                 'quest10',
#                 'quest11',
#                 'quest12',
#                 'quest13',
#                 'quest14',
#                 'quest15',
#                 'quest16',
#                 'quest17',
#                 'quest18',
#                 'quest19',
#                 'quest21',
#                 'quest22'
#     );


# Remove bad records (if rollback)
DELETE
FROM frm_questions
WHERE id_form IN (SELECT id_form
                  FROM frm_forms
                  WHERE id_file = @to_file
                    AND id_worker_old IS NOT NULL);
DELETE
FROM frm_forms
WHERE id_file = @to_file
  AND id_worker_old IS NOT NULL);

# Cleanup temporary id_worker_old
UPDATE frm_forms
SET id_worker_old = NULL
WHERE id_file = @to_file
  AND id_worker_old IS NOT NULL;
