> Son güncelleme: 2026-09-02

# Ayrıntılı Test İndeksi

Bu indeks, her test dosyasını ve tek satırda tanımlanan test metodlarını gösterir. Test adı, kapsanan davranışın en kesin kısa açıklamasıdır; fixture/DB kurulum ayrıntıları için aynı suite altındaki dosya ve tests/Support/ okunur.

## Architecture (22 dosya)

| Test dosyası | Test metodları |
|---|---|
| Architecture/AdminNavigationContractTest.php | testEveryNavigationTargetIsCanonicalReadableAndPermissionProtected() |
| Architecture/AdminRoutePermissionCoverageTest.php | testEveryProtectedAdminRouteHasResourcePermissionMetadata() |
| Architecture/AssetManifestAndCspTest.php | testManifestFilesMatchSourceHashesAndIntegrity();testAssetHelperResolvesHashedManifestEntry();testTemplatesDoNotBypassManifestOrRegisterDuplicateAdminAssets();testCspDisallowsInlineAndEvalExecution() |
| Architecture/ControllerPersistenceBoundaryTest.php | testControllersDependOnPortsInsteadOfPersistenceDetails() |
| Architecture/DestructiveRouteMethodContractTest.php | testDestructiveAdminRoutesUseDeleteSemantics() |
| Architecture/EntityMagicMethodPolicyTest.php | testEntitiesDoNotUseGetOrSetMagicMethods() |
| Architecture/EscapedTranslationRenderingTest.php | testTemplateTranslationOutputIsEscaped() |
| Architecture/FrontendBehaviorPolicyTest.php | testTemplatesContainNoInlineStylesOrEventHandlers();testJavaScriptContainsNoNativeDialogs();testExecutableTemplateScriptsUseExternalSources() |
| Architecture/LayerDependencyAndExceptionPolicyTest.php | testDomainHasNoOuterLayerDependency();testApplicationSourceContainsNoSilentCatch();testProductionPhpFilesDeclareAtMostOneNamedType() |
| Architecture/MigrationHistoryImmutabilityTest.php | testReleasedMigrationChecksumsMatchManifest() |
| Architecture/NoFirstPartyCommentsTest.php | testFirstPartyPhpContainsNoCommentTokens();testFrontendAndShellSourcesContainNoComments() |
| Architecture/NoUserVisibleHardcodedTextTest.php | testTemplatesContainNoLiteralVisibleTextOrAccessibilityLabels();testLogsAndCliOutputDoNotStartWithLiteralProse();testFormLabelsAndPlaceholdersUseTranslations() |
| Architecture/PerformanceQueryCountTest.php | testCategoryAndThreadBatchRetrievalHasBoundedQueries() |
| Architecture/ProductionAdapterPolicyTest.php | testGraphQLDoesNotUsePseudoParsing();testMarketplaceAndLicensingDoNotReturnSyntheticSuccess();testQueueDeserializationUsesAnExplicitAllowlist();testControllersDoNotConstructFallbackServices() |
| Architecture/RouteRegistryContractTest.php | testNamesCallbacksMethodsAndReverseRoutingAreCanonical();testLocalizedMethodAndPathPairsDoNotCollide();testUnknownNamedRouteFailsExplicitly() |
| Architecture/SilentCatchPolicyTest.php | testNoEmptyCatchBlocksInApp();testCatchBlocksContainMeaningfulHandling() |
| Architecture/StrictTypesCoverageTest.php | testEveryFirstPartyPhpFileDeclaresStrictTypes() |
| Architecture/SweetAlertDatasetContractTest.php | testEveryConfirmationFormProvidesTheDatasetContract();testConfirmationDatasetEscapesAndCompletesAttributes();testAdminJavascriptConsumesDatasetAndInjectsCsrfField() |
| Architecture/TranslationCatalogParityTest.php | testLocaleCatalogsContainTheSameKeys() |
| Architecture/TranslationPlaceholderParityTest.php | testTranslationPlaceholdersMatchAcrossLocales() |
| Architecture/TranslationUsageExistsTest.php | testEveryLiteralTranslationKeyExistsInAllLocales() |
| Architecture/UnitTestIsolationTest.php | testUnitTestsDoNotAccessExternalAdaptersDirectly() |

## Unit (109 dosya)

| Test dosyası | Test metodları |
|---|---|
| Unit/AdminAuthAndLayoutTest.php | testAdminAuthFormRendering();testAdminAuthInvalidCredentials();testAdminDashboardRendersStandaloneAdminLayout() |
| Unit/AdminAuthMiddlewareTest.php | testUnauthenticatedAdminRequestRedirectsToLogin();testLoginRoutePassesThroughWithoutAuth();testAuthenticatedAdminRequestPassesThrough() |
| Unit/AdminRoleManagementTest.php | testIndexRendersRolesTableAndCreateModalButton();testCreateRoleWithValidInput();testCreateRoleWithEmptyNameShowsValidationError();testUpdateRoleSuccessfully();testUpdateRoleWithInvalidData();testDeleteMissingRoleReturnsValidationError();testDeleteSystemRoleFailsWithProtectionMessage();testEditPermissionsViewRendersAllPermissionGroups();testStorePermissionsSavesSuccessfully();testDeleteGuestSystemRoleFailsWithProtectionMessage();testGuestRolePermissionResolution() |
| Unit/AdminSessionFlagCannotBypassPermissionTest.php | testLegacySessionFlagWithoutPrincipalCannotEnterAdmin() |
| Unit/ApiPrincipalAndScopeSecurityTest.php | testValidSignatureForMissingPrincipalIsRejected();testPersonalAccessTokenScopeMustCoverRoutePermission();testPersonalAccessTokenWildcardScopeAllowsCoveredRoutePermission() |
| Unit/ApiResourcesAndPoliciesExhaustiveTest.php | testCategoryResourceFormatting();testPostResourceFormatting();testThreadResourceFormatting();testUserResourceFormatting();testCategoryPolicyPermissions();testThreadPolicyPermissions();testUserPolicyPermissions() |
| Unit/ApiVersioningAndRoutingTest.php | testApiV2VersioningRouteResolution() |
| Unit/AppTest.php | testAppInitializationAndContainerAccess();testAppHandlesRequestAndReturnsLocalizedResponseInEnglish();testAppHandlesRequestAndReturnsLocalizedResponseInTurkish() |
| Unit/AuditLoggerTest.php | testAuditLogCreation() |
| Unit/Auth/TotpServiceTest.php | testSecretGenerationAndQrCodeUrl();testTwoFactorMiddlewareRejectsUnverifiedUser();testTwoFactorMiddlewarePassesVerifiedUser() |
| Unit/BackupCommandTest.php | testBackupCommandExecutionCreatesArchiveFile() |
| Unit/Cache/Psr6AndMemcachedCacheTest.php | testMemcachedCacheDriverFallbackWhenNotAvailable();testPsr6CachePoolBasicOperations();testPsr6DeferredCommit() |
| Unit/CommandPaletteTest.php | testRegisterAndGetCommands();testSearchCommands() |
| Unit/ComponentRegistryTest.php | testComponentRegistrationAndRetrieval();testCategoryFiltering();testCatalogGeneration();testComponentRendering() |
| Unit/Components/CommandPaletteComponentTest.php | testCommandListGenerationForMember();testCommandListGenerationForAdmin() |
| Unit/ConfigSystemTest.php | testConfigLoadAndDotNotationAccess() |
| Unit/ConsoleCliPaletteTest.php | testDbSchemaInspectCommandExecution() |
| Unit/ContainerTest.php | testCanBindAndResolveClass();testCanBindInterfaceToImplementation();testAutowiringResolvesNestedDependencies();testClosureBindingResolution();testNonInstantiableClassThrowsException() |
| Unit/Controllers/RichEditorUploadApiTest.php | testUploadApiValidationWithInvalidExtension();testUploadApiSuccessfulImageUpload() |
| Unit/Controllers/SwaggerUiControllerTest.php | testSwaggerUiIndexAndSpecResponse() |
| Unit/ConvertedAssertionScopeTest.php | testClosureAssertionsRemainInTestCaseScope();testAnonymousCollaboratorReturnsValueForOuterAssertion() |
| Unit/CoreHelpersAndPsr7Test.php | testAppHelper();testTranslationHelpers();testUrlAndAssetHelpers();testPsr7UriMethods();testCustomExceptions() |
| Unit/CorePipelineSecurityTest.php | testHookActionAndFilter();testEventDispatcher();testCacheTagAndStampedeRemember();testPipelineAndMiddlewares();testRateLimiterWithI18nResponse();testXssSanitizer() |
| Unit/CqrsBadgeCommandHandlerTest.php | testCreateBadgeSuccessfully();testCreateBadgeInvalidDataThrowsValidation();testUpdateBadgeSuccessfully();testUpdateNonExistentBadgeThrowsNotFound();testDeleteBadgeSuccessfully() |
| Unit/CqrsCategoryCommandHandlerTest.php | testCreateCategorySuccessfully();testCreateDuplicateCategoryThrowsValidation();testUpdateCategorySuccessfully();testUpdateNonExistentCategoryThrowsNotFound();testDeleteCategorySuccessfully() |
| Unit/CqrsConversationCommandHandlerTest.php | testStartConversationSuccessfully();testStartConversationRecipientNotFound();testSendMessageSuccessfully();testSendMessageValidationFailure() |
| Unit/CqrsNotificationCommandHandlerTest.php | testMarkSingleNotificationRead();testMarkSingleNotificationNotFound();testMarkSingleNotificationForbidden();testMarkAllNotificationsRead() |
| Unit/CqrsQueriesTest.php | testGetCategoryListQuery();testGetUserConversationsQuery();testGetConversationMessagesQuery();testGetUserNotificationsQuery();testGetPopularTagsQuery();testGetAvailableBadgesQuery() |
| Unit/CqrsRoleCommandHandlerTest.php | testCreateRoleSuccessfully();testCreateRoleDuplicateCodeThrowsValidationException();testCreateRoleShortNameThrowsValidationException();testUpdateRoleSuccessfully();testUpdateNonExistentRoleThrowsNotFound();testDeleteRoleSuccessfully();testDeleteSystemRoleThrowsForbiddenException() |
| Unit/CqrsSettingsCommandHandlerTest.php | testUpdateSettingsSuccessfully();testUpdateSettingsEmptyKeyThrowsValidation() |
| Unit/CqrsTagCommandHandlerTest.php | testCreateTagSuccessfully();testCreateDuplicateTagThrowsValidationException();testUpdateTagSuccessfully();testUpdateNonExistentTagThrowsNotFound();testDeleteTagSuccessfully() |
| Unit/CqrsTokenCommandHandlerTest.php | testCreateTokenSuccessfully();testCreateTokenValidationFailure();testRevokeTokenSuccessfully();testRevokeNonExistentTokenThrowsNotFound() |
| Unit/CqrsVoteBookmarkSubscriptionCommandHandlerTest.php | testCastVoteSuccessfullyAndToggle();testCastVoteInvalidValueThrowsValidation();testToggleBookmark();testToggleSubscription() |
| Unit/CsrfBearerAuthenticationTest.php | testValidBearerBypassesSessionCsrf();testInvalidBearerDoesNotBypassCsrf() |
| Unit/DefaultRoleMappingTest.php | testUserEntityDefaultRoleIdIsMember();testSettingsSchemaDefaultsForRoles() |
| Unit/DomainEventsTest.php | testDomainEventDispatchingAndSubscribers() |
| Unit/DynamicAdminPrefixTest.php | testAdminPrefixDefaultsToAdmin();testChangingAdminPrefixInSettingsUpdatesRoutesAndUrls();testAdminAuthMiddlewareEnforcesCustomPrefix() |
| Unit/ErrorHandlerAndRequestLoggerTest.php | testRequestLoggerMiddlewareAppendsCorrelationHeader();testExceptionHandlerRfc7807ProblemDetails() |
| Unit/Events/HookBusAndUiRendererTest.php | testActionAndFilterPriorityOrder();testUiHookRendererExecution() |
| Unit/ExpandedPoliciesTest.php | testPostPolicyRules();testCategoryAndUserPolicies() |
| Unit/ExtendedEntitiesTest.php | testTagEntityInitialization();testBadgeAndPollEntities();testPostRevisionAndConversationEntities() |
| Unit/FormAndSeoComponentsTest.php | testSeoMetaComponentRendering();testFormComponentsRegistrationAndRendering() |
| Unit/FormBuilderTest.php | testFormBuilderFluentApiAndRendering() |
| Unit/GlobalErrorHandlerRefactorTest.php | testDomainExceptionHierarchy();testExceptionHandlerJsonResponseForApiRequest();testExceptionHandlerValidationExceptionPayload();testExceptionHandlerHtmlResponseForWebRequest();testErrorHandlingMiddlewareCatchesExceptions();testAppHandleDelegatesToExceptionHandler();testGlobalErrorHandlerLogging() |
| Unit/GlobalErrorHandlerTest.php | testRegisterDisablesDisplayErrors();testHandleErrorThrowsErrorException() |
| Unit/HealthControllerAndLoggerTest.php | testHealthzLivenessEndpoint();testReadyzReadinessEndpoint();testLoggerCorrelationContext() |
| Unit/HoneypotCaptchaAndAuditTest.php | testHoneypotProtection();testCaptchaVerifier();testAuditLogger() |
| Unit/HookBusTest.php | testActionHooksExecutionOrder();testFilterHooksModification();testClearHooksResetsAll() |
| Unit/HttpMethodOverrideTest.php | testPostFormCanExplicitlyOverrideToDelete();testUnsupportedOverrideDoesNotChangeRequestMethod() |
| Unit/I18nMultilingualExpandedTest.php | testEnglishTranslationsMatrix();testTurkishTranslationsMatrix();testGermanTranslationsMatrix();testFallbackLocaleResolution();testPluralizationInAllLocales() |
| Unit/IdempotencyAndCorsTest.php | testIdempotencyMiddlewareCachesResponse();testCorsMiddlewareHeaders() |
| Unit/IsActiveEntitiesTest.php | testTagHasIsActivePropertyByDefault();testBadgeHasIsActivePropertyByDefault();testCategoryHasIsActivePropertyByDefault();testTagCanBeDeactivated();testBadgeCanBeDeactivated();testCategoryCanBeDeactivated();testBadgeMinReputationFiltersInactiveBadges() |
| Unit/JwtAndApiAuthTest.php | testJwtTokenGenerationAndValidation();testApiAuthMiddlewareRejectsMissingToken();testApiAuthMiddlewareAcceptsValidJwt() |
| Unit/KernelTest.php | testKernelHandlesCommandWithEnglishOutput();testKernelHandlesCommandWithTurkishOutput() |
| Unit/LocaleMiddlewareTest.php | testDetectsLocaleFromQueryParam();testDetectsLocaleFromAcceptLanguageHeader() |
| Unit/LocalizedApiAndCliTest.php | testLocalizedApiResponseHeadersAndMessage();testCliKernelHandlesLangFlagInGerman() |
| Unit/MemberRoleCannotAccessAdminTest.php | testAuthenticatedMemberWithoutAdminPermissionIsForbidden() |
| Unit/ModerationAndGamificationTest.php | testMentionParserExtractsAndRendersLinks();testReputationEnginePointsAndRankCalculation() |
| Unit/MybbHeaderBuilderTest.php | testMybbHeaderConfigDefaultTabs();testMybbHeaderBuilderRendering();testMybbHeaderConfigCustomTabAndSubItem() |
| Unit/NotFoundPagesTest.php | testPublicNotFoundPageRendersStyledView();testAdminNotFoundPageRendersDedicatedAdminView();testRouterReturnsAdminNotFoundPageForAdminRoutes() |
| Unit/NotificationPreferencesAndBroadcastChannelTest.php | testNotificationPreferenceDefaultsAndMutation();testBroadcastChannelSend();testNotificationManagerRespectsPreferences() |
| Unit/OpenApiGeneratorTest.php | testSpecArrayStructure();testJsonGeneration() |
| Unit/PaginatorAndResourceTest.php | testPaginatorStructureAndMetaLinks();testThreadResourceTransformation() |
| Unit/Plugins/ForumOverview/OverviewSettingsTest.php | testDefaultSettingsHaveExpectedValues();testJsonSerializationAndDeserializationRoundtrip();testLimitsAreClampedBetween1And20();testDisjointColumnsValidationThrowsWhenBlockShared();testAtLeastOneColumnBlockRequired();testDefaultTabMustBeInEnabledTabs();testAvatarOverridesLogic();testGetActiveBlocksInTabsAndColumnsMode();testCustomTitleRetrieval() |
| Unit/Plugins/ForumOverview/OverviewComponentTest.php | testComponentMetadataAndProperties();testComponentRegistryOwnerLifecycle();testComponentRendersViaOverviewDataService() |
| Unit/Plugins/ForumOverview/OverviewAvatarProviderTest.php | testInitialsAvatarGeneratedWhenNoPhoto();testPhotoUrlRendersImageTag();testDifferentSizes();testXssEscapingInUsername();testSlotRegistryIntegration() |
| Unit/Plugins/WebPushNotificationTest.php | testManifestAndServiceWorkerEndpoints();testKeyAndSubscriptionEndpointsWhenEnabled() |
| Unit/Psr7RequestTest.php | testFromGlobalsAndMethodAccessors();testImmutableMethodAndQueryMutators();testHeaderManagement() |
| Unit/Psr7ResponseTest.php | testDefaultStatusCodeAndBody();testStatusMutation();testBodyStreamWritingAndReading();testHeaderHandling() |
| Unit/RealtimeAndSearchDriversTest.php | testMercureDriverConfigurationAndPublish();testMeilisearchDriverConfigurationAndMethods() |
| Unit/RealtimeChannelAndPresenceTest.php | testChannelAuthorizer();testPresenceTrackerAndBroadcastManager() |
| Unit/RepositoryInterfaceContractTest.php | testEveryDomainRepositoryInterfaceHasImplementation();testBaseRepositoryMethodsExistOnAllImplementations();testRoleRepositoryInterfaceHasDomainMethods();testPermissionRepositoryInterfaceHasDomainMethods();testTagRepositoryInterfaceHasDomainMethods();testVoteRepositoryInterfaceHasDomainMethods();testTokenRepositoryInterfaceHasDomainMethods();testNotificationRepositoryInterfaceHasDomainMethods();testBookmarkRepositoryInterfaceHasDomainMethods();testSubscriptionRepositoryInterfaceHasDomainMethods();testSettingsRepositoryInterfaceHasDomainMethods();testAuditLogRepositoryInterfaceHasDomainMethods();testConversationRepositoryInterfaceHasDomainMethods();testQueueRepositoryInterfaceHasOperationalMethods();testBadgeRepositoryInterfaceHasDomainMethods();testImplementationCount() |
| Unit/ResilienceRedlockTest.php | testRedlockAcquiresAndReleasesLock() |
| Unit/RichEditorTest.php | testMarkdownFormatting();testSanitization() |
| Unit/RoleBadgeDesignCustomHtmlTest.php | testCustomHtmlModeDetectionAndRendering();testCustomHtmlSerializationRoundtrip() |
| Unit/RoleBadgeDesignGradientTest.php | testLinearGradientStyleGeneration();testRadialGradientStyleGeneration();testSerializationPreservesGradientAndBorder() |
| Unit/RoleBadgeDesignTest.php | testDefaultValuesAndStyleGeneration();testJsonSerializationRoundtrip();testPresetsReturnValidStyles() |
| Unit/RouterProblemDetailsAndBindingTest.php | testMethodNotAllowedReturnsProblemDetailsAndAllowHeader();testApiNotFoundReturnsProblemDetails();testInvalidIntegerRouteParameterReturnsBadRequest();testMissingHandlerParameterReturnsBadRequest();testBackedEnumRouteParameterIsConverted() |
| Unit/SearchIndexerTest.php | testSqlSearchFallback();testSearchManagerHealthCheck() |
| Unit/Security/AdvancedRateLimiterTest.php | testSlidingWindowRateLimiting() |
| Unit/Security/AuditDiffCalculatorTest.php | testDiffCalculationBetweenStates() |
| Unit/SidebarBuilderTest.php | testSidebarConfigDefaultSections();testSidebarBuilderRendering();testSidebarConfigCustomSectionAndItem();testSidebarCollapsibleChildItemsRendering() |
| Unit/SingletonTest.php | testSingletonTraitBehavior();testContainerSingletonResolution() |
| Unit/SiteSeoPluginUnitTest.php | testMetadataAndLifecycle() |
| Unit/SmtpMailerTest.php | testItBuildsAndDeliversAValidatedSymfonyEmail();testItRejectsHeaderInjectionBeforeTransportDelivery() |
| Unit/SocialMediaPluginTest.php | testSocialMediaPluginMetadata();testPluginAttachmentState() |
| Unit/SocialPlatformEnumTest.php | testSocialPlatformCasesAndProperties();testSocialPlatformValidation();testFromSafeSuccessAndFailure();testSocialPlatformOptions() |
| Unit/StyleLoaderTest.php | testDefaultBundleLoading();testParameterDrivenLoading();testCustomAssetRegistration() |
| Unit/TableBuilderBulkAndPaginationTest.php | testEnableBulkActionsInjectsMasterAndRowCheckboxes();testCustomBulkActionOptionsRenderInSelectDropdown();testEnablePaginationSlicesRowsAndRendersPaginationControls();testPaginationFooterContainsShowingEntriesText();testPerPageSelectorOptionsRender();testUnallowedPerPageValueRejectsExploitAndDefaultsToTen() |
| Unit/TableBuilderTest.php | testTableBuilderRenderingAndResponsiveViews();testTableBuilderEmptyState();testTableBuilderToolbarWidgetsRendering() |
| Unit/ThemeInputRendererTest.php | testRenderInputTypes();testRenderTextareaAndSelect();testRenderCheckboxAndGroupAndCard() |
| Unit/ThemePluginWidgetTest.php | testThemeManagerResolutionAndPreview();testShortcodeEngineParsing();testWidgetRegionRendering();testPluginManagerBootAndHooks() |
| Unit/ThreadPrefixIconEnumTest.php | testEnumHasNoneAndIconCases();testLabelReturnsTranslationKey();testOptionsReturnsValidSelectMapping() |
| Unit/ThreadSeoPluginUnitTest.php | testMetadataAndLifecycle() |
| Unit/TranslatableEntityTest.php | testCategoryMultilingualTranslations() |
| Unit/TranslatorPluralAndLocaleTest.php | testPluralizationWithChoice();testGermanLanguageSupport();testTurkishLanguagePluralization() |
| Unit/TranslatorTest.php | testTranslatesEnglishKey();testTranslatesTurkishKey();testPlaceholderReplacements();testNestedDotNotationTranslation();testFallbackLocaleWhenKeyMissingInTargetLocale();testReturnsKeyIfTranslationNotFoundInAnyLocale();testHasMethodChecksTranslationKeyExistence() |
| Unit/TwoFactorAuthPluginUnitTest.php | testMetadataAndLifecycle() |
| Unit/TwoFactorAuthTest.php | testSecretGeneration();testQrCodeUrlGeneration();testRecoveryCodesGeneration() |
| Unit/TwoFactorRequiredSettingTest.php | testTwoFactorRequiredSettingSchemaAndToggle() |
| Unit/UserStatusEnumTest.php | testUserStatusValuesAndLabels();testUserStatusFromValueParsing();testUserStatusRejectsInvalidValue();testUserEntityStatusMethods() |
| Unit/ValidationRulesAndFormRequestTest.php | testValidationRuleEngine();testFormRequestValidationFlow() |
| Unit/ValidationRulesDeepExhaustiveTest.php | testAlphaNumericRuleEdgeCases();testAlphaRuleEdgeCases();testBooleanRuleEdgeCases();testConfirmedRuleEdgeCases();testDateRuleEdgeCases();testInRuleEdgeCases();testIpRuleEdgeCases();testJsonRuleEdgeCases();testMaxRuleEdgeCases();testMinRuleEdgeCases();testNumericRuleEdgeCases();testRegexRuleEdgeCases();testUrlRuleEdgeCases();testValidatorMultipleRulesValidation();testValidatorFailureAccumulation() |
| Unit/ValidationRulesExhaustiveTest.php | testAlphaNumericRule();testAlphaRule();testBooleanRule();testConfirmedRule();testDateRule();testExistsRule();testFileRule();testImageRule();testInRule();testIpRule();testJsonRule();testMaxRule();testMinRule();testNumericRule();testRegexRule();testUniqueRule();testUrlRule() |
| Unit/ValueObjectsAndSpecificationsTest.php | testEmailValueObjectValidAndInvalid();testPostContentSanitizationAndLimits();testSlugGenerationAndTurkishCharHandling();testReputationPointsAdditionAndSubtraction();testActiveThreadAndSpamSpecifications() |
| Unit/ViewComponentsAndTemplatesTest.php | testFooterComponent();testNavbarComponent();testRichTextComponent();testSidebarComponent();testPollWidgetComponent();testSearchBoxComponent();testUserProfileCardComponent();testHeroSectionTemplate();testFeaturesGridTemplate();testBreadcrumbRendering() |
| Unit/ViewComponentsDeepRenderingTest.php | testDataTableComponentRendersEmptyDatasetWithNoRecordsText();testDataTableComponentRendersItemsFormatterAndActions();testAlertComponentVariants();testCardComponentHeaderFooterBody();testButtonComponentVariantsAndDisabledState();testInputComponentPropsAndError();testRichTextComponentOutput();testHeroComponentTitleSubtitleAndCta();testSeoMetaComponentRendering() |
| Unit/ViteAssetAndThemePreviewTest.php | testThemePreviewMode();testViteAssetResolution() |
| Unit/WebAuthControllerTest.php | testLoginFormRendering() |
| Unit/WebhookTargetValidatorTest.php | testValidatorRejectsUnsafeTargets(string $url);testValidatorReturnsPinnedPublicAddress();testValidatorRejectsPrivateResolvedAddress() |
| Unit/WebhooksModerationSeoTest.php | testWebhookSignatureGenerationAndVerification();testSeoManagerMetaAndSchemaLd() |
| Unit/XssFilterHardeningTest.php | testStripsDangerousTagsAndAttributes();testStripsEventHandlers();testStripsJavascriptScheme() |

## Feature (3 dosya)

| Test dosyası | Test metodları |
|---|---|
| Feature/ControllersExhaustiveTest.php | testHomeController();testThreadController();testAssetController();testNotificationApiController();testVoteApiController();testBookmarkApiController();testSubscriptionApiController();testPollApiController();testTagAndBadgeApiControllers();testConversationApiController() |
| Feature/EnterpriseModulesTest.php | testTenantResolverFromHeaderAndSubdomain();testCircuitBreakerStateAndFallback();testFeatureFlagsToggle();testMetricsCollectorOutput();testGraphQLControllerQueryResolution();testOAuthProviderAuthorizationUrl();testS3CompatibleDriverMockStorage() |
| Feature/ExhaustiveCategoryAndTopicFeaturesTest.php | testCategoryStoreWithFontAwesomeIconAndAutoSlug();testCategoryStoreWithUrlImage();testCategoryFileUploadSecurityExtensionFilter();testTopicStoreWithCustomAuthorAndPrefix();testTopicBulkOwnershipTransfer();testAdminTopicIndexRendersAuthorAvatars();testFormBuilderEnctypeDetectionForFiles();testCategoryAndTopicXssEscaping();testCategoryRoleAccessStoreAndRetrieve();testCategoryMoveUpAndMoveDown();testCategoryBulkSetParentAndSetRoles();testCategoryBlacklistRoleAccess();testCategoryCascadeAndDeleteReassignModes() |

## Integration (99 dosya)

| Test dosyası | Test metodları |
|---|---|
| Integration/AdminBulkActionsTest.php | testTagBulkActionRedirectsSuccessfully();testBadgeBulkActionRedirectsSuccessfully();testPrefixBulkActionRedirectsSuccessfully();testWebhookBulkActionRedirectsSuccessfully();testAnnouncementBulkActionRedirectsSuccessfully();testSocialBulkActionRedirectsSuccessfully();testCustomPageBulkActionRedirectsSuccessfully() |
| Integration/AdminControllersTest.php | testAdminQueueControllerStats();testAdminSearchControllerReindex();testAdminSearchControllerLiveSearch();testAdminLogControllerLogs();testAdminAuditControllerIndex() |
| Integration/AdminCustomPageTest.php | testCustomPagesRoutesAndLocalization() |
| Integration/AdminEnhancedModulesTest.php | testSystemControllerRendersHtmlAndJson();testSecurityCenterBanAndUnbanFlow();testMaintenanceControllerOperations();testMediaControllerOperations();testAnnouncementControllerCrud();testMailTestControllerDispatch();testSpotlightSearchController();testTableBuilderExportCsvAndJson();testQueryLoggerMiddlewareAttachesHeadersInDebugMode() |
| Integration/AdminNewModulesTest.php | testAdminPollControllerLifecycle();testAdminWebhookControllerLifecycle();testAdminNotificationTemplateControllerLifecycle();testAdminOutboxControllerLifecycle();testAdminPostRevisionControllerLifecycle();testAdminWebhookDeliveryController();testAdminHoneypotControllerLifecycle();testAdminTokenControllerLifecycle();testAuthOAuthWebControllerRedirectAndCallback();testStorageDriversTemporaryUrl();testMeilisearchDriverMethods() |
| Integration/AdminPanelComponentsTest.php | testTableBuilderSortableColumnsHeader();testFormBuilderCustomCheckboxStyling();testFormBuilderIconInputRendering();testFormBuilderCustomSelectRendering();testFormBuilderSearchableSelectRendering();testFormBuilderMultipleSelectRendering();testFormBuilderMultipleSelectHiddenInputs();testThemeCustomizerPartialRendering();testPersistentSidebarHeaderToggle();testSidebarNoDuplicateToggleButton();testThemeAccentCssVariablesIntegration();testThemeAccentJsFullVariableSync();testFormBuilderCsrfHiddenField();testTranslucentInputBorders();testAdminRoleControllerIndexAndEditResponses() |
| Integration/AdminPrefixControllerIconTest.php | testAddFormRendersIconSelectDropdown() |
| Integration/AdminSocialControllerTest.php | testAdminSocialControllerIndexAndAdd();testAdminSocialControllerStoreAndValidation();testAdminSocialControllerEditAndUpdate();testAdminSocialControllerDestroyAndReorder();testSocialLinksGlobalHelper();testAdminSocialControllerReorderAjax() |
| Integration/AdvancedRateLimiterTest.php | testHitAndAttempts();testTooManyAttempts();testResetAttempts() |
| Integration/AdvancedSecurityHardeningTest.php | testSqlInjectionGuardBlocksCommentAndUnionEvasion();testPathSanitizerBlocksStreamWrappersAndRfi();testFileUploadSanitizerDetectsPolyglotPhpInImages();testIdorGuardEnforcesResourceOwnershipAndRoleAccess();testIntrusionDetectionSystemDetectsThreatPayloads();testCsrfMiddlewareRejectsMismatchedOriginHeader() |
| Integration/ApiMutationAuthenticationTest.php | testMutationWithoutBearerIsRejected();testActorComesFromVerifiedToken();testEveryNonPublicMutationUsesApiAuthentication() |
| Integration/ArrayMultilingualRouteTest.php | testRouteRegistryStructureAndTypes();testRouteHelperGeneratesLocalizedUrls();testWebRoutesRegisterInRouter() |
| Integration/AuthFlowTest.php | testRegistrationLoginPasswordResetFlow();testForgotPasswordDoesNotRevealWhetherAccountExists();testEmailVerificationManager() |
| Integration/AuthRbacPolicyTest.php | testRbacEnginePermissions();testGatePolicyAuthorization();testTwoFactorTotpVerification();testPersonalAccessToken() |
| Integration/CacheSystemTest.php | testSetAndGetCache();testCacheExpiration();testTaggedCacheFlush();testRememberClosure() |
| Integration/CategorySystemAndRbacInheritanceTest.php | testCategoryEntityStructureAndFields();testCategoryListComponentRendersSubcategoriesAndIcons();testRbacEngineRoleInheritanceAndI18nKeyTranslation();testAdminCategoryControllerIndexResponse() |
| Integration/ConfigurationFilesTest.php | testConfigFilesReturnValidArrays();testDotEnvExampleExists() |
| Integration/ConsoleCommandsExhaustiveTest.php | testMakeControllerCommandValidationAndExecution();testMakeEntityCommandValidationAndExecution();testMakeMigrationCommandValidationAndExecution();testPluginCommand();testQueueWorkCommand();testQueueRetryCommand();testSearchReindexCommand() |
| Integration/ControllersDoubleStitchTest.php | testAdminDashboardControllerStats();testAdminMemberControllerRender();testAdminTopicControllerRender();testAdminCategoryControllerRender();testAdminRoleControllerRender();testAdminSettingsControllerRender();testAdminLanguageControllerRender();testAdminPluginControllerRender();testAdminThemeControllerRender();testAdminLogControllerLogs();testAdminQueueControllerStats();testAdminAuditControllerRender();testAdminContactControllerRender();testAdminSocialControllerRender();testAdminPrivateMessageControllerRender();testAdminUiShowcaseControllerShowcase();testAdminSearchControllerLiveSearch();testApiV1ThreadControllerIndex();testApiV1CategoryControllerIndex();testApiV1NotificationControllerIndex();testApiV1AuthApiControllerLoginInvalidCredentials() |
| Integration/CqrsAndOutboxDeepPipelineTest.php | testCommandBusCallableHandlerDispatch();testCommandBusInterfaceHandlerDispatch();testCommandBusUnregisteredHandlerThrowsException();testQueryBusRegistrationAndDispatch();testQueryBusUnregisteredQueryThrowsException();testOutboxDispatcherPersistsMessage();testOutboxProcessorProcessesPendingMessages() |
| Integration/CqrsAndOutboxExpandedTest.php | testCommandBusExecution();testQueryBusExecution();testOutboxMessageCreationAndProcessing();testOutboxProcessorEmptyQueue();testMultipleOutboxMessagesBatching() |
| Integration/CqrsExpandedTest.php | testCqrsCommandsAndQueries() |
| Integration/CqrsOutboxValidationTest.php | testCreateThreadCommandViaCommandBusAndOutbox() |
| Integration/CrossTenantIdorMatrixTest.php | testLayoutsAreIsolatedByTenantAcrossReadListUpdateAndDelete();testThemeCustomizationsAreIsolatedByTenantAcrossReadUpdateAndReset() |
| Integration/Database/DomainRepositoryIntegrationTest.php | testRoleRepositoryCrudAndDomainMethods();testTagRepositoryCrudAndPopular();testBadgeRepositoryCrudAndMinReputation();testVoteRepositoryPolymorphicAndSum();testBookmarkRepositoryCrudAndExistence();testSubscriptionRepositoryCrud();testNotificationRepositoryUnreadAndMarkRead();testSettingsRepositoryUpsertAndMap();testTokenRepositorySaveAndRevoke();testConversationRepositoryCrud();testAuditLogRepositoryCrud() |
| Integration/Database/MariaDbRepositoryContractTest.php | testUserRepositoryPersistsAndFindsCanonicalUser();testLegacySnapshotUpgradePreservesConversationAndTokenData();testFreshMigrationSeedRollbackAndReapplyContracts();testBoundedContextRepositoryContracts() |
| Integration/Database/MigrationContractLifecycleTest.php | testFreshUpSecondUpRollbackAndReUpAreDeterministic();testConversationExpandContractPreservesLegacyAndCanonicalData();testCanonicalIndexesExistAfterFreshMigration();testSeedEntrypointDoesNotRunMigrations() |
| Integration/Database/SQLiteRepositoryContractTest.php | testUserRepositoryPersistsAndFindsCanonicalUser();testBoundedContextRepositoryContracts() |
| Integration/Database/SeedIdempotencyTest.php | testSeedIsIdempotentOnCleanDatabase() |
| Integration/DatabaseCrudIntegrationTest.php | testDatabaseCrudAndEntityManagerWithSQLiteMemory() |
| Integration/DatabaseOrmTest.php | testMigrationsRunUpAndRollback();testEntityManagerPersistFindAndUpdate();testSoftDeleteAndOptimisticLocking();testDatabaseSeeder() |
| Integration/DomainAndCqrsExhaustiveTest.php | testDomainEvents();testEventSubscribers();testOutboxDispatcherAndProcessor();testThreadProjectionHandler();testSpecificationsAndCombinators();testEntities() |
| Integration/DriversAndInfrastructureExhaustiveTest.php | testRedisCacheDriverFallback();testRedisQueueDriverFallback();testMailers();testLocalDriverStorage();testS3CompatibleDriverMockStorage();testImageProcessor() |
| Integration/EnterprisePluginsTest.php | testAiModeratorEvaluatesContentAccurately();testSimilarTopicFinderCalculatesSimilarity();testChatbotNotifierConfigAndPayloadDispatch();testWebPushManagerManifestServiceWorkerAndSubscriptions();testRealtimeStreamProviderAndEvents();testEnterprisePluginDetachmentSuppressesRoutesAndSidebar();testSpaNavigationPluginLifecycleAndHooks();testRichEditorApiControllerEndpointsAndPreview();testDirectMessagePluginAndApiController();testPollApiControllerAndLiveVoteTally();testPluginLinkAndUrlHelpersOmitWhenDetached() |
| Integration/ExtendedPageBuilderAndCliTest.php | testTemplateRegistryPresets();testCliExportAndImportCommands();testGraphQLPageBuilderMutations() |
| Integration/ExtendedPluginsAndFeaturesSuiteTest.php | testHybridCacheManagerLifecycle();testComponentSlotEngineAndRegistry();testDiffRendererEngine();testThreadPrefixCqrsOperations();testWarningEngineDisciplinaryActions();testUserBlockManagerOperations();testReputationContentConcealEngine();testMentionNotificationService();testTopicDraftPersistence();testProfileDecorationService();testPageBuilderRenderer();testAntiSpamGuardsAndFingerprints();testNewsletterDispatcher();testOAuthPluginsInstantiation();testBackupManagerService() |
| Integration/ExtendedSeederAndToolingTest.php | testDatabaseSeederRunsAndPopulatesTagsAndBadges();testMakefileExists();testCompileThemeCssCommand() |
| Integration/FileUploadTest.php | testFileUploadApiController();testImageProcessorAndJob() |
| Integration/FullHttpLifecycleTest.php | testFullRequestProcessingThroughPipelineAndRouter() |
| Integration/GlobalErrorHandlerAndResilienceTest.php | testGlobalErrorHandlerRegistration();testConnectionRetryHandlerSuccessOnFirstAttempt();testConnectionRetryHandlerRetriesOnDatabaseLocked();testConnectionRetryHandlerThrowsAfterMaxRetries() |
| Integration/GranularPermissionsTest.php | testRbacEngineGrantsSuperAdminAllPermissions();testAdminRoleControllerRendersGranularPermissionsMatrix() |
| Integration/GraphQLAndOAuthTest.php | testGraphQLPostsAndThreadsQuery();testGraphQLIsExplicitlyDisabledByDefault();testOAuthProviderFlow();testOAuthProviderFailsExplicitlyOnInvalidToken() |
| Integration/HoneypotAuthPluginTest.php | testPluginInitializationAndMetadata();testRoutePathCanBeChangedDynamically();testDetachedPluginDoesNotRegisterRoutes();testFakeLoginAttemptLogsToDatabase() |
| Integration/InstantSearchEngineTest.php | testSearchNormalizerTurkishCharacters();testInstantSearchApiControllerMeilisearchPath() |
| Integration/MiddlewaresExhaustiveEdgeCasesTest.php | testAdminAuthMiddlewareNonAdminPathPassthrough();testAdminAuthMiddlewareLoginWhitelisted();testAdminAuthMiddlewareUnauthenticatedRedirects();testAdminAuthMiddlewareUnauthenticatedJsonReturnsUnauthorized();testAdminAuthMiddlewareForbiddenRole();testAdminAuthMiddlewareAuthenticatedAdminInjectsAttributes();testApiAuthMiddlewareValidTokenPassesThrough();testApiAuthMiddlewareMissingTokenReturns401();testCorsMiddlewarePreflightOptions();testCorsMiddlewareAddsHeadersToNormalResponse();testCsrfMiddlewareSafeMethodsBypass();testCsrfMiddlewareInvalidTokenReturns403();testDemoModeMiddlewareBlocksMutatingRequestsInDemoMode();testDemoModeMiddlewareAllowsGetInDemoMode();testErrorHandlingMiddlewareCatchesException();testIdempotencyMiddlewarePassesGETRequests();testLocaleMiddlewareParsesAcceptLanguage();testRateLimiterMiddlewareInjectsRateLimitHeaders();testRequestIdMiddlewareInjectsRequestIdHeader();testSecurityHeadersMiddlewareInjectsSecurityHeaders() |
| Integration/MissingMigrationsTest.php | testAllMigrationsRunUpAndRollbackCleanly() |
| Integration/ModerationAndAuditExpandedTest.php | testProfanityFilterMasking();testModerationEngineSpamDetection();testHoneypotInputValidation();testReportManagerCreationAndResolution();testAuditLoggerRecord() |
| Integration/ModerationReportTest.php | testReportManager();testProfanityFilterAndModerationEngine() |
| Integration/ModularPluginsTest.php | testPollPluginLifecycleAndHooks();testWebhookPluginLifecycleAndRoutes();testBadgePluginLifecycleAndHooks();testAnnouncementPluginLifecycleAndBanner() |
| Integration/MultiThemeEngineAdvancedTest.php | testThemeInheritanceResolverCascade();testThemeAssetEnqueuerRendering();testThemePresetManagerApply();testThemeHookEngineRendering();testThemePackageInstallerManifestValidation();testThemeEngineApiController() |
| Integration/NotificationChannelsTest.php | testMailChannelSendsRawAndNotification();testDatabaseChannelStoresNotificationEntity() |
| Integration/OAuthAccountLinkerTest.php | testVerifiedProfileCreatesUserAndDurableIdentityAtomically();testExistingEmailRequiresAuthenticatedLinkingFlow() |
| Integration/OpenApiDocumentationTest.php | testOpenApiYamlFileExistsAndIsValidYaml() |
| Integration/PageBuilderAndDataBindingTest.php | testPageBuilderRendererRendersDefaultHomeLayout();testThreadDataProviderFetchesThreads();testCategoryDataProviderFetchesCategories() |
| Integration/PageBuilderApiTest.php | testPageBuilderComponentsEndpoint();testSaveAndShowLayoutApi();testThemeCustomizerApiEndpoints() |
| Integration/PageBuilderEngineTest.php | testRenderPageFromLayoutData();testLayoutManagerSaveGetAndDelete() |
| Integration/Phase3FeaturesTest.php | testApiVersionMiddlewareAddsDeprecationHeadersToV1();testApiVersionMiddlewareSetsV3Header();testV3ThreadApiControllerReturnsEnvelopeData();testHealthCheckControllerHealthEndpoint();testJsonStreamHandlerWritesValidJsonLine();testImageProcessorCdnUrlRewriter() |
| Integration/Phase4ScenariosTest.php | testGenerateApiDocsCreatesYamlAndJsonSpecs();testMakePluginCommandScaffoldsPluginDirectoryStructure() |
| Integration/PlanAuditVerificationTest.php | testItem1MyAnimeListPluginSlotAndAttach();testItem2AttachmentPluginAttachAndSlots();testItem3ReputationConcealEngine();testItem4PageBuilderCustomPageRenderer();testItem5SpaNavigationPluginRegistration();testItem8BackupManagerScheduleAndPrune();testItem9ThreadPrefixAutoLockAndPinOnCreation();testItem9ThreadApiControllerPrefixUpdate();testItem10ProfileDecorationPluginEntities();testItem11WarningSystemPointsAndAutoBan();testItem12UserBlockPluginManagerAndLimits();testItem13MentionNotificationService();testItem14TopicDraftEntityStorage();testItem15PostEditHistoryRecordingAndDiffApi();testItem17NotificationApiControllerEnhancements();testItem18HybridCacheManager() |
| Integration/PlanExhaustiveAuditTest.php | testItem1MyAnimeListIntegrationAndPersistence();testItem2AttachmentPluginPersistenceAndValidation();testItem3ReputationContentConcealmentEngine();testItem4PageBuilderPersistenceAndRendering();testItem5SpaNavigationHookOutput();testItem6NewsletterCampaignAndSubscriberPersistence();testItem7OAuthPluginsConfiguration();testItem8BackupManagerOperations();testItem9ThreadPrefixAndThreadAssociation();testItem10ProfileDecorationAndUserDecorations();testItem11WarningSystemDisciplineAndAutoBan();testItem12UserBlockLimitsAndCapabilities();testItem13MentionNotificationExtraction();testItem14TopicDraftPersistenceAndRecovery();testItem15PostRevisionDiffRenderer();testItem16AntiSpamShieldsAndGd2Captcha();testItem17NotificationSystemAndChannels();testItem18HybridCacheManagerOperations();testItem19SlotRegistryAndDynamicComponentAttachment();testItem20GeneralDevelopmentStandardsAndPluginManager();testAutomatedBackupSchedulingAndPruning();testCrossDatabasePortabilityForWarningsAndBlocks();testProfileAndThreadSlotsFullIntegration() |
| Integration/PluginLifecycleAndDetachmentTest.php | testPluginManagerLoadsAllPluginsAndRunsMigrations();testDetachingPluginsSuppressesAllOutputsAndHooks();testPluginRoutesRegisterInRouter();testDetachedPluginRoutesAreNotRegisteredInRouter();testDetachedPluginsAreExcludedFromSidebarNavigation();testDetachedPluginsAreExcludedFromSpotlightSearch() |
| Integration/PluginLifecycleAutomationTest.php | testAllLoadedPluginsImplementStandardInterfaceAndLifecycle();testWebAndApiRoutesAreSuppressedWhenPluginIsDetached();testSidebarOmitsDetachedPluginMenuItems();testSpotlightSearchProviderFiltersDetachedPlugins();testThemeHooksReturnEmptyWhenPluginIsDetached();testTemplateEngineFiltersHtmlElementsOfDetachedPlugins() |
| Integration/Plugins/ForumOverviewIntegrationTest.php | testMigrationIdempotencyAndSettingsCrud();testAllNineQueryBlocksReturnExpectedData();testCategoryWhitelistFiltering();testCategoryBlacklistFiltering();testPluginAttachAndDetachLifecycle();testPageBuilderSuppressesLeadSlotWhenWidgetPresent();testAdminControllerOperations();testPublicFragmentEndpoint() |
| Integration/PollTagBadgeTest.php | testTagManagementApi();testPollSystemApi();testBadgeEngineAndApi() |
| Integration/PrivateMessagingAndOAuthProvidersTest.php | testPrivateMessagingApi();testOAuthProvidersClasses();testGenerateApiDocsCommandExecution() |
| Integration/PushNotificationTest.php | testSubscribeAndUnsubscribe();testSendNotificationQueue() |
| Integration/QueueJobsTest.php | testSendEmailNotificationJobExecution();testDeliverWebhookJobExecution();testGenerateSitemapJobExecution();testIndexThreadInSearchJobExecution();testProcessMediaUploadJobExecution() |
| Integration/QueueRuntimeContractTest.php | testFileQueueKeepsDelayedJobsUnavailable();testWorkerStopsAtResourceLimitAndRecordsHeartbeat() |
| Integration/QueueWorkerContractTest.php | testWorkerProcessesJobsAndStopsAtMaxJobs();testWorkerStopsWhenMaxSecondsReached();testWorkerHandlesFailingJobAndRecordsFailedJob() |
| Integration/QueueWorkerTest.php | testSyncQueueDriverInstantExecution();testFileQueueDriverAndWorkerWithRetryAndDLQ() |
| Integration/RepositoryPatternTest.php | testThreadRepositoryOperations();testUserRepositoryOperations() |
| Integration/RestApiAdminTest.php | testThreadApiControllerIndexAndStore();testAdminDashboardControllerStats() |
| Integration/RestApiExpandedTest.php | testCategoryCrudApi();testThreadAndPostCrudApi();testAuthAndNotificationApi() |
| Integration/RoleBadgeDesignerTest.php | testStoreRoleParsesAdvancedBadgeDesignPayload();testRoleEntityExtractsBadgeDesignData() |
| Integration/RouteRegistrationIntegrationTest.php | testWebAndApiRoutesLoadedAndResolvable() |
| Integration/SchemaBuilderTest.php | testSqliteCreateTableCompilation();testMariadbCreateTableCompilation();testPostgresqlCreateTableCompilation();testArrayDefinitionImport();testForeignKeysCompilation() |
| Integration/SchemaDriftInspectorTest.php | testInspectorReportsMissingTableWithoutChangingSchema();testInspectorReportsMissingColumnsAndAcceptsMatchingSchema() |
| Integration/SearchEngineExpandedTest.php | testSearchEngineQueriesThreadsAndPosts();testSearchEngineHighlighting();testSearchEngineEmptyResults() |
| Integration/SearchStorageNotificationsTest.php | testSearchSqlFallbackWhenMeiliOffline();testLocalDriverStorageAndHardening();testMultiChannelNotificationSend() |
| Integration/SecurityDeepVerificationTest.php | testIntrusionDetectionSystemDetectsXssAndSqlInjection();testPathSanitizerNullByteAndStreamWrapperProtection();testPathSanitizerCleansRelativePath();testPathSanitizerSanitizeFilename();testSqlInjectionGuardInspectsUnionSelect();testSqlInjectionGuardEscapeIdentifier();testFileUploadSanitizerDetectsPhpInBinary();testFileUploadSanitizerHeaders();testGdprManagerExportAndAnonymize();testIdorGuardChecksOwnershipThrowsForbiddenException();testSuperAdminGuardCentralFunction();testXssFilterCleanHtmlAndEscape();testHoneypotProtectionGenerateAndIsSpam() |
| Integration/SecurityHardeningTest.php | testPathSanitizerStripsTraversalSequences();testXssFilterStripsScriptTagsAndEventHandlers();testLocalDriverPreventsPathTraversal();testThemeManagerSanitizesTemplateNamesAgainstLfi();testTranslatorPreventsLfiInLanguageGroup();testUploadApiControllerBlocksDangerousExtensionsAndDoubleExtensions();testPostApiControllerEnforcesIdorProtection();testConversationApiControllerEnforcesIdorProtection();testEntityManagerSanitizesCriteriaAgainstSqlInjection();testSearchManagerEscapesSqlWildcards();testRateLimiterMiddlewareThrottlesRequests();testCsrfMiddlewareGeneratesTokenAndHiddenField() |
| Integration/SecuritySessionGdprTest.php | testSessionManagerLifecycleAndRevocation();testGdprExportAndAnonymization() |
| Integration/SeoSystemTest.php | testSitemapGeneratorCreatesValidXml();testRobotsControllerReturnsValidResponse() |
| Integration/ServiceProvidersTest.php | testDatabaseServiceProviderRegistersConnectionAndEntityManager();testQueueServiceProviderRegistersQueueInterface();testSearchServiceProviderRegistersSearchManager();testBroadcastServiceProviderRegistersBroadcastManager();testAuthServiceProviderRegistersRbacEngineAndGate() |
| Integration/SharedHostingAndDemoModeTest.php | testApacheHtaccessFilesExist();testDemoModeMiddlewareBlocksMutations();testCustom404PageRendering();testSuperAdminGuardOnSettingsStore() |
| Integration/SiteSeoPluginTest.php | testSiteSeoPluginLifecycleAndMetadata();testSiteSeoSettingsCrudAndHeadHook() |
| Integration/SocialMediaPluginTest.php | testSocialMediaPluginMetadata();testPluginBootAndHookAttachment();testPluginDetachmentSuppressesRendering();testPluginManagerLoadsAndDetachesSocialPlugin() |
| Integration/StorageQueueRealtimeDeepTest.php | testLocalDriverSaveReadDelete();testS3CompatibleDriverMockStorage();testImageProcessorThumbnailAndOptimize();testQueueWorkerProcessesFileQueueJob();testRealtimePresenceTrackerAndBroadcastManager();testChannelAuthorizer() |
| Integration/SuperAdminAndAdminModulesTest.php | testSuperAdminGuardCentralFunction();testDataTableComponentRendersTableSkeleton();testDataTableComponentPaginationAndFormatter();testSettingsSchemaManagerGetSchemaAndUpdates();testAdminModuleControllersRespond200();testLocalizedAdminRoutesResolvableInRouter();testAdminTranslationsCompleteness() |
| Integration/TestDatabaseLifecycleTest.php | testFirstTestCanMutateItsDatabase();testNextTestReceivesFreshSeededDatabase(bool $mutationCompleted) |
| Integration/TestRunnerExitCodeTest.php | testFailingTestReturnsNonZeroExitCode() |
| Integration/ThemeEngineTest.php | testThemeManagerGetAvailableThemes();testThemeCustomizerSaveAndGenerateCss() |
| Integration/ThemeMarketplaceAndCompilerTest.php | testThemeMarketplaceClientGetFeatured();testThemeMarketplaceAndLicensingAreExplicitlyDisabledWithoutProviders();testThemeLicensingEngineVerification();testThemeCompilerOutput();testThemeMarketplaceApiControllerEndpoints() |
| Integration/ThemePackageInstallerSecurityTest.php | testInstallerRejectsZipSlipEntries();testInstallerExtractsValidatedFilesWithinThemeDirectory() |
| Integration/ThreadSeoPluginTest.php | testThreadSeoPluginLifecycleAndMetadata();testThreadSeoMetadataCrudAndHeadHook() |
| Integration/TwoFactorAuthPluginTest.php | testTwoFactorPluginLifecycle();testTwoFactorServiceCrudAndSecretGeneration();testTwoFactorAuthControllerFlow() |
| Integration/ValidationRulesExpandedTest.php | testExpandedValidationRules() |
| Integration/VotingAndBookmarkTest.php | testVotingSystem();testBookmarkAndSubscriptionToggle() |
| Integration/WebControllersTest.php | testForumIndexControllerResponse();testAdminDashboardAndBuilderController() |
| Integration/Security/AccessMatrixBoundaryTest.php | testUserCannotUpdateAnotherUsersThreadWithoutPermission();testModeratorCanUpdateOthersThreadWithPermission();testPinAndLockChangesRequireExplicitPermissions();testSearchSqlFallbackNeverExposesSensitiveUserFields() |
| Integration/WebRoutingAndControllersTest.php | testThreadWebControllerIndexAndShow();testThreadWebControllerStoreAndReply();testAuthWebControllerLoginAndRegister();testCategoryWebControllerShow();testUserWebControllerProfile() |

## Paylaşılan destek

| Konum | Rol |
|---|---|
| tests/bootstrap.php | Test bootstrap, autoload ve test ortamı hazırlığı |
| tests/runner.php | Platforma bağlı PHP binary seçimi ile PHPUnit çağrısı |
| tests/Support/TestIsolationExtension.php | PHPUnit extension ile state izolasyonu |
| tests/Support/TestDatabaseLifecycle.php | Test DB yaşam döngüsü |
| tests/Support/*Subscriber.php | Başlangıç/bitiş eventlerinde hazırlık ve temizlik |
| tests/Fixtures/ | Tekrarlanabilir test verisi |

## Çalıştırma ve dikkat noktası

- Komut: php tests/runner.php veya make test.
- phpunit.xml strict output/risky/warning denetimlerini açık tutar ve app/ı source olarak sayar.
- Güncel doğrulama komutu bu ortamda `php -d zend.assertions=1 vendor/bin/phpunit` olmalıdır; wrapper Windows PHP/Wine seçtiği için başlayamadı.
- 2026-09-01 sonucu: 905 test, 7.286 assertion; failure/error yok, 31 risky, 3 warning, 5 deprecation, 4 skipped; exit code 1.


## 2026-09-12 — Frontend runtime izolasyonu eki

- `tests/Frontend/web-vitals.test.js`: 8 test; metrik dereceleri, navigation TTFB, boş snapshot, hata görünürlüğü, tekil kayıt ve boş entries ile INP.
- `tests/Frontend/theme-customizer-runtime.test.js`: kaynak/public betikleri için 4 test; kaydedilmiş tema uygulanırken timer/onerror kimlikleri korunur, startTime hata olayı engellenmez.
- Önceki envanter yeniden üretilmedi; bu ek yalnız ilgili frontend testlerini günceller.
