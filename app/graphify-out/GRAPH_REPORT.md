# Graph Report - app  (2026-12-23)

## Corpus Check
- 167 files · ~31,981 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1167 nodes · 2490 edges · 81 communities (27 shown, 54 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 43 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a69c4d6a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ConversationController
- Setup.php
- Carbon\CarbonImmutable
- Illuminate\Contracts\View\View
- Illuminate\Database\Eloquent\Builder
- CampaignThumbnailController
- WorkspacesRepository
- InstallApplication
- Models/Workspace.php
- Closure
- EnrollRecipients.php
- Invitation
- Workspace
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
- DispatchOutreachFollowups.php
- Illuminate\Support\Facades\DB
- Controller
- User
- .request
- DeliveryPolicy
- Illuminate\Console\Command
- Workspace
- Sendportal\Base\Models\Message
- Illuminate\Http\Request
- CountryImportController.php
- WorkspaceUsersController.php
- Workspace
- .resolveMessage
- MailboxController.php
- ChangePasswordController.php
- AutomationController.php
- AppServiceProvider.php
- Illuminate\Support\ServiceProvider
- RegisterController.php
- Sendportal\Base\Models\Campaign
- Exception
- OneClickController.php
- OutreachWebhookController.php
- InvitationSignupController.php
- Resources/Workspace.php
- DispatchSubscribedMessage.php
- TargetedDispatchController.php
- .sequenceMaySend
- CampaignEditorController.php
- ConfirmPasswordController
- LoginController
- ApiTokenController.php
- SmtpAdapter
- VerificationController
- NotificationController
- TrustProxies.php
- EditorAssetController
- WorkspaceAnalytics.php
- ResetPasswordController
- CampaignEditorController
- MailboxController
- MessageHistoryController.php
- AudienceCampaignDispatchService
- ProfileController.php
- WorkspaceMailFactory.php
- SubscriptionController.php
- CampaignReviewController
- ConversationReplies
- DeliveryModeController.php
- .update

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
- `ConfirmPasswordController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Auth/ConfirmPasswordController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (81 total, 54 thin omitted)

### Community 1 - "Setup.php"
Cohesion: 0.05
Nodes (9): Setup, Admin, Database, Env, Key, Migrations, StepInterface, Url (+1 more)

### Community 2 - "Carbon\CarbonImmutable"
Cohesion: 0.07
Nodes (9): CheckMailboxCredentials, {closure#2}(), PerformanceDashboardController, {closure#1}(), DeliverabilityHolds, DeliverabilityMonitor, MailboxSafety, DashboardPerformance (+1 more)

### Community 4 - "Illuminate\Database\Eloquent\Builder"
Cohesion: 0.12
Nodes (9): CampaignReadinessController, CreateNewsletterMessages, NewsletterAudience, {closure#1}(), RecipientPicker, {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 7 - "InstallApplication"
Cohesion: 0.10
Nodes (4): InstallApplication, UpgradeApplication, HasSendportalCommandUtilities, HasSendportalMigrationHandlers

### Community 9 - "Closure"
Cohesion: 0.10
Nodes (8): ConfiguredProviderWebhook, LocaleMiddleware, OwnsCurrentWorkspace, OwnsRequestedWorkspace, RedirectIfAuthenticated, RequireWorkspace, ReviewerReadOnly, ScopeWorkspaceSnapshot

### Community 10 - "EnrollRecipients.php"
Cohesion: 0.07
Nodes (19): {closure#1}(), {closure#2}(), ReplyController, {closure#2}(), {closure#3}(), {closure#6}(), {closure#7}(), {closure#8}() (+11 more)

### Community 11 - "Invitation"
Cohesion: 0.20
Nodes (4): PendingInvitationController, WorkspaceInvitationsController, Invitation, SendInvitation

### Community 12 - "Workspace"
Cohesion: 0.19
Nodes (5): {closure#2}(), WorkspaceActivityController, SwitchWorkspaceController, Workspace, WorkspaceAnalytics

### Community 14 - "Illuminate\Foundation\Http\FormRequest"
Cohesion: 0.16
Nodes (4): WorkspacesController, CreateWorkspaceRequest, WorkspaceStoreRequest, WorkspaceUpdateRequest

### Community 16 - "Sendportal\Base\Models\Subscriber"
Cohesion: 0.12
Nodes (3): {closure#1}(), EventServiceProvider, LeadQualification

### Community 26 - "AudienceController.php"
Cohesion: 0.06
Nodes (8): AnalyticsRecordsController, AudienceController, {closure#3}(), {closure#6}(), WorkspaceTemplateController, AudienceTags, SegmentMembership, SignupAttribution

### Community 27 - "DispatchOutreachFollowups.php"
Cohesion: 0.06
Nodes (10): {closure#1}(), DispatchOutreachFollowups, Handler, {closure#1}(), DispatchWelcomeStep, DnsReadiness, DnsTxtResolver, ReplyState (+2 more)

### Community 29 - "Controller"
Cohesion: 0.26
Nodes (3): ForgotPasswordController, Controller, RecordSelectionController

### Community 30 - "User"
Cohesion: 0.15
Nodes (3): User, {closure#1}(), HorizonServiceProvider

### Community 33 - "Illuminate\Console\Command"
Cohesion: 0.18
Nodes (4): ImportPermissions, {closure#1}(), ReconcileSmtpHandoffs, RemindConversationOwners

### Community 37 - "CountryImportController.php"
Cohesion: 0.05
Nodes (12): {closure#8}(), {closure#1}(), {closure#2}(), CountryImportController, {closure#1}(), {closure#2}(), LeadApiController, {closure#3}() (+4 more)

### Community 38 - "WorkspaceUsersController.php"
Cohesion: 0.17
Nodes (4): PermissionController, WorkspaceUsersController, RemoveUserFromWorkspace, WorkspaceAccess

### Community 40 - ".resolveMessage"
Cohesion: 0.24
Nodes (3): {closure#2}(), OutreachSenderContext, SmtpHandoff

### Community 43 - "AutomationController.php"
Cohesion: 0.06
Nodes (12): Engagement, {closure#3}(), Engine, Tree, {closure#1}(), ProcessAutomations, {closure#1}(), Kernel (+4 more)

### Community 45 - "Illuminate\Support\ServiceProvider"
Cohesion: 0.18
Nodes (4): AppServiceProvider, AudienceServiceProvider, BroadcastServiceProvider, EditorServiceProvider

### Community 46 - "RegisterController.php"
Cohesion: 0.13
Nodes (6): {closure#1}(), RegisterController, ValidInvitation, {closure#1}(), CreateWorkspace, ChecksInvitations

### Community 47 - "Sendportal\Base\Models\Campaign"
Cohesion: 0.21
Nodes (3): {closure#1}(), {closure#1}(), CampaignApprovalGate

### Community 49 - "OneClickController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), OneClickController, MessageReference

### Community 52 - "InvitationSignupController.php"
Cohesion: 0.31
Nodes (3): {closure#1}(), InvitationSignupController, AcceptInvitation

### Community 55 - "TargetedDispatchController.php"
Cohesion: 0.27
Nodes (3): {closure#1}(), TargetedDispatchController, TargetedDispatchRequest

### Community 61 - "ApiTokenController.php"
Cohesion: 0.21
Nodes (3): ApiTokenController, ApiTokenStoreRequest, ApiTokenRepository

### Community 71 - "MessageHistoryController.php"
Cohesion: 0.19
Nodes (3): {closure#1}(), MessageHistoryController, TableViews

## Knowledge Gaps
- **54 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Setup.php`, `WorkspaceUsersController.php`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `WorkspacesRepository`, `Invitation`, `AppServiceProvider.php`, `RegisterController.php`, `Exception`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.085) - this node is a cross-community bridge._
- **Should `Setup.php` be split into smaller, more focused modules?**
  _Cohesion score 0.05411764705882353 - nodes in this community are weakly interconnected._
- **Why does `Controller` connect `Controller` to `ConversationController`, `CampaignThumbnailController`, `EnrollRecipients.php`, `Invitation`, `Workspace`, `Illuminate\Foundation\Http\FormRequest`, `Illuminate\Http\RedirectResponse`, `AudienceController.php`, `Illuminate\Support\Facades\DB`, `Illuminate\Http\Request`, `CountryImportController.php`, `WorkspaceUsersController.php`, `ChangePasswordController.php`, `RegisterController.php`, `Exception`, `OutreachWebhookController.php`, `InvitationSignupController.php`, `CampaignEditorController.php`, `ConfirmPasswordController`, `LoginController`, `ApiTokenController.php`, `VerificationController`, `NotificationController`, `EditorAssetController`, `ResetPasswordController`, `CampaignEditorController`, `MailboxController`, `ProfileController.php`, `CampaignReviewController`, `.update`?**
  _High betweenness centrality (0.063) - this node is a cross-community bridge._
- **Should `Carbon\CarbonImmutable` be split into smaller, more focused modules?**
  _Cohesion score 0.07246376811594203 - nodes in this community are weakly interconnected._
- **Why does `Workspace` connect `Workspace` to `Setup.php`, `Carbon\CarbonImmutable`, `Illuminate\Contracts\View\View`, `Workspace`, `CountryImportController.php`, `WorkspacesRepository`, `InstallApplication`, `Models/Workspace.php`, `Workspace`, `WorkspaceUsersController.php`, `Invitation`, `RegisterController.php`, `Illuminate\Foundation\Http\FormRequest`, `Exception`, `InvitationSignupController.php`?**
  _High betweenness centrality (0.059) - this node is a cross-community bridge._
- **Should `Illuminate\Database\Eloquent\Builder` be split into smaller, more focused modules?**
  _Cohesion score 0.11553030303030302 - nodes in this community are weakly interconnected._
- **Should `InstallApplication` be split into smaller, more focused modules?**
  _Cohesion score 0.1021021021021021 - nodes in this community are weakly interconnected._