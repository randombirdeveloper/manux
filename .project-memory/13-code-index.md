> Son güncelleme: 2026-09-01

# Ayrıntılı Kod İndeksi

Bu envanter, kaynakta bildirilen uygulama tiplerinin tam navigasyon indeksidir. "Public metodlar" alanı doğrudan tek satırdaki bildirimlerden çıkarılmıştır; çok satırlı imzalar veya yalnızca protected/private üyeler için kaynak dosyası açılmalıdır. İş sorumluluğu ve ana bağımlılıklar için önce 02-modules-and-classes.md dosyasına, sonra buradaki kesin dosya yoluna gidin.

## app/Api

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class CategoryResource | app/Api/resources/CategoryResource.php | toArray(Category $category);collection(array $categories) |
| class PostResource | app/Api/resources/PostResource.php | toArray(Post $post);collection(array $posts) |
| class ThreadResource | app/Api/resources/ThreadResource.php | toArray(Thread $thread);collection(array $threads) |
| class UserResource | app/Api/resources/UserResource.php | toArray(User $user);collection(array $users) |

## app/Application

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class OAuthAccountLinker | app/Application/Auth/OAuthAccountLinker.php | authenticate(string $provider, array $profile, ?int $currentUserId = null) |
| interface AiModeratorInterface | app/Application/Contracts/AiModeratorInterface.php | evaluateContent(string $content);isSpam(string $content, float $threshold = 70.0);isToxic(string $content, float $threshold = 60.0);quarantineIfSuspicious(int $postId, string $content) |
| interface AnnouncementRepositoryInterface | app/Application/Contracts/AnnouncementRepositoryInterface.php | getAll();create(array $data);delete(int $id);updateStatus(int $id, bool $isActive) |
| interface AuditReaderInterface | app/Application/Contracts/AuditReaderInterface.php | getLatestLogs(int $limit = 50) |
| interface BackupManagerInterface | app/Application/Contracts/BackupManagerInterface.php | createDatabaseBackup(bool $includeUploads = false);listBackups();getBackupPath(string $filename);deleteBackup(string $filename);getScheduleSettings();updateScheduleSettings(string $schedule, int $retentionDays = 30, bool $includeUploads = false);pruneOldBackups(int $retentionDays = 30);runScheduledBackupIfNeeded() |
| interface BroadcastPublisherInterface | app/Application/Contracts/BroadcastPublisherInterface.php | publish(string $topic, array $data);isEnabled() |
| interface ChatbotNotifierInterface | app/Application/Contracts/ChatbotNotifierInterface.php | notifyNewTopic(string $title, string $url, string $author, string $category);notifyUrgentReport(string $reason, string $reporter, string $targetUrl);sendDiscordEmbed(string $webhookUrl, array $embed);sendTelegramMessage(string $botToken, string $chatId, string $message);getConfig();saveConfig(array $settings) |
| interface DiffRendererInterface | app/Application/Contracts/DiffRendererInterface.php | renderLineDiff(string $oldText, string $newText);renderWordDiff(string $oldText, string $newText) |
| interface DirectMessageManagerInterface | app/Application/Contracts/DirectMessageManagerInterface.php | getConversations(int $userId, int $limit = 20);getMessages(int $conversationId, int $userId, int $limit = 50);sendMessage(int $senderId, int $recipientId, int $conversationId, string $content);markAsRead(int $conversationId, int $userId) |
| interface EntityStoreInterface | app/Application/Contracts/EntityStoreInterface.php | persist(object $entity);remove(object $entity);save(object $entity);delete(object $entity);flush();find(string $entityClass, mixed $id);findOneBy(string $entityClass, array $criteria = []);findAll(string $entityClass, array $criteria = [], array $orderBy = []);findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null);chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []);count(string $entityClass, array $criteria = []);transactional(callable $operation) |
| interface FailedJobRepositoryInterface | app/Application/Contracts/FailedJobRepositoryInterface.php | findById(int $id);findRecent(int $limit);count();save(FailedJob $failedJob);delete(FailedJob $failedJob);purge() |
| interface FirewallManagerInterface | app/Application/Contracts/FirewallManagerInterface.php | getBannedIps();banIp(string $ip, string $reason = '');unbanIp(int $id);getSecurityChecklist() |
| interface GraphQLExecutorInterface | app/Application/Contracts/GraphQLExecutorInterface.php | execute(string $query, array $variables, ServerRequestInterface $request) |
| interface HttpClientInterface | app/Application/Contracts/HttpClientInterface.php | request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10) |
| interface InstantSearchProviderInterface | app/Application/Contracts/InstantSearchProviderInterface.php | search(string $query) |
| interface MaintenanceManagerInterface | app/Application/Contracts/MaintenanceManagerInterface.php | isMaintenanceActive();getMaintenanceMessage();getAllowedIps();updateMaintenance(bool $active, string $message = '', string $allowedIps = '');clearCache();optimizeDatabase();pruneData(string $type) |
| interface MediaManagerInterface | app/Application/Contracts/MediaManagerInterface.php | getMediaFiles();deleteFile(string $fileName);cleanOrphans() |
| interface OAuthIdentityRepositoryInterface | app/Application/Contracts/OAuthIdentityRepositoryInterface.php | findByProviderIdentity(string $provider, string $providerUserId);findByUserAndProvider(int $userId, string $provider);save(OAuthIdentity $identity) |
| interface PageLayoutRepositoryInterface | app/Application/Contracts/PageLayoutRepositoryInterface.php | saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0);getLayoutBySlug(string $slug, string $tenantId = 'default');getAllLayouts(string $tenantId = 'default');deleteLayout(string $slug, string $tenantId = 'default');getRevisions(int $layoutId);getDefaultHomeLayout() |
| interface PrincipalAuthorizationInterface | app/Application/Contracts/PrincipalAuthorizationInterface.php | allows(int $userId, string $permission);roleId(int $userId) |
| interface QueueWorkerHeartbeatInterface | app/Application/Contracts/QueueWorkerHeartbeatInterface.php | record(string $queue, string $status, int $processedJobs, int $memoryBytes);latest() |
| interface ReadinessProbeInterface | app/Application/Contracts/ReadinessProbeInterface.php | checks() |
| interface RealtimeStreamProviderInterface | app/Application/Contracts/RealtimeStreamProviderInterface.php | broadcastEvent(string $channel, string $event, array $data);recordTyping(string $channel, int $userId, string $username);getActiveTypers(string $channel);getChannelHistory(string $channel, int $limit = 20) |
| interface ReportRepositoryInterface | app/Application/Contracts/ReportRepositoryInterface.php | save(Report $report);findById(int $id);findPending() |
| interface RichEditorManagerInterface | app/Application/Contracts/RichEditorManagerInterface.php | handleUpload(array $fileData, ?string $base64Data = null);searchMentions(string $query, int $limit = 8);renderPreview(string $markdown);getEmojiCatalog() |
| interface SchemaDriftInspectorInterface | app/Application/Contracts/SchemaDriftInspectorInterface.php | inspect() |
| interface SearchEngineInterface | app/Application/Contracts/SearchEngineInterface.php | isEnabled();isHealthy();bulkIndex(string $indexName, array $documents);search(string $indexName, string $query, int $limit = 20);delete(string $indexName, string $id);deleteAll(string $indexName) |
| interface SimilarTopicFinderInterface | app/Application/Contracts/SimilarTopicFinderInterface.php | findSimilar(string $title, int $limit = 5);calculateSimilarity(string $source, string $target) |
| interface SpotlightSearchProviderInterface | app/Application/Contracts/SpotlightSearchProviderInterface.php | search(string $query) |
| interface SystemMetricsProviderInterface | app/Application/Contracts/SystemMetricsProviderInterface.php | getMetrics() |
| interface ThemeCustomizationRepositoryInterface | app/Application/Contracts/ThemeCustomizationRepositoryInterface.php | getCustomizations(string $themeName, string $tenantId = 'default');saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default');saveBatch(string $themeName, array $customizations, string $tenantId = 'default');generateCustomCss(string $themeName, string $tenantId = 'default');resetCustomizations(string $themeName, string $tenantId = 'default') |
| interface ThemeMarketplaceProviderInterface | app/Application/Contracts/ThemeMarketplaceProviderInterface.php | isEnabled();getFeaturedThemes();downloadThemePackage(string $slug) |
| interface WebPushDeliveryInterface | app/Application/Contracts/WebPushDeliveryInterface.php | send(string $endpoint, array $keys, array $payload) |
| interface WebPushManagerInterface | app/Application/Contracts/WebPushManagerInterface.php | isEnabled();getPublicKey();subscribe(int $userId, array $subscriptionData);unsubscribe(int $userId, string $endpoint);sendPushNotification(int $userId, string $title, string $body, string $targetUrl = '/');getManifest();getServiceWorkerScript() |
| class CachedForumStatsService | app/Application/Services/CachedForumStatsService.php | __construct(CacheInterface $cache, EntityManager $em);getForumStats();invalidateStats() |

## app/Auth

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| interface OAuthProviderResolverInterface | app/Auth/Contracts/OAuthProviderResolverInterface.php | resolve(string $provider) |
| interface PermissionCheckerInterface | app/Auth/Contracts/PermissionCheckerInterface.php | roleHasPermission(int $roleId, string $permissionSlug) |
| class EmailVerificationManager | app/Auth/EmailVerificationManager.php | __construct(?EntityStoreInterface $em = null);generateVerificationToken(User $user);verifyEmail(string $token) |
| class Gate | app/Auth/Gate.php | definePolicy(string $targetClass, object\|string $policy);allows(User $user, string $ability, object $target);authorize(User $user, string $ability, object $target) |
| class JwtManager | app/Auth/JwtManager.php | __construct(?string $secret = null, int $ttl = 86400);generateToken(int\|string $userId, array $claims = []);validateToken(string $token) |
| class DiscordProvider extends OAuthProvider | app/Auth/OAuth/DiscordProvider.php | — |
| class GitHubProvider extends OAuthProvider | app/Auth/OAuth/GitHubProvider.php | — |
| class GoogleProvider extends OAuthProvider | app/Auth/OAuth/GoogleProvider.php | — |
| class OAuthProvider | app/Auth/OAuth/OAuthProvider.php | __construct(array $config = [], ?HttpClientInterface $httpClient = null);getAuthorizationUrl(string $state, ?string $codeChallenge = null);fetchUserFromCode(string $code, ?string $codeVerifier = null) |
| class PasswordResetManager | app/Auth/PasswordResetManager.php | __construct(?EntityStoreInterface $em = null);createResetToken(string $email);resetPassword(string $token, string $newPassword) |
| class PersonalAccessToken | app/Auth/PersonalAccessToken.php | __construct(?EntityStoreInterface $em = null);createToken(int $userId, string $name = 'default', array $scopes = ['*']);generate(int $userId, array $scopes = ['*']);issueToken(int $userId, string $name, array $scopes = ['*'], ?int $ttlSeconds = 2592000);revokeToken(string $plainTextToken, int $userId);verify(string $plainTextToken, string $hash);verifyToken(string $token) |
| class CategoryPolicy | app/Auth/Policies/CategoryPolicy.php | __construct(?PermissionCheckerInterface $rbac = null);create(User $user, Category $category);update(User $user, Category $category);delete(User $user, Category $category) |
| class PostPolicy | app/Auth/Policies/PostPolicy.php | __construct(?PermissionCheckerInterface $rbac = null);update(User $user, Post $post);delete(User $user, Post $post);report(User $user, Post $post) |
| class ThreadPolicy | app/Auth/Policies/ThreadPolicy.php | __construct(?PermissionCheckerInterface $rbac = null);update(User $user, Thread $thread);delete(User $user, Thread $thread);lock(User $user, Thread $thread) |
| class UserPolicy | app/Auth/Policies/UserPolicy.php | __construct(?PermissionCheckerInterface $rbac = null);ban(User $admin, User $targetUser);editProfile(User $actor, User $targetUser);viewProfile(User $actor, User $targetUser) |
| class RbacEngine implements PermissionCheckerInterface | app/Auth/RbacEngine.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);getGuestRoleId();guestHasPermission(string $permissionSlug);getInheritedRoleIds(int $roleId);roleHasPermission(int $roleId, string $permissionSlug);getPermissionLabel(string $permissionKey, ?string $locale = null);getAllPermissionsGrouped(?string $locale = null) |
| class TotpService | app/Auth/TotpService.php | __construct(?TwoFactorAuthService $service = null);generateSecret();getQrCodeUrl(string $company, string $holder, string $secret);verifyCode(string $secret, string $code);generateRecoveryCodes() |
| interface TwoFactorAuthInterface | app/Auth/TwoFactorAuthInterface.php | generateSecret(int $length = 16);getQrCodeUrl(string $username, string $secret, string $issuer = 'EnterpriseForum');verifyCode(string $secret, string $code, int $discrepancy = 1);generateRecoveryCodes(int $count = 8) |
| class TwoFactorManager implements TwoFactorAuthInterface | app/Auth/TwoFactorManager.php | generateSecret(int $length = 16);getQrCodeUrl(string $username, string $secret, string $issuer = 'EnterpriseForum');verifyCode(string $secret, string $code, int $discrepancy = 1);generateRecoveryCodes(int $count = 8) |

## app/Cache

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class Cache implements CacheInterface | app/Cache/Cache.php | __construct(?string $storageDir = null);tags(array $tags);get(string $key, mixed $default = null);set(string $key, mixed $value, \DateInterval\|int\|null $ttl = null);delete(string $key);clear();flushTags(array $tags);remember(string $key, int $ttl, callable $callback);getMultiple(iterable $keys, mixed $default = null);setMultiple(iterable $values, \DateInterval\|int\|null $ttl = null);deleteMultiple(iterable $keys);has(string $key) |
| final class HybridCacheManager implements CacheInterface | app/Cache/HybridCacheManager.php | __construct(?CacheInterface $persistentL2 = null);tags(array $tags);get(string $key, mixed $default = null);set(string $key, mixed $value, \DateInterval\|int\|null $ttl = null);delete(string $key);clear();flushTags(array $tags);invalidateTags(array $tags);remember(string $key, int $ttl, callable $callback);getMultiple(iterable $keys, mixed $default = null);setMultiple(iterable $values, \DateInterval\|int\|null $ttl = null);deleteMultiple(iterable $keys);has(string $key) |
| class MemcachedCacheDriver implements CacheInterface | app/Cache/MemcachedCacheDriver.php | __construct(array $config = []);tags(array $tags);get(string $key, mixed $default = null);set(string $key, mixed $value, \DateInterval\|int\|null $ttl = null);delete(string $key);clear();flushTags(array $tags);getMultiple(iterable $keys, mixed $default = null);setMultiple(iterable $values, \DateInterval\|int\|null $ttl = null);deleteMultiple(iterable $keys);has(string $key) |
| class Psr6CacheItem implements CacheItemInterface | app/Cache/Psr6CacheItem.php | __construct(string $key, mixed $value, bool $isHit);getKey();get();isHit();set(mixed $value);expiresAt(?\DateTimeInterface $expiration);expiresAfter(\DateInterval\|int\|null $time);getExpiration() |
| class Psr6CachePool implements CacheItemPoolInterface | app/Cache/Psr6CachePool.php | __construct(?CacheInterface $simpleCache = null);getItem(string $key);getItems(array $keys = []);hasItem(string $key);clear();deleteItem(string $key);deleteItems(array $keys);save(CacheItemInterface $item);saveDeferred(CacheItemInterface $item);commit() |
| class RedisCacheDriver implements CacheInterface | app/Cache/RedisCacheDriver.php | __construct(array $config = []);tags(array $tags);get(string $key, mixed $default = null);set(string $key, mixed $value, \DateInterval\|int\|null $ttl = null);delete(string $key);clear();flushTags(array $tags);remember(string $key, int $ttl, callable $callback);getMultiple(iterable $keys, mixed $default = null);setMultiple(iterable $values, \DateInterval\|int\|null $ttl = null);deleteMultiple(iterable $keys);has(string $key) |

## app/Console

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| interface CommandInterface | app/Console/CommandInterface.php | getName();getDescription();execute(array $args) |
| class BackupCommand implements CommandInterface | app/Console/Commands/BackupCommand.php | getName();getDescription();execute(array $args = []) |
| final class CacheClearCommand implements CommandInterface | app/Console/Commands/CacheClearCommand.php | getName();getDescription();execute(array $args) |
| class CompileThemeCssCommand implements CommandInterface | app/Console/Commands/CompileThemeCssCommand.php | __construct(?ThemeCompiler $compiler = null);getName();getDescription();execute(array $args);handle(string $theme = 'default') |
| final class DbMigrateCommand implements CommandInterface | app/Console/Commands/DbMigrateCommand.php | getName();getDescription();execute(array $args) |
| final class DbRollbackCommand implements CommandInterface | app/Console/Commands/DbRollbackCommand.php | getName();getDescription();execute(array $args) |
| final class DbSchemaInspectCommand implements CommandInterface | app/Console/Commands/DbSchemaInspectCommand.php | __construct(private readonly SchemaDriftInspectorInterface $inspector);getName();getDescription();execute(array $args = []);handle(array $args = []) |
| class ExportLayoutCommand implements CommandInterface | app/Console/Commands/ExportLayoutCommand.php | __construct(?LayoutManager $layoutManager = null);getName();getDescription();execute(array $args);handle(string $slug, string $targetPath) |
| class GenerateApiDocsCommand implements CommandInterface | app/Console/Commands/GenerateApiDocsCommand.php | getName();getDescription();execute(array $args) |
| class ImportLayoutCommand implements CommandInterface | app/Console/Commands/ImportLayoutCommand.php | __construct(?LayoutManager $layoutManager = null);getName();getDescription();execute(array $args);handle(string $filePath) |
| class MakeControllerCommand implements CommandInterface | app/Console/Commands/MakeControllerCommand.php | getName();getDescription();execute(array $args);index(Psr7Request \$request) |
| class MakeEntityCommand implements CommandInterface | app/Console/Commands/MakeEntityCommand.php | getName();getDescription();execute(array $args) |
| class MakeMigrationCommand implements CommandInterface | app/Console/Commands/MakeMigrationCommand.php | getName();getDescription();execute(array $args) |
| class PluginCommand implements CommandInterface | app/Console/Commands/PluginCommand.php | getName();getDescription();execute(array $args) |
| class QueueRetryCommand implements CommandInterface | app/Console/Commands/QueueRetryCommand.php | __construct(Connection $connection, private JobSerializerInterface $serializer);getName();getDescription();execute(array $args) |
| class QueueWorkCommand implements CommandInterface | app/Console/Commands/QueueWorkCommand.php | __construct(QueueInterface $queue);getName();getDescription();execute(array $args) |
| class SearchReindexCommand implements CommandInterface | app/Console/Commands/SearchReindexCommand.php | __construct(SearchManager $search, EntityManager $em);getName();getDescription();execute(array $args) |
| final class SeedCommand implements CommandInterface | app/Console/Commands/SeedCommand.php | getName();getDescription();execute(array $args = []) |
| class Kernel | app/Console/Kernel.php | __construct(Container\|Translator\|null $container = null, ?Translator $translator = null);handle(array $argv) |

## app/Controllers

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AuthController extends AuthWebController | app/Controllers/AuthController.php | loginForm(\App\Http\Psr7Request $request) |
| class HomeController | app/Controllers/HomeController.php | index(Psr7Request $request) |
| class ThreadController extends ThreadWebController | app/Controllers/ThreadController.php | — |

## app/Core

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class App | app/Core/App.php | __construct(Container $container, ?Translator $translator = null, ?Pipeline $pipeline = null, ?Router $router = null);handle(ServerRequestInterface $request);getContainer();getTranslator();getPipeline();getRouter() |
| class Config | app/Core/Config.php | load(string $configDir);get(string $key, mixed $default = null);set(string $key, mixed $value) |
| class Container implements ContainerInterface | app/Core/Container.php | __construct();getInstance();setInstance(?Container $container);bind(string $abstract, mixed $concrete = null);singleton(string $abstract, mixed $concrete = null);instance(string $abstract, mixed $instance);get(string $id);has(string $id) |
| class FeatureFlags | app/Core/FeatureFlags.php | isEnabled(string $flagName, ?int $userId = null);setFlag(string $flagName, bool\|callable $value) |
| class OpenApiGenerator implements OpenApiGeneratorInterface | app/Core/OpenApiGenerator.php | __construct(string $title = 'Enterprise Forum API', string $version = '2.0.0');generateSpecArray();generateJson() |
| interface OpenApiGeneratorInterface | app/Core/OpenApiGeneratorInterface.php | generateSpecArray();generateJson() |
| abstract class ServiceProvider | app/Core/ServiceProvider.php | __construct(Container $container);boot() |
| trait SingletonTrait | app/Core/SingletonTrait.php | getInstance();setInstance(?object $instance);clearInstance() |

## app/Cqrs

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class CommandBus | app/Cqrs/CommandBus.php | __construct(?Container $container = null, ?EntityStoreInterface $em = null, ?Logger $logger = null);register(string $commandClass, string\|callable\|object $handler);dispatch(object $command) |
| interface CommandHandlerInterface | app/Cqrs/CommandHandlerInterface.php | handle(object $command) |
| class CreateBadgeCommand | app/Cqrs/Commands/Badge/CreateBadgeCommand.php | — |
| class CreateBadgeHandler implements CommandHandlerInterface | app/Cqrs/Commands/Badge/CreateBadgeHandler.php | __construct(?BadgeRepositoryInterface $badges = null, ?Validator $validator = null);handle(object $command) |
| class DeleteBadgeCommand | app/Cqrs/Commands/Badge/DeleteBadgeCommand.php | — |
| class DeleteBadgeHandler implements CommandHandlerInterface | app/Cqrs/Commands/Badge/DeleteBadgeHandler.php | __construct(?BadgeRepositoryInterface $badges = null);handle(object $command) |
| class UpdateBadgeCommand | app/Cqrs/Commands/Badge/UpdateBadgeCommand.php | — |
| class UpdateBadgeHandler implements CommandHandlerInterface | app/Cqrs/Commands/Badge/UpdateBadgeHandler.php | __construct(?BadgeRepositoryInterface $badges = null, ?Validator $validator = null);handle(object $command) |
| class BanUserCommand | app/Cqrs/Commands/BanUserCommand.php | — |
| class BanUserHandler implements CommandHandlerInterface | app/Cqrs/Commands/BanUserHandler.php | __construct(?EntityStoreInterface $em = null);handle(object $command) |
| class ToggleBookmarkCommand | app/Cqrs/Commands/Bookmark/ToggleBookmarkCommand.php | — |
| class ToggleBookmarkHandler implements CommandHandlerInterface | app/Cqrs/Commands/Bookmark/ToggleBookmarkHandler.php | __construct(?BookmarkRepositoryInterface $bookmarks = null);handle(object $command) |
| class CreateCategoryCommand | app/Cqrs/Commands/Category/CreateCategoryCommand.php | — |
| class CreateCategoryHandler implements CommandHandlerInterface | app/Cqrs/Commands/Category/CreateCategoryHandler.php | __construct(?CategoryRepositoryInterface $categories = null, ?Validator $validator = null);handle(object $command) |
| class DeleteCategoryCommand | app/Cqrs/Commands/Category/DeleteCategoryCommand.php | — |
| class DeleteCategoryHandler implements CommandHandlerInterface | app/Cqrs/Commands/Category/DeleteCategoryHandler.php | __construct(?CategoryRepositoryInterface $categories = null);handle(object $command) |
| class UpdateCategoryCommand | app/Cqrs/Commands/Category/UpdateCategoryCommand.php | — |
| class UpdateCategoryHandler implements CommandHandlerInterface | app/Cqrs/Commands/Category/UpdateCategoryHandler.php | __construct(?CategoryRepositoryInterface $categories = null, ?Validator $validator = null);handle(object $command) |
| class SendMessageCommand | app/Cqrs/Commands/Conversation/SendMessageCommand.php | — |
| class SendMessageHandler implements CommandHandlerInterface | app/Cqrs/Commands/Conversation/SendMessageHandler.php | handle(object $command) |
| class StartConversationCommand | app/Cqrs/Commands/Conversation/StartConversationCommand.php | — |
| class StartConversationHandler implements CommandHandlerInterface | app/Cqrs/Commands/Conversation/StartConversationHandler.php | handle(object $command) |
| class CreatePostCommand | app/Cqrs/Commands/CreatePostCommand.php | — |
| class CreatePostHandler implements CommandHandlerInterface | app/Cqrs/Commands/CreatePostHandler.php | __construct(?EntityStoreInterface $em = null, ?Validator $validator = null);handle(object $command) |
| class CreateThreadCommand | app/Cqrs/Commands/CreateThreadCommand.php | — |
| class CreateThreadHandler implements CommandHandlerInterface | app/Cqrs/Commands/CreateThreadHandler.php | __construct(?EntityStoreInterface $em = null, ?Validator $validator = null, ?OutboxDispatcher $outbox = null);handle(object $command) |
| class LockThreadCommand | app/Cqrs/Commands/LockThreadCommand.php | — |
| class LockThreadHandler implements CommandHandlerInterface | app/Cqrs/Commands/LockThreadHandler.php | __construct(?EntityStoreInterface $em = null);handle(object $command) |
| class MarkAllNotificationsReadCommand | app/Cqrs/Commands/Notification/MarkAllNotificationsReadCommand.php | — |
| class MarkAllNotificationsReadHandler implements CommandHandlerInterface | app/Cqrs/Commands/Notification/MarkAllNotificationsReadHandler.php | __construct(?NotificationRepositoryInterface $notifications = null);handle(object $command) |
| class MarkNotificationReadCommand | app/Cqrs/Commands/Notification/MarkNotificationReadCommand.php | — |
| class MarkNotificationReadHandler implements CommandHandlerInterface | app/Cqrs/Commands/Notification/MarkNotificationReadHandler.php | __construct(?NotificationRepositoryInterface $notifications = null);handle(object $command) |
| class CreateRoleCommand | app/Cqrs/Commands/Role/CreateRoleCommand.php | — |
| class CreateRoleHandler implements CommandHandlerInterface | app/Cqrs/Commands/Role/CreateRoleHandler.php | __construct(?RoleRepositoryInterface $roles = null, ?Validator $validator = null);handle(object $command) |
| class DeleteRoleCommand | app/Cqrs/Commands/Role/DeleteRoleCommand.php | — |
| class DeleteRoleHandler implements CommandHandlerInterface | app/Cqrs/Commands/Role/DeleteRoleHandler.php | __construct(?RoleRepositoryInterface $roles = null);handle(object $command) |
| class UpdateRoleCommand | app/Cqrs/Commands/Role/UpdateRoleCommand.php | — |
| class UpdateRoleHandler implements CommandHandlerInterface | app/Cqrs/Commands/Role/UpdateRoleHandler.php | __construct(?RoleRepositoryInterface $roles = null, ?Validator $validator = null);handle(object $command) |
| class UpdateSettingsCommand | app/Cqrs/Commands/Settings/UpdateSettingsCommand.php | — |
| class UpdateSettingsHandler implements CommandHandlerInterface | app/Cqrs/Commands/Settings/UpdateSettingsHandler.php | __construct(?SettingsRepositoryInterface $settings = null, ?Validator $validator = null);handle(object $command) |
| class ToggleSubscriptionCommand | app/Cqrs/Commands/Subscription/ToggleSubscriptionCommand.php | — |
| class ToggleSubscriptionHandler implements CommandHandlerInterface | app/Cqrs/Commands/Subscription/ToggleSubscriptionHandler.php | __construct(?SubscriptionRepositoryInterface $subscriptions = null);handle(object $command) |
| class CreateTagCommand | app/Cqrs/Commands/Tag/CreateTagCommand.php | — |
| class CreateTagHandler implements CommandHandlerInterface | app/Cqrs/Commands/Tag/CreateTagHandler.php | __construct(?TagRepositoryInterface $tags = null, ?Validator $validator = null);handle(object $command) |
| class DeleteTagCommand | app/Cqrs/Commands/Tag/DeleteTagCommand.php | — |
| class DeleteTagHandler implements CommandHandlerInterface | app/Cqrs/Commands/Tag/DeleteTagHandler.php | __construct(?TagRepositoryInterface $tags = null);handle(object $command) |
| class UpdateTagCommand | app/Cqrs/Commands/Tag/UpdateTagCommand.php | — |
| class UpdateTagHandler implements CommandHandlerInterface | app/Cqrs/Commands/Tag/UpdateTagHandler.php | __construct(?TagRepositoryInterface $tags = null, ?Validator $validator = null);handle(object $command) |
| class CreateThreadPrefixCommand | app/Cqrs/Commands/ThreadPrefix/CreateThreadPrefixCommand.php | — |
| class CreateThreadPrefixHandler implements CommandHandlerInterface | app/Cqrs/Commands/ThreadPrefix/CreateThreadPrefixHandler.php | handle(object $command) |
| class DeleteThreadPrefixCommand | app/Cqrs/Commands/ThreadPrefix/DeleteThreadPrefixCommand.php | — |
| class DeleteThreadPrefixHandler implements CommandHandlerInterface | app/Cqrs/Commands/ThreadPrefix/DeleteThreadPrefixHandler.php | handle(object $command) |
| class UpdateThreadPrefixCommand | app/Cqrs/Commands/ThreadPrefix/UpdateThreadPrefixCommand.php | — |
| class UpdateThreadPrefixHandler implements CommandHandlerInterface | app/Cqrs/Commands/ThreadPrefix/UpdateThreadPrefixHandler.php | handle(object $command) |
| class CreateTokenCommand | app/Cqrs/Commands/Token/CreateTokenCommand.php | — |
| class CreateTokenHandler implements CommandHandlerInterface | app/Cqrs/Commands/Token/CreateTokenHandler.php | __construct(?TokenRepositoryInterface $tokens = null, ?Validator $validator = null);handle(object $command) |
| class RevokeTokenCommand | app/Cqrs/Commands/Token/RevokeTokenCommand.php | — |
| class RevokeTokenHandler implements CommandHandlerInterface | app/Cqrs/Commands/Token/RevokeTokenHandler.php | __construct(?TokenRepositoryInterface $tokens = null);handle(object $command) |
| class CastVoteCommand | app/Cqrs/Commands/Vote/CastVoteCommand.php | — |
| class CastVoteHandler implements CommandHandlerInterface | app/Cqrs/Commands/Vote/CastVoteHandler.php | __construct(?VoteRepositoryInterface $votes = null);handle(object $command) |
| class OutboxDispatcher | app/Cqrs/Outbox/OutboxDispatcher.php | __construct(?EntityStoreInterface $em = null);dispatch(object $event) |
| class OutboxProcessor | app/Cqrs/Outbox/OutboxProcessor.php | __construct(?EntityStoreInterface $em = null, ?EventDispatcher $eventDispatcher = null);processPending(int $batchSize = 50) |
| class ThreadProjectionHandler | app/Cqrs/Projections/ThreadProjectionHandler.php | __construct(EntityStoreInterface $em, CacheInterface $cache);onThreadCreated(ThreadCreatedEvent $event);onPostCreated(PostCreatedEvent $event) |
| class GetAvailableBadgesHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetAvailableBadgesHandler.php | __construct(?BadgeRepositoryInterface $badges = null);handle(object $query) |
| class GetAvailableBadgesQuery | app/Cqrs/Queries/GetAvailableBadgesQuery.php | — |
| class GetCategoryListHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetCategoryListHandler.php | __construct(?CategoryRepositoryInterface $categories = null);handle(object $query) |
| class GetCategoryListQuery | app/Cqrs/Queries/GetCategoryListQuery.php | — |
| class GetConversationMessagesHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetConversationMessagesHandler.php | __construct(?EntityStoreInterface $em = null);handle(object $query) |
| class GetConversationMessagesQuery | app/Cqrs/Queries/GetConversationMessagesQuery.php | — |
| class GetPopularTagsHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetPopularTagsHandler.php | __construct(?TagRepositoryInterface $tags = null);handle(object $query) |
| class GetPopularTagsQuery | app/Cqrs/Queries/GetPopularTagsQuery.php | — |
| class GetThreadDetailHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetThreadDetailHandler.php | __construct(?EntityStoreInterface $em = null);handle(object $query) |
| class GetThreadDetailQuery | app/Cqrs/Queries/GetThreadDetailQuery.php | — |
| class GetThreadListHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetThreadListHandler.php | __construct(?EntityStoreInterface $em = null);handle(object $query) |
| class GetThreadListQuery | app/Cqrs/Queries/GetThreadListQuery.php | — |
| class GetUserConversationsHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetUserConversationsHandler.php | __construct(?ConversationRepositoryInterface $conversations = null);handle(object $query) |
| class GetUserConversationsQuery | app/Cqrs/Queries/GetUserConversationsQuery.php | — |
| class GetUserNotificationsHandler implements QueryHandlerInterface | app/Cqrs/Queries/GetUserNotificationsHandler.php | __construct(?NotificationRepositoryInterface $notifications = null);handle(object $query) |
| class GetUserNotificationsQuery | app/Cqrs/Queries/GetUserNotificationsQuery.php | — |
| class QueryBus | app/Cqrs/QueryBus.php | __construct(?Container $container = null);register(string $queryClass, string\|callable\|object $handler);ask(object $query) |
| interface QueryHandlerInterface | app/Cqrs/QueryHandlerInterface.php | handle(object $query) |

## app/Database

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class Column | app/Database/Attributes/Column.php | — |
| class Entity | app/Database/Attributes/Entity.php | __construct(public string $table = '') |
| class PrimaryKey | app/Database/Attributes/PrimaryKey.php | __construct(public string $strategy = 'auto') |
| class SoftDeletable | app/Database/Attributes/SoftDeletable.php | __construct(public string $column = 'deleted_at') |
| class Translatable | app/Database/Attributes/Translatable.php | __construct(public string $fallbackLocale = 'en') |
| class Version | app/Database/Attributes/Version.php | — |
| class Connection | app/Database/Connection.php | __construct(array\|MemoryPdo\|PDO $config = []);getPdo();beginTransaction();commit();rollBack();inTransaction();acquireLock(string $name = 'migration_lock', int $timeout = 10);releaseLock(string $name = 'migration_lock') |
| class ConnectionRetryHandler | app/Database/ConnectionRetryHandler.php | executeWithRetry(callable $operation, int $maxRetries = 3, int $usleepMs = 50000) |
| class EntityManager implements EntityStoreInterface | app/Database/EntityManager.php | __construct(?Connection $connection = null, ?EntityMetadataRegistry $metadataRegistry = null);clearIdentityMap();getConnection();persist(object $entity);remove(object $entity);save(object $entity);delete(object $entity);flush();find(string $entityClass, mixed $id);findOneBy(string $entityClass, array $criteria = []);findAll(string $entityClass, array $criteria = [], array $orderBy = []);count(string $entityClass, array $criteria = []);transactional(callable $operation);chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []);findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null) |
| class MemoryPdo | app/Database/MemoryPdo.php | __construct(?string $storageFile = null);getAttribute(int $attribute);quote(string $string, int $type = PDO::PARAM_STR);exec(string $statement);prepare(string $statement);__construct(MemoryPdo $pdo, string $tableName, array $cols);execute(array $params = []);__construct(MemoryPdo $pdo, string $tableName, string $sql, ?string $selectedCol = null);execute(array $params = []);__construct(MemoryPdo $pdo, string $tableName);execute(array $params = []);__construct(MemoryPdo $pdo, string $tableName);execute(array $params = []);query(string $statement);beginTransaction();commit();rollBack();inTransaction();lastInsertId();incrementLastInsertId();addRow(string $table, array $row);getRows(string $table);setRows(string $table, array $rows) |
| class MemoryPdoStatement | app/Database/MemoryPdoStatement.php | __construct(array $results = [], int $affectedRows = 0, ?string $selectedColumn = null);execute(array $params = []);bindValue(string\|int $param, mixed $value, int $type = PDO::PARAM_STR);bindParam(string\|int $param, mixed &$var, int $type = PDO::PARAM_STR, int $maxLength = 0, mixed $driverOptions = null);fetchAll(int $mode = PDO::FETCH_ASSOC);fetch(int $mode = PDO::FETCH_DEFAULT);fetchColumn(int $column = 0);rowCount() |
| abstract class Migration | app/Database/Migration.php | — |
| final class MigrationDatabase | app/Database/MigrationDatabase.php | __construct(private readonly PDO\|MemoryPdo $database);getAttribute(int $attribute);exec(string $statement);prepare(string $query, array $options = []);query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs);lastInsertId(?string $name = null) |
| class MigrationRunner | app/Database/MigrationRunner.php | __construct(?Connection $connection = null, ?string $migrationsDir = null);runUp();rollback() |
| class Blueprint | app/Database/Schema/Blueprint.php | __construct(string $table);getTable();ifNotExists(bool $value = true);isIfNotExists();getEngine();getCharset();getCollation();id(string $column = 'id');bigId(string $column = 'id');string(string $column, int $length = 255);text(string $column);integer(string $column);bigInteger(string $column);tinyInteger(string $column);boolean(string $column);dateTime(string $column);timestamp(string $column);timestamps();decimal(string $column, int $precision = 8, int $scale = 2);double(string $column);json(string $column);addColumn(string $name, string $type, ?int $length = null);addColumns(array $definitions);primary(array\|string $columns, ?string $name = null);unique(array\|string $columns, ?string $name = null);index(array\|string $columns, ?string $name = null);foreign(string $column);getColumns();getPrimaryKeys();getUniques();getIndexes();getForeignKeys() |
| class ColumnDefinition | app/Database/Schema/ColumnDefinition.php | __construct(string $name, string $type, ?int $length = null);nullable(bool $value = true);default(mixed $value);autoIncrement(bool $value = true);primary(bool $value = true);unique(bool $value = true);unsigned(bool $value = true);comment(string $comment) |
| class ForeignKeyDefinition | app/Database/Schema/ForeignKeyDefinition.php | __construct(string $column);references(string $column);on(string $table);onDelete(string $action);onUpdate(string $action) |
| class Grammar | app/Database/Schema/Grammar.php | compileCreateTable(Blueprint $blueprint, string $driver) |
| class Schema | app/Database/Schema/Schema.php | __construct(object $pdo, ?Grammar $grammar = null);create(string $table, callable $callback);drop(string $table);dropIfExists(string $table);table(string $table, callable $callback);getDriver() |
| abstract class Seeder | app/Database/Seeder.php | — |

## app/Domain

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AuditLog | app/Domain/Entities/AuditLog.php | __construct() |
| class Badge | app/Domain/Entities/Badge.php | __construct() |
| class Bookmark | app/Domain/Entities/Bookmark.php | __construct() |
| class Category | app/Domain/Entities/Category.php | __construct() |
| class CategoryRoleAccess | app/Domain/Entities/CategoryRoleAccess.php | __construct() |
| class Conversation | app/Domain/Entities/Conversation.php | __construct() |
| class ConversationMessage | app/Domain/Entities/ConversationMessage.php | __construct() |
| class FailedJob | app/Domain/Entities/FailedJob.php | __construct() |
| class LayoutRevision | app/Domain/Entities/LayoutRevision.php | __construct() |
| class NotificationEntity | app/Domain/Entities/NotificationEntity.php | __construct() |
| class NotificationPreference | app/Domain/Entities/NotificationPreference.php | — |
| final class OAuthIdentity | app/Domain/Entities/OAuthIdentity.php | __construct() |
| class OutboxMessage | app/Domain/Entities/OutboxMessage.php | __construct();getEventType();setEventType(string $eventType) |
| class PageLayout | app/Domain/Entities/PageLayout.php | __construct() |
| class PasswordReset | app/Domain/Entities/PasswordReset.php | __construct() |
| class Permission | app/Domain/Entities/Permission.php | __construct() |
| class PersonalAccessTokenEntity | app/Domain/Entities/PersonalAccessTokenEntity.php | __construct() |
| class Poll | app/Domain/Entities/Poll.php | __construct() |
| class PollOption | app/Domain/Entities/PollOption.php | — |
| class Post | app/Domain/Entities/Post.php | __construct();getContent();setContent(string $content);getIsSolution();setIsSolution(bool $is_solution) |
| class PostRevision | app/Domain/Entities/PostRevision.php | __construct() |
| class Report | app/Domain/Entities/Report.php | __construct() |
| class Role | app/Domain/Entities/Role.php | __construct();getBadgeData();getBadgeDesign() |
| class RolePermission | app/Domain/Entities/RolePermission.php | — |
| class SystemSetting | app/Domain/Entities/SystemSetting.php | __construct() |
| class Tag | app/Domain/Entities/Tag.php | __construct() |
| class ThemeCustomization | app/Domain/Entities/ThemeCustomization.php | __construct() |
| class Thread | app/Domain/Entities/Thread.php | __construct();getIsLocked();setIsLocked(bool $is_locked);getDeletedAt();setDeletedAt(?string $deleted_at) |
| class ThreadPrefix | app/Domain/Entities/ThreadPrefix.php | __construct() |
| class ThreadSubscription | app/Domain/Entities/ThreadSubscription.php | __construct() |
| class ThreadTag | app/Domain/Entities/ThreadTag.php | — |
| class User | app/Domain/Entities/User.php | __construct();getStatus();setStatus(int\|UserStatus $status);isActive();isPending();isSuspended();isBanned() |
| class UserBadge | app/Domain/Entities/UserBadge.php | __construct() |
| class Vote | app/Domain/Entities/Vote.php | __construct() |
| class Webhook | app/Domain/Entities/Webhook.php | __construct() |
| enum RoleBadgePreset: string | app/Domain/Enums/RoleBadgePreset.php | label();styles();options() |
| enum SocialPlatform: string | app/Domain/Enums/SocialPlatform.php | label();iconClass();color();textColor();isValid(string $value);fromSafe(string $value);options() |
| enum ThreadPrefixIcon: string | app/Domain/Enums/ThreadPrefixIcon.php | label();options() |
| enum UserStatus: int | app/Domain/Enums/UserStatus.php | label();canLogin();fromValue(int\|string\|bool\|self $value);values() |
| interface DomainEventInterface extends StoppableEventInterface | app/Domain/Events/DomainEventInterface.php | getEventName();getOccurredOn() |
| class PostCreatedEvent implements DomainEventInterface | app/Domain/Events/PostCreatedEvent.php | getEventName();getOccurredOn();isPropagationStopped() |
| class ThreadLockedEvent implements DomainEventInterface | app/Domain/Events/ThreadLockedEvent.php | getEventName();getOccurredOn();isPropagationStopped() |
| class UserBannedEvent implements DomainEventInterface | app/Domain/Events/UserBannedEvent.php | getEventName();getOccurredOn();isPropagationStopped() |
| class UserRegisteredEvent implements DomainEventInterface | app/Domain/Events/UserRegisteredEvent.php | getEventName();getOccurredOn();isPropagationStopped() |
| class VoteReceivedEvent implements DomainEventInterface | app/Domain/Events/VoteReceivedEvent.php | getEventName();getOccurredOn();isPropagationStopped() |
| interface AuditLogRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/AuditLogRepositoryInterface.php | findByUser(int $userId, int $limit = 50, int $offset = 0);findByEntity(string $entityType, string $entityId);countAll() |
| interface BadgeRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/BadgeRepositoryInterface.php | findByMinReputation(int $reputation);findByUser(int $userId) |
| interface BookmarkRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/BookmarkRepositoryInterface.php | findByUser(int $userId, int $limit = 20, int $offset = 0);existsForUser(int $userId, int $threadId) |
| interface CategoryRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/CategoryRepositoryInterface.php | findBySlug(string $slug) |
| interface ConversationRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/ConversationRepositoryInterface.php | findByUser(int $userId, int $limit = 20, int $offset = 0);findByParticipants(int $userOneId, int $userTwoId) |
| interface NotificationRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/NotificationRepositoryInterface.php | findUnreadByUser(int $userId, int $limit = 50);markAsRead(int $notificationId);markAllAsReadForUser(int $userId);countUnreadByUser(int $userId) |
| interface PermissionRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/PermissionRepositoryInterface.php | findBySlug(string $slug);findByRole(int $roleId) |
| interface PostRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/PostRepositoryInterface.php | findByThread(int $threadId, int $limit = 50, int $offset = 0);findByUser(int $userId, int $limit = 20) |
| interface QueueRepositoryInterface | app/Domain/Repositories/QueueRepositoryInterface.php | countPending(string $queue = 'default');countFailed();recentFailed(int $limit = 50, int $offset = 0);deleteFailed(int $id);purgeQueue(string $queue = 'default') |
| interface RepositoryInterface | app/Domain/Repositories/RepositoryInterface.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity) |
| interface RoleRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/RoleRepositoryInterface.php | findByCode(string $code);findSystemRoles();findDefaultRole() |
| interface SettingsRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/SettingsRepositoryInterface.php | findByKey(string $keyName);upsert(string $keyName, string $value);allAsMap() |
| interface SubscriptionRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/SubscriptionRepositoryInterface.php | findByUser(int $userId, int $limit = 20, int $offset = 0);existsForUser(int $userId, int $threadId);subscribersOfThread(int $threadId) |
| interface TagRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/TagRepositoryInterface.php | findBySlug(string $slug);findPopular(int $limit = 20) |
| interface ThreadPrefixRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/ThreadPrefixRepositoryInterface.php | findBySlug(string $slug);findForCategory(int $categoryId, ?int $roleId = null);saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []);getCategoryIds(int $prefixId);getRoleIds(int $prefixId) |
| interface ThreadRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/ThreadRepositoryInterface.php | findBySlug(string $slug);findByCategory(int $categoryId, int $limit = 20, int $offset = 0);findLatest(int $limit = 10);incrementViews(int $threadId) |
| interface TokenRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/TokenRepositoryInterface.php | findByTokenHash(string $tokenHash);findActiveByUser(int $userId);revokeAllForUser(int $userId) |
| interface UserRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/UserRepositoryInterface.php | findByEmail(string $email);findByUsername(string $username) |
| interface VoteRepositoryInterface extends RepositoryInterface | app/Domain/Repositories/VoteRepositoryInterface.php | findByUserAndTarget(int $userId, string $votableType, int $votableId);sumByTarget(string $votableType, int $votableId) |
| abstract class AbstractSpecification implements SpecificationInterface | app/Domain/Specifications/AbstractSpecification.php | and(SpecificationInterface $other);or(SpecificationInterface $other);not() |
| final class ActiveThreadSpecification extends AbstractSpecification | app/Domain/Specifications/ActiveThreadSpecification.php | isSatisfiedBy(object $candidate) |
| final class AndSpecification extends AbstractSpecification | app/Domain/Specifications/AndSpecification.php | isSatisfiedBy(object $candidate) |
| final class NotSpecification extends AbstractSpecification | app/Domain/Specifications/NotSpecification.php | __construct(private SpecificationInterface $spec);isSatisfiedBy(object $candidate) |
| final class OrSpecification extends AbstractSpecification | app/Domain/Specifications/OrSpecification.php | isSatisfiedBy(object $candidate) |
| final class SpamPostSpecification extends AbstractSpecification | app/Domain/Specifications/SpamPostSpecification.php | __construct(int $maxLinks = 3);isSatisfiedBy(object $candidate) |
| interface SpecificationInterface | app/Domain/Specifications/SpecificationInterface.php | isSatisfiedBy(object $candidate);and(SpecificationInterface $other);or(SpecificationInterface $other);not() |
| trait TranslatableTrait | app/Domain/TranslatableTrait.php | setTranslation(string $field, string $locale, string $value);getTranslation(string $field, ?string $locale = null, string $fallbackLocale = 'en');getTranslations(string $field) |
| final class Email | app/Domain/ValueObjects/Email.php | __construct(string $value);getValue();getDomain();equals(self $other);__toString() |
| final class PostContent | app/Domain/ValueObjects/PostContent.php | __construct(string $content, int $minLength = 3, int $maxLength = 50000);getRaw();getSanitized();equals(self $other);__toString() |
| final class ReputationPoints | app/Domain/ValueObjects/ReputationPoints.php | __construct(int $points);add(int $amount);subtract(int $amount);getValue();equals(self $other);__toString() |
| final class RoleBadgeDesign implements JsonSerializable | app/Domain/ValueObjects/RoleBadgeDesign.php | isCustomHtmlMode();getRenderedHtml(string $roleName = '');getComputedBackground();toCssInlineStyle();getIconClass();toArray();jsonSerialize();toJson();fromJson(string\|array $data) |
| final class Slug | app/Domain/ValueObjects/Slug.php | __construct(string $title);slugify(string $text);getValue();equals(self $other);__toString() |

## app/Events

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| interface AsyncListenerInterface | app/Events/AsyncListenerInterface.php | queue(object $event) |
| class EventDispatcher implements EventDispatcherInterface | app/Events/EventDispatcher.php | listen(string $eventClass, callable $listener);dispatch(object $event) |
| class Hook | app/Events/Hook.php | addAction(string $tag, callable $callback, int $priority = 10);doAction(string $tag, mixed ...$args);addFilter(string $tag, callable $callback, int $priority = 10);applyFilters(string $tag, mixed $value, mixed ...$args);clearHooks() |
| class HookBus implements HookBusInterface | app/Events/HookBus.php | addAction(string $tag, callable $callback, int $priority = 10);doAction(string $tag, mixed ...$args);addFilter(string $tag, callable $callback, int $priority = 10);applyFilters(string $tag, mixed $value, mixed ...$args);clearHooks() |
| interface HookBusInterface | app/Events/HookBusInterface.php | addAction(string $tag, callable $callback, int $priority = 10);doAction(string $tag, mixed ...$args);addFilter(string $tag, callable $callback, int $priority = 10);applyFilters(string $tag, mixed $value, mixed ...$args);clearHooks() |
| class NotificationSubscriber | app/Events/Subscribers/NotificationSubscriber.php | __construct(?NotificationManager $notifications = null);subscribe(EventDispatcher $dispatcher);onPostCreated(PostCreatedEvent $event);onUserBanned(UserBannedEvent $event) |
| class ReputationSubscriber | app/Events/Subscribers/ReputationSubscriber.php | __construct(?ReputationEngine $engine = null);getEngine();subscribe(EventDispatcher $dispatcher);onThreadCreated(ThreadCreatedEvent $event);onPostCreated(PostCreatedEvent $event) |
| class SearchIndexSubscriber | app/Events/Subscribers/SearchIndexSubscriber.php | __construct(?SearchManager $search = null);subscribe(EventDispatcher $dispatcher);onThreadCreated(ThreadCreatedEvent $event) |
| class ThreadCreatedEvent | app/Events/ThreadCreatedEvent.php | — |
| class UiHookRenderer | app/Events/UiHookRenderer.php | __construct(?HookBusInterface $hookBus = null);render(string $hookName, mixed ...$args) |

## app/Exceptions

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AppException extends Exception | app/Exceptions/AppException.php | __construct(string $message = "", int $code = 0, ?Throwable $previous = null, array $context = []);getContext() |
| final class ExceptionHandler | app/Exceptions/ExceptionHandler.php | handle(Throwable $exception, ?ServerRequestInterface $request = null) |
| class ForbiddenException extends HttpException | app/Exceptions/ForbiddenException.php | __construct(string $message = "Forbidden", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = []) |
| class GlobalErrorHandler | app/Exceptions/GlobalErrorHandler.php | register(?Logger $logger = null, ?ExceptionHandler $exceptionHandler = null);handleError(int $severity, string $message, string $file = '', int $line = 0);handleException(Throwable $exception);handleShutdown();logException(Throwable $exception);renderResponse(Throwable $exception) |
| class HttpException extends AppException | app/Exceptions/HttpException.php | getStatusCode();getHeaders() |
| class NotFoundException extends HttpException | app/Exceptions/NotFoundException.php | __construct(string $message = "Resource not found", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = []) |
| final class OAuthAuthenticationException extends RuntimeException | app/Exceptions/OAuthAuthenticationException.php | — |
| class PersistenceException extends AppException | app/Exceptions/PersistenceException.php | — |
| class RateLimitExceededException extends HttpException | app/Exceptions/RateLimitExceededException.php | __construct(int $retryAfter = 60, string $message = "Too Many Requests", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = []) |
| final class RouteBindingException extends HttpException | app/Exceptions/RouteBindingException.php | __construct(string $message) |
| final class SecurityConfigurationException extends RuntimeException | app/Exceptions/SecurityConfigurationException.php | — |
| final class SeedConfigurationException extends RuntimeException | app/Exceptions/SeedConfigurationException.php | — |
| class UnauthorizedException extends HttpException | app/Exceptions/UnauthorizedException.php | __construct(string $message = "Unauthenticated", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = []) |
| class ValidationException extends HttpException | app/Exceptions/ValidationException.php | __construct(array $errors = [], string $message = "The given data was invalid.", int $code = 0, ?Throwable $previous = null, array $headers = [], array $context = []);getErrors() |

## app/Form

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class FormBuilder | app/Form/FormBuilder.php | __construct(string $action = '', string $method = 'POST', array $attributes = []);create(string $action = '', string $method = 'POST', array $attributes = []);setSubmitLabel(string $label);setSubmitClass(string $class);setWrapForm(bool $wrap);add(string $type, string $name, array $options = []);text(string $name, array $options = []);email(string $name, array $options = []);password(string $name, array $options = []);number(string $name, array $options = []);textarea(string $name, array $options = []);select(string $name, array $choices, array $options = []);checkbox(string $name, array $options = []);radio(string $name, array $choices, array $options = []);color(string $name, array $options = []);range(string $name, array $options = []);toggle(string $name, array $options = []);switch(string $name, array $options = []);file(string $name, array $options = []);renderField(array $field);renderFieldsOnly();render() |

## app/Gamification

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class BadgeEngine | app/Gamification/BadgeEngine.php | __construct(?EntityStoreInterface $em = null);checkAndAwardBadges(User $user, int $userReputation) |
| final class ReputationEngine | app/Gamification/ReputationEngine.php | awardPoints(User $user, string $event);calculateRank(int $reputation) |

## app/GraphQL

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class GraphQLController | app/GraphQL/GraphQLController.php | handle(Psr7Request $request) |

## app/Http

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class CommandPaletteComponent | app/Http/Components/CommandPaletteComponent.php | __construct(Translator $translator);getCommands(?int $roleId = null);renderHtml(array $commands) |
| class AdminAnnouncementController extends ApiController | app/Http/Controllers/Admin/AdminAnnouncementController.php | index(Psr7Request $request);create(Psr7Request $request);delete(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| class AdminAuditController extends ApiController | app/Http/Controllers/Admin/AdminAuditController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);view(Psr7Request $request, int $id) |
| class AdminAuthController | app/Http/Controllers/Admin/AdminAuthController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?PrincipalAuthorizationInterface $authorization = null);showLogin(Psr7Request $request);login(Psr7Request $request);logout(Psr7Request $request) |
| class AdminBackupController | app/Http/Controllers/Admin/AdminBackupController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?BackupManagerInterface $backupManager = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);updateSchedule(Psr7Request $request);download(Psr7Request $request, string $file);destroy(Psr7Request $request, string $file) |
| class AdminBadgeController | app/Http/Controllers/Admin/AdminBadgeController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);delete(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| final class AdminBotNotificationController | app/Http/Controllers/Admin/AdminBotNotificationController.php | index(Psr7Request $request);save(Psr7Request $request);testSend(Psr7Request $request) |
| class AdminCategoryController | app/Http/Controllers/Admin/AdminCategoryController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);moveUp(Psr7Request $request, int $id);moveDown(Psr7Request $request, int $id);reorderAjax(Psr7Request $request);bulkAction(Psr7Request $request);delete(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id) |
| class AdminContactController | app/Http/Controllers/Admin/AdminContactController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsManager = null);index(Psr7Request $request);store(Psr7Request $request) |
| class AdminDashboardController extends ApiController | app/Http/Controllers/Admin/AdminDashboardController.php | __construct(?EntityStoreInterface $em = null);stats(Psr7Request $request) |
| class AdminHoneypotController | app/Http/Controllers/Admin/AdminHoneypotController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);clear(Psr7Request $request) |
| class AdminLanguageController | app/Http/Controllers/Admin/AdminLanguageController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, string $id);update(Psr7Request $request, string $id);setDefault(Psr7Request $request, string $id);bulkAction(Psr7Request $request) |
| class AdminLogController extends ApiController | app/Http/Controllers/Admin/AdminLogController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?string $logPath = null);index(Psr7Request $request);logs(Psr7Request $request);download(Psr7Request $request) |
| class AdminMailTestController extends ApiController | app/Http/Controllers/Admin/AdminMailTestController.php | index(Psr7Request $request);sendTest(Psr7Request $request) |
| class AdminMaintenanceController extends ApiController | app/Http/Controllers/Admin/AdminMaintenanceController.php | index(Psr7Request $request);clearCache(Psr7Request $request);toggleMaintenance(Psr7Request $request);optimizeDb(Psr7Request $request);pruneData(Psr7Request $request) |
| class AdminMediaController extends ApiController | app/Http/Controllers/Admin/AdminMediaController.php | index(Psr7Request $request);delete(Psr7Request $request);cleanOrphans(Psr7Request $request) |
| class AdminMemberController | app/Http/Controllers/Admin/AdminMemberController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);ban(Psr7Request $request, ?int $id = null);unban(Psr7Request $request, ?int $id = null);delete(Psr7Request $request, ?int $id = null);bulkAction(Psr7Request $request) |
| class AdminModerationController | app/Http/Controllers/Admin/AdminModerationController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);edit(Psr7Request $request, int $id);resolve(Psr7Request $request, int $id);dismiss(Psr7Request $request, int $id) |
| class AdminNotificationTemplateController | app/Http/Controllers/Admin/AdminNotificationTemplateController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, string\|int $id);update(Psr7Request $request, string\|int $id);destroy(Psr7Request $request, string\|int $id) |
| class AdminOutboxController | app/Http/Controllers/Admin/AdminOutboxController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);retry(Psr7Request $request, int $id);purge(Psr7Request $request) |
| class AdminPluginController | app/Http/Controllers/Admin/AdminPluginController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?PluginManager $pluginManager = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, string $id);update(Psr7Request $request, string $id);toggle(Psr7Request $request, string $id);uninstall(Psr7Request $request, string $id);bulkAction(Psr7Request $request) |
| class AdminPollController | app/Http/Controllers/Admin/AdminPollController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id) |
| class AdminPostRevisionController | app/Http/Controllers/Admin/AdminPostRevisionController.php | renderLineDiff(string $oldText, string $newText);renderWordDiff(string $oldText, string $newText);index(Psr7Request $request);view(Psr7Request $request, int $id);revert(Psr7Request $request, int $id) |
| class AdminPrefixController | app/Http/Controllers/Admin/AdminPrefixController.php | index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| class AdminPrivateMessageController | app/Http/Controllers/Admin/AdminPrivateMessageController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?EntityStoreInterface $em = null);index(Psr7Request $request);view(Psr7Request $request, int $id) |
| class AdminQueueController extends ApiController | app/Http/Controllers/Admin/AdminQueueController.php | index(Psr7Request $request);stats(Psr7Request $request);retry(Psr7Request $request, int $id);delete(Psr7Request $request, int $id);purge(Psr7Request $request) |
| class AdminRoleController | app/Http/Controllers/Admin/AdminRoleController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?EntityStoreInterface $em = null, ?SettingsSchemaManager $settingsSchemaManager = null);index(Psr7Request $request);create(Psr7Request $request);update(Psr7Request $request);delete(Psr7Request $request);edit(Psr7Request $request);store(Psr7Request $request) |
| class AdminSearchController extends ApiController | app/Http/Controllers/Admin/AdminSearchController.php | index(Psr7Request $request);reindex(Psr7Request $request);liveSearch(Psr7Request $request) |
| class AdminSecurityCenterController extends ApiController | app/Http/Controllers/Admin/AdminSecurityCenterController.php | index(Psr7Request $request);ban(Psr7Request $request);unban(Psr7Request $request, int $id) |
| class AdminSettingsController | app/Http/Controllers/Admin/AdminSettingsController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsSchemaManager = null, ?EntityStoreInterface $em = null);index(Psr7Request $request);store(Psr7Request $request) |
| class AdminSocialController | app/Http/Controllers/Admin/AdminSocialController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsManager = null);getLinks();saveLinks(array $links);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, string $id);update(Psr7Request $request, string $id);destroy(Psr7Request $request, string $id);reorder(Psr7Request $request);reorderAjax(Psr7Request $request);bulkAction(Psr7Request $request) |
| class AdminSystemController extends ApiController | app/Http/Controllers/Admin/AdminSystemController.php | index(Psr7Request $request) |
| class AdminTagController | app/Http/Controllers/Admin/AdminTagController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);delete(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| class AdminThemeController | app/Http/Controllers/Admin/AdminThemeController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?ThemeManager $themeManager = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, string $id = 'default');update(Psr7Request $request, string $id = 'default');activate(Psr7Request $request, string $id = 'default');bulkAction(Psr7Request $request) |
| class AdminTokenController | app/Http/Controllers/Admin/AdminTokenController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);revoke(Psr7Request $request, int $id) |
| class AdminTopicController | app/Http/Controllers/Admin/AdminTopicController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);lock(Psr7Request $request, ?int $id = null);unlock(Psr7Request $request, ?int $id = null);delete(Psr7Request $request, ?int $id = null);bulkAction(Psr7Request $request) |
| class AdminUiShowcaseController | app/Http/Controllers/Admin/AdminUiShowcaseController.php | __construct(?TemplateEngine $view = null, ?Translator $translator = null);showcase(Psr7Request $request) |
| class AdminWebhookController | app/Http/Controllers/Admin/AdminWebhookController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id);test(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| class AdminWebhookDeliveryController | app/Http/Controllers/Admin/AdminWebhookDeliveryController.php | __construct(?EntityStoreInterface $em = null, ?TemplateEngine $view = null, ?Translator $translator = null);index(Psr7Request $request) |
| class HealthCheckController extends ApiController | app/Http/Controllers/Api/HealthCheckController.php | __construct(?EntityStoreInterface $store = null);health(ServerRequestInterface $request);liveness(ServerRequestInterface $request);readiness(ServerRequestInterface $request) |
| abstract class ApiController | app/Http/Controllers/Api/V1/ApiController.php | — |
| class AuditApiController extends ApiController | app/Http/Controllers/Api/V1/AuditApiController.php | __construct(?AuditReaderInterface $reader = null);index(Psr7Request $request) |
| class AuthApiController extends ApiController | app/Http/Controllers/Api/V1/AuthApiController.php | register(Psr7Request $request);login(Psr7Request $request);me(Psr7Request $request);verify2Fa(Psr7Request $request);refreshToken(Psr7Request $request);forgotPassword(Psr7Request $request);resetPassword(Psr7Request $request);revokeToken(Psr7Request $request) |
| class BadgeApiController extends ApiController | app/Http/Controllers/Api/V1/BadgeApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);getTranslator();index(Psr7Request $request);userBadges(Psr7Request $request, int $userId) |
| class BookmarkApiController extends ApiController | app/Http/Controllers/Api/V1/BookmarkApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);toggle(Psr7Request $request, int $threadId) |
| class CategoryApiController extends ApiController | app/Http/Controllers/Api/V1/CategoryApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null);index(Psr7Request $request);show(Psr7Request $request, int $id);store(Psr7Request $request);update(Psr7Request $request, int $id);delete(Psr7Request $request, int $id) |
| class ConversationApiController extends ApiController | app/Http/Controllers/Api/V1/ConversationApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null);index(Psr7Request $request);markAllAsRead(Psr7Request $request);store(Psr7Request $request);messages(Psr7Request $request, int $conversationId);sendMessage(Psr7Request $request, int $conversationId) |
| final class DmChatApiController extends ApiController | app/Http/Controllers/Api/V1/DmChatApiController.php | __construct(?DirectMessageManagerInterface $manager = null);conversations(ServerRequestInterface $request);messages(ServerRequestInterface $request, int\|string $id = 0);send(ServerRequestInterface $request);read(ServerRequestInterface $request, int\|string $id = 0) |
| class InstantSearchApiController extends ApiController | app/Http/Controllers/Api/V1/InstantSearchApiController.php | __construct(?InstantSearchProviderInterface $provider = null);search(Psr7Request $request) |
| class NotificationApiController extends ApiController | app/Http/Controllers/Api/V1/NotificationApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);index(Psr7Request $request);unreadCount(Psr7Request $request);markAsRead(Psr7Request $request, int $id);markAllAsRead(Psr7Request $request);getPreferences(Psr7Request $request);updatePreferences(Psr7Request $request) |
| class PageBuilderApiController extends ApiController | app/Http/Controllers/Api/V1/PageBuilderApiController.php | components(Psr7Request $request);layouts(Psr7Request $request);showLayout(Psr7Request $request);saveLayout(Psr7Request $request);deleteLayout(Psr7Request $request);preview(Psr7Request $request) |
| class PollApiController extends ApiController | app/Http/Controllers/Api/V1/PollApiController.php | show(Psr7Request $request, int\|string $id);vote(Psr7Request $request, int\|string $id);results(Psr7Request $request, int\|string $id) |
| class PostApiController extends ApiController | app/Http/Controllers/Api/V1/PostApiController.php | allows(int $userId, string $permission);roleId(int $userId);renderLineDiff(string $oldText, string $newText);renderWordDiff(string $oldText, string $newText);index(Psr7Request $request, int $threadId);show(Psr7Request $request, int $id);store(Psr7Request $request, int $threadId);update(Psr7Request $request, int $id);revisions(Psr7Request $request, int $id);revisionDetail(Psr7Request $request, int $id, int $revId);delete(Psr7Request $request, int $id) |
| final class RealtimeStreamApiController extends ApiController | app/Http/Controllers/Api/V1/RealtimeStreamApiController.php | __construct(?RealtimeStreamProviderInterface $provider = null);typing(ServerRequestInterface $request);events(ServerRequestInterface $request, string $channel);stream(ServerRequestInterface $request, string $channel) |
| class ReportApiController extends ApiController | app/Http/Controllers/Api/V1/ReportApiController.php | __construct(?ReportManager $reportManager = null, ?Translator $translator = null);store(Psr7Request $request) |
| final class RichEditorApiController extends ApiController | app/Http/Controllers/Api/V1/RichEditorApiController.php | __construct(?RichEditorManagerInterface $manager = null);upload(ServerRequestInterface $request);mentionSearch(ServerRequestInterface $request);preview(ServerRequestInterface $request);emojis(ServerRequestInterface $request) |
| final class SimilarTopicApiController extends ApiController | app/Http/Controllers/Api/V1/SimilarTopicApiController.php | __construct(?SimilarTopicFinderInterface $finder = null);search(ServerRequestInterface $request) |
| class SpotlightApiController extends ApiController | app/Http/Controllers/Api/V1/SpotlightApiController.php | __construct(?SpotlightSearchProviderInterface $spotlightProvider = null);search(Psr7Request $request) |
| class SubscriptionApiController extends ApiController | app/Http/Controllers/Api/V1/SubscriptionApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);toggle(Psr7Request $request, int $threadId) |
| class TagApiController extends ApiController | app/Http/Controllers/Api/V1/TagApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);index(Psr7Request $request);store(Psr7Request $request) |
| class ThemeCustomizerApiController extends ApiController | app/Http/Controllers/Api/V1/ThemeCustomizerApiController.php | __construct(?ThemeCustomizationRepositoryInterface $customizer = null, ?ThemeManager $manager = null);availableThemes(Psr7Request $request);getCustomizations(Psr7Request $request);saveCustomizations(Psr7Request $request);reset(Psr7Request $request) |
| class ThemeEngineApiController extends ApiController | app/Http/Controllers/Api/V1/ThemeEngineApiController.php | getInstaller();presets(Psr7Request $request);applyPreset(Psr7Request $request);switchTheme(Psr7Request $request) |
| class ThemeMarketplaceApiController extends ApiController | app/Http/Controllers/Api/V1/ThemeMarketplaceApiController.php | marketplace(Psr7Request $request);verifyLicense(Psr7Request $request);compile(Psr7Request $request);liveSync(Psr7Request $request) |
| class ThreadApiController extends ApiController | app/Http/Controllers/Api/V1/ThreadApiController.php | __construct(?EntityStoreInterface $em = null, ?CommandBus $commandBus = null, ?Translator $translator = null, ?PrincipalAuthorizationInterface $authorization = null);allows(int $userId, string $permission);roleId(int $userId);index(Psr7Request $request);show(Psr7Request $request, int $id);store(Psr7Request $request);update(Psr7Request $request, int $id);delete(Psr7Request $request, int $id);lock(Psr7Request $request, int $id);pin(Psr7Request $request, int $id) |
| class UploadApiController extends ApiController | app/Http/Controllers/Api/V1/UploadApiController.php | __construct(?FilesystemInterface $storage = null, ?Translator $translator = null);upload(Psr7Request $request) |
| class VoteApiController extends ApiController | app/Http/Controllers/Api/V1/VoteApiController.php | __construct(?EntityStoreInterface $em = null, ?Translator $translator = null);voteThread(Psr7Request $request, int $threadId);votePost(Psr7Request $request, int $postId) |
| final class WebPushApiController extends ApiController | app/Http/Controllers/Api/V1/WebPushApiController.php | __construct(?WebPushManagerInterface $manager = null);key(ServerRequestInterface $request);subscribe(ServerRequestInterface $request);unsubscribe(ServerRequestInterface $request);manifest(ServerRequestInterface $request);serviceWorker(ServerRequestInterface $request) |
| final class VersionApiController | app/Http/Controllers/Api/V2/VersionApiController.php | show(Psr7Request $request) |
| abstract class V3BaseApiController extends ApiController | app/Http/Controllers/Api/V3/V3BaseApiController.php | — |
| class V3ThreadApiController extends V3BaseApiController | app/Http/Controllers/Api/V3/V3ThreadApiController.php | __construct(?EntityStoreInterface $store = null);index(ServerRequestInterface $request);show(ServerRequestInterface $request, array $args) |
| class AssetController | app/Http/Controllers/AssetController.php | theme(ServerRequestInterface $request, string $path = '');public(ServerRequestInterface $request, string $path = '');serveThemeAsset(string $path = '');servePublicAsset(string $path = '') |
| class HealthController | app/Http/Controllers/HealthController.php | __construct(private readonly ?ReadinessProbeInterface $readinessProbe = null);healthz(ServerRequestInterface $request);readyz(ServerRequestInterface $request) |
| final class MetricsController | app/Http/Controllers/MetricsController.php | __construct(private readonly MetricsCollector $metricsCollector);index() |
| class SwaggerUiController | app/Http/Controllers/SwaggerUiController.php | index(Psr7Request $request);spec(Psr7Request $request) |
| class AdminBuilderWebController | app/Http/Controllers/Web/AdminBuilderWebController.php | dashboard(Psr7Request $request);builder(Psr7Request $request);customizer(Psr7Request $request) |
| final class AuthOAuthWebController | app/Http/Controllers/Web/AuthOAuthWebController.php | redirect(Psr7Request $request, string $provider);callback(Psr7Request $request, string $provider) |
| class AuthWebController | app/Http/Controllers/Web/AuthWebController.php | showLogin(Psr7Request $request);login(Psr7Request $request);showRegister(Psr7Request $request);register(Psr7Request $request);logout(Psr7Request $request) |
| class CategoryWebController | app/Http/Controllers/Web/CategoryWebController.php | show(Psr7Request $request, int $id) |
| class ForumController | app/Http/Controllers/Web/ForumController.php | index(Psr7Request $request) |
| class ThreadWebController | app/Http/Controllers/Web/ThreadWebController.php | index(Psr7Request $request);show(Psr7Request $request, int $id);create(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);storeReply(Psr7Request $request, int $threadId) |
| class UserWebController | app/Http/Controllers/Web/UserWebController.php | profile(Psr7Request $request, string $username) |
| class AdminAuthMiddleware implements MiddlewareInterface | app/Http/Middlewares/AdminAuthMiddleware.php | __construct(private readonly PrincipalAuthorizationInterface $authorization);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class ApiAuthMiddleware implements MiddlewareInterface | app/Http/Middlewares/ApiAuthMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class ApiPermissionMiddleware implements MiddlewareInterface | app/Http/Middlewares/ApiPermissionMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class ApiVersionMiddleware implements MiddlewareInterface | app/Http/Middlewares/ApiVersionMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class CorsMiddleware implements MiddlewareInterface | app/Http/Middlewares/CorsMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class CsrfMiddleware implements MiddlewareInterface | app/Http/Middlewares/CsrfMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler);getToken();getField();ensureSessionStarted() |
| class DemoModeMiddleware implements MiddlewareInterface | app/Http/Middlewares/DemoModeMiddleware.php | __construct(?SettingsSchemaManager $settingsManager = null);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class ErrorHandlingMiddleware implements MiddlewareInterface | app/Http/Middlewares/ErrorHandlingMiddleware.php | __construct(?Container $container = null);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class IdempotencyMiddleware implements MiddlewareInterface | app/Http/Middlewares/IdempotencyMiddleware.php | __construct(?CacheInterface $cache = null, int $ttl = 86400);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class LocaleMiddleware implements MiddlewareInterface | app/Http/Middlewares/LocaleMiddleware.php | __construct(array $supportedLocales = ['tr', 'en', 'de'], string $defaultLocale = 'tr');process(ServerRequestInterface $request, RequestHandlerInterface $handler);detectLocale(ServerRequestInterface $request) |
| class QueryLoggerMiddleware implements MiddlewareInterface | app/Http/Middlewares/QueryLoggerMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class RateLimiterMiddleware implements MiddlewareInterface | app/Http/Middlewares/RateLimiterMiddleware.php | __construct(?Cache $cache = null, int $maxAttempts = 300, int $decaySeconds = 60, string $prefix = 'global');process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class RequestIdMiddleware implements MiddlewareInterface | app/Http/Middlewares/RequestIdMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class RequestLoggerMiddleware | app/Http/Middlewares/RequestLoggerMiddleware.php | __construct(?Logger $logger = null);process(Psr7Request $request, callable $next) |
| class RoutePermissionMiddleware implements MiddlewareInterface | app/Http/Middlewares/RoutePermissionMiddleware.php | __construct(private string $permission);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class SecurityHeadersMiddleware implements MiddlewareInterface | app/Http/Middlewares/SecurityHeadersMiddleware.php | process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| final class TenantContextMiddleware implements MiddlewareInterface | app/Http/Middlewares/TenantContextMiddleware.php | __construct(private readonly TenantResolver $resolver = new TenantResolver();process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class TwoFactorMiddleware implements MiddlewareInterface | app/Http/Middlewares/TwoFactorMiddleware.php | __construct(?TwoFactorAuthService $twoFactorService = null);process(ServerRequestInterface $request, RequestHandlerInterface $handler) |
| class Paginator | app/Http/Pagination/Paginator.php | __construct(array $items, int $total, int $perPage = 15, int $currentPage = 1);getItems();getTotal();getPerPage();getCurrentPage();getLastPage();toArray() |
| class Pipeline implements RequestHandlerInterface | app/Http/Pipeline.php | pipe(MiddlewareInterface $middleware);setFallbackHandler(RequestHandlerInterface $handler);handle(ServerRequestInterface $request);handleAt(ServerRequestInterface $request, int $index);__construct(private Pipeline $pipeline, private int $nextIndex);handle(ServerRequestInterface $req) |
| class Psr7Request implements ServerRequestInterface | app/Http/Psr7Request.php | __construct(string $method = 'GET', string $uri = '/', array $headers = [], string $rawBody = '');fromGlobals();getProtocolVersion();withProtocolVersion(string $version);getHeaders();hasHeader(string $name);getHeader(string $name);getHeaderLine(string $name);withHeader(string $name, $value);withAddedHeader(string $name, $value);withoutHeader(string $name);getBody();__construct(string $contents);__toString();close();detach();getSize();tell();eof();isSeekable();seek(int $offset, int $whence = SEEK_SET);rewind();isWritable();write(string $string);isReadable();read(int $length);getContents();getMetadata(?string $key = null);withBody(StreamInterface $body);getRequestTarget();withRequestTarget(string $requestTarget);getMethod();withMethod(string $method);getUri();withUri(UriInterface $uri, bool $preserveHost = false);getServerParams();getCookieParams();withCookieParams(array $cookies);getQueryParams();withQueryParams(array $query);getUploadedFiles();withUploadedFiles(array $uploadedFiles);getParsedBody();withParsedBody($data);getAttributes();getAttribute(string $name, $default = null);withAttribute(string $name, $value);withoutAttribute(string $name) |
| class Psr7Response implements ResponseInterface | app/Http/Psr7Response.php | __construct(int $statusCode = 200, array $headers = [], string $content = '');getStatusCode();withStatus(int $code, string $reasonPhrase = '');getReasonPhrase();getProtocolVersion();withProtocolVersion(string $version);getHeaders();hasHeader(string $name);getHeader(string $name);getHeaderLine(string $name);withHeader(string $name, $value);withAddedHeader(string $name, $value);withoutHeader(string $name);getBody();__construct(string &$content);__toString();close();detach();getSize();tell();eof();isSeekable();seek(int $offset, int $whence = SEEK_SET);rewind();isWritable();write(string $string);isReadable();read(int $length);getContents();getMetadata(?string $key = null);withBody(StreamInterface $body);send() |
| class Psr7Uri implements UriInterface | app/Http/Psr7Uri.php | __construct(string $uri = '/');getScheme();getAuthority();getUserInfo();getHost();getPort();getPath();getQuery();getFragment();withScheme(string $scheme);withUserInfo(string $user, ?string $password = null);withHost(string $host);withPort(?int $port);withPath(string $path);withQuery(string $query);withFragment(string $fragment);__toString() |
| class Router implements RequestHandlerInterface | app/Http/Router.php | __construct(?Container $container = null);get(string $path, callable\|string\|array $handler, array $middlewares = []);post(string $path, callable\|string\|array $handler, array $middlewares = []);put(string $path, callable\|string\|array $handler, array $middlewares = []);delete(string $path, callable\|string\|array $handler, array $middlewares = []);patch(string $path, callable\|string\|array $handler, array $middlewares = []);registeredRoutes();getRoutes();group(string $prefix, callable $callback, array $middlewares = []);handle(ServerRequestInterface $request);__construct(private Router $router, private mixed $handler);handle(ServerRequestInterface $request);dispatchHandler(callable\|string\|array $handler, ServerRequestInterface $request) |

## app/I18n

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class Translator | app/I18n/Translator.php | __construct(string $locale = 'en', string $fallbackLocale = 'en', ?string $langPath = null);getLocale();setLocale(string $locale);getFallbackLocale();setFallbackLocale(string $fallbackLocale);has(string $key, ?string $locale = null);trans(string $key, array $replace = [], ?string $locale = null);choice(string $key, int\|float $number, array $replace = [], ?string $locale = null) |

## app/Infrastructure

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class EntityManagerPrincipalAuthorization implements PrincipalAuthorizationInterface | app/Infrastructure/Authorization/EntityManagerPrincipalAuthorization.php | allows(int $userId, string $permission);roleId(int $userId) |
| final class OpenApiGenerator | app/Infrastructure/Documentation/OpenApiGenerator.php | __construct(private readonly Translator $translator);generate(array $registry) |
| final class CurlHttpClient implements HttpClientInterface | app/Infrastructure/Http/CurlHttpClient.php | request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10) |
| final class SystemReadinessProbe implements ReadinessProbeInterface | app/Infrastructure/Monitoring/SystemReadinessProbe.php | checks() |
| final class DefaultOAuthProviderResolver implements OAuthProviderResolverInterface | app/Infrastructure/OAuth/DefaultOAuthProviderResolver.php | __construct(private readonly HttpClientInterface $httpClient);resolve(string $provider) |
| final class EntityFailedJobRepository implements FailedJobRepositoryInterface | app/Infrastructure/Persistence/EntityFailedJobRepository.php | __construct(private EntityStoreInterface $store);findById(int $id);findRecent(int $limit);count();save(FailedJob $failedJob);delete(FailedJob $failedJob);purge() |
| class EntityManagerAuditLogRepository implements AuditLogRepositoryInterface | app/Infrastructure/Persistence/EntityManagerAuditLogRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByUser(int $userId, int $limit = 50, int $offset = 0);findByEntity(string $entityType, string $entityId);countAll() |
| class EntityManagerBadgeRepository implements BadgeRepositoryInterface | app/Infrastructure/Persistence/EntityManagerBadgeRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByMinReputation(int $reputation);findByUser(int $userId) |
| class EntityManagerBookmarkRepository implements BookmarkRepositoryInterface | app/Infrastructure/Persistence/EntityManagerBookmarkRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByUser(int $userId, int $limit = 20, int $offset = 0);existsForUser(int $userId, int $threadId) |
| class EntityManagerCategoryRepository implements CategoryRepositoryInterface | app/Infrastructure/Persistence/EntityManagerCategoryRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findBySlug(string $slug) |
| class EntityManagerConversationRepository implements ConversationRepositoryInterface | app/Infrastructure/Persistence/EntityManagerConversationRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByUser(int $userId, int $limit = 20, int $offset = 0);findByParticipants(int $userOneId, int $userTwoId) |
| class EntityManagerNotificationRepository implements NotificationRepositoryInterface | app/Infrastructure/Persistence/EntityManagerNotificationRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findUnreadByUser(int $userId, int $limit = 50);markAsRead(int $notificationId);markAllAsReadForUser(int $userId);countUnreadByUser(int $userId) |
| class EntityManagerPermissionRepository implements PermissionRepositoryInterface | app/Infrastructure/Persistence/EntityManagerPermissionRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findBySlug(string $slug);findByRole(int $roleId) |
| class EntityManagerPostRepository implements PostRepositoryInterface | app/Infrastructure/Persistence/EntityManagerPostRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByThread(int $threadId, int $limit = 50, int $offset = 0);findByUser(int $userId, int $limit = 20) |
| class EntityManagerRoleRepository implements RoleRepositoryInterface | app/Infrastructure/Persistence/EntityManagerRoleRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByCode(string $code);findSystemRoles();findDefaultRole() |
| class EntityManagerSettingsRepository implements SettingsRepositoryInterface | app/Infrastructure/Persistence/EntityManagerSettingsRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByKey(string $keyName);upsert(string $keyName, string $value);allAsMap() |
| class EntityManagerSubscriptionRepository implements SubscriptionRepositoryInterface | app/Infrastructure/Persistence/EntityManagerSubscriptionRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByUser(int $userId, int $limit = 20, int $offset = 0);existsForUser(int $userId, int $threadId);subscribersOfThread(int $threadId) |
| class EntityManagerTagRepository implements TagRepositoryInterface | app/Infrastructure/Persistence/EntityManagerTagRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findBySlug(string $slug);findPopular(int $limit = 20) |
| class EntityManagerThreadPrefixRepository implements ThreadPrefixRepositoryInterface | app/Infrastructure/Persistence/EntityManagerThreadPrefixRepository.php | find(int $id);findById(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findBySlug(string $slug);findForCategory(int $categoryId, ?int $roleId = null);saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []);getCategoryIds(int $prefixId);getRoleIds(int $prefixId) |
| class EntityManagerThreadRepository implements ThreadRepositoryInterface | app/Infrastructure/Persistence/EntityManagerThreadRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findBySlug(string $slug);findByCategory(int $categoryId, int $limit = 20, int $offset = 0);findLatest(int $limit = 10);incrementViews(int $threadId) |
| class EntityManagerTokenRepository implements TokenRepositoryInterface | app/Infrastructure/Persistence/EntityManagerTokenRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByTokenHash(string $tokenHash);findActiveByUser(int $userId);revokeAllForUser(int $userId) |
| class EntityManagerUserRepository implements UserRepositoryInterface | app/Infrastructure/Persistence/EntityManagerUserRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByEmail(string $email);findByUsername(string $username) |
| class EntityManagerVoteRepository implements VoteRepositoryInterface | app/Infrastructure/Persistence/EntityManagerVoteRepository.php | find(int $id);findAll();findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null);findOneBy(array $criteria);save(object $entity);delete(object $entity);findByUserAndTarget(int $userId, string $votableType, int $votableId);sumByTarget(string $votableType, int $votableId) |
| final class EntityOAuthIdentityRepository implements OAuthIdentityRepositoryInterface | app/Infrastructure/Persistence/EntityOAuthIdentityRepository.php | __construct(private readonly EntityStoreInterface $store);findByProviderIdentity(string $provider, string $providerUserId);findByUserAndProvider(int $userId, string $provider);save(OAuthIdentity $identity) |
| final class EntityReportRepository implements ReportRepositoryInterface | app/Infrastructure/Persistence/EntityReportRepository.php | __construct(private EntityStoreInterface $store);save(Report $report);findById(int $id);findPending() |
| final class SchemaDriftInspector implements SchemaDriftInspectorInterface | app/Infrastructure/Persistence/SchemaDriftInspector.php | inspect() |
| final class FileQueueWorkerHeartbeat implements QueueWorkerHeartbeatInterface | app/Infrastructure/Queue/FileQueueWorkerHeartbeat.php | __construct(private readonly string $path);record(string $queue, string $status, int $processedJobs, int $memoryBytes);latest() |
| final class BackupManager implements BackupManagerInterface | app/Infrastructure/Services/BackupManager.php | createDatabaseBackup(bool $includeUploads = false);createBackup();listBackups();getBackupPath(string $filename);deleteBackup(string $filename);getScheduleSettings();updateScheduleSettings(string $schedule, int $retentionDays = 30, bool $includeUploads = false);pruneOldBackups(int $retentionDays = 30);runScheduledBackupIfNeeded() |
| class DefaultAiModerator implements AiModeratorInterface | app/Infrastructure/Services/DefaultAiModerator.php | __construct(?Connection $connection = null);evaluateContent(string $content);isSpam(string $content, float $threshold = 70.0);isToxic(string $content, float $threshold = 60.0);quarantineIfSuspicious(int $postId, string $content) |
| class DefaultAnnouncementRepository implements AnnouncementRepositoryInterface | app/Infrastructure/Services/DefaultAnnouncementRepository.php | __construct(?Connection $connection = null);getAll();create(array $data);delete(int $id);updateStatus(int $id, bool $isActive) |
| final class DefaultAuditReader implements AuditReaderInterface | app/Infrastructure/Services/DefaultAuditReader.php | __construct(?EntityManager $em = null);getLatestLogs(int $limit = 50) |
| class DefaultChatbotNotifier implements ChatbotNotifierInterface | app/Infrastructure/Services/DefaultChatbotNotifier.php | __construct(?Connection $connection = null, ?HttpClientInterface $httpClient = null);notifyNewTopic(string $title, string $url, string $author, string $category);notifyUrgentReport(string $reason, string $reporter, string $targetUrl);sendDiscordEmbed(string $webhookUrl, array $embed);sendTelegramMessage(string $botToken, string $chatId, string $message);getConfig();saveConfig(array $settings) |
| class DefaultDirectMessageManager implements DirectMessageManagerInterface | app/Infrastructure/Services/DefaultDirectMessageManager.php | __construct(?Connection $connection = null, ?RealtimeStreamProviderInterface $streamProvider = null);getConversations(int $userId, int $limit = 20);getMessages(int $conversationId, int $userId, int $limit = 50);sendMessage(int $senderId, int $recipientId, int $conversationId, string $content);markAsRead(int $conversationId, int $userId) |
| class DefaultFirewallManager implements FirewallManagerInterface | app/Infrastructure/Services/DefaultFirewallManager.php | __construct(?Connection $connection = null, ?Translator $translator = null);getBannedIps();banIp(string $ip, string $reason = '');unbanIp(int $id);getSecurityChecklist() |
| final class DefaultInstantSearchProvider implements InstantSearchProviderInterface | app/Infrastructure/Services/DefaultInstantSearchProvider.php | __construct(?SearchManager $searchManager = null, ?EntityManager $em = null);search(string $query) |
| class DefaultMaintenanceManager implements MaintenanceManagerInterface | app/Infrastructure/Services/DefaultMaintenanceManager.php | isMaintenanceActive();getMaintenanceMessage();getAllowedIps();updateMaintenance(bool $active, string $message = '', string $allowedIps = '');clearCache();optimizeDatabase();pruneData(string $type) |
| class DefaultMediaManager implements MediaManagerInterface | app/Infrastructure/Services/DefaultMediaManager.php | __construct(?Connection $connection = null, ?string $uploadDir = null);getMediaFiles();deleteFile(string $fileName);cleanOrphans() |
| class DefaultRealtimeStreamProvider implements RealtimeStreamProviderInterface | app/Infrastructure/Services/DefaultRealtimeStreamProvider.php | __construct(?Connection $connection = null);broadcastEvent(string $channel, string $event, array $data);recordTyping(string $channel, int $userId, string $username);getActiveTypers(string $channel);getChannelHistory(string $channel, int $limit = 20) |
| class DefaultRichEditorManager implements RichEditorManagerInterface | app/Infrastructure/Services/DefaultRichEditorManager.php | __construct(?Connection $connection = null);handleUpload(array $fileData, ?string $base64Data = null);searchMentions(string $query, int $limit = 8);renderPreview(string $markdown);getEmojiCatalog() |
| class DefaultSimilarTopicFinder implements SimilarTopicFinderInterface | app/Infrastructure/Services/DefaultSimilarTopicFinder.php | __construct(?Connection $connection = null);findSimilar(string $title, int $limit = 5);calculateSimilarity(string $source, string $target) |
| class DefaultSpotlightSearchProvider implements SpotlightSearchProviderInterface | app/Infrastructure/Services/DefaultSpotlightSearchProvider.php | __construct(?Connection $connection = null, ?Translator $translator = null);search(string $query) |
| class DefaultSystemMetricsProvider implements SystemMetricsProviderInterface | app/Infrastructure/Services/DefaultSystemMetricsProvider.php | __construct(?Connection $connection = null);getMetrics() |
| class DefaultWebPushManager implements WebPushManagerInterface | app/Infrastructure/Services/DefaultWebPushManager.php | __construct(?Connection $connection = null, ?WebPushDeliveryInterface $delivery = null);isEnabled();getPublicKey();subscribe(int $userId, array $subscriptionData);unsubscribe(int $userId, string $endpoint);sendPushNotification(int $userId, string $title, string $body, string $targetUrl = '/');getManifest();getServiceWorkerScript() |
| final class DiffRenderer implements DiffRendererInterface | app/Infrastructure/Services/DiffRenderer.php | renderLineDiff(string $oldText, string $newText);renderWordDiff(string $oldText, string $newText);renderInlineDiff(string $oldText, string $newText) |

## app/Logging

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class Logger extends AbstractLogger | app/Logging/Logger.php | __construct(array $handlers = []);addHandler(HandlerInterface $handler);withContext(array $context);setCorrelationId(string $requestId);log($level, \Stringable\|string $message, array $context = []) |
| interface HandlerInterface | app/Logging/handlers/HandlerInterface.php | handle(string $level, string $message, array $context = []) |
| class JsonStreamHandler implements HandlerInterface | app/Logging/handlers/JsonStreamHandler.php | __construct(string $stream = 'storage/logs/app.json');handle(string $level, string $message, array $context = []) |
| class StreamHandler implements HandlerInterface | app/Logging/handlers/StreamHandler.php | __construct(string $stream = 'storage/logs/app.log');handle(string $level, string $message, array $context = []) |

## app/Metrics

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class MetricsCollector | app/Metrics/MetricsCollector.php | incrementCounter(string $name, int $amount = 1);setGauge(string $name, float\|int $value);renderPrometheusText();toResponse() |

## app/Moderation

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class MentionParser | app/Moderation/MentionParser.php | parse(string $content);renderLinks(string $content, string $baseUrl = '/users/') |
| class ModerationEngine | app/Moderation/ModerationEngine.php | __construct(array $bannedKeywords = ['spam', 'casino', 'phishing', 'viagra'], ?ProfanityFilter $profanityFilter = null);inspectText(string $text);sanitizeText(string $text, string $replacement = '***') |
| class ProfanityFilter | app/Moderation/ProfanityFilter.php | __construct(?array $customWords = null);filter(string $text, string $locale = 'en', string $mask = '***');containsProfanity(string $text) |
| class ReportManager | app/Moderation/ReportManager.php | __construct(?ReportRepositoryInterface $reports = null);submitReport(int $reporterId, string $targetType, int $targetId, string $reason);resolveReport(int $reportId, string $status = 'resolved');getPendingReports() |

## app/Navigation

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class Breadcrumb | app/Navigation/Breadcrumb.php | render(string $activeRoute = '') |
| class CommandPaletteRegistry implements CommandPaletteRegistryInterface | app/Navigation/CommandPaletteRegistry.php | registerCommand(string $id, string $title, string $url, ?string $shortcut = null, ?string $icon = null);getCommands();searchCommands(string $query) |
| interface CommandPaletteRegistryInterface | app/Navigation/CommandPaletteRegistryInterface.php | registerCommand(string $id, string $title, string $url, ?string $shortcut = null, ?string $icon = null);getCommands();searchCommands(string $query) |
| class MybbHeaderBuilder | app/Navigation/MybbHeaderBuilder.php | __construct(string $activeRoute = 'dashboard', ?Translator $translator = null, ?MybbHeaderConfig $config = null);create(string $activeRoute = 'dashboard', ?Translator $translator = null, ?MybbHeaderConfig $config = null);setConfig(MybbHeaderConfig $config);render() |
| class MybbHeaderConfig | app/Navigation/MybbHeaderConfig.php | __construct();create();loadDefaultConfig();addTab(string $key, array $tabData);addSubItem(string $tabKey, array $item);getTabs() |
| class SidebarBuilder | app/Navigation/SidebarBuilder.php | __construct(string $activeRoute = '', ?SidebarConfig $config = null, array $userProfile = []);create(string $activeRoute = '');setConfig(SidebarConfig $config);setUserProfile(string $name, string $role, ?string $initials = null);renderBrandHeader();renderUserProfile();renderNavigation();render() |
| class SidebarConfig | app/Navigation/SidebarConfig.php | __construct();create();loadDefaultConfig();addSection(string $key, string $titleLabel, array $items = []);addItem(string $sectionKey, array $item);getSections() |

## app/Notifications

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class BroadcastChannel | app/Notifications/BroadcastChannel.php | __construct(?BroadcastManager $broadcastManager = null);send(int\|string $notifiableId, Notification $notification) |
| class DatabaseChannel | app/Notifications/DatabaseChannel.php | __construct(?EntityStoreInterface $em = null);send(int $userId, string\|Notification $type, ?array $data = null) |
| final class DisabledMailer implements MailerInterface | app/Notifications/Drivers/DisabledMailer.php | isEnabled();send(string $to, string $subject, string $body, array $headers = []) |
| final class LogMailer implements MailerInterface | app/Notifications/Drivers/LogMailer.php | __construct(?Logger $logger = null);isEnabled();send(string $to, string $subject, string $body, array $headers = []) |
| final class NativeMailer implements MailerInterface | app/Notifications/Drivers/NativeMailer.php | isEnabled();send(string $to, string $subject, string $body, array $headers = []) |
| final class SmtpMailer implements MailerInterface | app/Notifications/Drivers/SmtpMailer.php | isEnabled();send(string $to, string $subject, string $body, array $headers = []) |
| final class MailChannel | app/Notifications/MailChannel.php | __construct(?MailerInterface $mailer = null);send(int\|string\|object $notifiable, Notification $notification);sendRaw(string $to, string $subject, string $body) |
| interface MailerInterface | app/Notifications/MailerInterface.php | isEnabled();send(string $to, string $subject, string $body, array $headers = []) |
| abstract class Notification | app/Notifications/Notification.php | getTitle();getMessage();getData() |
| class NotificationManager | app/Notifications/NotificationManager.php | send(object $notifiable, Notification $notification);notifyUser(int $userId, string $type, array $data = []) |
| class NotificationPreference | app/Notifications/NotificationPreference.php | setPreference(int\|string $userId, string $channel, bool $enabled);isChannelEnabled(int\|string $userId, string $channel);getPreferences(int\|string $userId) |
| class WebPushDispatcher implements WebPushDispatcherInterface | app/Notifications/WebPushDispatcher.php | __construct(?Cache $cache = null);subscribe(int $userId, string $endpoint, string $p256dhKey, string $authKey);unsubscribe(int $userId, string $endpoint);sendNotification(int $userId, string $title, string $body, ?string $icon = null, ?string $url = null) |
| interface WebPushDispatcherInterface | app/Notifications/WebPushDispatcherInterface.php | subscribe(int $userId, string $endpoint, string $p256dhKey, string $authKey);unsubscribe(int $userId, string $endpoint);sendNotification(int $userId, string $title, string $body, ?string $icon = null, ?string $url = null) |

## app/Plugins

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AiModeratorPlugin implements PluginInterface | app/Plugins/AiModeratorPlugin/AiModeratorPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| class AnnouncementPlugin implements PluginInterface | app/Plugins/AnnouncementPlugin/AnnouncementPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| class AntiSpamPlugin implements PluginInterface | app/Plugins/AntiSpamPlugin/AntiSpamPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminAntiSpamController | app/Plugins/AntiSpamPlugin/Controllers/AdminAntiSpamController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class CaptchaApiController extends ApiController | app/Plugins/AntiSpamPlugin/Controllers/CaptchaApiController.php | __construct(?Gd2CaptchaGenerator $generator = null);generate(Psr7Request $request);verify(Psr7Request $request) |
| final class AbuseFingerprintDetector | app/Plugins/AntiSpamPlugin/Services/AbuseFingerprintDetector.php | generateFingerprint(string $ip, string $userAgent, array $headers = []);isSuspiciousUserAgent(string $userAgent);detectAbuseScore(string $ip, string $userAgent, string $content = '', int $postCountLastHour = 0);calculateAbuseScore(string $userAgent, string $content = '') |
| final class Gd2CaptchaGenerator | app/Plugins/AntiSpamPlugin/Services/Gd2CaptchaGenerator.php | generateCaptcha(int $length = 5);verify(?string $input);generatePhrase(int $length = 5) |
| final class RateLimitGuard | app/Plugins/AntiSpamPlugin/Services/RateLimitGuard.php | __construct(?CacheInterface $cache = null);check(string $identifier, string $action, int $maxAttempts = 10, int $decaySeconds = 60);checkIp(string $ip, int $maxAttempts = 60);getRemainingAttempts(string $identifier, string $action, int $maxAttempts = 10);reset(string $identifier, string $action) |
| class AttachmentPlugin implements PluginInterface | app/Plugins/AttachmentPlugin/AttachmentPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AttachmentDisplayComponent extends AbstractComponent | app/Plugins/AttachmentPlugin/Components/AttachmentDisplayComponent.php | __construct(?AttachmentService $service = null);getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class AdminAttachmentSettingsController | app/Plugins/AttachmentPlugin/Controllers/AdminAttachmentSettingsController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class AttachmentApiController extends ApiController | app/Plugins/AttachmentPlugin/Controllers/AttachmentApiController.php | __construct(?AttachmentService $service = null);upload(Psr7Request $request);download(Psr7Request $request, int $id);delete(Psr7Request $request, int $id) |
| class Attachment | app/Plugins/AttachmentPlugin/Entities/Attachment.php | __construct() |
| final class AttachmentService | app/Plugins/AttachmentPlugin/Services/AttachmentService.php | storeUpload(int $userId, array $fileData, ?int $threadId = null, ?int $postId = null);getAttachment(int $id);getAttachmentsForPost(int $postId);getAttachmentsForThread(int $threadId);incrementDownloadCount(int $id);getAbsolutePath(Attachment $attachment);deleteAttachment(int $id) |
| class BadgePlugin implements PluginInterface | app/Plugins/BadgePlugin/BadgePlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class DirectMessagePlugin implements PluginInterface | app/Plugins/DirectMessagePlugin/DirectMessagePlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class DiscordTelegramNotifierPlugin implements PluginInterface | app/Plugins/DiscordTelegramNotifierPlugin/DiscordTelegramNotifierPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class FakeAdminLoginController | app/Plugins/HoneypotAuthPlugin/Controllers/FakeAdminLoginController.php | showLogin(Psr7Request $request);handleLoginAttempt(Psr7Request $request) |
| class HoneypotLoginAttempt | app/Plugins/HoneypotAuthPlugin/Entities/HoneypotLoginAttempt.php | __construct() |
| class HoneypotAuthPlugin implements PluginInterface | app/Plugins/HoneypotAuthPlugin/HoneypotAuthPlugin.php | __construct(string $routePath = '/honeypot-login');getName();getSlug();getVersion();getAuthor();getDescription();getRoutePath();setRoutePath(string $routePath);register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class CreateHoneypotLoginsTable extends Migration | app/Plugins/HoneypotAuthPlugin/Migrations/CreateHoneypotLoginsTable.php | up(object $pdo);down(object $pdo) |
| class MailTesterPlugin implements PluginInterface | app/Plugins/MailTesterPlugin/MailTesterPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| class MentionPlugin implements PluginInterface | app/Plugins/MentionPlugin/MentionPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| final class MentionNotificationService | app/Plugins/MentionPlugin/Services/MentionNotificationService.php | processMentions(string $content, int $authorId, string $contextType = 'post', ?int $contextId = null);renderMentions(string $content) |
| class MyAnimeListProfileSidebarComponent extends AbstractComponent | app/Plugins/MyAnimeListPlugin/Components/MyAnimeListProfileSidebarComponent.php | __construct(?MalApiClient $client = null);getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class MyAnimeListProfileTabComponent extends AbstractComponent | app/Plugins/MyAnimeListPlugin/Components/MyAnimeListProfileTabComponent.php | __construct(?MalApiClient $client = null);getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class AdminMalController | app/Plugins/MyAnimeListPlugin/Controllers/AdminMalController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class MalApiController extends ApiController | app/Plugins/MyAnimeListPlugin/Controllers/MalApiController.php | __construct(?MalApiClient $client = null);show(Psr7Request $request, int $userId);link(Psr7Request $request);sync(Psr7Request $request) |
| class MalProfile | app/Plugins/MyAnimeListPlugin/Entities/MalProfile.php | __construct() |
| class MyAnimeListPlugin implements PluginInterface | app/Plugins/MyAnimeListPlugin/MyAnimeListPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class MalApiClient | app/Plugins/MyAnimeListPlugin/Services/MalApiClient.php | getProfile(int $userId);linkAccount(int $userId, string $malUsername);syncProfile(int $userId);fetchMalUserData(string $username) |
| class AdminNewsletterController | app/Plugins/NewsletterPlugin/Controllers/AdminNewsletterController.php | index(Psr7Request $request);dispatch(Psr7Request $request) |
| class NewsletterWebController extends ApiController | app/Plugins/NewsletterPlugin/Controllers/NewsletterWebController.php | __construct(?NewsletterDispatcher $dispatcher = null);subscribe(Psr7Request $request);unsubscribe(Psr7Request $request, string $token) |
| class NewsletterCampaign | app/Plugins/NewsletterPlugin/Entities/NewsletterCampaign.php | __construct() |
| class NewsletterSubscriber | app/Plugins/NewsletterPlugin/Entities/NewsletterSubscriber.php | __construct() |
| class NewsletterPlugin implements PluginInterface | app/Plugins/NewsletterPlugin/NewsletterPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class NewsletterDispatcher | app/Plugins/NewsletterPlugin/Services/NewsletterDispatcher.php | dispatchCampaign(string $subject, string $content, string $audience = 'all', ?int $roleId = null);createCampaign(int $adminId, string $subject, string $content, string $audience = 'all');resolveRecipients(string $audience, ?int $roleId = null);subscribe(string $email, ?string $name = null);unsubscribe(string $token);generateUnsubscribeToken(int $userId, string $email);unsubscribeByToken(string $token) |
| class AdminOAuthSettingsController | app/Plugins/OAuthPlugins/Controllers/AdminOAuthSettingsController.php | index(Psr7Request $request, string $provider);update(Psr7Request $request, string $provider) |
| class DiscordAuthPlugin implements PluginInterface | app/Plugins/OAuthPlugins/DiscordAuthPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class FacebookAuthPlugin implements PluginInterface | app/Plugins/OAuthPlugins/FacebookAuthPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class GithubAuthPlugin implements PluginInterface | app/Plugins/OAuthPlugins/GithubAuthPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class GoogleAuthPlugin implements PluginInterface | app/Plugins/OAuthPlugins/GoogleAuthPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminCustomPageController | app/Plugins/PageBuilderPlugin/Controllers/AdminCustomPageController.php | index(Psr7Request $request);add(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id);bulkAction(Psr7Request $request) |
| class CustomPageWebController | app/Plugins/PageBuilderPlugin/Controllers/CustomPageWebController.php | show(Psr7Request $request, string $slug) |
| class CustomPage | app/Plugins/PageBuilderPlugin/Entities/CustomPage.php | __construct() |
| class PageBuilderPlugin implements PluginInterface | app/Plugins/PageBuilderPlugin/PageBuilderPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class CustomPageRenderer | app/Plugins/PageBuilderPlugin/Services/CustomPageRenderer.php | __construct(?ComponentRegistry $registry = null);renderPage(CustomPage $page);render(CustomPage $page) |
| interface PluginInterface | app/Plugins/PluginInterface.php | getName();register(Container $container);boot(Container $container);getMigrations() |
| class PluginManager | app/Plugins/PluginManager.php | __construct(?Container $container = null, ?Connection $connection = null);registerPlugin(PluginInterface $plugin);bootPlugins();getPlugins();getPlugin(string $nameOrSlug);getLoadedPlugins();attach(string $nameOrSlug);attachPlugin(string $nameOrSlug);detach(string $nameOrSlug);detachPlugin(string $nameOrSlug);registerPluginRoutes(Router $router);reset();toggle(string $nameOrSlug);init();loadPlugins();isPluginActive(string $nameOrSlug);isAttached(string $nameOrSlug);isPluginAttached(string $nameOrSlug);addAction(string $tag, callable $callback, int $priority = 10);doAction(string $tag, mixed ...$args);addFilter(string $tag, callable $callback, int $priority = 10);applyFilters(string $tag, mixed $value, mixed ...$args) |
| class PollPlugin implements PluginInterface | app/Plugins/PollPlugin/PollPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AvatarFrameComponent extends AbstractComponent | app/Plugins/ProfileDecorationPlugin/Components/AvatarFrameComponent.php | __construct(?DecorationService $service = null);getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class ProfileBannerComponent extends AbstractComponent | app/Plugins/ProfileDecorationPlugin/Components/ProfileBannerComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class AdminAvatarFrameController | app/Plugins/ProfileDecorationPlugin/Controllers/AdminAvatarFrameController.php | index(Psr7Request $request);store(Psr7Request $request);edit(Psr7Request $request, int $id);update(Psr7Request $request, int $id);destroy(Psr7Request $request, int $id) |
| class ProfileDecorationApiController extends ApiController | app/Plugins/ProfileDecorationPlugin/Controllers/ProfileDecorationApiController.php | __construct(?DecorationService $service = null);availableFrames(Psr7Request $request);equipFrame(Psr7Request $request);setBanner(Psr7Request $request) |
| class AvatarFrame | app/Plugins/ProfileDecorationPlugin/Entities/AvatarFrame.php | __construct() |
| class ProfileDecorationPlugin implements PluginInterface | app/Plugins/ProfileDecorationPlugin/ProfileDecorationPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class DecorationService | app/Plugins/ProfileDecorationPlugin/Services/DecorationService.php | getConnection();getAvailableFrames(int $userReputation = 0, ?int $userRoleId = null);equipFrame(int $userId, ?int $frameId);setBanner(int $userId, string $bannerUrl);getFrame(int $id) |
| class RealtimeLiveStreamPlugin implements PluginInterface | app/Plugins/RealtimeLiveStreamPlugin/RealtimeLiveStreamPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminConcealSettingsController | app/Plugins/ReputationContentConcealPlugin/Controllers/AdminConcealSettingsController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class ReputationContentConcealPlugin implements PluginInterface | app/Plugins/ReputationContentConcealPlugin/ReputationContentConcealPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| final class ConcealEngine | app/Plugins/ReputationContentConcealPlugin/Services/ConcealEngine.php | __construct(?SettingsSchemaManager $settings = null);filterContent(string $content, int $viewerReputation = 0, int $viewerRoleId = 2) |
| class RichEditorPlugin implements PluginInterface | app/Plugins/RichEditorPlugin/RichEditorPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class SimilarTopicDetectorPlugin implements PluginInterface | app/Plugins/SimilarTopicDetectorPlugin/SimilarTopicDetectorPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminSiteSeoController | app/Plugins/SiteSeoPlugin/Controllers/AdminSiteSeoController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class CreateSiteSeoSettingsTable extends Migration | app/Plugins/SiteSeoPlugin/Migrations/CreateSiteSeoSettingsTable.php | up(object $pdo);down(object $pdo) |
| class SiteSeoService | app/Plugins/SiteSeoPlugin/Services/SiteSeoService.php | __construct(?Connection $connection = null);getSettings(string $page = 'global');saveSettings(string $page, array $data);renderHeadMeta(string $page = 'global') |
| class SiteSeoPlugin implements PluginInterface | app/Plugins/SiteSeoPlugin/SiteSeoPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class SocialMediaPlugin implements PluginInterface | app/Plugins/SocialMediaPlugin/SocialMediaPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();render(string $variant = 'footer');getMigrations() |
| class AdminSpaNavigationController | app/Plugins/SpaNavigationPlugin/Controllers/AdminSpaNavigationController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class SpaNavigationPlugin implements PluginInterface | app/Plugins/SpaNavigationPlugin/SpaNavigationPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class SpotlightPlugin implements PluginInterface | app/Plugins/SpotlightPlugin/SpotlightPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| class CreateCategorySeoMetadataTable extends Migration | app/Plugins/ThreadSeoPlugin/Migrations/CreateCategorySeoMetadataTable.php | up(object $pdo);down(object $pdo) |
| class CreateThreadSeoMetadataTable extends Migration | app/Plugins/ThreadSeoPlugin/Migrations/CreateThreadSeoMetadataTable.php | up(object $pdo);down(object $pdo) |
| class CategorySeoService | app/Plugins/ThreadSeoPlugin/Services/CategorySeoService.php | __construct(?Connection $connection = null);getSeoForCategory(int $categoryId);saveSeoForCategory(int $categoryId, array $data);deleteSeoForCategory(int $categoryId);renderHeadMeta(int $categoryId);renderFormFields(?int $categoryId = null) |
| class ThreadSeoService | app/Plugins/ThreadSeoPlugin/Services/ThreadSeoService.php | __construct(?Connection $connection = null);getSeoForThread(int $threadId);saveSeoForThread(int $threadId, array $data);deleteSeoForThread(int $threadId);renderHeadMeta(int $threadId);renderFormFields(?int $threadId = null) |
| class ThreadSeoPlugin implements PluginInterface | app/Plugins/ThreadSeoPlugin/ThreadSeoPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| class AdminDraftSettingsController | app/Plugins/TopicDraftPlugin/Controllers/AdminDraftSettingsController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class DraftApiController extends ApiController | app/Plugins/TopicDraftPlugin/Controllers/DraftApiController.php | get(Psr7Request $request);save(Psr7Request $request);delete(Psr7Request $request);discard(Psr7Request $request) |
| class TopicDraft | app/Plugins/TopicDraftPlugin/Entities/TopicDraft.php | __construct() |
| class TopicDraftPlugin implements PluginInterface | app/Plugins/TopicDraftPlugin/TopicDraftPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class TwoFactorAuthController | app/Plugins/TwoFactorAuthPlugin/Controllers/TwoFactorAuthController.php | showSetup(Psr7Request $request);verifyAndEnable(Psr7Request $request);disable(Psr7Request $request) |
| class CreateUserTwoFactorAuthTable extends Migration | app/Plugins/TwoFactorAuthPlugin/Migrations/CreateUserTwoFactorAuthTable.php | up(object $pdo);down(object $pdo) |
| class TwoFactorAuthService | app/Plugins/TwoFactorAuthPlugin/Services/TwoFactorAuthService.php | __construct(?Connection $connection = null);getTwoFactorForUser(int $userId);isEnabled(int $userId);enableTwoFactor(int $userId, string $secret, array $recoveryCodes);disableTwoFactor(int $userId);deleteTwoFactor(int $userId);generateSecret(int $length = 16);generateRecoveryCodes(int $count = 8);verifyCode(string $secret, string $code, int $discrepancy = 1);verifyAndConsumeRecoveryCode(int $userId, string $code) |
| class TwoFactorAuthPlugin implements PluginInterface | app/Plugins/TwoFactorAuthPlugin/TwoFactorAuthPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminBlockSettingsController | app/Plugins/UserBlockPlugin/Controllers/AdminBlockSettingsController.php | index(Psr7Request $request);update(Psr7Request $request) |
| class UserBlockApiController extends ApiController | app/Plugins/UserBlockPlugin/Controllers/UserBlockApiController.php | __construct(?UserBlockManager $manager = null);list(Psr7Request $request);block(Psr7Request $request);unblock(Psr7Request $request, int $id) |
| class UserBlock | app/Plugins/UserBlockPlugin/Entities/UserBlock.php | __construct() |
| final class UserBlockManager | app/Plugins/UserBlockPlugin/Services/UserBlockManager.php | blockUser(int $blockerId, int $blockedId, int $roleId = 2);unblockUser(int $blockerId, int $blockedId);isBlocked(int $userIdA, int $userIdB);isBlockedBy(int $blockerId, int $targetId);canViewProfile(int $viewerId, int $profileOwnerId);canSendDirectMessage(int $senderId, int $recipientId);canViewReplies(int $viewerId, int $authorId);getBlockedUserIds(int $userId);getBlockCount(int $userId);getMaxBlocksForRole(int $roleId);setMaxBlocksForRole(int $roleId, int $maxBlocks) |
| class UserBlockPlugin implements PluginInterface | app/Plugins/UserBlockPlugin/UserBlockPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class AdminWarningController | app/Plugins/WarningSystemPlugin/Controllers/AdminWarningController.php | index(Psr7Request $request);storeReason(Psr7Request $request);editReason(Psr7Request $request, int $id);updateReason(Psr7Request $request, int $id);destroyReason(Psr7Request $request, int $id) |
| class WarningApiController extends ApiController | app/Plugins/WarningSystemPlugin/Controllers/WarningApiController.php | reasons(Psr7Request $request);userWarnings(Psr7Request $request, int $userId);issue(Psr7Request $request);revoke(Psr7Request $request, int $id) |
| class UserWarning | app/Plugins/WarningSystemPlugin/Entities/UserWarning.php | __construct() |
| class WarningReason | app/Plugins/WarningSystemPlugin/Entities/WarningReason.php | __construct() |
| final class WarningEngine | app/Plugins/WarningSystemPlugin/Services/WarningEngine.php | issueWarning(int $userId, int $moderatorId, ?int $reasonId, ?string $customReason = null, ?int $customPoints = null, ?int $durationDays = null);getUserActiveWarningPoints(int $userId);getUserActivePoints(int $userId);getUserWarnings(int $userId);checkAndEnforceAutoBan(int $userId);revokeWarning(int $warningId, int $moderatorId) |
| class WarningSystemPlugin implements PluginInterface | app/Plugins/WarningSystemPlugin/WarningSystemPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class WebPushPlugin implements PluginInterface | app/Plugins/WebPushPlugin/WebPushPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| class WebhookPlugin implements PluginInterface | app/Plugins/WebhookPlugin/WebhookPlugin.php | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |

## app/Providers

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AuthServiceProvider extends ServiceProvider | app/Providers/AuthServiceProvider.php | register() |
| class BroadcastServiceProvider extends ServiceProvider | app/Providers/BroadcastServiceProvider.php | register() |
| class DatabaseServiceProvider extends ServiceProvider | app/Providers/DatabaseServiceProvider.php | register();boot() |
| final class IntegrationServiceProvider extends ServiceProvider | app/Providers/IntegrationServiceProvider.php | register();boot() |
| final class LoggingServiceProvider extends ServiceProvider | app/Providers/LoggingServiceProvider.php | register();boot() |
| final class MailServiceProvider extends ServiceProvider | app/Providers/MailServiceProvider.php | register() |
| final class MonitoringServiceProvider extends ServiceProvider | app/Providers/MonitoringServiceProvider.php | register();boot() |
| class QueueServiceProvider extends ServiceProvider | app/Providers/QueueServiceProvider.php | register() |
| class SearchServiceProvider extends ServiceProvider | app/Providers/SearchServiceProvider.php | register() |

## app/Queue

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| abstract class Job | app/Queue/Job.php | attempts();releaseAfter(int $seconds);failed(\Throwable $exception) |
| interface JobSerializerInterface | app/Queue/JobSerializerInterface.php | encode(Job $job);decode(string $payload) |
| class DeliverWebhookJob extends Job | app/Queue/Jobs/DeliverWebhookJob.php | handle() |
| class DispatchWebhookJob extends Job | app/Queue/Jobs/DispatchWebhookJob.php | handle() |
| class GenerateSitemapJob extends Job | app/Queue/Jobs/GenerateSitemapJob.php | handle() |
| class IndexThreadInSearchJob extends Job | app/Queue/Jobs/IndexThreadInSearchJob.php | handle() |
| final class ProcessMediaUploadJob extends Job | app/Queue/Jobs/ProcessMediaUploadJob.php | __construct(public string $filePath);handle() |
| class SendEmailNotificationJob extends Job | app/Queue/Jobs/SendEmailNotificationJob.php | handle() |
| class SendMailJob extends Job | app/Queue/Jobs/SendMailJob.php | handle() |
| final class PhpJobSerializer implements JobSerializerInterface | app/Queue/PhpJobSerializer.php | __construct(private array $allowedJobClasses = []);encode(Job $job);decode(string $payload) |
| interface QueueInterface | app/Queue/QueueInterface.php | isHealthy();push(Job $job, string $queue = 'default');pop(string $queue = 'default');size(string $queue = 'default');clear(string $queue = 'default') |
| class Worker | app/Queue/Worker.php | processNextJob(string $queue = 'default');retryFailedJob(int $id);purgeFailedJobs() |
| class FileQueueDriver implements QueueInterface | app/Queue/drivers/FileQueueDriver.php | __construct(?string $storageDir = null, ?JobSerializerInterface $serializer = null);isHealthy();push(Job $job, string $queue = 'default');pop(string $queue = 'default');size(string $queue = 'default');clear(string $queue = 'default') |
| class RedisQueueDriver implements QueueInterface | app/Queue/drivers/RedisQueueDriver.php | __construct(array $config = [], ?JobSerializerInterface $serializer = null);isHealthy();push(Job $job, string $queue = 'default');pop(string $queue = 'default');size(string $queue = 'default');clear(string $queue = 'default');getConfig() |
| class SyncQueueDriver implements QueueInterface | app/Queue/drivers/SyncQueueDriver.php | isHealthy();push(Job $job, string $queue = 'default');pop(string $queue = 'default');size(string $queue = 'default');clear(string $queue = 'default') |

## app/Realtime

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class BroadcastManager | app/Realtime/BroadcastManager.php | __construct(private readonly BroadcastPublisherInterface $publisher = new DisabledBroadcastPublisher();publish(string $topic, array $data);isEnabled();authorizeChannel(User\|int $user, string $channel);joinPresence(string $channel, int\|string $userId, array $userInfo = []);leavePresence(string $channel, int\|string $userId);getOnlineUsers(string $channel) |
| class ChannelAuthorizer | app/Realtime/ChannelAuthorizer.php | authorize(User\|int $user, string $channel) |
| final class DisabledBroadcastPublisher implements BroadcastPublisherInterface | app/Realtime/DisabledBroadcastPublisher.php | publish(string $topic, array $data);isEnabled() |
| final class MercureDriver implements BroadcastPublisherInterface | app/Realtime/MercureDriver.php | publish(string $topic, array $data);isEnabled() |
| class PresenceTracker | app/Realtime/PresenceTracker.php | join(string $channel, int\|string $userId, array $userInfo = []);leave(string $channel, int\|string $userId);getMembers(string $channel);getMemberCount(string $channel) |

## app/Resilience

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class CircuitBreaker | app/Resilience/CircuitBreaker.php | __construct(string $serviceName, int $failureThreshold = 3, int $cooldownSeconds = 30);call(callable $action, ?callable $fallback = null);getState() |
| final class Redlock | app/Resilience/Redlock.php | __construct(?Redis $redis = null, ?Logger $logger = null);lock(string $resource, int $ttlMs = 10000);unlock(string $resource, string $token);clearMemoryLocks() |

## app/Search

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class MeilisearchDriver implements SearchEngineInterface | app/Search/MeilisearchDriver.php | getHost();getKey();isEnabled();isHealthy();index(string $indexName, string $id, array $document);bulkIndex(string $indexName, array $documents);search(string $indexName, string $query, int $limit = 20);delete(string $indexName, string $id);deleteAll(string $indexName);healthCheck() |
| interface SearchIndexerInterface | app/Search/SearchIndexerInterface.php | index(string $indexName, array $documents);search(string $indexName, string $query, int $limit = 20);isHealthy() |
| final class SearchManager | app/Search/SearchManager.php | getDriver();isHealthy();index(string $indexName, array $documents);indexThread(array $document);indexBatch(string $indexName, array $documents, int $batchSize = 100);search(string $indexName, string $query, int $limit = 20) |
| class SearchNormalizer | app/Search/SearchNormalizer.php | normalize(string $text);tokenize(string $text) |

## app/Security

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class AuditDiffCalculator | app/Security/AuditDiffCalculator.php | compute(array $oldState, array $newState) |
| class AuditLogger implements AuditLoggerInterface | app/Security/AuditLogger.php | __construct(?EntityStoreInterface $em = null);log(string $action, int\|string\|null $userId, array $details = [], ?string $ipAddress = null) |
| interface AuditLoggerInterface | app/Security/AuditLoggerInterface.php | log(string $action, int\|string\|null $userId, array $details = [], ?string $ipAddress = null) |
| class CaptchaVerifier | app/Security/CaptchaVerifier.php | verify(?string $token, ?string $remoteIp = null) |
| class FileUploadSanitizer | app/Security/FileUploadSanitizer.php | inspectBinaryContent(string $content, string $extension);getDownloadHeaders(string $filename, string $mimeType = 'application/octet-stream') |
| class GdprManager | app/Security/GdprManager.php | __construct(EntityStoreInterface $em);exportUserData(int $userId);anonymizeUser(int $userId) |
| class HoneypotProtection | app/Security/HoneypotProtection.php | __construct(string $honeyFieldName = 'my_name_field', string $timeFieldName = '_form_time', int $minimumSeconds = 2);generateFormFields();isSpam(array $data) |
| class IdorGuard | app/Security/IdorGuard.php | checkOwnership(int $resourceOwnerId, int $currentUserId, bool $isAdmin = false, string $resourceName = 'Resource');checkParticipant(array $allowedUserIds, int $currentUserId, bool $isAdmin = false) |
| class IntrusionDetectionSystem | app/Security/IntrusionDetectionSystem.php | inspectRequest(ServerRequestInterface $request);getAlerts();clearAlerts() |
| class PathSanitizer | app/Security/PathSanitizer.php | sanitizePath(string $path, ?string $baseDir = null);sanitizeFilename(string $filename) |
| interface RateLimiterInterface | app/Security/RateLimiterInterface.php | tooManyAttempts(string $key, int $maxAttempts);hit(string $key, int $decaySeconds = 60);attempts(string $key);resetAttempts(string $key);availableIn(string $key, int $decaySeconds = 60) |
| final class SessionManager | app/Security/SessionManager.php | __construct(private ?Translator $translator = null);getTranslator();createSession(int $userId, string $ip, string $userAgent);getUserSessions(int $userId);revokeSession(string $sessionId);revokeAllUserSessions(int $userId, ?string $exceptSessionId = null) |
| class SlidingWindowRateLimiter | app/Security/SlidingWindowRateLimiter.php | __construct(?CacheInterface $cache = null);attempts(string $key, int $decaySeconds = 60);hit(string $key, int $decaySeconds = 60);tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds = 60);resetAttempts(string $key);attempt(string $key, int $maxAttempts, int $decaySeconds) |
| class SqlInjectionGuard | app/Security/SqlInjectionGuard.php | inspect(mixed $input);escapeIdentifier(string $identifier) |
| class SuperAdminGuard | app/Security/SuperAdminGuard.php | isSuperAdmin(int\|string $userId) |
| class XssFilter | app/Security/XssFilter.php | sanitize(mixed $data);cleanHtml(string $html);escape(string $value) |

## app/Seo

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class RobotsController | app/Seo/RobotsController.php | index(Psr7Request $request) |
| class SeoManager | app/Seo/SeoManager.php | __construct(string $baseUrl = 'https://forum.local', ?string $siteName = null);renderTags(string $title, string $description, string $path = '/', ?string $imageUrl = null);renderSchemaJsonLd(string $title, string $description, string $authorName, string $datePublished) |
| class SitemapGenerator | app/Seo/SitemapGenerator.php | __construct(?EntityStoreInterface $em = null, string $baseUrl = 'http://localhost:8080');generate() |

## app/Settings

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class SettingsSchemaManager | app/Settings/SettingsSchemaManager.php | __construct(?Connection $connection = null);getSchema();getSetting(string $key, mixed $default = null);updateSetting(string $key, mixed $value);setSetting(string $key, mixed $value);updateSettings(array $data);saveSettings(array $data) |

## app/Storage

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| interface FilesystemInterface | app/Storage/FilesystemInterface.php | put(string $path, string $content);get(string $path);delete(string $path);exists(string $path);url(string $path);temporaryUrl(string $path, int $expiresInSeconds = 3600) |
| class ImageProcessor | app/Storage/ImageProcessor.php | generateThumbnail(string $sourcePath, string $targetPath, int $width = 200, int $height = 200);resize(string $filePath, int $width, int $height);thumbnail(string $filePath, int $width, int $height);watermark(string $filePath, string $text);convertToWebp(string $sourcePath, string $targetPath, int $quality = 85);getCdnUrl(string $relativePath, ?string $cdnDomain = null);generateVariantSizes(string $sourcePath, string $targetDir);optimize(string $filePath) |
| class LocalDriver implements FilesystemInterface | app/Storage/LocalDriver.php | __construct(?string $storageDir = null, string $baseUrl = '/storage/uploads');put(string $path, string $content);write(string $path, string $content);get(string $path);read(string $path);delete(string $path);exists(string $path);url(string $path);temporaryUrl(string $path, int $expiresInSeconds = 3600) |
| final class S3CompatibleDriver implements FilesystemInterface | app/Storage/S3CompatibleDriver.php | put(string $path, string $content);get(string $path);delete(string $path);exists(string $path);url(string $path);temporaryUrl(string $path, int $expiresInSeconds = 3600);checkBucketExists() |

## app/Table

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class TableBuilder | app/Table/TableBuilder.php | create();addStatCard(string $title, string\|int $value, string $icon = 'fa-chart-simple', string $color = 'brand', ?string $subtitle = null);setEnableStats(bool $enable = true);setEnableExport(bool $enable = true);addColumn(string $key, string $label, ?callable $formatter = null, string $align = 'left', bool $sortable = true);setRows(array $rows);addRow(array $row);setEmptyMessage(string $msg);setWidgets(bool $search = true, bool $sort = true, bool $viewToggle = true);enableBulkActions(string $bulkUrl, array $actions = [], string $idKey = 'id');enablePagination(int $perPage = 10, int $currentPage = 1, ?int $totalItems = null);setPerPageOptions(array $options);renderStatCards();renderToolbarWidgets();renderBulkBar();renderPaginationFooter(int $totalItems, int $page, int $perPage);render();toCsv();toJson() |

## app/Tenancy

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class TenantResolver | app/Tenancy/TenantResolver.php | resolve(Psr7Request $request) |

## app/Validation

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| abstract class FormRequest | app/Validation/FormRequest.php | __construct(?Validator $validator = null);authorize();validateRequest(ServerRequestInterface $request);getValidated();getErrors() |
| class AlphaNumericRule implements RuleInterface | app/Validation/Rules/AlphaNumericRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class AlphaRule implements RuleInterface | app/Validation/Rules/AlphaRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class BooleanRule implements RuleInterface | app/Validation/Rules/BooleanRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class ConfirmedRule implements RuleInterface | app/Validation/Rules/ConfirmedRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class DateRule implements RuleInterface | app/Validation/Rules/DateRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class ExistsRule implements RuleInterface | app/Validation/Rules/ExistsRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class FileRule implements RuleInterface | app/Validation/Rules/FileRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class ImageRule implements RuleInterface | app/Validation/Rules/ImageRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class InRule implements RuleInterface | app/Validation/Rules/InRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class IpRule implements RuleInterface | app/Validation/Rules/IpRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class JsonRule implements RuleInterface | app/Validation/Rules/JsonRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class MaxRule implements RuleInterface | app/Validation/Rules/MaxRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class MinRule implements RuleInterface | app/Validation/Rules/MinRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class NumericRule implements RuleInterface | app/Validation/Rules/NumericRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class RegexRule implements RuleInterface | app/Validation/Rules/RegexRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| interface RuleInterface | app/Validation/Rules/RuleInterface.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class UniqueRule implements RuleInterface | app/Validation/Rules/UniqueRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class UrlRule implements RuleInterface | app/Validation/Rules/UrlRule.php | validate(string $field, mixed $value, array $params = [], array $data = []);message(string $field, array $params = []) |
| class Validator | app/Validation/Validator.php | __construct(?EntityStoreInterface $em = null);validate(array $data, array $rules) |

## app/View

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class AssetManifest | app/View/AssetManifest.php | __construct(private readonly string $manifestPath = __DIR__ . '/../../public/assets/manifest.json');url(string $path);integrity(string $path);assets() |
| final class ComponentSlotEngine | app/View/ComponentSlotEngine.php | registerSlot(string $slotName, string\|callable $componentOrCallback, int $priority = 10, array $props = []);renderSlot(string $slotName, array $context = []);hasSlot(string $slotName);clear() |
| abstract class AbstractComponent implements ComponentInterface | app/View/Components/AbstractComponent.php | renderEditor(array $props = []) |
| class AlertComponent extends AbstractComponent | app/View/Components/AlertComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class CardComponent extends AbstractComponent | app/View/Components/CardComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| interface ComponentInterface | app/View/Components/ComponentInterface.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []);renderEditor(array $props = []) |
| class ComponentRegistry | app/View/Components/ComponentRegistry.php | getInstance();register(ComponentInterface $component);get(string $name);getByCategory(string $category);all();getCatalog();clear() |
| class DataTableComponent | app/View/Components/DataTableComponent.php | __construct(?Translator $translator = null);render(array $columns, array $items, array $actions = [], array $pagination = []) |
| class FooterComponent extends AbstractComponent | app/View/Components/FooterComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class ButtonComponent extends AbstractComponent | app/View/Components/Form/ButtonComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class InputComponent extends AbstractComponent | app/View/Components/Form/InputComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class CategoryListComponent extends AbstractComponent | app/View/Components/Forum/CategoryListComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class PollWidgetComponent extends AbstractComponent | app/View/Components/Forum/PollWidgetComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class PostComponent extends AbstractComponent | app/View/Components/Forum/PostComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class SearchBoxComponent extends AbstractComponent | app/View/Components/Forum/SearchBoxComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class ThreadListComponent extends AbstractComponent | app/View/Components/Forum/ThreadListComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class UserProfileCardComponent extends AbstractComponent | app/View/Components/Forum/UserProfileCardComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class HeroComponent extends AbstractComponent | app/View/Components/HeroComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class NavbarComponent extends AbstractComponent | app/View/Components/NavbarComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class RichTextComponent extends AbstractComponent | app/View/Components/RichTextComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class SeoMetaComponent extends AbstractComponent | app/View/Components/SeoMetaComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class SidebarComponent extends AbstractComponent | app/View/Components/SidebarComponent.php | getName();getCategory();getIcon();getDefaultProps();getEditableProps();render(array $props = [], array $slots = []) |
| class CategoryDataProvider implements DataProviderInterface | app/View/DataBinding/CategoryDataProvider.php | __construct(?Connection $connection = null);getName();getData(array $params = []) |
| interface DataProviderInterface | app/View/DataBinding/DataProviderInterface.php | getName();getData(array $params = []) |
| class ThreadDataProvider implements DataProviderInterface | app/View/DataBinding/ThreadDataProvider.php | __construct(?Connection $connection = null);getName();getData(array $params = []) |
| class MarkdownEditorFormatter implements RichEditorFormatterInterface | app/View/Editor/MarkdownEditorFormatter.php | render(string $content);sanitize(string $html) |
| interface RichEditorFormatterInterface | app/View/Editor/RichEditorFormatterInterface.php | render(string $content);sanitize(string $html) |
| class ThemeInputRenderer | app/View/Form/ThemeInputRenderer.php | getInstance();setActiveTheme(string $theme);getActiveTheme();text(string $name, mixed $value = '', array $attrs = []);password(string $name, array $attrs = []);email(string $name, mixed $value = '', array $attrs = []);url(string $name, mixed $value = '', array $attrs = []);number(string $name, mixed $value = '', array $attrs = []);textarea(string $name, mixed $value = '', int $rows = 3, array $attrs = []);select(string $name, array $options = [], mixed $selected = null, array $attrs = []);checkbox(string $name, bool $checked = false, array $attrs = []);group(string $label, string $fieldHtml, ?string $helpText = null, bool $required = false);card(string $title, string $icon, string $contentHtml, array $attrs = []) |
| class LayoutManager implements PageLayoutRepositoryInterface | app/View/PageBuilder/LayoutManager.php | __construct(?Connection $connection = null);saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0);getLayoutBySlug(string $slug, string $tenantId = 'default');getAllLayouts(string $tenantId = 'default');deleteLayout(string $slug, string $tenantId = 'default');getRevisions(int $layoutId);getDefaultHomeLayout() |
| class PageBuilderEngine | app/View/PageBuilder/PageBuilderEngine.php | __construct(?ComponentRegistry $registry = null);renderPage(array $layoutData, array $contextData = []);renderSection(array $section, array $contextData = []);renderRow(array $row, array $contextData = []);renderColumn(array $column, array $contextData = []);renderWidget(array $widget, array $contextData = []) |
| class PageBuilderRenderer | app/View/PageBuilder/PageBuilderRenderer.php | renderLayout(string $slug, array $contextData = [], ?string $layout = 'main') |
| class FeaturesGridTemplate | app/View/PageBuilder/Templates/FeaturesGridTemplate.php | getName();getCategory();getLayout() |
| class HeroSectionTemplate | app/View/PageBuilder/Templates/HeroSectionTemplate.php | getName();getCategory();getLayout() |
| class TemplateRegistry | app/View/PageBuilder/Templates/TemplateRegistry.php | __construct();getInstance();register(object $template);get(string $name);all();getCatalog() |
| class ShortcodeEngine | app/View/ShortcodeEngine.php | register(string $name, callable $callback);parse(string $content);clear() |
| final class SlotRegistry | app/View/SlotRegistry.php | register(string $slotName, string\|callable $componentOrCallback, int $priority = 10, array $props = []);render(string $slotName, array $context = []);getSlots();hasSlot(string $slotName);clear() |
| class TemplateEngine | app/View/TemplateEngine.php | __construct(?ThemeManager $themeManager = null);render(string $view, array $data = [], ?string $layout = null);filterInactivePlugins(string $html) |
| interface LicenseVerifierInterface | app/View/Theme/LicenseVerifierInterface.php | verify(string $themeSlug, string $licenseKey) |
| class StyleLoader | app/View/Theme/StyleLoader.php | getInstance();register(string $handle, string $src, string $type = 'css', array $attributes = [], bool $inFooter = true);load(?array $handles = null);loadDefaults();enqueue(string $handle);dequeue(string $handle);renderStyles();renderScripts(bool $footer = true);clear();getRegistry() |
| class ThemeAssetEnqueuer | app/View/Theme/ThemeAssetEnqueuer.php | getInstance();enqueueStyle(string $handle, string $src, array $deps = [], string $version = '1.0.0');enqueueScript(string $handle, string $src, array $deps = [], string $version = '1.0.0', bool $inFooter = true);renderStyles();renderScripts(bool $footer = true);clear() |
| class ThemeCompiler | app/View/Theme/ThemeCompiler.php | __construct(?ThemeCustomizer $customizer = null, ?string $distPath = null);compileThemeCss(string $themeSlug) |
| final class ThemeHookEngine | app/View/Theme/ThemeHookEngine.php | addHook(string $hookName, callable $callback, int $priority = 10);renderHook(string $hookName, mixed $args = []);dispatchHook(string $hookName, mixed $args = []);clear() |
| class ThemeInheritanceResolver | app/View/Theme/ThemeInheritanceResolver.php | __construct(?ThemeManager $themeManager = null);resolveTemplateCascade(string $template, string $activeTheme) |
| class ThemeLicensingEngine | app/View/Theme/ThemeLicensingEngine.php | __construct(?string $storagePath = null, ?LicenseVerifierInterface $verifier = null);verifyLicense(string $themeSlug, string $licenseKey);isEnabled();isLicensed(string $themeSlug);revokeLicense(string $themeSlug);getLicenseInfo(string $themeSlug) |
| final class ThemeMarketplaceClient implements ThemeMarketplaceProviderInterface | app/View/Theme/ThemeMarketplaceClient.php | isEnabled();getRepositoryUrl();getFeaturedThemes();downloadThemePackage(string $slug) |
| final class ThemePackageInstaller | app/View/Theme/ThemePackageInstaller.php | __construct(?string $themesPath = null);validateManifest(array $manifest);installFromZip(string $zipPath) |
| class ThemePresetManager | app/View/Theme/ThemePresetManager.php | __construct(?ThemeCustomizer $customizer = null);getAvailablePresets();applyPreset(string $themeName, string $presetKey) |
| class ThemeCustomizer implements ThemeCustomizationRepositoryInterface | app/View/ThemeCustomizer.php | __construct(?Connection $connection = null);getCustomizations(string $themeName, string $tenantId = 'default');saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default');saveBatch(string $themeName, array $customizations, string $tenantId = 'default');generateCustomCss(string $themeName, string $tenantId = 'default');resetCustomizations(string $themeName, string $tenantId = 'default') |
| class ThemeManager | app/View/ThemeManager.php | __construct(string $activeTheme = 'default', ?string $themesPath = null);getActiveTheme();setActiveTheme(string $theme);setPreviewTheme(?string $theme);resolveTemplate(string $template);themeAsset(string $path, bool $isDev = false);getThemeConfig(string $themeName);getAvailableThemes() |
| class WidgetRegion | app/View/WidgetRegion.php | registerWidget(string $region, callable $widget);renderRegion(string $region, array $params = []);clear() |

## app/Webhooks

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| class WebhookDispatcher | app/Webhooks/WebhookDispatcher.php | __construct(?Logger $logger = null, ?WebhookTargetValidator $targetValidator = null);generateSignature(string $payload, string $secret);verifySignature(string $payload, string $signature, string $secret);dispatch(string $targetUrl, array $eventData, string $secret) |
| final class WebhookTargetValidator | app/Webhooks/WebhookTargetValidator.php | __construct(private readonly ?Closure $resolver = null);validate(string $url) |

## İndeks sınırları

- `app/Infrastructure/Persistence/Metadata/entity_metadata.php` üretilmiş metadata olduğundan tip indeksinden çıkarılmıştır; aşağıdaki iki metadata tipi ise runtime'da kullanıldığı için dahildir.
- themes/, lang/, database/migrations/, config/, routes/ ve tests/ PHP dosyaları tip bildirmedikleri veya farklı bir indeks gerektirdikleri için ilgili hafıza dosyalarında ele alınır.

## Metadata ve generator tamamlaması

| Bildirim | Dosya | Public metodlar |
|---|---|---|
| final class EntityMetadata | app/Infrastructure/Persistence/Metadata/EntityMetadata.php | __construct(...);columnForProperty(string $property);propertyForColumn(string $column) |
| final class EntityMetadataRegistry | app/Infrastructure/Persistence/Metadata/EntityMetadataRegistry.php | __construct(?array $definitions = null);get(string $entityClass);has(string $entityClass);all() |
| class MakePluginCommand | app/Console/Commands/MakePluginCommand.php | getName();getDescription();execute(array $args) |
| final readonly class HttpResponse | app/Application/Data/HttpResponse.php | __construct(...);isSuccessful() |
