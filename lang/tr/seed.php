<?php

declare(strict_types=1);

return array (
  'roles' => 
  array (
    'super_admin' => 
    array (
      'name' => 'Süper Yönetici',
      'description' => 'Sınırsız sistem yönetimi',
    ),
    'administrator' => 
    array (
      'name' => 'Yönetici',
      'description' => 'Sistem yönetimi ve moderasyon',
    ),
    'moderator' => 
    array (
      'name' => 'Moderatör',
      'description' => 'İçerik ve kategori moderasyonu',
    ),
    'member' => 
    array (
      'name' => 'Üye',
      'description' => 'Standart forum üyeliği',
    ),
    'banned' => 
    array (
      'name' => 'Yasaklı',
      'description' => 'Yayınlama yetkisi kısıtlanmış hesap',
    ),
    'guest' => 
    array (
      'name' => 'Misafir',
      'description' => 'Kimliği doğrulanmamış ziyaretçi',
    ),
  ),
  'categories' => 
  array (
    'general' => 
    array (
      'name' => 'Genel Tartışma',
      'description' => 'Topluluk tartışmaları',
    ),
  ),
  'tags' => 
  array (
    'general' => 
    array (
      'name' => 'Genel',
    ),
  ),
  'badges' => 
  array (
    'pioneer' => 
    array (
      'name' => 'Öncü',
      'description' => 'İlk katkı sağlayan rozeti',
    ),
  ),
  'errors' => 
  array (
    'admin_role_missing' => 'İlk yönetici rolü bulunamadı.',
    'admin_password_required' => 'İlk seed işlemi için ADMIN_INITIAL_PASSWORD gereklidir.',
  ),
  'permissions' => 
  array (
    'thread_view' => 'Konuları görüntüleme',
    'thread_create' => 'Konu oluşturma',
    'thread_edit' => 'Kendi konularını düzenleme',
    'thread_edit_any' => 'Tüm konuları düzenleme',
    'thread_delete' => 'Kendi konularını silme',
    'thread_delete_any' => 'Tüm konuları silme',
    'thread_lock' => 'Konuları kilitleme',
    'thread_pin' => 'Konuları sabitleme',
    'post_view' => 'Gönderileri görüntüleme',
    'post_create' => 'Gönderi oluşturma',
    'post_edit' => 'Kendi gönderilerini düzenleme',
    'post_edit_any' => 'Tüm gönderileri düzenleme',
    'post_delete' => 'Kendi gönderilerini silme',
    'post_delete_any' => 'Tüm gönderileri silme',
    'category_view' => 'Kategorileri görüntüleme',
    'category_create' => 'Kategori oluşturma',
    'category_edit' => 'Kategorileri düzenleme',
    'category_delete' => 'Kategorileri silme',
    'member_view' => 'Üyeleri görüntüleme',
    'member_create' => 'Üye oluşturma',
    'member_edit' => 'Üyeleri düzenleme',
    'member_delete' => 'Üyeleri silme veya yasaklama',
    'member_edit_role' => 'Üye rollerini değiştirme',
    'role_view' => 'Rolleri görüntüleme',
    'role_create' => 'Rol oluşturma',
    'role_edit' => 'Rolleri düzenleme',
    'role_delete' => 'Rolleri silme',
    'theme_view' => 'Temaları görüntüleme',
    'theme_customize' => 'Temaları özelleştirme',
    'theme_install' => 'Tema yükleme',
    'plugin_view' => 'Eklentileri görüntüleme',
    'plugin_manage' => 'Eklentileri yönetme',
    'language_view' => 'Dilleri görüntüleme',
    'language_edit' => 'Dilleri düzenleme',
    'pm_send' => 'Özel mesaj gönderme',
    'pm_view_all' => 'Özel mesajları denetleme',
    'moderation_view' => 'Moderasyon kuyruğunu görüntüleme',
    'moderation_act' => 'Moderasyon raporlarını çözme',
    'settings_view' => 'Ayarları görüntüleme',
    'settings_edit' => 'Ayarları düzenleme',
    'system_logs' => 'Denetim kayıtlarını görüntüleme',
    'system_backups' => 'Yedekleri yönetme',
    'admin_access' => 'Yönetim paneline erişme',
    'admin_builder' => 'Sayfa oluşturucuyu yönetme',
    'admin_themes' => 'Temaları yönetme',
    'admin_plugins' => 'Eklentileri yönetme',
    'admin_languages' => 'Dilleri yönetme',
    'admin_categories' => 'Kategorileri yönetme',
    'admin_topics' => 'Konuları yönetme',
    'admin_members' => 'Üyeleri yönetme',
    'admin_roles' => 'Rolleri yönetme',
    'admin_contact' => 'İletişim bilgilerini yönetme',
    'admin_social' => 'Sosyal bağlantıları yönetme',
    'admin_private_messages' => 'Özel mesajları yönetme',
    'admin_settings' => 'Ayarları yönetme',
    'system_admin_access' => 'Yönetim alanına erişim',
  ),
);
