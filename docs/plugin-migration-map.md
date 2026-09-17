# Plugin Migration Haritası

**Tarih:** 2026-09-17  
**Durum:** 50/51 Manifest Entegre (%98)

## Giriş

Bu doküman, sistemdeki tüm eklentilerin eski WordPress-benzeri `PluginManager` / `PluginInterface` yapısından modern manifest tabanlı Framework `Extension` (`extension.json` + `FeatureProviderInterface` + `BootCoordinator`) yapısına geçiş durumunu takip eder.

## Eklenti Envanteri ve Durum Matrisi

| Eklenti Adı | Konum | `extension.json` | Modern Provider | Durum |
|---|---|---|---|---|
| AdultContentPlugin | `app/Plugins/AdultContentPlugin` | Var | Var | migrated |
| AiAssistantPlugin | `app/Plugins/AiAssistantPlugin` | Var | Var | migrated |
| AiModeratorPlugin | `app/Plugins/AiModeratorPlugin` | Var | Var | migrated |
| AnalyticsDashboardPlugin | `app/Plugins/AnalyticsDashboardPlugin` | Var | Var | migrated |
| AnnouncementPlugin | `app/Plugins/AnnouncementPlugin` | Var | Var | migrated |
| AntiSpamPlugin | `app/Plugins/AntiSpamPlugin` | Var | Var | migrated |
| AttachmentPlugin | `app/Plugins/AttachmentPlugin` | Var | Var | migrated |
| BadgePlugin | `app/Plugins/BadgePlugin` | Var | Var | migrated |
| BlogPlugin | `app/Plugins/BlogPlugin` | Var | Var | migrated |
| BookmarksPlugin | `app/Plugins/BookmarksPlugin` | Var | Var | migrated |
| DirectMessagePlugin | `app/Plugins/DirectMessagePlugin` | Var | Var | migrated |
| DiscordTelegramNotifierPlugin | `app/Plugins/DiscordTelegramNotifierPlugin` | Var | Var | migrated |
| DiscoveryFeedPlugin | `app/Plugins/DiscoveryFeedPlugin` | Var | Var | migrated |
| ForumOverviewPlugin | `app/Plugins/ForumOverviewPlugin` | Var | Var | migrated |
| HoneypotAuthPlugin | `app/Plugins/HoneypotAuthPlugin` | Var | Var | migrated |
| KnowledgeBasePlugin | `app/Plugins/KnowledgeBasePlugin` | Var | Var | migrated |
| LiveInteractionsPlugin | `app/Plugins/LiveInteractionsPlugin` | Var | Var | migrated |
| MailTesterPlugin | `app/Plugins/MailTesterPlugin` | Var | Var | migrated |
| MediaLibraryPlugin | `app/Plugins/MediaLibraryPlugin` | Var | Var | migrated |
| MentionPlugin | `app/Plugins/MentionPlugin` | Var | Var | migrated |
| MyAnimeListPlugin | `app/Plugins/MyAnimeListPlugin` | Var | Var | migrated |
| NewsletterPlugin | `app/Plugins/NewsletterPlugin` | Var | Var | migrated |
| OAuthPlugins | `app/Plugins/OAuthPlugins` | Var | Var | migrated |
| PageBuilderPlugin | `app/Plugins/PageBuilderPlugin` | Var | Var | migrated |
| PollPlugin | `app/Plugins/PollPlugin` | Var | Var | migrated |
| ProfileDecorationPlugin | `app/Plugins/ProfileDecorationPlugin` | Var | Var | migrated |
| ProfileVisitorsPlugin | `app/Plugins/ProfileVisitorsPlugin` | Var | Var | migrated |
| PwaPlugin | `app/Plugins/PwaPlugin` | Var | Var | migrated |
| ReactionsPlugin | `app/Plugins/ReactionsPlugin` | Var | Var | migrated |
| RealtimeLiveStreamPlugin | `app/Plugins/RealtimeLiveStreamPlugin` | Var | Var | migrated |
| ReputationContentConcealPlugin | `app/Plugins/ReputationContentConcealPlugin` | Var | Var | migrated |
| ReputationStorePlugin | `app/Plugins/ReputationStorePlugin` | Var | Var | migrated |
| RichEditorPlugin | `app/Plugins/RichEditorPlugin` | Var | Var | migrated |
| SavedSearchPlugin | `app/Plugins/SavedSearchPlugin` | Var | Var | migrated |
| SecurityEnhancementsPlugin | `app/Plugins/SecurityEnhancementsPlugin` | Var | Var | migrated |
| SimilarTopicDetectorPlugin | `app/Plugins/SimilarTopicDetectorPlugin` | Var | Var | migrated |
| SiteSeoPlugin | `app/Plugins/SiteSeoPlugin` | Var | Var | migrated |
| SocialMediaPlugin | `app/Plugins/SocialMediaPlugin` | Var | Var | migrated |
| SocialRelationsPlugin | `app/Plugins/SocialRelationsPlugin` | Var | Var | migrated |
| SpaNavigationPlugin | `app/Plugins/SpaNavigationPlugin` | Var | Var | migrated |
| SpotlightPlugin | `app/Plugins/SpotlightPlugin` | Var | Var | migrated |
| ThreadSeoPlugin | `app/Plugins/ThreadSeoPlugin` | Var | Var | migrated |
| ThreadSubscriptionsPlugin | `app/Plugins/ThreadSubscriptionsPlugin` | Var | Var | migrated |
| TopicDraftPlugin | `app/Plugins/TopicDraftPlugin` | Var | Var | migrated |
| TopicTemplatesPlugin | `app/Plugins/TopicTemplatesPlugin` | Var | Var | migrated |
| TwoFactorAuthPlugin | `app/Plugins/TwoFactorAuthPlugin` | Var | Var | migrated |
| UserBlockPlugin | `app/Plugins/UserBlockPlugin` | Var | Var | migrated |
| WarningSystemPlugin | `app/Plugins/WarningSystemPlugin` | Var | Var | migrated |
| WebPushPlugin | `app/Plugins/WebPushPlugin` | Var | Var | migrated |
| WebhookPlugin | `app/Plugins/WebhookPlugin` | Var | Var | migrated |
| SampleAnnouncement | `plugins/SampleAnnouncement` | Yok | Legacy Only | legacy-only |
