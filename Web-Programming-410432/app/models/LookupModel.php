<?php
/**
 * UniCard Pro – app/models/LookupModel.php
 * القوائم الثابتة التي تظهر في القوائم المنسدلة: الجامعات، التصنيفات، المدن.
 */
declare(strict_types=1);

final class LookupModel
{
    public static function universities(): array
    {
        return Database::all('SELECT university_id, name_ar, name_en, city FROM dbo.universities ORDER BY name_en');
    }

    public static function categories(): array
    {
        return Database::all('SELECT category_id, name_ar, name_en, icon FROM dbo.categories ORDER BY category_id');
    }

    /** المدن التي فيها عروض متاحة (DISTINCT) */
    public static function offerCities(): array
    {
        return array_column(Database::all('SELECT DISTINCT city FROM dbo.vw_active_offers ORDER BY city'), 'city');
    }

    /** أرقام الصفحة الرئيسية (Subqueries) */
    public static function landingStats(): array
    {
        return Database::one(
            "SELECT (SELECT COUNT(*) FROM dbo.vw_active_offers)                          AS offers,
                    (SELECT COUNT(*) FROM dbo.businesses WHERE status = 'approved')      AS businesses,
                    (SELECT COUNT(*) FROM dbo.students   WHERE status = 'active')        AS students,
                    (SELECT COUNT(*) FROM dbo.universities)                              AS universities"
        ) ?? [];
    }
}
