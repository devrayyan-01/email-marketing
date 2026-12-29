# Graph Report - app  (2026-12-29)

## Corpus Check
- 178 files · ~38,578 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1347 nodes · 2943 edges · 82 communities (35 shown, 47 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 46 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `e1121a4d`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Sendportal\Base\Models\Message
- CampaignToolsController.php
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
- PerformanceDashboardController.php
- CampaignThumbnailController.php
- WorkspaceInvitationStoreRequest
- ReconcileSmtpHandoffs.php
- DnsReadiness
- AudienceController
- Illuminate\Http\Request
- OutreachWebhookController.php
- WorkspacesRepository
- Workspace
- LeadCrmController
- Illuminate\Database\Eloquent\Builder
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Invitation
- OperationsController
- CampaignReportController.php
- WorkspaceTemplateController.php
- Resources/Workspace.php
- SmtpAdapter
- TargetedDispatchController.php
- .resolveMessage
- CampaignEditorController.php
- .request
- SignupAttribution.php
- ApiTokenController.php
- Controller
- Exception
- NotificationController
- TrustProxies.php
- MailboxController
- RouteServiceProvider
- CampaignReviewController
- ConversationOutbox
- InvitationSignupController.php
- SafeContent.php
- ConversationReplies
- SubscriptionController.php
- Illuminate\View\View
- MarketingInsights
- DeliverabilityMonitor.php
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

## Communities (82 total, 47 thin omitted)

### Community 0 - "ConversationController"
Cohesion: 0.20
Nodes (3): {closure#7}(), ConversationController, RecordSelectionController

### Community 1 - "Setup.php"
Cohesion: 0.06
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.24
Nodes (4): CheckMailboxCredentials, {closure#2}(), DeliverabilityHolds, MailboxSafety

### Community 3 - "Illuminate\Contracts\View\View"
Cohesion: 0.20
Nodes (3): ProfileController, CampaignWorkbenchController, {closure#1}()

### Community 4 - "Sendportal\Base\Models\Message"
Cohesion: 0.21
Nodes (3): {closure#1}(), DispatchSubscribedMessage, Permission

### Community 5 - "CampaignToolsController.php"
Cohesion: 0.05
Nodes (10): {closure#3}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#2}(), CountryImportController, {closure#3}(), SubscriberCountryController (+2 more)

### Community 6 - "User"
Cohesion: 0.18
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.06
Nodes (13): {closure#1}(), {closure#2}(), LeadApiController, ConfiguredProviderWebhook, LocaleMiddleware, MarketingAudit, OwnsCurrentWorkspace, OwnsRequestedWorkspace (+5 more)

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 13 - "OperationsController.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#4}(), SendControl

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.13
Nodes (5): WorkspacesController, ProfileUpdateRequest, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 15 - "PublishWorkspaceActivity.php"
Cohesion: 0.10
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

### Community 30 - "PerformanceDashboardController.php"
Cohesion: 0.21
Nodes (3): PerformanceDashboardController, {closure#1}(), DashboardPerformance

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

### Community 38 - "WorkspacesRepository"
Cohesion: 0.14
Nodes (5): {closure#1}(), WorkspacesRepository, AddWorkspaceMember, {closure#1}(), CreateWorkspace

### Community 39 - "Workspace"
Cohesion: 0.14
Nodes (3): SwitchWorkspaceController, Workspace, HasWorkspaces

### Community 42 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.07
Nodes (17): {closure#8}(), CampaignReadinessController, {closure#1}(), CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, CampaignWorkbench (+9 more)

### Community 43 - "AutomationController.php"
Cohesion: 0.05
Nodes (13): Engagement, {closure#4}(), Engine, Schedule, Tree, {closure#1}(), {closure#2}(), Kernel (+5 more)

### Community 44 - "AppServiceProvider.php"
Cohesion: 0.06
Nodes (7): DeliveryModeController, ManageDelivery, DeliveryPolicy, WorkspaceMailFactory, {closure#2}(), {closure#7}(), {closure#8}()

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.14
Nodes (5): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider, AudienceCampaignDispatchService

### Community 46 - "RegisterController.php"
Cohesion: 0.16
Nodes (3): RegisterController, ValidInvitation, ChecksInvitations

### Community 48 - "Invitation"
Cohesion: 0.17
Nodes (3): WorkspaceInvitationsController, Invitation, SendInvitation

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
Nodes (11): ConfirmPasswordController, ForgotPasswordController, LoginController, ResetPasswordController, VerificationController, Controller, EditorAssetController, PermissionController (+3 more)

### Community 66 - "MailboxController"
Cohesion: 0.17
Nodes (3): {closure#2}(), MailboxController, MailboxReadiness

### Community 73 - "InvitationSignupController.php"
Cohesion: 0.21
Nodes (4): {closure#1}(), InvitationSignupController, PendingInvitationController, AcceptInvitation

## Knowledge Gaps
- **47 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Workspace` connect `Workspace` to `WorkspaceInvitationStoreRequest`, `Illuminate\Contracts\View\View`, `CampaignToolsController.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `RegisterController.php`, `PublishWorkspaceActivity.php`, `Illuminate\Foundation\Http\FormRequest`, `Invitation`, `Controller`, `PerformanceDashboardController.php`, `Exception`?**
  _High betweenness centrality (0.064) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.058279370952821465 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `Illuminate\Contracts\View\View`, `CampaignToolsController.php`, `EnrollRecipients.php`, `CampaignToolsController`, `Illuminate\Foundation\Http\FormRequest`, `PublishWorkspaceActivity.php`, `Illuminate\Http\RedirectResponse`, `Illuminate\Validation\ValidationException`, `ChangePasswordController.php`, `CampaignThumbnailController.php`, `AudienceController`, `Illuminate\Http\Request`, `OutreachWebhookController.php`, `LeadCrmController`, `RegisterController.php`, `Invitation`, `CampaignReportController.php`, `CampaignEditorController.php`, `ApiTokenController.php`, `Exception`, `NotificationController`, `MailboxController`, `CampaignReviewController`, `InvitationSignupController.php`, `Illuminate\View\View`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Should `CampaignToolsController.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05084745762711865 - nodes in this community are weakly interconnected._
- **Why does `User` connect `User` to `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `InvitationSignupController.php`, `Workspace`, `AppServiceProvider.php`, `RegisterController.php`, `Invitation`, `Controller`, `Exception`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._
- **Should `Closure` be split into smaller, more focused modules?**
  _Cohesion score 0.061170212765957445 - nodes in this community are weakly interconnected._