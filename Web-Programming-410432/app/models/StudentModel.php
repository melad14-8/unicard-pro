<?php
/**
 * UniCard Pro – app/models/StudentModel.php
 * الطالب: التسجيل، البطاقة، السجل، الملف الشخصي، الصورة، بصمة الوجه.
 */
declare(strict_types=1);

final class StudentModel
{
    /** إنشاء حساب طالب – sp_register_student (Transaction على users + students) */
    public static function register(array $d): array
    {
        return Database::procedure('sp_register_student', [
            'full_name'      => $d['full_name'],
            'email'          => $d['email'],
            'phone'          => $d['phone'],
            'password_hash'  => password_hash($d['password'], PASSWORD_DEFAULT),   // لا نخزن كلمة المرور نفسها أبداً
            'university_id'  => $d['university_id'],
            'student_number' => $d['student_number'],
            'major'          => $d['major'],
            'preferred_lang' => Lang::current(),
        ])[0] ?? [];
    }

    /** لوحة الطالب: 4 نتائج من sp_student_dashboard */
    public static function dashboard(int $studentId): array
    {
        $sets = Database::procedureSets('sp_student_dashboard', ['student_id' => $studentId]);
        return [
            'card'       => $sets[0][0] ?? null,
            'recent'     => $sets[1] ?? [],
            'suggested'  => $sets[2] ?? [],
            'byCategory' => $sets[3] ?? [],
        ];
    }

    /** بيانات البطاقة من الـ View */
    public static function card(int $studentId): ?array
    {
        return Database::one('SELECT * FROM dbo.vw_student_cards WHERE student_id = ?', [$studentId]);
    }

    /** السجل الكامل من الدالة الجدولية fn_student_history */
    public static function history(int $studentId): array
    {
        return Database::all('SELECT * FROM dbo.fn_student_history(?) ORDER BY redeemed_at DESC', [$studentId]);
    }

    public static function updateProfile(int $studentId, array $d): void
    {
        Database::procedure('sp_student_update_profile', [
            'student_id'     => $studentId,
            'full_name'      => $d['full_name'],
            'phone'          => $d['phone'],
            'major'          => $d['major'],
            'preferred_lang' => $d['preferred_lang'],
        ]);
    }

    public static function setPhoto(int $studentId, string $path): void
    {
        Database::procedure('sp_student_set_photo', ['student_id' => $studentId, 'photo_path' => $path]);
    }

    /** حفظ بصمة الوجه (128 رقماً) – null يحذفها */
    public static function saveFace(int $studentId, ?array $descriptor, int $samples): void
    {
        Database::procedure('sp_student_save_face', [
            'student_id' => $studentId,
            'descriptor' => $descriptor === null ? null : json_encode(array_values($descriptor)),
            'samples'    => $samples,
        ]);
    }

    /** بحث صاحب المتجر برقم العضوية */
    public static function findByMembership(string $membershipNo): ?array
    {
        return Database::procedure('sp_find_student_card', ['membership_no' => $membershipNo])[0] ?? null;
    }

    /**
     * التعرّف على الوجه (1:N) في السيرفر:
     * نقارن البصمة القادمة من الكاميرا مع بصمة كل طالب مفعّل بمسافة إقليدية (Euclidean distance)
     *   d = √ Σ (aᵢ − bᵢ)²     (128 بُعداً)
     * أقرب طالب، إذا كانت المسافة أقل من الحد (0.5)، هو الشخص نفسه.
     */
    public static function identifyFace(array $probe): ?array
    {
        $best = null;
        foreach (Database::procedure('sp_face_gallery') as $row) {
            $stored = json_decode((string) $row['face_descriptor'], true);
            if (!is_array($stored) || count($stored) !== count($probe)) {
                continue;
            }
            $sum = 0.0;
            foreach ($stored as $i => $value) {
                $diff = (float) $value - (float) $probe[$i];
                $sum += $diff * $diff;
            }
            $distance = sqrt($sum);
            if ($best === null || $distance < $best['distance']) {
                $best = [
                    'student_id'    => (int) $row['student_id'],
                    'membership_no' => $row['membership_no'],
                    'full_name'     => $row['full_name'],
                    'distance'      => round($distance, 3),
                ];
            }
        }
        if ($best === null) {
            return null;
        }
        $best['matched'] = $best['distance'] <= (float) config('face.match_threshold');
        return $best;
    }
}
