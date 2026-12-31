# Graph Report - app  (2026-12-31)

## Corpus Check
- 178 files · ~38,663 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1348 nodes · 2947 edges · 92 communities (33 shown, 59 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4f7e06d3`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Sendportal\Base\Models\Message
- SubscriberCountryController.php
- User
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- LeadCrmController.php
- CampaignToolsController
- {closure#1}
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
- Illuminate\Validation\ValidationException
- ChangePasswordController.php
- CampaignToolsController.php
- LeadApiController.php
- WorkspaceInvitationStoreRequest
- ReconcileSmtpHandoffs.php
- DnsReadiness
- AudienceController
- Illuminate\Http\Request
- OutreachWebhookController.php
- CountryImportController.php
- Workspace
- LeadCrmController
- AudienceController.php
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- DeliveryPolicy
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- AppServiceProvider.php
- OperationsController
- CampaignReportController.php
- WorkspaceTemplateController.php
- Resources/Workspace.php
- SmtpAdapter
- TargetedDispatchController.php
- .resolveMessage
- CampaignEditorController.php
- .request
- Illuminate\Support\Str
- ApiTokenController.php
- Controller
- Exception
- NotificationController
- TrustProxies.php
- MailboxController
- RouteServiceProvider
- CampaignReviewController
- InsightsController.php
- ConversationOutbox
- InvitationSignupController.php
- LeadRepository
- ConversationReplies
- SubscriptionController.php
- Illuminate\View\View
- CampaignReadinessController.php
- MarketingInsights
- DeliverabilityMonitor.php
- WorkspaceMailFactory.php
- .eligible
- ManageDelivery.php
- ProfileController.php
- AudienceCampaignDispatchService
- CampaignWorkbench
- RedirectIfAuthenticated.php
- MessageRateComparison.php
- ConversationOutbox.php
- DeliveryModeController.php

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

## Communities (92 total, 59 thin omitted)

### Community 0 - "ConversationController"
Cohesion: 0.20
Nodes (3): {closure#7}(), ConversationController, RecordSelectionController

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.24
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.10
Nodes (7): {closure#2}(), PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 6 - "User"
Cohesion: 0.11
Nodes (5): User, {closure#1}(), HorizonServiceProvider, WorkspacesRepository, AddWorkspaceMember

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.15
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "Illuminate\Console\Command"
Cohesion: 0.16
Nodes (5): ImportPermissions, ProcessAutomations, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 30 - "CampaignToolsController.php"
Cohesion: 0.11
Nodes (3): {closure#2}(), {closure#4}(), {closure#5}()

### Community 31 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 33 - "ReconcileSmtpHandoffs.php"
Cohesion: 0.22
Nodes (5): {closure#1}(), {closure#2}(), {closure#1}(), OneClickController, MessageReference

### Community 34 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 36 - "Illuminate\Http\Request"
Cohesion: 0.20
Nodes (3): AutomationController, CampaignEditorController, WorkflowStatusController

### Community 37 - "OutreachWebhookController.php"
Cohesion: 0.19
Nodes (3): EditorSettingsController, OutreachWebhookController, WebhookSignature

### Community 38 - "CountryImportController.php"
Cohesion: 0.19
Nodes (3): {closure#3}(), CountryImportController, AudienceTags

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.22
Nodes (9): {closure#1}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#7}() (+1 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.05
Nodes (13): Engagement, {closure#4}(), Engine, Schedule, Tree, {closure#1}(), {closure#2}(), Kernel (+5 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 58 - ".request"
Cohesion: 0.15
Nodes (5): {closure#1}(), MessageHistoryController, ReportNavigation, TablePageSize, TableViews

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "Controller"
Cohesion: 0.05
Nodes (11): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, CampaignThumbnailController, Controller, PermissionController (+3 more)

### Community 63 - "Exception"
Cohesion: 0.11
Nodes (4): SetupController, WorkspaceInvitationsController, {closure#1}(), SendInvitation

### Community 73 - "InvitationSignupController.php"
Cohesion: 0.14
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, Invitation, AcceptInvitation

### Community 74 - "LeadRepository"
Cohesion: 0.24
Nodes (3): {closure#8}(), {closure#1}(), LeadRepository

### Community 82 - "WorkspaceMailFactory.php"
Cohesion: 0.24
Nodes (3): {closure#4}(), MailboxReadiness, WorkspaceMailFactory

## Knowledge Gaps
- **59 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `Workspace`, `RegisterController.php`, `AppServiceProvider.php`, `ChangePasswordController.php`, `Controller`, `Exception`?**
  _High betweenness centrality (0.061) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `EnrollRecipients.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Validation\ValidationException`, `ChangePasswordController.php`, `AudienceController`, `Illuminate\Http\Request`, `OutreachWebhookController.php`, `LeadCrmController`, `RegisterController.php`, `CampaignReportController.php`, `CampaignEditorController.php`, `Illuminate\Support\Str`, `ApiTokenController.php`, `Exception`, `NotificationController`, `MailboxController`, `CampaignReviewController`, `InvitationSignupController.php`, `Illuminate\View\View`, `ProfileController.php`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.10099573257467995 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `WorkspaceInvitationStoreRequest`, `Illuminate\Contracts\View\View`, `SubscriberCountryController.php`, `User`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `ChangePasswordController.php`, `Controller`, `Exception`?**
  _High betweenness centrality (0.054) - this node is a cross-community bridge._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.1076923076923077 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._