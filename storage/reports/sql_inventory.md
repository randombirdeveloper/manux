# SQL Envanteri ve Mimari Denetim Raporu

- **Inspected Files:** 4177
- **Total SQL Matches:** 2824
- **Direct Service Violations:** 196

## Category Breakdown

| Category | Count | Status |
|---|---|---|
| Core Engine (`core_engine`) | 265 | Permitted |
| Schema & Migrations (`schema_migration`) | 530 | Blueprint Migration Scope |
| SQLite Compatibility (`sqlite_compat`) | 52 | Isolated Dialect |
| Tests (`test`) | 1047 | Isolated Test Suite |
| Non-SQL Matches (`non_sql_match`) | 7 | Permitted |
| Complex Reporting (`complex_reporting_query`) | 0 | Requires QueryBuilder Subquery |
| Repositories (`repository_eligible_for_orm`) | 727 | ORM/QueryBuilder Target |
| **Business Service Raw SQL (`business_service_raw_sql`)** | **196** | **Violation :x:** |
| **Application Query (`application_query`)** | **0** | **Clean :white_check_mark:** |

## Direct Business Service & Controller Violations

| File | Line | Operation | Dynamic | Suggested Transformation |
|---|---|---|---|---|
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 68 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 68 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 69 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 69 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 196 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/BackfillThreadSlugsCommand.php` | 196 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 59 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 59 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 74 | `PDO->exec` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 74 | `CREATE_TABLE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 82 | `PDO->exec` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 82 | `CREATE_TABLE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 96 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 97 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 98 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 115 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 115 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 147 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 147 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 176 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 176 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 184 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 184 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 197 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 201 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Console/Commands/MigrateToV2Command.php` | 201 | `SHOW_STATUS` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/PersonalFeedQueryService.php` | 159 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/PersonalFeedQueryService.php` | 159 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 37 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 37 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 43 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 43 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 56 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 56 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 110 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 110 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 118 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 118 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 120 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 120 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 161 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 161 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 174 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 174 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 183 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 183 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 190 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 190 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 198 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 198 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 221 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 221 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 233 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 233 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 237 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 237 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 249 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 249 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 252 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 252 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 256 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedPreferenceService.php` | 256 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 50 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 50 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 66 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 66 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 80 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 80 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 87 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 87 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 93 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionManager.php` | 93 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 43 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 43 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 48 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 48 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 53 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTelemetryService.php` | 53 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 48 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 48 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 74 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 74 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 98 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 98 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 124 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/UnifiedSearchService.php` | 124 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 28 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 28 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 36 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 36 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 55 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 55 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 63 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 63 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 87 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 126 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 183 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 183 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 187 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 187 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 199 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 199 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 245 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedTopicFeatureIndexer.php` | 245 | `DELETE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 65 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 65 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 70 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 70 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 77 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 78 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 80 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 177 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 177 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 197 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 197 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 205 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 205 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 222 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedSessionItemGenerator.php` | 222 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 66 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 66 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 74 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 75 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 77 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 172 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 201 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 226 | `PDO->query` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 226 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 236 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Discovery/Application/Service/FeedContentHydrator.php` | 262 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 28 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 28 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 37 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 37 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 47 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 47 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 59 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 59 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 83 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 83 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 92 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 92 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 120 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignDraftService.php` | 120 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 138 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 138 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 179 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 179 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 182 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 182 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 199 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 199 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 204 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 204 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 224 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 224 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 234 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 234 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 272 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignPublishService.php` | 272 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 38 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 38 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 75 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 75 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 112 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 112 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 124 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 124 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 139 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 139 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 155 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 155 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 176 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignRollbackService.php` | 176 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 15 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 15 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 20 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 20 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 25 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 25 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 34 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 34 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 54 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 54 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 58 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 58 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 72 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignCategoryPublisher.php` | 72 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 29 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 29 | `SELECT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 35 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 35 | `UPDATE` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 42 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 42 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 50 | `PDO->prepare` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |
| `app/Modules/Experience/Application/Service/DesignLayoutPublisher.php` | 50 | `INSERT` | No | Raw SQL in business service or controller; extract to domain repository or use EntityManager/QueryBuilder. |

## Repositories Eligible for ORM / QueryBuilder Migration

| File | Line | Operation | Dynamic |
|---|---|---|---|
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 38 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 38 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 55 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 55 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 72 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 78 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 95 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 109 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 126 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 140 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 161 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 161 | `UPDATE` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 174 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 174 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 203 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 203 | `DELETE` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 217 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 217 | `UPDATE` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 234 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseMediaPresetRepository.php` | 242 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 22 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 22 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 38 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 38 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 46 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 46 | `UPDATE` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 61 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 61 | `UPDATE` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 76 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 76 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 104 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 104 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 112 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 112 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 121 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 121 | `UPDATE` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 140 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabaseModerationRepository.php` | 140 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 22 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 22 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 36 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 36 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 45 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 45 | `SELECT` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 54 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 54 | `DELETE` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 61 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 61 | `INSERT` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 78 | `PDO->prepare` | No |
| `app/Infrastructure/Persistence/DatabasePasskeyRepository.php` | 78 | `SELECT` | No |

*(Showing first 50 of 727 repository query instances)*

## Documentation SQL References

Total 599 SQL keywords identified in documentation files.

