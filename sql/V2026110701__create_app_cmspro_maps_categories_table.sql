-- ============================================================================
-- 数据库变更脚本（CMSPRO 地图应用 1.0.4）
-- ============================================================================
-- 版本号: V2026110701
-- 变更描述: 新建标注分类表；标注表新增 category_id 关联列；存量分类名称自动导入
-- 影响表: app_cmspro_maps_categories（新建）、app_cmspro_maps_markers（加列 + 数据回填）
-- 变更类型: DDL（建表 / 加列） + DML（存量数据迁移）
-- 适用数据库: MySQL 5.7+ / MariaDB 10.3+（应用安装流程亦提供等价 Laravel 迁移兜底）
-- 创建日期: 2026-11-07
-- 预计执行时间: < 1 秒（分类数量与标注数量均较小）
-- 风险等级: 低（仅新增表与新增可空列，不修改/删除既有列）
-- ============================================================================

-- ---------- 1. 新建分类表（幂等） ----------
CREATE TABLE IF NOT EXISTS `app_cmspro_maps_categories` (
    `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `name`        VARCHAR(50)     NOT NULL                COMMENT '分类名称，全表唯一',
    `sort`        INT             NOT NULL DEFAULT 0      COMMENT '排序值，越大越靠前',
    `status`      TINYINT UNSIGNED NOT NULL DEFAULT 1     COMMENT '状态：0-禁用 1-启用',
    `create_time` TIMESTAMP       NULL DEFAULT NULL       COMMENT '创建时间',
    `update_time` TIMESTAMP       NULL DEFAULT NULL       COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_app_cmspro_maps_categories_name` (`name`),
    KEY `idx_app_cmspro_maps_categories_status_sort` (`status`, `sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地图应用标注分类表';

-- ---------- 2. 标注表新增关联列（MySQL 8.0 不支持 ADD COLUMN IF NOT EXISTS，用动态 SQL 保证幂等） ----------
SET @col_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `app_cmspro_maps_markers` ADD COLUMN `category_id` BIGINT UNSIGNED NULL COMMENT ''关联分类ID；原 category 列保留分类名称快照'' AFTER `category`, ADD INDEX `idx_app_cmspro_maps_markers_category_id` (`category_id`)',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'app_cmspro_maps_markers'
      AND COLUMN_NAME = 'category_id'
);
PREPARE col_stmt FROM @col_sql;
EXECUTE col_stmt;
DEALLOCATE PREPARE col_stmt;

-- ---------- 3. 存量数据迁移：历史分类名称去重建为分类（幂等） ----------
INSERT INTO `app_cmspro_maps_categories` (`name`, `sort`, `status`, `create_time`, `update_time`)
SELECT DISTINCT m.`category`, 0, 1, NOW(), NOW()
FROM `app_cmspro_maps_markers` m
WHERE m.`category` IS NOT NULL
  AND m.`category` <> ''
  AND CHAR_LENGTH(m.`category`) <= 50
  AND NOT EXISTS (
      SELECT 1 FROM `app_cmspro_maps_categories` c WHERE c.`name` = m.`category`
  );

-- ---------- 4. 回填关联 ID（幂等，只处理尚未关联的行） ----------
UPDATE `app_cmspro_maps_markers` m
JOIN `app_cmspro_maps_categories` c ON c.`name` = m.`category`
SET m.`category_id` = c.`id`
WHERE m.`category_id` IS NULL;

-- ---------- 数据验证 ----------
-- 期望 unlinked = 0（超长历史名称除外，这类值被有意跳过）
SELECT
    (SELECT COUNT(*) FROM `app_cmspro_maps_categories`)                                     AS category_count,
    (SELECT COUNT(*) FROM `app_cmspro_maps_markers`
      WHERE `category` <> '' AND `category_id` IS NULL)                                    AS unlinked_count,
    (SELECT COUNT(*) FROM `app_cmspro_maps_markers`
      WHERE `category_id` IS NOT NULL
        AND `category` <> (SELECT `name` FROM `app_cmspro_maps_categories`
                           WHERE `id` = `app_cmspro_maps_markers`.`category_id`))        AS mismatched_count;

-- ---------- 回滚方案（按需手工执行，会丢失分类数据，执行前请备份） ----------
-- ALTER TABLE `app_cmspro_maps_markers` DROP INDEX `idx_app_cmspro_maps_markers_category_id`;
-- ALTER TABLE `app_cmspro_maps_markers` DROP COLUMN `category_id`;
-- DROP TABLE IF EXISTS `app_cmspro_maps_categories`;
