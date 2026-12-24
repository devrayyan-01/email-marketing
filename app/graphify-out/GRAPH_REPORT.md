# Graph Report - app  (2026-12-24)

## Corpus Check
- 178 files · ~37,950 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1331 nodes · 2894 edges · 80 communities (35 shown, 45 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `3d788afc`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- LeadRepository
- SubscriberCountryController.php
- PermissionController.php
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- LeadCrmController.php
- CampaignToolsController
- WorkspaceInvitationStoreRequest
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
- Illuminate\Console\Command
- DispatchOutreachFollowups.php
- Illuminate\Support\Facades\DB
- ChangePasswordController.php
- HorizonServiceProvider.php
- CampaignThumbnailController.php
- DeliveryPolicy
- DnsReadiness
- AudienceController.php
- Illuminate\Http\Request
- LeadApiController.php
- User
- Workspace
- LeadCrmController
- ManageDelivery.php
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- CampaignReadinessController.php
- EditorAssetController
- Sendportal\Base\Facades\Sendportal
- .eligible
- Resources/Workspace.php
- CampaignWorkbench
- TargetedDispatchController.php
- SmtpAdapter
- CampaignEditorController.php
- .request
- Illuminate\Support\Str
- ApiTokenController.php
- Sendportal\Base\Models\Message
- ConversationReplies
- NotificationController
- TrustProxies.php
- CampaignReviewController
- OperationsController
- OperationsController.php
- InvitationSignupController.php
- Controller
- WorkspaceMailFactory.php
- SubscriptionController.php
- MessageHistoryController.php
- InsightsController.php
- MarketingInsights
- DeliverabilityMonitor.php
- RecordSelectionController.php
- MessageRateComparison.php

## God Nodes (most connected - your core abstractions)
1. `Controller` - 60 edges
2. `Workspace` - 48 edges
3. `User` - 37 edges
4. `CampaignToolsController` - 23 edges
5. `Invitation` - 23 edges
6. `InstallApplication` - 22 edges
7. `AutomationController` - 18 edges
8. `ConversationController` - 18 edges
9. `LeadCrmController` - 18 edges
10. `OutreachController` - 18 edges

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

## Communities (80 total, 45 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.26
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.15
Nodes (3): CampaignWorkbenchController, {closure#1}(), MailboxController

### Community 4 - "LeadRepository"
Cohesion: 0.24
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.11
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.13
Nodes (6): ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsRequestedWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 11 - "LeadCrmController.php"
Cohesion: 0.05
Nodes (4): ProfileController, {closure#13}(), {closure#17}(), ProfileUpdateRequest

### Community 12 - "CampaignToolsController"
Cohesion: 0.16
Nodes (4): CampaignToolsController, {closure#2}(), {closure#4}(), {closure#5}()

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.08
Nodes (4): {closure#1}(), EventServiceProvider, RouteServiceProvider, LeadQualification

### Community 26 - "Illuminate\Console\Command"
Cohesion: 0.18
Nodes (4): ImportPermissions, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 31 - "CampaignThumbnailController.php"
Cohesion: 0.18
Nodes (3): CampaignThumbnailController, {closure#1}(), OneClickController

### Community 32 - "DeliveryPolicy"
Cohesion: 0.21
Nodes (3): DeliveryModeController, DeliveryPolicy, {closure#7}()

### Community 34 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 35 - "AudienceController.php"
Cohesion: 0.06
Nodes (8): AnalyticsRecordsController, AudienceController, {closure#3}(), {closure#6}(), WorkspaceTemplateController, AudienceTags, SegmentMembership, SignupAttribution

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "User"
Cohesion: 0.10
Nodes (5): WorkspaceUsersController, User, WorkspacesRepository, AddWorkspaceMember, RemoveUserFromWorkspace

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.22
Nodes (9): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+1 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.05
Nodes (13): Engagement, {closure#3}(), Engine, Schedule, Tree, {closure#1}(), ProcessAutomations, {closure#2}() (+5 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.17
Nodes (4): AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 46 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.27
Nodes (3): CreateNewsletterMessages, {closure#1}(), CampaignApprovalGate

### Community 48 - "Exception"
Cohesion: 0.09
Nodes (7): SetupController, PendingInvitationController, WorkspaceInvitationsController, OwnsCurrentWorkspace, Invitation, {closure#1}(), SendInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 57 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "Sendportal\Base\Models\Message"
Cohesion: 0.05
Nodes (14): {closure#1}(), {closure#2}(), CampaignReportController, EditorSettingsController, OutreachWebhookController, ConversationOutbox, {closure#1}(), DispatchSubscribedMessage (+6 more)

### Community 73 - "InvitationSignupController.php"
Cohesion: 0.19
Nodes (4): {closure#1}(), InvitationSignupController, RedirectIfAuthenticated, AcceptInvitation

### Community 74 - "Controller"
Cohesion: 0.09
Nodes (6): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller

### Community 77 - "MessageHistoryController.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), MessageHistoryController, TablePageSize

## Knowledge Gaps
- **45 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `ConversationController`, `Illuminate\Contracts\View\View`, `PermissionController.php`, `EnrollRecipients.php`, `LeadCrmController.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Support\Facades\DB`, `ChangePasswordController.php`, `CampaignThumbnailController.php`, `AudienceController.php`, `Illuminate\Http\Request`, `User`, `LeadCrmController`, `RegisterController.php`, `Exception`, `EditorAssetController`, `CampaignEditorController.php`, `Illuminate\Support\Str`, `ApiTokenController.php`, `Sendportal\Base\Models\Message`, `NotificationController`, `CampaignReviewController`, `InvitationSignupController.php`, `RecordSelectionController.php`?**
  _High betweenness centrality (0.090) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Contracts\View\View`, `SubscriberCountryController.php`, `User`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `WorkspaceInvitationStoreRequest`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `Exception`, `ChangePasswordController.php`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10510510510510511 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `PermissionController.php`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `Exception`, `ChangePasswordController.php`, `HorizonServiceProvider.php`?**
  _High betweenness centrality (0.052) - this node is a cross-community bridge._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._
- **Should `Models/Workspace.php` be split into smaller, more focused modules?**
  _Cohesion score 0.14035087719298245 - nodes in this community are weakly interconnected._