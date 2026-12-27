<?php
/**
 * UniCard Pro – admin/_lookup.php : منطق مشترك لصفحتي التصنيفات والجامعات (CRUD كامل عبر الإجراءات)
 * يُستدعى من categories.php و universities.php بإعدادات مختلفة ($cfg).
 *   action=save   + id فارغ  → INSERT (sp_*_insert)
 *   action=save   + id       → UPDATE (sp_*_update)
 *   action=delete + id       → DELETE (sp_*_delete) – يرفض إذا كان مستخدماً (50030 / 50031)
 */
declare(strict_types=1);

/** @var array $cfg  ['kind' => 'category'|'university', 'page' => ..., 'fields' => [...]] */
if (is_post()) {
    Csrf::verify();
    $id = input_int('id');
    try {
        if (input('action') === 'delete' && $id) {
            $cfg['kind'] === 'category' ? AdminModel::deleteCategory($id) : AdminModel::deleteUniversity($id);
            Session::flash('success', t('admin.deleted'));
        } else {
            $v = new Validator($_POST);
            $v->required('name_ar')->min('name_ar', 2)->max('name_ar', $cfg['max'])
              ->required('name_en')->min('name_en', 2)->max('name_en', $cfg['max']);
            if ($cfg['kind'] === 'category') {
                $v->required('icon')->max('icon', 40);
                if (!preg_match('/^bi-[a-z0-9-]+$/', (string) input('icon'))) {
                    $v->addError('icon', t('validation.icon'));
                }
            } else {
                $v->required('city')->max('city', 60);
            }
            if ($v->fails()) {
                Session::flash('danger', implode(' ', $v->errors()));
                redirect($cfg['page']);
            }
            $data = ['name_ar' => $v->get('name_ar'), 'name_en' => $v->get('name_en'), 'icon' => $v->get('icon'), 'city' => $v->get('city')];
            $cfg['kind'] === 'category' ? AdminModel::saveCategory($id, $data) : AdminModel::saveUniversity($id, $data);
            Session::flash('success', $id ? t('admin.updated') : t('admin.created'));
        }
    } catch (PDOException $e) {
        Session::flash('danger', Database::userMessage($e));
    }
    redirect($cfg['page']);
}

View::render('admin/lookup', [
    'title' => $cfg['title'],
    'cfg'   => $cfg,
    'rows'  => $cfg['kind'] === 'category' ? AdminModel::categories() : AdminModel::universities(),
    'scripts' => [asset('js/pages/admin-lookup.js')],
], 'dashboard');
