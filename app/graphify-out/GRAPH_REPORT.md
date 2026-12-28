# Graph Report - app  (2026-12-29)

## Corpus Check
- 178 files · ~38,346 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1340 nodes · 2921 edges · 78 communities (31 shown, 47 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `6a0ac415`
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
- OperationsController.php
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
- HorizonServiceProvider.php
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
- RegisterController.php
- Sendportal\Base\Models\Campaign
- .handle
- OperationsController
- CampaignReportController.php
- Resources/Workspace.php
- TargetedDispatchController.php
- CampaignEditorController.php
- .request
- Illuminate\Support\Facades\DB
- ApiTokenController.php
- Controller
- Exception
- NotificationController
- TrustProxies.php
- MailboxController
- RouteServiceProvider
- CampaignReviewController
- .update
- Invitation
- WorkspaceMailFactory.php
- SubscriptionController.php
- MessageHistoryController.php
- MarketingInsights
- DeliverabilityMonitor.php
- WorkflowStatusController.php
- RecordSelectionController.php
- WorkspaceActivityController.php
- .current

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

## Communities (78 total, 47 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.24
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.20
Nodes (3): ProfileController, CampaignWorkbenchController, {closure#1}()

### Community 4 - "Sendportal\Base\Models\Message"
Cohesion: 0.06
Nodes (14): {closure#1}(), {closure#2}(), {closure#1}(), OneClickController, ConversationOutbox, {closure#1}(), DispatchSubscribedMessage, GuardedSmtpTransport (+6 more)

### Community 5 - "SubscriberCountryController.php"
Cohesion: 0.08
Nodes (8): {closure#2}(), CountryImportController, PerformanceDashboardController, {closure#3}(), SubscriberCountryController, {closure#1}(), DashboardPerformance, LeadGeography

### Community 6 - "User"
Cohesion: 0.12
Nodes (5): PermissionController, WorkspaceUsersController, User, RemoveUserFromWorkspace, WorkspaceAccess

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

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "Illuminate\Console\Command"
Cohesion: 0.16
Nodes (5): ImportPermissions, ProcessAutomations, ReconcileSmtpHandoffs, RemindConversationOwners, WorkspaceReports

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.09
Nodes (6): {closure#1}(), DispatchOutreachFollowups, {closure#1}(), DispatchWelcomeStep, ReplyState, SequenceSchedule

### Community 33 - "CampaignToolsController.php"
Cohesion: 0.11
Nodes (3): {closure#2}(), {closure#4}(), {closure#5}()

### Community 34 - "DnsReadiness"
Cohesion: 0.18
Nodes (4): Handler, DnsReadiness, DnsTxtResolver, SystemDnsTxtResolver

### Community 35 - "AudienceController.php"
Cohesion: 0.05
Nodes (8): AnalyticsRecordsController, AudienceController, {closure#3}(), {closure#6}(), WorkspaceTemplateController, AudienceCampaignDispatchService, AudienceTags, SegmentMembership

### Community 37 - "LeadApiController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), {closure#2}(), LeadApiController, LeadApiResource

### Community 39 - "Workspace"
Cohesion: 0.13
Nodes (4): WorkspaceActivityController, SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.08
Nodes (16): {closure#8}(), CampaignReadinessController, {closure#1}(), NewsletterAudience, {closure#1}(), RecipientPicker, CampaignWorkbench, {closure#1}() (+8 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.05
Nodes (13): Engagement, {closure#4}(), Engine, Schedule, Tree, {closure#1}(), {closure#2}(), Kernel (+5 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.27
Nodes (3): CreateNewsletterMessages, {closure#1}(), CampaignApprovalGate

### Community 48 - ".handle"
Cohesion: 0.16
Nodes (4): WorkspaceInvitationsController, {closure#1}(), WorkspaceInvitationStoreRequest, SendInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 57 - "CampaignEditorController.php"
Cohesion: 0.31
Nodes (3): CampaignEditorController, {closure#1}(), RenderCampaignHtml

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 62 - "Controller"
Cohesion: 0.05
Nodes (10): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController, EditorSettingsController (+2 more)

### Community 73 - "Invitation"
Cohesion: 0.11
Nodes (6): {closure#1}(), InvitationSignupController, PendingInvitationController, RedirectIfAuthenticated, Invitation, AcceptInvitation

### Community 77 - "MessageHistoryController.php"
Cohesion: 0.25
Nodes (3): {closure#1}(), MessageHistoryController, TablePageSize

### Community 89 - "WorkspaceActivityController.php"
Cohesion: 0.17
Nodes (5): {closure#2}(), MessageRateComparison, {closure#2}(), {closure#4}(), WorkspaceAnalytics

## Knowledge Gaps
- **47 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `Illuminate\Contracts\View\View`, `SubscriberCountryController.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `User`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `.handle`, `WorkspaceActivityController.php`, `ChangePasswordController.php`, `Exception`?**
  _High betweenness centrality (0.075) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.054693877551020405 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `Illuminate\Contracts\View\View`, `User`, `EnrollRecipients.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `Illuminate\Validation\ValidationException`, `ChangePasswordController.php`, `CampaignThumbnailController.php`, `AudienceController.php`, `Illuminate\Http\Request`, `Workspace`, `LeadCrmController`, `RegisterController.php`, `.handle`, `CampaignReportController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `Exception`, `NotificationController`, `MailboxController`, `CampaignReviewController`, `Invitation`, `WorkflowStatusController.php`, `RecordSelectionController.php`?**
  _High betweenness centrality (0.070) - this node is a cross-community bridge._
- **Should `Sendportal\Base\Models\Message` be split into smaller, more focused modules?**
  _Cohesion score 0.059227921734531994 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Invitation`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `.handle`, `ChangePasswordController.php`, `HorizonServiceProvider.php`, `Exception`?**
  _High betweenness centrality (0.044) - this node is a cross-community bridge._
- **Should `SubscriberCountryController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.08181818181818182 - nodes in this community are weakly interconnected._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.11692307692307692 - nodes in this community are weakly interconnected._