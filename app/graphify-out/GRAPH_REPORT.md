# Graph Report - app  (2026-12-29)

## Corpus Check
- 178 files · ~38,000 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1333 nodes · 2896 edges · 92 communities (30 shown, 62 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `d558effb`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- .resolveMessage
- SubscriberCountryController.php
- PermissionController.php
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- LeadCrmController.php
- CampaignToolsController
- RegisterController.php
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
- User
- CampaignThumbnailController.php
- DeliveryPolicy
- CampaignToolsController.php
- DnsReadiness
- AudienceController.php
- Illuminate\Http\Request
- LeadApiController.php
- WorkspacesRepository
- Workspace
- LeadCrmController
- ManageDelivery.php
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- ChecksInvitations
- Sendportal\Base\Models\Campaign
- .handle
- EditorAssetController
- CampaignReportController.php
- Sendportal\Base\Models\Message
- Resources/Workspace.php
- DispatchSubscribedMessage.php
- TargetedDispatchController.php
- SmtpAdapter
- CampaignEditorController.php
- .request
- Illuminate\Support\Facades\DB
- ApiTokenController.php
- OutreachWebhookController.php
- Exception
- NotificationController
- TrustProxies.php
- MailboxController
- RouteServiceProvider
- CampaignReviewController
- ProfileController.php
- WorkspaceUsersController.php
- Sendportal\Base\Models\CampaignStatus
- Invitation
- Controller
- WorkspaceMailFactory.php
- SubscriptionController.php
- MessageHistoryController.php
- .sequenceMaySend
- MarketingInsights
- DeliverabilityMonitor.php
- ConfirmPasswordController
- LoginController
- VerificationController
- WorkflowStatusController.php
- ResetPasswordController
- RecordSelectionController.php
- MessageRateComparison.php
- CampaignApprovalGate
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
- `ConfirmPasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ConfirmPasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (92 total, 62 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.20
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 4 - ".resolveMessage"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#2}(), {closure#1}(), OneClickController, MessageReference

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.09
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 13 - "RegisterController.php"
Cohesion: 0.14
Nodes (3): RegisterController, {closure#1}(), WorkspaceInvitationStoreRequest

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.09
Nodes (7): PublishWorkspaceActivity, {closure#2}(), WorkspaceActivityController, WorkspaceActivity, {closure#2}(), {closure#4}(), WorkspaceAnalytics

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "Illuminate\Console\Command"
Cohesion: 0.14
Nodes (5): ImportPermissions, ProcessAutomations, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 30 - "User"
Cohesion: 0.18
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 33 - "CampaignToolsController.php"
Cohesion: 0.11
Nodes (3): {closure#2}(), {closure#4}(), {closure#5}()

### Community 34 - "DnsReadiness"
Cohesion: 0.14
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 35 - "AudienceController.php"
Cohesion: 0.05
Nodes (9): AnalyticsRecordsController, AudienceController, {closure#3}(), {closure#6}(), WorkspaceTemplateController, AudienceCampaignDispatchService, AudienceTags, SegmentMembership (+1 more)

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 38 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.05
Nodes (19): {closure#8}(), CampaignReadinessController, {closure#1}(), {closure#3}(), OperationsController, SendControl, NewsletterAudience, {closure#1}() (+11 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.06
Nodes (13): Engagement, {closure#4}(), Engine, Schedule, Tree, {closure#1}(), {closure#2}(), Kernel (+5 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 48 - ".handle"
Cohesion: 0.20
Nodes (3): WorkspaceInvitationsController, OwnsCurrentWorkspace, SendInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 57 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 58 - ".request"
Cohesion: 0.12
Nodes (3): ReportNavigation, TablePageSize, TableViews

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "OutreachWebhookController.php"
Cohesion: 0.19
Nodes (3): EditorSettingsController, OutreachWebhookController, WebhookSignature

### Community 73 - "Invitation"
Cohesion: 0.14
Nodes (5): {closure#1}(), InvitationSignupController, PendingInvitationController, Invitation, AcceptInvitation

## Knowledge Gaps
- **62 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `WorkspacesRepository`, `WorkspaceUsersController.php`, `InstallApplication`, `Invitation`, `Models/Workspace.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `PermissionController.php`, `.handle`, `Exception`?**
  _High betweenness centrality (0.071) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Illuminate\Contracts\View\View`, `SubscriberCountryController.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `WorkspaceUsersController.php`, `RegisterController.php`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `.handle`, `Exception`?**
  _High betweenness centrality (0.067) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08456659619450317 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `PermissionController.php`, `EnrollRecipients.php`, `CampaignToolsController`, `RegisterController.php`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Validation\ValidationException`, `ChangePasswordController.php`, `CampaignThumbnailController.php`, `AudienceController.php`, `Illuminate\Http\Request`, `LeadCrmController`, `.handle`, `EditorAssetController`, `CampaignReportController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `OutreachWebhookController.php`, `Exception`, `NotificationController`, `MailboxController`, `CampaignReviewController`, `ProfileController.php`, `WorkspaceUsersController.php`, `Invitation`, `ConfirmPasswordController`, `LoginController`, `VerificationController`, `WorkflowStatusController.php`, `ResetPasswordController`, `RecordSelectionController.php`?**
  _High betweenness centrality (0.056) - this node is a cross-community bridge._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._
- **Should `Closure` be split into smaller, more focused modules?**
  _Cohesion score 0.09259259259259259 - nodes in this community are weakly interconnected._