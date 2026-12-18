-- TIPIcms: zapis powiązania galerii z wpisem w instalacjach bez posts.galeria.

SET @add_posts_gallery_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'posts'
      AND `column_name` = 'galeria'
  ) = 0,
  'ALTER TABLE `posts` ADD COLUMN `galeria` INT UNSIGNED NULL DEFAULT NULL AFTER `foto`',
  'DO 1'
);
PREPARE add_posts_gallery_stmt FROM @add_posts_gallery_sql;
EXECUTE add_posts_gallery_stmt;
DEALLOCATE PREPARE add_posts_gallery_stmt;
