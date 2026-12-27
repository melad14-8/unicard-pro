<?php
/**
 * UniCard Pro – app/models/BusinessModel.php
 * المتاجر: تسجيل صاحب متجر، بيانات متاجره، تعديلها، التقارير، وتسجيل استخدام العروض.
 */
declare(strict_types=1);

final class BusinessModel
{
    /** حساب صاحب متجر + المتجر – sp_register_owner (Transaction) */
    public static function registerOwner(array $d): array
    {
        return Database::procedure('sp_register_owner', [
            'full_name'      => $d['full_name'],
            'email'          => $d['email'],
            'phone'          => $d['phone'],
            'password_hash'  => password_hash($d['password'], PASSWORD_DEFAULT),
            'business_name'  => $d['business_name'],
            'category_id'    => $d['category_id'],
            'city'           => $d['city'],
            'address'        => $d['address'],
            'preferred_lang' => Lang::current(),
        ])[0] ?? [];
    }

    /** متاجر المالك مع الإحصائيات (من vw_business_stats) */
    public static function forOwner(int $ownerId): array
    {
        return Database::all(
            'SELECT s.*, b.category_id, b.description, b.address, b.phone, b.created_at
             FROM dbo.vw_business_stats s
             JOIN dbo.businesses b ON b.business_id = s.business_id
             WHERE s.owner_id = ?
             ORDER BY s.business_id',
            [$ownerId]
        );
    }

    public static function findForOwner(int $ownerId, int $businessId): ?array
    {
        return Database::one('SELECT * FROM dbo.businesses WHERE business_id = ? AND owner_id = ?', [$businessId, $ownerId]);
    }

    public static function update(int $ownerId, int $businessId, array $d): void
    {
        Database::procedure('sp_business_update', [
            'owner_id'    => $ownerId,
            'business_id' => $businessId,
            'name'        => $d['name'],
            'category_id' => $d['category_id'],
            'description' => $d['description'],
            'city'        => $d['city'],
            'address'     => $d['address'],
            'phone'       => $d['phone'],
        ]);
    }

    /** آخر الاستخدامات في متاجر المالك */
    public static function recentRedemptions(int $ownerId, int $limit = 8): array
    {
        return Database::all(
            'SELECT TOP (' . (int) $limit . ') r.redemption_id, r.redeemed_at, r.points_earned, r.verify_method, r.face_distance,
                    u.full_name, s.membership_no, o.title_ar, o.title_en, b.name AS business_name
             FROM dbo.redemptions r
             JOIN dbo.offers o     ON o.offer_id    = r.offer_id
             JOIN dbo.businesses b ON b.business_id = o.business_id
             JOIN dbo.students s   ON s.student_id  = r.student_id
             JOIN dbo.users u      ON u.user_id     = s.student_id
             WHERE b.owner_id = ?
             ORDER BY r.redeemed_at DESC',
            [$ownerId]
        );
    }

    /** تقرير متجر بين تاريخين – sp_business_report (3 نتائج) */
    public static function report(int $ownerId, int $businessId, string $from, string $to): array
    {
        $sets = Database::procedureSets('sp_business_report', [
            'owner_id' => $ownerId, 'business_id' => $businessId, 'from_date' => $from, 'to_date' => $to,
        ]);
        return ['offers' => $sets[0] ?? [], 'daily' => $sets[1] ?? [], 'top' => $sets[2] ?? []];
    }

    /** تسجيل استخدام عرض – sp_redeem_offer (Transaction + كل الفحوصات داخل قاعدة البيانات) */
    public static function redeem(int $ownerId, string $membershipNo, int $offerId, string $method, ?float $distance): array
    {
        return Database::procedure('sp_redeem_offer', [
            'owner_id'      => $ownerId,
            'membership_no' => $membershipNo,
            'offer_id'      => $offerId,
            'verify_method' => $method,
            'face_distance' => $method === 'face' ? $distance : null,
        ])[0] ?? [];
    }
}
