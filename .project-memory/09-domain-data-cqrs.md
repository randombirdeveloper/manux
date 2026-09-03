> Son güncelleme: 2026-09-01

# Domain, Veri ve CQRS Ayrıntıları

## Domain entity alanları

Aşağıdaki alanlar, custom ORM'nin public property temelli entity mapping'inin navigasyon özetidir. Şema kaynağı migration'lardır; entity alanı tek başına DB nullable/default/index bilgisini ifade etmez.

| Entity | Public alanlar | Public davranış |
|---|---|---|
| `AuditLog` | `id,user_id,action,entity_type,entity_id,changes_json,ip_address,created_at` | `__construct()` |
| `Badge` | `id,name,description,icon,min_reputation,is_active,created_at` | `__construct()` |
| `Bookmark` | `user_id,thread_id,created_at` | `__construct()` |
| `Category` | `id,name,slug,description,parent_id,icon,image,icon_type,layout_type,order_position,sort_order,depth,color,access_type,is_active,created_at,updated_at,deleted_at` | `__construct()` |
| `CategoryRoleAccess` | `id,category_id,role,created_at` | `__construct()` |
| `Conversation` | `id,title,creator_id,created_at,updated_at` | `__construct()` |
| `ConversationMessage` | `id,conversation_id,sender_id,message,is_read,read_at,created_at` | `__construct()` |
| `FailedJob` | `id,queue,payload,exception,failed_at` | `__construct()` |
| `LayoutRevision` | `id,layout_id,version,data_json,author_id,created_at` | `__construct()` |
| `NotificationEntity` | `id,user_id,type,data,read_at,created_at` | `__construct()` |
| `NotificationPreference` | `id,user_id,email_notifications,database_notifications,broadcast_notifications` | `—` |
| `OAuthIdentity` | `id,user_id,provider,provider_user_id,email,created_at,updated_at` | `__construct()` |
| `OutboxMessage` | `id,event_name,event_type,payload,status,created_at,processed_at,eventType` | `__construct();getEventType();setEventType(string $eventType)` |
| `PageLayout` | `id,name,slug,route_pattern,layout_data,is_active,tenant_id,created_at,updated_at` | `__construct()` |
| `PasswordReset` | `email,token,created_at` | `__construct()` |
| `Permission` | `id,name,slug,description,created_at,updated_at` | `__construct()` |
| `PersonalAccessTokenEntity` | `id,user_id,name,token_hash,abilities_json,last_used_at,expires_at,revoked_at,created_at` | `__construct()` |
| `Poll` | `id,thread_id,question,is_multiple_choice,is_closed,expires_at,created_at` | `__construct()` |
| `PollOption` | `id,poll_id,option_text,votes_count` | `—` |
| `Post` | `id,thread_id,user_id,content,is_solution,created_at,updated_at,deleted_at,content,is_solution` | `__construct();getContent();setContent(string $content);getIsSolution();setIsSolution(bool $is_solution)` |
| `PostRevision` | `id,post_id,user_id,old_content,new_content,edit_reason,created_at` | `__construct()` |
| `Report` | `id,reporter_id,target_type,target_id,reason,status,created_at` | `__construct()` |
| `Role` | `id,name,slug,display_name,code,description,is_system,is_default,badge,created_at,updated_at` | `__construct();getBadgeData();getBadgeDesign()` |
| `RolePermission` | `id,role_id,permission_id,permission` | `—` |
| `SystemSetting` | `key_name,value_text,updated_at` | `__construct()` |
| `Tag` | `id,name,slug,color,icon,thread_count,is_active,created_at` | `__construct()` |
| `ThemeCustomization` | `id,theme_name,section,key_name,value_text,tenant_id,created_at,updated_at` | `__construct()` |
| `Thread` | `id,category_id,user_id,title,slug,content,is_locked,is_pinned,views,created_at,updated_at,deleted_at,prefix_id,version,is_locked,deleted_at` | `__construct();getIsLocked();setIsLocked(bool $is_locked);getDeletedAt();setDeletedAt(?string $deleted_at)` |
| `ThreadPrefix` | `id,name,slug,icon,bg_color,text_color,css_class,is_active,auto_lock,auto_pin,order_num,created_at,updated_at` | `__construct()` |
| `ThreadSubscription` | `user_id,thread_id,created_at` | `__construct()` |
| `ThreadTag` | `thread_id,tag_id` | `—` |
| `User` | `id,username,email,password_hash,role_id,reputation,status,is_active,demo_user,two_factor_secret,created_at,updated_at,banner_url,avatar_frame_id,deleted_at,version,status` | `__construct();getStatus();setStatus(int|UserStatus $status);isActive();isPending();isSuspended();isBanned()` |
| `UserBadge` | `user_id,badge_id,awarded_at` | `__construct()` |
| `Vote` | `id,user_id,votable_type,votable_id,value,created_at` | `__construct()` |
| `Webhook` | `id,event,target_url,secret,status,created_at` | `__construct()` |

## CQRS tip envanteri

Aşağıdaki yollar command/query verisini, handler'ı ve akış bileşenlerini doğrudan gösterir. Command handler'ları değişiklik yapar; query handler'ları okuma modellerini döndürür. `CommandBus`, audit log yazabilen dispatch merkezidir; `QueryBus` yalnızca handler çözümleyip `ask()` yürütür.

- `CommandBus`
- `CommandHandlerInterface`
- `Commands/Badge/CreateBadgeCommand`
- `Commands/Badge/CreateBadgeHandler`
- `Commands/Badge/DeleteBadgeCommand`
- `Commands/Badge/DeleteBadgeHandler`
- `Commands/Badge/UpdateBadgeCommand`
- `Commands/Badge/UpdateBadgeHandler`
- `Commands/BanUserCommand`
- `Commands/BanUserHandler`
- `Commands/Bookmark/ToggleBookmarkCommand`
- `Commands/Bookmark/ToggleBookmarkHandler`
- `Commands/Category/CreateCategoryCommand`
- `Commands/Category/CreateCategoryHandler`
- `Commands/Category/DeleteCategoryCommand`
- `Commands/Category/DeleteCategoryHandler`
- `Commands/Category/UpdateCategoryCommand`
- `Commands/Category/UpdateCategoryHandler`
- `Commands/Conversation/SendMessageCommand`
- `Commands/Conversation/SendMessageHandler`
- `Commands/Conversation/StartConversationCommand`
- `Commands/Conversation/StartConversationHandler`
- `Commands/CreatePostCommand`
- `Commands/CreatePostHandler`
- `Commands/CreateThreadCommand`
- `Commands/CreateThreadHandler`
- `Commands/LockThreadCommand`
- `Commands/LockThreadHandler`
- `Commands/Notification/MarkAllNotificationsReadCommand`
- `Commands/Notification/MarkAllNotificationsReadHandler`
- `Commands/Notification/MarkNotificationReadCommand`
- `Commands/Notification/MarkNotificationReadHandler`
- `Commands/Role/CreateRoleCommand`
- `Commands/Role/CreateRoleHandler`
- `Commands/Role/DeleteRoleCommand`
- `Commands/Role/DeleteRoleHandler`
- `Commands/Role/UpdateRoleCommand`
- `Commands/Role/UpdateRoleHandler`
- `Commands/Settings/UpdateSettingsCommand`
- `Commands/Settings/UpdateSettingsHandler`
- `Commands/Subscription/ToggleSubscriptionCommand`
- `Commands/Subscription/ToggleSubscriptionHandler`
- `Commands/Tag/CreateTagCommand`
- `Commands/Tag/CreateTagHandler`
- `Commands/Tag/DeleteTagCommand`
- `Commands/Tag/DeleteTagHandler`
- `Commands/Tag/UpdateTagCommand`
- `Commands/Tag/UpdateTagHandler`
- `Commands/ThreadPrefix/CreateThreadPrefixCommand`
- `Commands/ThreadPrefix/CreateThreadPrefixHandler`
- `Commands/ThreadPrefix/DeleteThreadPrefixCommand`
- `Commands/ThreadPrefix/DeleteThreadPrefixHandler`
- `Commands/ThreadPrefix/UpdateThreadPrefixCommand`
- `Commands/ThreadPrefix/UpdateThreadPrefixHandler`
- `Commands/Token/CreateTokenCommand`
- `Commands/Token/CreateTokenHandler`
- `Commands/Token/RevokeTokenCommand`
- `Commands/Token/RevokeTokenHandler`
- `Commands/Vote/CastVoteCommand`
- `Commands/Vote/CastVoteHandler`
- `Outbox/OutboxDispatcher`
- `Outbox/OutboxProcessor`
- `Projections/ThreadProjectionHandler`
- `Queries/GetAvailableBadgesHandler`
- `Queries/GetAvailableBadgesQuery`
- `Queries/GetCategoryListHandler`
- `Queries/GetCategoryListQuery`
- `Queries/GetConversationMessagesHandler`
- `Queries/GetConversationMessagesQuery`
- `Queries/GetPopularTagsHandler`
- `Queries/GetPopularTagsQuery`
- `Queries/GetThreadDetailHandler`
- `Queries/GetThreadDetailQuery`
- `Queries/GetThreadListHandler`
- `Queries/GetThreadListQuery`
- `Queries/GetUserConversationsHandler`
- `Queries/GetUserConversationsQuery`
- `Queries/GetUserNotificationsHandler`
- `Queries/GetUserNotificationsQuery`
- `QueryBus`
- `QueryHandlerInterface`

## Migration geçmişi

Migration dosya adı, şema değişikliğinin kanonik açıklamasıdır. Numaralarda çift `055` ve zaman damgalı `2026_08_30_114301` dosyası bulunduğundan migration sıralama/benzersizlik davranışı `MigrationRunner` ve ilgili contract testleriyle korunur.

| Migration | Etki |
|---|---|
| `000_create_roles_table.php` | create roles table.php |
| `000b_create_permissions_table.php` | 000b create permissions table.php |
| `000c_create_role_permissions_table.php` | 000c create role permissions table.php |
| `001_create_users_table.php` | create users table.php |
| `002_create_categories_table.php` | create categories table.php |
| `003_create_threads_table.php` | create threads table.php |
| `004_create_posts_table.php` | create posts table.php |
| `005_create_outbox_messages_table.php` | create outbox messages table.php |
| `006_create_audit_logs_table.php` | create audit logs table.php |
| `007_create_failed_jobs_table.php` | create failed jobs table.php |
| `008_create_notifications_table.php` | create notifications table.php |
| `009_create_reports_table.php` | create reports table.php |
| `010_create_personal_access_tokens_table.php` | create personal access tokens table.php |
| `011_create_webhooks_table.php` | create webhooks table.php |
| `012_create_polls_table.php` | create polls table.php |
| `013_create_poll_options_table.php` | create poll options table.php |
| `014_create_tags_table.php` | create tags table.php |
| `015_create_thread_tags_table.php` | create thread tags table.php |
| `016_create_conversations_table.php` | create conversations table.php |
| `017_create_conversation_messages_table.php` | create conversation messages table.php |
| `018_create_badges_table.php` | create badges table.php |
| `019_create_user_badges_table.php` | create user badges table.php |
| `020_create_notification_preferences_table.php` | create notification preferences table.php |
| `021_create_votes_table.php` | create votes table.php |
| `022_create_bookmarks_table.php` | create bookmarks table.php |
| `023_create_thread_subscriptions_table.php` | create thread subscriptions table.php |
| `024_create_theme_customizations_table.php` | create theme customizations table.php |
| `025_create_page_layouts_table.php` | create page layouts table.php |
| `026_create_layout_revisions_table.php` | create layout revisions table.php |
| `027_create_password_resets_table.php` | create password resets table.php |
| `028_add_performance_indexes.php` | add performance indexes.php |
| `029_create_system_settings_table.php` | create system settings table.php |
| `030_add_icon_layout_order_to_categories_table.php` | add icon layout order to categories table.php |
| `031_add_demo_user_to_users_table.php` | add demo user to users table.php |
| `032_add_reputation_to_users_table.php` | add reputation to users table.php |
| `033_add_content_to_threads_table.php` | add content to threads table.php |
| `034_reconcile_roles_columns.php` | reconcile roles columns.php |
| `035_create_post_revisions_table.php` | create post revisions table.php |
| `036_reconcile_personal_access_tokens_table.php` | reconcile personal access tokens table.php |
| `037_reconcile_conversation_messages_table.php` | reconcile conversation messages table.php |
| `038_add_reconciled_indexes.php` | add reconciled indexes.php |
| `039_make_conversation_legacy_columns_nullable.php` | make conversation legacy columns nullable.php |
| `040_reconcile_contract_indexes.php` | reconcile contract indexes.php |
| `041_contract_personal_access_tokens_table.php` | contract personal access tokens table.php |
| `042_create_user_two_factor_auth_table.php` | create user two factor auth table.php |
| `043_create_thread_seo_metadata_table.php` | create thread seo metadata table.php |
| `044_create_site_seo_settings_table.php` | create site seo settings table.php |
| `045_create_oauth_identities_table.php` | create oauth identities table.php |
| `046_create_thread_prefixes_table.php` | create thread prefixes table.php |
| `047_create_warning_system_tables.php` | create warning system tables.php |
| `048_create_user_blocks_table.php` | create user blocks table.php |
| `049_create_mal_profiles_table.php` | create mal profiles table.php |
| `050_create_attachments_table.php` | create attachments table.php |
| `051_create_custom_pages_table.php` | create custom pages table.php |
| `052_create_newsletter_tables.php` | create newsletter tables.php |
| `053_create_avatar_frames_table.php` | create avatar frames table.php |
| `054_create_thread_drafts_table.php` | create thread drafts table.php |
| `055_add_read_at_to_conversation_messages_table.php` | add read at to conversation messages table.php |
| `055_add_status_column_to_users_table.php` | add status column to users table.php |
| `062_add_is_active_to_categories_badges_tags.php` | add is active to categories badges tags.php |
| `063_create_category_role_access_table.php` | create category role access table.php |
| `064_add_access_type_to_categories_table.php` | add access type to categories table.php |
| `065_add_image_to_categories_table.php` | add image to categories table.php |
| `2026_08_30_114301_new_migration.php` | new migration.php |

## Kalıcılık ve tutarlılık

- `EntityManager::persist/remove/flush` unit-of-work benzeri bekleyen ekleme/güncelleme/silmeyi uygular; `transactional()` atomik blok sağlar.
- Metadata registry ve PHP attribute'ları tablo/sütun/primary key/version eşleşmesini taşır. `SchemaDriftInspector` uygulama metadata'sı ile şemayı karşılaştırır.
- Domain repository interface'leri Application/HTTP'nin persistence'tan ayrıldığı sınırdır; production adaptörü çoğunlukla `Infrastructure/Persistence/EntityManager*Repository`dir.
- Outbox entity'si ile `OutboxDispatcher/Processor`, DB değişikliği ardından olay dağıtımını güvenilir hale getirmeyi hedefler; delivery job'ları queue üzerinden ilerler.

