<?php
/**
 * UniCard Pro – register.php : إنشاء حساب (طالب أو صاحب متجر)
 * كل نوع يستدعي إجراءً مخزناً فيه Transaction على جدولين:
 *   طالب      → sp_register_student (users + students)
 *   صاحب متجر → sp_register_owner   (users + businesses)
 */
require __DIR__ . '/app/init.php';
Auth::requireGuest();

$type = input('type', 'student') === 'owner' ? 'owner' : 'student';

if (is_post()) {
    Csrf::verify();
    $type = input('type') === 'owner' ? 'owner' : 'student';

    // التحقق في السيرفر (Server-side validation)
    $v = new Validator($_POST);
    $v->required('full_name')->min('full_name', 3)->max('full_name', 100)
      ->required('email')->email('email')->max('email', 150)
      ->phone('phone')
      ->required('password')->password('password')
      ->required('password_confirm')->matches('password_confirm', 'password')
      ->required('terms');

    if ($type === 'student') {
        $v->required('university_id')->integer('university_id', 1)
          ->required('student_number')->integer('student_number', 10000)->max('student_number', 20)
          ->required('major')->max('major', 100);
    } else {
        $v->required('business_name')->min('business_name', 2)->max('business_name', 120)
          ->required('category_id')->integer('category_id', 1)
          ->required('city')->max('city', 60)
          ->max('address', 200);
    }

    if ($v->fails()) {
        Session::keepForm($_POST, $v->errors());
        redirect('register.php', ['type' => $type]);
    }

    $data = [
        'full_name' => $v->get('full_name'), 'email' => $v->get('email'), 'phone' => $v->get('phone'),
        'password'  => (string) $_POST['password'],
        'university_id' => $v->get('university_id'), 'student_number' => $v->get('student_number'), 'major' => $v->get('major'),
        'business_name' => $v->get('business_name'), 'category_id' => $v->get('category_id'),
        'city' => $v->get('city'), 'address' => $v->get('address'),
    ];

    try {
        $row = $type === 'student' ? StudentModel::register($data) : BusinessModel::registerOwner($data);
    } catch (PDOException $e) {
        // أخطاء الإجراء (مثل 50001 الإيميل مستخدم) تتحول لرسالة على الحقل المناسب
        $field = match (Database::errorNumber($e)) { 50001 => 'email', 50002 => 'student_number', default => null };
        Session::keepForm($_POST, $field ? [$field => Database::userMessage($e)] : []);
        if (!$field) {
            Session::flash('danger', Database::userMessage($e));
        }
        redirect('register.php', ['type' => $type]);
    }

    // تسجيل الدخول مباشرة بعد إنشاء الحساب
    Auth::login(['user_id' => $row['user_id'], 'full_name' => $data['full_name'], 'role' => $type, 'preferred_lang' => Lang::current()]);
    Session::flash('success', $type === 'student'
        ? t('register.done_student', ['no' => $row['membership_no']])
        : t('register.done_owner'));
    redirect(Auth::home());
}

View::render('auth/register', [
    'title'        => t('register.title'),
    'type'         => $type,
    'errors'       => Session::errors(),
    'universities' => LookupModel::universities(),
    'categories'   => LookupModel::categories(),
    'scripts'      => [asset('js/pages/register.js')],
], 'auth');
