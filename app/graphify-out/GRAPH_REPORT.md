# Graph Report - app  (2026-12-23)

## Corpus Check
- 167 files · ~31,984 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1165 nodes · 2490 edges · 75 communities (29 shown, 46 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 43 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `98bcb298`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Illuminate\Database\Eloquent\Builder
- SubscriberCountryController.php
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- DispatchWelcomeStep.php
- DnsReadiness
- RouteServiceProvider
- Illuminate\Foundation\Http\FormRequest
- PublishWorkspaceActivity.php
- Sendportal\Base\Models\Subscriber
- Authenticate
- TrustHosts
- AuthServiceProvider
- Http/Kernel.php
- CheckForMaintenanceMode.php
- EncryptCookies.php
- PreventRequestForgery.php
- TrimStrings.php
- Illuminate\Http\RedirectResponse
- AudienceController.php
- SequenceSchedule
- Illuminate\Support\Facades\DB
- Controller
- User
- .report
- DeliveryPolicy
- Illuminate\Console\Command
- LeadRepository
- Sendportal\Base\Models\Message
- Illuminate\Http\Request
- LeadApiController.php
- WorkspaceUsersController.php
- Workspace
- DispatchOutreachFollowups.php
- MailboxController.php
- AudienceTags
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- CountryImportController.php
- LeadGeography
- InvitationSignupController.php
- Resources/Workspace.php
- TargetedDispatchController.php
- DeliverabilityMonitor.php
- CampaignEditorController.php
- MessageRateComparison.php
- ApiTokenController.php
- SmtpAdapter
- NotificationController
- TrustProxies.php
- EditorAssetController
- WorkspaceAnalytics.php
- MailboxController
- MessageHistoryController.php
- AudienceCampaignDispatchService
- ProfileController.php
- WorkspaceMailFactory.php
- SubscriptionController.php
- CampaignReviewController
- ConversationReplies
- DeliveryModeController.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 57 edges
2. `Workspace` - 48 edges
3. `User` - 37 edges
4. `Invitation` - 23 edges
5. `InstallApplication` - 22 edges
6. `ConversationController` - 18 edges
7. `OutreachController` - 18 edges
8. `AudienceController` - 16 edges
9. `DeliveryPolicy` - 15 edges
10. `AutomationController` - 14 edges

## Surprising Connections (you probably didn't know these)
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php
- `InvitationSignupController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/InvitationSignupController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (75 total, 46 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.19
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.10
Nodes (10): CampaignReadinessController, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, CampaignWorkbench, {closure#1}(), {closure#2}() (+2 more)

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.25
Nodes (3): {closure#2}(), {closure#3}(), SubscriberCountryController

### Community 6 - "WorkspacesRepository"
Cohesion: 0.23
Nodes (4): {closure#1}(), WorkspacesRepository, {closure#1}(), CreateWorkspace

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.06
Nodes (22): PerformanceDashboardController, {closure#1}(), {closure#2}(), ReplyController, {closure#1}(), {closure#2}(), {closure#3}(), {closure#6}() (+14 more)

### Community 12 - "DnsReadiness"
Cohesion: 0.31
Nodes (3): DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.08
Nodes (8): ChangePasswordController, WorkspacesController, ChangePasswordRequest, CreateWorkspaceRequest, {closure#1}(), WorkspaceInvitationStoreRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.12
Nodes (5): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.21
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (3): OutreachController, SwitchWorkspaceController, EnrollRecipients

### Community 26 - "AudienceController.php"
Cohesion: 0.06
Nodes (8): AnalyticsRecordsController, AudienceController, {closure#6}(), WorkspaceTemplateController, SegmentMembership, SignupAttribution, TablePageSize, TableViews

### Community 29 - "Controller"
Cohesion: 0.05
Nodes (11): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, CampaignThumbnailController, Controller, EditorSettingsController (+3 more)

### Community 30 - "User"
Cohesion: 0.11
Nodes (4): User, {closure#1}(), HorizonServiceProvider, AddWorkspaceMember

### Community 34 - "LeadRepository"
Cohesion: 0.28
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 35 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#2}(), ReconcileSmtpHandoffs, {closure#1}(), OneClickController, ConversationOutbox, {closure#1}(), DispatchSubscribedMessage (+5 more)

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "WorkspaceUsersController.php"
Cohesion: 0.17
Nodes (4): PermissionController, WorkspaceUsersController, RemoveUserFromWorkspace, WorkspaceAccess

### Community 43 - "AutomationController.php"
Cohesion: 0.06
Nodes (12): Engagement, {closure#3}(), Engine, Tree, {closure#1}(), ProcessAutomations, {closure#1}(), Kernel (+4 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.18
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#1}(), CampaignApprovalGate

### Community 48 - "Exception"
Cohesion: 0.11
Nodes (4): SetupController, WorkspaceInvitationsController, {closure#1}(), SendInvitation

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.20
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, Invitation, AcceptInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 57 - "CampaignEditorController.php"
Cohesion: 0.36
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

## Knowledge Gaps
- **46 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `ConversationController`, `EnrollRecipients.php`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `AudienceController.php`, `Illuminate\Support\Facades\DB`, `Sendportal\Base\Models\Message`, `Illuminate\Http\Request`, `WorkspaceUsersController.php`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `NotificationController`, `EditorAssetController`, `MailboxController`, `ProfileController.php`, `CampaignReviewController`?**
  _High betweenness centrality (0.069) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05411764705882353 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `Illuminate\Contracts\View\View`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `WorkspaceUsersController.php`, `EnrollRecipients.php`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `Exception`, `LeadGeography`, `InvitationSignupController.php`, `Illuminate\Http\RedirectResponse`, `User`?**
  _High betweenness centrality (0.065) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.09815078236130868 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `Setup.php`, `WorkspaceUsersController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `WorkspacesRepository`, `AppServiceProvider.php`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._
- **Should `Closure` be split into smaller, more focused modules?**
  _Cohesion score 0.09686609686609686 - nodes in this community are weakly interconnected._