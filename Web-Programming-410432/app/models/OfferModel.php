<?php
/**
 * UniCard Pro – app/models/OfferModel.php
 * العروض: البحث والتفاصيل (للجميع) + الإضافة والتعديل والحذف (لصاحب المتجر).
 */
declare(strict_types=1);

final class OfferModel
{
    /** البحث – الإجراء sp_search_offers (القيمة الفارغة = بدون فلتر) */
    public static function search(string $q = '', ?int $categoryId = null, string $city = '', string $sort = 'newest'): array
    {
        return Database::procedure('sp_search_offers', [
            'q'           => $q !== '' ? $q : null,
            'category_id' => $categoryId,
            'city'        => $city !== '' ? $city : null,
            'sort'        => in_array($sort, ['newest', 'discount', 'ending', 'popular'], true) ? $sort : 'newest',
        ]);
    }

    /** أعلى العروض خصماً للصفحة الرئيسية */
    public static function featured(int $limit = 6): array
    {
        return Database::all(
            'SELECT TOP (' . (int) $limit . ') * FROM dbo.vw_active_offers ORDER BY discount_percent DESC, offer_id DESC'
        );
    }

    /** تفاصيل عرض + عروض أخرى من نفس المتجر (نتيجتان) */
    public static function details(int $offerId): array
    {
        $sets = Database::procedureSets('sp_offer_details', ['offer_id' => $offerId]);
        return ['offer' => $sets[0][0] ?? null, 'related' => $sets[1] ?? []];
    }

    /* ---------------- صاحب المتجر ---------------- */

    /** كل عروض متاجر هذا المالك مع عدد مرات الاستخدام */
    public static function forOwner(int $ownerId, ?int $businessId = null): array
    {
        $sql = 'SELECT o.*, b.name AS business_name, dbo.fn_offer_is_available(o.offer_id) AS is_available,
                       (SELECT COUNT(*) FROM dbo.redemptions r WHERE r.offer_id = o.offer_id) AS times_used
                FROM dbo.offers o
                JOIN dbo.businesses b ON b.business_id = o.business_id
                WHERE b.owner_id = ?';
        $params = [$ownerId];
        if ($businessId !== null) {
            $sql .= ' AND b.business_id = ?';
            $params[] = $businessId;
        }
        return Database::all($sql . ' ORDER BY o.offer_id DESC', $params);
    }

    /** العروض المتاحة اليوم لمتاجر هذا المالك (لصفحة تسجيل الاستخدام) */
    public static function availableForOwner(int $ownerId): array
    {
        return Database::all(
            'SELECT v.offer_id, v.title_ar, v.title_en, v.discount_percent, v.points, v.business_name, v.max_uses_per_student
             FROM dbo.vw_active_offers v
             JOIN dbo.businesses b ON b.business_id = v.business_id
             WHERE b.owner_id = ?
             ORDER BY v.business_name, v.offer_id',
            [$ownerId]
        );
    }

    public static function findForOwner(int $ownerId, int $offerId): ?array
    {
        return Database::one(
            'SELECT o.* FROM dbo.offers o JOIN dbo.businesses b ON b.business_id = o.business_id
             WHERE o.offer_id = ? AND b.owner_id = ?',
            [$offerId, $ownerId]
        );
    }

    /** الإضافة – sp_offer_insert */
    public static function insert(int $ownerId, array $d): int
    {
        $row = Database::procedure('sp_offer_insert', [
            'owner_id'             => $ownerId,
            'business_id'          => $d['business_id'],
            'title_ar'             => $d['title_ar'],
            'title_en'             => $d['title_en'],
            'description'          => $d['description'],
            'discount_percent'     => $d['discount_percent'],
            'points'               => $d['points'],
            'start_date'           => $d['start_date'],
            'end_date'             => $d['end_date'],
            'max_uses_per_student' => $d['max_uses_per_student'],
        ]);
        return (int) ($row[0]['offer_id'] ?? 0);
    }

    /** التعديل – sp_offer_update */
    public static function update(int $ownerId, int $offerId, array $d): void
    {
        Database::procedure('sp_offer_update', [
            'owner_id'             => $ownerId,
            'offer_id'             => $offerId,
            'title_ar'             => $d['title_ar'],
            'title_en'             => $d['title_en'],
            'description'          => $d['description'],
            'discount_percent'     => $d['discount_percent'],
            'points'               => $d['points'],
            'start_date'           => $d['start_date'],
            'end_date'             => $d['end_date'],
            'max_uses_per_student' => $d['max_uses_per_student'],
            'status'               => $d['status'],
        ]);
    }

    /** الحذف – sp_offer_delete (الـ Trigger يرفض حذف عرض مستخدم: الخطأ 50012) */
    public static function delete(int $ownerId, int $offerId): void
    {
        Database::procedure('sp_offer_delete', ['owner_id' => $ownerId, 'offer_id' => $offerId]);
    }
}
