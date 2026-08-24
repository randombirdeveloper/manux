<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminRoleController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $permissionGroups = [
            'threads' => [
                'title' => 'Konu ve Tartışma Yönetimi (Threads)',
                'permissions' => [
                    'thread.view' => 'Konuları Görüntüleme (View)',
                    'thread.create' => 'Yeni Konu Açma (Create)',
                    'thread.edit' => 'Kendi Konusunu Düzenleme (Edit Own)',
                    'thread.edit_any' => 'Tüm Konuları Düzenleme (Edit Any)',
                    'thread.delete' => 'Kendi Konusunu Silme (Delete Own)',
                    'thread.delete_any' => 'Tüm Konuları Silme (Delete Any)',
                    'thread.lock' => 'Konu Kilitleme/Açma (Lock/Unlock)',
                    'thread.pin' => 'Konu Sabitleme (Pin Sticky)',
                ],
            ],
            'posts' => [
                'title' => 'Cevap ve Gönderi Yönetimi (Posts)',
                'permissions' => [
                    'post.view' => 'Gönderileri Görüntüleme (View)',
                    'post.create' => 'Cevap Yazma (Create)',
                    'post.edit' => 'Kendi Cevabını Düzenleme (Edit Own)',
                    'post.edit_any' => 'Tüm Cevapları Düzenleme (Edit Any)',
                    'post.delete' => 'Kendi Cevabını Silme (Delete Own)',
                    'post.delete_any' => 'Tüm Cevapları Silme (Delete Any)',
                ],
            ],
            'categories' => [
                'title' => 'Kategori Yönetimi (Categories)',
                'permissions' => [
                    'category.view' => 'Kategorileri Görüntüleme (View)',
                    'category.create' => 'Kategori Ekleme (Create)',
                    'category.edit' => 'Kategori Düzenleme (Edit)',
                    'category.delete' => 'Kategori Silme (Delete)',
                ],
            ],
            'members' => [
                'title' => 'Kullanıcı ve Üye Yönetimi (Members)',
                'permissions' => [
                    'member.view' => 'Üye Listesi ve Profilleri İnceleme (View)',
                    'member.create' => 'Yeni Üye Ekleme (Create)',
                    'member.edit' => 'Üye Profili Düzenleme (Edit)',
                    'member.delete' => 'Üye Hesabı Silme / Yasaklama (Delete/Ban)',
                    'member.edit_role' => 'Üye Rolünü Değiştirme (Change Role)',
                ],
            ],
            'roles' => [
                'title' => 'Rol ve Yetki Yönetimi (Roles)',
                'permissions' => [
                    'role.view' => 'Rolleri ve Yetkileri Görüntüleme (View)',
                    'role.create' => 'Yeni Rol Oluşturma (Create)',
                    'role.edit' => 'Rol Yetkilerini Düzenleme (Edit)',
                    'role.delete' => 'Rol Silme (Delete)',
                ],
            ],
            'appearance' => [
                'title' => 'Tema ve Eklenti Yönetimi (Themes & Plugins)',
                'permissions' => [
                    'theme.view' => 'Temaları İnceleme (View)',
                    'theme.customize' => 'Tema Özelleştirme & CSS (Customize)',
                    'theme.install' => 'Tema Yükleme/Silme (Install/Uninstall)',
                    'plugin.view' => 'Eklentileri İnceleme (View)',
                    'plugin.manage' => 'Eklenti Açma/Kapatma/Yapılandırma (Manage)',
                ],
            ],
            'languages' => [
                'title' => 'Dil ve Çeviri Yönetimi (Languages)',
                'permissions' => [
                    'language.view' => 'Dilleri Görüntüleme (View)',
                    'language.edit' => 'Çevirileri Düzenleme (Edit)',
                ],
            ],
            'moderation' => [
                'title' => 'Moderasyon ve Özel Mesajlar (Moderation & PM)',
                'permissions' => [
                    'pm.send' => 'Özel Mesaj Gönderme (Send PM)',
                    'pm.view_all' => 'Özel Mesajları Denetleme (Audit PM)',
                    'moderation.view' => 'Moderasyon Kuyruğunu İnceleme (View Queue)',
                    'moderation.act' => 'Raporları Çözümleme / Reddetme (Resolve Reports)',
                ],
            ],
            'system' => [
                'title' => 'Sistem Ayarları ve Güvenlik (System & Settings)',
                'permissions' => [
                    'admin.access' => 'Yönetim Paneline Erişim (Admin Panel Access)',
                    'settings.view' => 'Sistem Ayarlarını Görüntüleme (View Settings)',
                    'settings.edit' => 'Sistem Ayarlarını ve 404 Sayfasını Düzenleme (Edit Settings)',
                    'system.logs' => 'Güvenlik ve Sistem Loglarını İnceleme (Audit Logs)',
                    'system.backups' => 'Sistem Yedeklerini Yönetme (Backups)',
                ],
            ],
        ];

        $html = $this->view->render('admin/roles', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.title'),
            'activeRoute' => 'roles',
            'permissionGroups' => $permissionGroups,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
