# Graph Report - app  (2026-12-23)

## Corpus Check
- 167 files · ~32,063 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1166 nodes · 2497 edges · 71 communities (25 shown, 46 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 45 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `fee0a09a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Illuminate\Database\Eloquent\Builder
- SubscriberCountryController.php
- AudienceController
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Workspace
- AudienceController.php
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
- Illuminate\View\View
- DispatchOutreachFollowups.php
- Illuminate\Support\Facades\DB
- Controller
- User
- WorkspaceInvitationStoreRequest
- DeliveryPolicy
- HorizonServiceProvider.php
- Sendportal\Base\Models\Message
- Illuminate\Http\Request
- LeadApiController.php
- WorkspaceUsersController.php
- Workspace
- MailboxController.php
- AudienceTags
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- CountryImportController.php
- Resources/Workspace.php
- TargetedDispatchController.php
- CampaignEditorController.php
- ApiTokenController.php
- SmtpAdapter
- NotificationController
- TrustProxies.php
- EditorAssetController
- WorkspaceAnalytics.php
- MailboxController
- AudienceCampaignDispatchService
- ProfileController.php
- WorkspaceMailFactory.php
- SubscriptionController.php
- CampaignReviewController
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
- `{closure#1}()` --references--> `User`  [EXTRACTED]
  app/Providers/HorizonServiceProvider.php → app/Models/User.php
- `AnalyticsRecordsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AnalyticsRecordsController.php → app/Http/Controllers/Controller.php
- `AudienceController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AudienceController.php → app/Http/Controllers/Controller.php
- `ApiTokenController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ApiTokenController.php → app/Http/Controllers/Controller.php
- `ChangePasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ChangePasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (71 total, 46 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.07
Nodes (9): CheckMailboxCredentials, {closure#2}(), ImportPermissions, ReconcileSmtpHandoffs, RemindConversationOwners, DeliverabilityHolds, DeliverabilityMonitor, MailboxSafety (+1 more)

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.10
Nodes (10): CampaignReadinessController, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, CampaignWorkbench, {closure#1}(), {closure#2}() (+2 more)

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 11 - "Workspace"
Cohesion: 0.22
Nodes (4): {closure#2}(), WorkspaceActivityController, Workspace, WorkspaceAnalytics

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.21
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 25 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.21
Nodes (3): OutreachController, SwitchWorkspaceController, EnrollRecipients

### Community 26 - "Illuminate\View\View"
Cohesion: 0.07
Nodes (9): AnalyticsRecordsController, ChangePasswordController, {closure#1}(), MessageHistoryController, {closure#3}(), WorkspaceTemplateController, ChangePasswordRequest, TablePageSize (+1 more)

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.06
Nodes (10): {closure#1}(), DispatchOutreachFollowups, Handler, {closure#1}(), DispatchWelcomeStep, DnsReadiness, DnsTxtResolver, ReplyState (+2 more)

### Community 29 - "Controller"
Cohesion: 0.06
Nodes (10): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, CampaignThumbnailController, Controller, RecordSelectionController (+2 more)

### Community 30 - "User"
Cohesion: 0.09
Nodes (9): {closure#1}(), InvitationSignupController, {closure#1}(), User, WorkspacesRepository, AcceptInvitation, AddWorkspaceMember, {closure#1}() (+1 more)

### Community 35 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (15): {closure#1}(), {closure#2}(), EditorSettingsController, {closure#1}(), OneClickController, OutreachWebhookController, ConversationOutbox, {closure#1}() (+7 more)

### Community 37 - "LeadApiController.php"
Cohesion: 0.13
Nodes (7): {closure#8}(), {closure#1}(), {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource, LeadRepository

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
Cohesion: 0.20
Nodes (4): {closure#2}(), {closure#1}(), {closure#1}(), CampaignApprovalGate

### Community 48 - "Exception"
Cohesion: 0.10
Nodes (6): SetupController, PendingInvitationController, WorkspaceInvitationsController, Invitation, {closure#1}(), SendInvitation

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

- **Why does `User` connect `User` to `HorizonServiceProvider.php`, `Setup.php`, `WorkspaceUsersController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `Exception`, `Controller`?**
  _High betweenness centrality (0.088) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05152394775036284 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `Illuminate\Contracts\View\View`, `SubscriberCountryController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `RegisterController.php`, `Illuminate\Foundation\Http\FormRequest`, `Exception`, `Illuminate\Http\RedirectResponse`, `Controller`, `User`, `WorkspaceInvitationStoreRequest`?**
  _High betweenness centrality (0.068) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.07198228128460686 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `AudienceController`, `EnrollRecipients.php`, `Workspace`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `Illuminate\View\View`, `User`, `Sendportal\Base\Models\Message`, `Illuminate\Http\Request`, `WorkspaceUsersController.php`, `RegisterController.php`, `Sendportal\Base\Models\Campaign`, `Exception`, `CountryImportController.php`, `EditorSettingsController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `NotificationController`, `EditorAssetController`, `MailboxController`, `ProfileController.php`, `CampaignReviewController`?**
  _High betweenness centrality (0.064) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.09815078236130868 - nodes in this community are weakly interconnected._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10099573257467995 - nodes in this community are weakly interconnected._