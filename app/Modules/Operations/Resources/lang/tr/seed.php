<?php

declare(strict_types=1);

return  [
  'badges' =>
   [
    'pioneer' =>
     [
      'description' => 'İlk katkı sağlayan rozeti',
      'name' => 'Öncü',
    ],
  ],
  'categories' =>
   [
    'general' =>
     [
      'description' => 'Topluluk tartışmaları',
      'name' => 'Genel Tartışma',
    ],
  ],
  'errors' =>
   [
    'admin_password_required' => 'İlk seed işlemi için ADMIN_INITIAL_PASSWORD gereklidir.',
    'admin_role_missing' => 'İlk yönetici rolü bulunamadı.',
  ],
  'permissions' =>
   [
    'admin_access' => 'Yönetim paneline erişme',
    'admin_builder' => 'Sayfa oluşturucuyu yönetme',
    'admin_categories' => 'Kategorileri yönetme',
    'admin_contact' => 'İletişim bilgilerini yönetme',
    'admin_languages' => 'Dilleri yönetme',
    'admin_members' => 'Üyeleri yönetme',
    'admin_plugins' => 'Eklentileri yönetme',
    'admin_private_messages' => 'Özel mesajları yönetme',
    'admin_roles' => 'Rolleri yönetme',
    'admin_settings' => 'Ayarları yönetme',
    'admin_social' => 'Sosyal bağlantıları yönetme',
    'admin_themes' => 'Temaları yönetme',
    'admin_topics' => 'Konuları yönetme',
    'category_create' => 'Kategori oluşturma',
    'category_delete' => 'Kategorileri silme',
    'category_edit' => 'Kategorileri düzenleme',
    'category_view' => 'Kategorileri görüntüleme',
    'language_edit' => 'Dilleri düzenleme',
    'language_view' => 'Dilleri görüntüleme',
    'member_create' => 'Üye oluşturma',
    'member_delete' => 'Üyeleri silme veya yasaklama',
    'member_edit' => 'Üyeleri düzenleme',
    'member_edit_role' => 'Üye rollerini değiştirme',
    'member_view' => 'Üyeleri görüntüleme',
    'moderation_act' => 'Moderasyon raporlarını çözme',
    'moderation_view' => 'Moderasyon kuyruğunu görüntüleme',
    'plugin_manage' => 'Eklentileri yönetme',
    'plugin_view' => 'Eklentileri görüntüleme',
    'pm_send' => 'Özel mesaj gönderme',
    'pm_view_all' => 'Özel mesajları denetleme',
    'post_create' => 'Gönderi oluşturma',
    'post_delete' => 'Kendi gönderilerini silme',
    'post_delete_any' => 'Tüm gönderileri silme',
    'post_edit' => 'Kendi gönderilerini düzenleme',
    'post_edit_any' => 'Tüm gönderileri düzenleme',
    'post_view' => 'Gönderileri görüntüleme',
    'role_create' => 'Rol oluşturma',
    'role_delete' => 'Rolleri silme',
    'role_edit' => 'Rolleri düzenleme',
    'role_view' => 'Rolleri görüntüleme',
    'settings_edit' => 'Ayarları düzenleme',
    'settings_view' => 'Ayarları görüntüleme',
    'system_admin_access' => 'Yönetim alanına erişim',
    'system_backups' => 'Yedekleri yönetme',
    'system_logs' => 'Denetim kayıtlarını görüntüleme',
    'theme_customize' => 'Temaları özelleştirme',
    'theme_install' => 'Tema yükleme',
    'theme_pagebuilder_publish' => 'Sayfa düzenlerini yayınlama',
    'theme_pagebuilder_use' => 'Sayfa oluşturucuyu kullanma',
    'theme_view' => 'Temaları görüntüleme',
    'thread_create' => 'Konu oluşturma',
    'thread_delete' => 'Kendi konularını silme',
    'thread_delete_any' => 'Tüm konuları silme',
    'thread_edit' => 'Kendi konularını düzenleme',
    'thread_edit_any' => 'Tüm konuları düzenleme',
    'thread_lock' => 'Konuları kilitleme',
    'thread_pin' => 'Konuları sabitleme',
    'thread_view' => 'Konuları görüntüleme',
  ],
  'quests' =>
   [
    'reply' =>
     [
      'description' => 'Bugün konulara 3 yanıt yaz',
      'name' => '3 Yanıt Yaz',
    ],
    'thread' =>
     [
      'description' => 'Bugün yeni bir tartışma konusu başlat',
      'name' => 'Yeni Konu Aç',
    ],
    'vote' =>
     [
      'description' => 'Topluluk içeriklerine 5 oy ver',
      'name' => '5 Oy Kullan',
    ],
  ],
  'roles' =>
   [
    'administrator' =>
     [
      'description' => 'Sistem yönetimi ve moderasyon',
      'name' => 'Yönetici',
    ],
    'banned' =>
     [
      'description' => 'Yayınlama yetkisi kısıtlanmış hesap',
      'name' => 'Yasaklı',
    ],
    'guest' =>
     [
      'description' => 'Kimliği doğrulanmamış ziyaretçi',
      'name' => 'Misafir',
    ],
    'member' =>
     [
      'description' => 'Standart forum üyeliği',
      'name' => 'Üye',
    ],
    'moderator' =>
     [
      'description' => 'İçerik ve kategori moderasyonu',
      'name' => 'Moderatör',
    ],
    'super_admin' =>
     [
      'description' => 'Sınırsız sistem yönetimi',
      'name' => 'Süper Yönetici',
    ],
    'vip' =>
     [
      'description' => 'Özel ayrıcalıklara sahip destekçi üyelik',
      'name' => 'VIP Üye',
    ],
  ],
  'shop' =>
   [
    'colored_username' => 'Renkli Kullanıcı Adı',
    'hide_ads' => 'Reklamları Gizle',
    'profile_frame' => 'Profil Çerçevesi',
    'special_badge' => 'Özel Rozet',
  ],
  'tags' =>
   [
    'general' =>
     [
      'name' => 'Genel',
    ],
  ],
];
